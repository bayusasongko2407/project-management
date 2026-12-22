<?php

namespace App\Engineering;

use App\Models\EngineeringTestingRecord;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class RoleDashboard
{
    public function __construct(private ProcurementAging $procurement) {}

    public function summary(User $user, CarbonInterface $asOf): array
    {
        $requests = $user->can('requests.view') ? $this->statusCounts(Access::requests($user)) : [];
        $projects = $user->can('projects.view') ? $this->statusCounts(Access::projects($user)) : [];
        $metrics = $this->generalMetrics($user, $requests, $projects)
            + $this->projectWork($user)
            + $this->procurementMetrics($user, $asOf)
            + $this->handoverMetrics($user);

        return [
            'as_of' => $asOf->toDateString(),
            'generated_at' => $asOf->copy()->utc()->toISOString(),
            'metrics' => array_map(fn ($key, $value) => ['key' => $key, 'value' => $value], array_keys($metrics), array_values($metrics)),
            'financial_access' => FinancialDashboard::canRead($user),
            'financial_available' => FinancialDashboard::canRead($user) && FinancialDashboard::available(),
            'request_statuses' => $this->statusRows($requests),
            'project_statuses' => $this->statusRows($projects),
        ];
    }

    private function generalMetrics(User $user, array $requests, array $projects): array
    {
        $metrics = [];
        if ($user->can('requests.view')) {
            $metrics['requests'] = array_sum($requests);
            if ($user->can('requests.verify')) {
                $metrics['requests_to_verify'] = $requests['submitted'] ?? 0;
            }
            if ($user->can('requests.decide')) {
                $metrics['requests_to_decide'] = $requests['verified'] ?? 0;
            }
        }
        if ($user->can('projects.view')) {
            $metrics['projects'] = array_sum($projects);
        }
        if ($user->can('users.manage')) {
            $accounts = $this->statusCounts(User::query(), 'active');
            $metrics['accounts'] = array_sum($accounts);
            $metrics['inactive_accounts'] = $accounts[0] ?? 0;
        }

        return $metrics;
    }

    private function projectWork(User $user): array
    {
        $metrics = [];
        if ($user->can('projects.view') && ($user->can('tasks.manage') || $user->can('tasks.update_own'))) {
            $tasks = $this->statusCounts(PlanningAccess::tasks($user));
            $metrics['open_tasks'] = array_sum($tasks) - ($tasks['completed'] ?? 0);
            if ($user->can('tasks.verify')) {
                $metrics['tasks_to_verify'] = $tasks['pending_review'] ?? 0;
            }
        }
        if (TestingAccess::canReadTechnical($user) && ($user->can('punch_list.manage') || $user->can('punch_list.resolve'))) {
            $metrics['unresolved_findings'] = TestingAccess::punchItems($user)->where('status', '!=', 'resolved')->count();
        }
        if (ReceiptAccess::canRead($user) && $user->can('receipts.verify')) {
            $metrics['receipts_to_verify'] = ReceiptAccess::receipts($user)->where('status', 'pending_review')->count();
        }
        if (BudgetReview::canReview($user)) {
            $metrics['budgets_to_review'] = BudgetReview::queue($user)->count();
        }

        return $metrics;
    }

    private function procurementMetrics(User $user, CarbonInterface $asOf): array
    {
        $metrics = [];
        if ($user->can('projects.view') && $user->can('spp.view') && $user->can('spp.record')) {
            $metrics['spp_to_handoff'] = SppAccess::scope($user)->where('status', 'registered')->count();
        }
        if (ProcurementAging::canView($user)) {
            $totals = $this->procurement->query($user, $asOf)
                ->selectRaw('COUNT(*) as spp, COALESCE(SUM(outstanding_item_count), 0) as items')
                ->selectRaw('COALESCE(SUM(CASE WHEN next_follow_up_date <= ? THEN 1 ELSE 0 END), 0) as due', [$asOf->toDateString()])
                ->first();
            $metrics['outstanding_spp'] = (int) $totals->spp;
            $metrics['outstanding_spp_items'] = (int) $totals->items;
            $metrics['procurement_follow_up_due'] = (int) $totals->due;
        }
        if (ReceiptAccess::canTrackDelivery($user)) {
            $metrics['overdue_allocations'] = DeliveryQuantities::overdue(ReceiptAccess::projects($user), $asOf->toDateString())->count();
        }

        return $metrics;
    }

    private function handoverMetrics(User $user): array
    {
        $metrics = [];
        if ($user->can('projects.view') && $user->can('assets.view') && $user->hasRole('engineering_fixed_asset')) {
            $metrics['asset_projects'] = AssetAccess::eligibleProjects($user)->count();
            $metrics['assets_to_verify'] = AssetAccess::assets($user)->where('status', 'identified')->count();
        }
        if (BastAccess::canReadDrafts($user)) {
            $bast = $this->statusCounts(BastAccess::documents($user));
            if (BastAccess::canPrepare($user)) {
                $metrics['bast_to_prepare'] = ($bast['requested'] ?? 0) + ($bast['revision_required'] ?? 0);
            }
            if ($user->can('bast.verify')) {
                $metrics['bast_drafts'] = $bast['draft'] ?? 0;
            }
            if ($user->can('bast.release')) {
                $metrics['bast_technically_verified'] = $bast['leader_verified'] ?? 0;
            }
        }
        if ($user->can('projects.view') && $user->can('uat.accept') && $user->hasRole('client')) {
            $owned = TestingAccess::clientProjects($user)->select('id');
            $metrics['projects_with_published_progress'] = DB::table('engineering_progress_publications')
                ->whereIn('project_id', clone $owned)->distinct()->count('project_id');
            $metrics['uat_to_review'] = EngineeringTestingRecord::query()->whereIn('project_id', $owned)
                ->where('uat_client_id', $user->id)->where('uat_status', 'submitted')->count();
        }

        if (BastFinal::available() && BastFinal::canRead($user)) {
            $metrics['final_bast_pending'] = BastFinal::visible($user)->where('r.status', 'released')->count();
            $metrics['final_bast_archived'] = BastFinal::visible($user)->where('r.status', 'archived')->count();
        }
        if (ProjectCloseout::available() && $user->can('closeout.view')) {
            $closeouts = ProjectCloseout::visible($user);
            $metrics['closeouts_pending'] = (clone $closeouts)->where('status', 'submitted')->count();
            $obligations = DB::table('engineering_closeout_obligations')->whereIn('closeout_id', $closeouts->where('status', 'approved')->select('id'))->where('status', '!=', 'fulfilled');
            if (! $user->hasAnyRole(['engineering_manager', 'project_leader', 'engineering_analyst', 'engineering_administration', 'engineering_fixed_asset'])) {
                $obligations->where('owner_id', $user->id);
            }
            $metrics['closeout_obligations_open'] = (clone $obligations)->count();
            $metrics['closeout_obligations_overdue'] = $obligations->where('due_on', '<', now('Asia/Jakarta')->toDateString())->count();
        }

        return $metrics;
    }

    private function statusCounts(Builder $query, string $column = 'status'): array
    {
        return $query->toBase()->select($column)->selectRaw('COUNT(*) as total')->groupBy($column)
            ->orderBy($column)->pluck('total', $column)->map(fn ($count) => (int) $count)->all();
    }

    private function statusRows(array $counts): array
    {
        return array_map(fn ($status, $count) => ['status' => $status, 'count' => $count], array_keys($counts), array_values($counts));
    }
}
