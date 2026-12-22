<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\BastAccess;
use App\Engineering\BastFinal;
use App\Engineering\BastWorkflow;
use App\Http\Requests\Engineering\WriteBastDraft;
use App\Models\EngineeringBastDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BastDraftController
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(ProjectPlanController::paginationRules() + ['project_id' => ['sometimes', 'integer', 'min:1']]);
        $rows = $this->headers($request->user())
            ->when(isset($input['project_id']), fn ($query) => $query->where('engineering_bast_documents.project_id', $input['project_id']))
            ->orderByDesc('engineering_bast_documents.id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, $this->summary(...));
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $document = $this->headers($user)->findOrFail($id);
        $project = BastAccess::projects($user)->findOrFail($document->project_id);
        $handover = $this->handoversQuery($document)->where('handover.number', $document->handover_number)->first();
        $draft = $document->current_draft_number === null ? null : $this->versionsQuery($document)
            ->where('version.number', $document->current_draft_number)->first();

        return response()->json(['data' => $this->summary($document) + [
            'handover' => $this->handover($handover),
            'draft' => $draft ? $this->draft($draft) : null,
            'can_release' => BastFinal::available() && $document->status === 'leader_verified' && $user->hasRole('engineering_manager') && $user->can('bast.release')
                && (int) $handover->requested_by !== (int) $user->id && (int) $draft?->prepared_by !== (int) $user->id && (int) $draft?->reviewed_by !== (int) $user->id,
            'can_reopen' => BastFinal::available() && $document->status === 'archived' && $project->status === 'handed_over' && $user->hasRole('engineering_manager') && $user->can('bast.release'),
            'can_request' => ! in_array($document->status, ['released', 'archived'], true) && ! in_array($project->status, ['closed', 'cancelled'], true) && BastAccess::canLead($user, $project, 'bast.submit'),
            'can_prepare' => $document->status === 'requested' && BastAccess::canPrepare($user),
            'can_revise' => in_array($document->status, ['draft', 'revision_required'], true) && BastAccess::canPrepare($user),
            'can_upload' => $document->status === 'draft' && BastAccess::canPrepare($user),
            'can_review' => $draft && $document->status === 'draft' && (int) $draft->prepared_by !== (int) $user->id
                && BastAccess::canLead($user, $project, 'bast.verify'),
        ]]);
    }

    public function versions(Request $request, int $id): JsonResponse
    {
        $document = BastAccess::documents($request->user())->findOrFail($id, ['id']);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $rows = $this->versionsQuery($document)->orderByDesc('version.number')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, $this->draft(...));
    }

    public function handovers(Request $request, int $id): JsonResponse
    {
        $document = BastAccess::documents($request->user())->findOrFail($id, ['id']);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $rows = $this->handoversQuery($document)->orderByDesc('handover.number')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, $this->handover(...));
    }

    public function requestHandover(Request $request, int $id, BastWorkflow $workflow): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        return $this->mutation($workflow->request($request->user(), $id, $input), 201);
    }

    public function store(WriteBastDraft $request, BastWorkflow $workflow): JsonResponse
    {
        return $this->mutation($workflow->prepare($request->user(), $request->validated()), 201);
    }

    public function revise(WriteBastDraft $request, int $id, BastWorkflow $workflow): JsonResponse
    {
        return $this->mutation($workflow->revise($request->user(), $id, $request->validated()));
    }

    public function review(Request $request, int $id, BastWorkflow $workflow): JsonResponse
    {
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:verify,return'],
            'reason' => ['required_if:decision,return', 'nullable', 'string', 'max:2000'],
        ]);

        return $this->mutation($workflow->review($request->user(), $id, $input));
    }

    private function headers(User $user): Builder
    {
        return BastAccess::documents($user)->join('engineering_projects as project', 'project.id', '=', 'engineering_bast_documents.project_id')
            ->select('engineering_bast_documents.*', 'project.name as project_name', 'project.code as project_code');
    }

    private function handoversQuery(EngineeringBastDocument $document): QueryBuilder
    {
        return DB::table('engineering_bast_handovers as handover')->join('users as requester', 'requester.id', '=', 'handover.requested_by')
            ->where('handover.bast_id', $document->id)->select('handover.*', 'requester.name as requester_name');
    }

    private function versionsQuery(EngineeringBastDocument $document): QueryBuilder
    {
        return DB::table('engineering_bast_versions as version')
            ->join('engineering_bast_handovers as handover', 'handover.id', '=', 'version.handover_id')
            ->join('users as preparer', 'preparer.id', '=', 'version.prepared_by')
            ->leftJoin('engineering_bast_reviews as review', 'review.bast_version_id', '=', 'version.id')
            ->leftJoin('users as reviewer', 'reviewer.id', '=', 'review.reviewed_by')->where('version.bast_id', $document->id)
            ->select('version.*', 'handover.number as handover_number', 'preparer.name as preparer_name',
                'review.reviewed_by', 'reviewer.name as reviewer_name', 'review.decision',
                'review.reason as review_reason', 'review.created_at as reviewed_at');
    }

    private function summary(EngineeringBastDocument $document): array
    {
        return [
            'id' => (string) $document->id, 'project_id' => (string) $document->project_id,
            'project_name' => $document->project_name, 'project_code' => $document->project_code, 'number' => $document->number,
            'status' => $document->status, 'version' => $document->version,
            'handover_number' => $document->handover_number, 'current_draft_number' => $document->current_draft_number,
        ];
    }

    private function handover(object $row): array
    {
        return [
            'id' => (string) $row->id, 'number' => (int) $row->number, 'reason' => $row->reason,
            'requested_by' => ['id' => (string) $row->requested_by, 'name' => $row->requester_name],
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
            'basis' => json_decode($row->basis, true, flags: JSON_THROW_ON_ERROR),
        ];
    }

    private function draft(object $row): array
    {
        return [
            'id' => (string) $row->id, 'number' => (int) $row->number, 'handover_number' => (int) $row->handover_number,
            'document_on' => $row->document_on, 'work_summary' => $row->work_summary,
            'engineering_representative' => $row->engineering_representative, 'engineering_title' => $row->engineering_title,
            'client_representative' => $row->client_representative, 'client_title' => $row->client_title,
            'reason' => $row->reason, 'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
            'prepared_by' => ['id' => (string) $row->prepared_by, 'name' => $row->preparer_name],
            'review' => $row->decision === null ? null : [
                'decision' => $row->decision, 'reason' => $row->review_reason,
                'reviewed_by' => ['id' => (string) $row->reviewed_by, 'name' => $row->reviewer_name],
                'created_at' => Carbon::parse($row->reviewed_at)->utc()->toISOString(),
            ],
        ];
    }

    private function mutation(EngineeringBastDocument $document, int $status = 200): JsonResponse
    {
        return response()->json(['data' => [
            'id' => (string) $document->id, 'status' => $document->status, 'version' => $document->version,
        ]], $status);
    }
}
