<?php

namespace App\Engineering;

use App\Models\EngineeringMaterialReceipt;
use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ReceiptNotifications
{
    public static function record(EngineeringMaterialReceipt $receipt, int $actorId, string $event): void
    {
        $project = EngineeringProject::query()->findOrFail($receipt->project_id);
        $recipientId = $event === 'submitted' ? $project->leader_id : $receipt->recorded_by;
        $user = User::query()->where('active', true)->where('id', '!=', $actorId)->find($recipientId);
        if (!$user || !$user->can('notifications.own') || !ReceiptAccess::canRead($user)
            || !ReceiptAccess::receipts($user)->whereKey($receipt->id)->exists()) {
            return;
        }
        $eligible = $event === 'submitted'
            ? $user->hasRole('project_leader') && $user->can('receipts.verify')
            : $user->hasRole('project_member') && $user->can('receipts.record') && PlanningAccess::member($user, $project);
        if (!$eligible) {
            return;
        }
        DB::table('engineering_receipt_notices')->insert([
            'user_id' => $user->id, 'receipt_id' => $receipt->id, 'receipt_version' => $receipt->version,
            'event' => $event, 'created_at' => now(),
        ]);
    }

    public static function visible(User $user): Builder
    {
        Access::require($user, 'notifications.own');
        $query = DB::table('engineering_receipt_notices as notice')
            ->join('engineering_material_receipts as receipt', 'receipt.id', '=', 'notice.receipt_id')
            ->join('engineering_projects as project', 'project.id', '=', 'receipt.project_id')->where('notice.user_id', $user->id);
        if (!ReceiptAccess::canRead($user)) {
            return $query->whereRaw('1 = 0');
        }
        return $query->whereIn('receipt.id', ReceiptAccess::receipts($user)->select('engineering_material_receipts.id'))
            ->where(function (Builder $scope) use ($user): void {
                $scope->whereRaw('1 = 0');
                if ($user->hasRole('project_leader') && $user->can('receipts.verify')) {
                    $scope->orWhere(fn ($leader) => $leader->where('notice.event', 'submitted')->where('project.leader_id', $user->id));
                }
                if ($user->hasRole('project_member') && $user->can('receipts.record')) {
                    $scope->orWhere(fn ($member) => $member->whereIn('notice.event', ['verified', 'rejected'])
                        ->where('receipt.recorded_by', $user->id)
                        ->whereIn('project.id', DB::table('engineering_project_members')->where('user_id', $user->id)->select('project_id')));
                }
            });
    }
}
