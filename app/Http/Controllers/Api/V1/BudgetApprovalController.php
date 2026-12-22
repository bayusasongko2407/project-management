<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\BudgetAmounts;
use App\Engineering\BudgetApproval;
use App\Engineering\BudgetReview;
use App\Http\Requests\Engineering\DecideBudget;
use App\Http\Requests\Engineering\UpdateAnnualCap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BudgetApprovalController
{
    public function queue(Request $request): JsonResponse
    {
        BudgetApproval::manager($request->user());
        BudgetApproval::ready();
        $query = DB::table('engineering_budget_revisions as revision')
            ->join('engineering_projects as project', 'project.id', 'revision.project_id')
            ->where('revision.status', 'pending_approval')->whereNotNull('revision.submitted_by')
            ->whereNotExists(fn ($later) => $later->selectRaw('1')->from('engineering_budget_revisions as later')
                ->whereColumn('later.project_id', 'revision.project_id')->whereColumn('later.number', '>', 'revision.number'))
            ->where('revision.submitted_by', '!=', $request->user()->id)
            ->where(fn ($q) => $q->whereNull('revision.created_by')->orWhere('revision.created_by', '!=', $request->user()->id))
            ->whereIn('project.id', Access::projects($request->user())->select('id'))
            ->orderBy('revision.submitted_at')->orderBy('revision.id');

        return ProjectPlanController::collection($query->paginate($this->pageSize($request), ['revision.*', 'project.name as project_name']),
            fn ($row) => BudgetReview::serialize($row) + ['project_id' => (string) $row->project_id, 'project_name' => $row->project_name]);
    }

    public function decide(DecideBudget $request, int $id): JsonResponse
    {
        $input = $request->validated();

        return response()->json(['data' => BudgetApproval::decide($request->user(), $id, (int) $input['version'], $input['decision'], $input['note'] ?? null, isset($input['delegation_id']) ? (int) $input['delegation_id'] : null)]);
    }

    public function snapshot(Request $request, int $id): JsonResponse
    {
        Access::require($request->user(), 'budget.view');
        BudgetApproval::ready();
        $revision = BudgetReview::revisions()->where('id', $id)
            ->whereIn('project_id', Access::projects($request->user())->select('id'))->first();
        abort_unless($revision, 404);
        BudgetReview::project($request->user(), $revision->project_id);
        abort_unless($revision->status === 'approved' && $revision->approval_snapshot !== null && $revision->approval_hash !== null,
            409, 'Snapshot persetujuan baru tidak tersedia untuk RAB ini. Catatan lama tidak diberi persetujuan otomatis.');
        abort_unless(hash_equals($revision->approval_hash, hash('sha256', $revision->approval_snapshot)), 503, 'Integritas snapshot persetujuan tidak sesuai. Hubungi pengelola.');

        return response()->json(['data' => ['snapshot' => json_decode($revision->approval_snapshot, true, 512, JSON_THROW_ON_ERROR),
            'approval_hash' => $revision->approval_hash, 'hash_verified' => true]]);
    }

    public function cap(UpdateAnnualCap $request, int $id): JsonResponse
    {
        $input = $request->validated();
        $version = BudgetApproval::cap($request->user(), $id, (int) $input['version'], $input['cap_amount'], $input['reason']);

        return response()->json(['data' => ['id' => (string) $id, 'version' => $version]]);
    }

    public function capHistory(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'budget.view');
        abort_unless($user->can('annual_budget.manage') || $user->can('annual_budget.review'), 403);
        BudgetApproval::ready();
        abort_unless(DB::table('engineering_funding_years')->where('id', $id)->exists(), 404);
        $events = DB::table('engineering_annual_cap_events as event')->join('users as actor', 'actor.id', 'event.actor_id')
            ->where('event.funding_year_id', $id)->orderByDesc('event.id')
            ->paginate($this->pageSize($request), ['event.*', 'actor.name as actor_name']);

        return ProjectPlanController::collection($events, fn ($row) => [
            'id' => (string) $row->id, 'actor_name' => $row->actor_name, 'version' => (int) $row->version,
            'previous_amount' => $row->previous_amount === null ? null : BudgetAmounts::value($row->previous_amount),
            'cap_amount' => BudgetAmounts::value($row->cap_amount), 'reason' => $row->reason,
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
        ]);
    }

    private function pageSize(Request $request): int
    {
        return (int) ($request->validate(['page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:100'])['per_page'] ?? 25);
    }
}
