<?php

namespace App\Engineering;

use App\Models\EngineeringTask;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class TaskNotifications
{
    public static function record(EngineeringTask $task, int $userId, string $event): void
    {
        DB::table('engineering_task_notices')->insert([
            'user_id' => $userId, 'task_id' => $task->id, 'task_version' => $task->version, 'event' => $event, 'created_at' => now(),
        ]);
    }

    public static function visible(User $user): Builder
    {
        Access::require($user, 'notifications.own');
        $query = DB::table('engineering_task_notices as notice')
            ->join('engineering_tasks as task', 'task.id', '=', 'notice.task_id')
            ->join('engineering_projects as project', 'project.id', '=', 'task.project_id')
            ->where('notice.user_id', $user->id);
        if (!$user->can('projects.view')) {
            return $query->whereRaw('1 = 0');
        }
        return $query->where(function (Builder $scope) use ($user): void {
            $scope->whereRaw('1 = 0');
            if ($user->hasRole('project_leader') && $user->can('tasks.verify')) {
                $scope->orWhere(fn ($leader) => $leader->where('project.leader_id', $user->id)->where('notice.event', 'reported'));
            }
            if ($user->hasRole('project_member') && $user->can('tasks.update_own')) {
                $scope->orWhere(fn ($member) => $member->where('task.assignee_id', $user->id)
                    ->where('notice.event', '!=', 'reported')
                    ->whereIn('project.id', DB::table('engineering_project_members')->where('user_id', $user->id)->select('project_id')));
            }
        });
    }
}
