<?php

namespace App\Engineering;

use App\Models\EngineeringDocument;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

final class ProjectSummary
{
    public const PURPOSE = 'project_summary';

    private const GENERATED = 'project_summary_generated';

    private const STATUS = [
        'draft' => 'Draf', 'submitted' => 'Diajukan', 'resubmitted' => 'Diajukan kembali',
        'under_review' => 'Dalam pemeriksaan', 'revision_required' => 'Perlu perbaikan',
        'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan',
        'planning' => 'Perencanaan', 'not_started' => 'Belum dimulai', 'in_progress' => 'Dalam pengerjaan',
        'on_hold' => 'Ditunda', 'finishing' => 'Dalam penyelesaian', 'completed' => 'Selesai',
    ];

    public function __construct(private ProjectSummaryPdf $pdf, private PrivateDocument $storage) {}

    public static function canGenerate(User $actor): bool
    {
        return $actor->can('documents.manage')
            || ($actor->hasRole('engineering_manager') && $actor->can('projects.approve'));
    }

    public function listing(User $actor, int $project, int $page): array
    {
        abort_if($actor->hasRole('client'), 403);
        Access::requireRead($actor, 'reports.view');
        WorkScope::readRecord($actor, 'project', $project);
        $this->requireDocumentSchema();
        $canReadPdf = $actor->can('reports.view') && WorkScope::hasOperationalAccess($actor, 'project', $project);
        $records = $this->documents($project)->join('users as author', 'author.id', '=', 'd.uploaded_by')
            ->orderByDesc('d.id')->paginate(15, ['d.id', 'd.supersedes_id', 'd.original_name', 'd.created_at', 'author.name as author', 'generation.changes'], 'page', $page);

        return [
            'data' => [
                'can_read_pdf' => $canReadPdf,
                'can_generate' => $canReadPdf && self::canGenerate($actor),
                'history' => $records->through(function (object $record): array {
                    $entry = json_decode($record->changes, true, 512, JSON_THROW_ON_ERROR);
                    $snapshot = $entry['snapshot'];

                    return [
                        'id' => (int) $record->id, 'previous_id' => $record->supersedes_id === null ? null : (int) $record->supersedes_id,
                        'name' => $record->original_name, 'author' => $record->author,
                        'created_at' => Carbon::parse($record->created_at, 'UTC')->toISOString(),
                        'generation' => $entry['generation'], 'template_version' => $snapshot['template']['version'],
                        'project_version' => $snapshot['source']['version'], 'draft' => $snapshot['source']['draft'],
                    ];
                })->items(),
            ],
            'meta' => ['current_page' => $records->currentPage(), 'last_page' => $records->lastPage(), 'total' => $records->total()],
        ];
    }

    public function preview(User $actor, int $project): array
    {
        $source = $this->project($actor, $project);
        $basis = $this->basis($source, ProjectSummaryTemplate::current());

        return ['bytes' => $this->pdf->render($basis, preview: true), 'basis' => $this->fingerprint($basis)];
    }

    public function generate(User $actor, int $project, string $expected): array
    {
        abort_unless(self::canGenerate($actor), 403);
        $source = $this->project($actor, $project, true);
        $basis = $this->basis($source, ProjectSummaryTemplate::current(ProjectSummaryTemplate::lock()));
        abort_unless(hash_equals($this->fingerprint($basis), $expected), 409, 'Data Project atau template berubah. Muat ulang pratinjau sebelum menyimpan PDF.');
        $previous = $this->documents($project)->orderByDesc('d.id')->first(['d.id', 'generation.changes']);
        $generation = $previous ? json_decode($previous->changes, true, 512, JSON_THROW_ON_ERROR)['generation'] + 1 : 1;
        $document = $this->storage->generated($this->pdf->render($basis), "ringkasan-project-$project-v$generation.pdf", 'application/pdf', $actor->id, [
            'project_id' => $project, 'purpose' => self::PURPOSE, 'supersedes_id' => $previous?->id,
        ]);
        Audit::record($actor->id, self::GENERATED, self::PURPOSE, $document->id, [
            'project_id' => $project, 'generation' => $generation, 'snapshot' => $basis,
        ]);

        return ['id' => (int) $document->id, 'generation' => $generation];
    }

