<?php
namespace App\Policies;
use App\Engineering\Access;
use App\Models\{User,EngineeringProject};
final class EngineeringProjectPolicy
{
    public function view(User $user, EngineeringProject $project): bool {
        return $user->active && $user->can('projects.view') && Access::projects($user, read: true)->whereKey($project->id)->exists();
    }
    public function plan(User $user, EngineeringProject $project): bool {
        return $user->active && $user->can('projects.plan') && (int)$project->leader_id===(int)$user->id;
    }

    public function attachDocument(User $user, EngineeringProject $project): bool
    {
        return $user->active && $user->can('documents.manage')
            && ($user->hasRole('engineering_administration') || $this->plan($user, $project))
            && in_array($project->status, ['initiated', 'survey', 'planning'], true);
    }
}
