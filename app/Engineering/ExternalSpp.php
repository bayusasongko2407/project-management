<?php

namespace App\Engineering;

use App\Models\EngineeringDocument;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class ExternalSpp
{
    public const OPEN_APPROVAL = ['recorded', 'returned', 'rejected'];

    public static function record(User $actor, int $projectId, array $input): array
    {
        $project = MaterialPlanning::project($actor, $projectId, true);
        Access::require($actor, 'spp.record');
        self::uniqueNumber($projectId, $input['number']);
        $evidence = self::evidence($projectId, $input['evidence_id'] ?? null);
        $id = DB::table('engineering_external_spps')->insertGetId([
            'project_id' => $projectId, 'number' => $input['number'], 'document_date' => $input['document_date'],
            'reason' => $input['reason'], 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        self::saveLines($projectId, $id, $input['items']);
        $spp = self::header($projectId, $id);
        $content = self::content($spp, self::lines($id));
        MaterialPlanning::event($actor, $projectId, 'external_spp', $id, 'recorded', $input['reason'], $input + [
            'version' => 1, 'content' => $content, 'content_hash' => self::hash($content),
            'context' => self::context($project), 'evidence' => $evidence,
        ]);

        return ['id' => (string) $id, 'version' => 1];
    }

    public static function correct(User $actor, int $projectId, int $id, array $input): array
    {
        $project = MaterialPlanning::project($actor, $projectId, true);
        Access::require($actor, 'spp.revise');
        $spp = self::header($projectId, $id, true);
        foreach (self::sourceProjects($id) as $sourceProject) {
            if ((int) $sourceProject !== $projectId) {
                MaterialPlanning::project($actor, (int) $sourceProject, true);
            }
        }
        WorkScope::version($spp, (int) $input['version']);
        abort_if($spp->status === 'cancelled', 409, 'SPP yang dibatalkan tidak dapat dikoreksi.');
        self::uniqueNumber($projectId, $input['number'], $id);
        $evidence = self::evidence($projectId, $input['evidence_id'] ?? null);
        $before = ['header' => (array) $spp, 'lines' => self::lines($id)];
        self::saveLines($projectId, $id, $input['items']);
        $changes = ['number' => $input['number'], 'document_date' => $input['document_date'], 'status' => 'recorded',
            'approved_by' => null, 'approved_at' => null, 'version' => (int) $spp->version + 1, 'updated_at' => now()];
        DB::table('engineering_external_spps')->where('id', $id)->update($changes);
        $after = self::header($projectId, $id);
        $lines = self::lines($id);
        $content = self::content($after, $lines);
        MaterialPlanning::event($actor, $projectId, 'external_spp', $id, 'corrected', $input['reason'], [
            'version' => (int) $after->version, 'before' => $before, 'after' => ['header' => (array) $after, 'lines' => $lines],
            'content' => $content, 'content_hash' => self::hash($content), 'context' => self::context($project),
            'external_reference' => $input['external_reference'], 'evidence' => $evidence,
        ]);

        return ['id' => (string) $id, 'version' => (int) $after->version];
    }

    public static function action(User $actor, int $projectId, int $id, array $input): array
    {
        MaterialPlanning::project($actor, $projectId, true);
        $spp = self::header($projectId, $id, true);
        foreach (self::sourceProjects($id) as $sourceProject) {
            if ((int) $sourceProject !== $projectId) {
                MaterialPlanning::project($actor, (int) $sourceProject, true);
            }
        }
        WorkScope::version($spp, (int) $input['version']);
        abort_if($spp->status === 'cancelled', 409, 'SPP sudah dibatalkan.');
        $history = self::events($projectId, $id);
        $content = self::content($spp, self::lines($id));
        $hash = self::hash($content);
        $event = $input['action'];
        $version = (int) $spp->version + 1;
        $snapshot = ['version' => $version, 'before' => (array) $spp];
        if (in_array($event, ['approve', 'return', 'reject'], true)) {
            Access::require($actor, 'spp.approve');
            abort_unless($actor->hasRole('engineering_manager') && self::independent($actor, $spp, $history), 403, 'Pembuat atau pengoreksi isi tidak boleh memutuskan SPP sendiri.');
            abort_unless($spp->status === 'recorded', 409, 'SPP tidak sedang menunggu keputusan isi.');
            if (isset($input['content_hash'])) {
                abort_unless(hash_equals($hash, $input['content_hash']), 409, 'Isi SPP berubah. Tinjau ulang dokumen.');
            }
            $changes = match ($event) {
                'approve' => ['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now()],
                'return' => ['status' => 'returned'],
                'reject' => ['status' => 'rejected'],
            };
            $snapshot += ['content' => $content, 'content_hash' => $hash];
        } elseif ($event === 'handoff') {
            Access::require($actor, 'spp.submit_external');
            abort_unless($input['handoff_date'] >= $spp->document_date, 422, 'Tanggal serah terima tidak boleh mendahului tanggal dokumen aktual.');
            // Handoff is an external fact and never decides internal content approval.
            $changes = [];
            $snapshot += ['handoff_date' => $input['handoff_date'], 'external_reference' => $input['external_reference'],
                'evidence' => self::evidence($projectId, $input['evidence_id'] ?? null), 'content_hash' => $hash];
        } else {
            Access::require($actor, 'spp.revise');
            $changes = ['status' => 'cancelled'];
            $snapshot += ['content' => $content, 'content_hash' => $hash, 'external_reference' => $input['external_reference'] ?? null,
                'evidence' => self::evidence($projectId, $input['evidence_id'] ?? null)];
        }
        DB::table('engineering_external_spps')->where('id', $id)->update($changes + ['version' => $version, 'updated_at' => now()]);
        DB::table('engineering_material_items')->whereIn('id', DB::table('engineering_external_spp_items')->where('spp_id', $id)->select('item_id'))->increment('version');
        MaterialPlanning::event($actor, $projectId, 'external_spp', $id, $event, $input['reason'], $snapshot + ['changes' => $changes]);

        return ['id' => (string) $id, 'version' => $version];
    }

    public static function detail(User $actor, int $projectId, int $id): array
    {
        $project = WorkScope::readRecord($actor, 'project', $projectId);
        Access::requireRead($actor, 'spp.view');
        $spp = self::header($projectId, $id);
        $lines = self::lines($id);
        $history = self::events($projectId, $id);
        $content = self::content($spp, $lines);
        $hash = self::hash($content);
        $decision = $history->first(fn ($event) => in_array($event->event, ['approve', 'return', 'reject', 'corrected'], true));
        $approval = $spp->status === 'approved' && $decision?->event === 'approve' && isset($decision->snapshot['content_hash']) ? [
            'hash' => $decision->snapshot['content_hash'], 'verified' => isset($decision->snapshot['content'])
                && hash_equals($hash, $decision->snapshot['content_hash'])
                && hash_equals(self::hash($decision->snapshot['content']), $decision->snapshot['content_hash']),
            'actor_name' => $decision->actor_name, 'created_at' => $decision->created_at,
        ] : null;
        $handoff = $history->firstWhere('event', 'handoff');
        $record = $history->first(fn ($event) => in_array($event->event, ['corrected', 'recorded'], true));
        $operational = WorkScope::hasOperationalAccess($actor, 'project', $projectId);
        if (! $operational) {
            $history->each(function (object $event): void {
                unset($event->snapshot['evidence']);
            });
        }
        foreach (self::sourceProjects($id) as $sourceProject) {
            $source = WorkScope::readRecord($actor, 'project', (int) $sourceProject);
            $operational = $operational && WorkScope::hasOperationalAccess($actor, 'project', (int) $sourceProject) && $source->approval_status === 'approved' && ! in_array($source->work_status, ['completed', 'cancelled'], true);
        }
        $editable = $operational && $project->approval_status === 'approved' && ! in_array($project->work_status, ['completed', 'cancelled'], true) && $spp->status !== 'cancelled';

        return (array) $spp + [
            'context' => $record?->snapshot['context'] ?? null, 'current_context' => self::context($project),
            'recorded_by_name' => User::query()->whereKey($spp->created_by)->value('name'),
            'lines' => $lines, 'content_hash' => $hash, 'approval' => $approval,
            'handoff' => $handoff ? $handoff->snapshot + ['actor_name' => $handoff->actor_name, 'created_at' => $handoff->created_at,
                'matches_current_content' => hash_equals($hash, $handoff->snapshot['content_hash'] ?? '')] : null,
            'can_decide' => $editable && $spp->status === 'recorded' && $actor->hasRole('engineering_manager') && $actor->can('spp.approve') && self::independent($actor, $spp, $history),
            'can_correct' => $editable && $actor->can('spp.revise'), 'can_cancel' => $editable && $actor->can('spp.revise'),
            'can_handoff' => $editable && $actor->can('spp.submit_external'), 'history' => $history,
        ];
    }

    public static function lineActive(array $snapshot): bool
    {
        return (bool) ($snapshot['external_record']['active'] ?? true);
    }

    private static function saveLines(int $projectId, int $id, array $input): void
    {
        $existing = DB::table('engineering_external_spp_items')->where('spp_id', $id)->orderBy('item_id')->lockForUpdate()->get()->keyBy('item_id');
        $seen = [];
        $year = null;
        foreach ($input as $index => $line) {
            $sourceProject = (int) ($line['project_id'] ?? $projectId);
            if ($sourceProject !== $projectId) {
                throw ValidationException::withMessages(["items.$index.item_id" => 'Semua item SPP harus berasal dari Project pencatatan.']);
            }
            $item = DB::table('engineering_material_items as i')->join('engineering_material_rabs as r', 'r.id', '=', 'i.rab_id')
                ->where('r.project_id', $sourceProject)->where('i.id', $line['item_id'])->select('i.*', 'r.year')->lockForUpdate()->firstOrFail();
            if (isset($seen[$item->id])) {
                throw ValidationException::withMessages(["items.$index.item_id" => 'Item SPP tidak boleh duplikat.']);
            }
            $seen[$item->id] = true;
            $year ??= (int) $item->year;
            if ($year !== (int) $item->year) {
                throw ValidationException::withMessages(["items.$index.item_id" => 'Satu SPP harus memakai satu Tahun Budget.']);
            }
            if (! BigDecimal::of($line['quantity'])->isPositive()) {
                throw ValidationException::withMessages(["items.$index.quantity" => 'Kuantitas SPP harus positif.']);
            }
            $version = DB::table('engineering_material_versions')->where('item_id', $item->id)->where('id', $line['item_version_id'])->firstOrFail();
            abort_unless(in_array($version->status, ['active', 'superseded'], true), 409, 'Versi kebutuhan belum pernah berlaku.');
            $old = $existing->get($item->id);
            $sameSource = $old && (int) $old->item_version_id === (int) $version->id;
            $snapshot = $sameSource ? json_decode($old->snapshot, true, 512, JSON_THROW_ON_ERROR) : (array) $version;
            $metadata = $snapshot['external_record'] ?? ['vendor' => $version->vendor, 'location' => null, 'notes' => null];
            foreach (['vendor', 'location', 'notes'] as $field) {
                if (array_key_exists($field, $line)) {
                    $metadata[$field] = $line[$field];
                }
            }
            $metadata['active'] = true;
            $snapshot['external_record'] = $metadata;
            $process = $sameSource ? null : DB::table('engineering_spp_processes')->where('item_id', $item->id)->where('item_version_id', $version->id)->where('status', 'in_process')->lockForUpdate()->first();
            DB::table('engineering_external_spp_items')->updateOrInsert(['spp_id' => $id, 'item_id' => $item->id], [
                'item_version_id' => $version->id, 'process_id' => $sameSource ? $old->process_id : $process?->id,
                'quantity' => $line['quantity'], 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
            ]);
            if ($process) {
                DB::table('engineering_spp_processes')->where('id', $process->id)->update(['status' => 'recorded', 'updated_at' => now()]);
            }
        }
        // Retain removed line identities and original quantities as historical rows.
        foreach ($existing as $old) {
            if (! isset($seen[$old->item_id])) {
                $snapshot = json_decode($old->snapshot, true, 512, JSON_THROW_ON_ERROR);
                $snapshot['external_record']['active'] = false;
                DB::table('engineering_external_spp_items')->where('id', $old->id)->update(['snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
            }
        }
        DB::table('engineering_material_items')->whereIn('id', array_unique([...array_keys($seen), ...$existing->keys()->all()]))->increment('version');
    }

    private static function sourceProjects(int $id)
    {
        return DB::table('engineering_external_spp_items as line')->join('engineering_material_items as i', 'i.id', '=', 'line.item_id')
            ->join('engineering_material_rabs as r', 'r.id', '=', 'i.rab_id')->where('line.spp_id', $id)
            ->get(['r.project_id', 'line.snapshot'])->filter(fn ($line) => self::lineActive(json_decode($line->snapshot, true, 512, JSON_THROW_ON_ERROR)))->pluck('project_id')->unique();
    }

    public static function forProject(int $project)
    {
        return DB::table('engineering_external_spps')->where(function ($query) use ($project) {
            $query->where('project_id', $project)->orWhereIn('id', DB::table('engineering_external_spp_items as line')
                ->join('engineering_material_items as i', 'i.id', '=', 'line.item_id')->join('engineering_material_rabs as r', 'r.id', '=', 'i.rab_id')
                ->where('r.project_id', $project)->select('line.spp_id'));
        });
    }

    private static function lines(int $id): array
    {
        return DB::table('engineering_external_spp_items as line')->join('engineering_material_items as item', 'item.id', '=', 'line.item_id')
            ->join('engineering_material_rabs as rab', 'rab.id', '=', 'item.rab_id')->where('line.spp_id', $id)->orderBy('line.item_id')
            ->join('engineering_projects as p', 'p.id', '=', 'rab.project_id')->get(['line.*', 'item.code', 'rab.year', 'rab.project_id', 'p.name as project_name'])->map(function ($line) {
                $snapshot = json_decode($line->snapshot, true, 512, JSON_THROW_ON_ERROR);

                return ['id' => (string) $line->id, 'project_id' => (int) $line->project_id, 'project_name' => $line->project_name, 'item_id' => (string) $line->item_id, 'item_version_id' => (string) $line->item_version_id,
                    'process_id' => $line->process_id, 'code' => $line->code, 'year' => (int) $line->year,
                    'quantity' => BudgetAmounts::value($line->quantity, 4), 'active' => self::lineActive($snapshot), 'snapshot' => $snapshot,
                    'unit' => $snapshot['unit'], 'description' => $snapshot['description'], 'version_number' => $snapshot['number'],
                    'vendor' => array_key_exists('vendor', $snapshot['external_record'] ?? []) ? $snapshot['external_record']['vendor'] : ($snapshot['vendor'] ?? null),
                    'location' => $snapshot['external_record']['location'] ?? null, 'notes' => $snapshot['external_record']['notes'] ?? null];
            })->all();
    }

    private static function content(object $spp, array $lines): array
    {
        $items = array_values(array_map(fn ($line) => array_intersect_key($line, array_flip([
            ...((int) $line['project_id'] !== (int) $spp->project_id ? ['project_id'] : []), 'item_id', 'item_version_id', 'code', 'year', 'quantity', 'unit', 'description', 'version_number', 'vendor', 'location', 'notes',
        ])) + ['specification' => $line['snapshot']['specification'] ?? null], array_filter($lines, fn ($line) => $line['active'])));

        return ['project_id' => (string) $spp->project_id, 'number' => $spp->number, 'document_date' => $spp->document_date, 'items' => $items];
    }

    private static function hash(array $content): string
    {
        return hash('sha256', json_encode($content, JSON_THROW_ON_ERROR));
    }

    private static function header(int $projectId, int $id, bool $lock = false): object
    {
        return DB::table('engineering_external_spps')->where('project_id', $projectId)->where('id', $id)
            ->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }

    private static function uniqueNumber(int $projectId, string $number, ?int $except = null): void
    {
        abort_if(DB::table('engineering_external_spps')->where('project_id', $projectId)->where('number', $number)
            ->when($except !== null, fn ($q) => $q->where('id', '!=', $except))->exists(), 409, 'Nomor SPP sudah dicatat pada Project ini.');
    }

    private static function events(int $projectId, int $id)
    {
        return DB::table('engineering_material_events as event')->join('users as actor', 'actor.id', '=', 'event.actor_id')
            ->where('event.project_id', $projectId)->where('event.entity', 'external_spp')->where('event.entity_id', $id)
            ->orderByDesc('event.id')->get(['event.*', 'actor.name as actor_name'])->map(function ($event) {
                $event->snapshot = json_decode($event->snapshot, true, 512, JSON_THROW_ON_ERROR);
                $event->created_at = Carbon::parse($event->created_at, 'UTC')->toISOString();

                return $event;
            });
    }

    private static function independent(User $actor, object $spp, $history): bool
    {
        $corrector = $history->firstWhere('event', 'corrected')?->actor_id;

        return ! in_array((int) $actor->id, [(int) $spp->created_by, (int) $corrector], true);
    }

    private static function context(object $project): array
    {
        return ['project_id' => (string) $project->id, 'project_name' => $project->name, 'project_code' => $project->code,
            'leader_id' => $project->leader_id, 'leader_name' => User::query()->whereKey($project->leader_id)->value('name')];
    }

    private static function evidence(int $projectId, mixed $id): ?array
    {
        if ($id === null) {
            return null;
        }
        $document = EngineeringDocument::query()->where('project_id', $projectId)->where('purpose', 'operation')->findOrFail($id);
        $disk = Storage::disk('local');
        $digest = $disk->exists($document->storagePath()) ? hash_file('sha256', $disk->path($document->storagePath())) : null;
        abort_unless(is_string($digest) && hash_equals($document->sha256, $digest), 409, 'Bukti privat belum tersedia atau integritasnya berubah.');

        return ['id' => (string) $document->id, 'name' => $document->original_name, 'sha256' => $document->sha256];
    }
}
