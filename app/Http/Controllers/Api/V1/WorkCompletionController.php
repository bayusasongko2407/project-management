<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\ProjectCloseout;
use App\Engineering\ProjectCompletion as C;
use App\Engineering\WorkScope;
use App\Models\EngineeringProject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class WorkCompletionController
{
    public function index(Request $r, int $project)
    {
        WorkScope::readRecord($r->user(), 'project', $project);
        $data = ['manager_consent' => C::MANAGER_CONSENT, 'required_obligations' => ProjectCloseout::evaluate(EngineeringProject::findOrFail($project))['deferrable'], 'tests' => DB::table('engineering_work_tests')->where('project_id', $project)->orderByDesc('id')->get(), 'findings' => DB::table('engineering_work_findings')->where('project_id', $project)->get(), 'handovers' => DB::table('engineering_work_handovers')->where('project_id', $project)->orderByDesc('id')->get(), 'closeouts' => DB::table('engineering_work_closeouts')->where('project_id', $project)->orderByDesc('id')->get()->map(function ($row) {
            $row->obligations = json_decode($row->obligations, true);

            return $row;
        }), 'followups' => DB::table('engineering_work_followups')->whereIn('closeout_id', DB::table('engineering_work_closeouts')->where('project_id', $project)->select('id'))->get()];
        if (! WorkScope::hasOperationalAccess($r->user(), 'project', $project)) {
            foreach (['tests', 'handovers', 'closeouts', 'followups'] as $category) {
                $data[$category]->each(function (object $record): void {
                    $record->document_id = null;
                    if (property_exists($record, 'manager_signature')) {
                        $record->manager_signed = filled($record->manager_signature);
                    }
                    unset($record->snapshot, $record->document_hash, $record->basis_hash, $record->manager_signature);
                });
            }
        }

        return response()->json(['data' => $data]);
    }

    public function test(Request $r, int $project)
    {
        $v = $r->validate(['type' => 'required|in:technical,external_uat', 'title' => 'required|string|max:200', 'criteria' => 'required|string|max:5000', 'result' => 'required|string|max:5000', 'external_party' => 'nullable|string|max:200', 'performed_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'document_id' => 'required|integer|min:1', 'passed' => 'required|boolean']);

        return response()->json(['data' => C::test($r->user(), $project, $v)], 201);
    }

    public function verifyTest(Request $r, int $project, int $test)
    {
        return response()->json(['data' => C::verifyTest($r->user(), $project, $test, $r->validate(['version' => 'required|integer|min:1', 'accept' => 'required|boolean', 'reason' => 'required|string|max:2000']))]);
    }

    public function finding(Request $r, int $project)
    {
        $v = $r->validate(['severity' => 'required|in:critical,minor', 'description' => 'required|string|max:5000', 'owner_id' => 'required|integer|min:1', 'due_on' => 'required|date_format:Y-m-d']);

        return response()->json(['data' => C::finding($r->user(), $project, $v)], 201);
    }

    public function resolveFinding(Request $r, int $project, int $finding)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'action' => 'required|in:resolve,verify', 'document_id' => 'required_if:action,resolve|integer|min:1', 'accept' => 'required_if:action,verify|boolean', 'reason' => 'required|string|max:5000']);

        return response()->json(['data' => C::resolveFinding($r->user(), $project, $finding, $v)]);
    }

    public function handover(Request $r, int $project)
    {
        $v = $r->validate(['document_id' => 'required|integer|min:1', 'manager_id' => 'required|integer|min:1', 'external_client' => 'required|string|max:200', 'signature_method' => 'sometimes|in:signed_pdf,manager_in_app', 'signed_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'acceptance' => 'required|in:full,conditional', 'asset_related' => 'required|boolean', 'reason' => 'required|string|max:5000']);

        return response()->json(['data' => C::handover($r->user(), $project, $v)], 201);
    }

    public function handoverAction(Request $r, int $project, int $handover)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'action' => 'required|in:verify,release,sign-manager,archive,acknowledge-assets', 'reason' => 'required|string|max:5000', 'password' => 'required_if:action,release,sign-manager|nullable|string|current_password', 'consent' => 'sometimes|boolean', 'manager_signed' => 'sometimes|boolean', 'client_signed' => 'sometimes|boolean', 'document_hash' => 'required_if:action,release,sign-manager,archive|string|size:64']);

        return response()->json(['data' => C::handoverAction($r->user(), $project, $handover, $v)]);
    }

    public function closeout(Request $r, int $project)
    {
        $v = $r->validate(['document_id' => 'required|integer|min:1', 'material_review' => 'required|string|max:10000', 'reason' => 'required|string|max:5000', 'obligations' => 'present|array|max:100', 'obligations.*.source_key' => 'nullable|string|max:100', 'obligations.*.kind' => 'required|in:documents,asset_administration,asset_value', 'obligations.*.owner_id' => 'required|integer|min:1', 'obligations.*.due_on' => 'required|date_format:Y-m-d|after_or_equal:'.now('Asia/Jakarta')->toDateString(), 'obligations.*.reason' => 'required|string|max:2000']);

        return response()->json(['data' => C::closeout($r->user(), $project, $v)], 201);
    }

    public function decideCloseout(Request $r, int $project, int $closeout)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'accept' => 'required|boolean', 'reason' => 'required|string|max:5000', 'known_material_complete' => 'required|boolean', 'ledger_reconciled' => 'required|boolean', 'password' => 'required|string|current_password']);

        return response()->json(['data' => C::decideCloseout($r->user(), $project, $closeout, $v)]);
    }

    public function followup(Request $r, int $project, int $closeout)
    {
        $v = $r->validate(['obligation_key' => 'required|string|max:80', 'document_id' => 'required|integer|min:1', 'note' => 'required|string|max:5000', 'action' => 'sometimes|in:note,submit_completion']);

        return response()->json(['data' => C::followup($r->user(), $project, $closeout, $v)], 201);
    }

    public function reviewFollowup(Request $r, int $project, int $closeout, int $followup)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'accept' => 'required|boolean', 'reason' => 'required|string|max:5000']);

        return response()->json(['data' => C::reviewFollowup($r->user(), $project, $closeout, $followup, $v)]);
    }
}
