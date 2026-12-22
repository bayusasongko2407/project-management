<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\BudgetAmounts;
use App\Engineering\DeliveryQuantities;
use App\Engineering\DeliverySchedule;
use App\Engineering\MaterialReceiptWorkflow;
use App\Engineering\ReceiptAccess;
use App\Http\Requests\Engineering\RecordMaterialReceipt;
use App\Http\Requests\Engineering\VerifyMaterialReceipt;
use App\Models\EngineeringMaterialReceipt;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class MaterialReceiptController
{
    public function allocations(Request $request, int $id): JsonResponse
    {
        $project = ReceiptAccess::projects($request->user())->findOrFail($id, ['id']);
        $input = $request->validate(ProjectPlanController::paginationRules() + ['purchase_order_id' => ['sometimes', 'integer', 'min:1']]);
        $rows = DeliveryQuantities::allocations($project->id)
            ->when(isset($input['purchase_order_id']), fn ($query) => $query->where('po.id', $input['purchase_order_id']))
            ->orderByDesc('po.id')->orderBy('line.line_no')->orderBy('allocation.id')
            ->paginate($input['per_page'] ?? 25, [
                'allocation.id', 'allocation.quantity', 'line.unit', 'line.line_no',
                'po.id as purchase_order_id', 'po.number as purchase_order_number', 'po.issued_on',
                'spp.number as spp_number', 'item.name as item_name',
            ]);
        $ids = $rows->pluck('id')->all();
        $net = DeliveryQuantities::balances($ids)['net'];
        $schedule = DeliverySchedule::latest($ids);
        $today = now('Asia/Jakarta')->toDateString();

        return ProjectPlanController::collection($rows, function (object $row) use ($net, $schedule, $today): array {
            $received = $net[$row->id] ?? BigDecimal::zero();
            $remaining = BigDecimal::of((string) $row->quantity)->minus($received);
            $estimate = $schedule->get($row->id);
            $expected = $estimate?->expected_on;

            return [
                'id' => (string) $row->id, 'purchase_order_id' => (string) $row->purchase_order_id,
                'purchase_order_number' => $row->purchase_order_number, 'issued_on' => $row->issued_on,
                'line_no' => (int) $row->line_no, 'spp_number' => $row->spp_number, 'item_name' => $row->item_name,
                'quantity' => BudgetAmounts::value($row->quantity, 4), 'unit' => $row->unit,
                'received_quantity' => BudgetAmounts::value($received, 4), 'outstanding_quantity' => BudgetAmounts::value($remaining, 4),
                'delivery_status' => $received->isZero() ? 'waiting' : ($remaining->isZero() ? 'fully_received' : 'partial_received'),
                'expected_on' => $expected, 'eta_version' => (int) ($estimate?->version ?? 0),
                'is_overdue' => $expected !== null && $expected < $today && $remaining->isPositive(),
            ];
        }, [
            'can_record' => ReceiptAccess::canRecord($request->user(), $project),
            'can_track_delivery' => ReceiptAccess::canTrackDelivery($request->user()),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->headers($request);
        $input = $request->validate(ProjectPlanController::paginationRules() + [
            'project_id' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:pending_review,verified,rejected'],
        ]);
        $rows = $query->when(isset($input['project_id']), fn ($query) => $query->where('engineering_material_receipts.project_id', $input['project_id']))
            ->when(isset($input['status']), fn ($query) => $query->where('engineering_material_receipts.status', $input['status']))
            ->orderByDesc('engineering_material_receipts.id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, $this->header(...));
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        $receipt = $this->headers($request)->findOrFail($id);
        $items = DeliveryQuantities::allocations((int) $receipt->project_id)
            ->join('engineering_material_receipt_items as received', 'received.allocation_id', '=', 'allocation.id')
            ->where('received.receipt_id', $id)->orderBy('received.id')->get([
                'allocation.id as allocation_id', 'item.name as item_name', 'line.unit', 'received.quantity', 'received.condition',
            ]);
        $returnable = $receipt->status === 'verified' && $receipt->source_receipt_id === null
            ? DeliveryQuantities::balances($items->pluck('allocation_id')->all(), $id)['returnable']
            : [];

        return response()->json(['data' => $this->header($receipt) + [
            'items' => $items->map(fn (object $item) => [
                'allocation_id' => (string) $item->allocation_id, 'item_name' => $item->item_name, 'unit' => $item->unit,
                'quantity' => BudgetAmounts::value($item->quantity, 4), 'condition' => $item->condition,
                'returnable_quantity' => BudgetAmounts::value($returnable[$item->allocation_id] ?? null, 4),
            ])->all(),
            'reason' => $receipt->reason,
            'review_reason' => $receipt->review_reason,
            'recorded_by' => ['id' => (string) $receipt->recorded_by, 'name' => $receipt->recorder_name],
            'reviewed_by' => $receipt->reviewed_by === null ? null : ['id' => (string) $receipt->reviewed_by, 'name' => $receipt->reviewer_name],
            'reviewed_at' => $receipt->reviewed_at === null ? null : Carbon::parse($receipt->reviewed_at)->utc()->toISOString(),
        ]]);
    }

    public function store(RecordMaterialReceipt $request, MaterialReceiptWorkflow $workflow): JsonResponse
    {
        $input = $request->validated();
        $receipt = $workflow->record($request->user(), $input['receipt'], $input['file'], $request->attributes->get('engineering_file_digest'));

        return $this->mutation($receipt, 201);
    }

    public function verify(VerifyMaterialReceipt $request, int $id, MaterialReceiptWorkflow $workflow): JsonResponse
    {
        return $this->mutation($workflow->review($request->user(), $id, $request->validated()));
    }

    private function headers(Request $request): Builder
    {
        return ReceiptAccess::receipts($request->user())
            ->join('engineering_purchase_orders as po', 'po.id', '=', 'engineering_material_receipts.purchase_order_id')
            ->join('users as recorder', 'recorder.id', '=', 'engineering_material_receipts.recorded_by')
            ->leftJoin('users as reviewer', 'reviewer.id', '=', 'engineering_material_receipts.reviewed_by')
            ->select('engineering_material_receipts.*', 'po.number as purchase_order_number', 'recorder.name as recorder_name', 'reviewer.name as reviewer_name');
    }

    private function header(EngineeringMaterialReceipt $receipt): array
    {
        return [
            'id' => (string) $receipt->id, 'project_id' => (string) $receipt->project_id,
            'purchase_order_id' => (string) $receipt->purchase_order_id, 'purchase_order_number' => $receipt->purchase_order_number,
            'source_receipt_id' => $receipt->source_receipt_id === null ? null : (string) $receipt->source_receipt_id,
            'number' => $receipt->number, 'occurred_on' => $receipt->occurred_on,
            'status' => $receipt->status, 'version' => $receipt->version,
        ];
    }

    private function mutation(EngineeringMaterialReceipt $receipt, int $status = 200): JsonResponse
    {
        return response()->json(['data' => [
            'id' => (string) $receipt->id, 'status' => $receipt->status, 'version' => $receipt->version,
        ]], $status);
    }
}
