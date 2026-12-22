<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\ProjectInitiatives as I;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ProjectInitiativeController
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(['page' => 'sometimes|integer|min:1']);
        $page = I::resourceQuery(I::visible($request->user()))->orderByDesc('initiative.id')
            ->paginate(25, ['*'], 'page', $input['page'] ?? 1);

        return ProjectPlanController::collection($page, fn ($row) => (array) $row);
    }

    public function show(Request $request, int $initiative): JsonResponse
    {
        $row = I::resourceQuery(I::visible($request->user())->where('id', $initiative))->firstOrFail();

        return response()->json(['data' => $row]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(I::canManage($request->user()), 403);
        abort(410, 'Inisiatif Project telah menjadi arsip. Buat Draft dari menu Project.');
    }

    public function update(Request $request, int $initiative): JsonResponse
    {
        abort_unless(I::canManage($request->user()), 403);
        abort(410, 'Inisiatif Project tersedia sebagai arsip baca.');
    }
}
