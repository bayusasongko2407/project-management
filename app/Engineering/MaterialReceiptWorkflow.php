<?php

namespace App\Engineering;

use App\Models\EngineeringMaterialReceipt;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MaterialReceiptWorkflow
{
    public function __construct(private PrivateDocument $documents) {}

    public function record(User $user, array $input, UploadedFile $file, string $digest): EngineeringMaterialReceipt
    {
        Access::require($user, 'receipts.record');
        $project = ReceiptAccess::projects($user)->lockForUpdate()->findOrFail($input['project_id']);
        ReceiptAccess::record($user, $project);
        abort_if(in_array($project->status, ['closed', 'cancelled'], true), 409, 'Penerimaan/retur fisik proyek sudah ditutup.');

        $receipt = new EngineeringMaterialReceipt([
            'project_id' => $project->id, 'purchase_order_id' => $input['purchase_order_id'],
            'source_receipt_id' => $input['source_receipt_id'] ?? null, 'recorded_by' => $user->id,
            'number' => trim($input['number']), 'number_key' => $this->numberKey($input['number']),
            'occurred_on' => $input['occurred_on'], 'status' => 'pending_review',
            'reason' => $input['reason'] ?? null, 'version' => 1,
        ]);
        $this->validateQuantities($receipt, $input['items']);
        abort_if(EngineeringMaterialReceipt::query()->where('project_id', $project->id)
            ->where('purchase_order_id', $receipt->purchase_order_id)->where('number_key', $receipt->number_key)
            ->lockForUpdate()->first(['id']), 409, 'Nomor dokumen sudah tercatat untuk PO dan proyek ini.');

        $receipt->save();
        DB::table('engineering_material_receipt_items')->insert(array_map(fn (array $item) => [
            'receipt_id' => $receipt->id, 'allocation_id' => $item['allocation_id'],
            'quantity' => $item['quantity'], 'condition' => $item['condition'],
        ], $input['items']));
        $this->documents->store($file, $user->id, $digest, ['material_receipt_id' => $receipt->id]);
        ReceiptNotifications::record($receipt, $user->id, 'submitted');
        $this->audit($user, $receipt, $receipt->source_receipt_id ? 'record_material_return' : 'record_material_receipt');

        return $receipt;
    }

    public function review(User $user, int $id, array $input): EngineeringMaterialReceipt
    {
        Access::require($user, 'receipts.verify');
        [$project, $receipt] = ReceiptAccess::locked($user, $id);
        ReceiptAccess::review($user, $project, $receipt);
        WorkPlan::version($receipt, $input['version']);
        abort_unless($receipt->status === 'pending_review', 409, 'Dokumen sudah selesai ditinjau.');

        if ($input['decision'] === 'verify') {
            $items = DB::table('engineering_material_receipt_items')->where('receipt_id', $id)
                ->orderBy('id')->lockForUpdate()->get(['allocation_id', 'quantity']);
            $this->validateQuantities($receipt, $items->map(fn (object $item) => (array) $item)->all());
        }

        $receipt->status = $input['decision'] === 'verify' ? 'verified' : 'rejected';
        $receipt->review_reason = $input['reason'] ?? null;
        $receipt->reviewed_by = $user->id;
        $receipt->reviewed_at = now();
        $receipt->version++;
        $receipt->save();
        ReceiptNotifications::record($receipt, $user->id, $receipt->status);
        $this->audit($user, $receipt, $receipt->status === 'verified' ? 'verify_material_receipt' : 'reject_material_receipt');

        return $receipt;
    }

    private function validateQuantities(EngineeringMaterialReceipt $receipt, array $items): void
    {
        if (PoCostLedger::available() && $receipt->source_receipt_id === null) {
            abort_if(DB::table('engineering_purchase_orders')->where('id', $receipt->purchase_order_id)->where('cancelled', true)->exists(), 409, 'PO dibatalkan; penerimaan baru tidak diperbolehkan.');
        }
        $sourceId = $receipt->source_receipt_id === null ? null : (int) $receipt->source_receipt_id;
        if ($sourceId !== null) {
            $source = EngineeringMaterialReceipt::query()->where('project_id', $receipt->project_id)
                ->where('purchase_order_id', $receipt->purchase_order_id)->whereNull('source_receipt_id')
                ->where('status', 'verified')->lockForUpdate()->findOrFail($sourceId);
            if ($receipt->occurred_on < $source->occurred_on) {
                throw ValidationException::withMessages(['receipt.occurred_on' => 'Tanggal retur tidak boleh sebelum tanggal penerimaan asal.']);
            }
        }
        $ids = array_column($items, 'allocation_id');
        $allocations = DeliveryQuantities::allocations((int) $receipt->project_id)->where('po.id', $receipt->purchase_order_id)
            ->whereIn('allocation.id', $ids)->orderBy('allocation.id')->lockForUpdate()
            ->get(['allocation.id', 'allocation.quantity', 'po.issued_on'])->keyBy('id');
        abort_unless($allocations->count() === count($ids), 404);
        if ($receipt->occurred_on < $allocations->first()->issued_on) {
            throw ValidationException::withMessages(['receipt.occurred_on' => 'Tanggal dokumen tidak boleh sebelum tanggal terbit PO.']);
        }

        $balances = DeliveryQuantities::balances($ids, $sourceId, lock: true);
        foreach ($items as $index => $item) {
            $id = (int) $item['allocation_id'];
            $quantity = BigDecimal::of((string) $item['quantity']);
            $available = $sourceId === null
                ? BigDecimal::of((string) $allocations[$id]->quantity)->minus($balances['net'][$id] ?? BigDecimal::zero())
                : ($balances['returnable'][$id] ?? BigDecimal::zero());
            if (! $quantity->isPositive() || $quantity->isGreaterThan($available)) {
                $message = $sourceId === null
                    ? 'Kuantitas penerimaan harus positif dan tidak melebihi sisa alokasi PO.'
                    : 'Kuantitas retur harus positif dan tidak melebihi sisa penerimaan asal yang dapat diretur.';
                throw ValidationException::withMessages(["receipt.items.$index.quantity" => $message]);
            }
        }
    }

    private function numberKey(string $number): string
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', $number) ?? '');
        if ($normalized === '') {
            throw ValidationException::withMessages(['receipt.number' => 'Nomor dokumen wajib diisi.']);
        }

        return hash('sha256', mb_strtoupper($normalized));
    }

    private function audit(User $user, EngineeringMaterialReceipt $receipt, string $action): void
    {
        Audit::record($user->id, $action, 'project', $receipt->project_id, [
            'receipt_id' => $receipt->id, 'version' => $receipt->version,
        ]);
    }
}
