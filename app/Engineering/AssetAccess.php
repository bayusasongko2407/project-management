<?php

namespace App\Engineering;

use App\Models\EngineeringAsset;
use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

final class AssetAccess
{
    public static function projects(User $user, bool $read = false): Builder
    {
        if ($read && Access::monitorsBusiness($user)) {
            return EngineeringProject::query()->whereIn('id', WorkScope::readQuery($user, 'project')->select('id'));
        }

        Access::require($user, 'assets.view');
        Access::require($user, 'projects.view');

        $internal = Access::internalProjects($user);
        if (! $user->hasRole('engineering_fixed_asset')) {
            // Read-only core asset visibility follows the new Project scope and the assets.view grant.
            return $read && Organization::available()
                ? EngineeringProject::query()->where(fn (Builder $scope) => $scope
                    ->whereIn('id', $internal->select('id'))
                    ->orWhereIn('id', WorkScope::readQuery($user, 'project')->select('id')))
                : $internal;
        }

        if (Organization::available()) {
            return Access::projects($user, $read);
        }

        return EngineeringProject::query()->where(fn (Builder $scope) => $scope
            ->whereIn('id', $internal->select('id'))->orWhereIn('id', self::applicableProjects()));
    }

    public static function eligibleProjects(User $user, bool $read = false): Builder
    {
        return self::projects($user, $read)->whereIn('id', self::applicableProjects());
    }

    private static function applicableProjects(): QueryBuilder
    {
        return DB::table('engineering_asset_impacts')->where('status', 'applicable')->select('project_id');
    }

    public static function assets(User $user, bool $read = false): Builder
    {
        return EngineeringAsset::query()->whereIn('engineering_assets.project_id', self::projects($user, $read)->select('id'));
    }

    public static function locked(User $user, int $id): EngineeringAsset
    {
        $visible = self::assets($user)->findOrFail($id, ['id', 'project_id']);
        $project = self::lockEligibleProject($user, (int) $visible->project_id);

        return EngineeringAsset::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);
    }

    public static function lockEligibleProject(User $user, int $id): EngineeringProject
    {
        $project = self::eligibleProjects($user)->lockForUpdate()->findOrFail($id, ['id', 'status']);
        abort_if(in_array($project->status, ['closed', 'cancelled'], true), 409, 'Register teknis proyek sudah ditutup.');
        $impact = DB::table('engineering_asset_impacts')->where('project_id', $id)->lockForUpdate()->first(['status']);
        abort_unless($impact?->status === 'applicable', 404);

        return $project;
    }

    public static function canAssess(User $user, EngineeringProject $project): bool
    {
        return $user->hasAnyRole(['project_leader', 'engineering_manager']) && $user->can('projects.plan') && (int) $project->leader_id === (int) $user->id;
    }

    public static function canVerify(User $user, EngineeringAsset $asset, bool $locking = false): bool
    {
        if ($asset->status !== 'identified' || (int) $asset->recorded_by === (int) $user->id
            || ! $user->hasRole('engineering_fixed_asset') || ! $user->can('assets.verify')) {
            return false;
        }

        $revisions = DB::table('engineering_asset_revisions')->where('asset_id', $asset->id)->where('recorded_by', $user->id);

        return $locking ? $revisions->lockForUpdate()->first(['id']) === null : ! $revisions->exists();
    }

    public static function requireOfficer(User $user, string $permission): void
    {
        Access::require($user, $permission);
        abort_unless($user->hasRole('engineering_fixed_asset'), 403);
    }

    public static function editable(EngineeringAsset $asset): void
    {
        abort_unless($asset->status === 'identified', 409, 'Aset terverifikasi sudah dikunci.');
    }
}
