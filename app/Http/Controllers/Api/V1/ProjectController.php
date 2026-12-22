<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Http\Resources\Engineering\ProjectResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ProjectController
{
    public function index(Request $r)
    {
        $v = $r->validate(['page' => 'sometimes|integer|min:1', 'per_page' => 'sometimes|integer|min:1|max:100', 'q' => 'sometimes|nullable|string|max:120', 'status' => 'sometimes|nullable|in:initiated,survey,planning,ready_to_execute,in_progress,on_hold,testing,ready_for_handover,handed_over,closing,closed']);
        $query = Access::projects($r->user(), read: true)->with(['leader:id,name', 'client:id,name']);
        if (! empty($v['q'])) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $v['q']).'%';
            $query->where(fn ($filter) => $filter->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("code LIKE ? ESCAPE '!'", [$term]));
        }
        if (! empty($v['status'])) {
            $query->where('status', $v['status']);
        }

        return ProjectResource::collection($query->latest('id')->paginate($v['per_page'] ?? 25));
    }

    public function show(Request $r, int $id)
    {
        $row = Access::projects($r->user(), read: true)->with(['leader:id,name', 'client:id,name'])->findOrFail($id);
        Gate::authorize('view', $row);

        return new ProjectResource($row);
    }

    public function survey(Request $r, int $id)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'survey' => 'required|string|max:10000', 'scope' => 'required|string|max:10000', 'acceptance_criteria' => 'required|string|max:10000']);
        $p = Access::projects($r->user())->lockForUpdate()->findOrFail($id);
        Access::leader($r->user(), $p, 'projects.plan');
        Gate::authorize('plan', $p);
        abort_unless($p->version === (int) $v['version'] && in_array($p->status, ['initiated', 'survey'], true), 409);
        unset($v['version']);
        $p->fill($v);
        $p->status = 'survey';
        $p->version++;
        $p->save();
        Audit::record($r->user()->id, 'survey', 'project', $p->id, ['version' => $p->version]);

        return response()->json(['data' => ['id' => (string) $p->id, 'status' => $p->status, 'version' => $p->version]]);
    }

    public function confirm(Request $r, int $id)
    {
        Access::require($r->user(), 'projects.scope_confirm');
        $v = $r->validate(['version' => 'required|integer|min:1']);
        $p = Access::projects($r->user())->lockForUpdate()->findOrFail($id);
        abort_unless((int) $p->client_id === (int) $r->user()->id, 403);
        abort_if((int) $p->leader_id === (int) $r->user()->id, 403);
        abort_unless($p->version === (int) $v['version'] && $p->status === 'survey', 409);
        $p->status = 'planning';
        $p->version++;
        $p->save();
        Audit::record($r->user()->id, 'confirm_scope', 'project', $p->id, ['version' => $p->version]);

        return response()->json(['data' => ['id' => (string) $p->id, 'status' => $p->status, 'version' => $p->version]]);
    }

    public function reassignLeader(Request $request, int $id)
    {
        $actor = $request->user();
        Access::require($actor, 'projects.assign');
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'leader_id' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        // The API guard commits both assignments and their audit record together.
        $project = Access::projects($actor)->lockForUpdate()->findOrFail($id);
        abort_unless($project->version === (int) $input['version'] && $project->status !== 'closed', 409);
        abort_if((int) $project->client_id === (int) $actor->id, 403);
        $leader = User::query()->lockForUpdate()->findOrFail($input['leader_id']);
        abort_unless($leader->active && $leader->hasRole('project_leader'), 422, 'Pilih Project Leader aktif.');
        abort_if((int) $leader->id === (int) $project->client_id || (int) $leader->id === (int) $project->leader_id, 422, 'Pilih Leader pengganti yang berbeda dari Client dan Leader saat ini.');

        $origin = $project->request_id;
        $previous = $project->leader_id;
        $project->leader_id = $leader->id;
        $project->version++;
        $project->save();
        DB::table('engineering_requests')->where('id', $origin)->update([
            'leader_id' => $leader->id, 'version' => DB::raw('version + 1'), 'updated_at' => now(),
        ]);
        Audit::record($actor->id, 'reassign_leader', 'project', $project->id, [
            'previous_leader_id' => $previous, 'leader_id' => $leader->id,
            'reason' => $input['reason'], 'version' => $project->version,
        ]);

        return response()->json(['data' => ['id' => (string) $project->id, 'status' => $project->status, 'version' => $project->version]]);
    }

    public function members(Request $request, int $id)
    {
        $actor = $request->user();
        $project = Access::projects($actor)->findOrFail($id);
        Access::leader($actor, $project, 'projects.plan');
        $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);
        $members = DB::table('engineering_project_members as member')
            ->join('users', 'users.id', '=', 'member.user_id')->where('member.project_id', $id)
            ->orderBy('users.name')->orderBy('users.id')->paginate(25, ['users.id', 'users.name', 'users.active']);

        return response()->json([
            'data' => $members->getCollection()->map(fn ($member) => ['id' => (string) $member->id, 'name' => $member->name, 'active' => (bool) $member->active]),
            'meta' => ['current_page' => $members->currentPage(), 'last_page' => $members->lastPage(), 'total' => $members->total()],
        ]);
    }

    public function removeMember(Request $request, int $id, int $userId)
    {
        $actor = $request->user();
        $project = Access::projects($actor)->lockForUpdate()->findOrFail($id);
        Access::leader($actor, $project, 'projects.plan');
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        abort_unless($project->version === (int) $input['version'] && $project->status !== 'closed', 409);
        $removed = DB::table('engineering_project_members')->where('project_id', $id)->where('user_id', $userId)->delete();
        abort_unless($removed === 1, 404);
        $project->version++;
        $project->save();
        Audit::record($actor->id, 'remove_member', 'project', $id, [
            'user_id' => $userId, 'reason' => $input['reason'], 'version' => $project->version,
        ]);

        return response()->json(['data' => ['id' => (string) $id, 'status' => $project->status, 'version' => $project->version]]);
    }

    public function member(Request $r, int $id)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'user_id' => 'required|integer|min:1']);
        $p = Access::projects($r->user())->lockForUpdate()->findOrFail($id);
        Access::leader($r->user(), $p, 'projects.plan');
        Gate::authorize('plan', $p);
        abort_unless($p->version === (int) $v['version'] && in_array($p->status, ['initiated', 'survey', 'planning'], true), 409);
        $member = User::findOrFail($v['user_id']);
        abort_unless($member->active && $member->hasRole('project_member'), 422);
        abort_if(DB::table('engineering_project_members')->where(['project_id' => $p->id, 'user_id' => $member->id])->exists(), 409);
        DB::table('engineering_project_members')->insert(['project_id' => $p->id, 'user_id' => $member->id]);
        $p->version++;
        $p->save();
        Audit::record($r->user()->id, 'assign_member', 'project', $p->id, ['user_id' => $member->id]);

        return response()->json(['data' => ['id' => (string) $p->id, 'version' => $p->version, 'status' => $p->status]]);
    }
}