    public function snapshot(User $actor, int $project, int $id): array
    {
        $this->project($actor, $project);
        $record = $this->documents($project)->where('d.id', $id)->firstOrFail(['generation.changes']);

        return json_decode($record->changes, true, 512, JSON_THROW_ON_ERROR)['snapshot'];
    }

    public function download(User $actor, int $project, int $id): array
    {
        $this->project($actor, $project);
        $record = $this->documents($project)->where('d.id', $id)->firstOrFail(['d.storage_key', 'd.original_name', 'd.sha256']);
        $file = new EngineeringDocument(['storage_key' => $record->storage_key]);
        $bytes = Storage::disk('local')->get($file->storagePath());
        abort_if($bytes === null, 404, 'Arsip PDF tidak tersedia.');
        abort_unless(hash_equals($record->sha256, hash('sha256', $bytes)), 503, 'Integritas arsip PDF tidak sesuai.');
        Audit::record($actor->id, 'project_summary_downloaded', self::PURPOSE, $id, ['project_id' => $project]);

        return ['bytes' => $bytes, 'name' => $record->original_name];
    }

    private function project(User $actor, int $id, bool $lock = false): object
    {
        abort_if($actor->hasRole('client'), 403);
        Access::require($actor, 'reports.view');
        $row = WorkScope::record($actor, 'project', $id, $lock);
        $this->requireDocumentSchema();

        return $row;
    }

    private function requireDocumentSchema(): void
    {
        abort_unless(Schema::hasColumns('engineering_documents', ['purpose', 'supersedes_id']), 503, 'Skema dokumen Project belum tersedia.');
    }

    private function basis(object $project, array $template): array
    {
        unset($template['reason']);
        $area = $project->organization ? json_decode($project->organization, true, 512, JSON_THROW_ON_ERROR) : [];
        $official = DB::table('engineering_number_issues')->where('kind', 'project')->where('subject_id', $project->id)->value('number');
        $source = [
            'id' => (int) $project->id, 'version' => (int) $project->version, 'name' => $project->name,
            'reference_label' => $official === null ? 'Nomor sementara Project' : 'Nomor resmi Project',
            'reference' => $official ?? $project->temporary_number ?? 'Belum tersedia',
            'draft' => $project->approval_status !== 'approved' || $official === null,
        ];
        $rows = [];
        foreach ($template['fields'] as $field) {
            $value = match ($field) {
                'area' => implode(' / ', array_filter([$area['plant_name'] ?? null, $area['division_name'] ?? null, $area['department_name'] ?? null])),
                'leader' => $project->leader_id === null ? null : User::query()->whereKey($project->leader_id)->value('name'),
                'progress' => $this->progress((int) $project->id),
                'classification' => strtoupper((string) $project->classification),
                'approval_status', 'work_status' => self::STATUS[$project->{$field}] ?? $project->{$field},
                default => $project->{$field} ?? null,
            };
            $rows[] = ['label' => ProjectSummaryTemplate::FIELDS[$field], 'value' => filled($value) ? (string) $value : 'Belum tersedia'];
        }

        return ['layout_version' => ProjectSummaryPdf::LAYOUT_VERSION, 'template' => $template, 'source' => $source, 'rows' => $rows];
    }

    private function progress(int $project): ?string
    {
        if (! Schema::hasTable('engineering_work_plans')) {
            return null;
        }
        $plan = DB::table('engineering_work_plans')->where('kind', 'project')->where('subject_id', $project)->where('active', true)->value('id');

        $units = $plan === null ? null : HierarchicalPlan::progress((int) $plan);

        return $units === null ? null : PhysicalProgress::decimal($units).'%';
    }

    private function documents(int $project): Builder
    {
        return DB::table('engineering_documents as d')->where('d.project_id', $project)->where('d.purpose', self::PURPOSE)
            ->join('engineering_audit as generation', function ($join) {
                $join->on('generation.entity_id', '=', 'd.id')->where('generation.entity', self::PURPOSE)->where('generation.action', self::GENERATED);
            });
    }

    private function fingerprint(array $basis): string
    {
        return hash('sha256', json_encode($basis, JSON_THROW_ON_ERROR));
    }
}
