<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\CoreSppAging;
use App\Engineering\FinancialDashboard;
use App\Engineering\MasterCsv;
use App\Engineering\ProcurementAging;
use App\Engineering\RoleDashboard;
use App\Http\Requests\Engineering\ProcurementAgingFilters;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EngineeringReportsController
{
    public function dashboard(Request $request, RoleDashboard $dashboard): JsonResponse
    {
        $asOf = now('Asia/Jakarta');

        return DB::transaction(fn () => response()->json(['data' => $dashboard->summary($request->user(), $asOf)]));
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireRead($user, 'reports.view');
        $reports = (Access::monitorsBusiness($user) || ProcurementAging::canView($user)) ? [
            ['key' => 'procurement_aging', 'name' => 'Umur sejak serah terima SPP eksternal', 'formats' => ['csv']],
        ] : [];

        if (FinancialDashboard::canRead($user)) {
            $reports[] = ['key' => 'financial', 'name' => 'Budget dan biaya Project', 'formats' => ['csv']];
        }

        return response()->json(['data' => $reports]);
    }

    public function aging(ProcurementAgingFilters $request, CoreSppAging $aging): JsonResponse
    {
        $input = $request->validated();
        $cutoff = now('Asia/Jakarta');

        return DB::transaction(function () use ($request, $aging, $input, $cutoff): JsonResponse {
            $rows = $aging->query($request->user(), $cutoff, $input)->orderBy('received_date')->orderBy('id')
                ->paginate($input['per_page'] ?? 25);

            return ProjectPlanController::collection($rows, fn ($row) => $aging->row($row, $cutoff), ['as_of' => $cutoff->toDateString()]);
        });
    }

    public function exportAging(ProcurementAgingFilters $request, CoreSppAging $aging): StreamedResponse
    {
        $cutoff = now('Asia/Jakarta');
        $query = $aging->query($request->user(), $cutoff, $request->validated())->orderBy('received_date')->orderBy('id');

        return response()->streamDownload(function () use ($query, $aging, $cutoff): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Per tanggal', 'Nomor SPP', 'Proyek', 'Tanggal serah terima tercatat', 'Umur (hari)', 'Status isi SPP', 'Item tersisa', 'Tindak lanjut berikutnya', 'Status integrasi PO/Receipt'], escape: '');
            foreach ($query->cursor() as $record) {
                $row = $aging->row($record, $cutoff);
                fputcsv($stream, [
                    $cutoff->toDateString(), MasterCsv::spreadsheetText($row['number']), MasterCsv::spreadsheetText($row['project_name']),
                    $row['received_date'], $row['age_days'], $row['spp_status'], '', '', 'Deferred/Disabled',
                ], escape: '');
            }
            fclose($stream);
        }, 'umur-spp-'.$cutoff->toDateString().'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'X-Report-As-Of' => $cutoff->toDateString(),
        ]);
    }
}
