<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\AuthorityDelegation;
use App\Engineering\BudgetApproval;
use App\Engineering\BudgetReview;
use App\Engineering\PlanningAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BudgetReviewController
{
    public function index(Request $request, int $id): JsonResponse
    {
        $project = BudgetReview::project($request->user(), $id);
        $revisions = BudgetReview::revisions()->where('project_id', $project->id)
            ->orderByDesc('number')->paginate(ProjectPlanController::pageSize($request));

        return ProjectPlanController::collection($revisions, BudgetReview::serialize(...));
    }

    public function queue(Request $request): JsonResponse
    {
        $user = $request->user();
        $queue = BudgetReview::queue($user)
            ->join('engineering_projects as project', 'project.id', '=', 'revision.project_id')
            ->orderBy('revision.submitted_at')->orderBy('revision.id')
            ->paginate(ProjectPlanController::pageSize($request), ['revision.*', 'project.name as project_name']);

        return ProjectPlanController::collection($queue, fn (object $revision) => BudgetReview::serialize($revision) + [
            'project_id' => (string) $revision->project_id, 'project_name' => $revision->project_name,
        ]);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'budget.view');
        $revision = BudgetReview::revisions()->where('id', $id)
            ->whereIn('project_id', Access::projects($user)->select('id'))->first(['project_id']);
        abort_unless($revision, 404);
        BudgetReview::project($user, (int) $revision->project_id);

        $query = DB::table('engineering_budget_review_events as event')
            ->join('users as actor', 'actor.id', '=', 'event.actor_id')
            ->where('event.budget_revision_id', $id)->orderByDesc('event.id');
        $fields = ['event.*', 'actor.name as actor_name'];
        if (AuthorityDelegation::available()) {
            $query->leftJoin('engineering_authority_uses as authority', 'authority.budget_event_id', 'event.id');
            $fields = [...$fields, 'authority.delegation_id', 'authority.principal_name'];
        }
        $events = $query->paginate(ProjectPlanController::pageSize($request), $fields);

        return ProjectPlanController::collection($events, fn (object $event) => [
            'id' => (string) $event->id, 'actor_name' => $event->actor_name,
            'action' => $event->action, 'from_status' => $event->from_status, 'to_status' => $event->to_status,
            'version' => (int) $event->version, 'note' => $event->note,
            'authority' => isset($event->delegation_id) ? ['delegation_id' => (string) $event->delegation_id, 'principal_name' => $event->principal_name] : null,
            'created_at' => Carbon::parse($event->created_at)->utc()->toISOString(),
        ]);
    }

    public function submit(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        Access::require($actor, 'budget.submit');
        $input = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        [$project, $revision] = BudgetReview::locked($actor, $id, (int) $input['version']);
        PlanningAccess::lead($actor, $project, 'budget.submit');
        abort_unless($revision->status === 'draft', 409, 'Hanya draf RAB yang dapat diajukan.');
        abort_unless(DB::table('engineering_budget_items')->where('budget_revision_id', $id)->lockForUpdate()->first(['id']),
            409, 'Tambahkan baris RAB sebelum mengajukan.');

        $version = (int) $revision->version + 1;
        $now = now();
        BudgetReview::revisions()->where('id', $id)->update([
            'status' => 'under_review', 'version' => $version, 'submitted_by' => $actor->id,
            'submitted_at' => $now, 'updated_at' => $now,
        ]);
        BudgetReview::event($actor, $project->id, $id, 'submit', 'draft', 'under_review', $version);

        return $this->result($id, 'under_review', $version);
    }

    public function review(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        Access::require($actor, 'budget.review');
        abort_unless($actor->hasRole('engineering_analyst'), 403);
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'decision' => ['required', 'in:recommend,return'],
            'note' => ['required_if:decision,return', 'nullable', 'string', 'max:2000'],
        ]);
        [$project, $revision] = BudgetReview::locked($actor, $id, (int) $input['version']);
        PlanningAccess::editable($project);
        abort_unless($revision->status === 'under_review' && $revision->submitted_by !== null, 409, 'RAB belum diajukan untuk review.');
        abort_if((int) $revision->submitted_by === (int) $actor->id, 403, 'Pengusul tidak dapat meninjau RAB sendiri.');

        $status = $input['decision'] === 'recommend' ? 'pending_approval' : 'revision_required';
        $version = (int) $revision->version + 1;
        BudgetReview::revisions()->where('id', $id)->update(['status' => $status, 'version' => $version, 'updated_at' => now()]);
        BudgetReview::event($actor, $project->id, $id, $input['decision'], 'under_review', $status, $version, $input['note'] ?? null);

        return $this->result($id, $status, $version);
    }

    public function revise(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        Access::require($actor, 'budget.draft');
        $input = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        [$project, $previous] = BudgetReview::locked($actor, $id, (int) $input['version']);
        PlanningAccess::lead($actor, $project, 'budget.draft');
        $latest = BudgetReview::revisions()->where('project_id', $project->id)->orderByDesc('number')->lockForUpdate()->first(['id']);
        abort_unless(in_array($previous->status, ['revision_required', 'approved', 'rejected'], true) && (int) $latest?->id === $id,
            409, 'Draf revisi hanya dapat dibuat dari versi terakhir yang disetujui, ditolak atau dikembalikan.');

        $now = now();
        $newId = BudgetReview::revisions()->insertGetId((BudgetApproval::available() ? ['created_by' => $actor->id] : []) + [
            'project_id' => $project->id, 'number' => (int) $previous->number + 1, 'status' => 'draft',
            'version' => 1, 'based_on_revision_id' => $id, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('engineering_budget_items')->where('budget_revision_id', $id)->lockForUpdate()
            ->chunkById(200, function ($items) use ($newId, $now): void {
                $rows = $items->map(function (object $row) use ($newId, $now): array {
                    $item = (array) $row;
                    unset($item['id']);

                    return array_replace($item, [
                        'budget_revision_id' => $newId, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                });
                DB::table('engineering_budget_items')->insert($rows->all());
            });
        BudgetReview::event($actor, $project->id, $newId, 'revise', $previous->status, 'draft', 1);

        return $this->result($newId, 'draft', 1, 201);
    }

    private function result(int $id, string $status, int $version, int $httpStatus = 200): JsonResponse
    {
        return response()->json(['data' => ['id' => (string) $id, 'status' => $status, 'version' => $version]], $httpStatus);
    }
}
