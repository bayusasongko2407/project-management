<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\PlanningAccess;
use App\Engineering\PunchWorkflow;
use App\Engineering\TestingAccess;
use App\Http\Requests\Engineering\RecordPunchItem;
use App\Models\EngineeringPunchItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class PunchListController
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(ProjectPlanController::paginationRules() + [
            'project_id' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:open,pending_review,resolved'],
        ]);
        $rows = TestingAccess::punchItems($request->user())
            ->when(isset($input['project_id']), fn ($query) => $query->where('project_id', $input['project_id']))
            ->when(isset($input['status']), fn ($query) => $query->where('status', $input['status']))
            ->latest('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, $this->summary(...));
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $item = TestingAccess::punchItems($user)->findOrFail($id);
        $project = TestingAccess::projects($user)->findOrFail($item->project_id);
        $latest = DB::table('engineering_punch_repairs')->where('punch_item_id', $id)->latest('id')->first(['submitted_by']);
        $leader = TestingAccess::assignedLeader($user, $project) && $user->can('punch_list.manage');

        return response()->json(['data' => $this->summary($item) + [
            'can_assign' => $leader && $item->status === 'open' && ! in_array($project->status, ['closed', 'cancelled'], true),
            'can_resolve' => $item->status === 'open' && (int) $item->assignee_id === (int) $user->id
                && $user->can('punch_list.resolve') && PlanningAccess::member($user, $project),
            'can_verify' => $leader && $item->status === 'pending_review' && (int) $latest?->submitted_by !== (int) $user->id,
        ]]);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        $item = TestingAccess::punchItems($request->user())->findOrFail($id, ['id']);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $rows = DB::table('engineering_punch_repairs')->where('punch_item_id', $item->id)->latest('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn (object $row) => [
            'id' => (string) $row->id, 'status' => $row->status, 'note' => $row->note, 'review_reason' => $row->review_reason,
            'document_id' => (string) $row->document_id, 'submitted_by' => (string) $row->submitted_by,
            'submitted_at' => Carbon::parse($row->submitted_at)->utc()->toISOString(),
            'reviewed_by' => $row->reviewed_by === null ? null : (string) $row->reviewed_by,
        ]);
    }

    public function store(RecordPunchItem $request, PunchWorkflow $workflow): JsonResponse
    {
        return $this->mutation($workflow->record($request->user(), $request->validated()), 201);
    }

    public function assign(RecordPunchItem $request, int $id, PunchWorkflow $workflow): JsonResponse
    {
        return $this->mutation($workflow->assign($request->user(), $id, $request->validated()));
    }

    public function resolve(Request $request, int $id, PunchWorkflow $workflow): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'document_id' => ['required', 'integer', 'min:1'],
            'note' => ['required', 'string', 'max:2000'],
        ]);

        return $this->mutation($workflow->resolve($request->user(), $id, $input));
    }

    public function verify(Request $request, int $id, PunchWorkflow $workflow): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:verify,reject'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:2000'],
        ]);

        return $this->mutation($workflow->review($request->user(), $id, $input));
    }

    private function summary(EngineeringPunchItem $item): array
    {
        return [
            'id' => (string) $item->id, 'project_id' => (string) $item->project_id, 'testing_record_id' => (string) $item->testing_record_id,
            'severity' => $item->severity, 'description' => $item->description, 'status' => $item->status, 'version' => $item->version,
            'assignee_id' => $item->assignee_id === null ? null : (string) $item->assignee_id, 'due_on' => $item->due_on,
        ];
    }

    private function mutation(EngineeringPunchItem $item, int $code = 200): JsonResponse
    {
        return response()->json(['data' => ['id' => (string) $item->id, 'status' => $item->status, 'version' => $item->version]], $code);
    }
}
