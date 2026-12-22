<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class MasterTransfer
{
    public const COLUMNS = [
        'material_units' => ['code', 'name', 'group', 'order', 'active', 'version'],
        'plants' => ['code', 'name', 'budget_prefix', 'address', 'active', 'version'],
        'divisions' => ['plant_code', 'code', 'name', 'active', 'version'],
        'departments' => ['plant_code', 'division_code', 'code', 'name', 'active', 'version'],
    ];

    public function export(string $type): array
    {
        $state = $this->state($type);

        return array_map(fn (array $item) => $item['fields'] + ['version' => $item['version']], $state['rows']);
    }

    public function preview(User $actor, string $type, string $csv): array
    {
        $state = $this->state($type);
        $plan = $this->plan($type, $csv, $state);

        return [
            'rows' => array_column($plan['rows'], 'view'),
            'counts' => $plan['counts'],
            'basis' => $plan['counts']['error'] === 0 && $plan['counts']['create'] + $plan['counts']['update'] > 0
                ? $this->basis($actor, $type, $csv, $state) : null,
        ];
    }

    public function apply(User $actor, string $type, string $csv, string $basis, string $reason): array
    {
        $state = $this->state($type, true);
        abort_unless(hash_equals($this->basis($actor, $type, $csv, $state), $basis), 409, 'Berkas atau master berubah. Buat pratinjau baru sebelum menerapkan impor.');
        $plan = $this->plan($type, $csv, $state, true);
        $counts = $plan['counts'];
        abort_if($counts['error'] > 0 || $counts['create'] + $counts['update'] === 0, 422, 'Impor memerlukan perubahan yang valid pada pratinjau.');
        $changed = array_filter($plan['rows'], fn (array $row) => in_array($row['view']['action'], ['create', 'update'], true));
        if ($type === MaterialUnits::KEY) {
            $units = array_map(fn ($row) => $row['fields'], $state['rows']);
            foreach ($changed as $row) {
                $units[$row['key']] = $row['input'];
            }
            MaterialUnits::replace(array_values($units), $actor->id, $state['version'], $reason);
        } else {
            foreach ($changed as $row) {
                OrganizationMaster::save($type, $row['input'] + ['reason' => $reason, 'version' => $row['previous']['version'] ?? null],
                    $row['previous']['id'] ?? null, $actor->id, $state['default']);
            }
        }
        Audit::record($actor->id, 'master_import_applied', 'settings', 0, [
            'key' => $type, 'reason' => $reason, 'created' => $counts['create'], 'updated' => $counts['update'],
        ]);

        return $counts;
    }

    private function plan(string $type, string $csv, array $state, bool $lock = false): array
    {
        $rows = [];
        $counts = ['create' => 0, 'update' => 0, 'unchanged' => 0, 'error' => 0];
        $seen = [];
        $names = [];
        foreach (MasterCsv::read($csv, self::COLUMNS[$type]) as $line => $values) {
            $key = $values ? $this->key($type, $values) : '';
            $previous = $state['rows'][$key] ?? null;
            $view = ['line' => $line, 'key' => mb_substr($key, 0, 180), 'before' => $previous['fields'] ?? null, 'after' => null, 'errors' => []];
            $input = [];
            try {
                abort_if($values === null, 422, 'Jumlah kolom atau tanda kutip CSV pada baris ini tidak valid.');
                if (isset($seen[$key])) {
                    abort(422, 'Kode pada cakupan yang sama berulang di CSV, pertama pada baris '.$seen[$key].'.');
                }
                $seen[$key] = $line;
                $input = $this->row($type, $values, $state);
                $next = $this->display($type, $input, $values);
                $action = match (true) {
                    $previous === null => 'create',
                    $this->sameFields($previous['fields'], $next) => 'unchanged',
                    default => 'update',
                };
                $view['after'] = $next;
                if ($action !== 'unchanged') {
                    $this->check($type, $input, $values, $previous, $state, $counts, $names, $lock);
                }
            } catch (ValidationException|HttpExceptionInterface $e) {
                // Row errors are reported together. Database and infrastructure errors still abort the whole request.
                if ($e instanceof HttpExceptionInterface && ! in_array($e->getStatusCode(), [409, 422], true)) {
                    throw $e;
                }
                $action = 'error';
                $view['errors'] = $e instanceof ValidationException ? $e->validator->errors()->all() : [$e->getMessage()];
            }
            $counts[$action]++;
            $rows[] = compact('key', 'input', 'previous') + ['view' => $view + ['action' => $action]];
        }

        return compact('rows', 'counts');
    }

    private function check(string $type, array $input, array $values, ?array $previous, array $state, array $counts, array &$names, bool $lock): void
    {
        if ($previous === null) {
            abort_unless($values['version'] === '', 422, 'Kosongkan version untuk kode atau hierarki baru.');
        } else {
            abort_unless($values['version'] !== '' && (int) $values['version'] === $previous['version'], 409, 'Versi baris berubah atau kosong. Unduh ekspor terbaru sebelum memperbarui.');
        }
        if ($type === MaterialUnits::KEY) {
            abort_if($previous === null && count($state['rows']) + $counts['create'] >= MaterialUnits::LIMIT, 422, 'Master satuan hanya dapat memuat 200 kode.');
        } else {
            OrganizationMaster::check($type, $input, $previous['record'] ?? null, $state['default'], $lock);
            if ($type === 'departments') {
                $key = $input['division_id'].':'.mb_strtolower($input['name']);
                abort_if(isset($names[$key]), 422, 'Nama Departemen berulang dalam satu Divisi di CSV.');
                $names[$key] = true;
            }
        }
    }

    private function row(string $type, array $values, array $state): array
    {
        $values['active'] = match (strtolower($values['active'])) {
            'true', '1' => true,
            'false', '0' => false,
            default => throw ValidationException::withMessages(['active' => 'Isi active dengan 1 atau 0.']),
        };
        foreach (['group', 'address', 'version'] as $nullable) {
            if (($values[$nullable] ?? null) === '') {
                $values[$nullable] = null;
            }
        }

        if (in_array($type, ['divisions', 'departments'], true)) {
            $plant = $state['plants'][strtoupper($values['plant_code'])] ?? null;
            abort_unless($plant, 422, 'Kode Plant induk tidak ditemukan.');
            $values['plant_id'] = (int) $plant->id;
            if ($type === 'departments') {
                $division = $state['divisions'][$plant->id.':'.strtoupper($values['division_code'])] ?? null;
                abort_unless($division, 422, 'Kode Divisi tidak ditemukan pada Plant tersebut.');
                $values['division_id'] = (int) $division->id;
            }
        }
        $rules = $type === MaterialUnits::KEY ? MaterialUnits::rules() : OrganizationMaster::rules($type);
        $v = Validator::make($values, $rules + ['version' => 'nullable|integer|min:0'], [
            'required' => 'Kolom :attribute wajib diisi.', 'max.string' => 'Kolom :attribute maksimal :max karakter.',
            'regex' => 'Kolom :attribute harus berisi kode dengan huruf, angka, garis bawah atau tanda hubung.',
            'integer' => 'Kolom :attribute harus berupa bilangan bulat.',
            'max.numeric' => 'Nilai :attribute maksimal :max.', 'min.numeric' => 'Nilai :attribute minimal :min.',
        ])->validate();

        return $type === MaterialUnits::KEY ? MaterialUnits::attributes($v) : OrganizationMaster::attributes($type, $v);
    }

    private function state(string $type, bool $lock = false): array
    {
        Organization::ready();
        if ($type === MaterialUnits::KEY) {
            $catalog = MaterialUnits::catalog($lock ? MaterialUnits::lockCatalog() : null);
            $rows = [];
            foreach ($catalog['value'] as $unit) {
                $rows[$unit['code']] = ['fields' => $unit, 'version' => $catalog['version']];
            }

            return ['rows' => $rows, 'version' => $catalog['version']];
        }

        $default = $lock ? Organization::lockDefault() : (int) Organization::setting('default_department_id');
        $plantIds = DB::table('engineering_plants')->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get()->keyBy('id');
        $divisionIds = DB::table('engineering_divisions')->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get()->keyBy('id');
        $plants = $plantIds->keyBy(fn ($plant) => strtoupper($plant->code))->all();
        $divisions = $divisionIds->keyBy(fn ($division) => $division->plant_id.':'.strtoupper($division->code))->all();
        $records = match ($type) {
            'plants' => $plantIds,
            'divisions' => $divisionIds,
            'departments' => DB::table('engineering_departments')->whereNotNull('division_id')->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get(),
        };
        $rows = [];
        foreach ($records as $record) {
            $parents = [];
            if ($type !== 'plants') {
                $division = $type === 'departments' ? $divisionIds->get($record->division_id) : $record;
                $parents['plant_code'] = $plantIds->get($division->plant_id)->code;
                if ($type === 'departments') {
                    $parents['division_code'] = $division->code;
                }
            }
            $values = $this->display($type, OrganizationMaster::attributes($type, (array) $record), $parents);
            $rows[$this->key($type, $values)] = ['id' => (int) $record->id, 'fields' => $values, 'version' => (int) $record->version, 'record' => $record];
        }

        return compact('rows', 'default', 'plants', 'divisions');
    }

    private function display(string $type, array $input, array $parents): array
    {
        $result = [];
        foreach (self::COLUMNS[$type] as $field) {
            if ($field !== 'version') {
                $result[$field] = isset($parents[$field]) && ($field === 'plant_code' || $field === 'division_code')
                    ? strtoupper($parents[$field]) : ($input[$field] ?? null);
            }
        }

        return $result;
    }

    private function key(string $type, array $values): string
    {
        return strtoupper(match ($type) {
            'divisions' => $values['plant_code'].' / '.$values['code'],
            'departments' => $values['plant_code'].' / '.$values['division_code'].' / '.$values['code'],
            default => $values['code'],
        });
    }

    private function sameFields(array $before, array $after): bool
    {
        $normalize = fn ($value) => is_string($value) ? str_replace(["\r\n", "\r"], "\n", $value) : $value;

        return array_map($normalize, $before) === array_map($normalize, $after);
    }

    private function basis(User $actor, string $type, string $csv, array $state): string
    {
        return hash_hmac('sha256', json_encode([$actor->id, $type, hash('sha256', $csv), $state], JSON_THROW_ON_ERROR), (string) config('app.key'));
    }
}
