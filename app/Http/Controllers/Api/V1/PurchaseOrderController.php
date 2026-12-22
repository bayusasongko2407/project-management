<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\BudgetAmounts;
use App\Engineering\PoCostLedger;
use App\Engineering\RecordOfficialPurchaseOrder;
use App\Http\Requests\Engineering\RecordPurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class PurchaseOrderController
{
    public function store(RecordPurchaseOrder $request, RecordOfficialPurchaseOrder $recorder): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'po.record');
        abort_unless(Access::canViewFullPurchaseOrders($user), 403);
        $input = $request->validated();
        $id = $recorder->record($user, $input['order'], $input['file'], $request->attributes->get('engineering_file_digest'));

        return response()->json(['data' => ['id' => (string) $id]], 201);
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless(Access::canViewFullPurchaseOrders($request->user()), 403);
        $input = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $orders = DB::table('engineering_purchase_orders')->orderByDesc('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($orders, $this->header(...));
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        abort_unless(Access::canViewFullPurchaseOrders($request->user()), 403);
        $order = DB::table('engineering_purchase_orders')->find($id);
        abort_unless($order, 404);
        $lines = DB::table('engineering_po_lines')->where('purchase_order_id', $id)->orderBy('line_no')->get();
        $allocations = DB::table('engineering_po_allocations as allocation')
            ->join('engineering_spp_items as item', 'item.id', '=', 'allocation.spp_item_id')
            ->join('engineering_spps as spp', 'spp.id', '=', 'item.spp_id')
            ->join('engineering_budget_lines as budget', 'budget.id', '=', 'allocation.budget_line_id')
            ->join('engineering_funding_years as funding', 'funding.id', '=', 'budget.funding_year_id')
            ->whereIn('allocation.po_line_id', $lines->pluck('id'))->orderBy('allocation.id')
            ->get(['allocation.*', 'spp.id as spp_id', 'spp.number as spp_number', 'spp.project_id', 'item.name as item_name',
                'budget.code as budget_code', 'funding.year as funding_year'])->groupBy('po_line_id');

        return response()->json(['data' => $this->header($order) + [
            'lines' => $lines->map(fn ($line) => [
                'line_no' => (int) $line->line_no, 'description' => $line->description, 'unit' => $line->unit,
                'quantity' => BudgetAmounts::value($line->quantity, 4), 'document_amount' => BudgetAmounts::value($line->document_amount, 4),
                'allocations' => $allocations[$line->id]->map(fn ($allocation) => [
                    'allocation_id' => (string) $allocation->id, 'spp_id' => (string) $allocation->spp_id, 'spp_item_id' => (string) $allocation->spp_item_id,
                    'spp_number' => $allocation->spp_number, 'item_name' => $allocation->item_name,
                    'budget_code' => $allocation->budget_code, 'funding_year' => (int) $allocation->funding_year,
                    'project_id' => (string) $allocation->project_id, 'budget_line_id' => (string) $allocation->budget_line_id,
                    'quantity' => BudgetAmounts::value($allocation->quantity, 4),
                    'document_amount' => BudgetAmounts::value($allocation->document_amount, 4),
                ])->all(),
            ])->all(),
        ]]);
    }

    private function header(object $order): array
    {
        $costs = [];
        if (PoCostLedger::available()) {
            $revisions = DB::table('engineering_po_cost_revisions')->where('purchase_order_id', $order->id)->orderByDesc('number')->get();
            $costs = ['financial_version' => (int) $order->financial_version, 'cancelled' => (bool) $order->cancelled,
                'costs_available' => true, 'cost_revisions' => $revisions->map(fn ($r) => [
                    'id' => (string) $r->id, 'number' => (int) $r->number, 'status' => $r->status, 'proposed_by' => (string) $r->proposed_by,
                    'document_id' => (string) $r->document_id, 'terms' => json_decode($r->terms, true), 'overbudget' => (bool) $r->overbudget,
                    'snapshot_hash' => $r->snapshot_hash, 'reason' => $r->reason, 'decision_reason' => $r->decision_reason,
                ])->all()];
        } else {
            $costs = ['costs_available' => false];
        }

        return $costs + [
            'id' => (string) $order->id, 'issuer' => $order->issuer, 'number' => $order->number,
            'issued_on' => $order->issued_on, 'vendor' => $order->vendor, 'currency' => $order->currency,
            'document_id' => (string) $order->document_id, 'recorded_by' => (string) $order->recorded_by,
            'created_at' => Carbon::parse($order->created_at)->utc()->toISOString(),
        ];
    }
}
