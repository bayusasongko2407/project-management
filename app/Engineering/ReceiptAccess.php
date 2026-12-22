<?php

namespace App\Engineering;

use App\Models\EngineeringMaterialReceipt;
use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ReceiptAccess
{
    public static function canRead(User $user): bool
    {
        return $user->active && $user->can('projects.view') && $user->hasAnyPermission([
            'receipts.record', 'receipts.verify', 'receipts.documents', 'delivery.track',
        ]);
    }

    public static function canTrackDelivery(User $user): bool
    {
        return $user->active && $user->hasRole('engineering_analyst') && $user->can('projects.view') && $user->can('delivery.track');
    }

    public static function projects(User $user): Builder
    {
        abort_unless(self::canRead($user), 403);
        $projects = Access::projects($user);
        if (($user->hasRole('engineering_administration') && $user->can('receipts.documents'))
            || self::canTrackDelivery($user)) {
            return $projects;
        }

        return $projects->where(function (Builder $scope) use ($user): void {
            $scope->whereRaw('1 = 0');
            if ($user->hasRole('project_leader') && $user->can('receipts.verify')) {
                $scope->orWhere('leader_id', $user->id);
            }
            if ($user->hasRole('project_member') && $user->can('receipts.record')) {
                $scope->orWhereIn('id', DB::table('engineering_project_members')->where('user_id', $user->id)->select('project_id'));
            }
        });
    }

    public static function receipts(User $user): Builder
    {
        return EngineeringMaterialReceipt::query()->whereIn('engineering_material_receipts.project_id', self::projects($user)->select('id'));
    }

    public static function locked(User $user, int $id): array
    {
        $visible = self::receipts($user)->findOrFail($id, ['id', 'project_id']);
        $project = self::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        $receipt = EngineeringMaterialReceipt::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);

        return [$project, $receipt];
    }

    public static function record(User $user, EngineeringProject $project): void
    {
        Access::require($user, 'receipts.record');
        abort_unless(self::canRecord($user, $project, locking: true), 403);
    }

    public static function canRecord(User $user, EngineeringProject $project, bool $locking = false): bool
    {
        return $user->can('receipts.record') && PlanningAccess::member($user, $project, $locking);
    }

    public static function review(User $user, EngineeringProject $project, EngineeringMaterialReceipt $receipt): void
    {
        Access::leader($user, $project, 'receipts.verify');
        abort_unless($user->hasRole('project_leader') && (int) $receipt->recorded_by !== (int) $user->id, 403);
    }
}
