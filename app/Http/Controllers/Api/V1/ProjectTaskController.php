<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\PhysicalProgress;
use App\Engineering\PlanningAccess;
use App\Engineering\TaskNotifications;
use App\Engineering\WorkPlan;
use App\Models\EngineeringDocument;
use App\Models\EngineeringProject;
use App\Models\EngineeringTask;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProjectTaskController
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate([
            'project_id' => ['required', 'integer', 'min:1'],
            ...ProjectPlanController::paginationRules(),
        ]);
        $user = $request->user();
        $project = Access::projects($user)->findOrFail($input['project_id']);
        $internal = PlanningAccess::internal($user, $project);
        abort_unless($internal || PlanningAccess::member($user, $project), 404);
        $query = PlanningAccess::tasks($user)->where('project_id', $project->id)
            ->with(['assignee:id,name', 'wbs:id,code,title']);
        if ($internal) {
            $query->with('predecessors:id,title');
        }
        $tasks = $query->orderBy('due_date')->orderBy('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($tasks, fn (EngineeringTask $task) => $this->task($task, $internal));
    }

    public function workQueue(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'projects.view');
        $input = $request->validate(ProjectPlanController::paginationRules() + [
            'mode' => ['sometimes', 'in:assigned,team,review'],
            'status' => ['sometimes', 'in:open,todo,in_progress,pending_review,completed'],
            'overdue' => ['sometimes', 'boolean'],
        ]);
        $mode = $input['mode'] ?? ($user->hasRole('project_member') ? 'assigned' : 'team');
        $permission = match ($mode) {
            'assigned' => 'tasks.update_own', 'review' => 'tasks.verify', default => 'tasks.manage',
        };
        Access::require($user, $permission);
        abort_unless($user->hasRole($mode === 'assigned' ? 'project_member' : 'project_leader'), 403);
        $query = PlanningAccess::tasks($user)->join('engineering_projects as project', 'project.id', '=', 'engineering_tasks.project_id')
            ->with(['assignee:id,name', 'wbs:id,code,title']);
        if ($mode === 'assigned') {
            $query->where('engineering_tasks.assignee_id', $user->id)
                ->whereIn('engineering_tasks.project_id', DB::table('engineering_project_members')->where('user_id', $user->id)->select('project_id'));
        } else {
            $query->where('project.leader_id', $user->id)->with('predecessors:id,title');
        }
        $status = $mode === 'review' ? 'pending_review' : ($input['status'] ?? 'open');
        $query->when($status === 'open', fn ($q) => $q->where('engineering_tasks.status', '!=', 'completed'),
            fn ($q) => $q->where('engineering_tasks.status', $status));
        if ($mode === 'review') {
            $query->where('engineering_tasks.assignee_id', '!=', $user->id);
        }
        $today = now('Asia/Jakarta')->toDateString();
        if ($input['overdue'] ?? false) {
            $query->where('engineering_tasks.due_date', '<', $today)->where('engineering_tasks.status', '!=', 'completed');
        }
        $tasks = $query->orderBy('engineering_tasks.due_date')->orderBy('engineering_tasks.id')->paginate($input['per_page'] ?? 25, [
            'engineering_tasks.*', 'project.name as project_name', 'project.status as project_status',
        ]);

        return ProjectPlanController::collection($tasks, fn (EngineeringTask $task) => $this->task($task, $mode !== 'assigned') + [
            'project_id' => (string) $task->project_id, 'project_name' => $task->project_name,
            'project_status' => $task->project_status,
            'can_edit' => in_array($task->project_status, ['planning', 'ready_to_execute', 'in_progress'], true)
                && ($mode === 'assigned' || (int) $task->assignee_id !== (int) $user->id),
            'is_overdue' => $task->status !== 'completed' && $task->due_date < $today,
        ]);
    }

    public function create(Request $request): JsonResponse
    {
        $input = $request->validate($this->fields() + ['project_id' => ['required', 'integer', 'min:1']]);
        $project = Access::projects($request->user())->lockForUpdate()->findOrFail($input['project_id']);
        PlanningAccess::lead($request->user(), $project, 'tasks.manage');
        $task = new EngineeringTask(['project_id' => $project->id, 'version' => 1, 'status' => 'todo']);

        return $this->savePlan($request->user(), $project, $task, $input);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $input = $request->validate($this->fields(true) + ['version' => ['required', 'integer', 'min:1']]);
        [$project, $task] = PlanningAccess::taskForUpdate($request->user(), $id);
        PlanningAccess::lead($request->user(), $project, 'tasks.manage');
        WorkPlan::version($task, $input['version']);

        return $this->savePlan($request->user(), $project, $task, $input);
    }

    public function progress(Request $request, int $id): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'progress' => ['required', 'string', WorkPlan::DECIMAL],
            'work_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'notes' => ['required', 'string', 'max:10000'],
            'evidence_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        [$project, $task] = PlanningAccess::taskForUpdate($user, $id);
        PlanningAccess::report($user, $project, $task);
        WorkPlan::version($task, $input['version']);
        if (isset($input['evidence_id']) && ! EngineeringDocument::query()->where('task_id', $id)->whereKey($input['evidence_id'])->exists()) {
            throw ValidationException::withMessages(['evidence_id' => 'Pilih lampiran dari tugas ini.']);
        }

        $task->reported_units = PhysicalProgress::units($input['progress']);
        $task->status = 'pending_review';
        $task->version++;
        $task->save();
        TaskNotifications::record($task, $project->leader_id, 'reported');
        $this->record($user, $task, 'reported', $input['notes'], $input['work_date'], $input['evidence_id'] ?? null);

        return $this->mutation($task);
    }

    public function verify(Request $request, int $id): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:approve,return'],
            'reason' => ['required_if:decision,return', 'nullable', 'string', 'max:2000'],
        ]);
        $user = $request->user();
        [$project, $task] = PlanningAccess::taskForUpdate($user, $id);
        PlanningAccess::lead($user, $project, 'tasks.verify');
        abort_if((int) $task->assignee_id === (int) $user->id, 403);
        WorkPlan::version($task, $input['version']);
        abort_unless($task->status === 'pending_review', 409, 'Tugas belum menunggu verifikasi.');
        $approved = $input['decision'] === 'approve';
        if ($approved) {
            $task->verified_units = $task->reported_units;
        }
        $task->status = $approved && $task->verified_units === 10000 ? 'completed' : 'in_progress';
        $task->version++;
        $task->save();
        TaskNotifications::record($task, $task->assignee_id, $approved ? 'verified' : 'returned');
        $this->record($user, $task, $approved ? 'verified' : 'returned', $input['reason'] ?? null);

        return $this->mutation($task);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        $input = $request->validate(ProjectPlanController::paginationRules());
        $task = PlanningAccess::tasks($request->user())->findOrFail($id);
        $events = DB::table('engineering_task_progress as progress')
            ->join('users as actor', 'actor.id', '=', 'progress.actor_id')
            ->where('progress.task_id', $task->id)->orderByDesc('progress.id')
            ->paginate($input['per_page'] ?? 25, ['progress.*', 'actor.name as actor_name']);

        return ProjectPlanController::collection($events, fn ($event) => [
            'id' => (string) $event->id, 'actor_name' => $event->actor_name, 'event' => $event->event,
            'progress' => PhysicalProgress::decimal((int) $event->progress_units), 'notes' => $event->notes,
            'work_date' => $event->work_date, 'evidence_id' => $event->evidence_id === null ? null : (string) $event->evidence_id,
            'created_at' => Carbon::parse($event->created_at)->utc()->toISOString(),
        ]);
    }

    private function savePlan(User $user, EngineeringProject $project, EngineeringTask $task, array $input): JsonResponse
    {
        $creating = ! $task->exists;
        $start = $input['start_date'] ?? $task->start_date;
        $due = $input['due_date'] ?? $task->due_date;
        if ($due < $start) {
            throw ValidationException::withMessages(['due_date' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.']);
        }

        if (isset($input['wbs_id'])) {
            WorkPlan::leaf($project, (int) $input['wbs_id']);
        }
        if (isset($input['assignee_id']) && (int) $input['assignee_id'] !== (int) $task->assignee_id) {
            abort_if(in_array($task->status, ['pending_review', 'completed'], true), 409, 'Penugasan terkunci saat verifikasi atau setelah selesai.');
            $member = User::role('project_member')->where('active', true)->whereIn('id',
                DB::table('engineering_project_members')->where('project_id', $project->id)->select('user_id'))
                ->whereKey($input['assignee_id'])->exists();
            if (! $member || (int) $input['assignee_id'] === (int) $project->leader_id) {
                throw ValidationException::withMessages(['assignee_id' => 'Pilih anggota aktif proyek yang berbeda dari Leader.']);
            }
        }
        if (isset($input['predecessor_ids'])) {
            WorkPlan::dependencies($project, $task->id, $input['predecessor_ids']);
        }

        $task->fill(array_intersect_key($input, array_flip(['wbs_id', 'assignee_id', 'title', 'start_date', 'due_date'])));
        if (isset($input['weight'])) {
            $task->weight_units = PhysicalProgress::units($input['weight']);
        }
        $task->version += $creating ? 0 : 1;
        $notifyAssignment = $creating || $task->isDirty('assignee_id');
        $task->save();
        if ($notifyAssignment) {
            TaskNotifications::record($task, $task->assignee_id, 'assigned');
        }
        if (isset($input['predecessor_ids'])) {
            $task->predecessors()->sync($input['predecessor_ids']);
        }
        Audit::record($user->id, $creating ? 'create_task' : 'update_task', 'project', $project->id, [
            'task_id' => $task->id, 'version' => $task->version,
        ]);

        return $this->mutation($task, $creating ? 201 : 200);
    }

    private function record(User $user, EngineeringTask $task, string $event, ?string $notes, ?string $workDate = null, mixed $evidence = null): void
    {
        DB::table('engineering_task_progress')->insert([
            'task_id' => $task->id, 'actor_id' => $user->id, 'event' => $event, 'progress_units' => $task->reported_units,
            'notes' => $notes, 'work_date' => $workDate, 'evidence_id' => $evidence, 'created_at' => now(),
        ]);
        Audit::record($user->id, 'task_'.$event, 'project', $task->project_id, ['task_id' => $task->id, 'version' => $task->version]);
    }

    private function mutation(EngineeringTask $task, int $status = 200): JsonResponse
    {
        return response()->json(['data' => [
            'id' => (string) $task->id, 'version' => $task->version, 'status' => $task->status,
        ]], $status);
    }

    private function task(EngineeringTask $task, bool $internal): array
    {
        $data = [
            'id' => (string) $task->id, 'title' => $task->title, 'wbs_id' => (string) $task->wbs_id,
            'wbs_label' => $task->wbs->code.' · '.$task->wbs->title,
            'assignee_id' => (string) $task->assignee_id, 'assignee_name' => $task->assignee->name,
            'start_date' => $task->start_date, 'due_date' => $task->due_date, 'weight' => PhysicalProgress::decimal($task->weight_units),
            'reported_progress' => PhysicalProgress::decimal($task->reported_units), 'verified_progress' => PhysicalProgress::decimal($task->verified_units),
            'status' => $task->status, 'version' => $task->version,
        ];
        if ($internal) {
            $data['predecessors'] = $task->predecessors->map(fn ($item) => ['id' => (string) $item->id, 'name' => $item->title])->values();
        }

        return $data;
    }

    private function fields(bool $patch = false): array
    {
        $presence = $patch ? ['sometimes', 'required'] : ['required'];

        return [
            'wbs_id' => [...$presence, 'integer', 'min:1'],
            'assignee_id' => [...$presence, 'integer', 'min:1'],
            'title' => [...$presence, 'string', 'max:200'],
            'start_date' => [...$presence, 'date_format:Y-m-d'],
            'due_date' => [...$presence, 'date_format:Y-m-d'],
            'weight' => [...$presence, 'string', WorkPlan::DECIMAL],
            'predecessor_ids' => ['sometimes', 'array', 'list'],
            'predecessor_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
