<?php

namespace App\Engineering;

use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class ManualProcurement
{
    public const ORDERS = 'engineering_manual_orders';

    public const RECEIPTS = 'engineering_manual_receipts';

    public static function ready(): void
    {
        abort_unless(Schema::hasTable(self::ORDERS) && Schema::hasTable(self::RECEIPTS), 503, 'Skema pencatatan PO mandiri belum tersedia.');
    }

    public static function sppItems(int $project, bool $lock = false): Collection
    {
        return DB::table('engineering_external_spp_items as i')
            ->join('engineering_external_spps as s', 's.id', '=', 'i.spp_id')
            ->join('engineering_material_versions as v', 'v.id', '=', 'i.item_version_id')
            ->join('engineering_material_items as item', 'item.id', '=', 'i.item_id')->join('engineering_material_rabs as rab', 'rab.id', '=', 'item.rab_id')->where('rab.project_id', $project)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['i.id', 'i.item_id', 'i.item_version_id', 'i.quantity', 'i.snapshot', 's.number', 's.status', 's.id as spp_id', 's.project_id as spp_project_id', 'rab.year', 'v.description', 'v.unit'])
            ->keyBy('id');
    }

    public static function evidence(int $project, int $id): void
    {
        $file = ProjectCompletion::proof($project, $id);
        abort_unless($file->purpose === 'operation', 422, 'Pilih bukti operasi privat pada Project ini.');
    }

    public static function lines(int $project, array $input, string $currency, string $rate): array
    {
        $items = self::sppItems($project, lock: true);

        return array_map(function (array $line, int $index) use ($items, $currency, $rate): array {
            $quantity = BigDecimal::of($line['quantity']);
            $allocated = BigDecimal::zero();
            $seen = [];
            $line['allocations'] = array_map(function (array $link, int $linkIndex) use ($items, $line, $index, &$allocated, &$seen): array {
                $item = $items->get($link['spp_item_id']);
                if (! ($item && $item->status === 'approved' && $item->unit === $line['unit']
                    && (! isset($link['item_version_id']) || (int) $link['item_version_id'] === (int) $item->item_version_id)
                    && ExternalSpp::lineActive(self::decode($item->snapshot)))) {
                    throw ValidationException::withMessages(["lines.$index.allocations.$linkIndex.spp_item_id" => 'Pilih item SPP disetujui, aktif, dan bersatuan sama pada Project ini.']);
                }
                if (isset($seen[$item->id])) {
                    throw ValidationException::withMessages(["lines.$index.allocations.$linkIndex.spp_item_id" => 'Satu item SPP hanya boleh muncul sekali per item PO.']);
                }
                $seen[$item->id] = true;
                $allocated = $allocated->plus($link['quantity']);

                return $link + ['spp_number' => $item->number, 'item_version_id' => $item->item_version_id];
            }, $line['allocations'] ?? [], array_keys($line['allocations'] ?? []));
            if ($allocated->isGreaterThan($quantity)) {
                throw ValidationException::withMessages(["lines.$index.quantity" => 'Alokasi melebihi kuantitas item PO.']);
            }
            if (! $allocated->isEqualTo($quantity) && blank($line['unlinked_reason'] ?? null)) {
                throw ValidationException::withMessages(["lines.$index.unlinked_reason" => 'Isi alasan untuk kuantitas yang belum tertaut.']);
            }
            $values = PoCostLedger::amounts((object) ['currency' => $currency], [
                'rate' => $rate,
                'allocations' => [[
                    'id' => 0, 'gross' => BudgetAmounts::subtotal($line['quantity'], $line['unit_price']),
                    'discount' => $line['discount'] ?? '0', 'extra' => $line['extra'] ?? '0',
                    'vat' => $line['vat'] ?? '0', 'vat_noncreditable' => (bool) ($line['vat_noncreditable'] ?? false),
                ]],
            ]);
            $line['amount'] = $values[0]['document_net'];
            $line['idr'] = $values[0]['idr'];

            return $line;
        }, $input, array_keys($input));
    }

    public static function decode(string $value): array
    {
        return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    public static function received(Collection $receipts): BigDecimal
    {
        $net = BigDecimal::zero();
        foreach ($receipts->where('status', 'verified') as $receipt) {
            $net = $receipt->kind === 'return' ? $net->minus($receipt->quantity) : $net->plus($receipt->quantity);
        }

        return $net;
    }

    public static function event(User $actor, int $project, string $action, int $order, array $changes): void
    {
        Audit::record($actor->id, 'manual_procurement_'.$action, 'project', $project, ['order_id' => $order] + $changes);
    }

    /** @return list<string> */
    public static function completionBlockers(int $project, bool $lock = false): array
    {
        if (! Schema::hasTable(self::ORDERS) || ! Schema::hasTable(self::RECEIPTS)) {
            return [];
        }
        $data = self::read($project, false, $lock);
        $blockers = [];
        foreach ($data['spp_items'] as $item) {
            if ($item->status === 'approved' && ! BigDecimal::of($item->remaining)->isZero()) {
                $blockers[] = 'spp_outstanding';
            }
        }
        foreach ($data['orders'] as $order) {
            if (in_array($order->status, ['pending', 'returned'], true)) {
                $blockers[] = 'po_decision_pending';
            }
            foreach ($order->lines as $line) {
                if ($line['receipts']->contains('status', 'pending')) {
                    $blockers[] = 'receipts_pending';
                }
                if ($order->status === 'approved' && ! BigDecimal::of($line['remaining'])->isZero()) {
                    $blockers[] = 'delivery_outstanding';
                }
                if ($order->status === 'approved') {
                    foreach ($line['allocations'] as $allocation) {
                        if ($allocation['reconciliation_required']) {
                            $blockers[] = 'spp_outstanding';
                        }
                    }
                }
            }
        }

        return array_values(array_unique($blockers));
    }

    public static function read(int $project, bool $operational, bool $lock = false): array
    {
        $items = self::sppItems($project, $lock);
        $orders = DB::table(self::ORDERS)->where('project_id', $project)->orderByDesc('id')->when($lock, fn ($query) => $query->lockForUpdate())->get();
        $receipts = DB::table(self::RECEIPTS)->whereIn('order_id', $orders->pluck('id'))->orderBy('id')->when($lock, fn ($query) => $query->lockForUpdate())->get()->groupBy('order_id');
        $coverage = [];
        $actual = [];
        $actualIdr = null;
        foreach ($orders as $order) {
            $order->source = 'manual';
            $order->lines = self::decode($order->lines);
            $movements = $receipts->get($order->id, collect())->groupBy('line');
            foreach ($order->lines as $key => &$line) {
                $net = self::received($movements->get($key, collect()));
                $line['received'] = (string) $net->toScale(4);
                $line['remaining'] = (string) BigDecimal::of($line['quantity'])->minus($net)->toScale(4);
                $line['reconciliation_required'] = BigDecimal::of($line['remaining'])->isNegative();
                $line['receipts'] = $movements->get($key, collect())->map(function (object $row) use ($operational) {
                    $row = clone $row;
                    if (! $operational) {
                        unset($row->evidence_id);
                    }

                    return $row;
                })->values();
                if ($order->status === 'approved') {
                    $actualIdr = ($actualIdr ?? BigDecimal::zero())->plus($line['idr']);
                    $actual[$order->currency] = ($actual[$order->currency] ?? BigDecimal::zero())->plus($line['amount']);
                    foreach ($line['allocations'] as &$allocation) {
                        $spp = $items->get($allocation['spp_item_id']);
                        $matches = $spp && $spp->status === 'approved' && $spp->unit === $line['unit']
                            && (int) $spp->item_version_id === (int) $allocation['item_version_id']
                            && ExternalSpp::lineActive(self::decode($spp->snapshot));
                        $allocation['reconciliation_required'] = ! $matches;
                        if ($matches) {
                            $id = $spp->id;
                            $coverage[$id] = ($coverage[$id] ?? BigDecimal::zero())->plus($allocation['quantity']);
                        }
                    }
                    unset($allocation);
                }
            }
            unset($line);
            if (! $operational) {
                unset($order->evidence_id);
            }
        }

        $sppItems = $items->filter(fn ($i) => $i->status !== 'cancelled' && ExternalSpp::lineActive(self::decode($i->snapshot)))
            ->map(function ($item) use ($coverage) {
                $ordered = $coverage[$item->id] ?? BigDecimal::zero();
                unset($item->snapshot);
                $item->ordered = (string) $ordered->toScale(4);
                $item->remaining = (string) BigDecimal::of($item->quantity)->minus($ordered)->toScale(4);

                return $item;
            })->values();

        return ['orders' => $orders, 'spp_items' => $sppItems, 'actual_idr' => $actualIdr === null ? null : (string) $actualIdr, 'actual_by_currency' => array_map(fn ($sum) => (string) $sum->toScale(2), $actual)];
    }
}
