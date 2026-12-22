<?php
namespace App\Policies;
use App\Engineering\Access;
use App\Models\{User,EngineeringRequest};
final class EngineeringRequestPolicy
{
    public function view(User $user, EngineeringRequest $row): bool {
        return $user->active && $user->can('requests.view') && Access::requests($user)->whereKey($row->id)->exists();
    }
    public function update(User $user, EngineeringRequest $row): bool {
        return $user->active && $user->can('requests.create') && (int)$row->requester_id===(int)$user->id && in_array($row->status,['draft','revision_required'],true);
    }
}
