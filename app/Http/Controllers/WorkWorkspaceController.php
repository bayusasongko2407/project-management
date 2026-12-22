<?php

namespace App\Http\Controllers;

use App\Engineering\Access;
use App\Engineering\ApprovalInbox;
use App\Engineering\WorkManagement;
use App\Engineering\WorkScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

final class WorkWorkspaceController
{
    public function __invoke(Request $r, string $module = 'overview', ?string $record = null)
    {
        $u = $r->user();
        abort_unless($u->active && app()->environment(['local', 'testing']), 403);
        if ($u->hasRole('client')) {
            abort_unless(in_array($module, ['overview', 'ope', 'notices', 'approvals'], true), 403);
        }
        if ($module === 'approvals') {
            abort_unless($record === null, 404);
            abort_unless(ApprovalInbox::canView($u), 403);
        }
        if (in_array($module, ['rab', 'po', 'receipts', 'assets', 'spp'], true)) {
            abort_unless($record === null, 404);
            $permission = match ($module) {
                'rab' => 'rab.view',
                'spp' => 'spp.view',
                'assets' => 'assets.view',
                default => 'po.view',
            };
            abort_unless(Access::canRead($u, $permission) || ($module === 'receipts' && $u->can('receipts.record')), 403);
            $filter = $r->validate(['project' => 'nullable|integer|min:1', 'year' => 'nullable|integer|min:2000|max:2200']);
            if (isset($filter['project'])) {
                WorkScope::readRecord($u, 'project', (int) $filter['project']);
            }
            if ($module !== 'spp') {
                $projects = WorkScope::readQuery($u, 'project')->orderBy('name')->get(['id', 'name', 'budget_year']);

                return Inertia::render('engineering/work', ['module' => $module, 'sppProjects' => $projects]);
            }
        }
        if ($module === 'spp') {
            $projects = WorkScope::readQuery($u, 'project')->orderBy('name')->get(['id', 'name', 'budget_year', 'leader_id']);
            $docs = DB::table('engineering_external_spps as s')->whereIn('project_id', $projects->pluck('id'))
                ->when(isset($filter['project']), fn ($q) => $q->where('s.project_id', $filter['project']))
                ->when(isset($filter['year']), fn ($q) => $q->whereExists(fn ($rows) => $rows
                    ->selectRaw('1')->from('engineering_external_spp_items as line')
                    ->join('engineering_material_items as item', 'item.id', '=', 'line.item_id')
                    ->join('engineering_material_rabs as rab', 'rab.id', '=', 'item.rab_id')
                    ->whereColumn('line.spp_id', 's.id')->whereColumn('rab.project_id', 's.project_id')
                    ->where('rab.year', $filter['year'])))
                ->select('s.id', 's.project_id', 's.number', 's.status', 's.document_date')
                ->orderByDesc('s.id')->simplePaginate(30)->withQueryString();
            $sources = DB::table('engineering_external_spp_items as l')
                ->join('engineering_material_items as i', 'i.id', '=', 'l.item_id')
                ->join('engineering_material_rabs as r', 'r.id', '=', 'i.rab_id')
                ->whereIn('l.spp_id', $docs->pluck('id'))->whereIn('r.project_id', $projects->pluck('id'))
                ->whereRaw("COALESCE(CAST(JSON_EXTRACT(l.snapshot, '$.external_record.active') AS CHAR), 'true') IN ('true', '1')")
                ->distinct()->get(['l.spp_id', 'r.project_id', 'r.year'])->groupBy('spp_id');
            $leaders = DB::table('users')->whereIn('id', $projects->pluck('leader_id')->filter()->unique())->pluck('name', 'id');
            $projectsById = $projects->keyBy('id');
            foreach ($docs as $doc) {
                $doc->leader_name = $leaders->get($projectsById->get($doc->project_id)?->leader_id);
                $rows = $sources->get($doc->id, collect());
                $doc->year = $rows->firstWhere('project_id', $doc->project_id)?->year ?? $projectsById->get($doc->project_id)?->budget_year;
                $doc->project_ids = $rows->pluck('project_id');
            }

            return Inertia::render('engineering/work', ['module' => $module, 'sppRegister' => $docs, 'sppProjects' => $projects]);
        }
        if ($module === 'budget') {
            Access::requireRead($u, 'budget.view');
            Access::requireRead($u, 'projects.view');
            if ($record !== null) {
                abort_unless(ctype_digit($record), 404);
                WorkScope::readRecord($u, 'project', (int) $record);
            }
        }
        if ($module === 'configuration') {
            Access::administer($u, 'settings.manage');
        }
        if ($module === 'reports') {
            abort_unless($record === null, 404);
            Access::requireRead($u, 'reports.view');
        }
        if ($module === 'audit') {
            abort_unless($record === null, 404);
            abort_unless(Access::canAdminister($u, 'audit.system.view') || Access::canRead($u, 'audit.business.view'), 403);
        }
        if ($module === 'accounts') {
            Access::administer($u, 'users.manage');
        }
        if (in_array($module, ['ope', 'project'], true)) {
            if ($record === 'create') {
                if ($module === 'ope') {
                    Access::require($u, 'ope.create');
                } else {
                    abort_unless(WorkManagement::canCreateProject($u), 403);
                }
            } elseif ($record !== null) {
                WorkScope::readRecord($u, $module, (int) $record);
            } else {
                Access::requireRead($u, $module === 'ope' ? ($u->hasRole('client') ? 'ope.view_own' : 'ope.view_assigned') : 'projects.view');
            }
        }

        return Inertia::render('engineering/work', ['module' => $module, 'record' => $record]);
    }
}
