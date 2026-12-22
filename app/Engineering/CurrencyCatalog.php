<?php

namespace App\Engineering;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** @phpstan-type CurrencyEntry array{code: string, name: string, symbol: string, order: int, active: bool} */
final class CurrencyCatalog
{
    public const KEY = 'currencies';

    public const LIMIT = 200;

    private const DEFAULTS = [
        ['code' => 'IDR', 'name' => 'Rupiah Indonesia', 'symbol' => 'Rp', 'order' => 10, 'active' => true],
        ['code' => 'USD', 'name' => 'Dolar Amerika Serikat', 'symbol' => 'US$', 'order' => 20, 'active' => true],
        ['code' => 'SGD', 'name' => 'Dolar Singapura', 'symbol' => 'S$', 'order' => 30, 'active' => true],
        ['code' => 'EUR', 'name' => 'Euro', 'symbol' => '€', 'order' => 40, 'active' => true],
        ['code' => 'JPY', 'name' => 'Yen Jepang', 'symbol' => '¥', 'order' => 50, 'active' => true],
        ['code' => 'CNY', 'name' => 'Yuan Tiongkok', 'symbol' => 'CN¥', 'order' => 60, 'active' => true],
        ['code' => 'MYR', 'name' => 'Ringgit Malaysia', 'symbol' => 'RM', 'order' => 70, 'active' => true],
        ['code' => 'AUD', 'name' => 'Dolar Australia', 'symbol' => 'A$', 'order' => 80, 'active' => true],
        ['code' => 'GBP', 'name' => 'Pound Sterling', 'symbol' => '£', 'order' => 90, 'active' => true],
    ];

    private const ORDER_TABLES = ['engineering_manual_orders', 'engineering_purchase_orders'];

    /** @return array{version: int, value: list<CurrencyEntry>} */
    public static function catalog(): array
    {
        $row = self::setting();
        $currencies = self::values($row);
        // Display and preserve codes already recorded before the master existed.
        $known = array_column($currencies, 'code');
        foreach (self::ORDER_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (DB::table($table)->distinct()->pluck('currency') as $code) {
                if (is_string($code) && preg_match('/^[A-Z]{3}$/D', $code) && ! in_array($code, $known, true)) {
                    $currencies[] = ['code' => $code, 'name' => $code, 'symbol' => $code, 'order' => 9999, 'active' => false];
                    $known[] = $code;
                }
            }
        }
        usort($currencies, fn (array $a, array $b) => [$a['order'], $a['code']] <=> [$b['order'], $b['code']]);

        return ['version' => (int) ($row->version ?? 0), 'value' => $currencies];
    }

    /** @return list<CurrencyEntry> */
    public static function options(): array
    {
        $currencies = self::values(self::setting());
        usort($currencies, fn (array $a, array $b) => [$a['order'], $a['code']] <=> [$b['order'], $b['code']]);

        return $currencies;
    }

    /** @return array<string, string> */
    public static function symbols(): array
    {
        return array_column(self::values(self::setting()), 'symbol', 'code');
    }

    public static function formats(): array
    {
        return array_filter(array_map(fn (array $entry) => array_intersect_key($entry, array_flip([
            'decimal_places', 'decimal_separator', 'group_separator',
        ])), array_column(self::values(self::setting()), null, 'code')));
    }

    public static function code(object $row, string $requested, ?string $current = null): string
    {
        if ($requested === $current) {
            return $requested; // A correction can preserve its historical currency.
        }
        foreach (self::values($row) as $currency) {
            if ($currency['active'] && $currency['code'] === $requested) {
                return $requested;
            }
        }
        throw ValidationException::withMessages(['currency' => 'Pilih mata uang aktif dari master.']);
    }

    /** @param list<CurrencyEntry> $currencies */
    public static function replace(array $currencies, int $actor, int $version, string $reason): void
    {
        $row = Organization::lockSetting(self::KEY);
        abort_unless((int) ($row->version ?? -1) === $version, 409, 'Master mata uang berubah. Muat ulang.');
        $old = array_column(self::values($row), null, 'code');
        $formatKeys = array_flip(['decimal_places', 'decimal_separator', 'group_separator']);
        $currencies = array_map(fn (array $currency) => [
            'code' => strtoupper($currency['code']), 'name' => trim($currency['name']), 'symbol' => trim($currency['symbol']),
            'order' => (int) $currency['order'], 'active' => (bool) $currency['active'],
        ] + array_intersect_key($currency + ($old[$currency['code']] ?? []), $formatKeys), $currencies);
        foreach ($currencies as $index => $currency) {
            if (isset($currency['decimal_places'])) {
                $currencies[$index]['decimal_places'] = (int) $currency['decimal_places'];
            }
            if (($currency['decimal_separator'] ?? 'comma') === ($currency['group_separator'] ?? 'dot')) {
                throw ValidationException::withMessages(['value.'.$index.'.group_separator' => 'Pemisah desimal dan ribuan harus berbeda.']);
            }
        }
        $codes = array_column($currencies, 'code');
        if (count($codes) !== count(array_unique($codes))) {
            throw ValidationException::withMessages(['value' => 'Kode mata uang tidak boleh berulang.']);
        }
        if (! collect($currencies)->contains(fn ($currency) => $currency['code'] === 'IDR' && $currency['active'])) {
            throw ValidationException::withMessages(['value' => 'IDR adalah mata uang dasar dan harus tetap aktif.']);
        }
        // The setting row serializes new PO records against master deletion.
        foreach (self::ORDER_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->whereNotIn('currency', $codes)->lockForUpdate()->first(['id'])) {
                abort(409, 'Mata uang yang pernah dipakai pada PO hanya dapat dinonaktifkan.');
            }
        }
        Organization::set(self::KEY, $currencies, $actor, $version);
        Audit::record($actor, 'settings_reason', 'settings', 0, ['key' => self::KEY, 'reason' => $reason, 'version' => $version + 1]);
    }

    private static function setting(): ?object
    {
        return Schema::hasTable('engineering_settings') ? DB::table('engineering_settings')->where('key', self::KEY)->first(['value', 'version']) : null;
    }

    /** @return list<CurrencyEntry> */
    private static function values(?object $row): array
    {
        return json_decode($row->value ?? 'null', true, 512, JSON_THROW_ON_ERROR) ?? self::DEFAULTS;
    }
}
