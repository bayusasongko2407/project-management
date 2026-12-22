<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\FinancialDashboard;
use App\Engineering\MasterCsv;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class FinancialDashboardController
{
    public function summary(Request $request): JsonResponse
    {
        abort_unless(FinancialDashboard::canRead($request->user()), 403);
        $input = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2199']]);

        return DB::transaction(fn () => response()->json(['data' => FinancialDashboard::summary($request->user(), $input['year'])]));
    }

    public function projects(Request $request): JsonResponse
    {
        abort_unless(FinancialDashboard::canRead($request->user()), 403);
        $input = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2199'], 'q' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'], 'overbudget_only' => ['sometimes', 'in:0,1']]);

        return DB::transaction(function () use ($request, $input) {
            $rows = $this->projectQuery($request, $input)->orderBy('code')->orderBy('id')->paginate($input['per_page'] ?? 25);

            return ProjectPlanController::collection($rows, FinancialDashboard::row(...));
        });
    }

    public function exportProjects(Request $request): StreamedResponse
    {
        abort_unless(FinancialDashboard::canRead($request->user()), 403);
        $input = $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2199'], 'q' => ['nullable', 'string', 'max:100'], 'overbudget_only' => ['sometimes', 'in:0,1']]);
        $query = $this->projectQuery($request, $input)->orderBy('code')->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Kode Project', 'Nama Project', 'Status', 'Alokasi Budget IDR', 'Actual Cost PO Mandiri Tercatat IDR', 'Available B−A IDR', 'Estimasi SPP tercatat diketahui IDR', 'Item SPP tercatat tanpa estimasi', 'Exposure belum tercakup PO IDR', 'Forecast A+P IDR', 'Forecast available B−A−P IDR', 'Melebihi Budget', 'Status integrasi PO/Receipt'], escape: '');
            foreach ($query->cursor() as $record) {
                $row = FinancialDashboard::row($record);
                fputcsv($stream, [
                    MasterCsv::spreadsheetText((string) $row['code']), MasterCsv::spreadsheetText((string) $row['name']), $row['status'],
                    $row['budget_idr'], $row['actual_idr'] ?? '', $row['available_idr'] ?? '', $row['recorded_spp_known_idr'],
                    $row['recorded_spp_unknown_items'], $row['pending_known_idr'] ?? '', $row['forecast_idr'] ?? '', $row['forecast_available_idr'] ?? '',
                    'Belum dapat dihitung', 'Deferred/Disabled',
                ], escape: '');
            }
            fclose($stream);
        }, 'dashboard-finansial-'.$input['year'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Report-Fiscal-Year' => (string) $input['year'],
        ]);
    }

    private function projectQuery(Request $request, array $input): Builder
    {
        abort_if((string) ($input['overbudget_only'] ?? '0') === '1', 422, 'Filter overbudget belum tersedia selama integrasi PO/Receipt nonaktif.');
        $source = FinancialDashboard::query($request->user(), $input['year']);
        $query = DB::query()->fromSub($source, 'cost');
        $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $input['q'] ?? '');
        if ($term !== '') {
            $query->where(fn ($rows) => $rows->whereRaw("cost.code LIKE ? ESCAPE '!'", ['%'.$term.'%'])->orWhereRaw("cost.name LIKE ? ESCAPE '!'", ['%'.$term.'%']));
        }

        return $query;
    }
}
