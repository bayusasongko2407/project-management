<?php

namespace App\Engineering;

use App\Models\EngineeringRequest;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class RequestNotifications
{
    public static function record(EngineeringRequest $request, int $actorId, string $event): void
    {
        $permission = match ($event) {
            'submit' => 'requests.verify',
            'verify', 'resume' => 'requests.decide',
            'approve' => 'projects.register',
            default => null,
        };
        $query = User::query()->where('active', true)->where('id', '!=', $actorId)
            ->whereHas('roles.permissions', fn ($q) => $q->where('name', 'notifications.own'));
        foreach ($query->cursor() as $user) {
            if (!$user->can('requests.view') || !Access::requests($user)->whereKey($request->id)->exists()) {
                continue;
            }
            $owner = (int) $user->id === (int) $request->requester_id && in_array($event, ['return', 'approve', 'reject', 'hold', 'register'], true);
            $assigned = $event === 'assign' && (int) $request->leader_id === (int) $user->id && $user->hasRole('project_leader');
            if (!$owner && !$assigned && !($permission && $user->can($permission) && (int) $user->id !== (int) $request->requester_id)) {
                continue;
            }
            DB::table('engineering_request_notices')->insert([
                'user_id' => $user->id, 'request_id' => $request->id, 'request_version' => $request->version,
                'event' => $event, 'permission' => $owner || $assigned ? 'requests.view' : $permission, 'created_at' => now(),
            ]);
        }
    }

    public static function visible(User $user): Builder
    {
        Access::require($user, 'notifications.own');
        $query = DB::table('engineering_request_notices as notice')
            ->join('engineering_requests as request', 'request.id', '=', 'notice.request_id')->where('notice.user_id', $user->id);
        if (!$user->can('requests.view')) {
            return $query->whereRaw('1 = 0');
        }
        return $query->whereIn('request.id', Access::requests($user)->select('id'))
            ->whereIn('notice.permission', $user->getAllPermissions()->pluck('name'));
    }
}
