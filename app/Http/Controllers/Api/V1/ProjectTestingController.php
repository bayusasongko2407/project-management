<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\HandoverReadiness;
use App\Engineering\PlanningAccess;
use App\Engineering\TestingAccess;
use App\Engineering\TestingWorkflow;
use App\Http\Requests\Engineering\DecideUat;
use App\Http\Requests\Engineering\RecordTechnicalTest;
use App\Models\EngineeringTestingRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ProjectTestingController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $input = $request->validate(ProjectPlanController::paginationRules() + ['project_id' => ['sometimes', 'integer', 'min:1']]);
        $query = TestingAccess::records($user);
        $metadata = ['can_record' => false, 'can_manage_punch' => false];
        if (isset($input['project_id'])) {
            $project = TestingAccess::projects($user)->findOrFail($input['project_id']);
            $query->where('project_id', $project->id);
            $leader = TestingAccess::assignedLeader($user, $project);
            $metadata = [
                'can_record' => $user->can('testing.record') && ($leader || PlanningAccess::member($user, $project)),
                'can_manage_punch' => $leader && $user->can('punch_list.manage'),
            ];
        }
        $rows = $query->latest('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, $this->technical(...), $metadata);
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $record = TestingAccess::records($user)->findOrFail($id);
        $project = TestingAccess::projects($user)->findOrFail($record->project_id);
        $leader = TestingAccess::assignedLeader($user, $project) && $user->can('testing.verify');

        return response()->json(['data' => $this->technical($record) + [
            'result' => $record->result, 'criteria' => $record->criteria, 'review_reason' => $record->review_reason,
            'reviewed_by' => $record->reviewed_by === null ? null : (string) $record->reviewed_by,
            'reviewed_at' => $record->reviewed_at === null ? null : Carbon::parse($record->reviewed_at)->utc()->toISOString(),
            'proof_id' => $record->proof_id === null ? null : (string) $record->proof_id,
            'can_verify' => $leader && $record->status === 'recorded' && (int) $record->recorded_by !== (int) $user->id,
            'can_attach' => $record->status === 'recorded' && (int) $record->recorded_by === (int) $user->id
                && $user->can('testing.record') && (TestingAccess::assignedLeader($user, $project) || PlanningAccess::member($user, $project)),
            'can_submit_uat' => $leader && (int) $project->client_id !== (int) $user->id
                && $record->status === 'verified' && $record->outcome === 'passed' && $record->uat_status === null,
        ]]);
    }

    public function store(RecordTechnicalTest $request, TestingWorkflow $workflow): JsonResponse
    {
        return $this->mutation($workflow->record($request->user(), $request->validated()), 201);
    }

    public function verify(Request $request, int $id, TestingWorkflow $workflow): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:verify,reject'],
            'document_id' => ['required_if:decision,verify', 'nullable', 'integer', 'min:1'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:2000'],
        ]);

        return $this->mutation($workflow->verify($request->user(), $id, $input));
    }

    public function submitUat(Request $request, int $id, TestingWorkflow $workflow): JsonResponse
    {
        $input = $request->validate(['version' => ['required', 'integer', 'min:1'], 'summary' => ['required', 'string', 'max:10000']]);

        return $this->mutation($workflow->submitUat($request->user(), $id, $input));
    }

    public function uatIndex(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $project = TestingAccess::clientProjects($user)->findOrFail($id, ['id']);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $rows = EngineeringTestingRecord::query()->where('project_id', $project->id)->whereNotNull('uat_number')
            ->where('uat_client_id', $user->id)->orderByDesc('uat_number')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn (EngineeringTestingRecord $record) => [
            'id' => (string) $record->id, 'number' => $record->uat_number, 'version' => $record->version,
            'status' => $record->uat_status, 'criteria' => $record->criteria, 'summary' => $record->uat_summary, 'reason' => $record->uat_reason,
            'submitted_at' => Carbon::parse($record->uat_submitted_at)->utc()->toISOString(),
            'decided_at' => $record->uat_decided_at === null ? null : Carbon::parse($record->uat_decided_at)->utc()->toISOString(),
        ]);
    }

    public function decideUat(DecideUat $request, int $id, TestingWorkflow $workflow): JsonResponse
    {
        return $this->mutation($workflow->decideUat($request->user(), $id, $request->validated()));
    }

    public function readiness(Request $request, int $id, HandoverReadiness $readiness): JsonResponse
    {
        return DB::transaction(function () use ($request, $id, $readiness): JsonResponse {
            $user = $request->user();
            $project = TestingAccess::projects($user)->findOrFail($id, ['id', 'leader_id']);
            abort_unless(PlanningAccess::internal($user, $project), 403);

            return response()->json(['data' => $readiness->assess($project->id)]);
        });
    }

    private function technical(EngineeringTestingRecord $record): array
    {
        return [
            'id' => (string) $record->id, 'project_id' => (string) $record->project_id, 'title' => $record->title,
            'tested_on' => $record->tested_on, 'status' => $record->status, 'outcome' => $record->outcome,
            'version' => $record->version, 'recorded_by' => (string) $record->recorded_by,
            'uat_number' => $record->uat_number, 'uat_status' => $record->uat_status,
        ];
    }

    private function mutation(EngineeringTestingRecord $record, int $code = 200): JsonResponse
    {
        return response()->json(['data' => [
            'id' => (string) $record->id, 'status' => $record->status, 'uat_status' => $record->uat_status, 'version' => $record->version,
        ]], $code);
    }
}
