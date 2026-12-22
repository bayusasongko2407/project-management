<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\PhysicalProgress;
use App\Engineering\PlanningAccess;
use App\Engineering\ScheduleBaseline;
use App\Engineering\WorkPlan;
use App\Models\EngineeringMilestone;
use App\Models\EngineeringTask;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProjectPlanController
{
    public function wbs(Request $request, int $id): JsonResponse
    {
        $project = Access::projects($request->user())->findOrFail($id);
        abort_unless(PlanningAccess::internal($request->user(), $project), 404);
        $view = $request->validate(['view' => ['sometimes', 'in:tree,flat']])['view'] ?? 'flat';
        if ($view === 'tree') {
            $perPage = self::pageSize($request);
            $all = EngineeringWbsNode::query()->where('project_id', $id)->orderBy('code')->limit(1001)->get();
            abort_if($all->count() > 1000, 422, 'Struktur melebihi 1.000 node. Gunakan tampilan daftar untuk proyek ini.');
            $roots = $all->whereNull('parent_id')->values();
            $page = (int) $request->input('page', 1);
            $children = $all->groupBy('parent_id');
            $rows = collect();
            $append = function ($node, int $depth) use (&$append, $children, $rows): void {
                $rows->push(self::node($node) + ['depth' => $depth]);
                foreach ($children->get($node->id, collect()) as $child) {
                    $append($child, $depth + 1);
                }
            };
            foreach ($roots->slice(($page - 1) * $perPage, $perPage) as $root) {
                $append($root, 0);
            }

            return self::collection(new LengthAwarePaginator($rows, $roots->count(), $perPage, $page), fn ($row) => $row, ['view' => 'tree']);
        }
        $nodes = EngineeringWbsNode::query()->where('project_id', $id)
            ->orderBy('code')->paginate(self::pageSize($request));

        return self::collection($nodes, self::node(...));
    }

    public function createWbs(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/D'],
            'title' => ['required', 'string', 'max:200'],
            'parent_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $project = Access::projects($request->user())->lockForUpdate()->findOrFail($id);
        PlanningAccess::lead($request->user(), $project, 'wbs.manage');
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        WorkPlan::parent($project, $parentId);
        $code = strtoupper($data['code']);
        if (EngineeringWbsNode::query()->where('project_id', $id)->where('code', $code)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['code' => 'Kode WBS sudah digunakan di proyek ini.']);
        }
        $node = EngineeringWbsNode::create([
            'project_id' => $id, 'parent_id' => $parentId, 'code' => $code, 'title' => $data['title'], 'version' => 1,
        ]);
        Audit::record($request->user()->id, 'create_wbs', 'project', $id, ['wbs_id' => $node->id, 'version' => 1]);

        return response()->json(['data' => ['id' => (string) $node->id, 'version' => $node->version]], 201);
    }

    public function updateWbs(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'code' => ['prohibited'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'version' => ['required', 'integer', 'min:1'],
        ]);
        $user = $request->user();
        $visible = EngineeringWbsNode::query()->whereIn('project_id', Access::projects($user)->select('id'))->findOrFail($id);
        $project = Access::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        PlanningAccess::lead($user, $project, 'wbs.manage');
        $node = EngineeringWbsNode::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);
        WorkPlan::version($node, $data['version']);
        unset($data['version'], $data['code']);
        if (array_key_exists('parent_id', $data)) {
            WorkPlan::parent($project, isset($data['parent_id']) ? (int) $data['parent_id'] : null, $id);
        }
        $node->fill($data);
        $node->version++;
        $node->save();
        Audit::record($user->id, 'update_wbs', 'project', $project->id, ['wbs_id' => $id, 'version' => $node->version]);

        return response()->json(['data' => ['id' => (string) $node->id, 'version' => $node->version]]);
    }

    public function milestones(Request $request, int $id): JsonResponse
    {
        $project = Access::projects($request->user())->findOrFail($id);
        abort_unless(PlanningAccess::internal($request->user(), $project), 404);
        $milestones = EngineeringMilestone::query()->where('project_id', $id)
            ->orderBy('planned_date')->orderBy('id')->paginate(self::pageSize($request));

        return self::collection($milestones, self::milestone(...));
    }

    public function createMilestone(Request $request, int $id): JsonResponse
    {
        $data = $request->validate($this->milestoneRules());
        $project = Access::projects($request->user())->lockForUpdate()->findOrFail($id);
        PlanningAccess::lead($request->user(), $project, 'projects.plan');
        if (isset($data['wbs_id'])) {
            WorkPlan::wbs($id, (int) $data['wbs_id']);
        }
        $milestone = EngineeringMilestone::create($data + ['project_id' => $id, 'version' => 1]);
        Audit::record($request->user()->id, 'create_milestone', 'project', $id, ['milestone_id' => $milestone->id, 'version' => 1]);

        return response()->json(['data' => ['id' => (string) $milestone->id, 'version' => $milestone->version]], 201);
    }

    public function updateMilestone(Request $request, int $id): JsonResponse
    {
        $data = $request->validate($this->milestoneRules(true) + ['version' => ['required', 'integer', 'min:1']]);
        $user = $request->user();
        $visible = EngineeringMilestone::query()->whereIn('project_id', Access::projects($user)->select('id'))->findOrFail($id);
        $project = Access::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        PlanningAccess::lead($user, $project, 'projects.plan');
        $milestone = EngineeringMilestone::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);
        WorkPlan::version($milestone, $data['version']);
        if (isset($data['wbs_id'])) {
            WorkPlan::wbs($project->id, (int) $data['wbs_id']);
        }
        unset($data['version']);
        $previousDate = $milestone->actual_date;
        $milestone->fill($data);
        $milestone->version++;
        $milestone->save();
        Audit::record($user->id, 'update_milestone', 'project', $project->id, [
            'milestone_id' => $id, 'version' => $milestone->version,
            'actual_date' => ['from' => $previousDate, 'to' => $milestone->actual_date],
        ]);

        return response()->json(['data' => ['id' => (string) $milestone->id, 'version' => $milestone->version]]);
    }

    public function options(Request $request, int $id): JsonResponse
    {
        $project = Access::projects($request->user())->findOrFail($id);
        Access::leader($request->user(), $project, 'projects.plan');
        $input = $request->validate([
            'kind' => ['required', 'in:wbs,tasks,members'], 'q' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $term = $input['q'] ?? '';
        $matches = match ($input['kind']) {
            'members' => User::role('project_member')->where('active', true)->whereIn('id',
                DB::table('engineering_project_members')->where('project_id', $id)->select('user_id'))
                ->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.$term.'%'))
                ->orderBy('name')->orderBy('id')->paginate(20, ['id', 'name']),
            'tasks' => EngineeringTask::query()->where('project_id', $id)
                ->when($term !== '', fn ($q) => $q->where('title', 'like', '%'.$term.'%'))
                ->orderBy('title')->orderBy('id')->paginate(20, ['id', 'title as name']),
            'wbs' => EngineeringWbsNode::query()->where('project_id', $id)
                ->when($term !== '', fn ($q) => $q->where(fn ($match) => $match->where('code', 'like', '%'.$term.'%')->orWhere('title', 'like', '%'.$term.'%')))
                ->orderBy('code')->paginate(20, ['id', 'code', 'title as name']),
        };

        return self::collection($matches, fn ($item) => [
            'id' => (string) $item->id, 'name' => isset($item->code) ? $item->code.' · '.$item->name : $item->name,
        ]);
    }

    public function progress(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $project = Access::projects($user)->findOrFail($id);
        $internal = PlanningAccess::internal($user, $project);
        abort_unless($internal || ($user->hasRole('client') && (int) $project->client_id === (int) $user->id), 404);
        $published = DB::table('engineering_progress_publications')->where('project_id', $id)->latest('id')->first();
        $data = [
            'published_percent' => PhysicalProgress::decimal(isset($published->progress_units) ? (int) $published->progress_units : null),
            'published_at' => $published ? Carbon::parse($published->created_at)->utc()->toISOString() : null,
        ];
        if ($internal) {
            $baseline = ScheduleBaseline::latest($id);
            $points = $baseline ? json_decode($baseline->points, true, 512, JSON_THROW_ON_ERROR) : [];
            $verified = PhysicalProgress::project($id);
            $planned = $baseline ? ScheduleBaseline::planned($points, now('Asia/Jakarta')->toDateString()) : null;
            $data += [
                'verified_percent' => PhysicalProgress::decimal($verified),
                'planned_percent' => PhysicalProgress::decimal($planned),
                'schedule_variance' => $planned !== null && $verified !== null ? PhysicalProgress::decimal($verified - $planned) : null,
                'schedule_baseline' => $baseline ? ['version' => (int) $baseline->version, 'points' => $points, 'reason' => $baseline->reason] : null,
            ];
        }

        return response()->json(['data' => $data]);
    }

    public function scheduleBaseline(Request $request, int $id): JsonResponse
    {
        $actor = $request->user();
        $project = Access::projects($actor)->lockForUpdate()->findOrFail($id);
        PlanningAccess::lead($actor, $project, 'projects.plan');
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
            'points' => ['required', 'array', 'list', 'min:2', 'max:100'],
            'points.*' => ['required', 'array:date,percent'],
            'points.*.date' => ['required', 'date_format:Y-m-d'],
            'points.*.percent' => ['required', 'string', 'regex:/^(?:100(?:\.0{1,2})?|(?:0|[1-9][0-9]?)(?:\.[0-9]{1,2})?)$/D'],
        ]);
        ScheduleBaseline::validateCurve($input['points']);
        $previous = ScheduleBaseline::latest($id, true);
        $version = (int) ($previous->version ?? 0);
        abort_unless($version === (int) $input['version'], 409, 'Baseline sudah berubah. Muat ulang sebelum merevisi.');
        $baselineId = DB::table('engineering_schedule_baselines')->insertGetId([
            'project_id' => $id, 'version' => $version + 1, 'reason' => $input['reason'],
            'points' => json_encode($input['points'], JSON_THROW_ON_ERROR), 'recorded_by' => $actor->id, 'created_at' => now(),
        ]);
        Audit::record($actor->id, 'record_schedule_baseline', 'project', $id, ['version' => $version + 1, 'baseline_id' => $baselineId]);

        return response()->json(['data' => ['id' => (string) $baselineId, 'version' => $version + 1]], 201);
    }

    public function publish(Request $request, int $id): JsonResponse
    {
        $project = Access::projects($request->user())->lockForUpdate()->findOrFail($id);
        PlanningAccess::lead($request->user(), $project, 'projects.progress.publish');
        $units = PhysicalProgress::lockedProject($id);
        $now = now();
        $publication = DB::table('engineering_progress_publications')->insertGetId([
            'project_id' => $id, 'actor_id' => $request->user()->id, 'progress_units' => $units, 'created_at' => $now,
        ]);
        Audit::record($request->user()->id, 'publish_progress', 'project', $id, ['publication_id' => $publication]);

        return response()->json(['data' => [
            'id' => (string) $publication, 'published_percent' => PhysicalProgress::decimal($units),
            'published_at' => $now->utc()->toISOString(),
        ]], 201);
    }

    public static function collection(LengthAwarePaginator $page, callable $serialize, array $metadata = []): JsonResponse
    {
        return response()->json(['data' => $page->getCollection()->map($serialize)->all(), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(), 'total' => $page->total(),
        ] + $metadata]);
    }

    /** @return array<string, list<string>> */
    public static function paginationRules(): array
    {
        return ['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']];
    }

    public static function pageSize(Request $request): int
    {
        return (int) ($request->validate(self::paginationRules())['per_page'] ?? 25);
    }

    private function milestoneRules(bool $edit = false): array
    {
        $presence = $edit ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$presence, 'string', 'max:200'],
            'planned_date' => [...$presence, 'date_format:Y-m-d'],
            'acceptance_criteria' => [...$presence, 'string', 'max:10000'],
            'actual_date' => ['nullable', 'date_format:Y-m-d'],
            'wbs_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    private static function node(EngineeringWbsNode $node): array
    {
        return [
            'id' => (string) $node->id, 'code' => $node->code, 'title' => $node->title,
            'parent_id' => $node->parent_id === null ? null : (string) $node->parent_id, 'version' => $node->version,
        ];
    }

    private static function milestone(EngineeringMilestone $milestone): array
    {
        return [
            'id' => (string) $milestone->id, 'title' => $milestone->title, 'acceptance_criteria' => $milestone->acceptance_criteria,
            'wbs_id' => $milestone->wbs_id === null ? null : (string) $milestone->wbs_id,
            'planned_date' => $milestone->planned_date, 'actual_date' => $milestone->actual_date,
            'status' => $milestone->actual_date ? 'achieved' : 'planned', 'version' => $milestone->version,
        ];
    }
}
