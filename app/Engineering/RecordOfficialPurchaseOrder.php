<?php

namespace App\Engineering;

use App\Models\EngineeringSpp;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RecordOfficialPurchaseOrder
{
    public function __construct(private PrivateDocument $documents) {}

    public function record(User $user, array $order, UploadedFile $file, string $digest): int
    {
        $itemIds = collect($order['lines'])->pluck('allocations')->collapse()->pluck('spp_item_id')
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
        // Discover through the caller's scope, then re-read statuses and items under locks.
        $targets = DB::table('engineering_spp_items as item')->join('engineering_spps as spp', 'spp.id', '=', 'item.spp_id')
            ->whereIn('item.id', $itemIds)->whereIn('spp.id', SppAccess::scope($user)->select('id'))
            ->get(['item.id', 'item.spp_id', 'spp.project_id']);
        abort_unless($targets->count() === count($itemIds), 404);
        $projectIds = $targets->pluck('project_id')->unique();
        $projects = Access::internalProjects($user)->whereIn('id', $projectIds)->orderBy('id')->lockForUpdate()->get(['id', 'status']);
        abort_unless($projects->count() === $projectIds->count(), 404);
        abort_if($projects->contains(fn ($p) => in_array($p->status, ['closed', 'cancelled'], true)), 409, 'PO baru tidak dapat dicatat pada proyek yang ditutup.');
        $spps = EngineeringSpp::query()->whereIn('id', $targets->pluck('spp_id')->unique())
            ->whereIn('project_id', $projects->modelKeys())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $items = DB::table('engineering_spp_items')->whereIn('id', $itemIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $totals = SppFulfillment::quantities($itemIds, lock: true);
        foreach ($order['lines'] as $index => $line) {
            $this->validateLine($line, "order.lines.$index", $spps, $items, $totals);
        }

        $externalKey = hash('sha256', json_encode([
            $this->normalize($order['issuer']), $this->normalize($order['number']),
        ], JSON_THROW_ON_ERROR));
        abort_if(DB::table('engineering_purchase_orders')->where('external_key', $externalKey)->exists(), 409, 'Nomor PO sudah tercatat untuk penerbit ini.');

        $proof = $this->documents->store($file, $user->id, $digest);
        try {
            $id = DB::table('engineering_purchase_orders')->insertGetId([
                'issuer' => trim($order['issuer']), 'number' => trim($order['number']),
                'external_key' => $externalKey, 'issued_on' => $order['issued_on'],
                'vendor' => $order['vendor'], 'currency' => $order['currency'], 'document_id' => $proof->id,
                'recorded_by' => $user->id, 'created_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Nomor PO sudah tercatat untuk penerbit ini.');
        }

        foreach ($order['lines'] as $index => $line) {
            $lineId = DB::table('engineering_po_lines')->insertGetId([
                'purchase_order_id' => $id, 'line_no' => $index + 1, 'description' => $line['description'],
                'unit' => $line['unit'], 'quantity' => $line['quantity'], 'document_amount' => $line['document_amount'],
            ]);
            DB::table('engineering_po_allocations')->insert(array_map(fn (array $allocation) => [
                'po_line_id' => $lineId, 'spp_item_id' => $allocation['spp_item_id'],
                'budget_line_id' => $items->get((int) $allocation['spp_item_id'])->budget_line_id,
                'quantity' => $allocation['quantity'], 'document_amount' => $allocation['document_amount'],
            ], $line['allocations']));
        }
        foreach ($spps as $spp) {
            $spp->version++;
            $spp->save();
            Audit::record($user->id, 'record_purchase_order', 'project', $spp->project_id, [
                'purchase_order_id' => $id, 'spp_id' => $spp->id, 'version' => $spp->version,
            ]);
        }

        foreach ($spps->pluck('project_id')->unique() as $projectId) {
            WorkflowNotifications::record((int) $projectId, (int) $projectId, $id, $user->id, 'record_purchase_order');
        }

        return $id;
    }

    private function validateLine(array $line, string $field, Collection $spps, Collection $items, array &$totals): void
    {
        $quantity = BigDecimal::zero();
        $amount = BigDecimal::zero();
        $seen = [];
        foreach ($line['allocations'] as $index => $allocation) {
            $path = "$field.allocations.$index";
            $id = (int) $allocation['spp_item_id'];
            $item = $items->get($id);
            $spp = $spps->get($item->spp_id);
            abort_unless($spp->status === 'submitted_to_procurement' && $item->active, 409, 'Pilih item aktif dari SPP yang telah diserahkan.');
            WorkPlan::version($spp, $allocation['spp_version']);
            if (isset($seen[$id])) {
                throw ValidationException::withMessages(["$path.spp_item_id" => 'Item SPP hanya boleh muncul sekali pada baris PO yang sama.']);
            }
            $seen[$id] = true;
            if ($item->unit !== $line['unit']) {
                throw ValidationException::withMessages(["$field.unit" => 'Satuan baris PO harus sama dengan satuan item SPP.']);
            }
            $allocated = BigDecimal::of($allocation['quantity']);
            $total = ($totals[$id] ?? BigDecimal::zero())->plus($allocated);
            if (! $allocated->isPositive() || $total->isGreaterThan((string) $item->quantity)) {
                throw ValidationException::withMessages(["$path.quantity" => 'Kuantitas alokasi harus positif dan tidak melebihi sisa kebutuhan.']);
            }
            $totals[$id] = $total;
            $quantity = $quantity->plus($allocated);
            $amount = $amount->plus($allocation['document_amount']);
        }
        if (! $quantity->isEqualTo($line['quantity'])) {
            throw ValidationException::withMessages(["$field.quantity" => 'Jumlah kuantitas alokasi harus sama dengan kuantitas baris PO.']);
        }
        if (! $amount->isEqualTo($line['document_amount'])) {
            throw ValidationException::withMessages(["$field.document_amount" => 'Jumlah nilai alokasi harus sama dengan nilai pada baris dokumen PO.']);
        }
    }

    private function normalize(string $value): string
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return mb_strtoupper($normalized);
    }
}
