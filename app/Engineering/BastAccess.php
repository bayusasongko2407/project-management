<?php

namespace App\Engineering;

use App\Models\EngineeringBastDocument;
use App\Models\EngineeringBastVersion;
use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class BastAccess
{
    public static function canReadDrafts(User $user): bool
    {
        return $user->active && $user->can('projects.view') && $user->can('bast.view')
            && $user->hasAnyRole(['engineering_manager', 'engineering_administration', 'project_leader', 'engineering_fixed_asset']);
    }

    public static function projects(User $user): Builder
    {
        abort_unless(self::canReadDrafts($user), 403);
        $projects = Access::internalProjects($user);
        if (! $user->hasRole('engineering_fixed_asset') || ! $user->can('assets.view')) {
            return $projects;
        }

        return EngineeringProject::query()->where(fn ($scope) => $scope
            ->whereIn('id', $projects->select('id'))->orWhereIn('id', AssetAccess::eligibleProjects($user)->select('id')));
    }

    public static function documents(User $user): Builder
    {
        return EngineeringBastDocument::query()->whereIn('engineering_bast_documents.project_id', self::projects($user)->select('id'));
    }

    public static function versions(User $user): Builder
    {
        return EngineeringBastVersion::query()->whereIn('bast_id', self::documents($user)->select('engineering_bast_documents.id'));
    }

    public static function lock(User $user, int $id): array
    {
        $visible = self::documents($user)->findOrFail($id, ['project_id']);
        $project = self::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        $document = EngineeringBastDocument::query()->where('project_id', $project->id)->lockForUpdate()->findOrFail($id);

        return [$project, $document];
    }

    public static function canPrepare(User $user): bool
    {
        return $user->hasRole('engineering_administration') && $user->can('bast.prepare');
    }

    public static function canLead(User $user, EngineeringProject $project, string $permission): bool
    {
        return TestingAccess::assignedLeader($user, $project) && $user->can($permission);
    }

    public static function lockDraftForUpload(User $user, int $versionId): EngineeringBastDocument
    {
        abort_unless(self::canPrepare($user), 403);
        $draft = self::versions($user)->findOrFail($versionId, ['id', 'bast_id', 'number']);
        [, $document] = self::lock($user, (int) $draft->bast_id);
        abort_unless($document->status === 'draft' && $document->current_draft_number === (int) $draft->number,
            409, 'Lampiran hanya dapat ditambah pada draf aktif.');

        return $document;
    }
}
