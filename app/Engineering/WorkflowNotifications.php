<?php

namespace App\Engineering;

use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class WorkflowNotifications
{
    // Each audience is checked again when the recipient reads the inbox.
    private const RULES = [
        'release_bast' => ['final_bast', 'bast.sign', null, null],
        'sign_bast' => ['final_bast', 'bast.archive', 'engineering_administration', null],
        'upload_signed_bast' => ['final_bast', 'bast.prepare', 'engineering_administration', null],
        'verify_signed_bast' => ['final_bast', 'bast.sign', null, null],
        'archive_bast' => ['final_bast', 'bast.view', null, null],
        'return_final_bast' => ['final_bast', 'bast.prepare', 'engineering_administration', null],
        'reopen_bast' => ['bast', 'bast.prepare', 'engineering_administration', null],
        'closeout_submit' => ['closeout', 'closeout.decide', 'engineering_manager', null],
        'closeout_approved' => ['closeout', 'closeout.view', null, null],
        'closeout_returned' => ['closeout', 'closeout.submit', 'project_leader', null],
        'followup_closeout' => ['closeout', 'closeout.decide', 'engineering_manager', null],
        'allocate_asset_cost' => ['asset_cost', 'assets.verify', 'engineering_fixed_asset', null],
        'asset_cost_source_changed' => ['asset_cost', 'assets.allocate', 'engineering_fixed_asset', null],
        'verify_asset_cost' => ['asset_cost', 'assets.costs.view', 'project_leader', 'leader'],
        'propose_po_cost' => ['cost', 'po.approve', 'engineering_manager', null],
        'approve_po_cost' => ['cost', 'po.view', 'engineering_analyst', null],
        'reject_po_cost' => ['cost', 'po.view', 'engineering_analyst', null],
        'cancel_po' => ['cost', 'po.view', 'engineering_analyst', null],
        'overbudget_po' => ['cost', 'costs.view', null, null],
        'approve_spp' => ['cost', 'spp.record', 'engineering_administration', null],
        'create_authority_delegation' => ['authority', 'budget.approve', 'engineering_manager', 'delegate'],
        'revoke_authority_delegation' => ['authority', 'budget.approve', 'engineering_manager', 'delegate'],
        'use_authority_delegation' => ['authority', 'budget.approve', 'engineering_manager', 'grantor'],
        'record_purchase_order' => ['delivery', 'projects.view', null, 'delivery'],
        'handoff_spp' => ['spp', 'procurement.follow_up', 'engineering_analyst', null],
        'recommend_budget' => ['budget', 'budget.view', 'engineering_manager', null],
        'bast_ready_for_release' => ['bast', 'bast.view', 'engineering_manager', null],
        'delivery_due_analyst' => ['overdue', 'delivery.track', 'engineering_analyst', null],
        'delivery_due_leader' => ['overdue', 'receipts.verify', 'project_leader', 'leader'],
        'register_project_asset' => ['asset', 'assets.verify', 'engineering_fixed_asset', 'reviewer'],
        'revise_project_asset' => ['asset', 'assets.verify', 'engineering_fixed_asset', 'reviewer'],
        'verify_project_asset' => ['asset', 'projects.plan', 'project_leader', 'leader'],
        'record_technical_test' => ['testing', 'testing.verify', 'project_leader', 'leader'],
        'verify_technical_test' => ['testing', 'testing.record', null, 'recorder'],
        'reject_technical_test' => ['testing', 'testing.record', null, 'recorder'],
        'submit_project_uat' => ['uat', 'uat.accept', 'client', 'client'],
        'pass_project_uat' => ['testing', 'testing.record', 'project_leader', 'leader'],
        'fail_project_uat' => ['testing', 'testing.record', 'project_leader', 'leader'],
        'record_punch_item' => ['punch', 'punch_list.resolve', 'project_member', 'assignee'],
        'assign_punch_item' => ['punch', 'punch_list.resolve', 'project_member', 'assignee'],
        'submit_punch_repair' => ['punch', 'punch_list.manage', 'project_leader', 'leader'],
        'verify_punch_repair' => ['punch', 'punch_list.resolve', 'project_member', 'assignee'],
        'reject_punch_repair' => ['punch', 'punch_list.resolve', 'project_member', 'assignee'],
        'request_bast_handover' => ['bast', 'bast.prepare', 'engineering_administration', null],
        'prepare_bast_draft' => ['bast', 'bast.verify', 'project_leader', 'leader'],
        'verify_bast_draft' => ['bast', 'bast.prepare', 'engineering_administration', null],
        'return_bast_draft' => ['bast', 'bast.prepare', 'engineering_administration', null],
    ];

    public static function record(int $projectId, int $subjectId, int $version, int $actorId, string $event): int
    {
        if (! isset(self::RULES[$event])) {
            return 0;
        }
        $created = 0;
        [$kind, $permission, $role] = self::RULES[$event];
        $users = User::query()->where('active', true)->where('id', '!=', $actorId);
        if ($role) {
            $users->role($role);
        }
        foreach ($users->cursor() as $user) {
            if (! $user->can('notifications.own') || ! $user->can($permission) || ! self::canRead($user, $kind)) {
                continue;
            }
            $eligible = self::eligible($user, $event)->where('subject.id', $subjectId);
            if (! in_array($kind, ['delivery', 'cost'], true)) {
                $eligible->where('subject.project_id', $projectId);
            }
            if (! $eligible->exists()) {
                continue;
            }
            // Shared POs can produce one audit per SPP. A single project event is sufficient.
            $created += DB::table('engineering_workflow_notices')->insertOrIgnore([
                'user_id' => $user->id, 'project_id' => $projectId, 'subject_type' => $kind,
                'subject_id' => $subjectId, 'subject_version' => $version, 'event' => $event, 'created_at' => now(),
            ]);
        }

        return $created;
    }

    private static function eligible(User $user, string $event): Builder
    {
        [$kind, , , $relationship] = self::RULES[$event];
        if ($kind === 'overdue') {
            $source = DeliveryQuantities::overdue(ReceiptAccess::projects($user), now('Asia/Jakarta')->toDateString())
                ->select('allocation.id', 'spp.project_id');
            $query = DB::query()->fromSub($source, 'subject');
            if ($relationship === 'leader') {
                $query->whereIn('subject.project_id', DB::table('engineering_projects')->where('leader_id', $user->id)->select('id'));
            }

            return $query;
        }
        if ($kind === 'final_bast') {
            return DB::query()->fromSub(BastFinal::visible($user), 'subject');
        }
        if ($kind === 'closeout') {
            return DB::query()->fromSub(ProjectCloseout::visible($user), 'subject');
        }
        if ($kind === 'cost') {
            return DB::table('engineering_projects as subject')->selectRaw('subject.id, subject.id as project_id')
                ->whereIn('subject.id', Access::internalProjects($user)->select('id'));
        }
        $table = match ($kind) {
            'asset', 'asset_cost' => 'engineering_assets', 'testing', 'uat' => 'engineering_testing_records',
            'punch' => 'engineering_punch_items', 'bast' => 'engineering_bast_documents',
            'delivery' => 'engineering_projects', 'spp' => 'engineering_spps', 'budget' => 'engineering_budget_revisions', 'authority' => 'engineering_authority_delegations',
        };
        $query = DB::table($table.' as subject');
        if ($kind === 'delivery') {
            return $query->selectRaw('subject.id, subject.id as project_id')
                ->whereIn('subject.id', ReceiptAccess::projects($user)->select('id'))
                ->where(function ($scope) use ($user): void {
                    $scope->whereRaw('1 = 0');
                    if ($user->hasRole('project_leader') && $user->can('receipts.verify')) {
                        $scope->orWhere('subject.leader_id', $user->id);
                    }
                    if ($user->hasRole('project_member') && $user->can('receipts.record')) {
                        $scope->orWhereIn('subject.id', DB::table('engineering_project_members')->where('user_id', $user->id)->select('project_id'));
                    }
                });
        }
        $projects = match ($kind) {
            'asset', 'asset_cost' => AssetAccess::eligibleProjects($user),
            'bast' => BastAccess::projects($user),
            'uat' => TestingAccess::clientProjects($user),
            'budget', 'spp', 'authority' => Access::internalProjects($user),
            default => TestingAccess::projects($user),
        };
        $query->whereIn('subject.project_id', $projects->select('id'));
        if ($relationship === 'leader' || $relationship === 'client') {
            $column = $relationship === 'leader' ? 'leader_id' : 'client_id';
            $query->whereIn('subject.project_id', DB::table('engineering_projects')->where($column, $user->id)->select('id'));
        }
        if ($relationship === 'assignee' || $relationship === 'recorder') {
            $query->where($relationship === 'assignee' ? 'subject.assignee_id' : 'subject.recorded_by', $user->id);
        }
        if ($relationship === 'reviewer') {
            $query->where('subject.recorded_by', '!=', $user->id)->whereNotIn('subject.id',
                DB::table('engineering_asset_revisions')->where('recorded_by', $user->id)->select('asset_id'));
        }
        if ($kind === 'uat') {
            $query->where('subject.uat_client_id', $user->id)->whereNotNull('subject.uat_number');
        }
        if ($kind === 'spp') {
            $query->whereIn('subject.id', SppAccess::scope($user)->select('id'));
        }
        if ($kind === 'authority') {
            $query->where('subject.'.($relationship === 'delegate' ? 'delegate_id' : 'grantor_id'), $user->id);
        }
        if ($kind === 'punch') {
            $query->whereIn('subject.id', TestingAccess::punchItems($user)->select('engineering_punch_items.id'));
        }

        return $query;
    }

    private static function canRead(User $user, string $kind): bool
    {
        if (! $user->can('projects.view')) {
            return false;
        }

        if ($kind === 'cost') {
            return PoCostLedger::available() && $user->hasAnyRole(['engineering_manager', 'engineering_analyst', 'engineering_administration']);
        }

        return match ($kind) {
            'final_bast' => BastFinal::available() && BastFinal::canRead($user),
            'closeout' => ProjectCloseout::available() && $user->can('closeout.view'),
            'asset_cost' => AssetCosts::available() && AssetCosts::canRead($user),
            'asset' => $user->can('assets.view'),
            'bast' => BastAccess::canReadDrafts($user),
            'uat' => $user->hasRole('client') && $user->can('uat.accept'),
            'delivery', 'overdue' => ReceiptAccess::canRead($user),
            'spp' => $user->can('spp.view') && $user->can('procurement.follow_up'),
            'budget' => $user->can('budget.view'),
            'authority' => AuthorityDelegation::eligible($user) && AuthorityDelegation::available(),
            default => TestingAccess::canReadTechnical($user),
        };
    }

    public static function remindDeliveries(): int
    {
        if (! app()->environment(['local', 'testing']) || ! config('engineering.workflow_enabled')) {
            return 0;
        }
        $latest = DeliverySchedule::entries()->whereColumn('allocation_id', 'allocation.id')->latest('id')->limit(1)->select('id');
        $rows = DeliveryQuantities::overdue(EngineeringProject::query(), now('Asia/Jakarta')->toDateString())
            ->select('allocation.id', 'spp.project_id')->selectSub($latest, 'schedule_id')->orderBy('allocation.id')->cursor();
        $created = 0;
        foreach ($rows as $row) {
            foreach (['delivery_due_analyst', 'delivery_due_leader'] as $event) {
                $created += self::record((int) $row->project_id, (int) $row->id, (int) $row->schedule_id, 0, $event);
            }
        }

        return $created;
    }

    public static function visible(User $user): Builder
    {
        Access::require($user, 'notifications.own');

        return DB::table('engineering_workflow_notices as notice')
            ->join('engineering_projects as project', 'project.id', '=', 'notice.project_id')
            ->where('notice.user_id', $user->id)
            ->where(function (Builder $scope) use ($user): void {
                $scope->whereRaw('1 = 0');
                foreach (self::RULES as $event => [$kind, $permission, $role]) {
                    if (! $user->can($permission) || ($role && ! $user->hasRole($role)) || ! self::canRead($user, $kind)) {
                        continue;
                    }
                    $ids = self::eligible($user, $event)->select('subject.id');
                    $scope->orWhere(function ($part) use ($event, $ids, $kind): void {
                        $part->where('notice.event', $event)->whereIn('notice.subject_id', $ids);
                        if ($kind === 'overdue') {
                            $latest = DeliverySchedule::entries()->whereColumn('allocation_id', 'notice.subject_id')
                                ->latest('id')->limit(1)->select('id');
                            $part->where('notice.subject_version', '=', $latest);
                        }
                    });
                }
            });
    }
}
