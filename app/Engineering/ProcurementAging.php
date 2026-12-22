<?php

namespace App\Engineering;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ProcurementAging
{
    public static function canView(User $user): bool
    {
        return $user->active && $user->can('projects.view') && $user->can('spp.view')
            && $user->can('procurement.follow_up') && $user->can('reports.view');
    }

    public function query(User $user, CarbonInterface $cutoff, array $filter = []): Builder
    {
        abort_unless(self::canView($user), 403);
        $today = $cutoff->toDateString();
        $outstandingItems = SppFulfillment::outstandingItems()->select(DB::raw('COUNT(*)'));
        $source = SppAccess::outstanding($user)
            ->join('engineering_spp_handoffs as handoff', 'handoff.spp_id', '=', 'engineering_spps.id')
            ->join('engineering_projects as project', 'project.id', '=', 'engineering_spps.project_id')
            ->where('handoff.received_date', '<=', $today)
            ->when(isset($filter['project_id']), fn ($query) => $query->where('project.id', $filter['project_id']))
            ->when(isset($filter['received_from']), fn ($query) => $query->where('handoff.received_date', '>=', $filter['received_from']))
            ->when(isset($filter['received_through']), fn ($query) => $query->where('handoff.received_date', '<=', $filter['received_through']))
            ->select('engineering_spps.id', 'engineering_spps.number', 'project.id as project_id', 'project.name as project_name', 'handoff.received_date')
            ->selectSub($outstandingItems, 'outstanding_item_count')
            ->selectSub($this->nextFollowUp($today), 'next_follow_up_date');

        $query = DB::query()->fromSub($source, 'aging');

        return match ($filter['follow_up'] ?? null) {
            'due' => $query->where('next_follow_up_date', '<=', $today),
            'scheduled' => $query->where('next_follow_up_date', '>', $today),
            'unscheduled' => $query->whereNull('next_follow_up_date'),
            default => $query,
        };
    }

    public function row(object $row, CarbonInterface $cutoff): array
    {
        $received = CarbonImmutable::parse($row->received_date, 'Asia/Jakarta')->startOfDay();
        $next = $row->next_follow_up_date;

        return [
            'id' => (string) $row->id, 'number' => $row->number, 'project_id' => (string) $row->project_id,
            'project_name' => $row->project_name, 'received_date' => $row->received_date,
            'age_days' => (int) $received->diffInDays($cutoff->copy()->startOfDay()),
            'outstanding_item_count' => (int) $row->outstanding_item_count, 'next_follow_up_date' => $next,
            'follow_up_status' => $next === null ? 'unscheduled' : ($next <= $cutoff->toDateString() ? 'due' : 'scheduled'),
        ];
    }

    private function nextFollowUp(string $today): Builder
    {
        return DB::table('engineering_procurement_follow_ups as log')->selectRaw('MIN(log.next_follow_up_date)')
            ->whereColumn('log.spp_id', 'engineering_spps.id')->where('log.followed_up_on', '<=', $today)
            ->where(fn ($target) => $target->whereNull('log.spp_item_id')->orWhereExists(
                SppFulfillment::outstandingDemand()->selectRaw('1')->whereColumn('demand.id', 'log.spp_item_id')
                    ->whereColumn('demand.spp_id', 'log.spp_id')
            ))
            ->whereNotExists(function (Builder $newer) use ($today): void {
                $newer->selectRaw('1')->from('engineering_procurement_follow_ups as newer')
                    ->whereColumn('newer.spp_id', 'log.spp_id')->where('newer.followed_up_on', '<=', $today)
                    ->where(fn ($target) => $target->whereColumn('newer.spp_item_id', 'log.spp_item_id')
                        ->orWhere(fn ($whole) => $whole->whereNull('newer.spp_item_id')->whereNull('log.spp_item_id')))
                    ->where(fn ($date) => $date->whereColumn('newer.followed_up_on', '>', 'log.followed_up_on')
                        ->orWhere(fn ($same) => $same->whereColumn('newer.followed_up_on', 'log.followed_up_on')->whereColumn('newer.id', '>', 'log.id')));
            });
    }
}
