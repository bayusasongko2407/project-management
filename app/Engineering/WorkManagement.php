<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class WorkManagement
{
    public const CLIENT_EVENTS = ['created', 'submit', 'review', 'approve', 'return', 'reject', 'assign', 'work-status', 'cancel-own', 'request-return', 'approve-cancellation', 'reject-cancellation', 'set-target', 'revision-manager-approve', 'revision-client-approve', 'revision-reject', 'carry-over', 'progress-update'];

    public const OPE_REVISION_EVENTS = ['revision-propose', 'revision-manager-approve', 'revision-client-approve', 'revision-reject'];

    public const OPE_CANCELLATION_EVENTS = ['request-cancellation', 'approve-cancellation', 'reject-cancellation'];

    public static function canCreateProject(User $actor): bool
    {
        return $actor->active && $actor->hasRole('engineering_manager')
            && ! $actor->hasRole('client') && $actor->can('projects.create_draft');
    }

    public static function projectDraftsReady(): bool
    {
        return Schema::hasColumns('engineering_projects', ['project_revision', 'postponed_at']);
    }

    public static function createProjectDraft(User $actor, array $input): object
    {
        abort_unless(self::canCreateProject($actor), 403);
        abort_unless(self::projectDraftsReady(), 503, 'Pembuatan Draft Project menunggu penerapan skema terbaru.');
        self::projectLeader((int) $input['leader_id']);

        return self::create($actor, 'project', $input + ['project_revision' => 0]);
    }

    public static function projectStatus(object $row): string
    {
        return match (true) {
            $row->work_status === 'cancelled', in_array($row->approval_status, ['cancelled', 'rejected'], true) => 'cancelled',
            isset($row->postponed_at) => 'postponed',
            $row->approval_status === 'approved' => 'approved',
            default => 'draft',
        };
    }

    public static function canEditProject(User $actor, object $row): bool
    {
        if ($actor->hasRole('client') || isset($row->postponed_at)
            || in_array($row->work_status, ['completed', 'cancelled'], true) || $row->status === 'closed') {
            return false;
        }
        $leader = (int) $row->leader_id === (int) $actor->id && $actor->hasRole('project_leader');
        if ($row->approval_status === 'approved') {
            return $leader && $actor->can('projects.create_draft') && self::projectDraftsReady();
        }
        if (! in_array($row->approval_status, ['draft', 'revision_required'], true) || ! $actor->can('projects.create_draft')) {
            return false;
        }

        return (int) ($row->project_revision ?? -1) === 0
            ? $leader || self::canCreateProject($actor)
            : ((int) $row->created_by === (int) $actor->id || $leader
                || (self::canCreateProject($actor) && ! ProjectInitiatives::linked($row->id)));
    }

    private static function projectLeader(int $id): User
    {
        return User::query()->where('active', true)->whereKey($id)->role('project_leader')
            ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'client'))->first()
            ?? throw ValidationException::withMessages(['leader_id' => 'Pilih Project Leader aktif.']);
    }

    private static function requireProjectDetails(object $work): array
    {
        $missing = [];
        foreach (['location', 'classification', 'target_date', 'budget_year', 'area_department_id'] as $field) {
            if (blank($work->{$field})) {
                $missing[$field] = 'Lengkapi detail ini sebelum Project disetujui.';
            }
        }
        if ($missing) {
            throw ValidationException::withMessages($missing);
        }

        return self::projectArea((int) $work->area_department_id);
    }

    public static function create(User $actor, string $kind, array $input): object
    {
        Organization::ready();
        if ($kind === 'ope') {
            Access::require($actor, 'ope.create');
            abort_unless($actor->hasRole('client'), 403);
            self::validateOpeType($input);
            $org = Organization::snapshot((int) $actor->engineering_department_id, true);
            $temporary = (string) Str::uuid();
            $id = DB::table('engineering_opes')->insertGetId($input + ['number' => $temporary, 'temporary_number' => $temporary, 'requester_id' => $actor->id, 'request_date' => now('Asia/Jakarta')->toDateString(), 'organization' => json_encode($org, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        } else {
            Access::require($actor, 'projects.create_draft');
            abort_if($actor->hasRole('client'), 403);
            $org = isset($input['area_department_id']) ? self::projectArea((int) $input['area_department_id']) : null;
            $temporary = (string) Str::uuid();
            $id = DB::table('engineering_projects')->insertGetId($input + ['code' => $temporary, 'temporary_number' => $temporary, 'created_by' => $actor->id, 'department' => $org['department_name'] ?? null, 'organization' => $org ? json_encode($org, JSON_THROW_ON_ERROR) : null, 'approval_status' => 'draft', 'work_status' => 'planning', 'status' => 'planning', 'created_at' => now(), 'updated_at' => now()]);
        }
        $temporaryKind = $kind.'_temporary';
        $context = DocumentNumbering::workContext($org ?? [], $input['budget_year'] ?? null, $input['classification'] ?? $input['ope_type_key'] ?? null);
        if (isset($input['project_revision']) ? DocumentNumbering::hasDraftContext($temporaryKind, $context) : DocumentNumbering::configured($temporaryKind)) {
            $number = DocumentNumbering::issue($temporaryKind, $id, $context, $actor->id);
            DB::table($kind === 'ope' ? 'engineering_opes' : 'engineering_projects')->where('id', $id)->update([
                'temporary_number' => $number,
            ]);
        }
        $row = WorkScope::record($actor, $kind, $id, true);
        self::event($actor, $kind, $row, 'created', null);

        return $row;
    }

    public static function update(User $actor, string $kind, int $id, array $input, int $version, string $reason): object
    {
        $row = WorkScope::record($actor, $kind, $id, true);
        WorkScope::version($row, $version);
        abort_if(in_array($row->work_status, ['completed', 'cancelled'], true), 409, 'Pekerjaan sudah dikunci.');
        $creator = $kind === 'ope' ? $row->requester_id : $row->created_by;
        $editable = in_array($row->approval_status, ['draft', 'revision_required'], true);
        if ($kind === 'ope') {
            Access::require($actor, 'ope.update_own');
            abort_unless((int) $creator === (int) $actor->id && $editable, 403);
            self::validateOpeType($input);
        } else {
            Access::require($actor, 'projects.create_draft');
            abort_if(isset($row->postponed_at), 409, 'Lanjutkan Project sebelum mengubah detail.');
            abort_unless(self::canEditProject($actor, $row), 403);
            abort_if($row->approval_status === 'approved' && blank($reason), 422, 'Alasan revisi wajib.');
            if (array_key_exists('leader_id', $input)) {
                abort_unless(self::canCreateProject($actor) && (int) ($row->project_revision ?? -1) === 0, 403);
                self::projectLeader((int) $input['leader_id']);
            }
        }
        if (isset($input['area_department_id'])) {
            if ((int) $input['area_department_id'] === (int) $row->area_department_id) {
                unset($input['area_department_id']);
            } else {
                $org = self::projectArea((int) $input['area_department_id']);
                $input['department'] = $org['department_name'];
                $input['organization'] = json_encode($org, JSON_THROW_ON_ERROR);
            }
        }
        if ($kind === 'project' && $row->approval_status === 'approved') {
            $changes = self::revisionDelta((array) $row, $input);
            abort_if(! $changes, 422, 'Tidak ada detail Project yang berubah.');
            abort_if(DB::table('engineering_project_revisions')->where('project_id', $id)->where('status', 'pending')->exists(), 409, 'Masih ada usulan revisi Project.');
            $base = self::activeProjectRevision($row);
            $revision = DB::table('engineering_project_revisions')->insertGetId(['project_id' => $id, 'before' => json_encode(array_replace((array) $row, ['project_revision' => $base]), JSON_THROW_ON_ERROR), 'after' => json_encode($changes, JSON_THROW_ON_ERROR), 'reason' => $reason, 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);

            return self::save($actor, $kind, $row, [], 'revision_proposed', $reason, ['revision_id' => $revision, 'proposed_revision' => $base + 1]);
        }
        if ($kind === 'project' && (int) ($row->project_revision ?? -1) === 0 && self::revisionDelta((array) $row, $input)) {
            $input['submitted_by'] = null;
        }

        return self::save($actor, $kind, $row, $input, 'updated', $reason);
    }

    public static function activeProjectRevision(object $row): ?int
    {
        if ($row->approval_status !== 'approved') {
            return null;
        }

        return (int) ($row->project_revision ?? (1 + DB::table('engineering_project_revisions')
            ->where('project_id', $row->id)->where('status', 'approved')->count()));
    }

    private static function projectArea(int $departmentId): array
    {
        return Organization::activeSnapshot($departmentId, true)
            ?? throw ValidationException::withMessages(['area_department_id' => 'Pilih Departemen tujuan dengan Divisi dan Plant aktif.']);
    }

    public static function transition(User $actor, string $kind, int $id, string $action, int $version, array $input): object
    {
        $row = WorkScope::record($actor, $kind, $id, true);
        WorkScope::version($row, $version);
        $reason = $input['reason'] ?? null;
        $changes = [];
        $cancellation = null;
        $newDraft = $kind === 'project' && (int) ($row->project_revision ?? -1) === 0 && $row->approval_status === 'draft';
        $projectPauseAction = in_array($action, ['postpone', 'resume', 'cancel-draft'], true);
        if ($projectPauseAction) {
            abort_unless($kind === 'project', 404);
            self::manager($actor, 'projects.approve');
            abort_unless(self::projectDraftsReady(), 503, 'Status Project menunggu penerapan skema terbaru.');
            abort_unless(filled($reason), 422, 'Alasan wajib.');
            abort_if(in_array($row->work_status, ['completed', 'cancelled'], true) || $row->status === 'closed', 409, 'Project sudah dikunci.');
            if ($action === 'cancel-draft') {
                abort_unless(in_array($row->approval_status, ['draft', 'revision_required', 'submitted', 'resubmitted', 'under_review'], true), 409);
                $changes = ['approval_status' => 'cancelled', 'work_status' => 'cancelled', 'status' => 'cancelled', 'postponed_at' => null];
            } else {
                abort_if(in_array($row->approval_status, ['cancelled', 'rejected'], true), 409);
                abort_unless(($action === 'resume') === isset($row->postponed_at), 409, 'Status penundaan Project sudah berubah.');
                $changes['postponed_at'] = $action === 'postpone' ? now() : null;
            }

            return self::save($actor, $kind, $row, $changes + ['decision_reason' => $reason], $action, $reason);
        }
        if ($kind === 'project' && isset($row->postponed_at)) {
            abort_unless($action === 'work-status' && ($input['work_status'] ?? null) === 'cancelled', 409, 'Lanjutkan Project sebelum menjalankan tindakan ini.');
        }
        if ($newDraft && $action === 'submit') {
            Access::require($actor, 'projects.create_draft');
            abort_unless($actor->hasRole('project_leader') && (int) $row->leader_id === (int) $actor->id, 403);
            abort_if($row->submitted_by !== null, 409, 'Draft sudah siap ditinjau.');
            self::requireProjectDetails($row);

            return self::save($actor, $kind, $row, ['submitted_by' => $actor->id], 'draft-ready', $reason);
        }
        if ($kind === 'project' && $action === 'approve' && isset($row->project_revision)) {
            self::manager($actor, 'projects.approve');
            abort_unless($newDraft, 409, 'Persetujuan awal hanya tersedia pada Draft Project.');
            abort_if((int) $actor->id !== (int) $row->created_by && (int) $row->submitted_by === (int) $actor->id, 403, 'Pengaju tidak dapat menyetujui draf yang diajukannya sendiri.');
            $org = self::requireProjectDetails($row);
            self::projectLeader((int) $row->leader_id);
            $context = DocumentNumbering::workContext($org, $row->budget_year, $row->classification);
            $changes = [
                'code' => DocumentNumbering::issue('project', $id, $context, $actor->id),
                'approval_status' => 'approved', 'project_revision' => 1, 'decision_reason' => $reason,
                'department' => $org['department_name'], 'organization' => json_encode($org, JSON_THROW_ON_ERROR),
            ];

            return self::save($actor, $kind, $row, $changes, 'approve', $reason, [
                'initial_project_self_approval' => (int) $row->created_by === (int) $actor->id,
            ]);
        }
        if ($action === 'submit') {
            Access::require($actor, $kind === 'ope' ? 'ope.submit' : 'projects.create_draft');
            abort_unless((int) ($kind === 'ope' ? $row->requester_id : $row->created_by) === (int) $actor->id, 403);
            abort_unless(in_array($row->approval_status, ['draft', 'revision_required'], true), 409);
            if ($kind === 'project' && ProjectInitiatives::linked($id)) {
                abort_unless(ProjectInitiatives::canDraft($actor), 403);
            }
            if ($kind === 'ope' && Schema::hasColumns('engineering_opes', ['ope_type_key', 'ope_type_name', 'ope_attachment_requirements']) && Schema::hasColumn('engineering_documents', 'ope_category')) {
                $types = Organization::setting('ope_types', []);
                $active = collect($types)->where('active', true);
                $selected = $active->firstWhere('key', $row->ope_type_key);
                abort_if(($active->isNotEmpty() || $row->ope_type_key !== null) && ! $selected, 422, 'Pilih jenis OPE aktif atau hapus jenis yang tidak aktif sebelum mengajukan.');
                if ($selected) {
                    $required = $selected['required_categories'];
                    $uploaded = DB::table('engineering_documents as doc')->where('doc.ope_id', $id)->where('doc.purpose', 'submission')->whereNotNull('doc.ope_category')
                        ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('engineering_documents as newer')->whereColumn('newer.supersedes_id', 'doc.id'))
                        ->pluck('doc.ope_category')->all();
                    $missing = array_values(array_diff($required, $uploaded));
                    if ($missing) {
                        throw ValidationException::withMessages(['attachments' => 'Lampiran wajib belum tersedia: '.implode(', ', $missing)]);
                    }
                    $changes['ope_type_name'] = $selected['name'];
                    $changes['ope_attachment_requirements'] = json_encode($required, JSON_THROW_ON_ERROR);
                } else {
                    $changes['ope_type_name'] = null;
                    $changes['ope_attachment_requirements'] = null;
                }
            }
            $state = $kind === 'ope' && $row->approval_status === 'revision_required' ? 'resubmitted' : 'submitted';
            $changes += ['approval_status' => $state, 'submitted_by' => $actor->id];
        } elseif ($kind === 'ope' && in_array($action, ['set-target', 'revision-propose', 'revision-manager-approve', 'revision-client-approve', 'revision-reject'], true)) {
            abort_unless(Schema::hasColumns('engineering_opes', ['target_date', 'scope', 'specification']), 503, 'Fitur target dan revisi OPE menunggu penerapan migrasi.');
            abort_unless($row->approval_status === 'approved' && ! in_array($row->work_status, ['completed', 'cancelled'], true), 409, 'OPE belum disetujui atau sudah dikunci.');
            abort_unless(filled($reason), 422, 'Alasan wajib.');
            abort_if(self::pendingOpeCancellation($id) !== null, 409, 'Permintaan pembatalan masih menunggu keputusan.');
            $revision = self::pendingOpeRevision($id);
            if ($action === 'set-target') {
                self::opeLead($actor, $row);
                abort_unless($row->target_date === null && $revision === null, 409, 'Target sudah ada atau terdapat revisi menunggu keputusan.');
                abort_unless(filled($input['target_date'] ?? null), 422, 'Tanggal target wajib.');
                $changes['target_date'] = $input['target_date'];
            } elseif ($action === 'revision-propose') {
                self::opeLead($actor, $row);
                abort_if($revision !== null, 409, 'Masih ada revisi yang menunggu keputusan.');
                $fields = ['title', 'background', 'current_condition', 'expected_condition', 'location', 'priority', 'required_date', 'scope', 'specification', 'target_date'];
                $after = array_intersect_key($input, array_flip($fields));
                abort_if(isset($after['target_date']) && $row->target_date === null, 409, 'Tetapkan target Engineering awal sebelum mengajukan perubahan target.');
                abort_unless(count($after) > 0, 422, 'Isi sedikitnya satu perubahan.');
                $before = [];
                foreach ($after as $field => $value) {
                    $before[$field] = $row->{$field};
                }
                abort_unless(collect($after)->contains(fn ($value, $field) => (string) $value !== (string) $before[$field]), 422, 'Tidak ada nilai yang berubah.');

                return self::save($actor, $kind, $row, [], $action, $reason, ['ope_revision' => ['before' => $before, 'after' => $after, 'proposed_by' => $actor->id, 'proposal_reason' => $reason]]);
            } else {
                abort_unless($revision !== null, 409, 'Tidak ada revisi menunggu keputusan.');
                $proposal = $revision['proposal'];
                if ($revision['stage'] === 'manager') {
                    self::manager($actor, 'ope.review');
                    abort_if((int) $proposal['proposed_by'] === (int) $actor->id, 403, 'Pengaju tidak dapat memutuskan revisinya sendiri.');
                    abort_unless(in_array($action, ['revision-manager-approve', 'revision-reject'], true), 409);
                } else {
                    Access::require($actor, 'ope.view_own');
                    abort_unless($actor->hasRole('client') && (int) $row->requester_id === (int) $actor->id, 403);
                    abort_unless(in_array($action, ['revision-client-approve', 'revision-reject'], true), 409);
                }
                if ($action === 'revision-client-approve') {
                    foreach ($proposal['before'] as $field => $value) {
                        abort_unless((string) $row->{$field} === (string) $value, 409, 'Nilai aktif berubah; ajukan ulang revisi.');
                    }
                    $changes = $proposal['after'];
                }

                return self::save($actor, $kind, $row, $changes, $action, $reason, ['ope_revision' => $proposal]);
            }
        } elseif ($kind === 'ope' && in_array($action, ['carry-over', 'progress-update'], true)) {
            self::opeLead($actor, $row);
            abort_if(self::pendingOpeCancellation($id) !== null, 409, 'Permintaan pembatalan masih menunggu keputusan.');
            abort_unless(filled($reason), 422, 'Catatan evaluasi wajib.');
        } elseif ($kind === 'ope' && $action === 'cancel-own') {
            Access::require($actor, 'ope.update_own');
            abort_unless($actor->hasRole('client') && (int) $row->requester_id === (int) $actor->id, 403);
            abort_unless(in_array($row->approval_status, ['draft', 'rejected'], true), 409, 'Pembatalan langsung hanya tersedia untuk draf atau permintaan yang ditolak.');
            abort_unless(filled($reason), 422, 'Alasan pembatalan wajib.');
            $changes = ['approval_status' => 'cancelled'];
        } elseif ($kind === 'ope' && $action === 'request-return') {
            Access::require($actor, 'ope.view_own');
            abort_unless($actor->hasRole('client') && (int) $row->requester_id === (int) $actor->id, 403);
            abort_unless(in_array($row->approval_status, ['submitted', 'resubmitted', 'under_review'], true), 409);
            abort_unless(filled($reason), 422, 'Alasan permintaan pengembalian wajib.');
            abort_if(self::pendingOpeReturn($id) !== null, 409, 'Permintaan pengembalian masih menunggu keputusan Manager.');
        } elseif ($kind === 'ope' && in_array($action, ['request-cancellation', 'approve-cancellation', 'reject-cancellation'], true)) {
            abort_unless($row->approval_status === 'approved' && ! in_array($row->work_status, ['completed', 'cancelled'], true), 409, 'OPE belum disetujui atau sudah selesai/dibatalkan.');
            abort_unless(filled($reason), 422, 'Alasan wajib.');
            $pending = self::pendingOpeCancellation($id);
            if ($action === 'request-cancellation') {
                self::opeLead($actor, $row);
                abort_if($pending, 409, 'Permintaan pembatalan masih menunggu keputusan Manager.');
                abort_if(self::pendingOpeRevision($id) !== null, 409, 'Revisi masih menunggu keputusan.');
            } else {
                self::manager($actor, 'ope.review');
                abort_unless($pending, 409, 'Tidak ada permintaan pembatalan yang menunggu keputusan.');
                abort_if((int) $pending->actor_id === (int) $actor->id, 403, 'Pengaju tidak dapat memutuskan permintaannya sendiri.');
                if ($action === 'approve-cancellation') {
                    $changes['work_status'] = 'cancelled';
                }
            }
        } elseif (in_array($action, ['approve', 'return', 'reject', 'review', 'assign'], true)) {
            self::manager($actor, $kind === 'ope' ? 'ope.review' : 'projects.approve');
            $creator = $kind === 'ope' ? $row->requester_id : $row->created_by;
            abort_if(! ($kind === 'project' && $action === 'assign')
                && ((int) $creator === (int) $actor->id || (int) $row->submitted_by === (int) $actor->id), 403,
                'Pengaju/pembuat tidak boleh menyetujui atau meninjau pengajuannya sendiri.');
            if ($action === 'assign') {
                abort_unless($row->approval_status === 'approved', 409);
                abort_if(in_array($row->work_status, ['completed', 'cancelled'], true), 409, 'Pekerjaan sudah dikunci.');
                abort_if($kind === 'ope' && (self::pendingOpeCancellation($id) !== null || self::pendingOpeRevision($id) !== null), 409, 'Selesaikan keputusan pembatalan atau revisi sebelum mengganti Leader.');
            } else {
                abort_unless(in_array($row->approval_status, ['submitted', 'resubmitted', 'under_review'], true), 409);
            }
            if (in_array($action, ['return', 'reject', 'assign'], true)) {
                abort_unless(filled($reason), 422, 'Alasan wajib.');
            }
            if (in_array($action, ['approve', 'assign'], true)) {
                $leader = User::query()->where('active', true)->find($input['leader_id'] ?? 0);
                if (! $leader || $leader->hasRole('client') || ! $leader->hasAnyRole(['engineering_manager', 'project_leader'])) {
                    throw ValidationException::withMessages(['leader_id' => 'Pilih Leader atau Manager aktif.']);
                }
                $changes['leader_id'] = $leader->id;
                if ($action === 'approve') {
                    $org = json_decode($row->organization, true, 512, JSON_THROW_ON_ERROR);
                    $context = DocumentNumbering::workContext($org, $row->budget_year ?? null, $row->classification ?? $row->ope_type_key ?? null);
                    $changes[$kind === 'ope' ? 'number' : 'code'] = DocumentNumbering::issue($kind, $id, $context, $actor->id);
                    $changes['approval_status'] = 'approved';
                }
            } else {
                $changes['approval_status'] = match ($action) {
                    'return' => 'revision_required','reject' => 'rejected',default => 'under_review'
                };
            }
        } elseif ($action === 'work-status') {
            abort_if($actor->hasRole('client'), 403);
            abort_unless($row->approval_status === 'approved', 409);
            abort_unless((int) $row->leader_id === (int) $actor->id || $actor->hasRole('engineering_manager'), 403);
            abort_if(in_array($row->work_status, ['completed', 'cancelled'], true), 409, 'Pekerjaan telah dikunci.');
            $state = $input['work_status'];
            abort_if($kind === 'ope' && $state === 'completed' && (self::pendingOpeCancellation($id) !== null || self::pendingOpeRevision($id) !== null), 409, 'Selesaikan keputusan pembatalan atau revisi sebelum menyelesaikan OPE.');
            if ($state === 'cancelled') {
                abort_if($kind === 'ope', 409, 'Pembatalan OPE harus diajukan Leader dan diputuskan Manager.');
                self::manager($actor, 'projects.approve');
                abort_unless(filled($reason) && filled($input['impact_review'] ?? null), 422, 'Alasan dan tinjauan dampak pekerjaan/material/SPP wajib.');
                $review = ProjectCancellation::review($row);
                abort_unless($review !== null, 503, 'Tinjauan pembatalan menunggu penerapan skema Project.');
                abort_if($review['pending_revision'], 409, 'Selesaikan keputusan revisi mayor sebelum membatalkan Project.');
                abort_unless(hash_equals($review['review_hash'], $input['impact_hash'] ?? ''), 409, 'Dampak Project berubah. Muat ulang dan tinjau kembali.');
                $cancellation = $review['impact'];
                if (isset($row->postponed_at)) {
                    $changes['postponed_at'] = null;
                }
            }
            if ($state === 'completed') {
                abort_if($kind === 'project' && DB::table('engineering_project_revisions')->where('project_id', $id)->where('status', 'pending')->exists(), 409, 'Selesaikan keputusan revisi sebelum menyelesaikan Project.');
                $plan = DB::table('engineering_work_plans')->where('kind', $kind)->where('subject_id', $id)->first();
                abort_unless($plan && $plan->active && HierarchicalPlan::progress($plan->id) === 10000, 409, 'Selesaikan dan verifikasi seluruh rencana baseline terlebih dahulu.');
            }
            $changes['work_status'] = $state;
            if ($kind === 'project') {
                $changes['status'] = match ($state) {
                    'not_started' => 'ready_to_execute','completed' => 'ready_for_handover',default => $state
                };
            }
        } else {
            abort(404);
        }
        if (! in_array($action, ['request-return', 'request-cancellation', 'reject-cancellation', 'carry-over', 'progress-update'], true)) {
            $changes['decision_reason'] = $reason;
        }

        $extra = ['impact_review' => $input['impact_review'] ?? null];
        if ($cancellation !== null) {
            $extra['cancellation_impact'] = $cancellation;
        }

        return self::save($actor, $kind, $row, $changes, $action, $reason, $extra);
    }

    public static function decideRevision(User $actor, int $projectId, int $revisionId, array $input): object
    {
        self::manager($actor, 'projects.approve');
        $work = WorkScope::record($actor, 'project', $projectId, true);
        $revision = DB::table('engineering_project_revisions')->where('project_id', $projectId)->where('id', $revisionId)->lockForUpdate()->firstOrFail();
        WorkScope::version($work, (int) $input['project_version']);
        WorkScope::version($revision, (int) $input['version']);
        abort_unless($work->approval_status === 'approved' && $revision->status === 'pending' && ! isset($work->postponed_at), 409);
        abort_if(in_array($work->work_status, ['completed', 'cancelled'], true), 409, 'Pekerjaan sudah dikunci.');
        abort_if((int) $revision->created_by === (int) $actor->id, 403, 'Keputusan revisi tidak boleh oleh pengaju sendiri.');
        $before = json_decode($revision->before, true, 512, JSON_THROW_ON_ERROR);
        $changes = self::revisionDelta($before, json_decode($revision->after, true, 512, JSON_THROW_ON_ERROR));
        $baseRevision = (int) ($before['project_revision'] ?? self::activeProjectRevision($work));
        if ($input['accept']) {
            abort_unless(self::activeProjectRevision($work) === $baseRevision, 409, 'Revisi aktif berubah. Kembalikan usulan dan ajukan kembali.');
            if (isset($changes['area_department_id'])) {
                $area = Organization::activeSnapshot((int) $changes['area_department_id'], true);
                abort_unless($area !== null
                    && $area === json_decode($changes['organization'] ?? '{}', true, 512, JSON_THROW_ON_ERROR),
                    409, 'Area tujuan Project berubah atau tidak aktif. Kembalikan usulan dan ajukan kembali.');
            }
            foreach (array_keys($changes) as $key) {
                abort_unless((string) $work->{$key} === (string) ($before[$key] ?? ''), 409, 'Header aktif berubah. Kembalikan usulan revisi dan ajukan kembali berdasarkan header aktif.');
            }
        }
        DB::table('engineering_project_revisions')->where('id', $revisionId)->update(['status' => $input['accept'] ? 'approved' : 'returned', 'decided_by' => $actor->id, 'decision_reason' => $input['reason'], 'version' => (int) $revision->version + 1, 'updated_at' => now()]);

        $accepted = $input['accept'] ? $changes : [];
        if ($input['accept'] && self::projectDraftsReady()) {
            $accepted['project_revision'] = $baseRevision + 1;
        }

        return self::save($actor, 'project', $work, $accepted, 'revision_decided', $input['reason'], ['revision_id' => $revisionId, 'accepted' => $input['accept'], 'proposed_revision' => $baseRevision + 1, 'recipient_ids' => [(int) $revision->created_by]]);
    }

    public static function projectRevisions(object $work): array
    {
        $activeRevision = 1;

        return DB::table('engineering_project_revisions as r')
            ->leftJoin('users as proposer', 'proposer.id', '=', 'r.created_by')
            ->leftJoin('users as reviewer', 'reviewer.id', '=', 'r.decided_by')
            ->where('r.project_id', $work->id)->orderBy('r.id')
            ->get(['r.id', 'r.reason', 'r.status', 'r.version', 'r.created_by', 'proposer.name as proposer_name', 'r.decided_by', 'reviewer.name as reviewer_name', 'r.decision_reason', 'r.created_at', 'r.updated_at', 'r.before', 'r.after'])
            ->map(function (object $revision) use ($work, &$activeRevision): object {
                $before = json_decode($revision->before, true, 512, JSON_THROW_ON_ERROR);
                $delta = self::revisionDelta($before, json_decode($revision->after, true, 512, JSON_THROW_ON_ERROR));
                $revision->proposed_revision = (int) ($before['project_revision'] ?? $activeRevision) + 1;
                if ($revision->status === 'approved') {
                    $activeRevision = $revision->proposed_revision;
                }
                $revision->changes = [];
                foreach ($delta as $field => $value) {
                    $previous = $before[$field] ?? null;
                    $current = $work->{$field};
                    $revision->changes[] = [
                        'field' => $field,
                        'before' => $previous,
                        'after' => $value,
                        'current' => $current,
                        'conflict' => $revision->status === 'pending' && (string) $current !== (string) $previous,
                    ];
                }
                unset($revision->before, $revision->after);

                return $revision;
            })->reverse()->values()->all();
    }

    private static function revisionDelta(array $before, array $after): array
    {
        // Older proposals stored the complete submitted header. Only the changed
        // fields belong to the proposal, regardless of the stored representation.
        return array_filter($after, fn ($value, $field) => (string) $value !== (string) ($before[$field] ?? ''), ARRAY_FILTER_USE_BOTH);
    }

    public static function member(User $actor, string $kind, int $id, int $userId, int $version, bool $active, string $reason): object
    {
        $row = WorkScope::record($actor, $kind, $id, true);
        WorkScope::version($row, $version);
        WorkScope::lead($actor, $row);
        $account = User::query()->where('active', true)->findOrFail($userId);
        abort_unless(! $account->hasRole('client') && $account->hasAnyRole(['project_leader', 'project_member', 'engineering_administration', 'engineering_analyst', 'engineering_fixed_asset', 'engineering_manager']), 422);
        $q = DB::table('engineering_work_members')->where('kind', $kind)->where('subject_id', $id)->where('user_id', $userId)->whereNull('revoked_at');
        $teamReady = $kind === 'project' && Schema::hasColumn('engineering_work_members', 'kpi_category');
        if ($active) {
            abort_if($q->exists(), 409, 'Akun sudah menjadi anggota.');
            $inactive = $teamReady ? DB::table('engineering_work_members')->where('kind', $kind)->where('subject_id', $id)
                ->where('user_id', $userId)->whereNotNull('revoked_at')->whereNotNull('kpi_category')->whereNull('team_removed_at')->value('id') : null;
            if ($inactive) {
                DB::table('engineering_work_members')->where('id', $inactive)->update(['revoked_at' => null]);
            } else {
                DB::table('engineering_work_members')->insert(['kind' => $kind, 'subject_id' => $id, 'user_id' => $userId, 'assigned_by' => $actor->id, 'created_at' => now()]);
            }
        } else {
            abort_unless(filled($reason), 422);
            $changes = ['revoked_at' => now()] + ($teamReady ? ['team_removed_at' => now()] : []);
            abort_unless($q->update($changes) === 1, 409, 'Keanggotaan sudah berakhir.');
        }

        return self::save($actor, $kind, $row, [], $active ? 'member_assigned' : 'member_revoked', $reason, ['user_id' => $userId, 'recipient_ids' => $active ? [$userId] : []]);
    }

    public static function projectTeam(User $actor, int $id, array $input): object
    {
        $work = WorkScope::record($actor, 'project', $id, true);
        WorkScope::version($work, (int) $input['version']);
        WorkScope::lead($actor, $work);
        abort_unless(Schema::hasColumn('engineering_work_members', 'kpi_category'), 503, 'Pembaruan skema tim Project belum diterapkan.');
        $userId = (int) $input['user_id'];
        abort_if($userId === (int) $work->leader_id, 422, 'Kategori Leader utama ditetapkan otomatis.');
        $rows = DB::table('engineering_work_members')->where('kind', 'project')->where('subject_id', $id)
            ->where('user_id', $userId)->whereNull('team_removed_at')
            ->where(fn ($q) => $q->whereNull('revoked_at')->orWhereNotNull('kpi_category'));
        $member = $rows->orderByDesc('id')->lockForUpdate()->first();
        $action = $input['team_action'];
        if ($action === 'add' || $action === 'activate') {
            $account = User::query()->where('active', true)->findOrFail($userId);
            abort_unless(! $account->hasRole('client') && $account->hasAnyRole(['project_leader', 'project_member', 'engineering_administration', 'engineering_analyst', 'engineering_fixed_asset', 'engineering_manager']), 422);
        }
        if ($action === 'add') {
            abort_if($member, 409, 'Akun sudah tercatat sebagai anggota.');
            DB::table('engineering_work_members')->insert([
                'kind' => 'project', 'subject_id' => $id, 'user_id' => $userId, 'assigned_by' => $actor->id,
                'created_at' => now(), 'kpi_category' => $input['category'],
            ]);
        } else {
            abort_unless($member, 404);
            $changes = match ($action) {
                'category' => ['kpi_category' => $input['category']],
                'activate' => ['revoked_at' => null],
                'deactivate' => ['revoked_at' => now(), 'kpi_category' => $member->kpi_category ?? 'unassigned'],
                'remove' => ['revoked_at' => $member->revoked_at ?? now(), 'team_removed_at' => now()],
            };
            DB::table('engineering_work_members')->where('id', $member->id)->update($changes);
        }

        return self::save($actor, 'project', $work, [], 'project_team_'.$action, 'Pembaruan daftar anggota Project', [
            'user_id' => $userId, 'previous_category' => $member->kpi_category ?? null, 'category' => $input['category'] ?? $member->kpi_category ?? null,
            'recipient_ids' => in_array($action, ['add', 'activate'], true) ? [$userId] : [],
        ]);
    }

    public static function activity(User $actor, string $kind, int $subject, string $event, string $reason, array $extra = []): void
    {
        $table = $kind === 'ope' ? 'engineering_opes' : 'engineering_projects';
        $work = DB::table($table)->where('id', $subject)->lockForUpdate()->firstOrFail();
        DB::table($table)->where('id', $subject)->update(['version' => (int) $work->version + 1, 'updated_at' => now()]);
        $work = DB::table($table)->where('id', $subject)->firstOrFail();
        self::event($actor, $kind, $work, $event, $reason, $extra);
    }

    public static function pendingOpeRevision(int $id): ?array
    {
        $event = DB::table('engineering_work_events')->where('kind', 'ope')->where('subject_id', $id)
            ->whereIn('event', self::OPE_REVISION_EVENTS)
            ->orderByDesc('id')->first(['event', 'snapshot']);
        if (! $event || ! in_array($event->event, ['revision-propose', 'revision-manager-approve'], true)) {
            return null;
        }
        $snapshot = json_decode($event->snapshot, true, 512, JSON_THROW_ON_ERROR);

        return ['stage' => $event->event === 'revision-propose' ? 'manager' : 'client', 'proposal' => $snapshot['ope_revision']];
    }

    public static function pendingOpeCancellation(int $id): ?object
    {
        $event = DB::table('engineering_work_events as e')->leftJoin('users as actor', 'actor.id', '=', 'e.actor_id')
            ->where('e.kind', 'ope')->where('e.subject_id', $id)
            ->whereIn('e.event', self::OPE_CANCELLATION_EVENTS)
            ->orderByDesc('e.id')->first(['e.event', 'e.actor_id', 'actor.name as actor_name', 'e.reason', 'e.created_at']);

        return $event && $event->event === 'request-cancellation' ? $event : null;
    }

    public static function pendingOpeReturn(int $id): ?array
    {
        $event = DB::table('engineering_work_events')->where('kind', 'ope')->where('subject_id', $id)
            ->whereIn('event', ['submit', 'request-return', 'return', 'reject', 'approve'])
            ->orderByDesc('id')->first(['event', 'reason', 'created_at']);

        return ($event->event ?? null) === 'request-return'
            ? ['reason' => $event->reason, 'created_at' => $event->created_at]
            : null;
    }

    private static function opeLead(User $actor, object $work): void
    {
        abort_unless($actor->hasAnyRole(['project_leader', 'engineering_manager']), 403);
        WorkScope::lead($actor, $work);
    }

    private static function validateOpeType(array &$input): void
    {
        if (! array_key_exists('ope_type_key', $input)) {
            return;
        }
        abort_unless(Schema::hasColumn('engineering_opes', 'ope_type_key'), 503, 'Migrasi jenis OPE belum diterapkan.');
        if ($input['ope_type_key'] === null) {
            $input['ope_type_name'] = null;

            return;
        }
        $selected = collect(Organization::setting('ope_types', []))->where('active', true)->firstWhere('key', $input['ope_type_key']);
        abort_unless($selected, 422, 'Pilih jenis OPE aktif.');
        $input['ope_type_name'] = $selected['name'];
    }

    private static function manager(User $actor, string $permission): void
    {
        Access::require($actor, $permission);
        abort_unless($actor->hasRole('engineering_manager') && ! $actor->hasRole('client'), 403);
    }

    private static function save(User $actor, string $kind, object $row, array $changes, string $event, ?string $reason, array $extra = []): object
    {
        DB::table($kind === 'ope' ? 'engineering_opes' : 'engineering_projects')->where('id', $row->id)->update($changes + ['version' => (int) $row->version + 1, 'updated_at' => now()]);
        $updated = WorkScope::record($actor, $kind, $row->id, true);
        self::event($actor, $kind, $updated, $event, $reason, $extra + ['previous_leader_id' => $row->leader_id, 'previous_approval_status' => $row->approval_status, 'previous_work_status' => $row->work_status]);

        return $updated;
    }

    public static function event(User $actor, string $kind, object $row, string $event, ?string $reason, array $extra = []): void
    {
        $id = DB::table('engineering_work_events')->insertGetId(['kind' => $kind, 'subject_id' => $row->id, 'version' => $row->version, 'event' => $event, 'actor_id' => $actor->id, 'reason' => $reason, 'snapshot' => json_encode((array) $row + $extra, JSON_THROW_ON_ERROR), 'created_at' => now()]);
        $audit = ['version' => $row->version, 'reason' => $reason] + array_intersect_key($extra, ['related_type' => true, 'related_id' => true, 'initial_project_self_approval' => true, 'revision_id' => true, 'proposed_revision' => true]);
        if (isset($extra['previous_approval_status']) && $extra['previous_approval_status'] !== $row->approval_status) {
            $audit['from'] = $extra['previous_approval_status'];
            $audit['to'] = $row->approval_status;
        }
        if (isset($extra['previous_work_status']) && $extra['previous_work_status'] !== $row->work_status) {
            $audit['work_from'] = $extra['previous_work_status'];
            $audit['work_to'] = $row->work_status;
        }
        if (in_array($event, ['approve', 'assign'], true) && ! isset($extra['related_type'])) {
            $previous = $extra['previous_leader_id'] ?? null;
            $names = User::query()->whereIn('id', array_filter([$previous, $row->leader_id]))->pluck('name', 'id');
            $audit['assignment'] = ['from' => $previous, 'to' => $row->leader_id, 'from_name' => $names->get($previous), 'to_name' => $names->get($row->leader_id)];
        }
        if (in_array($event, ['member_assigned', 'member_revoked'], true)) {
            $audit['member_id'] = $extra['user_id'];
        }
        if (str_starts_with($event, 'project_team_')) {
            $audit['member_id'] = $extra['user_id'];
            $audit['previous_category'] = $extra['previous_category'];
            $audit['category'] = $extra['category'];
        }
        Audit::record($actor->id, $event, $kind, $row->id, $audit);
        $recipients = array_merge($extra['recipient_ids'] ?? [], [(int) ($row->requester_id ?? $row->created_by), (int) $row->leader_id, (int) ($extra['previous_leader_id'] ?? 0)]);
        if (in_array($event, ['submit', 'draft-ready', 'updated', 'request-return', 'request-cancellation', 'revision-propose', 'revision_proposed'], true)) {
            $recipients = array_merge($recipients, User::role('engineering_manager')->where('active', true)->pluck('id')->all());
        }
        if (in_array($event, ['request-cancellation', 'revision-propose'], true)) {
            $recipients = array_filter($recipients, fn ($id) => (int) $id !== (int) $row->requester_id);
        }
        $accounts = User::query()->where('active', true)->whereIn('id', array_unique(array_filter($recipients)))
            ->where('id', '!=', $actor->id)->with('roles')->get();
        foreach ($accounts as $account) {
            if (! $account->hasRole('client') || ($kind === 'ope' && in_array($event, self::CLIENT_EVENTS, true))) {
                DB::table('engineering_work_notices')->insertOrIgnore(['recipient_id' => $account->id, 'event_id' => $id]);
            }
        }
    }
}
