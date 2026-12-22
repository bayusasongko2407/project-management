<?php

namespace App\Engineering;

use App\Models\User;
use Brick\Math\BigDecimal as D;
use Brick\Math\RoundingMode as R;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class FinancialDashboard
{
    public static function canRead(User $user): bool
    {
        return Access::monitorsBusiness($user) || ($user->active && ! $user->hasRole('client') && $user->hasAnyRole(['engineering_manager', 'engineering_analyst', 'project_leader'])
            && $user->can('reports.view') && $user->can('costs.view') && $user->can('budget.view') && $user->can('projects.view'));
    }

    public static function available(): bool
    {
        return Organization::available() && BudgetApproval::available()
            && collect(['engineering_official_budgets', 'engineering_external_spps', 'engineering_external_spp_items', 'engineering_material_items', 'engineering_material_versions', 'engineering_material_rabs'])
                ->every(fn ($table) => Schema::hasTable($table));
    }

    public static function integration(): array
    {
        return ['enabled' => false, 'state' => 'deferred', 'data_complete' => false];
    }

    public static function query(User $user, int $year): Builder
    {
        abort_unless(self::canRead($user), 403);
        abort_unless(self::available(), 503, 'Skema Budget resmi atau material belum tersedia.');
        $scope = WorkScope::readQuery($user, 'project');
        if (! Access::monitorsBusiness($user) && ! $user->hasAnyRole(['engineering_manager', 'engineering_analyst'])) {
            $scope->where('leader_id', $user->id);
        }
        $budget = DB::table('engineering_official_budgets as b')
            ->join('engineering_funding_years as y', 'y.id', 'b.funding_year_id')
            ->where('y.year', $year)->where('b.active', true)->where('b.status', 'approved')
            ->selectRaw('b.project_id, SUM(b.amount) as budget')->groupBy('b.project_id');

        // The recorded quantity references the historical RAB version, even after revision.
        // External coverage stays unknown while integration is deferred.
        $recorded = DB::table('engineering_external_spp_items as i')
            ->join('engineering_external_spps as s', 's.id', 'i.spp_id')
            ->join('engineering_material_items as item', 'item.id', 'i.item_id')
            ->join('engineering_material_rabs as rab', 'rab.id', 'item.rab_id')
            ->join('engineering_material_versions as v', 'v.id', 'i.item_version_id')
            ->whereColumn('v.item_id', 'i.item_id')
            ->where('rab.year', $year)->where('s.status', '!=', 'cancelled')
            ->whereRaw("COALESCE(JSON_UNQUOTE(JSON_EXTRACT(i.snapshot, '$.external_record.active')), 'true') = 'true'")
            ->selectRaw('rab.project_id, SUM(i.quantity * COALESCE(v.estimate_price, 0)) as recorded_known, SUM(CASE WHEN v.estimate_price IS NULL THEN 1 ELSE 0 END) as recorded_unknown')
            ->groupBy('rab.project_id');

        $query = DB::table('engineering_projects as project')->whereIn('project.id', $scope->select('id'))
            ->leftJoinSub($budget, 'budget', 'budget.project_id', 'project.id')
            ->leftJoinSub($recorded, 'recorded', 'recorded.project_id', 'project.id')
            ->select(['project.id', 'project.name', 'project.work_status as status'])
            ->selectRaw('COALESCE(project.code, project.temporary_number) as code, COALESCE(budget.budget,0) as budget, COALESCE(recorded.recorded_known,0) as recorded_known, COALESCE(recorded.recorded_unknown,0) as recorded_unknown');

        if (! Schema::hasTable(ManualProcurement::ORDERS)) {
            return $query->selectRaw('NULL AS manual_actual');
        }
        $actual = DB::table(ManualProcurement::ORDERS)->where('status', 'approved')
            ->where('ordered_on', '>=', $year.'-01-01')->where('ordered_on', '<', ($year + 1).'-01-01')
            ->selectRaw('project_id, SUM(total_idr) AS amount')->groupBy('project_id');

        return $query->leftJoinSub($actual, 'manual', 'manual.project_id', 'project.id')->addSelect('manual.amount as manual_actual');
    }

    private static function unknownMetrics(): array
    {
        return ['actual_idr' => null, 'available_idr' => null, 'pending_known_idr' => null, 'pending_unknown_items' => null,
            'forecast_idr' => null, 'forecast_available_idr' => null, 'utilization_percent' => null, 'integration' => self::integration()];
    }

    public static function row(object $row): array
    {
        return ['project_id' => (string) $row->id, 'code' => $row->code, 'name' => $row->name, 'status' => $row->status,
            'budget_idr' => (string) D::of((string) $row->budget)->toScale(2),
            'recorded_spp_known_idr' => (string) D::of((string) $row->recorded_known)->toScale(2, R::HalfUp),
            'recorded_spp_unknown_items' => (int) $row->recorded_unknown,
            'actual_idr' => $row->manual_actual === null ? null : BudgetAmounts::value($row->manual_actual),
            'overbudget' => null, 'early_warning' => null] + self::unknownMetrics();
    }

    public static function summary(User $user, int $year): array
    {
        $budget = D::zero()->toScale(2);
        $known = D::zero()->toScale(2);
        $actual = null;
        $unknown = 0;
        $projects = 0;
        foreach (self::query($user, $year)->orderBy('project.id')->cursor() as $record) {
            $row = self::row($record);
            $budget = $budget->plus($row['budget_idr']);
            $known = $known->plus($row['recorded_spp_known_idr']);
            if ($row['actual_idr'] !== null) {
                $actual = ($actual ?? D::zero())->plus($row['actual_idr']);
            }
            $unknown += $row['recorded_spp_unknown_items'];
            $projects++;
        }
        $company = Access::monitorsBusiness($user) || $user->hasRole('engineering_manager');
        $yearRow = ($company || $user->hasRole('engineering_analyst'))
            ? DB::table('engineering_funding_years')->where('year', $year)->first() : null;
        $cap = $yearRow?->cap_amount === null ? null : D::of($yearRow->cap_amount)->toScale(2);
        // Annual cap accounting still reserves both historical and official allocations.
        $capAllocated = $company && $yearRow ? D::of((string) DB::table('engineering_budget_allocations')->where('funding_year_id', $yearRow->id)->sum('amount'))
            ->plus((string) DB::table('engineering_official_budgets')->where('funding_year_id', $yearRow->id)->where('active', true)->sum('amount'))->toScale(2) : null;

        return ['fiscal_year' => $year, 'currency' => 'IDR', 'scope' => ($company || $user->hasRole('engineering_analyst')) ? 'company' : 'assigned_projects', 'projects' => $projects,
            'budget_idr' => (string) $budget, 'recorded_spp_known_idr' => (string) $known, 'recorded_spp_unknown_items' => $unknown,
            'actual_idr' => $actual === null ? null : (string) $actual,
            'overbudget_projects' => null, 'early_warning_projects' => null,
            'cap_idr' => $cap === null ? null : (string) $cap, 'cap_allocated_idr' => $capAllocated === null ? null : (string) $capAllocated,
            'unallocated_cap_idr' => $cap === null || $capAllocated === null ? null : (string) $cap->minus($capAllocated),
            'cap_available_idr' => null, 'generated_at' => now()->utc()->toISOString()] + self::unknownMetrics();
    }
}
