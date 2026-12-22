<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\SppAccess;
use App\Http\Requests\Engineering\RecordProcurementFollowUp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProcurementFollowUpController
{
    public function index(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'procurement.follow_up');
        $spp = SppAccess::scope($user)->findOrFail($id);
        $input = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $rows = DB::table('engineering_procurement_follow_ups as log')->join('users as actor', 'actor.id', '=', 'log.recorded_by')
            ->where('log.spp_id', $spp->id)->orderByDesc('log.followed_up_on')->orderByDesc('log.id')
            ->paginate($input['per_page'] ?? 25, ['log.*', 'actor.name as actor_name']);

        return ProjectPlanController::collection($rows, fn (object $row) => [
            'id' => (string) $row->id,
            'spp_item_id' => $row->spp_item_id === null ? null : (string) $row->spp_item_id,
            'item_name' => $row->item_name,
            'document_id' => $row->document_id === null ? null : (string) $row->document_id,
            'recorded_by' => ['id' => (string) $row->recorded_by, 'name' => $row->actor_name],
            'followed_up_on' => $row->followed_up_on,
            'contact' => $row->contact, 'method' => $row->method, 'external_status' => $row->external_status,
            'result' => $row->result, 'issue' => $row->issue,
            'expected_po_date' => $row->expected_po_date, 'next_follow_up_date' => $row->next_follow_up_date,
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
        ]);
    }

    public function store(RecordProcurementFollowUp $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'procurement.follow_up');
        $input = $request->validated();
        $spp = SppAccess::locked($user, $id);
        $handoff = SppAccess::handoff($spp);
        if ($input['followed_up_on'] < $handoff->received_date) {
            throw ValidationException::withMessages(['followed_up_on' => 'Tindak lanjut tidak boleh sebelum tanggal masuk Procurement.']);
        }

        $item = null;
        if (isset($input['spp_item_id'])) {
            $item = DB::table('engineering_spp_items')->where('spp_id', $spp->id)->where('active', true)
                ->lockForUpdate()->find($input['spp_item_id'], ['id', 'name']);
            if (! $item) {
                throw ValidationException::withMessages(['spp_item_id' => 'Pilih item yang aktif pada SPP ini.']);
            }
        }
        if (isset($input['document_id'])) {
            SppAccess::proof($spp, $input['document_id']);
        }

        $entry = DB::table('engineering_procurement_follow_ups')->insertGetId($input + [
            'spp_id' => $spp->id, 'item_name' => $item?->name, 'recorded_by' => $user->id, 'created_at' => now(),
        ]);
        Audit::record($user->id, 'record_procurement_follow_up', 'project', $spp->project_id, ['spp_id' => $id, 'follow_up_id' => $entry]);

        return response()->json(['data' => ['id' => (string) $entry]], 201);
    }
}
