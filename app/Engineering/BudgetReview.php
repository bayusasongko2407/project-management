<?php

namespace App\Engineering;

use App\Models\EngineeringProject;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BudgetReview
{
    public static function revisions(): Builder
    {
        return DB::table('engineering_budget_revisions');
    }

    public static function canReview(User $user): bool
    {
        return $user->active && $user->hasRole('engineering_analyst') && $user->can('projects.view')
            && $user->can('budget.view') && $user->can('budget.review');
    }

    public static function queue(User $user): Builder
    {
        abort_unless(self::canReview($user), 403);

        return DB::table('engineering_budget_revisions as revision')
            ->where('revision.status', 'under_review')->whereNotNull('revision.submitted_at')
            ->where('revision.submitted_by', '!=', $user->id)
            ->whereIn('revision.project_id', Access::projects($user)->select('id'));
    }

    public static function project(User $user, int $id, bool $lock = false): EngineeringProject
    {
        Access::require($user, 'budget.view');
        $query = Access::projects($user);
        $project = ($lock ? $query->lockForUpdate() : $query)->findOrFail($id);
        abort_unless(PlanningAccess::internal($user, $project), 404);

        return $project;
    }

    public static function locked(User $user, int $id, int $version): array
    {
        $reference = self::revisions()->where('id', $id)
            ->whereIn('project_id', Access::projects($user)->select('id'))->first(['project_id']);
        abort_unless($reference, 404);
        $project = self::project($user, (int) $reference->project_id, true);
        $revision = self::revisions()->where('project_id', $project->id)->where('id', $id)->lockForUpdate()->first();
        abort_unless($revision, 404);
        abort_unless((int) $revision->version === $version, 409, 'Versi RAB berubah. Muat ulang sebelum melanjutkan.');

        return [$project, $revision];
    }

    public static function serialize(object $revision): array
    {
        return [
            'id' => (string) $revision->id, 'number' => (int) $revision->number,
            'status' => $revision->status, 'version' => (int) $revision->version,
            'based_on_revision_id' => $revision->based_on_revision_id === null ? null : (string) $revision->based_on_revision_id,
            'submitted_by' => $revision->submitted_by === null ? null : (string) $revision->submitted_by,
            'submitted_at' => $revision->submitted_at === null ? null : Carbon::parse($revision->submitted_at)->utc()->toISOString(),
            'created_by' => isset($revision->created_by) ? (string) $revision->created_by : null,
            'approved_by' => isset($revision->approved_by) ? (string) $revision->approved_by : null,
            'approved_at' => isset($revision->approved_at) ? Carbon::parse($revision->approved_at)->utc()->toISOString() : null,
            'approval_hash' => $revision->approval_hash ?? null,
        ];
    }

    public static function event(User $actor, int $projectId, int $revisionId, string $action, ?string $from, string $to, int $version, ?string $note = null): int
    {
        $eventId = DB::table('engineering_budget_review_events')->insertGetId([
            'actor_id' => $actor->id, 'budget_revision_id' => $revisionId, 'action' => $action,
            'from_status' => $from, 'to_status' => $to, 'version' => $version, 'note' => $note, 'created_at' => now(),
        ]);
        if ($action === 'recommend') {
            WorkflowNotifications::record($projectId, $revisionId, $version, $actor->id, 'recommend_budget');
        }
        BudgetNotifications::record($projectId, $revisionId, $actor->id, $action, $version);
        Audit::record($actor->id, $action.'_budget', 'project', $projectId, [
            'budget_revision_id' => $revisionId, 'version' => $version,
        ]);

        return (int) $eventId;
    }
}
