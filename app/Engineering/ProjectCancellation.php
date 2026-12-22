<?php

namespace App\Engineering;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ProjectCancellation
{
    public static function review(object $project): ?array
    {
        if (! Schema::hasTable('engineering_material_events') || ! Schema::hasTable('engineering_project_revisions')) {
            return null;
        }

        $id = $project->id;
        $plan = DB::table('engineering_work_plans')->where('kind', 'project')->where('subject_id', $id)->first();
        $items = DB::table('engineering_material_items as i')->join('engineering_material_rabs as r', 'r.id', '=', 'i.rab_id')->where('r.project_id', $id);
        $budgets = DB::table('engineering_official_budgets')->where('project_id', $id);
        $spps = ExternalSpp::forProject($id);
        $impact = [
            'open_tasks' => $plan ? DB::table('engineering_plan_tasks')->where('plan_id', $plan->id)->where('active', true)->where('status', '!=', 'done')->count() : 0,
            'rab_items' => (clone $items)->count(),
            'spp_in_process' => $items->join('engineering_spp_processes as p', 'p.item_id', '=', 'i.id')->where('p.status', 'in_process')->count(),
            'active_allocations' => $budgets->where('active', true)->count(),
            'recorded_spp' => (clone $spps)->whereIn('status', ExternalSpp::OPEN_APPROVAL)->count(),
            'approved_spp' => $spps->where('status', 'approved')->count(),
        ];
        $pending = DB::table('engineering_project_revisions')->where('project_id', $id)->where('status', 'pending')->exists();

        return [
            'impact' => $impact,
            'pending_revision' => $pending,
            'review_hash' => hash('sha256', json_encode([$id, $project->version, $impact, $pending], JSON_THROW_ON_ERROR)),
        ];
    }
}
