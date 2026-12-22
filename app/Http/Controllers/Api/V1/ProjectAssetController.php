<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\AssetAccess;
use App\Engineering\AssetCosts;
use App\Engineering\AssetRegister;
use App\Http\Requests\Engineering\RecordAssetImpact;
use App\Http\Requests\Engineering\RecordProjectAsset;
use App\Http\Requests\Engineering\VerifyProjectAsset;
use App\Http\Resources\Engineering\AssetResource;
use App\Models\EngineeringAsset;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class ProjectAssetController
{
    public function projects(Request $request): JsonResponse
    {
        $query = AssetAccess::eligibleProjects($request->user(), read: true);
        $input = $request->validate(ProjectPlanController::paginationRules() + ['q' => ['nullable', 'string', 'max:100']]);
        $term = $input['q'] ?? '';
        $rows = $query->when($term !== '', fn ($query) => $query->where(fn ($part) => $part->where('name', 'like', '%'.$term.'%')
            ->orWhere('code', 'like', '%'.$term.'%')))->orderBy('name')->orderBy('id')->paginate($input['per_page'] ?? 25, ['id', 'code', 'name']);

        return ProjectPlanController::collection($rows, fn ($project) => [
            'id' => (string) $project->id, 'code' => $project->code, 'name' => $project->name,
        ]);
    }

    public function wbs(Request $request, int $id): JsonResponse
    {
        $project = AssetAccess::eligibleProjects($request->user(), read: true)->findOrFail($id, ['id']);
        $input = $request->validate(ProjectPlanController::paginationRules() + ['q' => ['nullable', 'string', 'max:100']]);
        $term = $input['q'] ?? '';
        $rows = DB::table('engineering_wbs_nodes')->where('project_id', $project->id)
            ->when($term !== '', fn ($query) => $query->where(fn ($part) => $part->where('code', 'like', '%'.$term.'%')
                ->orWhere('title', 'like', '%'.$term.'%')))
            ->orderBy('code')->orderBy('id')->paginate($input['per_page'] ?? 25, ['id', 'code', 'title']);

        return ProjectPlanController::collection($rows, fn (object $item) => [
            'id' => (string) $item->id, 'code' => $item->code, 'title' => $item->title,
        ]);
    }

    public function impact(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $project = AssetAccess::projects($user, read: true)->findOrFail($id);
        $current = DB::table('engineering_asset_impacts')->where('project_id', $id)->first();

        return response()->json(['data' => [
            'status' => $current?->status ?? 'unassessed', 'version' => (int) ($current?->version ?? 0),
            'reason' => $current?->reason, 'can_assess' => AssetAccess::canAssess($user, $project),
        ]]);
    }

    public function assess(RecordAssetImpact $request, int $id, AssetRegister $register): JsonResponse
    {
        return response()->json(['data' => $register->assess($request->user(), $id, $request->validated())]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->headers($request->user());
        $input = $request->validate(ProjectPlanController::paginationRules() + [
            'project_id' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:identified,verified'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $term = $input['q'] ?? '';
        $rows = $query->when(isset($input['project_id']), fn ($q) => $q->where('engineering_assets.project_id', $input['project_id']))
            ->when(isset($input['status']), fn ($q) => $q->where('engineering_assets.status', $input['status']))
            ->when($term !== '', fn ($q) => $q->where(fn ($part) => $part->where('engineering_assets.name', 'like', '%'.$term.'%')
                ->orWhere('engineering_assets.code', 'like', '%'.$term.'%')))
            ->orderByDesc('engineering_assets.id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn ($asset) => (new AssetResource($asset))->resolve($request));
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $asset = $this->headers($user)->findOrFail($id);
        $operational = $user->can('assets.view') && $user->can('projects.view')
            && AssetAccess::assets($user)->whereKey($asset->id)->exists();

        return response()->json(['data' => (new AssetResource($asset))->resolve($request) + [
            'can_verify' => $operational && AssetAccess::canVerify($user, $asset),
            'can_read_costs' => $operational && AssetCosts::canRead($user),
            'costs_available' => AssetCosts::available(),
        ]]);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        $asset = AssetAccess::assets($request->user(), read: true)->findOrFail($id, ['id']);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $rows = DB::table('engineering_asset_revisions as revision')->join('users as actor', 'actor.id', '=', 'revision.recorded_by')
            ->where('revision.asset_id', $asset->id)->orderByDesc('revision.version')
            ->paginate($input['per_page'] ?? 25, ['revision.*', 'actor.name as actor_name']);

        return ProjectPlanController::collection($rows, fn (object $row) => [
            'id' => (string) $row->id, 'version' => (int) $row->version, 'reason' => $row->reason,
            'before' => json_decode($row->previous_snapshot, true, flags: JSON_THROW_ON_ERROR),
            'after' => json_decode($row->corrected_snapshot, true, flags: JSON_THROW_ON_ERROR),
            'recorded_by' => ['id' => (string) $row->recorded_by, 'name' => $row->actor_name],
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
        ]);
    }

    public function store(RecordProjectAsset $request, AssetRegister $register): JsonResponse
    {
        return $this->mutation($register->create($request->user(), $request->validated()), 201);
    }

    public function update(RecordProjectAsset $request, int $id, AssetRegister $register): JsonResponse
    {
        return $this->mutation($register->revise($request->user(), $id, $request->validated()));
    }

    public function verify(VerifyProjectAsset $request, int $id, AssetRegister $register): JsonResponse
    {
        return $this->mutation($register->verify($request->user(), $id, $request->validated()));
    }

    private function headers(User $user): Builder
    {
        return AssetAccess::assets($user, read: true)->join('engineering_projects as project', 'project.id', '=', 'engineering_assets.project_id')
            ->leftJoin('engineering_wbs_nodes as wbs', 'wbs.id', '=', 'engineering_assets.wbs_id')
            ->leftJoin('engineering_assets as source', fn (JoinClause $join) => $join->on('source.id', '=', 'engineering_assets.improves_asset_id')
                ->whereIn('source.project_id', AssetAccess::projects($user, read: true)->select('id')))
            ->join('users as recorder', 'recorder.id', '=', 'engineering_assets.recorded_by')
            ->leftJoin('users as verifier', 'verifier.id', '=', 'engineering_assets.verified_by')
            ->select('engineering_assets.*', 'project.name as project_name', 'wbs.code as wbs_code', 'wbs.title as wbs_title',
                'source.id as visible_source_id', 'source.code as source_code', 'source.name as source_name',
                'recorder.name as recorder_name', 'verifier.name as verifier_name');
    }

    private function mutation(EngineeringAsset $asset, int $code = 200): JsonResponse
    {
        return response()->json(['data' => [
            'id' => (string) $asset->id, 'status' => $asset->status, 'version' => $asset->version,
        ]], $code);
    }
}
