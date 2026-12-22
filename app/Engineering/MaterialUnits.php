<?php

namespace App\Engineering;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class MaterialUnits
{
    public const KEY = 'material_units';

    public const LIMIT = 200;

    private const DEFAULTS = [
        ['code' => 'PCS', 'name' => 'Buah', 'group' => 'Jumlah', 'order' => 10, 'active' => true],
        ['code' => 'SET', 'name' => 'Set', 'group' => 'Jumlah', 'order' => 20, 'active' => true],
        ['code' => 'UNIT', 'name' => 'Unit', 'group' => 'Jumlah', 'order' => 30, 'active' => true],
        ['code' => 'M', 'name' => 'Meter', 'group' => 'Panjang', 'order' => 40, 'active' => true],
        ['code' => 'KG', 'name' => 'Kilogram', 'group' => 'Berat', 'order' => 50, 'active' => true],
        ['code' => 'L', 'name' => 'Liter', 'group' => 'Volume', 'order' => 60, 'active' => true],
    ];

    public static function catalog(?object $row = null): array
    {
        $row ??= DB::table('engineering_settings')->where('key', self::KEY)->first(['value', 'version']);

        return ['version' => (int) ($row->version ?? 0), 'value' => self::units($row)];
    }

    public static function active(): array
    {
        return array_values(array_filter(self::catalog()['value'], fn (array $unit) => $unit['active']));
    }

    public static function lockCatalog(): object
    {
        return Organization::lockSetting(self::KEY);
    }

    public static function code(object $catalog, string $requested, ?string $current, string $field = 'unit'): string
    {
        if ($requested === $current) {
            return $requested;
        }

        $code = strtoupper($requested);
        foreach (self::units($catalog) as $unit) {
            if ($unit['active'] && $unit['code'] === $code) {
                return $code;
            }
        }

        throw ValidationException::withMessages([$field => 'Pilih satuan material aktif dari master.']);
    }

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'code' => OrganizationMaster::codeRules(),
            $prefix.'name' => 'required|string|max:100',
            $prefix.'group' => 'nullable|string|max:60',
            $prefix.'order' => 'required|integer|min:0|max:9999',
            $prefix.'active' => 'required|boolean',
        ];
    }

    public static function attributes(array $unit): array
    {
        return [
            'code' => strtoupper($unit['code']),
            'name' => $unit['name'],
            'group' => $unit['group'] ?? null,
            'order' => (int) $unit['order'],
            'active' => (bool) $unit['active'],
        ];
    }

    public static function replace(array $units, int $actor, int $version, string $reason): void
    {
        $catalog = self::lockCatalog();
        abort_unless((int) $catalog->version === $version, 409, 'Master satuan berubah. Muat ulang.');
        $units = array_map(self::attributes(...), $units);
        $codes = array_column($units, 'code');
        if (count($codes) !== count(array_unique($codes))) {
            throw ValidationException::withMessages(['value' => 'Kode satuan tidak boleh berulang.']);
        }
        $removed = array_diff(array_column(self::units($catalog), 'code'), $codes);
        if ($removed) {
            foreach (['engineering_material_versions', 'engineering_spp_items', 'engineering_po_lines'] as $table) {
                if (Schema::hasTable($table) && DB::table($table)->whereIn('unit', $removed)->lockForUpdate()->first(['id'])) {
                    abort(409, 'Satuan yang pernah dipakai pada dokumen hanya dapat dinonaktifkan.');
                }
            }
            foreach ($removed as $code) {
                $unit = json_encode(['unit' => strtolower($code)], JSON_THROW_ON_ERROR);
                if (Schema::hasTable(ManualProcurement::ORDERS)
                    && DB::table(ManualProcurement::ORDERS)->whereRaw('JSON_CONTAINS(LOWER(`lines`), ?) = 1', [$unit])->lockForUpdate()->first(['id'])) {
                    abort(409, 'Satuan yang pernah dipakai pada PO hanya dapat dinonaktifkan.');
                }
                // Before/after snapshots store the PO line array as a JSON string.
                if (DB::table('engineering_audit')->whereIn('action', ['manual_procurement_recorded', 'manual_procurement_corrected'])
                    ->where(fn ($query) => $query
                        ->whereRaw("JSON_CONTAINS(LOWER(JSON_UNQUOTE(JSON_EXTRACT(changes, '$.before.lines'))), ?) = 1", [$unit])
                        ->orWhereRaw("JSON_CONTAINS(LOWER(JSON_UNQUOTE(JSON_EXTRACT(changes, '$.after.lines'))), ?) = 1", [$unit]))
                    ->lockForUpdate()->first(['id'])) {
                    abort(409, 'Satuan yang pernah dipakai pada histori PO hanya dapat dinonaktifkan.');
                }
            }
        }

        Organization::set(self::KEY, $units, $actor, $version);
        Audit::record($actor, 'settings_reason', 'settings', 0, ['key' => self::KEY, 'reason' => $reason, 'version' => $version + 1]);
    }

    private static function units(?object $row): array
    {
        $units = json_decode($row->value ?? 'null', true, 512, JSON_THROW_ON_ERROR) ?? self::DEFAULTS;
        usort($units, fn (array $a, array $b) => [$a['order'], $a['code']] <=> [$b['order'], $b['code']]);

        return $units;
    }
}
