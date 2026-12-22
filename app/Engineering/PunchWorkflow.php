<?php

namespace App\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringPunchItem;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PunchWorkflow
{
    public function record(User $user, array $input): EngineeringPunchItem
    {
        Access::require($user, 'punch_list.manage');
        [$project, $record] = TestingAccess::lockRecord($user, (int) $input['testing_record_id']);
        TestingAccess::lead($user, $project, 'punch_list.manage');
        $this->validateMember($project, (int) $input['assignee_id']);
        $item = new EngineeringPunchItem(Arr::only($input, ['severity', 'description', 'assignee_id', 'due_on']));
        $item->project_id = $project->id;
        $item->testing_record_id = $record->id;
        $item->recorded_by = $user->id;
        $item->status = 'open';
        $item->version = 1;
        $item->save();
        $this->audit($user, $item, 'record_punch_item');

        return $item;
    }

    public function assign(User $user, int $id, array $input): EngineeringPunchItem
    {
        Access::require($user, 'punch_list.manage');
        [$project, $item] = TestingAccess::lockPunch($user, $id);
        if (ProjectCloseout::punchAllowed((int) $project->id, (int) $item->id)) {
            Access::require($user, 'punch_list.manage');
            abort_unless(TestingAccess::assignedLeader($user, $project), 403);
        } else {
            TestingAccess::lead($user, $project, 'punch_list.manage');
        }
        WorkPlan::version($item, $input['version']);
        abort_unless($item->status === 'open', 409, 'Penugasan tersedia pada temuan yang terbuka.');
        $this->validateMember($project, (int) $input['assignee_id']);
        if (ProjectCloseout::punchAllowed((int) $project->id, (int) $item->id)) {
            abort(409, 'Gunakan penggantian PIC/tenggat pada kewajiban penutupan oleh Manager.');
        }
        $item->assignee_id = $input['assignee_id'];
        $item->due_on = $input['due_on'];
        $item->version++;
        $item->save();
        $this->audit($user, $item, 'assign_punch_item');

        return $item;
    }

    public function resolve(User $user, int $id, array $input): EngineeringPunchItem
    {
        Access::require($user, 'punch_list.resolve');
        [$project, $item] = TestingAccess::lockPunch($user, $id);
        TestingAccess::resolve($user, $project, $item);
        WorkPlan::version($item, $input['version']);
        $proof = TestingAccess::proof('punch_item_id', $id, $input['document_id']);
        if ((int) $proof->uploaded_by !== (int) $user->id
            || DB::table('engineering_punch_repairs')->where('punch_item_id', $id)->where('document_id', $proof->id)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['document_id' => 'Unggah dan pilih bukti baru untuk pengajuan perbaikan ini.']);
        }

        DB::table('engineering_punch_repairs')->insert([
            'punch_item_id' => $id, 'submitted_by' => $user->id, 'document_id' => $proof->id,
            'status' => 'pending_review', 'note' => $input['note'], 'submitted_at' => now(),
        ]);
        $item->status = 'pending_review';
        $item->version++;
        $item->save();
        $this->audit($user, $item, 'submit_punch_repair');

        return $item;
    }

    public function review(User $user, int $id, array $input): EngineeringPunchItem
    {
        Access::require($user, 'punch_list.manage');
        [$project, $item] = TestingAccess::lockPunch($user, $id);
        if (ProjectCloseout::punchAllowed((int) $project->id, (int) $item->id)) {
            Access::require($user, 'punch_list.manage');
            abort_unless(TestingAccess::assignedLeader($user, $project), 403);
        } else {
            TestingAccess::lead($user, $project, 'punch_list.manage');
        }
        WorkPlan::version($item, $input['version']);
        abort_unless($item->status === 'pending_review', 409, 'Temuan tidak menunggu verifikasi perbaikan.');
        $repair = DB::table('engineering_punch_repairs')->where('punch_item_id', $id)->where('status', 'pending_review')
            ->lockForUpdate()->first();
        abort_unless($repair, 409, 'Pengajuan perbaikan tidak tersedia.');
        abort_if((int) $repair->submitted_by === (int) $user->id, 403, 'Pengaju tidak dapat memverifikasi perbaikan sendiri.');

        $verified = $input['decision'] === 'verify';
        DB::table('engineering_punch_repairs')->where('id', $repair->id)->update([
            'status' => $verified ? 'verified' : 'rejected', 'reviewed_by' => $user->id,
            'reviewed_at' => now(), 'review_reason' => $input['reason'] ?? null,
        ]);
        $item->status = $verified ? 'resolved' : 'open';
        $item->version++;
        $item->save();
        $this->audit($user, $item, $verified ? 'verify_punch_repair' : 'reject_punch_repair');

        return $item;
    }

    private function validateMember(EngineeringProject $project, int $id): void
    {
        $member = User::query()->where('active', true)->find($id);
        if (! $member || ! $member->can('punch_list.resolve') || ! PlanningAccess::member($member, $project, true)) {
            throw ValidationException::withMessages(['assignee_id' => 'Pilih Member aktif yang ditugaskan pada proyek ini.']);
        }
    }

    private function audit(User $user, EngineeringPunchItem $item, string $action): void
    {
        Audit::record($user->id, $action, 'project', $item->project_id, [
            'punch_item_id' => $item->id, 'version' => $item->version,
        ]);
        WorkflowNotifications::record($item->project_id, $item->id, $item->version, $user->id, $action);
    }
}
