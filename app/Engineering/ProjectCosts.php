<?php

namespace App\Engineering;

use Brick\Math\BigDecimal as D;
use Brick\Math\RoundingMode as R;
use Illuminate\Support\Facades\DB;

final class ProjectCosts
{
    public static function summary(int $projectId, int $year): array
    {
        $budget = PoCostLedger::budget($projectId, $year);
        $actual = PoCostLedger::actual($projectId, $year);
        $entries = DB::table('engineering_po_allocations as a')->join('engineering_po_lines as l', 'l.id', 'a.po_line_id')
            ->join('engineering_purchase_orders as po', 'po.id', 'l.purchase_order_id')
            ->join('engineering_spp_items as i', 'i.id', 'a.spp_item_id')->join('engineering_spps as s', 's.id', 'i.spp_id')
            ->leftJoin('engineering_cost_entries as e', 'e.allocation_id', 'a.id')
            ->where('s.project_id', $projectId)->whereBetween('po.issued_on', ["$year-01-01", "$year-12-31"])
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('engineering_po_cost_revisions as r')->whereColumn('r.purchase_order_id', 'po.id')->where('r.status', 'approved'))
            ->selectRaw('a.id as allocation_id, l.purchase_order_id, a.budget_line_id, a.quantity, COALESCE(SUM(e.delta_idr), 0) as actual_idr')
            ->groupBy('a.id', 'l.purchase_order_id', 'a.budget_line_id', 'a.quantity')->orderBy('a.id')->get();
        $net = DeliveryQuantities::balances($entries->pluck('allocation_id')->all())['net'];
        $outstandingValue = D::zero();
        $reconciled = true;
        $expected = [];
        foreach ($entries->pluck('purchase_order_id')->unique() as $poId) {
            $event = DB::table('engineering_po_cost_events')->where('purchase_order_id', $poId)->whereIn('action', ['approve', 'cancel'])->orderByDesc('version')->first();
            $snapshot = $event ? json_decode($event->snapshot, true, 64, JSON_THROW_ON_ERROR) : [];
            if ($event?->action === 'cancel') {
                foreach ($snapshot['allocations'] as $a) {
                    $expected[(int) $a['allocation_id']] = $a['retained_actual_idr'];
                }
            } else {
                foreach ($snapshot['values'] ?? [] as $id => $a) {
                    $expected[(int) $id] = $a['idr'];
                }
            }
            if ($event && ! hash_equals($event->snapshot_hash, hash('sha256', $event->snapshot))) {
                $reconciled = false;
            }
        }
        $rows = [];
        $rowActual = D::zero();
        foreach ($entries as $entry) {
            $quantity = D::of($entry->quantity);
            $received = $net[$entry->allocation_id] ?? D::zero();
            $outstanding = $quantity->minus($received);
            $amount = D::of($entry->actual_idr);
            $rowActual = $rowActual->plus($amount);
            $waiting = $quantity->isZero() ? D::zero()->toScale(0) : $amount->multipliedBy($outstanding)->dividedBy($quantity, 0, R::HalfUp);
            $outstandingValue = $outstandingValue->plus($waiting);
            if (! $amount->isEqualTo($expected[$entry->allocation_id] ?? '-1')) {
                $reconciled = false;
            }
            $rows[] = ['allocation_id' => (string) $entry->allocation_id, 'purchase_order_id' => (string) $entry->purchase_order_id,
                'budget_line_id' => (string) $entry->budget_line_id, 'actual_idr' => (string) $amount,
                'ordered_quantity' => BudgetAmounts::value($quantity, 4), 'net_received_quantity' => BudgetAmounts::value($received, 4),
                'outstanding_quantity' => BudgetAmounts::value($outstanding, 4), 'unreceived_value_idr' => (string) $waiting];
        }
        if (! $rowActual->isEqualTo($actual)) {
            $reconciled = false;
        }
        $pending = D::zero();
        $unknown = 0;
        $items = DB::table('engineering_spp_items as i')->join('engineering_spps as s', 's.id', 'i.spp_id')
            ->join('engineering_budget_lines as b', 'b.id', 'i.budget_line_id')->join('engineering_funding_years as y', 'y.id', 'b.funding_year_id')
            ->where('s.project_id', $projectId)->where('s.status', '!=', 'cancelled')->where('i.active', true)->where('y.year', $year)
            ->orderBy('i.id')->get(['i.id', 'i.quantity', 'i.estimate_unit_price']);
        $covered = DB::table('engineering_po_allocations as a')->whereIn('a.spp_item_id', $items->pluck('id'))
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('engineering_cost_entries as e')->whereColumn('e.allocation_id', 'a.id'))
            ->selectRaw('a.spp_item_id, SUM(a.quantity) as quantity')->groupBy('a.spp_item_id')->pluck('quantity', 'spp_item_id');
        foreach ($items as $item) {
            $remaining = D::of($item->quantity)->minus($covered[$item->id] ?? 0);
            if (! $remaining->isPositive()) {
                continue;
            }
            if ($item->estimate_unit_price === null) {
                $unknown++;
            } else {
                $pending = $pending->plus($remaining->multipliedBy($item->estimate_unit_price));
            }
        }
        $pending = $pending->toScale(0, R::HalfUp);

        return ['project_id' => (string) $projectId, 'fiscal_year' => $year, 'currency' => 'IDR',
            'budget_idr' => BudgetAmounts::value($budget, 0), 'actual_idr' => (string) $actual,
            'available_idr' => BudgetAmounts::value($budget->minus($actual), 0),
            'pending_known_idr' => (string) $pending, 'pending_unknown_items' => $unknown,
            'forecast_complete' => $unknown === 0, 'forecast_idr' => $unknown ? null : (string) $actual->plus($pending),
            'forecast_available_idr' => $unknown ? null : BudgetAmounts::value($budget->minus($actual)->minus($pending), 0),
            'early_warning' => $actual->plus($pending)->isGreaterThan($budget), 'reconciled' => $reconciled,
            'unreceived_value_idr' => (string) $outstandingValue, 'allocations' => $rows,
            'generated_at' => now()->utc()->toISOString()];
    }
}
