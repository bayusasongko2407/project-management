<?php

namespace App\Engineering;

use App\Models\EngineeringDocument;
use App\Models\EngineeringProject;
use App\Models\EngineeringPunchItem;
use App\Models\EngineeringTestingRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class TestingAccess
{
    private const INTERNAL_ROLES = ['engineering_manager', 'engineering_administration', 'engineering_analyst'];

    public static function canReadTechnical(User $user): bool
    {
        return $user->active && $user->can('projects.view')
            && ($user->hasAnyRole(self::INTERNAL_ROLES)
                || ($user->hasAnyRole(['project_leader', 'project_member']) && $user->can('testing.record')));
    }

    public static function projects(User $user): Builder
    {
        abort_unless(self::canReadTechnical($user), 403);
        $projects = Access::projects($user);
        if ($user->hasAnyRole(self::INTERNAL_ROLES)) {
            return $projects;
        }

        return $projects->where(function (Builder $scope) use ($user): void {
            $scope->whereRaw('1 = 0');
            if ($user->hasRole('project_leader')) {
                $scope->orWhere('leader_id', $user->id);
            }
            if ($user->hasRole('project_member')) {
                $scope->orWhereIn('id', DB::table('engineering_project_members')->where('user_id', $user->id)->select('project_id'));
            }
        });
    }

    public static function records(User $user): Builder
    {
        return EngineeringTestingRecord::query()->whereIn('engineering_testing_records.project_id', self::projects($user)->select('id'));
    }

    public static function punchItems(User $user): Builder
    {
        $query = EngineeringPunchItem::query()->whereIn('engineering_punch_items.project_id', self::projects($user)->select('id'));
        if ($user->hasAnyRole(self::INTERNAL_ROLES)) {
            return $query;
        }

        return $query->where(function (Builder $scope) use ($user): void {
            $scope->where('engineering_punch_items.assignee_id', $user->id);
            if ($user->hasRole('project_leader')) {
                $scope->orWhereIn('engineering_punch_items.project_id', EngineeringProject::query()->where('leader_id', $user->id)->select('id'));
            }
        });
    }

    public static function clientProjects(User $user): Builder
    {
        Access::require($user, 'uat.accept');
        abort_unless($user->hasRole('client'), 403);

        return Access::projects($user)->where('client_id', $user->id);
    }

    public static function lockRecord(User $user, int $id): array
    {
        $visible = self::records($user)->findOrFail($id, ['id', 'project_id']);
        $project = self::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        $record = EngineeringTestingRecord::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);

        return [$project, $record];
    }

    public static function lockPunch(User $user, int $id): array
    {
        $visible = self::punchItems($user)->findOrFail($id, ['id', 'project_id']);
        $project = self::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        $item = EngineeringPunchItem::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);

        return [$project, $item];
    }

    public static function openForTesting(EngineeringProject $project): void
    {
        abort_unless(in_array($project->status, ['planning', 'ready_to_execute', 'in_progress', 'testing', 'ready_for_handover'], true)
            && filled($project->acceptance_criteria), 409, 'Pengujian memerlukan scope dan kriteria penerimaan terkonfirmasi.');
    }

    public static function record(User $user, EngineeringProject $project): void
    {
        Access::require($user, 'testing.record');
        abort_unless(self::assignedLeader($user, $project) || PlanningAccess::member($user, $project, true), 403);
        self::openForTesting($project);
    }

    public static function assignedLeader(User $user, EngineeringProject $project): bool
    {
        return $user->hasRole('project_leader') && (int) $project->leader_id === (int) $user->id;
    }

    public static function lead(User $user, EngineeringProject $project, string $permission): void
    {
        Access::require($user, $permission);
        abort_unless(self::assignedLeader($user, $project), 403);
        self::openForTesting($project);
    }

    public static function proof(string $parentKey, int $parentId, int $id): EngineeringDocument
    {
        $document = EngineeringDocument::query()->where($parentKey, $parentId)->lockForUpdate()->find($id);
        if (! $document || ! Storage::disk('local')->exists($document->storagePath())) {
            throw ValidationException::withMessages(['document_id' => 'Pilih bukti privat dari catatan ini.']);
        }

        return $document;
    }

    public static function resolve(User $user, EngineeringProject $project, EngineeringPunchItem $item): void
    {
        Access::require($user, 'punch_list.resolve');
        abort_unless((int) $item->assignee_id === (int) $user->id && PlanningAccess::member($user, $project, true), 403);
        if (! ProjectCloseout::punchAllowed((int) $project->id, (int) $item->id)) {
            self::openForTesting($project);
        }
        abort_unless($item->status === 'open', 409, 'Temuan tidak dalam status perbaikan.');
    }
}
