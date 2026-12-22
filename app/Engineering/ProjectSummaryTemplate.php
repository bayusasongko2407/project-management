<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ProjectSummaryTemplate
{
    private const KEY = 'project_summary_template';

    public const FIELDS = [
        'area' => 'Project Area (Tujuan Client)',
        'location' => 'Lokasi pelaksanaan',
        'leader' => 'Leader/PIC',
        'classification' => 'Klasifikasi',
        'budget_year' => 'Tahun Budget',
        'target_date' => 'Target selesai',
        'approval_status' => 'Status persetujuan',
        'work_status' => 'Status pelaksanaan',
        'progress' => 'Progres fisik terverifikasi',
        'scope' => 'Ruang lingkup',
        'acceptance_criteria' => 'Kriteria penerimaan',
    ];

    public static function current(?object $setting = null): array
    {
        $setting ??= DB::table('engineering_settings')->where('key', self::KEY)->first();
        $saved = $setting && $setting->version > 0 ? json_decode($setting->value, true, 512, JSON_THROW_ON_ERROR) : null;

        return $saved === null ? self::initial() : ['version' => (int) $setting->version + 1] + $saved;
    }

    private static function initial(): array
    {
        return [
            'version' => 1,
            'title' => 'Ringkasan Project',
            'footer' => '',
            'fields' => ['area', 'location', 'leader', 'classification', 'budget_year', 'target_date', 'approval_status', 'work_status', 'progress', 'scope', 'acceptance_criteria'],
            'reason' => 'Template awal Engiboard',
        ];
    }

    public static function settings(int $page): array
    {
        Organization::ready();
        $history = DB::table('engineering_audit as history')
            ->join('users as actor', 'actor.id', '=', 'history.actor_id')
            ->where('history.entity', 'settings')->where('history.entity_id', 0)
            ->where('history.action', 'configure_'.self::KEY)
            ->orderByDesc('history.id')
            ->paginate(15, ['history.changes', 'history.created_at', 'actor.name as actor'], 'page', $page);

        return [
            'data' => [
                'current' => self::current(),
                'initial' => self::initial(),
                'fields' => self::FIELDS,
                'history' => $history->through(function (object $entry): array {
                    $changes = json_decode($entry->changes, true, 512, JSON_THROW_ON_ERROR);

                    return [
                        'version' => (int) $changes['version'] + 1,
                        'actor' => $entry->actor,
                        'published_at' => Carbon::parse($entry->created_at, 'UTC')->toISOString(),
                    ] + $changes['value'];
                })->items(),
            ],
            'meta' => ['current_page' => $history->currentPage(), 'last_page' => $history->lastPage(), 'total' => $history->total()],
        ];
    }

    public static function publish(User $actor, array $input): int
    {
        Organization::ready();
        $setting = self::lock();
        $current = self::current($setting);
        abort_unless($current['version'] === (int) $input['version'], 409, 'Versi template berubah. Tinjau versi aktif sebelum menerbitkan.');
        $fields = array_values(array_intersect(array_keys(self::FIELDS), $input['fields']));
        Organization::set(self::KEY, [
            'title' => $input['title'], 'footer' => $input['footer'] ?? '', 'fields' => $fields, 'reason' => $input['reason'],
        ], $actor->id, (int) $setting->version);

        return $current['version'] + 1;
    }

    public static function lock(): object
    {
        return Organization::lockSetting(self::KEY);
    }
}
