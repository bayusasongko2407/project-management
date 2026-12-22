<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\BudgetAmounts;
use App\Engineering\CurrencyCatalog;
use App\Engineering\ManualProcurement as M;
use App\Engineering\MaterialPlanning;
use App\Engineering\MaterialUnits;
use App\Engineering\Organization;
use App\Engineering\WorkScope;
use Brick\Math\BigDecimal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ManualProcurementController
{
    public function index(Request $request, int $project): JsonResponse
    {
        $user = $request->user();
        WorkScope::readRecord($user, 'project', $project);
        $canViewPo = Access::canRead($user, 'po.view');
        abort_unless($canViewPo || $user->can('receipts.record'), 403);
        M::ready();
        $operational = WorkScope::hasOperationalAccess($user, 'project', $project);
        $prices = $canViewPo && ($operational || Access::monitorsBusiness($user));

        $data = DB::transaction(fn () => M::read($project, $operational));
        if (! $prices) {
            unset($data['actual_by_currency'], $data['actual_idr']);
            foreach ($data['orders'] as $order) {
                unset($order->rate, $order->total_idr);
                $order->lines = array_map($this->withoutPrices(...), $order->lines);
            }
        }

        if ($prices) {
            $data['currencies'] = CurrencyCatalog::options();
            $data['material_units'] = MaterialUnits::active();
        }

        return response()->json(['data' => $data]);
    }

    public function save(Request $request, int $project, ?int $order = null): JsonResponse
    {
        $user = $request->user();
        Access::require($user, $order === null ? 'po.record' : 'po.revise');
        M::ready();
        $v = $request->validate([
            'version' => $order === null ? 'prohibited' : 'required|integer|min:1',
            'number' => 'required|string|max:120',
            'ordered_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(),
            'vendor' => 'required|string|max:160',
            'currency' => 'required|regex:/^[A-Z]{3}$/D',
            'rate' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,8})?$/D'],
            'evidence_id' => 'required|integer|min:1',
            'reason' => 'required|string|max:2000',
            'lines' => 'required|array|list|min:1|max:100',
            'lines.*' => 'required|array:reference,description,unit,quantity,unit_price,discount,extra,vat,vat_noncreditable,allocations,unlinked_reason',
            'lines.*.reference' => 'required|string|max:80|distinct:ignore_case',
            'lines.*.description' => 'required|string|max:500',
            'lines.*.unit' => 'required|string|max:40',
            'lines.*.quantity' => ['required', 'string', 'numeric', BudgetAmounts::QUANTITY, 'gt:0'],
            'lines.*.unit_price' => ['required', 'string', BudgetAmounts::UNIT_PRICE],
            'lines.*.discount' => ['nullable', 'string', BudgetAmounts::UNIT_PRICE],
            'lines.*.extra' => ['nullable', 'string', BudgetAmounts::UNIT_PRICE],
            'lines.*.vat' => ['nullable', 'string', BudgetAmounts::UNIT_PRICE],
            'lines.*.vat_noncreditable' => 'sometimes|boolean',
            'lines.*.unlinked_reason' => 'nullable|string|max:1000',
            'lines.*.allocations' => 'sometimes|array|list|max:100',
            'lines.*.allocations.*' => 'required|array:spp_item_id,quantity',
            'lines.*.allocations.*.spp_item_id' => 'required|integer|min:1',
            'lines.*.allocations.*.quantity' => ['required', 'string', 'numeric', BudgetAmounts::QUANTITY, 'gt:0'],
        ]);
        $id = DB::transaction(function () use ($user, $project, $order, $v) {
            MaterialPlanning::project($user, $project, true);
            $currencies = Organization::lockSetting(CurrencyCatalog::KEY);
            $units = MaterialUnits::lockCatalog();
            M::evidence($project, (int) $v['evidence_id']);
            $existing = $order === null ? null : $this->order($project, $order, lock: true);
            if ($existing) {
                WorkScope::version($existing, (int) $v['version']);
                abort_unless(in_array($existing->status, ['pending', 'returned'], true), 409, 'PO harus diajukan atau dikembalikan sebelum dikoreksi.');
            }
            abort_if(DB::table(M::ORDERS)->where('project_id', $project)->where('number', $v['number'])
                ->when($order !== null, fn ($q) => $q->where('id', '!=', $order))->lockForUpdate()->first(['id']) !== null, 409, 'Nomor PO sudah tercatat pada Project ini.');
            $v['currency'] = CurrencyCatalog::code($currencies, $v['currency'], $existing->currency ?? null);
            $previous = $existing ? array_column(M::decode($existing->lines), 'unit', 'reference') : [];
            foreach ($v['lines'] as $index => &$line) {
                // Linked lines inherit the exact SPP unit, validated by M::lines.
                if (empty($line['allocations'])) {
                    $line['unit'] = MaterialUnits::code($units, $line['unit'], $previous[$line['reference']] ?? null, "lines.$index.unit");
                }
            }
            unset($line);
            $fields = $v;
            unset($fields['reason'], $fields['version']);
            $lines = M::lines($project, $v['lines'], $v['currency'], $v['rate']);
            $fields['lines'] = json_encode($lines, JSON_THROW_ON_ERROR);
            $fields['total_idr'] = (string) array_reduce($lines, fn (BigDecimal $sum, array $line) => $sum->plus($line['idr']), BigDecimal::zero());
            $fields += ['updated_by' => $user->id, 'status' => 'pending', 'updated_at' => now()];
            if ($existing) {
                $id = $existing->id;
                DB::table(M::ORDERS)->where('id', $id)->update($fields + ['version' => $existing->version + 1]);
            } else {
                $id = DB::table(M::ORDERS)->insertGetId($fields + ['project_id' => $project, 'recorded_by' => $user->id, 'created_at' => now()]);
            }
            M::event($user, $project, $existing ? 'corrected' : 'recorded', $id, ['reason' => $v['reason'], 'before' => $existing, 'after' => $this->order($project, $id, lock: true)]);

            return $id;
        });

        return response()->json(['data' => ['id' => $id]], $order === null ? 201 : 200);
    }

    public function decide(Request $request, int $project, int $order): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'po.approve');
        abort_unless($user->hasRole('engineering_manager'), 403);
        M::ready();
        $v = $request->validate(['version' => 'required|integer|min:1', 'action' => 'required|in:approve,return,cancel', 'reason' => 'required|string|max:2000']);
        DB::transaction(function () use ($user, $project, $order, $v) {
            MaterialPlanning::project($user, $project, true);
            $row = $this->order($project, $order, lock: true);
            WorkScope::version($row, (int) $v['version']);
            abort_if(in_array((int) $user->id, [(int) $row->recorded_by, (int) $row->updated_by], true), 403, 'Keputusan memerlukan pemeriksa independen.');
            $movements = DB::table(M::RECEIPTS)->where('order_id', $order)->orderBy('id')->lockForUpdate()->get();
            if ($v['action'] === 'cancel') {
                abort_if($row->status === 'cancelled' || $movements->contains('status', 'pending')
                    || $movements->groupBy('line')->contains(fn ($m) => ! M::received($m)->isZero()), 409, 'Selesaikan penerimaan dan retur sebelum membatalkan PO.');
            } elseif ($v['action'] === 'return') {
                abort_unless($row->status === 'pending' || ($row->status === 'approved' && $movements->isEmpty()), 409, 'PO tidak dapat dikembalikan pada status ini.');
            } else {
                abort_unless($row->status === 'pending', 409, 'PO tidak menunggu keputusan.');
                M::lines($project, M::decode($row->lines), $row->currency, $row->rate);
                M::evidence($project, (int) $row->evidence_id);
            }
            $status = ['approve' => 'approved', 'return' => 'returned', 'cancel' => 'cancelled'][$v['action']];
            DB::table(M::ORDERS)->where('id', $order)->update(['status' => $status, 'version' => $row->version + 1, 'updated_at' => now()]);
            M::event($user, $project, $status, $order, ['reason' => $v['reason'], 'from' => $row->status, 'to' => $status, 'version' => $row->version + 1]);
        });

        return response()->json(['data' => ['id' => $order]]);
    }

    public function receipt(Request $request, int $project, int $order): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'receipts.record');
        abort_unless(WorkScope::hasTeamAccess($user, 'project', $project), 403);
        M::ready();
        $v = $request->validate([
            'line' => 'required|integer|min:0',
            'reference' => 'required|string|max:120',
            'occurred_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(),
            'kind' => 'required|in:receipt,return',
            'quantity' => ['required', 'string', 'numeric', BudgetAmounts::QUANTITY, 'gt:0'],
            'evidence_id' => 'required|integer|min:1',
            'reason' => 'required|string|max:2000',
        ]);
        $id = DB::transaction(function () use ($user, $project, $order, $v) {
            MaterialPlanning::project($user, $project, true);
            $row = $this->order($project, $order, lock: true);
            abort_unless($row->status === 'approved', 409, 'PO harus disetujui lebih dahulu.');
            abort_unless(isset(M::decode($row->lines)[$v['line']]) && $v['occurred_on'] >= $row->ordered_on, 422, 'Item atau tanggal transaksi tidak sesuai PO.');
            M::evidence($project, (int) $v['evidence_id']);
            abort_if(DB::table(M::RECEIPTS)->where('order_id', $order)->where('line', $v['line'])
                ->where('kind', $v['kind'])->where('reference', $v['reference'])->where('active', true)->lockForUpdate()->first(['id']) !== null, 409, 'Referensi transaksi sudah tercatat pada item PO.');
            $fields = $v;
            unset($fields['reason']);
            $id = DB::table(M::RECEIPTS)->insertGetId($fields + ['order_id' => $order, 'recorded_by' => $user->id, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            M::event($user, $project, 'movement_recorded', $order, ['receipt_id' => $id, 'reason' => $v['reason']]);

            return $id;
        });

        return response()->json(['data' => ['id' => $id]], 201);
    }

    public function verify(Request $request, int $project, int $order, int $receipt): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'receipts.verify');
        M::ready();
        $v = $request->validate(['action' => 'required|in:verify,reject,void', 'reason' => 'required|string|max:2000']);
        DB::transaction(function () use ($user, $project, $order, $receipt, $v) {
            WorkScope::lead($user, MaterialPlanning::project($user, $project, true));
            abort_unless($this->order($project, $order, lock: true)->status === 'approved', 409);
            $query = DB::table(M::RECEIPTS)->where('order_id', $order);
            $row = (clone $query)->where('id', $receipt)->lockForUpdate()->firstOrFail();
            abort_if((int) $row->recorded_by === (int) $user->id, 403, 'Verifikasi memerlukan pemeriksa independen.');
            abort_unless($row->status === ($v['action'] === 'void' ? 'verified' : 'pending'), 409, 'Status transaksi sudah berubah.');
            $status = ['verify' => 'verified', 'reject' => 'rejected', 'void' => 'voided'][$v['action']];
            if ($status === 'verified') {
                M::evidence($project, (int) $row->evidence_id);
            }
            if ($status !== 'rejected') {
                $transactions = $query->where('line', $row->line)->where(fn ($q) => $q->where('status', 'verified')->orWhere('id', $receipt))
                    ->orderBy('occurred_on')->orderBy('id')->lockForUpdate()->get();
                $net = BigDecimal::zero();
                foreach ($transactions as $transaction) {
                    if ($status === 'voided' && $transaction->id === $row->id) {
                        continue;
                    }
                    $net = $transaction->kind === 'return' ? $net->minus($transaction->quantity) : $net->plus($transaction->quantity);
                    abort_if($net->isNegative(), 409, 'Retur melebihi penerimaan terverifikasi pada tanggal transaksi.');
                }
            }
            DB::table(M::RECEIPTS)->where('id', $receipt)->update(['status' => $status, 'active' => $status === 'verified' ? true : null, 'updated_at' => now()]);
            M::event($user, $project, 'movement_'.$status, $order, ['receipt_id' => $receipt, 'reason' => $v['reason']]);
        });

        return response()->json(['data' => ['id' => $receipt]]);
    }

    public function history(Request $request, int $project, int $order): JsonResponse
    {
        $user = $request->user();
        WorkScope::readRecord($user, 'project', $project);
        Access::requireRead($user, 'po.view');
        M::ready();
        $this->order($project, $order);
        $operational = WorkScope::hasOperationalAccess($user, 'project', $project);
        $page = DB::table('engineering_audit as audit')->join('users as actor', 'actor.id', '=', 'audit.actor_id')
            ->where('audit.entity', 'project')->where('audit.entity_id', $project)
            ->where('audit.action', 'like', 'manual_procurement_%')->where('audit.changes->order_id', $order)
            ->orderByDesc('audit.id')->paginate(25, ['audit.id', 'audit.action', 'audit.changes', 'actor.name as actor', 'audit.created_at']);

        $prices = $operational || Access::monitorsBusiness($user);

        return ProjectPlanController::collection($page, function ($row) use ($operational, $prices) {
            $changes = M::decode($row->changes);
            foreach (['before', 'after'] as $side) {
                if (! isset($changes[$side])) {
                    continue;
                }
                if (! $operational) {
                    unset($changes[$side]['evidence_id']);
                }
                if (! $prices) {
                    unset($changes[$side]['rate'], $changes[$side]['total_idr']);
                    if (isset($changes[$side]['lines'])) {
                        $changes[$side]['lines'] = json_encode(array_map($this->withoutPrices(...), M::decode($changes[$side]['lines'])), JSON_THROW_ON_ERROR);
                    }
                }
            }
            $row->changes = $changes;

            return $row;
        });
    }

    private function withoutPrices(array $line): array
    {
        unset($line['unit_price'], $line['amount'], $line['idr'], $line['discount'], $line['extra'], $line['vat'], $line['vat_noncreditable']);

        return $line;
    }

    private function order(int $project, int $id, bool $lock = false): object
    {
        return DB::table(M::ORDERS)->where('project_id', $project)->where('id', $id)->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }
}
