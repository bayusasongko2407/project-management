<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ApprovalInbox
{
    public static function canView(User $actor): bool
    {
        return Access::monitorsBusiness($actor) || ($actor->active && ($actor->hasRole('client')
            ? $actor->can('ope.view_own')
            : $actor->canAny(['ope.view_assigned', 'projects.view'])));
    }

    public static function read(User $actor, string $section, int $page): array
    {
        abort_unless(self::canView($actor), 403);
        $monitor = $section === 'monitor';
        abort_if($monitor && ! Access::monitorsBusiness($actor), 403);
        $queries = [];
        $client = $actor->hasRole('client');
        $manager = ! $client && $actor->hasRole('engineering_manager');
        $id = (int) $actor->id;

        foreach ($client ? ['ope'] : ['ope', 'project'] as $kind) {
            $ope = $kind === 'ope';
            if (! $monitor && ! $actor->can($ope ? ($client ? 'ope.view_own' : 'ope.view_assigned') : 'projects.view')) {
                continue;
            }

            $scope = $monitor ? WorkScope::readQuery($actor, $kind) : WorkScope::query($actor, $kind);
            $work = DB::query()->fromSub($scope, 'w');
            $work->selectRaw($ope ? 'w.title, COALESCE(w.number, w.temporary_number) AS reference' : 'w.name AS title, COALESCE(w.code, w.temporary_number) AS reference');
            $work->addSelect('w.id as work_id')->selectRaw('? AS work_kind', [$kind]);
            $owner = $ope ? 'w.requester_id' : 'w.created_by';
            $related = self::involved($id, [$owner, 'w.submitted_by', 'w.leader_id']);
            $canDecide = $manager && $actor->can($ope ? 'ope.review' : 'projects.approve');
            $projectDrafts = ! $ope && WorkManagement::projectDraftsReady();

            if ($section === 'returned') {
                $queries[] = (clone $work)->where($related)->where('w.approval_status', 'revision_required')
                    ->selectSub(self::workEvent($kind, ['return'])->select('e.reason'), 'reason')
                    ->selectRaw('w.id AS entry_id, w.updated_at AS updated_at, w.approval_status AS status, NULL AS work_year, NULL AS document_number, ? AS type, ? AS assignee', [$kind, $ope ? 'Client pemilik OPE' : 'Pengaju Project']);
            } else {
                $pending = (clone $work)->whereIn('w.approval_status', ['submitted', 'resubmitted', 'under_review'])
                    ->selectSub($ope && ($client || $canDecide)
                        ? self::workEvent('ope', ['submit', 'request-return', 'return', 'reject', 'approve'])
                            ->selectRaw("CASE WHEN e.event = 'request-return' THEN e.reason END")
                        : DB::query()->selectRaw('NULL'), 'reason')
                    ->selectRaw("w.id AS entry_id, w.updated_at AS updated_at, w.approval_status AS status, NULL AS work_year, NULL AS document_number, ? AS type, 'Engineering Manager' AS assignee", [$kind]);
                if ($projectDrafts) {
                    $pending->whereNull('w.postponed_at');
                }
                self::pending($queries, $pending, $section, $canDecide, self::independent($id, [$owner, 'w.submitted_by']), $related);
                if ($projectDrafts) {
                    $readyDraft = (clone $work)->where('w.approval_status', 'draft')->where('w.project_revision', 0)
                        ->whereNull('w.postponed_at')->whereNotNull('w.submitted_by')
                        ->selectRaw("w.id AS entry_id, w.updated_at AS updated_at, 'submitted' AS status, NULL AS reason, NULL AS work_year, NULL AS document_number, 'project' AS type, 'Engineering Manager' AS assignee");
                    self::pending($queries, $readyDraft, $section, $canDecide,
                        fn (Builder $q) => $q->where(fn (Builder $actors) => $actors->where('w.created_by', $id)->orWhere('w.submitted_by', '!=', $id)), $related);
                }
            }

            $active = (clone $work)->where('w.approval_status', 'approved')->whereNotIn('w.work_status', ['completed', 'cancelled']);
            if ($ope && $section !== 'returned') {
                self::opeChanges($queries, $active, $section, $client, $canDecide, $id);
            }
            if (! $ope) {
                if ($projectDrafts) {
                    $active->whereNull('w.postponed_at');
                }
                self::projectChanges($queries, $work, $active, $actor, $section, $canDecide, $manager);
            }
        }

        if ($queries === []) {
            return ['data' => [], 'meta' => ['current_page' => $page, 'last_page' => 1, 'total' => 0]];
        }
        $queries = array_map(fn (Builder $query) => DB::query()->fromSub($query, 'stage')->select([
            'work_kind', 'work_id', 'entry_id', 'type', 'title', 'reference', 'document_number', 'status', 'assignee', 'reason', 'work_year', 'updated_at',
        ]), $queries);
        $union = array_shift($queries);
        foreach ($queries as $query) {
            $union->unionAll($query);
        }
        $rows = DB::query()->fromSub($union, 'inbox')
            ->orderByDesc('updated_at')->orderBy('type')->orderByDesc('entry_id')
            ->paginate(25, ['*'], 'page', $page);

        $rows->through(function (object $row): object {
            $row->work_id = (int) $row->work_id;
            $row->entry_id = (int) $row->entry_id;
            $row->work_year = $row->work_year === null ? null : (int) $row->work_year;
            $row->updated_at = Carbon::parse($row->updated_at, 'UTC')->toISOString();

            return $row;
        });

        return [
            'data' => $rows->items(),
            'meta' => ['current_page' => $rows->currentPage(), 'last_page' => $rows->lastPage(), 'total' => $rows->total()],
        ];
    }

    private static function opeChanges(array &$queries, Builder $work, string $section, bool $client, bool $canDecide, int $id): void
    {
        if (! $client) {
            $cancel = (clone $work)->join('engineering_work_events as decision', 'decision.subject_id', '=', 'w.id')
                ->where('decision.id', '=', self::workEvent('ope', WorkManagement::OPE_CANCELLATION_EVENTS)->select('e.id'))
                ->where('decision.event', 'request-cancellation')
                ->selectRaw("decision.reason AS reason, decision.id AS entry_id, decision.created_at AS updated_at, 'pending' AS status, NULL AS work_year, NULL AS document_number, 'ope_cancellation' AS type, 'Engineering Manager' AS assignee");
            self::pending($queries, $cancel, $section, $canDecide, self::independent($id, ['decision.actor_id']),
                self::involved($id, ['w.leader_id', 'decision.actor_id']));
        }

        if (! Schema::hasColumns('engineering_opes', ['target_date', 'scope', 'specification'])) {
            return;
        }
        $revision = (clone $work)->join('engineering_work_events as decision', 'decision.subject_id', '=', 'w.id')
            ->where('decision.id', '=', self::workEvent('ope', WorkManagement::OPE_REVISION_EVENTS)->select('e.id'));
        $clientStage = (clone $revision)->where('decision.event', 'revision-manager-approve')
            ->selectRaw("NULL AS reason, decision.id AS entry_id, decision.created_at AS updated_at, 'pending' AS status, NULL AS work_year, NULL AS document_number, 'ope_revision' AS type, 'Client pemilik OPE' AS assignee");
        self::pending($queries, $clientStage, $section, $client, self::involved($id, ['w.requester_id']),
            self::involved($id, ['w.requester_id', 'w.leader_id', 'decision.actor_id']));

        // The OPE detail hides revisions from the Client until the Manager approves them.
        if (! $client) {
            $managerStage = $revision->where('decision.event', 'revision-propose')
                ->selectRaw("NULL AS reason, decision.id AS entry_id, decision.created_at AS updated_at, 'pending' AS status, NULL AS work_year, NULL AS document_number, 'ope_revision' AS type, 'Engineering Manager' AS assignee");
            self::pending($queries, $managerStage, $section, $canDecide, self::independent($id, ['decision.actor_id']),
                self::involved($id, ['w.leader_id', 'decision.actor_id']));
        }
    }

    private static function projectChanges(array &$queries, Builder $work, Builder $active, User $actor, string $section, bool $canDecide, bool $manager): void
    {
        $id = (int) $actor->id;
        if (Schema::hasTable('engineering_project_revisions')) {
            $revision = (clone $active)->join('engineering_project_revisions as item', 'item.project_id', '=', 'w.id')
                ->selectRaw("item.decision_reason AS reason, item.id AS entry_id, item.updated_at AS updated_at, item.status AS status, NULL AS work_year, NULL AS document_number, 'project_revision' AS type");
            if ($section === 'returned') {
                $queries[] = $revision->selectRaw("'Pengaju revisi' AS assignee")->where('item.status', 'returned')->where(self::involved($id, ['item.created_by', 'w.leader_id']));
            } else {
                self::pending($queries, $revision->selectRaw("'Engineering Manager' AS assignee")->where('item.status', 'pending'), $section, $canDecide, self::independent($id, ['item.created_by']),
                    self::involved($id, ['item.created_by', 'w.leader_id']));
            }
        }

        if (($section === 'monitor' || $actor->can('budget.view')) && BudgetApproval::available() && Schema::hasTable('engineering_official_budgets')) {
            $budget = (clone $active)->join('engineering_official_budgets as item', 'item.project_id', '=', 'w.id')
                ->join('engineering_funding_years as funding', 'funding.id', '=', 'item.funding_year_id')
                ->selectRaw("item.id AS entry_id, item.updated_at AS updated_at, item.status AS status, funding.year AS work_year, item.code AS document_number, 'budget' AS type");
            $involved = self::involved($id, ['item.created_by', 'item.reviewed_by', 'w.leader_id']);
            if ($section === 'returned') {
                $queries[] = $budget->where('item.status', 'returned')->where($involved)
                    ->selectRaw("'Pengaju alokasi' AS assignee")
                    ->selectSub(self::materialEvent('official_budget', 'budget_return')->select('e.reason'), 'reason');
            } else {
                self::pending($queries, $budget->whereIn('item.status', OfficialBudget::AWAITING_DECISION)->selectRaw("'Engineering Manager' AS assignee, NULL AS reason"),
                    $section, $manager && $actor->can('budget.approve'), self::independent($id, ['item.created_by']), $involved);
            }
        }

        if (($section === 'monitor' || ($actor->can('rab.view') && $actor->can('spp.view'))) && Schema::hasTable('engineering_external_spps')) {
            $corrector = self::materialEvent('external_spp', 'corrected')->select('e.actor_id');
            $year = DB::table('engineering_external_spp_items as line')->join('engineering_material_items as material', 'material.id', '=', 'line.item_id')
                ->join('engineering_material_rabs as rab', 'rab.id', '=', 'material.rab_id')
                ->whereColumn('line.spp_id', 'item.id')->orderBy('line.id')->limit(1)->select('rab.year');
            $spp = (clone $active)->join('engineering_external_spps as item', 'item.project_id', '=', 'w.id')
                ->selectRaw("item.id AS entry_id, item.updated_at AS updated_at, item.status AS status, 'spp' AS type")
                ->selectSub($year, 'work_year')->addSelect('item.number as document_number');
            $involved = fn (Builder $q) => $q->where(self::involved($id, ['item.created_by', 'w.leader_id']))->orWhere($corrector, '=', $id);
            if ($section === 'returned') {
                $queries[] = $spp->where('item.status', 'returned')->where($involved)
                    ->selectRaw("'Pencatat SPP' AS assignee")
                    ->selectSub(self::materialEvent('external_spp', 'return')->select('e.reason'), 'reason');
            } else {
                self::pending($queries, $spp->where('item.status', 'recorded')->selectRaw("'Engineering Manager' AS assignee, NULL AS reason"),
                    $section, $manager && $actor->can('spp.approve'),
                    fn (Builder $q) => $q->where('item.created_by', '!=', $id)->whereRaw('COALESCE(('.$corrector->toSql().'), 0) != ?', [...$corrector->getBindings(), $id]), $involved);
            }
        }

        if (Schema::hasTable('engineering_work_closeouts')) {
            $completion = (clone $work)->where('w.approval_status', 'approved')->whereNotIn('w.status', ['closed', 'cancelled']);
            $closeout = (clone $completion)->join('engineering_work_closeouts as item', 'item.project_id', '=', 'w.id')
                ->selectRaw("item.id AS entry_id, item.updated_at AS updated_at, item.status AS status, NULL AS work_year, NULL AS document_number, 'closeout' AS type");
            if ($section === 'returned') {
                $queries[] = $closeout->selectRaw("'Pengaju penutupan' AS assignee")->where('item.status', 'returned')->where('item.submitted_by', $id)
                    ->selectSub(self::materialEvent('closeout', 'closeout_decided')->select('e.reason'), 'reason');
            } else {
                self::pending($queries, $closeout->where('item.status', 'submitted')->selectRaw("'Engineering Manager' AS assignee, NULL AS reason"), $section,
                    $manager && $actor->can('projects.close.approve'), self::independent($id, ['item.submitted_by']), self::involved($id, ['item.submitted_by', 'w.leader_id']));
                $handover = $completion->join('engineering_work_handovers as item', 'item.project_id', '=', 'w.id')->where('item.status', 'verified')
                    ->join('users as assignee', 'assignee.id', '=', 'item.manager_id')
                    ->selectRaw("item.id AS entry_id, item.updated_at AS updated_at, item.status AS status, NULL AS work_year, 'bast_release' AS type, assignee.name AS assignee, item.number AS document_number, NULL AS reason");
                self::pending($queries, $handover, $section, $manager && $actor->can('bast.release'),
                    fn (Builder $q) => $q->where('item.manager_id', $id)->where(self::independent($id, ['item.created_by', 'item.verified_by'])),
                    self::involved($id, ['item.created_by', 'item.verified_by', 'w.leader_id']));
            }
        }
    }

    private static function pending(array &$queries, Builder $query, string $section, bool $authorized, callable $eligible, callable $involved): void
    {
        if ($section === 'monitor') {
            $queries[] = $query;
        }
        if ($section === 'mine' && $authorized) {
            $queries[] = $query->where($eligible);
        }
        if ($section === 'waiting') {
            $queries[] = $query->where($involved)->when($authorized, fn (Builder $q) => $q->whereNot($eligible));
        }
    }

    private static function involved(int $id, array $columns): callable
    {
        return function (Builder $q) use ($id, $columns): void {
            foreach ($columns as $column) {
                $q->orWhere($column, $id);
            }
        };
    }

    private static function independent(int $id, array $columns): callable
    {
        return function (Builder $q) use ($id, $columns): void {
            foreach ($columns as $column) {
                $q->whereRaw("COALESCE($column, 0) != ?", [$id]);
            }
        };
    }

    private static function workEvent(string $kind, array $events): Builder
    {
        return DB::table('engineering_work_events as e')->where('e.kind', $kind)->whereColumn('e.subject_id', 'w.id')
            ->whereIn('e.event', $events)->orderByDesc('e.id')->limit(1);
    }

    private static function materialEvent(string $entity, string $event): Builder
    {
        return DB::table('engineering_material_events as e')->whereColumn('e.project_id', 'w.id')->whereColumn('e.entity_id', 'item.id')
            ->where('e.entity', $entity)->where('e.event', $event)->orderByDesc('e.id')->limit(1);
    }
}
