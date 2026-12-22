<?php

namespace App\Engineering;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrganizationMaster
{
    public static function table(string $type): string
    {
        return match ($type) {
            'plants' => 'engineering_plants',
            'divisions' => 'engineering_divisions',
            'departments' => 'engineering_departments',
            default => abort(404),
        };
    }

    public static function rules(string $type): array
    {
        return [
            'code' => self::codeRules(),
            'name' => 'required|string|max:120',
            'active' => 'required|boolean',
        ] + match ($type) {
            'plants' => ['budget_prefix' => 'required|string|max:40', 'address' => 'nullable|string|max:2000'],
            'divisions' => ['plant_id' => 'required|integer|min:1'],
            'departments' => ['division_id' => 'required|integer|min:1'],
        };
    }

    public static function codeRules(): array
    {
        return ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9_-]*$/D'];
    }

    public static function attributes(string $type, array $input): array
    {
        $values = array_intersect_key($input, self::rules($type));
        $values['code'] = strtoupper($values['code']);
        $values['active'] = (bool) $values['active'];

        return $values;
    }

    public static function check(string $type, array $values, ?object $old, int $default, bool $lock): void
    {
        if ($old && ! $values['active']) {
            Organization::preventDefaultDeactivation($type, (int) $old->id, $default, $lock);
        }

        $parent = self::parent($type);
        if ($parent !== null) {
            abort_if($old && (int) $old->{$parent} !== (int) $values[$parent], 409, 'Induk organisasi existing tidak dapat dipindahkan. Nonaktifkan dan buat master baru.');
            if (! $old || $values['active']) {
                Organization::requireActiveParent($parent, (int) $values[$parent], $lock);
            }
        }
        $siblings = DB::table(self::table($type))
            ->when($parent, fn ($q) => $q->where($parent, $values[$parent]))
            ->when($old, fn ($q) => $q->where('id', '!=', $old->id))
            ->when($lock, fn ($q) => $q->lockForUpdate());
        if ((clone $siblings)->where('code', $values['code'])->first(['id'])) {
            throw ValidationException::withMessages(['code' => 'Kode sudah digunakan pada induk yang sama.']);
        }
        abort_if($type === 'departments' && $siblings->where('name_key', mb_strtolower(trim($values['name'])))->first(['id']), 409, 'Nama Departemen sudah digunakan.');
    }

    public static function save(string $type, array $input, ?int $id, int $actor, int $default): array
    {
        $table = self::table($type);
        $old = $id === null ? null : DB::table($table)->where('id', $id)->lockForUpdate()->firstOrFail();
        if ($old) {
            WorkScope::version($old, (int) $input['version']);
        }

        $values = self::attributes($type, $input);
        self::check($type, $values, $old, $default, true);
        $values['version'] = $old ? (int) $old->version + 1 : 1;
        if ($type === 'departments') {
            $values['name_key'] = mb_strtolower(trim($values['name']));
        } else {
            $values['updated_at'] = now();
            if (! $old) {
                $values['created_at'] = now();
            }
        }
        try {
            if ($old) {
                DB::table($table)->where('id', $id)->update($values);
            } else {
                $id = DB::table($table)->insertGetId($values);
            }
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Kode atau nama sudah digunakan. Muat ulang daftar organisasi.');
        }
        Audit::record($actor, 'configure_organization', $type, $id, $values + ['reason' => $input['reason'], 'before' => $old ? (array) $old : null]);

        return ['id' => (string) $id, 'version' => $values['version']];
    }

    private static function parent(string $type): ?string
    {
        return match ($type) {
            'plants' => null,
            'divisions' => 'plant_id',
            'departments' => 'division_id',
        };
    }
}
