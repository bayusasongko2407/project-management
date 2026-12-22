<?php

namespace App\Engineering;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class Organization
{
    private const SNAPSHOT_COLUMNS = [
        'd.id as department_id', 'd.code as department_code', 'd.name as department_name',
        'v.id as division_id', 'v.code as division_code', 'v.name as division_name',
        'p.id as plant_id', 'p.code as plant_code', 'p.budget_prefix', 'p.name as plant_name',
    ];

    public static function available(): bool
    {
        return Schema::hasTable('engineering_opes');
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Migrasi work management belum diterapkan. Data trial tidak diubah otomatis.');
    }

    public static function snapshot(int $departmentId, bool $locking = false): array
    {
        $row = self::activeSnapshot($departmentId, $locking);
        if (! $row) {
            throw ValidationException::withMessages(['department_id' => 'Pilih Departemen dengan Divisi dan Plant aktif.']);
        }

        return $row;
    }

    public static function activeSnapshot(int $departmentId, bool $locking = false): ?array
    {
        $query = self::activeHierarchy()->where('d.id', $departmentId);
        if ($locking) {
            $query->lockForUpdate();
        }
        $row = $query->first(self::SNAPSHOT_COLUMNS);

        return $row ? (array) $row : null;
    }

    public static function projectAreas(): array
    {
        return self::activeHierarchy()->orderBy('p.code')->orderBy('v.code')->orderBy('d.name')->orderBy('d.id')
            ->get(self::SNAPSHOT_COLUMNS)->all();
    }

    private static function activeHierarchy(): Builder
    {
        return self::hierarchy()->where('d.active', true)->where('v.active', true)->where('p.active', true);
    }

    private static function hierarchy(): Builder
    {
        return DB::table('engineering_departments as d')->join('engineering_divisions as v', 'v.id', '=', 'd.division_id')
            ->join('engineering_plants as p', 'p.id', '=', 'v.plant_id');
    }

    public static function lockDefault(): int
    {
        return (int) json_decode(self::lockSetting('default_department_id')->value, true, 512, JSON_THROW_ON_ERROR);
    }

    public static function preventDefaultDeactivation(string $type, int $id, int $default, bool $lock = true): void
    {
        $column = match ($type) {
            'plants' => 'p.id',
            'divisions' => 'v.id',
            'departments' => 'd.id',
        };
        abort_if($default && self::hierarchy()->where('d.id', $default)->where($column, $id)->when($lock, fn ($q) => $q->lockForUpdate())->first(['d.id']), 409,
            'Ubah departemen default Engineering sebelum menonaktifkan bagian organisasi ini.');
    }

    public static function requireActiveParent(string $field, int $id, bool $lock = true): void
    {
        $parent = $field === 'plant_id'
            ? DB::table('engineering_plants as p')->where('p.id', $id)
            : DB::table('engineering_divisions as v')->join('engineering_plants as p', 'p.id', '=', 'v.plant_id')
                ->where('v.id', $id)->where('v.active', true);
        if (! $parent->where('p.active', true)->when($lock, fn ($q) => $q->lockForUpdate())->first(['p.id'])) {
            throw ValidationException::withMessages([$field => 'Pilih induk dengan hierarki organisasi aktif.']);
        }
    }

    public static function setting(string $key, mixed $default = null): mixed
    {
        $value = DB::table('engineering_settings')->where('key', $key)->value('value');

        return $value === null ? $default : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    public static function set(string $key, mixed $value, int $actor, int $version): void
    {
        $row = self::lockSetting($key);
        abort_unless((int) $row->version === $version, 409, 'Konfigurasi berubah. Muat ulang.');
        DB::table('engineering_settings')->where('key', $key)->update(['value' => json_encode($value, JSON_THROW_ON_ERROR), 'version' => $version + 1, 'actor_id' => $actor, 'updated_at' => now()]);
        Audit::record($actor, 'configure_'.$key, 'settings', 0, ['version' => $version + 1, 'value' => $value]);
    }

    public static function lockSetting(string $key): object
    {
        DB::table('engineering_settings')->upsert(
            ['key' => $key, 'value' => 'null', 'version' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['key'],
            ['key'],
        );

        return DB::table('engineering_settings')->where('key', $key)->lockForUpdate()->firstOrFail();
    }
}
