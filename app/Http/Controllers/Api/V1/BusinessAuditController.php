<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Organization;
use App\Engineering\WorkScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BusinessAuditController
{
    private const REQUEST_ACTIONS = ['create', 'update', 'submit', 'verify', 'return', 'approve', 'reject', 'hold', 'resume', 'assign', 'upload_document'];

    private const PROJECT_ACTIONS = [
        'register', 'record_schedule_baseline', 'reassign_leader', 'survey', 'confirm_scope', 'assign_member', 'remove_member', 'upload_document', 'create_wbs', 'update_wbs',
        'create_task', 'update_task', 'task_reported', 'task_verified', 'task_returned', 'create_milestone', 'update_milestone', 'publish_progress',
        'create_budget_item', 'update_budget_item', 'submit_budget', 'recommend_budget', 'return_budget', 'revise_budget', 'approve_budget', 'reject_budget', 'create_authority_delegation', 'revoke_authority_delegation', 'use_authority_delegation',
        'register_spp', 'update_spp', 'handoff_spp', 'correct_spp', 'record_procurement_follow_up', 'cancel_spp', 'record_purchase_order', 'approve_spp', 'propose_po_cost', 'approve_po_cost', 'reject_po_cost', 'cancel_po', 'overbudget_po',
        'record_material_receipt', 'record_material_return', 'verify_material_receipt', 'reject_material_receipt', 'update_delivery_eta',
        'assess_asset_impact', 'register_project_asset', 'allocate_asset_cost', 'verify_asset_cost', 'asset_cost_source_changed', 'revise_project_asset', 'verify_project_asset',
        'record_technical_test', 'verify_technical_test', 'reject_technical_test', 'submit_project_uat', 'pass_project_uat', 'fail_project_uat',
        'record_punch_item', 'assign_punch_item', 'submit_punch_repair', 'verify_punch_repair', 'reject_punch_repair',
        'release_bast', 'sign_bast', 'upload_signed_bast', 'verify_signed_bast', 'archive_bast', 'return_final_bast', 'reopen_bast', 'closeout_proof', 'closeout_submit', 'closeout_approved', 'closeout_returned', 'followup_closeout',
        'request_bast_handover', 'prepare_bast_draft', 'verify_bast_draft', 'return_bast_draft',
    ];

    private const CORE_ACTIONS = [
        'project_initiative_drafted',
        'manual_procurement_recorded', 'manual_procurement_corrected', 'manual_procurement_approved', 'manual_procurement_returned', 'manual_procurement_cancelled',
        'manual_procurement_movement_recorded', 'manual_procurement_movement_verified', 'manual_procurement_movement_rejected', 'manual_procurement_movement_voided',
        'created', 'updated', 'submit', 'review', 'approve', 'return', 'reject', 'assign', 'work-status',
        'cancel-own', 'request-return', 'request-cancellation', 'approve-cancellation', 'reject-cancellation',
        'set-target', 'revision-propose', 'revision-manager-approve', 'revision-client-approve', 'revision-reject',
        'carry-over', 'progress-update', 'revision_proposed', 'revision_decided', 'member_assigned', 'member_revoked',
        'project_team_add', 'project_team_category', 'project_team_activate', 'project_team_deactivate', 'project_team_remove',
        'work_file_uploaded', 'work_file_downloaded', 'plan_saved', 'task_report', 'task_verified', 'task_returned', 'milestone_recorded',
        'item_saved', 'impact_resolved', 'revision_returned', 'process_start', 'process_cancel',
        'budget_proposed', 'budget_recommend', 'budget_approve', 'budget_return', 'recorded', 'corrected', 'handoff', 'cancel', 'cancelled', 'returned', 'approved', 'rejected',
        'test_recorded', 'test_reviewed', 'finding_created', 'finding_resolve', 'finding_verify',
        'handover_prepared', 'handover_verify', 'handover_release', 'handover_sign-manager', 'handover_archive', 'handover_acknowledge-assets',
        'closeout_submitted', 'closeout_decided', 'closeout_followup', 'closeout_followup_reviewed',
    ];

    private const BAST_ACTIONS = ['release_bast', 'sign_bast', 'upload_signed_bast', 'verify_signed_bast', 'archive_bast', 'return_final_bast', 'reopen_bast', 'request_bast_handover', 'prepare_bast_draft', 'verify_bast_draft', 'return_bast_draft', 'handover_prepared', 'handover_verify', 'handover_release', 'handover_sign-manager', 'handover_archive', 'handover_acknowledge-assets'];

    private const REQUEST_STATUSES = ['draft', 'submitted', 'verified', 'revision_required', 'approved', 'rejected', 'on_hold', 'resubmitted', 'under_review', 'cancelled'];

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireRead($user, 'audit.business.view');
        abort_if($user->hasRole('client'), 403);
        $input = $request->validate([
            'subject_type' => ['required_with:subject_id', 'in:client_request,ope,project'],
            'category' => ['sometimes', 'in:workflow,bast'],
            'subject_id' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $query = DB::table('engineering_audit as audit')
            ->join('users as actor', 'actor.id', '=', 'audit.actor_id')
            ->where(function (Builder $scope) use ($user): void {
                $scope->whereRaw('1 = 0');
                if ($user->can('requests.view')) {
                    $scope->orWhere(fn (Builder $part) => $part->where('audit.entity', 'client_request')
                        ->whereIn('audit.action', self::REQUEST_ACTIONS)
                        ->whereIn('audit.entity_id', Access::requests($user)->select('id')));
                }
                if ($user->can('projects.view')) {
                    $projects = Access::projects($user);
                    if (Organization::available()) {
                        $projects->whereNull('approval_status');
                    }
                    $scope->orWhere(fn (Builder $part) => $part->where('audit.entity', 'project')
                        ->whereIn('audit.action', self::PROJECT_ACTIONS)
                        ->whereIn('audit.entity_id', $projects->select('id')));
                }
                if (Organization::available() && Access::canRead($user, 'projects.view')) {
                    $scope->orWhere(fn (Builder $part) => $part->where('audit.entity', 'project')
                        ->whereIn('audit.action', array_unique(array_merge(self::PROJECT_ACTIONS, self::CORE_ACTIONS)))
                        ->whereIn('audit.entity_id', WorkScope::readQuery($user, 'project')->select('id')));
                }
                if (Organization::available() && Access::canRead($user, 'ope.view_assigned')) {
                    $scope->orWhere(fn (Builder $part) => $part->where('audit.entity', 'ope')
                        ->whereIn('audit.action', self::CORE_ACTIONS)
                        ->whereIn('audit.entity_id', WorkScope::readQuery($user, 'ope')->select('id')));
                }
            });

        if (isset($input['subject_type'])) {
            $query->where('audit.entity', $input['subject_type']);
        }
        if (isset($input['subject_id'])) {
            $query->where('audit.entity_id', $input['subject_id']);
        }

        $bast = static fn (Builder $q) => $q->whereIn('audit.action', self::BAST_ACTIONS)
            ->orWhere(fn ($files) => $files->whereIn('audit.action', ['work_file_uploaded', 'work_file_downloaded'])
                ->whereNotNull('audit.changes->purpose')->whereIn('audit.changes->purpose', ['ope_bast', 'project_bast']))
            ->orWhere(fn ($q) => $q->whereNotNull('audit.changes->related_type')->where('audit.changes->related_type', 'project_bast'));
        if (! Access::canRead($user, 'ope_bast.view')) {
            $query->whereNot(fn ($q) => $q->where('audit.entity', 'ope')->whereIn('audit.action', ['work_file_uploaded', 'work_file_downloaded'])
                ->where(fn ($files) => $files->whereNull('audit.changes->purpose')->orWhere('audit.changes->purpose', 'ope_bast')));
        }
        if (($input['category'] ?? null) === 'bast') {
            $query->where($bast);
        } elseif (($input['category'] ?? null) === 'workflow') {
            $query->whereNot($bast);
        }

        $events = $query->orderByDesc('audit.id')->paginate($input['per_page'] ?? 25, [
            'audit.id', 'audit.action', 'audit.actor_id', 'audit.entity', 'audit.entity_id',
            'audit.changes', 'audit.request_id', 'audit.created_at', 'actor.name as actor_name',
        ]);
        $events->through(function (object $event): array {
            $changes = json_decode($event->changes, true, 512, JSON_THROW_ON_ERROR);
            $statusChange = null;
            if (in_array($changes['from'] ?? null, self::REQUEST_STATUSES, true)
                && in_array($changes['to'] ?? null, self::REQUEST_STATUSES, true)) {
                $statusChange = ['from' => $changes['from'], 'to' => $changes['to']];
            }

            return [
                'id' => (string) $event->id,
                'action' => $event->action,
                'actor' => ['id' => (string) $event->actor_id, 'name' => $event->actor_name],
                'subject_type' => $event->entity,
                'subject_id' => (string) $event->entity_id,
                'status_change' => $statusChange,
                'work_status_change' => isset($changes['work_from'], $changes['work_to']) ? ['from' => $changes['work_from'], 'to' => $changes['work_to']] : null,
                'related_type' => $changes['related_type'] ?? null,
                'category' => ($changes['related_type'] ?? null) === 'project_bast' || in_array($event->action, self::BAST_ACTIONS, true) || (in_array($event->action, ['work_file_uploaded', 'work_file_downloaded'], true) && in_array($changes['purpose'] ?? null, ['ope_bast', 'project_bast'], true)) ? 'bast' : 'workflow',
                'assignment' => isset($changes['assignment']) && in_array($event->action, ['approve', 'assign'], true) ? array_intersect_key($changes['assignment'], ['from' => true, 'to' => true, 'from_name' => true, 'to_name' => true]) : null,
                'member_id' => (in_array($event->action, ['member_assigned', 'member_revoked'], true) || str_starts_with($event->action, 'project_team_')) ? ($changes['member_id'] ?? null) : null,
                'version' => is_int($changes['version'] ?? null) ? $changes['version'] : null,
                'request_id' => $event->request_id,
                'created_at' => Carbon::parse($event->created_at)->utc()->toISOString(),
            ];
        });

        return response()->json([
            'data' => $events->items(),
            'meta' => [
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
                'per_page' => $events->perPage(),
                'total' => $events->total(),
            ],
        ]);
    }
}
