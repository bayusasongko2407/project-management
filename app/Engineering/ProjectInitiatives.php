<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ProjectInitiatives
{
    public const TABLE = 'engineering_project_initiatives';

    public static function available(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Skema inisiatif Project belum tersedia.');
    }

    public static function canDraft(User $user): bool
    {
        return $user->active && ! $user->hasRole('client')
            && $user->hasRole('project_leader') && $user->can('projects.create_draft');
    }

    public static function canManage(User $user): bool
    {
        return $user->active && ! $user->hasRole('client')
            && $user->hasRole('engineering_manager') && $user->can('projects.approve');
    }

    public static function visible(User $user): Builder
    {
        abort_unless(Access::monitorsBusiness($user) || self::canManage($user) || self::canDraft($user), 403);
        self::ready();

        return DB::table(self::TABLE)
            ->when(! Access::monitorsBusiness($user) && ! self::canManage($user), fn ($q) => $q->where('drafter_id', $user->id));
    }

    public static function linked(int $project): bool
    {
        return self::available() && DB::table(self::TABLE)->where('project_id', $project)->exists();
    }

    public static function resourceQuery(Builder $query): Builder
    {
        return DB::query()->fromSub($query, 'initiative')
            ->join('users as manager', 'manager.id', '=', 'initiative.manager_id')
            ->join('users as drafter', 'drafter.id', '=', 'initiative.drafter_id')
            ->select('initiative.*', 'manager.name as manager_name', 'drafter.name as drafter_name');
    }
}
