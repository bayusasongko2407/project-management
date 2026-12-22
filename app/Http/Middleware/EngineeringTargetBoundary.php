<?php

namespace App\Http\Middleware;

use App\Engineering\Organization;
use App\Engineering\WorkScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EngineeringTargetBoundary
{
    public static function enforce(Request $r): void
    {
        $path = $r->path();
        $visibility = $r->isMethodSafe() ? WorkScope::readRecord(...) : WorkScope::record(...);
        if (preg_match('~^api/v1/core/(ope|project)/(\d+)(/|$)~', $path, $match)) {
            $visibility($r->user(), $match[1], (int) $match[2]);
        }
        if (preg_match('~^api/v1/core/(materials|completion|procurement)/(\d+)(/|$)~', $path, $match)) {
            $visibility($r->user(), 'project', (int) $match[2]);
        }
        // D39: this source has no accepted integration adapter. No toggle can enable legacy manual input.
        if (preg_match('~^api/v1/(purchase-orders|material-receipts|delivery-schedules)(/|$)~', $path)
            || preg_match('~^api/v1/projects/\d+/delivery-allocations(/|$)~', $path)) {
            abort(503, 'Integrasi PO/Receipt Deferred dan Disabled. Gunakan pencatatan mandiri pada tab Material Project.');
        }
        // Core Project cost source and ledger reads cannot claim completeness before sync.
        if (Organization::available() && preg_match('~^api/v1/projects/(\d+)/(cost-summary|cost-entries|asset-cost-sources)$~', $path, $matches)
            && DB::table('engineering_projects')->where('id', $matches[1])->whereNotNull('approval_status')->exists()) {
            $visibility($r->user(), 'project', (int) $matches[1]);
            abort(503, 'Integrasi PO/Receipt Deferred dan Disabled. Gunakan laporan Budget resmi dengan status data belum sinkron.');
        }
        // D31: legacy request history is retained for internal read-only traceability.
        if (! $r->isMethodSafe() && (str_starts_with($path, 'api/v1/client-requests') || preg_match('~/projects/\d+/(confirm-scope|publish-progress)$~', $path))) {
            abort(410, 'Alur lama telah digantikan. Gunakan OPE dan Project independen.');
        }
        if ($r->user()->hasRole('client')) {
            $allowed = preg_match('~^api/v1/(me$|core/(ope(?:/|$)|options$|dashboard$|approvals$|notices(?:/|$)))~', $path);
            abort_unless($allowed, 403, 'Client hanya dapat mengakses OPE miliknya.');
        }
        if (! $r->isMethodSafe() && ! str_starts_with($path, 'api/v1/core/') && Organization::available()) {
            self::preventLegacyWrite($r, $path);
        }
    }

    private static function preventLegacyWrite(Request $request, string $path): void
    {
        $project = null;
        if (preg_match('~^api/v1/projects/(\d+)/(?!asset-impact$)~', $path, $match)) {
            $project = $match[1];
        } elseif (preg_match('~^api/v1/(tasks|spp|testing-records|punch-lists|bast)$~', $path)) {
            $project = $request->input('project_id');
        } elseif ($path === 'api/v1/files' && $request->input('subject_type') === 'project') {
            $project = $request->input('subject_id');
        } elseif (preg_match('~^api/v1/(tasks|spp|testing-records|punch-lists|bast|wbs|milestones|budgets|budget-lines|authority-delegations|closeouts)/(\d+)(?:/|$)~', $path, $match)) {
            $table = [
                'tasks' => 'engineering_tasks',
                'spp' => 'engineering_spps',
                'testing-records' => 'engineering_testing_records',
                'punch-lists' => 'engineering_punch_items',
                'bast' => 'engineering_bast_documents',
                'wbs' => 'engineering_wbs_nodes',
                'milestones' => 'engineering_milestones',
                'budgets' => 'engineering_budget_revisions',
                'budget-lines' => 'engineering_budget_lines',
                'authority-delegations' => 'engineering_authority_delegations',
                'closeouts' => 'engineering_project_closeouts',
            ][$match[1]];
            $project = DB::table($table)->where('id', $match[2])->value('project_id');
        }
        if ((is_int($project) || is_string($project) && ctype_digit($project))
            && DB::table('engineering_projects')->where('id', $project)->whereNotNull('approval_status')->exists()) {
            WorkScope::record($request->user(), 'project', (int) $project);
            abort(410, 'Gunakan alur Project di workspace /work.');
        }
    }
}
