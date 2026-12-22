<?php

namespace App\Engineering;

use App\Models\EngineeringDocument;
use App\Models\EngineeringProject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ProjectCompletion
{
    public const MANAGER_CONSENT = 'Saya menandatangani BAST Project ini sebagai Manager dan menyetujui isi PDF yang saya tinjau.';

    public static function proof(int $projectId, int $documentId, bool $pdf = false): EngineeringDocument
    {
        $file = EngineeringDocument::query()->where('project_id', $projectId)->findOrFail($documentId);
        abort_if($file->purpose === ProjectSummary::PURPOSE, 422, 'Ringkasan Project tidak dapat dipakai sebagai bukti penyelesaian.');
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->storagePath()), 409, 'Bukti tidak tersedia.');
        if ($pdf) {
            abort_unless($file->mime === 'application/pdf', 422, 'BAST bertanda tangan harus berupa PDF.');
        }
        abort_unless(hash_equals($file->sha256, hash_file('sha256', $disk->path($file->storagePath()))), 503, 'Integritas bukti tidak sesuai.');

        return $file;
    }

    public static function test(User $actor, int $projectId, array $input): array
    {
        $project = self::project($actor, $projectId);
        Access::require($actor, 'testing.record');
        abort_unless(WorkScope::hasTeamAccess($actor, 'project', $projectId), 403);
        self::proof($projectId, (int) $input['document_id']);
        if ($input['type'] === 'external_uat') {
            abort_unless(filled($input['external_party'] ?? null), 422, 'Nama pihak eksternal wajib.');
        }
        $id = DB::table('engineering_work_tests')->insertGetId($input + ['project_id' => $projectId, 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'technical_test', $id, 'test_recorded', 'Pencatatan pengujian faktual', $input);

        return ['id' => (string) $id, 'version' => 1];
    }

    public static function verifyTest(User $actor, int $projectId, int $id, array $input): array
    {
        $project = self::project($actor, $projectId);
        self::reviewer($actor, $project);
        $row = DB::table('engineering_work_tests')->where('project_id', $projectId)->where('id', $id)->lockForUpdate()->firstOrFail();
        WorkScope::version($row, (int) $input['version']);
        abort_if((int) $row->created_by === (int) $actor->id, 403);
        abort_unless($row->status === 'recorded', 409);
        self::proof($projectId, $row->document_id);
        DB::table('engineering_work_tests')->where('id', $id)->update(['status' => $input['accept'] ? 'verified' : 'returned', 'verified_by' => $actor->id, 'version' => (int) $row->version + 1, 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'technical_test', $id, 'test_reviewed', $input['reason'], ['accepted' => $input['accept']]);

        return ['id' => (string) $id, 'version' => (int) $row->version + 1];
    }

    public static function finding(User $actor, int $projectId, array $input): array
    {
        $project = self::project($actor, $projectId);
        self::reviewer($actor, $project);
        abort_unless(WorkScope::canAssign($actor, 'project', $projectId, (int) $input['owner_id']), 422);
        $id = DB::table('engineering_work_findings')->insertGetId($input + ['project_id' => $projectId, 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'finding', $id, 'finding_created', $input['description'], $input);

        return ['id' => (string) $id, 'version' => 1];
    }

    public static function resolveFinding(User $actor, int $projectId, int $id, array $input): array
    {
        $project = WorkScope::record($actor, 'project', $projectId, true);
        abort_unless($project->approval_status === 'approved' && $project->status !== 'cancelled', 409);
        $row = DB::table('engineering_work_findings')->where('project_id', $projectId)->where('id', $id)->lockForUpdate()->firstOrFail();
        WorkScope::version($row, (int) $input['version']);
        if ($project->status === 'closed') {
            $obligation = self::approvedObligations($projectId)->firstWhere('key', 'minor:'.$id);
            abort_unless($row->severity === 'minor' && $obligation && (int) $obligation['owner_id'] === (int) $row->owner_id, 409, 'Hanya temuan minor dalam pengecualian yang disetujui dapat ditindaklanjuti.');
            if ($input['action'] === 'verify') {
                abort_unless((int) $project->leader_id === (int) $actor->id, 403);
            }
        }
        if ($input['action'] === 'resolve') {
            abort_unless((int) $row->owner_id === (int) $actor->id && $row->status === 'open', 403);
            self::proof($projectId, (int) $input['document_id']);
            $changes = ['status' => 'awaiting_review', 'resolved_by' => $actor->id, 'document_id' => $input['document_id'], 'resolution' => $input['reason']];
        } else {
            self::reviewer($actor, $project);
            abort_if((int) $row->resolved_by === (int) $actor->id, 403);
            abort_unless($row->status === 'awaiting_review', 409);
            self::proof($projectId, $row->document_id);
            $changes = ['status' => $input['accept'] ? 'resolved' : 'open', 'verified_by' => $actor->id];
        }
        DB::table('engineering_work_findings')->where('id', $id)->update($changes + ['version' => (int) $row->version + 1, 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'finding', $id, 'finding_'.$input['action'], $input['reason'], $changes);

        return ['id' => (string) $id, 'version' => (int) $row->version + 1];
    }

    private static function approvedObligations(int $projectId): Collection
    {
        $obligations = DB::table('engineering_work_closeouts')->where('project_id', $projectId)
            ->where('status', 'approved')->orderByDesc('id')->value('obligations');

        return collect(json_decode($obligations ?? '[]', true, 512, JSON_THROW_ON_ERROR));
    }

    public static function canUploadFollowup(User $actor, int $projectId): bool
    {
        return self::approvedObligations($projectId)->contains(
            fn (array $obligation) => (int) $obligation['owner_id'] === (int) $actor->id
                || ($obligation['kind'] !== 'minor' && $actor->hasRole('engineering_manager')),
        );
    }

    public static function handover(User $actor, int $projectId, array $input): array
    {
        self::project($actor, $projectId);
        Access::require($actor, 'bast.prepare');
        $basis = self::basis($projectId);
        self::eligible($basis, $input['acceptance'], $input['signed_on']);
        $assetRelated = $basis['asset_impact']?->status === 'applicable';
        abort_unless((bool) $input['asset_related'] === $assetRelated, 422, 'Status keterkaitan aset harus mengikuti penetapan dampak aset proyek.');
        $file = self::proof($projectId, (int) $input['document_id'], true);
        abort_unless($file->purpose === 'project_bast', 422, 'Pilih dokumen dengan kategori BAST Project.');
        $manager = User::query()->where('active', true)->findOrFail($input['manager_id']);
        abort_unless($manager->hasRole('engineering_manager') && ! $manager->hasRole('client'), 422);
        $n = (int) DB::table('engineering_work_handovers')->where('project_id', $projectId)->max('number') + 1;
        $id = DB::table('engineering_work_handovers')->insertGetId($input + ['project_id' => $projectId, 'number' => $n, 'created_by' => $actor->id, 'snapshot' => json_encode($basis, JSON_THROW_ON_ERROR), 'basis_hash' => self::hash($basis), 'document_hash' => $file->sha256, 'created_at' => now(), 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'project_bast', $id, 'handover_prepared', $input['reason'], ['basis_hash' => self::hash($basis), 'document_hash' => $file->sha256]);

        return ['id' => (string) $id, 'version' => 1];
    }

    public static function handoverAction(User $actor, int $projectId, int $id, array $input): array
    {
        $project = self::project($actor, $projectId);
        $row = DB::table('engineering_work_handovers')->where('project_id', $projectId)->where('id', $id)->lockForUpdate()->firstOrFail();
        WorkScope::version($row, (int) $input['version']);
        $file = self::proof($projectId, $row->document_id, true);
        $basis = self::basis($projectId);
        abort_unless(hash_equals($row->document_hash, $file->sha256) && hash_equals($row->basis_hash, self::hash($basis)), 409, 'Basis atau dokumen berubah. Buat versi BAST baru.');
        self::eligible($basis, $row->acceptance, $row->signed_on);
        $action = $input['action'];
        if (in_array($action, ['release', 'sign-manager', 'archive'], true)) {
            abort_unless(hash_equals($row->document_hash, $input['document_hash'] ?? ''), 409, 'Muat ulang dan tinjau PDF versi ini sebelum melanjutkan.');
        }
        if ($action === 'verify') {
            Access::require($actor, 'bast.verify');
            abort_unless((int) $project->leader_id === (int) $actor->id, 403);
            abort_if((int) $row->created_by === (int) $actor->id, 403);
            abort_unless($row->status === 'draft', 409);
            $changes = ['verified_by' => $actor->id, 'status' => 'verified'];
        } elseif ($action === 'release') {
            Access::require($actor, 'bast.release');
            abort_unless($actor->hasRole('engineering_manager') && (int) $row->manager_id === (int) $actor->id, 403);
            abort_if(in_array((int) $actor->id, [(int) $row->created_by, (int) $row->verified_by], true), 403);
            abort_unless($row->status === 'verified', 409);
            $org = json_decode($project->organization, true);
            $number = DocumentNumbering::issue('project_bast', $projectId, DocumentNumbering::workContext($org, $project->budget_year, $project->classification), $actor->id);
            $changes = ['released_by' => $actor->id, 'status' => 'released', 'official_number' => $number];
        } elseif ($action === 'sign-manager') {
            Access::require($actor, 'bast.sign');
            abort_unless($actor->hasRole('engineering_manager') && (int) $row->manager_id === (int) $actor->id, 403);
            abort_unless($row->status === 'released' && $row->signature_method === 'manager_in_app' && $row->manager_signature === null, 409, 'Tanda tangan internal tidak tersedia untuk versi ini.');
            abort_unless($input['consent'] ?? false, 422, 'Persetujuan penandatangan wajib.');
            $changes = ['manager_signature' => json_encode([
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'designation' => 'engineering_manager',
                'document_id' => $file->id,
                'document_hash' => $file->sha256,
                'handover_version' => (int) $row->version,
                'official_number' => $row->official_number,
                'consent_version' => 1,
                'consent_text' => self::MANAGER_CONSENT,
                'signed_at' => now()->toIso8601String(),
            ], JSON_THROW_ON_ERROR)];
        } elseif ($action === 'acknowledge-assets') {
            Access::require($actor, 'assets.verify');
            abort_unless($actor->hasRole('engineering_fixed_asset') && $row->asset_related, 403);
            abort_unless($row->status === 'released', 409);
            $changes = ['asset_acknowledged_by' => $actor->id];
        } else {
            Access::require($actor, 'bast.archive');
            abort_unless($row->status === 'released', 409);
            abort_if((int) $file->uploaded_by === (int) $actor->id, 403, 'Verifikator arsip harus berbeda dari pengunggah dokumen.');
            abort_unless(! $row->asset_related || $row->asset_acknowledged_by !== null, 409, 'Pengakuan Fixed Asset belum dicatat.');
            if ($row->signature_method === 'manager_in_app') {
                $signature = json_decode($row->manager_signature ?? '{}', true, 512, JSON_THROW_ON_ERROR);
                abort_unless((int) ($signature['actor_id'] ?? 0) === (int) $row->manager_id
                    && hash_equals($row->document_hash, $signature['document_hash'] ?? ''), 409, 'Tanda tangan internal Manager untuk PDF ini belum tersedia.');
            } else {
                abort_unless($input['manager_signed'] ?? false, 422, 'Verifikasi tanda tangan Manager wajib.');
            }
            abort_unless($input['client_signed'] ?? false, 422, 'Verifikasi tanda tangan Client eksternal wajib.');
            $minimumRetention = now('Asia/Jakarta')->addYearsNoOverflow(10)->toDateString();
            if ($file->retain_until === null || $file->retain_until < $minimumRetention) {
                $file->retain_until = $minimumRetention;
                $file->save();
            }
            $changes = ['archived_by' => $actor->id, 'status' => 'archived'];
        }
        DB::table('engineering_work_handovers')->where('id', $id)->update($changes + ['version' => (int) $row->version + 1, 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'project_bast', $id, 'handover_'.$action, $input['reason'], $changes + [
            'document_hash' => $row->document_hash, 'signature_method' => $row->signature_method,
            'external_client_signature_checked' => $action === 'archive',
            'manager_pdf_signature_checked' => $action === 'archive' && $row->signature_method === 'signed_pdf',
        ]);

        return ['id' => (string) $id, 'version' => (int) $row->version + 1];
    }

    public static function basis(int $projectId): array
    {
        $plan = DB::table('engineering_work_plans')->where('kind', 'project')->where('subject_id', $projectId)->first();

        return ['header' => DB::table('engineering_projects')->where('id', $projectId)->first(['name', 'scope', 'acceptance_criteria', 'target_date', 'budget_year', 'location', 'organization']), 'plan_version' => $plan?->version, 'plan_active' => (bool) $plan?->active, 'progress' => $plan?->active ? HierarchicalPlan::progress($plan->id) : null,
            'tests' => DB::table('engineering_work_tests')->where('project_id', $projectId)->orderBy('id')->get()->all(),
            'findings' => DB::table('engineering_work_findings')->where('project_id', $projectId)->orderBy('id')->get()->all(),
            'asset_impact' => DB::table('engineering_asset_impacts')->where('project_id', $projectId)->first(),
            'assets' => DB::table('engineering_assets')->where('project_id', $projectId)->orderBy('id')->get(['id', 'status', 'version'])->all(),
            'spps' => ExternalSpp::forProject($projectId)->orderBy('id')->get()->all()];
    }

    private static function eligible(array $basis, string $acceptance, string $signedOn): void
    {
        abort_unless($basis['plan_active'] && $basis['progress'] === 10000, 409, 'Rencana pekerjaan harus selesai terverifikasi.');
        $impact = $basis['asset_impact'];
        abort_unless($impact && ($impact->status === 'not_applicable' && filled($impact->reason) || $impact->status === 'applicable' && count($basis['assets']) > 0 && collect($basis['assets'])->every(fn ($a) => $a->status === 'verified')), 409, 'Penetapan dampak dan verifikasi teknis aset belum selesai.');
        foreach (['technical', 'external_uat'] as $type) {
            $last = collect($basis['tests'])->where('type', $type)->last();
            abort_unless($last && $last->passed && $last->status === 'verified', 409, 'Pengujian teknis dan hasil UAT eksternal terbaru harus lulus terverifikasi.');
        }
        foreach ($basis['findings'] as $f) {
            if ($f->status === 'resolved') {
                continue;
            }
            abort_unless($f->severity === 'minor' && $acceptance === 'conditional' && $f->due_on >= now('Asia/Jakarta')->toDateString() && $f->due_on <= CarbonImmutable::parse($signedOn)->addDays(14)->toDateString(), 409, 'Temuan kritis/minor yang tidak memenuhi syarat memblokir BAST.');
        }
    }

    public static function closeout(User $actor, int $projectId, array $input): array
    {
        $project = self::project($actor, $projectId);
        abort_unless((int) $project->leader_id === (int) $actor->id, 403);
        $handover = DB::table('engineering_work_handovers')->where('project_id', $projectId)->where('status', 'archived')->orderByDesc('id')->firstOrFail();
        self::proof($projectId, (int) $input['document_id']);
        $basis = self::basis($projectId);
        self::eligible($basis, $handover->acceptance, $handover->signed_on);
        self::assertArchivedBasis($projectId, $handover, $basis);
        abort_if(DB::table('engineering_work_closeouts')->where('project_id', $projectId)->where('status', 'submitted')->exists(), 409, 'Pengajuan penutupan masih menunggu keputusan.');
        $obligations = [];
        foreach ($basis['findings'] as $f) {
            if ($f->status !== 'resolved') {
                $obligations[] = ['key' => 'minor:'.$f->id, 'kind' => 'minor', 'owner_id' => $f->owner_id, 'due_on' => $f->due_on, 'reason' => $f->description];
            }
        }
        foreach ($input['obligations'] ?? [] as $o) {
            abort_unless(WorkScope::canAssign($actor, 'project', $projectId, (int) $o['owner_id']), 422);
            // Only D24 administrative/doc/asset-value obligations can be deferred here, never ledger mismatches or material facts.
            $obligations[] = $o + ['key' => 'administrative:'.count($obligations)];
        }
        self::legacyChecks($projectId, $obligations);
        $id = DB::table('engineering_work_closeouts')->insertGetId(['project_id' => $projectId, 'handover_id' => $handover->id, 'submitted_by' => $actor->id, 'document_id' => $input['document_id'], 'material_review' => $input['material_review'], 'reason' => $input['reason'], 'obligations' => json_encode($obligations, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'closeout', $id, 'closeout_submitted', $input['reason'], ['obligations' => $obligations, 'material_review' => $input['material_review']]);

        return ['id' => (string) $id, 'version' => 1];
    }

    public static function decideCloseout(User $actor, int $projectId, int $id, array $input): array
    {
        $project = self::project($actor, $projectId);
        Access::require($actor, 'projects.close.approve');
        abort_unless($actor->hasRole('engineering_manager'), 403);
        $row = DB::table('engineering_work_closeouts')->where('project_id', $projectId)->where('id', $id)->lockForUpdate()->firstOrFail();
        WorkScope::version($row, (int) $input['version']);
        abort_if((int) $row->submitted_by === (int) $actor->id, 403);
        abort_unless($row->status === 'submitted', 409);
        if ($input['accept']) {
            $handover = DB::table('engineering_work_handovers')->where('id', $row->handover_id)->firstOrFail();
            abort_unless($handover->status === 'archived', 409);
            self::proof($projectId, $handover->document_id, true);
            self::proof($projectId, $row->document_id);
            self::legacyChecks($projectId, json_decode($row->obligations, true));
            $basis = self::basis($projectId);
            self::eligible($basis, $handover->acceptance, $handover->signed_on);
            self::assertArchivedBasis($projectId, $handover, $basis);
            $minorKeys = collect(json_decode($row->obligations, true))->pluck('key');
            foreach ($basis['findings'] as $finding) {
                abort_if($finding->status !== 'resolved' && ! $minorKeys->contains('minor:'.$finding->id), 409, 'Temuan baru memerlukan pengajuan penutupan baru.');
            }
            foreach (json_decode($row->obligations, true) as $o) {
                abort_unless($o['due_on'] >= now('Asia/Jakarta')->toDateString(), 409, 'Tenggat kewajiban sudah lewat.');
            }
            abort_unless($input['known_material_complete'] ?? false, 422, 'Pekerjaan/material/SPP yang diketahui harus sudah selesai atau dibatalkan, dengan bukti tinjauan.');
            abort_unless($input['ledger_reconciled'] ?? false, 422, 'Ketidakcocokan ledger atau overalokasi aset tidak boleh dikecualikan.');
            DB::table('engineering_projects')->where('id', $projectId)->update(['status' => 'closed', 'work_status' => 'completed', 'version' => (int) $project->version + 1, 'updated_at' => now()]);
        }
        DB::table('engineering_work_closeouts')->where('id', $id)->update(['status' => $input['accept'] ? 'approved' : 'returned', 'approved_by' => $actor->id, 'version' => (int) $row->version + 1, 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'closeout', $id, 'closeout_decided', $input['reason'], ['accepted' => $input['accept'], 'material_review' => $row->material_review]);

        return ['id' => (string) $id, 'version' => (int) $row->version + 1];
    }

    public static function followup(User $actor, int $projectId, int $closeout, array $input): array
    {
        WorkScope::record($actor, 'project', $projectId, true);
        $row = DB::table('engineering_work_closeouts')->where('project_id', $projectId)->where('id', $closeout)->where('status', 'approved')->lockForUpdate()->firstOrFail();
        $obligation = collect(json_decode($row->obligations, true))->firstWhere('key', $input['obligation_key']);
        abort_unless($obligation && ((int) $obligation['owner_id'] === (int) $actor->id || $actor->hasRole('engineering_manager')), 403);
        abort_if($obligation['kind'] === 'minor', 422, 'Ajukan bukti minor melalui panel Temuan agar Leader dapat memverifikasi perbaikan.');
        $prior = DB::table('engineering_work_followups')->where('closeout_id', $closeout)->where('obligation_key', $input['obligation_key']);
        abort_if((clone $prior)->where('status', 'fulfilled')->exists(), 409, 'Kewajiban sudah terpenuhi.');
        $submit = ($input['action'] ?? 'note') === 'submit_completion';
        abort_if($submit && $prior->where('status', 'pending_review')->exists(), 409, 'Bukti penyelesaian masih menunggu review.');
        self::proof($projectId, (int) $input['document_id']);
        $id = DB::table('engineering_work_followups')->insertGetId(['closeout_id' => $closeout, 'actor_id' => $actor->id, 'obligation_key' => $input['obligation_key'], 'note' => $input['note'], 'document_id' => $input['document_id'], 'status' => $submit ? 'pending_review' : 'recorded', 'created_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'closeout', $closeout, 'closeout_followup', $input['note'], ['followup_id' => $id, 'obligation_key' => $input['obligation_key']]);

        return ['id' => (string) $id];
    }

    public static function reviewFollowup(User $actor, int $projectId, int $closeout, int $id, array $input): array
    {
        $project = WorkScope::record($actor, 'project', $projectId, true);
        Access::require($actor, 'projects.close.approve');
        abort_unless($actor->hasRole('engineering_manager'), 403);
        abort_unless($project->status === 'closed', 409);
        DB::table('engineering_work_closeouts')->where('project_id', $projectId)->where('id', $closeout)
            ->where('status', 'approved')->lockForUpdate()->firstOrFail();
        $row = DB::table('engineering_work_followups')->where('closeout_id', $closeout)->where('id', $id)->lockForUpdate()->firstOrFail();
        WorkScope::version($row, (int) $input['version']);
        abort_if((int) $row->actor_id === (int) $actor->id, 403, 'Pengaju penyelesaian tidak dapat memverifikasi bukti sendiri.');
        abort_unless($row->status === 'pending_review', 409);
        if ($input['accept']) {
            self::proof($projectId, $row->document_id);
            $evaluation = ProjectCloseout::evaluate(EngineeringProject::query()->findOrFail($projectId));
            abort_if(array_intersect(['ledger_not_reconciled', 'asset_value_discrepancy'], $evaluation['blockers']) !== [], 409, 'Rekonsiliasi biaya/aset tidak cocok.');
        }
        $status = $input['accept'] ? 'fulfilled' : 'returned';
        DB::table('engineering_work_followups')->where('id', $id)->update([
            'status' => $status, 'version' => (int) $row->version + 1, 'reviewed_by' => $actor->id,
            'review_reason' => $input['reason'], 'reviewed_at' => now(),
        ]);
        MaterialPlanning::event($actor, $projectId, 'closeout', $closeout, 'closeout_followup_reviewed', $input['reason'], [
            'followup_id' => $id, 'obligation_key' => $row->obligation_key, 'status' => $status,
        ]);

        return ['id' => (string) $id, 'version' => (int) $row->version + 1, 'status' => $status];
    }

    private static function assertArchivedBasis(int $projectId, object $handover, array $basis): void
    {
        $proof = self::proof($projectId, $handover->document_id, true);
        abort_unless(hash_equals($handover->document_hash, $proof->sha256), 409, 'Hash PDF arsip BAST telah berubah.');
        $frozen = json_decode($handover->snapshot, true, 512, JSON_THROW_ON_ERROR);
        foreach (['header', 'plan_version', 'tests', 'asset_impact'] as $field) {
            abort_unless(json_encode($frozen[$field], JSON_THROW_ON_ERROR) === json_encode($basis[$field], JSON_THROW_ON_ERROR), 409, 'Basis teknis berubah setelah BAST.');
        }
        $accepted = collect($frozen['findings'])->keyBy('id');
        foreach ($basis['findings'] as $finding) {
            if ($finding->status === 'resolved') {
                continue;
            }
            $original = $accepted->get($finding->id);
            abort_unless($original && $original['status'] !== 'resolved' && $original['owner_id'] === $finding->owner_id
                && $original['due_on'] === $finding->due_on, 409, 'Temuan terbuka di luar BAST memerlukan arsip BAST baru.');
        }
    }

    private static function legacyChecks(int $projectId, array $obligations): void
    {
        $project = EngineeringProject::query()->findOrFail($projectId);
        $existing = ProjectCloseout::evaluate($project, lockManual: true);
        $blockers = array_values(array_diff($existing['blockers'], ['bast_not_archived']));
        $rabs = DB::table('engineering_material_rabs')->where('project_id', $projectId)->select('id');
        $items = DB::table('engineering_material_items')->whereIn('rab_id', $rabs)->select('id');
        abort_if(DB::table('engineering_spp_processes')->whereIn('item_id', $items)->where('status', 'in_process')->exists()
            || DB::table('engineering_material_versions')->whereIn('item_id', $items)->where('status', 'awaiting_impact')->exists()
            || ExternalSpp::forProject($projectId)->whereIn('status', ExternalSpp::OPEN_APPROVAL)->exists(),
            409, 'Selesaikan proses SPP, review dampak RAB dan keputusan SPP yang masih terbuka.');
        abort_if($blockers !== [], 409, 'Prasyarat source yang diketahui belum selesai: '.implode(', ', $blockers));
        foreach ($existing['deferrable'] as $required) {
            abort_unless(collect($obligations)->contains(fn ($o) => ($o['source_key'] ?? null) === $required['key']), 422, 'Lengkapi kewajiban pengecualian: '.$required['title']);
        }
    }

    private static function project(User $actor, int $projectId): object
    {
        $project = WorkScope::record($actor, 'project', $projectId, true);
        abort_unless($project->approval_status === 'approved' && ! in_array($project->status, ['closed', 'cancelled'], true), 409, 'Project belum disetujui atau sudah dikunci.');

        return $project;
    }

    private static function hash(array $basis): string
    {
        return hash('sha256', json_encode($basis, JSON_THROW_ON_ERROR));
    }

    private static function reviewer(User $actor, object $project): void
    {
        abort_unless((int) $project->leader_id === (int) $actor->id || $actor->hasRole('engineering_manager'), 403);
    }
}
