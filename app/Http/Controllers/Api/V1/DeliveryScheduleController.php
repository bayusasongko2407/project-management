<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\DeliveryQuantities;
use App\Engineering\DeliverySchedule;
use App\Engineering\ReceiptAccess;
use App\Http\Requests\Engineering\RecordDeliveryEstimate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class DeliveryScheduleController
{
    public function index(Request $request, int $id, int $allocation): JsonResponse
    {
        $project = ReceiptAccess::projects($request->user())->findOrFail($id, ['id']);
        abort_unless(DeliveryQuantities::allocations($project->id)->where('allocation.id', $allocation)->exists(), 404);
        $input = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $rows = DeliverySchedule::entries()
            ->join('users as recorder', 'recorder.id', '=', 'engineering_delivery_updates.recorded_by')
            ->where('engineering_delivery_updates.allocation_id', $allocation)->orderByDesc('engineering_delivery_updates.version')
            ->paginate($input['per_page'] ?? 25, ['engineering_delivery_updates.*', 'recorder.name as recorder_name']);

        return ProjectPlanController::collection($rows, fn (object $row) => [
            'id' => (string) $row->id, 'version' => (int) $row->version,
            'expected_on' => $row->expected_on, 'note' => $row->note,
            'recorded_by' => ['id' => (string) $row->recorded_by, 'name' => $row->recorder_name],
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
        ]);
    }

    public function store(RecordDeliveryEstimate $request, int $id, DeliverySchedule $schedule): JsonResponse
    {
        return response()->json(['data' => $schedule->record($request->user(), $id, $request->validated())], 201);
    }
}
