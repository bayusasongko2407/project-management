<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\ProjectSummary;
use App\Engineering\ProjectSummaryTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ProjectSummaryController
{
    public function templates(Request $request): JsonResponse
    {
        Access::administer($request->user(), 'settings.manage');
        $v = $request->validate(['page' => 'sometimes|integer|min:1']);

        return response()->json(DB::transaction(fn () => ProjectSummaryTemplate::settings((int) ($v['page'] ?? 1))));
    }

    public function publish(Request $request): JsonResponse
    {
        Access::administer($request->user(), 'settings.manage');
        $v = $request->validate([
            'version' => 'required|integer|min:1',
            'title' => ['required', 'string', 'max:100', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'footer' => ['nullable', 'string', 'max:180', 'not_regex:/[\p{Cc}\p{Cf}]/u'],
            'fields' => 'required|array|list|min:1|max:'.count(ProjectSummaryTemplate::FIELDS),
            'fields.*' => ['required', 'string', 'distinct', Rule::in(array_keys(ProjectSummaryTemplate::FIELDS))],
            'reason' => 'required|string|max:2000',
        ]);

        return response()->json(['data' => ['version' => ProjectSummaryTemplate::publish($request->user(), $v)]], 201);
    }

    public function index(Request $request, int $id, ProjectSummary $summary): JsonResponse
    {
        $v = $request->validate(['page' => 'sometimes|integer|min:1']);

        return response()->json(DB::transaction(fn () => $summary->listing($request->user(), $id, (int) ($v['page'] ?? 1))));
    }

    public function preview(Request $request, int $id, ProjectSummary $summary): Response
    {
        $result = DB::transaction(fn () => $summary->preview($request->user(), $id));

        return $this->pdf($result['bytes'], 'inline; filename="pratinjau-ringkasan-project.pdf"')
            ->header('X-Project-Summary-Basis', $result['basis']);
    }

    public function generate(Request $request, int $id, ProjectSummary $summary): JsonResponse
    {
        $v = $request->validate(['basis' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D']]);

        return response()->json(['data' => $summary->generate($request->user(), $id, $v['basis'])], 201);
    }

    public function snapshot(Request $request, int $id, int $file, ProjectSummary $summary): JsonResponse
    {
        return response()->json(['data' => $summary->snapshot($request->user(), $id, $file)]);
    }

    public function download(Request $request, int $id, int $file, ProjectSummary $summary): Response
    {
        $result = $summary->download($request->user(), $id, $file);

        return $this->pdf($result['bytes'], 'attachment; filename="'.$result['name'].'"');
    }

    private function pdf(string $bytes, string $disposition): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => $disposition,
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
