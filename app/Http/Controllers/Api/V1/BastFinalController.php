<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\BastFinal;
use App\Http\Requests\Engineering\ReleaseBast;
use App\Http\Requests\Engineering\SignBast;
use App\Http\Requests\Engineering\UploadDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BastFinalController
{
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate(ProjectPlanController::paginationRules() + ['project_id' => ['sometimes', 'integer', 'min:1']]);
        $rows = BastFinal::visible($request->user())->when(isset($v['project_id']), fn ($q) => $q->where('b.project_id', $v['project_id']))->orderByDesc('r.id')->paginate($v['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn ($r) => $this->header($r));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $r = BastFinal::visible($request->user())->where('r.id', $id)->first();
            abort_unless($r, 404);
            $signatures = DB::table('engineering_bast_signatures')->where('release_id', $id)->orderBy('party')->get(['party', 'actor_id', 'actor_name', 'document_hash', 'consent_version', 'created_at']);
            $archive = DB::table('engineering_bast_archives')->where('release_id', $id)->first();
            $signed = $r->signed_document_id ? DB::table('engineering_documents')->where('id', $r->signed_document_id)->first(['sha256', 'uploaded_by']) : null;

            return response()->json(['data' => $this->header($r) + ['snapshot' => json_decode($r->snapshot, true), 'snapshot_hash' => $r->snapshot_hash,
                'signed_document_hash' => $signed?->sha256, 'signed_uploaded_by' => $signed === null ? null : (string) $signed->uploaded_by,
                'upload_verified' => $r->upload_verified_by !== null, 'consent_version' => BastFinal::CONSENT,
                'signatures' => $signatures->map(fn ($s) => ['party' => $s->party, 'actor_id' => (string) $s->actor_id, 'actor_name' => $s->actor_name, 'document_hash' => $s->document_hash, 'created_at' => Carbon::parse($s->created_at)->utc()->toISOString()]),
                'archive' => $archive ? ['id' => (string) $archive->id, 'pdf_document_id' => (string) $archive->pdf_document_id, 'evidence_document_id' => (string) $archive->evidence_document_id,
                    'pdf_hash' => $archive->pdf_hash, 'evidence_hash' => $archive->evidence_hash, 'retained_until' => Carbon::parse($archive->retained_until)->utc()->toISOString()] : null]]);
        });
    }

    public function release(ReleaseBast $r, int $id): JsonResponse
    {
        return response()->json(['data' => BastFinal::release($r->user(), $id, $r->validated())], 201);
    }

    public function sign(SignBast $r, int $id): JsonResponse
    {
        return response()->json(['data' => BastFinal::sign($r->user(), $id, $r->validated())]);
    }

    public function upload(Request $r, int $id): JsonResponse
    {
        $v = $r->validate(['version' => ['required', 'integer', 'min:1'], 'canonical_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'reason' => ['required', 'string', 'max:2000'], 'file' => ['required', 'file', 'max:'.UploadDocument::MAX_KIB]]);

        return response()->json(['data' => BastFinal::upload($r->user(), $id, $v, $r->file('file'), $r->attributes->get('engineering_file_digest'))], 201);
    }

    public function verifyUpload(Request $r, int $id): JsonResponse
    {
        $v = $r->validate(['version' => ['required', 'integer', 'min:1'], 'canonical_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D'],
            'document_hash' => ['required', 'regex:/^[a-f0-9]{64}$/D'], 'complete_signatures' => ['required', 'accepted'], 'matches_released_version' => ['required', 'accepted'],
            'password' => ['required', 'string', 'max:255'], 'reason' => ['required', 'string', 'max:2000']]);

        return response()->json(['data' => BastFinal::verifyUpload($r->user(), $id, $v)]);
    }

    public function archive(Request $r, int $id): JsonResponse
    {
        return response()->json(['data' => BastFinal::archive($r->user(), $id, $r->validate($this->reasonVersion()))]);
    }

    public function returnRelease(Request $r, int $id): JsonResponse
    {
        return response()->json(['data' => BastFinal::returnRelease($r->user(), $id, $r->validate($this->reasonVersion() + ['password' => ['required', 'string', 'max:255']]))]);
    }

    public function reopen(Request $r, int $id): JsonResponse
    {
        return response()->json(['data' => BastFinal::reopen($r->user(), $id, $r->validate($this->reasonVersion() + ['password' => ['required', 'string', 'max:255']]))]);
    }

    public function history(Request $r, int $id): JsonResponse
    {
        $v = $r->validate(ProjectPlanController::paginationRules());
        abort_unless(BastFinal::visible($r->user())->where('r.id', $id)->exists(), 404);
        $rows = DB::table('engineering_bast_final_events')->where('release_id', $id)->orderByDesc('id')->paginate($v['per_page'] ?? 25);

        return ProjectPlanController::collection($rows, fn ($e) => ['id' => (string) $e->id, 'action' => $e->action, 'actor_id' => (string) $e->actor_id, 'version' => (int) $e->version,
            'reason' => $e->reason, 'snapshot' => json_decode($e->snapshot, true), 'snapshot_hash' => $e->snapshot_hash, 'created_at' => Carbon::parse($e->created_at)->utc()->toISOString()]);
    }

    private function header(object $r): array
    {
        return ['id' => (string) $r->id, 'bast_id' => (string) $r->bast_id, 'bast_number' => $r->bast_number, 'project_id' => (string) $r->project_id,
            'document_version' => (int) $r->document_version, 'method' => $r->method, 'acceptance' => $r->acceptance, 'status' => $r->status,
            'manager_id' => (string) $r->manager_id, 'client_id' => (string) $r->client_id, 'asset_officer_id' => $r->asset_officer_id === null ? null : (string) $r->asset_officer_id,
            'canonical_document_id' => (string) $r->canonical_document_id, 'signed_document_id' => $r->signed_document_id === null ? null : (string) $r->signed_document_id,
            'pdf_hash' => $r->pdf_hash, 'supersedes_id' => $r->supersedes_id === null ? null : (string) $r->supersedes_id, 'created_at' => Carbon::parse($r->created_at)->utc()->toISOString()];
    }

    private function reasonVersion(): array
    {
        return ['version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:2000']];
    }
}
