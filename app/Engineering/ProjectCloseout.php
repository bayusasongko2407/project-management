<?php

namespace App\Engineering;

use App\Models\EngineeringAsset;
use App\Models\EngineeringDocument;
use App\Models\EngineeringProject;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ProjectCloseout
{
    public static function available(): bool
    {
        return BastFinal::available() && AssetCosts::available() && Schema::hasTable('engineering_closeout_followups');
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Migrasi penutupan proyek belum diterapkan oleh operator.');
    }

    public static function projects(User $u): Builder
    {
        Access::require($u, 'closeout.view');
        self::ready();
        $scope = Access::internalProjects($u);

        return EngineeringProject::query()->where(function ($q) use ($u, $scope) {
            $q->whereIn('id', $scope->select('id'));
            if ($u->hasRole('project_member')) {
                $q->orWhereIn('id', DB::table('engineering_project_members')->where('user_id', $u->id)->select('project_id'));
            }
            if ($u->hasRole('engineering_fixed_asset') && $u->can('assets.view')) {
                $q->orWhereIn('id', AssetAccess::eligibleProjects($u)->select('id'));
            }
        });
    }

    public static function visible(User $u)
    {
        return DB::table('engineering_project_closeouts')->whereIn('project_id', self::projects($u)->select('id'));
    }

    public static function canOwn(User $u, int $project): bool
    {
        return $u->active && $u->can('closeout.followup') && self::projects($u)->whereKey($project)->exists();
    }

    public static function fileIds(User $u)
    {
        $ids = self::visible($u)->select('id');
        $ob = DB::table('engineering_closeout_obligations')->whereIn('closeout_id', $ids);
        if (! $u->hasAnyRole(['engineering_manager', 'project_leader', 'engineering_analyst', 'engineering_administration', 'engineering_fixed_asset'])) {
            $ob->where('owner_id', $u->id);
        }

        return DB::table('engineering_documents')->where(fn ($q) => $q->whereIn('id', (clone $ob)->select('document_id'))
            ->orWhereIn('id', DB::table('engineering_closeout_followups')->whereIn('obligation_id', (clone $ob)->select('id'))->select('document_id')))->select('id');
    }

    public static function evaluate(EngineeringProject $project, bool $documentsComplete = true, bool $lockManual = false): array
    {
        self::ready();
        $id = (int) $project->id;
        $block = ManualProcurement::completionBlockers($id, $lockManual);
        $defer = [];
        $archive = DB::table('engineering_bast_archives as a')->join('engineering_bast_releases as r', 'r.id', 'a.release_id')
            ->join('engineering_bast_documents as b', 'b.id', 'r.bast_id')->join('engineering_bast_versions as v', 'v.id', 'r.bast_version_id')
            ->where('b.project_id', $id)->where('b.status', 'archived')->where('r.status', 'archived')->whereColumn('v.number', 'b.current_draft_number')
            ->orderByDesc('a.id')->first(['a.*', 'r.snapshot as release_snapshot', 'r.client_accepted_at', 'r.acceptance', 'r.canonical_document_id']);
        if (! $archive) {
            $block[] = 'bast_not_archived';
        } else {
            try {
                foreach ([$archive->pdf_document_id, $archive->evidence_document_id, $archive->canonical_document_id] as $file) {
                    BastFinal::integrity((int) $file);
                }
                abort_unless(hash_equals($archive->pdf_hash, EngineeringDocument::find($archive->pdf_document_id)->sha256) && hash_equals($archive->evidence_hash, EngineeringDocument::find($archive->evidence_document_id)->sha256), 409);
            } catch (HttpExceptionInterface) {
                $block[] = 'archive_integrity';
            }
        }
        $release = $archive ? json_decode($archive->release_snapshot, true) : null;
        $agreed = collect($release['minor_items'] ?? [])->keyBy('id');
        $punch = DB::table('engineering_punch_items')->where('project_id', $id)->where('status', '!=', 'resolved')->orderBy('id')->get();
        foreach ($punch as $p) {
            if ($p->severity === 'critical') {
                $block[] = 'critical_findings';

                continue;
            }
            $frozen = $agreed->get($p->id);
            $limit = $archive?->client_accepted_at ? Carbon::parse($archive->client_accepted_at)->setTimezone('Asia/Jakarta')->addDays(14)->toDateString() : null;
            if (! $frozen || $archive->acceptance !== 'conditional' || ! $p->due_on || $p->due_on < now('Asia/Jakarta')->toDateString() || ! $limit || $p->due_on > $limit || $p->due_on > $frozen['due_on']) {
                $block[] = 'minor_not_deferrable';

                continue;
            }
            $defer[] = ['key' => 'minor:'.$p->id, 'kind' => 'minor', 'source_id' => (string) $p->id, 'title' => 'Temuan minor: '.mb_substr($p->description, 0, 190),
                'fixed_owner_id' => (string) $p->assignee_id, 'due_limit' => $p->due_on];
        }
        if (SppFulfillment::outstandingDemand()->whereIn('demand.spp_id', DB::table('engineering_spps')->where('project_id', $id)->where('status', '!=', 'cancelled')->select('id'))->exists()) {
            $block[] = 'spp_outstanding';
        }
        if (DB::table('engineering_material_receipts')->where('project_id', $id)->where('status', 'pending_review')->exists()) {
            $block[] = 'receipts_pending';
        }
        $allocations = DeliveryQuantities::allocations($id)->orderBy('allocation.id')->get(['allocation.id', 'allocation.quantity', 'po.id as po_id', 'po.cancelled', 'po.issued_on']);
        $net = DeliveryQuantities::balances($allocations->pluck('id')->all())['net'];
        $years = [];
        foreach ($allocations as $a) {
            $years[(int) substr($a->issued_on, 0, 4)] = true;
            if (! $a->cancelled && BigDecimal::of($a->quantity)->isGreaterThan($net[$a->id] ?? 0)) {
                $block[] = 'delivery_outstanding';
            }
        }
        foreach ($allocations->pluck('po_id')->unique() as $po) {
            if (DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $po)->where('status', 'pending')->exists()) {
                $block[] = 'po_decision_pending';
            }
            if (! DB::table('engineering_purchase_orders')->where('id', $po)->value('cancelled') && ! DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $po)->where('status', 'approved')->exists()) {
                $block[] = 'po_not_approved';
            }
        }
        foreach (DB::table('engineering_cost_entries')->where('project_id', $id)->distinct()->pluck('fiscal_year') as $year) {
            $years[(int) $year] = true;
        }
        foreach (array_keys($years) as $year) {
            if (! ProjectCosts::summary($id, $year)['reconciled']) {
                $block[] = 'ledger_not_reconciled';
            }
        }
        foreach (EngineeringAsset::query()->where('project_id', $id)->orderBy('id')->get() as $asset) {
            if ($asset->status !== 'verified') {
                $block[] = 'assets_not_technically_verified';
            }
            $r = AssetCosts::review($asset);
            $bad = false;
            foreach ($r['allocations'] as $a) {
                if (! $a['source'] || ! $a['source']['reconciled'] || $a['source']['overallocated']) {
                    $bad = true;
                }
            }
            if ($bad) {
                $block[] = 'asset_value_discrepancy';

                continue;
            }
            if ($r['status'] !== 'verified') {
                $defer[] = ['key' => 'asset:'.$asset->id, 'kind' => 'asset_value', 'source_id' => (string) $asset->id,
                    'title' => 'Finalisasi administrasi/nilai aset '.$asset->code, 'fixed_owner_id' => null, 'due_limit' => null];
            }
        }
        $latest = DB::table('engineering_procurement_follow_ups')->selectRaw('spp_id, MAX(id) as latest_id')->groupBy('spp_id');
        $follow = DB::table('engineering_procurement_follow_ups as f')->joinSub($latest, 'latest', 'latest.latest_id', 'f.id')
            ->join('engineering_spps as s', 's.id', 'f.spp_id')->where('s.project_id', $id)->where('s.status', '!=', 'cancelled')->whereNotNull('f.next_follow_up_date')->orderBy('f.id')->get(['s.id', 's.number']);
        foreach ($follow as $s) {
            $defer[] = ['key' => 'procurement:'.$s->id, 'kind' => 'procurement_admin', 'source_id' => (string) $s->id, 'title' => 'Administrasi tindak lanjut SPP '.$s->number, 'fixed_owner_id' => null, 'due_limit' => null];
        }
        if (! $documentsComplete) {
            $defer[] = ['key' => 'documents', 'kind' => 'documents', 'source_id' => null, 'title' => 'Dokumen pelengkap non-BAST belum lengkap', 'fixed_owner_id' => null, 'due_limit' => null];
        }
        $ledger = DB::table('engineering_cost_entries')->where('project_id', $id)->orderBy('id')->get(['id', 'delta_idr', 'allocation_id', 'fiscal_year'])->toArray();
        $basis = ['project_id' => (string) $id, 'leader_id' => (string) $project->leader_id, 'client_id' => (string) $project->client_id,
            'scope' => $project->scope, 'criteria' => $project->acceptance_criteria, 'archive_id' => $archive ? (string) $archive->id : null,
            'archive_hash' => $archive?->pdf_hash, 'ledger_hash' => hash('sha256', PoCostLedger::encode($ledger)),
            'blockers' => array_values(array_unique($block)), 'deferrable' => $defer, 'documents_complete' => $documentsComplete];

        return $basis + ['basis_hash' => hash('sha256', PoCostLedger::encode($basis))];
    }

    private static function proof(int $project, int $id): EngineeringDocument
    {
        $proof = EngineeringDocument::query()->where('id', $id)->where(fn ($q) => $q->where('project_id', $project)
            ->orWhereIn('asset_id', DB::table('engineering_assets')->where('project_id', $project)->select('id'))
            ->orWhereIn('punch_item_id', DB::table('engineering_punch_items')->where('project_id', $project)->select('id')))->first();
        if (! $proof || $proof->purpose === ProjectSummary::PURPOSE || ! Storage::disk('local')->exists($proof->storagePath())) {
            throw ValidationException::withMessages(['document_id' => 'Pilih bukti privat dari proyek yang sama.']);
        }

        abort_unless(hash_equals($proof->sha256, hash_file('sha256', Storage::disk('local')->path($proof->storagePath()))), 409, 'Integritas bukti pengecualian tidak cocok.');

        return $proof;
    }

    public static function submit(User $u, int $projectId, array $input): array
    {
        Access::require($u, 'closeout.submit');

        return DB::transaction(function () use ($u, $projectId, $input) {
            $project = self::projects($u)->lockForUpdate()->findOrFail($projectId);
            Access::leader($u, $project, 'closeout.submit');
            abort_unless($u->hasRole('project_leader'), 403);
            WorkPlan::version($project, $input['project_version']);
            abort_unless(in_array($project->status, ['handed_over', 'closing'], true), 409, 'Penutupan memerlukan proyek yang sudah diserahterimakan.');
            abort_if(DB::table('engineering_project_closeouts')->where('project_id', $projectId)->where('status', 'submitted')->exists(), 409, 'Masih ada pengajuan penutupan menunggu keputusan.');
            $evaluation = self::evaluate($project, $input['documents_complete']);
            abort_unless(count($evaluation['blockers']) === 0, 409, 'Prasyarat penutupan belum tuntas: '.implode(', ', $evaluation['blockers']));
            abort_unless(hash_equals($evaluation['basis_hash'], $input['basis_hash']), 409, 'Dasar penutupan berubah. Muat ulang pemeriksaan.');
            $required = collect($evaluation['deferrable'])->keyBy('key');
            $received = collect($input['exceptions'])->keyBy('key');
            abort_unless($required->keys()->sort()->values()->all() === $received->keys()->sort()->values()->all(), 422, 'Setiap kewajiban tersisa harus mempunyai pengecualian; jenis lain tidak diperbolehkan.');
            foreach ($received as $key => $entry) {
                $definition = $required[$key];
                $owner = User::find($entry['owner_id']);
                abort_unless($owner && self::canOwn($owner, $projectId) && (! $definition['fixed_owner_id'] || (int) $owner->id === (int) $definition['fixed_owner_id']), 422, 'PIC harus akun aktif yang berwenang pada proyek; PIC minor mengikuti penugasan temuan.');
                abort_unless($entry['due_on'] >= now('Asia/Jakarta')->toDateString() && (! $definition['due_limit'] || $entry['due_on'] <= $definition['due_limit']), 422, 'Tenggat pengecualian tidak boleh melampaui batas minor atau sudah lewat.');
                self::proof($projectId, (int) $entry['document_id']);
            }
            $snapshot = PoCostLedger::encode($evaluation);
            $id = DB::table('engineering_project_closeouts')->insertGetId(['project_id' => $projectId, 'archive_id' => $evaluation['archive_id'],
                'submitted_by' => $u->id, 'version' => 1, 'status' => 'submitted', 'documents_complete' => $input['documents_complete'], 'reason' => $input['reason'],
                'snapshot' => $snapshot, 'basis_hash' => $evaluation['basis_hash'], 'created_at' => now()]);
            foreach ($received as $key => $entry) {
                $definition = $required[$key];
                DB::table('engineering_closeout_obligations')->insert(['closeout_id' => $id, 'owner_id' => $entry['owner_id'],
                    'document_id' => $entry['document_id'], 'obligation_key' => $key, 'kind' => $definition['kind'], 'source_id' => $definition['source_id'], 'title' => $definition['title'],
                    'reason' => $entry['reason'], 'due_on' => $entry['due_on'], 'status' => 'pending', 'version' => 1]);
            }
            $project->status = 'closing';
            $project->version++;
            $project->save();
            self::event($u, $id, $projectId, 1, 'submit', $input['reason'], $evaluation);

            return ['id' => (string) $id, 'version' => 1, 'project_version' => $project->version, 'status' => 'submitted'];
        });
    }

    public static function decide(User $u, int $id, array $input): array
    {
        Access::require($u, 'closeout.decide');
        abort_unless($u->hasRole('engineering_manager'), 403);

        return DB::transaction(function () use ($u, $id, $input) {
            $visible = self::visible($u)->where('id', $id)->first();
            abort_unless($visible, 404);
            $project = self::projects($u)->lockForUpdate()->findOrFail($visible->project_id);
            $row = DB::table('engineering_project_closeouts')->where('id', $id)->lockForUpdate()->first();
            abort_unless((int) $row->version === (int) $input['version'] && $row->status === 'submitted' && $project->status === 'closing', 409, 'Versi/status pengajuan penutupan berubah.');
            abort_if((int) $row->submitted_by === (int) $u->id, 403, 'Pengaju tidak dapat menyetujui penutupan sendiri.');
            BastFinal::password($u, $input['password']);
            $evaluation = self::evaluate($project, (bool) $row->documents_complete);
            if ($input['decision'] === 'approve') {
                abort_unless(! $evaluation['blockers'] && hash_equals($row->basis_hash, $evaluation['basis_hash']), 409, 'Prasyarat atau kewajiban penutupan berubah. Kembalikan untuk diajukan ulang.');
                foreach (DB::table('engineering_closeout_obligations')->where('closeout_id', $id)->get() as $o) {
                    self::proof((int) $project->id, (int) $o->document_id);
                    $owner = User::find($o->owner_id);
                    abort_unless($owner && self::canOwn($owner, $project->id) && $o->due_on >= now('Asia/Jakarta')->toDateString(), 409, 'PIC/tenggat pengecualian sudah tidak berlaku.');
                }
            }
            $status = $input['decision'] === 'approve' ? 'approved' : 'returned';
            $version = $row->version + 1;
            DB::table('engineering_project_closeouts')->where('id', $id)->update(['status' => $status, 'version' => $version, 'decided_by' => $u->id, 'decision_reason' => $input['reason'], 'decided_at' => now()]);
            $project->status = $status === 'approved' ? 'closed' : 'handed_over';
            $project->version++;
            $project->save();
            self::event($u, $id, $project->id, $version, $status, $input['reason'], $evaluation);

            return ['id' => (string) $id, 'version' => $version, 'project_version' => $project->version, 'status' => $status];
        });
    }

    public static function assetAllowed(int $project, ?int $asset): bool
    {
        return $asset !== null && self::available() && DB::table('engineering_closeout_obligations as o')->join('engineering_project_closeouts as c', 'c.id', 'o.closeout_id')
            ->where('c.project_id', $project)->where('c.status', 'approved')->where('o.kind', 'asset_value')->where('o.source_id', $asset)->where('o.status', '!=', 'fulfilled')->exists();
    }

    public static function punchAllowed(int $project, int $punch): bool
    {
        return self::available() && DB::table('engineering_closeout_obligations as o')->join('engineering_project_closeouts as c', 'c.id', 'o.closeout_id')
            ->where('c.project_id', $project)->where('c.status', 'approved')->where('o.kind', 'minor')->where('o.source_id', $punch)->where('o.status', '!=', 'fulfilled')->exists();
    }

    public static function followup(User $u, int $id, array $input, UploadedFile $file, string $digest): array
    {
        Access::require($u, 'closeout.followup');

        return DB::transaction(function () use ($u, $id, $input, $file, $digest) {
            $visible = DB::table('engineering_closeout_obligations as o')->join('engineering_project_closeouts as c', 'c.id', 'o.closeout_id')->whereIn('c.project_id', self::projects($u)->select('id'))->where('o.id', $id)->first(['o.id', 'c.project_id']);
            abort_unless($visible, 404);
            $project = self::projects($u)->lockForUpdate()->findOrFail($visible->project_id);
            $o = DB::table('engineering_closeout_obligations')->where('id', $id)->lockForUpdate()->first();
            $c = DB::table('engineering_project_closeouts')->find($o->closeout_id);
            abort_unless($c->status === 'approved' && $project->status === 'closed', 409, 'Tindak lanjut ini memerlukan pengecualian penutupan yang disetujui.');
            $manager = $u->hasRole('engineering_manager') && $u->can('closeout.decide');
            abort_unless((int) $o->owner_id === (int) $u->id || $manager, 403);
            abort_unless((int) $o->version === (int) $input['version'] && $o->status !== 'fulfilled', 409, 'Versi kewajiban berubah atau sudah selesai.');
            $action = $input['action'];
            $status = $o->status;
            $snapshot = [];
            if ($action === 'submit_completion') {
                $status = 'pending_review';
            } elseif (in_array($action, ['verify_completion', 'return_completion'], true)) {
                abort_unless($manager && $o->status === 'pending_review', 403);
                $last = DB::table('engineering_closeout_followups')->where('obligation_id', $id)->where('action', 'submit_completion')->orderByDesc('id')->first();
                abort_unless($last && (int) $last->actor_id !== (int) $u->id, 403, 'Pengaju penyelesaian tidak dapat memverifikasi sendiri.');
                if ($action === 'verify_completion') {
                    if ($o->kind === 'minor') {
                        abort_unless(DB::table('engineering_punch_items')->where('id', $o->source_id)->value('status') === 'resolved', 409, 'Verifikasi perbaikan temuan harus diselesaikan melalui modul temuan.');
                    }
                    $evaluation = self::evaluate($project, true);
                    abort_if(in_array('ledger_not_reconciled', $evaluation['blockers'], true) || in_array('asset_value_discrepancy', $evaluation['blockers'], true), 409, 'Rekonsiliasi biaya/aset tidak cocok.');
                    $status = 'fulfilled';
                } else {
                    $status = 'pending';
                }
            } elseif ($action === 'reassign') {
                abort_unless($manager, 403);
                $owner = User::find($input['owner_id'] ?? 0);
                abort_unless($owner && self::canOwn($owner, $project->id), 422, 'PIC baru tidak berwenang.');
                $due = $input['due_on'] ?? '';
                abort_unless($due >= now('Asia/Jakarta')->toDateString(), 422, 'Tenggat baru tidak valid.');
                if ($o->kind === 'minor') {
                    $punch = DB::table('engineering_punch_items')->where('id', $o->source_id)->first();
                    abort_unless($due <= $punch->due_on && $owner->hasRole('project_member') && PlanningAccess::member($owner, $project, true), 422, 'PIC minor harus Member proyek dan tenggat tidak dapat diperpanjang.');
                    DB::table('engineering_punch_items')->where('id', $punch->id)->update(['assignee_id' => $owner->id, 'version' => $punch->version + 1]);
                }
                DB::table('engineering_closeout_obligations')->where('id', $id)->update(['owner_id' => $owner->id, 'due_on' => $due]);
                $snapshot = ['owner_id' => (string) $owner->id, 'due_on' => $due];
            }
            $proof = app(PrivateDocument::class)->store($file, $u->id, $digest, ['project_id' => $project->id]);
            $version = $o->version + 1;
            $followupId = DB::table('engineering_closeout_followups')->insertGetId(['obligation_id' => $id, 'actor_id' => $u->id, 'document_id' => $proof->id, 'version' => $version, 'action' => $action, 'note' => $input['note'], 'snapshot' => PoCostLedger::encode($snapshot), 'created_at' => now()]);
            DB::table('engineering_closeout_obligations')->where('id', $id)->update(['status' => $status, 'version' => $version, 'completed_at' => $status === 'fulfilled' ? now() : null]);
            Audit::record($u->id, 'followup_closeout', 'project', $project->id, ['obligation_id' => $id, 'version' => $version, 'action' => $action]);
            WorkflowNotifications::record($project->id, (int) $c->id, $followupId, $u->id, 'followup_closeout');

            return ['id' => (string) $id, 'version' => $version, 'status' => $status];
        });
    }

    private static function event(User $u, int $id, int $project, int $version, string $action, string $reason, array $snapshot): void
    {
        $json = PoCostLedger::encode($snapshot);
        DB::table('engineering_closeout_events')->insert(['closeout_id' => $id, 'actor_id' => $u->id, 'version' => $version, 'action' => $action, 'reason' => $reason, 'snapshot' => $json, 'snapshot_hash' => hash('sha256', $json), 'created_at' => now()]);
        Audit::record($u->id, 'closeout_'.$action, 'project', $project, ['closeout_id' => $id, 'version' => $version]);
        WorkflowNotifications::record($project, $id, $version, $u->id, 'closeout_'.$action);
    }
}
