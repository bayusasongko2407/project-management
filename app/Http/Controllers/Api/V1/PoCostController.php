<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\PoCostLedger;
use App\Http\Requests\Engineering\ProposePoCost;
use App\Http\Requests\Engineering\UploadDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PoCostController
{
    public function propose(ProposePoCost $request, int $id): JsonResponse
    {
        return response()->json(['data' => PoCostLedger::propose($request->user(), $id, $request->validated(), $request->file('file'), $request->attributes->get('engineering_file_digest'))], 201);
    }

    public function decide(Request $request, int $id): JsonResponse
    {
        $input = $request->validate(['version' => ['required', 'integer', 'min:1'], 'decision' => ['required', 'in:approve,reject'], 'reason' => ['required', 'string', 'max:2000']]);

        return response()->json(['data' => PoCostLedger::decide($request->user(), $id, $input)]);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $input = $request->validate(['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:2000'], 'file' => ['required', 'file', 'max:'.UploadDocument::MAX_KIB]]);

        return response()->json(['data' => PoCostLedger::cancel($request->user(), $id, $input, $request->file('file'), $request->attributes->get('engineering_file_digest'))]);
    }

    public function approveSpp(Request $request, int $id): JsonResponse
    {
        $input = $request->validate(['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:2000']]);

        return response()->json(['data' => PoCostLedger::approveSpp($request->user(), $id, $input['version'], $input['reason'])], 201);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        abort_unless(Access::canViewFullPurchaseOrders($request->user()), 403);
        PoCostLedger::ready();
        abort_unless(DB::table('engineering_purchase_orders')->where('id', $id)->exists(), 404);
        $input = $request->validate(['page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $rows = DB::table('engineering_po_cost_events')->where('purchase_order_id', $id)->orderByDesc('id')->paginate($input['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn ($r) => [
            'id' => (string) $r->id, 'version' => (int) $r->version, 'action' => $r->action, 'reason' => $r->reason,
            'actor_id' => (string) $r->actor_id, 'document_id' => $r->document_id === null ? null : (string) $r->document_id,
            'snapshot' => json_decode($r->snapshot, true), 'snapshot_hash' => $r->snapshot_hash, 'created_at' => $r->created_at,
        ]);
    }
}
