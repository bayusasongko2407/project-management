<?php

namespace App\Engineering;

use App\Models\EngineeringPunchItem;
use App\Models\EngineeringTestingRecord;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class TestingWorkflow
{
    public function record(User $user, array $input): EngineeringTestingRecord
    {
        Access::require($user, 'testing.record');
        $project = TestingAccess::projects($user)->lockForUpdate()->findOrFail($input['project_id']);
        TestingAccess::record($user, $project);
        $record = new EngineeringTestingRecord(Arr::only($input, ['title', 'tested_on', 'result', 'outcome']));
        $record->project_id = $project->id;
        $record->recorded_by = $user->id;
        $record->criteria = $project->acceptance_criteria;
        $record->status = 'recorded';
        $latest = $this->latestUat((int) $project->id);
        $record->retest_for_uat_number = $latest?->uat_status === 'failed' ? $latest->uat_number : null;
        $record->version = 1;
        $record->save();
        $this->audit($user, $record, 'record_technical_test');

        return $record;
    }

    public function verify(User $user, int $id, array $input): EngineeringTestingRecord
    {
        Access::require($user, 'testing.verify');
        [$project, $record] = TestingAccess::lockRecord($user, $id);
        TestingAccess::lead($user, $project, 'testing.verify');
        abort_if((int) $record->recorded_by === (int) $user->id, 403, 'Pencatat tidak dapat meninjau hasil uji sendiri.');
        WorkPlan::version($record, $input['version']);
        abort_unless($record->status === 'recorded', 409, 'Catatan uji sudah selesai ditinjau.');
        $verified = $input['decision'] === 'verify';
        if ($verified) {
            $record->proof_id = TestingAccess::proof('testing_record_id', $id, $input['document_id'])->id;
        }
        $record->status = $verified ? 'verified' : 'rejected';
        $record->reviewed_by = $user->id;
        $record->reviewed_at = now();
        $record->review_reason = $input['reason'] ?? null;
        $record->version++;
        $record->save();
        $this->audit($user, $record, $verified ? 'verify_technical_test' : 'reject_technical_test');

        return $record;
    }

    public function submitUat(User $user, int $id, array $input): EngineeringTestingRecord
    {
        Access::require($user, 'testing.verify');
        [$project, $record] = TestingAccess::lockRecord($user, $id);
        TestingAccess::lead($user, $project, 'testing.verify');
        abort_if((int) $project->client_id === (int) $user->id, 403, 'Ajukan UAT kepada Client proyek.');
        WorkPlan::version($record, $input['version']);
        abort_unless($record->status === 'verified' && $record->outcome === 'passed' && $record->uat_status === null,
            409, 'UAT membutuhkan hasil uji lulus yang terverifikasi dan belum diajukan.');
        $latest = $this->latestUat((int) $project->id);
        abort_if($latest?->uat_status === 'submitted', 409, 'Proyek masih memiliki UAT yang menunggu keputusan Client.');
        if ($latest?->uat_status === 'failed') {
            $failedOn = Carbon::parse($latest->uat_decided_at)->setTimezone('Asia/Jakarta')->toDateString();
            abort_unless((int) $record->retest_for_uat_number === $latest->uat_number && $record->tested_on >= $failedOn,
                409, 'Catat dan verifikasi uji ulang setelah keputusan UAT gagal.');
            $critical = EngineeringPunchItem::query()->where('project_id', $project->id)->where('severity', 'critical')
                ->where('status', '!=', 'resolved')->lockForUpdate()->first(['id']);
            abort_if($critical, 409, 'Selesaikan dan verifikasi temuan kritis sebelum mengajukan UAT ulang.');
        }

        $record->uat_number = ($latest?->uat_number ?? 0) + 1;
        $record->uat_status = 'submitted';
        $record->uat_summary = $input['summary'];
        $record->uat_client_id = $project->client_id;
        $record->uat_submitted_by = $user->id;
        $record->uat_submitted_at = now();
        $record->version++;
        $record->save();
        $this->audit($user, $record, 'submit_project_uat');

        return $record;
    }

    public function decideUat(User $user, int $id, array $input): EngineeringTestingRecord
    {
        $projects = TestingAccess::clientProjects($user);
        $visible = EngineeringTestingRecord::query()->whereIn('project_id', (clone $projects)->select('id'))
            ->where('uat_client_id', $user->id)->whereNotNull('uat_number')->findOrFail($id, ['project_id']);
        $project = $projects->lockForUpdate()->findOrFail($visible->project_id);
        TestingAccess::openForTesting($project);
        $record = EngineeringTestingRecord::query()->where('project_id', $project->id)->where('uat_client_id', $user->id)
            ->lockForUpdate()->findOrFail($id);
        abort_if(in_array((int) $user->id, [(int) $record->recorded_by, (int) $record->reviewed_by, (int) $record->uat_submitted_by], true),
            403, 'Keputusan UAT membutuhkan Client yang independen dari pencatatan dan peninjauan uji.');
        WorkPlan::version($record, $input['version']);
        abort_unless($record->uat_status === 'submitted', 409, 'Keputusan UAT sudah tercatat.');

        $passed = $input['decision'] === 'pass';
        $record->uat_status = $passed ? 'passed' : 'failed';
        $record->uat_reason = $input['reason'] ?? null;
        $record->uat_decided_at = now();
        $record->version++;
        $record->save();
        if (! $passed) {
            DB::table('engineering_punch_items')->insert(array_map(fn (array $finding) => [
                'project_id' => $project->id, 'testing_record_id' => $record->id, 'recorded_by' => $user->id,
                'description' => $finding['description'], 'severity' => $finding['severity'],
                'status' => 'open', 'version' => 1, 'created_at' => now(), 'updated_at' => now(),
            ], $input['findings']));
        }
        $this->audit($user, $record, $passed ? 'pass_project_uat' : 'fail_project_uat');

        return $record;
    }

    private function latestUat(int $projectId): ?EngineeringTestingRecord
    {
        return EngineeringTestingRecord::query()->where('project_id', $projectId)->whereNotNull('uat_number')
            ->orderByDesc('uat_number')->lockForUpdate()->first(['uat_number', 'uat_status', 'uat_decided_at']);
    }

    private function audit(User $user, EngineeringTestingRecord $record, string $action): void
    {
        Audit::record($user->id, $action, 'project', $record->project_id, [
            'testing_record_id' => $record->id, 'version' => $record->version,
        ]);
        WorkflowNotifications::record($record->project_id, $record->id, $record->version, $user->id, $action);
    }
}
