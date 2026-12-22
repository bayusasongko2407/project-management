<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class WorkScope
{
    public static function query(User $user, string $kind): Builder
    {
        return self::scopedQuery($user, $kind, false);
    }

    public static function readQuery(User $user, string $kind): Builder
    {
        return self::scopedQuery($user, $kind, true);
    }

    public static function readRecord(User $user, string $kind, int $id): object
    {
        return self::readQuery($user, $kind)->where('id', $id)->firstOrFail();
    }

    public static function hasOperationalAccess(User $user, string $kind, int $id): bool
    {
        $permission = $kind === 'ope'
            ? ($user->hasRole('client') ? 'ope.view_own' : 'ope.view_assigned')
            : 'projects.view';

        return $user->active && $user->can($permission)
            && ! ($kind === 'project' && $user->hasRole('client'))
            && self::query($user, $kind)->where('id', $id)->exists();
    }

    public static function hasTeamAccess(User $user, string $kind, int $id): bool
    {
        $permission = $kind === 'ope' ? 'ope.view_assigned' : 'projects.view';

        return $user->active && ! $user->hasRole('client') && $user->can($permission)
            && self::scopedQuery($user, $kind, false, false)->where('id', $id)->exists();
    }

    private static function scopedQuery(User $user, string $kind, bool $read, bool $functional = true): Builder
    {
        Organization::ready();
        abort_unless($user->active && in_array($kind, ['ope', 'project'], true), 403);
        $q = DB::table($kind === 'ope' ? 'engineering_opes' : 'engineering_projects');
        if ($kind === 'project') {
            $q->whereNotNull('approval_status');
        }
        if ($read && Access::monitorsBusiness($user)) {
            return $q;
        }
        if ($user->hasRole('client')) {
            Access::require($user, 'ope.view_own');
            abort_unless($kind === 'ope', 403);

            return $q->where('requester_id', $user->id);
        }
        Access::require($user, $kind === 'ope' ? 'ope.view_assigned' : 'projects.view');
        $creator = $kind === 'ope' ? 'requester_id' : 'created_by';
        if ($read || $user->hasRole('engineering_manager') || ($functional && $user->hasAnyRole(['engineering_administration', 'engineering_analyst']))) {
            return $q;
        }

        return $q->where(function (Builder $q) use ($user, $kind, $creator, $functional) {
            $q->where($creator, $user->id)->orWhere('leader_id', $user->id)
                ->orWhereIn('id', DB::table('engineering_work_members')->where('kind', $kind)->where('user_id', $user->id)->whereNull('revoked_at')->select('subject_id'));
            if ($functional && $kind === 'project' && $user->hasRole('engineering_fixed_asset') && Schema::hasTable('engineering_asset_impacts')) {
                $q->orWhereIn('id', DB::table('engineering_asset_impacts')->where('status', 'applicable')->select('project_id'));
            }
        });
    }

    public static function record(User $user, string $kind, int $id, bool $lock = false): object
    {
        $q = self::query($user, $kind)->where('id', $id);
        if ($lock) {
            $q->lockForUpdate();
        }

        return $q->firstOrFail();
    }

    public static function lead(User $user, object $work): void
    {
        abort_unless(! $user->hasRole('client') && (int) $work->leader_id === (int) $user->id, 403);
        abort_unless($work->approval_status === 'approved' && ! isset($work->postponed_at) && ! in_array($work->work_status, ['completed', 'cancelled'], true), 409, 'Pekerjaan belum disetujui atau sudah dikunci.');
    }

    public static function canAssign(User $user, string $kind, int $id, int $candidate): bool
    {
        $work = self::record($user, $kind, $id);
        $account = User::query()->where('active', true)->find($candidate);
        if (! $account || $account->hasRole('client') || ! $account->hasAnyRole(['engineering_manager', 'project_leader', 'project_member'])) {
            return false;
        }

        return (int) $work->leader_id === $candidate || DB::table('engineering_work_members')->where('kind', $kind)->where('subject_id', $id)->where('user_id', $candidate)->whereNull('revoked_at')->exists();
    }

    public static function version(object $row, int $version): void
    {
        abort_unless((int) $row->version === $version, 409, 'Versi data berubah. Muat ulang sebelum menyimpan.');
    }
}
