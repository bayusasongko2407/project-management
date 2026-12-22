<?php

namespace App\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class PlanningAccess
{
    public static function internal(User $user, EngineeringProject $project): bool
    {
        return $user->hasAnyRole(['engineering_manager', 'engineering_administration', 'engineering_analyst'])
            || ($user->hasRole('project_leader') && (int) $project->leader_id === (int) $user->id);
    }

    public static function member(User $user, EngineeringProject $project, bool $locking = false): bool
    {
        if (! $user->hasRole('project_member')) {
            return false;
        }
        $membership = DB::table('engineering_project_members')
            ->where('project_id', $project->id)->where('user_id', $user->id);

        return $locking ? $membership->lockForUpdate()->first() !== null : $membership->exists();
    }

    public static function tasks(User $user): Builder
    {
        $projects = Access::projects($user);
        if ($user->hasAnyRole(['engineering_manager', 'engineering_administration', 'engineering_analyst'])) {
            return EngineeringTask::query()->whereIn('project_id', $projects->select('id'));
        }

        return EngineeringTask::query()->where(function (Builder $scope) use ($user, $projects): void {
            $scope->whereRaw('1 = 0');
            if ($user->hasRole('project_leader')) {
                $scope->orWhereIn('project_id', (clone $projects)->where('leader_id', $user->id)->select('id'));
            }
            if ($user->hasRole('project_member')) {
                $scope->orWhere(fn (Builder $member) => $member->where('assignee_id', $user->id)
                    ->whereIn('project_id', DB::table('engineering_project_members')->where('user_id', $user->id)->select('project_id')));
            }
        });
    }

    public static function editable(EngineeringProject $project): void
    {
        abort_unless(in_array($project->status, ['planning', 'ready_to_execute', 'in_progress'], true), 409, 'Perencanaan proyek belum terbuka untuk perubahan.');
    }

    public static function lead(User $user, EngineeringProject $project, string $permission): void
    {
        Access::leader($user, $project, $permission);
        self::editable($project);
    }

    public static function taskForUpdate(User $user, int $id): array
    {
        $visible = self::tasks($user)->findOrFail($id, ['id', 'project_id']);
        $project = Access::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        $task = self::tasks($user)->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);

        return [$project, $task];
    }

    public static function report(User $user, EngineeringProject $project, EngineeringTask $task): void
    {
        Access::require($user, 'tasks.update_own');
        abort_unless((int) $task->assignee_id === (int) $user->id && self::member($user, $project, true), 403);
        self::editable($project);
        abort_unless(in_array($task->status, ['todo', 'in_progress'], true), 409, 'Tugas sedang menunggu verifikasi atau sudah selesai.');
    }
}
