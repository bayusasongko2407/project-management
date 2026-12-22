<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\MasterCsv;
use App\Engineering\MasterTransfer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MasterTransferController
{
    public function csv(Request $request, string $type, string $kind, MasterTransfer $master): StreamedResponse
    {
        Access::administer($request->user(), 'settings.manage');
        $rows = $kind === 'export' ? DB::transaction(fn () => $master->export($type)) : [];

        return response()->streamDownload(function () use ($type, $rows) {
            $output = fopen('php://output', 'wb');
            MasterCsv::write($output, MasterTransfer::COLUMNS[$type], $rows);
            fclose($output);
        }, "master-$type-$kind.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function preview(Request $request, string $type, MasterTransfer $master): JsonResponse
    {
        Access::administer($request->user(), 'settings.manage');
        $input = $request->validate(['csv' => 'required|string|max:'.MasterCsv::BYTE_LIMIT]);

        return response()->json(['data' => DB::transaction(fn () => $master->preview($request->user(), $type, $input['csv']))]);
    }

    public function apply(Request $request, string $type, MasterTransfer $master): JsonResponse
    {
        Access::administer($request->user(), 'settings.manage');
        $input = $request->validate([
            'csv' => 'required|string|max:'.MasterCsv::BYTE_LIMIT,
            'basis' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/D'],
            'reason' => 'required|string|max:2000',
        ]);

        return response()->json(['data' => $master->apply($request->user(), $type, $input['csv'], $input['basis'], $input['reason'])]);
    }
}
