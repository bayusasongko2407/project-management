<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class DocumentNumbering
{
    public const KINDS = ['ope', 'project', 'ope_temporary', 'project_temporary', 'ope_bast', 'project_bast', 'budget'];

    public const SCOPES = ['global', 'plant', 'year', 'plant_year', 'year_month', 'plant_year_month', 'category_plant_year'];

    public static function configured(string $kind): bool
    {
        return DB::table('engineering_number_configs')->where('kind', $kind)->where('effective_at', '<=', now())->exists();
    }

    public static function hasDraftContext(string $kind, array $context): bool
    {
        if (! self::configured($kind)) {
            return false;
        }

        $definition = json_decode(self::configuration($kind)->definition, true, 512, JSON_THROW_ON_ERROR);
        $context = self::withCalendar($context);
        if (str_contains($definition['scope'], 'month')) {
            $context['year'] = $context['calendar_year'];
        }
        preg_match_all('/\{([^{}]+)\}/', $definition['format'], $tokens);
        foreach (array_diff(array_merge(explode('_', $definition['scope']), $tokens[1]), ['global', 'sequence']) as $field) {
            if (blank($context[$field] ?? null)) {
                return false;
            }
        }

        return true;
    }

    public static function configure(User $actor, string $kind, array $definition, string $effective, string $reason): int
    {
        Access::administer($actor, 'settings.manage');
        self::validateDefinition($kind, $definition, '');
        $version = self::counter('config:'.$kind, 0, true) + 1;
        DB::table('engineering_number_sequences')->where('scope_key', 'config:'.$kind)->update(['counter' => $version]);
        $id = DB::table('engineering_number_configs')->insertGetId(['kind' => $kind, 'version' => $version, 'definition' => json_encode($definition, JSON_THROW_ON_ERROR), 'effective_at' => $effective, 'actor_id' => $actor->id, 'reason' => $reason, 'created_at' => now()]);
        Audit::record($actor->id, 'configure_numbering', 'number_config', $id, ['kind' => $kind, 'version' => $version, 'effective_at' => $effective, 'reason' => $reason, 'definition' => $definition]);

        return $id;
    }

    public static function preview(string $kind, array $context, ?array $draft = null): array
    {
        $context = self::withCalendar($context);
        $config = $draft === null ? self::configuration($kind) : null;
        $definition = $draft ?? json_decode($config->definition, true, 512, JSON_THROW_ON_ERROR);
        if ($draft !== null) {
            self::validateDefinition($kind, $draft, 'definition.');
        }
        $scope = self::scope($kind, $definition, $context);
        $counter = self::nextBasis($kind, $definition, $context, $scope, false);
        $number = self::render($definition, $context, $counter + 1);
        self::ensureAvailable($kind, $number);

        return ['number' => $number, 'config_id' => $config ? (string) $config->id : null, 'config_version' => $config ? (int) $config->version : null, 'scope' => $scope];
    }

    public static function issue(string $kind, int $subject, array $context, int $actor): string
    {
        $previous = DB::table('engineering_number_issues')->where('kind', $kind)->where('subject_id', $subject)->first();
        if ($previous) {
            return $previous->number;
        }
        $context = self::withCalendar($context);
        $config = self::configuration($kind);
        $definition = json_decode($config->definition, true, 512, JSON_THROW_ON_ERROR);
        $scope = self::scope($kind, $definition, $context);
        $counter = self::nextBasis($kind, $definition, $context, $scope, true);
        $number = self::render($definition, $context, $counter + 1);
        self::ensureAvailable($kind, $number);
        DB::table('engineering_number_sequences')->where('scope_key', $scope)->update(['counter' => $counter + 1]);
        try {
            DB::table('engineering_number_issues')->insert(['kind' => $kind, 'subject_id' => $subject, 'config_id' => $config->id, 'number' => $number, 'snapshot' => json_encode(['definition' => $definition, 'context' => $context, 'scope' => $scope, 'counter' => $counter + 1], JSON_THROW_ON_ERROR), 'actor_id' => $actor, 'created_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Nomor telah diterbitkan oleh transaksi lain. Periksa format dan muat ulang.');
        }

        return $number;
    }

    private static function validateDefinition(string $kind, array $definition, string $fieldPrefix): void
    {
        abort_unless(in_array($kind, self::KINDS, true), 422);
        if ($kind === 'budget' && $definition['scope'] !== 'category_plant_year') {
            throw ValidationException::withMessages([$fieldPrefix.'scope' => 'Budget Code memakai urutan kategori dan unit per tahun sesuai D29.']);
        }
        if (strlen((string) (int) $definition['start']) > (int) $definition['digits']) {
            throw ValidationException::withMessages([$fieldPrefix.'start' => 'Nomor awal melebihi panjang digit urutan.']);
        }
        $allowed = ['plant', 'division', 'department', 'budget_prefix', 'category', 'year', 'calendar_year', 'month', 'sequence'];
        if (! str_starts_with($kind, 'ope')) {
            $allowed[] = 'budget_year';
        }
        if ($kind === 'budget') {
            $allowed[] = 'unit';
        }
        preg_match_all('/\{([^{}]+)\}/', $definition['format'], $matches);
        if (! in_array('sequence', $matches[1], true) || array_diff($matches[1], $allowed) || preg_match('/[{}]/', preg_replace('/\{[^{}]+\}/', '', $definition['format']))) {
            throw ValidationException::withMessages([$fieldPrefix.'format' => 'Gunakan {sequence} dan komponen format yang didukung.']);
        }
        if ($kind === 'budget' && array_diff(['category', 'year'], $matches[1])) {
            throw ValidationException::withMessages([$fieldPrefix.'format' => 'Budget Code wajib memuat {category} dan {year} untuk membedakan kategori, unit, dan tahun anggaran.']);
        }
    }

    private static function configuration(string $kind): object
    {
        $config = DB::table('engineering_number_configs')->where('kind', $kind)->where('effective_at', '<=', now())->orderByDesc('effective_at')->orderByDesc('version')->first();
        abort_unless($config, 409, 'Administrator perlu mengonfigurasi nomor '.$kind.' sebelum penerbitan.');

        return $config;
    }

    private static function scope(string $kind, array $definition, array $context): string
    {
        if ($kind === 'budget' && isset($context['budget_year'], $context['sequence_category'], $context['unit'])) {
            return implode(':', ['budget', $context['sequence_category'], 'unit-'.$context['unit'], $context['budget_year']]);
        }
        $parts = [$kind];
        foreach (explode('_', $definition['scope']) as $part) {
            if ($part !== 'global') {
                $value = match ($part) {
                    'category' => $context['sequence_category'] ?? $context['category'] ?? null,
                    'year' => str_contains($definition['scope'], 'month') ? $context['calendar_year'] : $context['year'],
                    default => $context[$part] ?? null,
                };
                abort_unless(filled($value), 422, 'Komponen urutan '.$part.' belum tersedia.');
                $parts[] = $value;
            }
        }

        return implode(':', $parts);
    }

    private static function nextBasis(string $kind, array $definition, array $context, string $scope, bool $lock): int
    {
        $counter = self::counter($scope, max(0, (int) ($definition['start'] ?? 1) - 1), $lock);
        if ($kind !== 'budget' || ! isset($context['budget_year'], $context['sequence_category'], $context['unit']) || ! Schema::hasTable('engineering_official_budgets')) {
            return $counter;
        }

        // The register also covers issues from older series keyed by Plant code and two-digit year.
        $issued = DB::table('engineering_number_issues as i')
            ->join('engineering_official_budgets as b', 'b.id', '=', 'i.subject_id')
            ->join('engineering_funding_years as y', 'y.id', '=', 'b.funding_year_id')
            ->where('i.kind', 'budget')->where('y.year', $context['budget_year'])
            ->where('i.snapshot->context->sequence_category', $context['sequence_category'])
            ->where('i.snapshot->context->unit', $context['unit'])
            ->selectRaw("MAX(CAST(JSON_EXTRACT(i.snapshot, '$.counter') AS UNSIGNED)) AS last_number")
            ->value('last_number');

        return max($counter, (int) $issued);
    }

    private static function counter(string $scope, int $initial, bool $lock): int
    {
        if ($lock) {
            DB::table('engineering_number_sequences')->upsert(['scope_key' => $scope, 'counter' => $initial], ['scope_key'], ['scope_key']);
        }
        $counter = DB::table('engineering_number_sequences')->where('scope_key', $scope)->when($lock, fn ($query) => $query->lockForUpdate())->value('counter');

        return $counter === null ? $initial : (int) $counter;
    }

    private static function ensureAvailable(string $kind, string $number): void
    {
        [$table, $field] = match ($kind) {
            'ope' => ['engineering_opes', 'number'],
            'ope_temporary' => ['engineering_opes', 'temporary_number'],
            'project' => ['engineering_projects', 'code'],
            'project_temporary' => ['engineering_projects', 'temporary_number'],
            default => [null, null],
        };
        abort_if(DB::table('engineering_number_issues')->where('kind', $kind)->where('number', $number)->exists()
            || ($table !== null && DB::table($table)->where($field, $number)->exists())
            || ($kind === 'budget' && Schema::hasTable('engineering_official_budgets')
                && DB::table('engineering_official_budgets')->where('code', $number)->exists()), 409,
            'Format nomor menghasilkan duplikat. Ubah konfigurasi tanpa menggunakan ulang nomor lama.');
    }

    public static function workContext(array $organization, ?int $budgetYear, ?string $category): array
    {
        return [
            'plant' => $organization['plant_code'] ?? null,
            'division' => $organization['division_code'] ?? null,
            'department' => $organization['department_code'] ?? null,
            'budget_prefix' => $organization['budget_prefix'] ?? null,
            'category' => $category,
            'budget_year' => $budgetYear,
            'year' => $budgetYear,
        ];
    }

    private static function render(array $definition, array $context, int $counter): string
    {
        abort_if(strlen((string) $counter) > (int) $definition['digits'], 409, 'Seri mencapai batas digit. Administrator perlu menambah panjang digit urutan.');
        $values = $context;
        $values['sequence'] = str_pad((string) $counter, (int) $definition['digits'], '0', STR_PAD_LEFT);
        $number = preg_replace_callback('/\{([^}]+)\}/', function ($m) use ($values) {
            abort_unless(isset($values[$m[1]]) && (string) $values[$m[1]] !== '', 422, 'Komponen nomor '.$m[1].' belum tersedia.');

            return (string) $values[$m[1]];
        }, $definition['format']);
        abort_unless(mb_strlen($number) <= 160 && mb_strlen($number) > 0, 422, 'Panjang nomor tidak valid.');

        return $number;
    }

    private static function withCalendar(array $context): array
    {
        $date = now('Asia/Jakarta');

        return array_filter($context, fn ($value) => filled($value)) + [
            'month' => $date->format('m'),
            'year' => $date->format('Y'),
            'calendar_year' => $date->format('Y'),
        ];
    }
}
