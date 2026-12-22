<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\ApprovalInbox;
use App\Engineering\HierarchicalPlan;
use App\Engineering\Organization;
use App\Engineering\PhysicalProgress;
use App\Engineering\ProjectCancellation;
use App\Engineering\ProjectCompletion;
use App\Engineering\ProjectInitiatives;
use App\Engineering\ProjectTaskPlan;
use App\Engineering\WorkManagement;
use App\Engineering\WorkPlan;
use App\Engineering\WorkScope;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class WorkController
{
    public function approvals(Request $r)
    {
        abort_unless(ApprovalInbox::canView($r->user()), 403);
        $v = $r->validate(['section' => 'sometimes|in:mine,waiting,returned,monitor', 'page' => 'sometimes|integer|min:1']);

        return response()->json(DB::transaction(fn () => ApprovalInbox::read($r->user(), $v['section'] ?? 'mine', (int) ($v['page'] ?? 1))));
    }

    public function index(Request $r, string $kind)
    {
        $v = $r->validate(['q' => 'nullable|string|max:120', 'page' => 'sometimes|integer|min:1', 'approval_status' => 'nullable|in:draft,submitted,resubmitted,under_review,revision_required,approved,rejected,cancelled', 'work_status' => 'nullable|in:planning,not_started,in_progress,on_hold,finishing,completed,cancelled', 'project_status' => 'nullable|in:draft,approved,postponed,cancelled']);
        $q = WorkScope::readQuery($r->user(), $kind);
        if (filled($v['q'] ?? null)) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $v['q']).'%';
            $q->where(fn ($search) => $search
                ->whereRaw(($kind === 'ope' ? 'title' : 'name')." LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw(($kind === 'ope' ? 'number' : 'code')." LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("temporary_number LIKE ? ESCAPE '!'", [$term]));
        }
        foreach (['approval_status', 'work_status'] as $field) {
            if (filled($v[$field] ?? null)) {
                $q->where($field, $v[$field]);
            }
        }
        if (filled($v['project_status'] ?? null)) {
            abort_unless($kind === 'project', 422);
            $ready = WorkManagement::projectDraftsReady();
            if ($v['project_status'] === 'cancelled') {
                $q->where(fn ($state) => $state->whereIn('approval_status', ['cancelled', 'rejected'])->orWhere('work_status', 'cancelled'));
            } else {
                $q->whereNotIn('approval_status', ['cancelled', 'rejected'])->where('work_status', '!=', 'cancelled');
                if ($v['project_status'] === 'postponed') {
                    $ready ? $q->whereNotNull('postponed_at') : $q->whereRaw('1 = 0');
                } else {
                    if ($ready) {
                        $q->whereNull('postponed_at');
                    }
                    $q->where('approval_status', $v['project_status'] === 'approved' ? '=' : '!=', 'approved');
                }
            }
        }
        $p = $q->orderByDesc('id')->paginate(25);

        return response()->json(['data' => $p->getCollection()->map(fn ($row) => $this->resource($row, $kind, $r->user()->hasRole('client'))), 'meta' => ['current_page' => $p->currentPage(), 'last_page' => $p->lastPage(), 'total' => $p->total()]]);
    }

    public function create(Request $r, string $kind)
    {
        if ($kind === 'ope') {
            return $this->saved(WorkManagement::create($r->user(), $kind, $r->validate($this->rules($kind))), $kind, 201);
        }
        abort_unless(WorkManagement::canCreateProject($r->user()), 403);
        $input = $r->validate($this->rules($kind, 'create') + ['leader_id' => 'required|integer|min:1', 'initiative_id' => 'prohibited']);

        return $this->saved(WorkManagement::createProjectDraft($r->user(), $input), $kind, 201);
    }

    public function show(Request $r, string $kind, int $id)
    {
        $row = WorkScope::readRecord($r->user(), $kind, $id);
        $client = $r->user()->hasRole('client');
        $operational = WorkScope::hasOperationalAccess($r->user(), $kind, $id);
        $projectManager = $kind === 'project' && ! $client && $r->user()->hasRole('engineering_manager') && $r->user()->can('projects.approve');
        $history = DB::table('engineering_work_events as e')->leftJoin('users as actor', 'actor.id', '=', 'e.actor_id')->where('e.kind', $kind)->where('e.subject_id', $id)
            ->when($client, fn ($events) => $events->whereIn('event', WorkManagement::CLIENT_EVENTS))
            ->orderByDesc('e.id')->get(['e.version', 'e.event', 'e.actor_id', 'actor.name as actor_name', 'e.reason', 'e.created_at', 'e.snapshot']);
        $history->each(function (object $event, int $index) use ($history, $projectManager): void {
            $after = json_decode($event->snapshot, true) ?: [];
            $previous = $history->get($index + 1);
            $before = $previous ? (json_decode($previous->snapshot, true) ?: []) : [];
            foreach (['approval_status' => 'approval', 'work_status' => 'work'] as $field => $prefix) {
                if (isset($before[$field], $after[$field]) && $before[$field] !== $after[$field]) {
                    $event->{$prefix.'_from'} = $before[$field];
                    $event->{$prefix.'_to'} = $after[$field];
                }
            }
            if ($projectManager && $event->event === 'work-status' && ($event->work_to ?? null) === 'cancelled') {
                $event->impact_review = $after['impact_review'] ?? null;
                $event->cancellation_impact = $after['cancellation_impact'] ?? null;
            }
        });
        $history->each(function (object $event): void {
            unset($event->snapshot);
        });
        if ($client) {
            $history->each(function (object $event): void {
                if (! in_array($event->event, ['return', 'reject', 'cancel-own', 'request-return', 'approve-cancellation', 'reject-cancellation', 'revision-manager-approve', 'revision-client-approve', 'revision-reject', 'progress-update'], true)) {
                    $event->reason = null;
                }
            });
        }

        $opeRevision = $kind === 'ope' ? WorkManagement::pendingOpeRevision($id) : null;
        if ($client && ($opeRevision['stage'] ?? null) !== 'client') {
            $opeRevision = null;
        }
        $canSeeReturnRequest = $client || Access::monitorsBusiness($r->user()) || ($r->user()->hasRole('engineering_manager') && $r->user()->can('ope.review'));

        $initiative = $kind === 'project' && ProjectInitiatives::available()
            ? ProjectInitiatives::resourceQuery(DB::table(ProjectInitiatives::TABLE)->where('project_id', $id))->first() : null;

        $members = DB::table('engineering_work_members as m')->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.kind', $kind)->where('m.subject_id', $id);
        $teamReady = $kind === 'project' && Schema::hasColumn('engineering_work_members', 'kpi_category');

        return response()->json(['data' => $this->resource($row, $kind, $client) + [
            'project_initiative' => $initiative,
            'can_operate' => $operational,
            'can_operate_team' => ! $client && WorkScope::hasTeamAccess($r->user(), $kind, $id),
            'can_edit_project' => $kind === 'project' && $operational && WorkManagement::canEditProject($r->user(), $row),
            'project_cancellation_review' => $projectManager && $row->approval_status === 'approved'
                && ! in_array($row->work_status, ['completed', 'cancelled'], true) ? ProjectCancellation::review($row) : null,
            'can_upload_followup' => $operational && $kind === 'project' && $row->status === 'closed' && ProjectCompletion::canUploadFollowup($r->user(), $id),
            'cancellation_request' => $kind === 'ope' && ! $client ? WorkManagement::pendingOpeCancellation($id) : null,
            'return_request' => $kind === 'ope' && $canSeeReturnRequest && in_array($row->approval_status, ['submitted', 'resubmitted', 'under_review'], true)
                ? WorkManagement::pendingOpeReturn($id) : null,
            'ope_revision' => $opeRevision,
            'ope_revision_ready' => $kind === 'ope' && Schema::hasColumns('engineering_opes', ['target_date', 'scope', 'specification']),
            'history' => $history,
            'revisions' => $kind === 'project' ? WorkManagement::projectRevisions($row) : [],
            'members' => $client ? [] : (clone $members)->whereNull('m.revoked_at')->get(['u.id', 'u.name', 'u.active']),
            'team_ready' => $teamReady,
            'project_team' => $client || ! $teamReady ? [] : $members->whereNull('m.team_removed_at')
                ->where(fn ($q) => $q->whereNull('m.revoked_at')->orWhereNotNull('m.kpi_category'))
                ->orderBy('u.name')->get(['u.id', 'u.name', 'u.active as account_active', 'm.kpi_category', 'm.revoked_at'])
                ->map(fn ($member) => ['id' => $member->id, 'name' => $member->name, 'active' => $member->revoked_at === null,
                    'account_active' => (bool) $member->account_active, 'category' => in_array($member->kpi_category, ['direct', 'indirect'], true) ? $member->kpi_category : null]),
        ]]);
    }

    public function update(Request $r, string $kind, int $id)
    {
        $v = $r->validate($this->rules($kind, 'update') + [
            'version' => 'required|integer|min:1',
            'reason' => ($kind === 'project' ? 'nullable' : 'required').'|string|max:2000',
            'leader_id' => $kind === 'project' ? 'sometimes|required|integer|min:1' : 'prohibited',
        ]);
        $version = (int) $v['version'];
        $reason = $v['reason'] ?? '';
        unset($v['version'],$v['reason']);

        return $this->saved(WorkManagement::update($r->user(), $kind, $id, $v, $version, $reason), $kind);
    }

    public function transition(Request $r, string $kind, int $id, string $action)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'reason' => 'nullable|string|max:2000', 'leader_id' => 'nullable|integer|min:1', 'work_status' => 'required_if:action,work-status|in:planning,not_started,in_progress,on_hold,finishing,completed,cancelled', 'impact_review' => 'nullable|string|max:5000', 'target_date' => 'sometimes|required|date_format:Y-m-d', 'title' => 'sometimes|required|string|max:200', 'background' => 'sometimes|required|string|max:10000', 'current_condition' => 'sometimes|required|string|max:10000', 'expected_condition' => 'sometimes|required|string|max:10000', 'location' => 'sometimes|required|string|max:200', 'priority' => 'sometimes|required|in:low,normal,high,urgent', 'required_date' => 'sometimes|required|date_format:Y-m-d', 'scope' => 'sometimes|nullable|string|max:10000', 'specification' => 'sometimes|nullable|string|max:10000']);
        if ($action === 'work-status') {
            $r->validate(['work_status' => 'required']);
            if ($kind === 'project' && $v['work_status'] === 'cancelled') {
                $v += $r->validate(['impact_hash' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']]);
            }
        }

        return $this->saved(WorkManagement::transition($r->user(), $kind, $id, $action, (int) $v['version'], $v), $kind);
    }

    public function decideRevision(Request $r, int $id, int $revision)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'project_version' => 'required|integer|min:1', 'accept' => 'required|boolean', 'reason' => 'required|string|max:2000']);

        return $this->saved(WorkManagement::decideRevision($r->user(), $id, $revision, $v), 'project');
    }

    public function member(Request $r, string $kind, int $id)
    {
        if ($kind === 'project' && $r->has('team_action')) {
            $v = $r->validate([
                'version' => 'required|integer|min:1', 'user_id' => 'required|integer|min:1',
                'team_action' => 'required|in:add,category,activate,deactivate,remove',
                'category' => 'required_if:team_action,add,category|in:direct,indirect',
            ]);

            return $this->saved(WorkManagement::projectTeam($r->user(), $id, $v), $kind);
        }

        $v = $r->validate(['version' => 'required|integer|min:1', 'user_id' => 'required|integer|min:1', 'active' => 'required|boolean', 'reason' => 'required|string|max:2000']);

        return $this->saved(WorkManagement::member($r->user(), $kind, $id, (int) $v['user_id'], (int) $v['version'], $v['active'], $v['reason']), $kind);
    }

    public function plan(Request $r, string $kind, int $id)
    {
        abort_if($r->user()->hasRole('client'), 403);

        return response()->json(['data' => DB::transaction(fn () => HierarchicalPlan::read($r->user(), $kind, $id, true))]);
    }

    public function planHistory(Request $r, string $kind, int $id, ?int $version = null)
    {
        abort_if($r->user()->hasRole('client'), 403);
        WorkScope::readRecord($r->user(), $kind, $id);
        $history = DB::table('engineering_plan_history as history')
            ->join('engineering_work_plans as plan', 'plan.id', '=', 'history.plan_id')
            ->join('users as actor', 'actor.id', '=', 'history.actor_id')
            ->where('plan.kind', $kind)->where('plan.subject_id', $id)
            ->select('history.*', 'actor.name as actor_name');
        $serialize = static function ($row, bool $detail = false): array {
            $snapshot = json_decode($row->snapshot, true, 512, JSON_THROW_ON_ERROR);
            $data = [
                'version' => (int) $row->version, 'actor_name' => $row->actor_name, 'reason' => $row->reason,
                'created_at' => Carbon::parse($row->created_at, 'UTC')->toISOString(), 'active' => (bool) $snapshot['active'],
                'progress' => $snapshot['progress'] ?? null, 'planned_progress' => $snapshot['planned_progress'] ?? null,
                'schedule_variance' => $snapshot['schedule_variance'] ?? null, 'schedule_as_of' => $snapshot['schedule_as_of'] ?? null,
            ];

            return $detail ? $data + ['snapshot' => $snapshot] : $data;
        };
        if ($version !== null) {
            return response()->json(['data' => $serialize($history->where('history.version', $version)->firstOrFail(), true)]);
        }
        $r->validate(['page' => 'sometimes|integer|min:1']);

        return ProjectPlanController::collection($history->orderByDesc('history.version')->paginate(25), fn ($row) => $serialize($row));
    }

    public function clientProgress(Request $r, string $kind, int $id)
    {
        abort_unless($kind === 'ope' && $r->user()->hasRole('client'), 403);
        $work = WorkScope::record($r->user(), 'ope', $id);
        abort_unless($work->approval_status === 'approved', 404);
        $plan = DB::table('engineering_work_plans')->where('kind', 'ope')->where('subject_id', $id)->where('active', true)->first();
        $milestones = $plan
            ? DB::table('engineering_plan_milestones')->where('plan_id', $plan->id)->where('active', true)->orderBy('planned_date')->orderBy('id')->get(['title', 'planned_date', 'actual_date'])
            : collect();

        return response()->json(['data' => [
            'work_status' => $work->work_status,
            'progress' => $plan ? PhysicalProgress::decimal(HierarchicalPlan::progress((int) $plan->id)) : null,
            'milestones' => $milestones,
            'update' => DB::table('engineering_work_events')->where('kind', 'ope')->where('subject_id', $id)->where('event', 'progress-update')->orderByDesc('id')->first(['reason', 'created_at']),
        ]]);
    }

    public function savePlan(Request $r, string $kind, int $id)
    {
        $weight = ['required', 'string', WorkPlan::DECIMAL];
        $key = 'required|string|max:40|regex:/^[A-Za-z0-9_.-]+$/D';
        $v = $r->validate(['version' => 'required|integer|min:0', 'activate' => 'required|boolean', 'reason' => 'required|string|max:2000',
            'weight_suggestion' => 'sometimes|in:manual,equal,task_count,duration,effort',
            'schedule_points' => 'sometimes|array|list|max:100', 'schedule_points.*' => 'required|array:date,percent',
            'schedule_points.*.date' => 'required|date_format:Y-m-d', 'schedule_points.*.percent' => $weight,
            'nodes' => 'present|array|list|max:500', 'nodes.*.key' => $key, 'nodes.*.title' => 'required|string|max:200', 'nodes.*.parent_key' => 'nullable|string|max:40', 'nodes.*.weight' => $weight,
            'tasks' => 'present|array|list|max:1000', 'tasks.*.key' => $key, 'tasks.*.node_key' => 'required|string|max:40', 'tasks.*.title' => 'required|string|max:200', 'tasks.*.assignee_id' => 'required|integer|min:1', 'tasks.*.weight' => $weight, 'tasks.*.effort_points' => 'sometimes|nullable|integer|min:1|max:10000', 'tasks.*.start_date' => 'required|date_format:Y-m-d', 'tasks.*.due_date' => 'required|date_format:Y-m-d', 'tasks.*.predecessors' => 'present|array|list|max:100', 'tasks.*.predecessors.*' => 'required|string|max:40',
            'milestones' => 'present|array|list|max:500', 'milestones.*.key' => $key, 'milestones.*.title' => 'required|string|max:200', 'milestones.*.node_key' => 'nullable|string|max:40', 'milestones.*.planned_date' => 'required|date_format:Y-m-d', 'milestones.*.criteria' => 'required|string|max:2000']);

        return response()->json(['data' => HierarchicalPlan::save($r->user(), $kind, $id, $v)]);
    }

    public function saveProjectTask(Request $request, int $id)
    {
        $fields = [
            'title' => 'required|string|max:200', 'description' => 'nullable|string|max:5000',
            'assignee_ids.*' => 'required|integer|min:1',
            'start_date' => 'required|date_format:Y-m-d', 'due_date' => 'required|date_format:Y-m-d',
        ];
        $rules = [
            'version' => 'required|integer|min:0',
            'task' => 'required|array:key,title,description,assignee_ids,start_date,due_date,subtasks',
            'task.key' => ['sometimes', 'required', 'regex:/^P-[0-9a-f-]{36}$/D'],
            'task.assignee_ids' => 'required|array|list|size:1',
            'task.due_date' => 'required|date_format:Y-m-d|after_or_equal:task.start_date',
            'task.subtasks' => 'present|array|list|max:100',
            'task.subtasks.*' => 'required|array:key,title,description,assignee_ids,start_date,due_date',
            'task.subtasks.*.key' => ['sometimes', 'required', 'regex:/^S-[0-9a-f-]{36}$/D', 'distinct'],
            'task.subtasks.*.assignee_ids' => 'required|array|list|min:1|max:30',
            'task.subtasks.*.due_date' => 'required|date_format:Y-m-d|after_or_equal:task.subtasks.*.start_date',
        ];
        foreach ($fields as $field => $rule) {
            $rules += ['task.'.$field => $rule, 'task.subtasks.*.'.$field => $rule];
        }
        $input = $request->validate($rules);

        return response()->json(['data' => ProjectTaskPlan::save($request->user(), $id, (int) $input['version'], $input['task'])]);
    }

    public function milestone(Request $r, string $kind, int $id, string $key)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'actual_date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'reason' => 'required|string|max:2000']);

        return response()->json(['data' => HierarchicalPlan::milestone($r->user(), $kind, $id, $key, $v)]);
    }

    public function task(Request $r, string $kind, int $id, int $task, string $action)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'notes' => 'required|string|max:2000'] + ($action === 'verify' ? ['accept' => 'required|boolean'] : ['progress' => ['required', 'string', WorkPlan::DECIMAL], 'work_date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString()]));

        return response()->json(['data' => HierarchicalPlan::report($r->user(), $kind, $id, $task, $v, $action === 'verify')]);
    }

    public function options(Request $r)
    {
        Organization::ready();
        $client = $r->user()->hasRole('client');
        $department = $client ? $r->user()->engineering_department_id : Organization::setting('default_department_id');
        $org = $department ? Organization::activeSnapshot((int) $department) : null;
        $canSelectProjectArea = ! $client && ($r->user()->can('projects.create_draft') || $r->user()->can('projects.approve'));
        $projectAreas = $canSelectProjectArea ? Organization::projectAreas() : [];
        $people = [];
        if (! $client && ($r->user()->can('projects.create_draft') || $r->user()->can('ope.view_assigned'))) {
            $people = User::query()->where('active', true)->whereDoesntHave('roles', fn ($q) => $q->where('name', 'client'))->whereHas('roles', fn ($q) => $q->whereIn('name', ['engineering_manager', 'project_leader', 'project_member', 'engineering_administration', 'engineering_analyst', 'engineering_fixed_asset']))->orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['id' => (string) $u->id, 'name' => $u->name, 'roles' => $u->getRoleNames()]);
        }

        $typesReady = Schema::hasColumns('engineering_opes', ['ope_type_key', 'ope_attachment_requirements']) && Schema::hasColumn('engineering_documents', 'ope_category');

        return response()->json(['data' => ['organization' => $org, 'project_areas' => $projectAreas, 'people' => $people, 'project_drafts' => [
            'ready' => ! $client && WorkManagement::projectDraftsReady(),
            'can_create' => WorkManagement::canCreateProject($r->user()),
        ], 'ope_types_ready' => $typesReady, 'ope_types' => $typesReady ? Organization::setting('ope_types', []) : [], 'integration' => ['enabled' => false, 'state' => 'deferred', 'data_complete' => false]]]);
    }

    public function dashboard(Request $r)
    {
        $result = [];
        foreach ($r->user()->hasRole('client') ? ['ope'] : ['ope', 'project'] as $kind) {
            if (! Access::canRead($r->user(), $kind === 'ope' ? 'ope.view_assigned' : 'projects.view') && ! $r->user()->hasRole('client')) {
                continue;
            }
            $q = WorkScope::readQuery($r->user(), $kind);
            $result[$kind] = ['total' => (clone $q)->count(), 'approval' => (clone $q)->select('approval_status')->selectRaw('COUNT(*) as total')->groupBy('approval_status')->get(), 'execution' => (clone $q)->select('work_status')->selectRaw('COUNT(*) as total')->groupBy('work_status')->get()];
            $approved = (clone $q)->where('approval_status', 'approved')->where('work_status', '!=', 'cancelled');
            if (Schema::hasTable('engineering_work_plans') && Schema::hasTable('engineering_plan_nodes') && Schema::hasTable('engineering_plan_tasks')) {
                $plans = DB::table('engineering_work_plans')->where('kind', $kind)->where('active', true)
                    ->whereIn('subject_id', (clone $approved)->select('id'))->get(['id', 'subject_id']);
                $progress = HierarchicalPlan::progressBatch($plans->pluck('id')->map(fn ($id) => (int) $id)->all());
                $values = $plans->map(fn ($plan) => $progress[(int) $plan->id] ?? null)->filter(fn ($value) => $value !== null);
                $result[$kind]['work_progress'] = [
                    'available' => true,
                    'tracked_work_items' => $values->count(),
                    'without_active_plan' => max(0, (clone $approved)->count() - $plans->count()),
                    'average_verified_percent' => $values->isEmpty() ? null : round($values->avg() / 100, 2),
                ];
            } else {
                $result[$kind]['work_progress'] = ['available' => false, 'tracked_work_items' => null, 'without_active_plan' => null, 'average_verified_percent' => null];
            }
            if (! $r->user()->hasRole('client')) {
                $actor = $r->user();
                $visible = (clone $q)->where('approval_status', 'approved')->whereNotIn('work_status', ['completed', 'cancelled']);
                if ($kind === 'project' && WorkManagement::projectDraftsReady()) {
                    $visible->whereNull('postponed_at');
                }
                $lead = (clone $visible)->when(! $actor->hasRole('engineering_manager'), fn ($rows) => $rows->where('leader_id', $actor->id));
                $tasks = DB::table('engineering_plan_tasks as task')
                    ->join('engineering_work_plans as plan', 'plan.id', '=', 'task.plan_id')
                    ->where('plan.kind', $kind)->where('plan.active', true)->where('task.active', true)
                    ->whereIn('plan.subject_id', $visible->select('id'));
                $fields = ['task.id', 'task.title', 'task.status', 'task.due_date', 'plan.subject_id'];
                $member = (clone $visible)->where(fn ($rows) => $rows->where('leader_id', $actor->id)
                    ->orWhereIn('id', DB::table('engineering_work_members')->where('kind', $kind)
                        ->where('user_id', $actor->id)->whereNull('revoked_at')->select('subject_id')));
                $additionalAssignee = "JSON_CONTAINS(JSON_EXTRACT(history.snapshot, CONCAT('$.task_assignees.\"', task.key, '\"')), ?)";
                if ($kind === 'project') {
                    $tasks->leftJoin('engineering_plan_history as history', fn ($join) => $join
                        ->on('history.plan_id', '=', 'plan.id')->on('history.version', '=', 'plan.version'));

                }
                $assigned = (clone $tasks)->where(function ($query) use ($kind, $actor, $additionalAssignee) {
                    $query->where('task.assignee_id', $actor->id);
                    if ($kind === 'project') {
                        $query->orWhereRaw($additionalAssignee, [(string) $actor->id]);
                    }
                });
                $result[$kind]['assigned_tasks'] = $assigned
                    ->whereIn('plan.subject_id', $member->select('id'))
                    ->where('task.status', '!=', 'done')->orderBy('task.due_date')->orderBy('task.id')->limit(10)->get($fields);
                $result[$kind]['review_tasks'] = $tasks->where('task.status', 'awaiting_review')->where('task.assignee_id', '!=', $actor->id)
                    ->when($kind === 'project', fn ($query) => $query->whereRaw('COALESCE('.$additionalAssignee.', 0) = 0', [(string) $actor->id]))
                    ->whereIn('plan.subject_id', $lead->select('id'))
                    ->whereNotExists(fn ($reports) => $reports->selectRaw('1')->from('engineering_plan_reports')
                        ->whereColumn('task_id', 'task.id')->where('event', 'report')->where('actor_id', $actor->id))
                    ->orderBy('task.due_date')->orderBy('task.id')->limit(10)->get($fields);
            }
            if ($kind === 'project' && ! $r->user()->hasRole('client') && Access::canRead($r->user(), 'spp.view') && Access::canRead($r->user(), 'budget.view')) {
                $tables = ['engineering_external_spps', 'engineering_external_spp_items', 'engineering_material_items'];
                if (collect($tables)->every(fn ($table) => Schema::hasTable($table))) {
                    $statuses = DB::table('engineering_external_spps')->whereIn('project_id', (clone $q)->select('id'))
                        ->where('status', '!=', 'cancelled')->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
                    $result[$kind]['material_procurement'] = [
                        'available' => true,
                        'recorded_spps' => (int) $statuses->sum(),
                        'awaiting_decision' => (int) ($statuses['recorded'] ?? 0),
                        'approved_spps' => (int) ($statuses['approved'] ?? 0),
                        'integration_enabled' => false,
                    ];
                } else {
                    $result[$kind]['material_procurement'] = ['available' => false, 'recorded_spps' => null, 'awaiting_decision' => null, 'approved_spps' => null, 'integration_enabled' => false];
                }
            }
        }

        return response()->json(['data' => $result]);
    }

    public function notices(Request $r)
    {
        Organization::ready();
        $input = $r->validate(['page' => 'sometimes|integer|min:1', 'status' => 'sometimes|in:all,unread,read']);
        $scope = $this->noticeScope($r);
        $unread = (clone $scope)->whereNull('n.read_at')->count();
        $q = $scope->when(($input['status'] ?? 'all') === 'unread', fn ($q) => $q->whereNull('n.read_at'))
            ->when(($input['status'] ?? 'all') === 'read', fn ($q) => $q->whereNotNull('n.read_at'))
            ->orderByDesc('n.id')->paginate(25, ['n.id', 'e.kind', 'e.subject_id', 'e.event', 'e.created_at', 'n.read_at', DB::raw("JSON_UNQUOTE(JSON_EXTRACT(e.snapshot, '$.related_type')) as related_type")]);
        foreach ($q->getCollection()->where('event', 'assign')->groupBy('kind') as $kind => $assignments) {
            $visible = WorkScope::readQuery($r->user(), $kind)->whereIn('id', $assignments->pluck('subject_id'))->pluck('id')->all();
            $assignments->each(fn ($notice) => $notice->can_open = in_array($notice->subject_id, $visible, true));
        }
        $q->getCollection()->each(function ($notice): void {
            $notice->created_at = Carbon::parse($notice->created_at)->utc()->toISOString();
            $notice->read_at = $notice->read_at ? Carbon::parse($notice->read_at)->utc()->toISOString() : null;
            $notice->can_open ??= true;
            if (! $notice->can_open) {
                $notice->subject_id = null;
            }
        });

        return response()->json(['data' => $q->items(), 'meta' => ['current_page' => $q->currentPage(), 'last_page' => $q->lastPage(), 'total' => $q->total(), 'unread_count' => $unread]]);
    }

    public function readNotice(Request $r, int $notice)
    {
        Organization::ready();
        $row = $this->noticeScope($r)->where('n.id', $notice)->firstOrFail(['n.id']);
        DB::table('engineering_work_notices')->where('id', $row->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['data' => ['id' => (string) $row->id]]);
    }

    private function noticeScope(Request $r)
    {
        $u = $r->user();

        return DB::table('engineering_work_notices as n')->join('engineering_work_events as e', 'e.id', '=', 'n.event_id')->where('n.recipient_id', $u->id)
            ->when($u->hasRole('client'), fn ($q) => $q->whereIn('e.event', WorkManagement::CLIENT_EVENTS))
            ->where(function ($q) use ($u) {
                $q->whereRaw('1 = 0');
                foreach ($u->hasRole('client') ? ['ope'] : ['ope', 'project'] as $kind) {
                    if (! $u->can($kind === 'ope' ? ($u->hasRole('client') ? 'ope.view_own' : 'ope.view_assigned') : 'projects.view')) {
                        continue;
                    }
                    $q->orWhere(fn ($s) => $s->where('e.kind', $kind)->whereIn('e.subject_id', WorkScope::query($u, $kind)->select('id')));
                }
                if (! $u->hasRole('client')) {
                    foreach (['ope' => 'ope.view_assigned', 'project' => 'projects.view'] as $kind => $permission) {
                        if ($u->can($permission)) {
                            $q->orWhere(fn ($s) => $s->where('e.kind', $kind)->where('e.event', 'assign')
                                ->where('e.snapshot->previous_leader_id', (int) $u->id));
                        }
                    }
                }
            });
    }

    private function rules(string $kind, string $operation = 'create'): array
    {
        if ($kind === 'ope') {
            return ['title' => 'required|string|max:200', 'background' => 'required|string|max:10000', 'current_condition' => 'required|string|max:10000', 'expected_condition' => 'required|string|max:10000', 'location' => 'required|string|max:200', 'priority' => 'required|in:low,normal,high,urgent', 'required_date' => 'required|date_format:Y-m-d', 'ope_type_key' => 'sometimes|nullable|string|max:40', 'scope' => 'prohibited', 'request_date' => 'prohibited', 'number' => 'prohibited'];
        }

        $fields = ['name' => 'required|string|max:200', 'budget_year' => 'required|integer|min:2000|max:2200', 'area_department_id' => 'required|integer|min:1', 'location' => 'required|string|max:200', 'classification' => 'required|in:capex,opex', 'target_date' => 'required|date_format:Y-m-d', 'scope' => 'nullable|string|max:10000', 'acceptance_criteria' => 'nullable|string|max:10000', 'request_id' => 'prohibited', 'client_id' => 'prohibited', 'code' => 'prohibited'];
        foreach (['budget_year', 'area_department_id', 'location', 'classification', 'target_date'] as $field) {
            $fields[$field] = 'sometimes|'.$fields[$field];
        }
        if ($operation === 'update') {
            $fields['name'] = 'sometimes|'.$fields['name'];
        }

        return $fields;
    }

    private function resource(object $row, string $kind, bool $client = false): array
    {
        $v = (array) $row;
        $v['id'] = (string) $row->id;
        $v['kind'] = $kind;
        if ($client && ! in_array($row->approval_status, ['revision_required', 'rejected', 'cancelled'], true) && $row->work_status !== 'cancelled') {
            $v['decision_reason'] = null;
        }
        $v['organization'] = $row->organization === null ? null : json_decode($row->organization, true, 512, JSON_THROW_ON_ERROR);
        if ($kind === 'ope' && ! $client) {
            $v['target_overdue'] = $row->approval_status === 'approved'
                && ! in_array($row->work_status, ['completed', 'cancelled'], true)
                && isset($row->target_date) && $row->target_date < now('Asia/Jakarta')->toDateString();
        }
        if ($kind === 'project') {
            $v['project_status'] = WorkManagement::projectStatus($row);
            $v['active_revision'] = WorkManagement::activeProjectRevision($row);
            $v['direct_draft'] = $row->approval_status === 'draft' && (int) ($row->project_revision ?? -1) === 0;
            $v['draft_ready'] = $v['direct_draft'] && $row->submitted_by !== null;
        }
        if ($row->approval_status !== 'approved') {
            $v[$kind === 'ope' ? 'number' : 'code'] = $row->temporary_number;
        }
        $v['leader_name'] = $row->leader_id ? User::query()->where('id', $row->leader_id)->value('name') : null;
        $v['requester_name'] = User::query()->where('id', $row->requester_id ?? $row->created_by)->value('name');

        return $v;
    }

    private function saved(object $row, string $kind, int $status = 200)
    {
        $number = $row->approval_status === 'approved' ? ($kind === 'ope' ? $row->number : $row->code) : $row->temporary_number;

        return response()->json(['data' => ['id' => (string) $row->id, 'version' => (int) $row->version, 'approval_status' => $row->approval_status, 'number' => $number] + ($kind === 'project' ? ['project_status' => WorkManagement::projectStatus($row), 'active_revision' => WorkManagement::activeProjectRevision($row)] : [])], $status);
    }
}
