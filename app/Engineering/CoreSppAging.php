<?php

namespace App\Engineering;

use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class CoreSppAging
{
    public function query(User $user, CarbonInterface $cutoff, array $filter): Builder
    {
        abort_unless(! $user->hasRole('client') && (Access::monitorsBusiness($user) || ProcurementAging::canView($user)), 403);
        abort_if(isset($filter['follow_up']), 422, 'Status tindak lanjut Procurement belum tersedia untuk SPP eksternal.');
        abort_unless(Schema::hasTable('engineering_material_events') && Schema::hasTable('engineering_external_spps'), 503, 'Skema SPP eksternal belum tersedia.');
        $latest = DB::table('engineering_material_events')->where('entity', 'external_spp')->where('event', 'handoff')
            ->selectRaw('project_id, entity_id, MAX(id) as event_id')->groupBy('project_id', 'entity_id');
        $source = DB::table('engineering_external_spps as spp')
            ->joinSub($latest, 'latest', fn ($join) => $join->on('latest.project_id', 'spp.project_id')->on('latest.entity_id', 'spp.id'))
            ->join('engineering_material_events as handoff', 'handoff.id', 'latest.event_id')
            ->join('engineering_projects as project', 'project.id', 'spp.project_id')
            ->whereIn('spp.project_id', WorkScope::readQuery($user, 'project')->select('id'))
            ->where('spp.status', '!=', 'cancelled')
            ->select('spp.id', 'spp.number', 'spp.status', 'project.id as project_id', 'project.name as project_name')
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(handoff.snapshot, '$.handoff_date')) as received_date");

        return DB::query()->fromSub($source, 'aging')->where('received_date', '<=', $cutoff->toDateString())
            ->when(isset($filter['project_id']), fn ($q) => $q->where('project_id', $filter['project_id']))
            ->when(isset($filter['received_from']), fn ($q) => $q->where('received_date', '>=', $filter['received_from']))
            ->when(isset($filter['received_through']), fn ($q) => $q->where('received_date', '<=', $filter['received_through']));
    }

    public function row(object $row, CarbonInterface $cutoff): array
    {
        $date = CarbonImmutable::parse($row->received_date, 'Asia/Jakarta')->startOfDay();

        return ['id' => (string) $row->id, 'number' => $row->number, 'project_id' => (string) $row->project_id, 'project_name' => $row->project_name,
            'received_date' => $row->received_date, 'age_days' => (int) $date->diffInDays($cutoff->copy()->startOfDay()), 'spp_status' => $row->status,
            'outstanding_item_count' => null, 'next_follow_up_date' => null, 'follow_up_status' => null, 'integration' => FinancialDashboard::integration()];
    }
}
