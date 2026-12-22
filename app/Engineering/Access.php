<?php

namespace App\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class Access
{
    public static function require(User $user, string $permission): void
    {
        abort_unless($user->active && $user->can($permission), 403, 'Akses ditolak.');
    }

    public static function monitorsBusiness(User $user): bool
    {
        return $user->active && $user->hasRole('administrator') && ! $user->hasRole('client');
    }

    public static function canRead(User $user, string $permission): bool
    {
        return self::monitorsBusiness($user) || ($user->active && $user->can($permission));
    }

    public static function requireRead(User $user, string $permission): void
    {
        abort_unless(self::canRead($user, $permission), 403, 'Akses ditolak.');
    }

    public static function canAdminister(User $user, string $permission): bool
    {
        return $user->active && $user->hasRole('administrator') && ! $user->hasRole('client') && $user->can($permission);
    }

    public static function administer(User $user, string $permission): void
    {
        abort_unless(self::canAdminister($user, $permission), 403, 'Akses Administrator diperlukan.');
    }

    public static function requests(User $user): Builder
    {
        self::require($user, 'requests.view');

        return EngineeringRequest::query()->where(function (Builder $query) use ($user) {
            $query->whereRaw('1 = 0');
            if ($user->hasAnyRole(['engineering_manager', 'engineering_administration', 'engineering_analyst'])) {
                $query->orWhere('status', '!=', 'draft');
            }
            if ($user->hasRole('client')) {
                $query->orWhere('requester_id', $user->id);
            }
            if ($user->hasRole('project_leader')) {
                $query->orWhere('leader_id', $user->id);
            }
        });
    }

    public static function projects(User $user, bool $read = false): Builder
    {
        abort_if($user->hasRole('client'), 403, 'Client tidak memiliki akses Project.');
        self::require($user, 'projects.view');
        $query = EngineeringProject::query();
        if ($user->hasRole('engineering_manager')) {
            return $query;
        }
        $targetReady = Organization::available();

        return $query->where(function (Builder $scope) use ($user, $targetReady, $read) {
            // Core access must use current assignment, never the old Project membership table.
            if ($targetReady) {
                $scope->whereIn('engineering_projects.id', ($read ? WorkScope::readQuery($user, 'project') : WorkScope::query($user, 'project'))->select('id'));
            }
            $legacy = function (Builder $rows) use ($user, $targetReady): void {
                if ($targetReady) {
                    $rows->whereNull('approval_status');
                }
                if ($user->hasAnyRole(['engineering_administration', 'engineering_analyst'])) {
                    return;
                }
                $rows->where(function (Builder $assigned) use ($user): void {
                    $assigned->where('leader_id', $user->id)->orWhereExists(function ($members) use ($user) {
                        $members->selectRaw('1')->from('engineering_project_members')->whereColumn('project_id', 'engineering_projects.id')->where('user_id', $user->id);
                    });
                });
            };
            if ($targetReady) {
                $scope->orWhere($legacy);
            } else {
                $scope->where($legacy);
            }
        });
    }

    public static function leader(User $user, EngineeringProject $project, string $permission): void
    {
        self::require($user, $permission);
        abort_unless((int) $project->leader_id === (int) $user->id, 403);
    }

    public static function canViewFullPurchaseOrders(User $user): bool
    {
        // Shared PO evidence requires company-wide Procurement access.
        return $user->active && $user->hasAnyRole(['engineering_analyst', 'engineering_manager']) && $user->can('po.view') && $user->can('projects.view');
    }

    public static function internalProjects(User $user): Builder
    {
        $projects = self::projects($user);
        if ($user->hasAnyRole(['engineering_manager', 'engineering_administration', 'engineering_analyst'])) {
            return $projects;
        }

        return $user->hasRole('project_leader')
            ? $projects->where('leader_id', $user->id)
            : ($user->hasRole('engineering_fixed_asset') && Organization::available() ? $projects->whereNotNull('approval_status') : $projects->whereRaw('1 = 0'));
    }
}
