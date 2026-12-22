<?php

namespace App\Engineering;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder as ProjectScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DeliveryQuantities
{
    public static function allocations(int $projectId): Builder
    {
        return self::source()->where('spp.project_id', $projectId);
    }

    public static function overdue(ProjectScope $projects, string $today): Builder
    {
        $received = DB::table('engineering_material_receipt_items as received')
            ->join('engineering_material_receipts as receipt', 'receipt.id', '=', 'received.receipt_id')
            ->whereColumn('received.allocation_id', 'allocation.id')->where('receipt.status', 'verified')
            ->selectRaw('COALESCE(ROUND(SUM(CASE WHEN receipt.source_receipt_id IS NULL THEN received.quantity ELSE -received.quantity END), 4), 0)');
        $expected = DeliverySchedule::entries()->select('expected_on')->whereColumn('allocation_id', 'allocation.id')->latest('id')->limit(1);

        return self::source()->whereIn('spp.project_id', $projects->select('id'))
            ->where($expected, '<', $today)->where('allocation.quantity', '>', $received);
    }

    private static function source(): Builder
    {
        return DB::table('engineering_po_allocations as allocation')
            ->join('engineering_po_lines as line', 'line.id', '=', 'allocation.po_line_id')
            ->join('engineering_purchase_orders as po', 'po.id', '=', 'line.purchase_order_id')
            ->join('engineering_spp_items as item', 'item.id', '=', 'allocation.spp_item_id')
            ->join('engineering_spps as spp', 'spp.id', '=', 'item.spp_id');
    }

    public static function balances(array $allocationIds, ?int $sourceReceiptId = null, bool $lock = false): array
    {
        $records = DB::table('engineering_material_receipt_items as item')
            ->join('engineering_material_receipts as receipt', 'receipt.id', '=', 'item.receipt_id')
            ->whereIn('item.allocation_id', $allocationIds)->where('receipt.status', 'verified')
            ->orderBy('item.allocation_id')->orderBy('item.id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['item.allocation_id', 'item.quantity', 'receipt.id as receipt_id', 'receipt.source_receipt_id']);

        $net = [];
        $returnable = [];
        foreach ($records as $row) {
            $id = $row->allocation_id;
            $quantity = BigDecimal::of((string) $row->quantity);
            $delta = $row->source_receipt_id === null ? $quantity : $quantity->negated();
            $net[$id] = ($net[$id] ?? BigDecimal::zero())->plus($delta);
            if ($sourceReceiptId !== null && ((int) $row->receipt_id === $sourceReceiptId || (int) $row->source_receipt_id === $sourceReceiptId)) {
                $returnable[$id] = ($returnable[$id] ?? BigDecimal::zero())->plus($delta);
            }
        }

        return ['net' => $net, 'returnable' => $returnable];
    }
}
