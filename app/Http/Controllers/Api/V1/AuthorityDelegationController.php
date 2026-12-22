<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\AuthorityDelegation;
use App\Engineering\BudgetReview;
use App\Http\Requests\Engineering\CreateAuthorityDelegation;
use App\Http\Requests\Engineering\RevokeAuthorityDelegation;
use App\Http\Resources\Engineering\AuthorityDelegationResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class AuthorityDelegationController
{
    private function eligibleUsers()
    {
        return User::query()->where('active', true)->role('engineering_manager')->permission('budget.approve')
            ->permission('budget.view')->permission('projects.view');
    }

    public function candidates(Request $request, int $id): JsonResponse
    {
        AuthorityDelegation::requireManager($request->user());
        AuthorityDelegation::ready();
        BudgetReview::project($request->user(), $id);
        $input = $request->validate(ProjectPlanController::paginationRules() + ['q' => ['nullable', 'string', 'max:120']]);
        $query = $this->eligibleUsers()->whereKeyNot($request->user()->id);
        if (! empty($input['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $input['q']).'%';
            $query->whereRaw("name LIKE ? ESCAPE '!'", [$term]);
        }

        return ProjectPlanController::collection($query->orderBy('name')->orderBy('id')->paginate($input['per_page'] ?? 25, ['id', 'name']),
            fn ($user) => ['id' => (string) $user->id, 'name' => $user->name]);
    }

    public function index(Request $request, int $id): JsonResponse
    {
        AuthorityDelegation::requireManager($request->user());
        AuthorityDelegation::ready();
        BudgetReview::project($request->user(), $id);
        $input = $request->validate(ProjectPlanController::paginationRules() + ['direction' => ['sometimes', 'in:incoming,outgoing,all'], 'active_only' => ['sometimes', 'boolean']]);
        $query = AuthorityDelegation::visible($request->user())->where('delegation.project_id', $id)
            ->join('users as grantor', 'grantor.id', 'delegation.grantor_id')->join('users as delegate', 'delegate.id', 'delegation.delegate_id');
        if (($input['direction'] ?? '') === 'incoming') {
            $query->where('delegation.delegate_id', $request->user()->id);
        }
        if (($input['direction'] ?? '') === 'outgoing') {
            $query->where('delegation.grantor_id', $request->user()->id);
        }
        if ($input['active_only'] ?? false) {
            $query->whereNull('delegation.revoked_at')->where('delegation.starts_at', '<=', now())->where('delegation.ends_at', '>', now())
                ->whereColumn('grantor.engineering_account_version', 'delegation.grantor_account_version')
                ->whereColumn('delegate.engineering_account_version', 'delegation.delegate_account_version')
                ->whereIn('grantor.id', $this->eligibleUsers()->select('users.id'))
                ->whereIn('delegate.id', $this->eligibleUsers()->select('users.id'));
        }
        $page = $query->orderByDesc('delegation.id')->paginate($input['per_page'] ?? 25, ['delegation.*', 'grantor.name as grantor_name', 'delegate.name as delegate_name']);
        $ids = $page->getCollection()->pluck('grantor_id')->merge($page->getCollection()->pluck('delegate_id'))->unique();
        $users = User::query()->with(['roles.permissions', 'permissions'])->whereIn('id', $ids)->get()->keyBy('id');

        return ProjectPlanController::collection($page, function ($row) use ($users, $request): array {
            $row->effective_state = AuthorityDelegation::state($row, $users->get($row->grantor_id), $users->get($row->delegate_id));

            return (new AuthorityDelegationResource($row))->resolve($request);
        });
    }

    public function create(CreateAuthorityDelegation $request, int $id): JsonResponse
    {
        $newId = AuthorityDelegation::create($request->user(), $id, $request->validated());

        return response()->json(['data' => ['id' => (string) $newId, 'version' => 1]], 201);
    }

    public function revoke(RevokeAuthorityDelegation $request, int $id): JsonResponse
    {
        $version = AuthorityDelegation::revoke($request->user(), $id, $request->validated());

        return response()->json(['data' => ['id' => (string) $id, 'version' => $version]]);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        abort_unless(AuthorityDelegation::visible($request->user())->where('delegation.id', $id)->exists(), 404);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $events = DB::table('engineering_authority_events as event')->join('users as actor', 'actor.id', 'event.actor_id')
            ->where('event.delegation_id', $id)->select(['event.id', 'actor.name as actor_name', 'event.action', 'event.version', 'event.reason', 'event.created_at'])
            ->selectRaw("'event' AS kind, NULL AS budget_revision_id, NULL AS budget_version, NULL AS decision, NULL AS principal_name");
        $uses = DB::table('engineering_authority_uses as event')->join('users as actor', 'actor.id', 'event.actor_id')
            ->where('event.delegation_id', $id)->select(['event.id', 'actor.name as actor_name', 'event.delegation_version as version', 'event.created_at', 'event.budget_revision_id', 'event.budget_version', 'event.decision', 'event.principal_name'])
            ->selectRaw("'use' AS kind, 'use' AS action, NULL AS reason");
        // Explicit column order is shared across both arms of the union.
        $columns = ['id', 'actor_name', 'action', 'version', 'reason', 'created_at', 'kind', 'budget_revision_id', 'budget_version', 'decision', 'principal_name'];
        $history = DB::query()->fromSub(DB::query()->fromSub($events, 'events')->select($columns)
            ->unionAll(DB::query()->fromSub($uses, 'uses')->select($columns)), 'history')
            ->orderByDesc('created_at')->orderByDesc('kind')->orderByDesc('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($history, fn ($row) => [
            'id' => (string) $row->id, 'kind' => $row->kind, 'action' => $row->action, 'version' => (int) $row->version,
            'actor_name' => $row->actor_name, 'reason' => $row->reason, 'decision' => $row->decision, 'principal_name' => $row->principal_name,
            'budget_revision_id' => $row->budget_revision_id === null ? null : (string) $row->budget_revision_id,
            'budget_version' => $row->budget_version === null ? null : (int) $row->budget_version,
            'created_at' => Carbon::parse($row->created_at, 'UTC')->toISOString(),
        ]);
    }
}
