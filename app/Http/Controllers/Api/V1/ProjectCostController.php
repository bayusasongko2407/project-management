<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\PoCostLedger;
use App\Engineering\ProjectCosts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class ProjectCostController
{
    private function project(Request $request, int $id): void
    {
        Access::require($request->user(), 'costs.view');
        abort_unless($request->user()->hasAnyRole(['engineering_manager', 'engineering_analyst', 'project_leader']), 403);
        Access::internalProjects($request->user())->findOrFail($id);
        PoCostLedger::ready();
    }

    public function summary(Request $request, int $id): JsonResponse
    {
        $this->project($request, $id);
        $input = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2199']]);

        // One repeatable-read snapshot keeps actual, forecast and fulfillment internally consistent.
        return DB::transaction(fn () => response()->json(['data' => ProjectCosts::summary($id, $input['year'])]));
    }

    public function entries(Request $request, int $id): JsonResponse
    {
        $this->project($request, $id);
        $input = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2199'], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $entries = DB::table('engineering_cost_entries as e')->join('engineering_po_cost_events as event', 'event.id', 'e.event_id')
            ->where('e.project_id', $id)->where('e.fiscal_year', $input['year'])->orderByDesc('e.id')->paginate($input['per_page'] ?? 25, ['e.*', 'event.purchase_order_id', 'event.action']);

        return ProjectPlanController::collection($entries, fn ($e) => ['id' => (string) $e->id, 'event_id' => (string) $e->event_id,
            'revision_id' => (string) $e->revision_id, 'allocation_id' => (string) $e->allocation_id, 'budget_line_id' => (string) $e->budget_line_id,
            'purchase_order_id' => (string) $e->purchase_order_id, 'fiscal_year' => (int) $e->fiscal_year,
            'delta_idr' => (string) $e->delta_idr, 'action' => $e->action, 'created_at' => $e->created_at]);
    }
}
