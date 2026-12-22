<?php

namespace App\Engineering;

use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class BudgetNotifications
{
    public static function record(int $projectId, int $revisionId, int $actorId, string $event, int $version): void
    {
        if (! in_array($event, ['submit', 'return', 'recommend', 'approve', 'reject'], true)) {
            return;
        }
        $project = EngineeringProject::query()->findOrFail($projectId);
        $users = User::query()->where('active', true)->where('id', '!=', $actorId);
        if ($event === 'submit') {
            $users->role('engineering_analyst');
        } else {
            $users->whereKey($project->leader_id);
        }
        foreach ($users->cursor() as $user) {
            if (! $user->can('notifications.own') || ! $user->can('budget.view') || ! $user->can('projects.view')
                || ! Access::projects($user)->whereKey($projectId)->exists() || ! PlanningAccess::internal($user, $project)) {
                continue;
            }
            if ($event === 'submit' && ! BudgetReview::canReview($user)) {
                continue;
            }
            if ($event !== 'submit' && ! $user->hasRole('project_leader')) {
                continue;
            }
            DB::table('engineering_budget_notices')->insert([
                'user_id' => $user->id, 'budget_revision_id' => $revisionId, 'budget_version' => $version,
                'event' => $event, 'created_at' => now(),
            ]);
        }
    }

    public static function visible(User $user): Builder
    {
        Access::require($user, 'notifications.own');
        $query = DB::table('engineering_budget_notices as notice')
            ->join('engineering_budget_revisions as revision', 'revision.id', '=', 'notice.budget_revision_id')
            ->join('engineering_projects as project', 'project.id', '=', 'revision.project_id')->where('notice.user_id', $user->id);
        if (! $user->can('budget.view') || ! $user->can('projects.view')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('project.id', Access::projects($user)->select('id'))
            ->where(function (Builder $scope) use ($user): void {
                $scope->whereRaw('1 = 0');
                if (BudgetReview::canReview($user)) {
                    $scope->orWhere(fn ($analyst) => $analyst->where('notice.event', 'submit')->where('revision.submitted_by', '!=', $user->id));
                }
                if ($user->hasRole('project_leader')) {
                    $scope->orWhere(fn ($leader) => $leader->where('project.leader_id', $user->id)->whereIn('notice.event', ['return', 'recommend', 'approve', 'reject']));
                }
            });
    }
}
