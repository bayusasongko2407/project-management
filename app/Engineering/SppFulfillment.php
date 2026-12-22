<?php

namespace App\Engineering;

use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class SppFulfillment
{
    public static function quantities(array $itemIds, bool $lock = false): array
    {
        $totals = [];
        $allocations = DB::table('engineering_po_allocations')->whereIn('spp_item_id', $itemIds)
            ->orderBy('spp_item_id')->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['spp_item_id', 'quantity']);
        foreach ($allocations as $allocation) {
            $id = $allocation->spp_item_id;
            $totals[$id] = ($totals[$id] ?? BigDecimal::zero())->plus((string) $allocation->quantity);
        }

        return $totals;
    }

    public static function outstandingItems(): Builder
    {
        return self::outstandingDemand()->selectRaw('1')->whereColumn('demand.spp_id', 'engineering_spps.id');
    }

    public static function outstandingDemand(): Builder
    {
        return DB::table('engineering_spp_items as demand')->where('demand.active', true)
            ->whereRaw('demand.quantity > COALESCE((SELECT ROUND(SUM(allocation.quantity), 4) FROM engineering_po_allocations as allocation WHERE allocation.spp_item_id = demand.id), 0)');
    }
}
