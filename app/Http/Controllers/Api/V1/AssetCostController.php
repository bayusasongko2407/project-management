<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\AssetAccess;
use App\Engineering\AssetCosts;
use App\Http\Requests\Engineering\AllocateAssetCosts;
use App\Http\Requests\Engineering\VerifyAssetCosts;
use App\Models\EngineeringAsset;
use Brick\Math\BigDecimal as D;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class AssetCostController
{
    private function asset(Request $request, int $id): EngineeringAsset
    {
        abort_unless(AssetCosts::canRead($request->user()), 403);
        AssetCosts::ready();
        $asset = AssetAccess::assets($request->user())->findOrFail($id);
        AssetCosts::project($request->user(), (int) $asset->project_id);

        return $asset;
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $asset = $this->asset($request, $id);
            $review = AssetCosts::review($asset);
            unset($review['snapshot']);

            return response()->json(['data' => $review + ['can_allocate' => $request->user()->hasRole('engineering_fixed_asset') && $request->user()->can('assets.allocate'),
                'can_verify' => $asset->status === 'verified' && AssetCosts::independent($request->user(), $asset)
                    && in_array($review['status'], ['pending_verification', 'source_changed'], true)]]);
        });
    }

    public function allocate(AllocateAssetCosts $request, int $id): JsonResponse
    {
        return response()->json(['data' => AssetCosts::allocate($request->user(), $id, $request->validated())]);
    }

    public function verify(VerifyAssetCosts $request, int $id): JsonResponse
    {
        return response()->json(['data' => AssetCosts::verify($request->user(), $id, $request->validated())], 201);
    }

    public function sources(Request $request, int $id): JsonResponse
    {
        AssetCosts::project($request->user(), $id);
        $input = $request->validate(ProjectPlanController::paginationRules() + ['q' => ['nullable', 'string', 'max:100']]);
        $query = AssetCosts::sourceQuery($id)->whereExists(fn ($q) => $q->selectRaw('1')->from('engineering_cost_entries as e')->whereColumn('e.allocation_id', 'a.id'));
        $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $input['q'] ?? '');
        if ($term !== '') {
            $query->where(fn ($q) => $q->whereRaw("po.number LIKE ? ESCAPE '!'", ['%'.$term.'%'])->orWhereRaw("b.code LIKE ? ESCAPE '!'", ['%'.$term.'%']));
        }

        return DB::transaction(function () use ($query, $input, $id) {
            $page = $query->orderBy('a.id')->paginate($input['per_page'] ?? 25);
            $sources = AssetCosts::sources($id, $page->pluck('id')->all());

            return ProjectPlanController::collection($page, fn ($row) => $sources[$row->id]);
        });
    }

    public function history(Request $request, int $id): JsonResponse
    {
        $this->asset($request, $id);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $events = DB::table('engineering_asset_cost_events')->where('asset_id', $id)->selectRaw("id, actor_id, cost_version, reason, before_snapshot, after_snapshot as snapshot, snapshot_hash, created_at, 'allocation' as kind, NULL as document_id");
        $verifications = DB::table('engineering_asset_cost_verifications')->where('asset_id', $id)->selectRaw("id, actor_id, cost_version, reason, NULL as before_snapshot, snapshot, basis_hash as snapshot_hash, created_at, 'verification' as kind, document_id");
        $sourceEvents = DB::table('engineering_asset_cost_source_events')->where('asset_id', $id)->selectRaw("id, actor_id, cost_version, status as reason, NULL as before_snapshot, snapshot, snapshot_hash, created_at, 'source_change' as kind, NULL as document_id");
        $rows = DB::query()->fromSub($events->unionAll($verifications)->unionAll($sourceEvents), 'event')->orderByDesc('created_at')->orderByDesc('kind')->orderByDesc('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn ($r) => ['id' => (string) $r->id, 'kind' => $r->kind, 'actor_id' => (string) $r->actor_id,
            'cost_version' => (int) $r->cost_version, 'reason' => $r->reason, 'snapshot_hash' => $r->snapshot_hash,
            'before' => $r->before_snapshot === null ? null : json_decode($r->before_snapshot, true), 'snapshot' => json_decode($r->snapshot, true),
            'document_id' => $r->document_id === null ? null : (string) $r->document_id, 'created_at' => Carbon::parse($r->created_at)->utc()->toISOString()]);
    }

    public function summary(Request $request, int $id): JsonResponse
    {
        AssetCosts::project($request->user(), $id);

        return DB::transaction(function () use ($id) {
            $sources = AssetCosts::sources($id, AssetCosts::sourceQuery($id)->where(fn ($q) => $q->whereExists(fn ($r) => $r->selectRaw('1')->from('engineering_cost_entries as e')->whereColumn('e.allocation_id', 'a.id'))->orWhereExists(fn ($r) => $r->selectRaw('1')->from('engineering_asset_cost_allocations as c')->whereColumn('c.po_allocation_id', 'a.id')))->pluck('a.id')->all());
            $eligible = D::zero();
            $assigned = D::zero();
            $invalidSources = 0;
            foreach ($sources as $source) {
                $assigned = $assigned->plus($source['allocated_idr']);
                if ($source['reconciled']) {
                    $eligible = $eligible->plus($source['actual_idr']);
                } else {
                    $invalidSources++;
                }
            }
            $statuses = [];
            foreach (EngineeringAsset::query()->where('project_id', $id)->orderBy('id')->get() as $asset) {
                $status = AssetCosts::review($asset)['status'];
                $statuses[$status] = ($statuses[$status] ?? 0) + 1;
            }

            return response()->json(['data' => ['project_id' => (string) $id, 'currency' => 'IDR', 'eligible_idr' => (string) $eligible,
                'allocated_idr' => (string) $assigned, 'available_idr' => (string) $eligible->minus($assigned), 'invalid_sources' => $invalidSources,
                'asset_statuses' => collect($statuses)->map(fn ($count, $status) => ['status' => $status, 'count' => $count])->values(),
                'generated_at' => now()->utc()->toISOString()]]);
        });
    }
}
