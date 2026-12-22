<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\AuthorityDelegation;
use App\Engineering\BudgetAmounts;
use App\Engineering\BudgetApproval;
use App\Engineering\BudgetReview;
use App\Engineering\PlanningAccess;
use App\Engineering\WorkPlan;
use App\Engineering\WorkScope;
use App\Models\EngineeringProject;
use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class BudgetDraftController
{
    public function fundingYears(Request $request): JsonResponse
    {
        Access::requireRead($request->user(), 'budget.view');

        return ProjectPlanController::collection($this->years($request), fn ($row) => [
            'id' => (string) $row->id, 'year' => (int) $row->year,
        ]);
    }

    public function annual(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::requireRead($user, 'budget.view');
        $monitor = Access::monitorsBusiness($user);
        abort_unless($monitor || $user->can('annual_budget.manage') || $user->can('annual_budget.review'), 403);
        $company = $monitor || $user->hasRole('engineering_manager');
        $projects = $monitor ? EngineeringProject::query()->whereNotNull('approval_status') : Access::projects($user);
        $years = $this->years($request);
        $totals = $this->items()
            ->whereIn('line.project_id', (clone $projects)->select('id'))
            ->where('revision.status', 'draft')
            ->whereIn('line.funding_year_id', $years->getCollection()->pluck('id'))
            ->groupBy('line.funding_year_id')
            ->selectRaw('line.funding_year_id, SUM(item.amount) AS draft_total')
            ->pluck('draft_total', 'funding_year_id');

        $available = BudgetApproval::available();
        $approved = $available ? DB::table('engineering_budget_allocations')
            ->whereIn('project_id', (clone $projects)->select('id'))
            ->whereIn('funding_year_id', $years->getCollection()->pluck('id'))
            ->groupBy('funding_year_id')->selectRaw('funding_year_id, SUM(amount) AS total')->pluck('total', 'funding_year_id') : collect();

        $pending = collect();
        if ($available && Schema::hasTable('engineering_official_budgets')) {
            $scope = WorkScope::readQuery($user, 'project')->select('id');
            $pending = DB::table('engineering_official_budgets')->whereIn('status', ['draft', 'recommended'])
                ->whereIn('project_id', $scope)->whereIn('funding_year_id', $years->getCollection()->pluck('id'))
                ->groupBy('funding_year_id')->selectRaw('funding_year_id, SUM(amount) AS total')->pluck('total', 'funding_year_id');
            $official = DB::table('engineering_official_budgets')->where('active', true)
                ->whereIn('project_id', $scope)
                ->whereIn('funding_year_id', $years->getCollection()->pluck('id'))
                ->groupBy('funding_year_id')->selectRaw('funding_year_id, SUM(amount) AS total')->get();
            foreach ($official as $allocation) {
                $approved[$allocation->funding_year_id] = (string) BigDecimal::of($approved[$allocation->funding_year_id] ?? '0')->plus($allocation->total);
            }
        }

        return ProjectPlanController::collection($years, fn ($row) => [
            'id' => (string) $row->id, 'year' => (int) $row->year,
            'draft_project_total' => BudgetAmounts::value($totals[$row->id] ?? null),
            'official_pending_total' => BudgetAmounts::value($pending[$row->id] ?? null),
            'rollup_scope' => ($company || $user->hasRole('engineering_analyst')) ? 'all' : 'assigned',
            'approval_available' => $available, 'mode' => 'rollup_capped', 'currency' => 'IDR',
            'version' => $available ? (int) $row->version : null,
            'cap_amount' => $available && $row->cap_amount !== null ? BudgetAmounts::value($row->cap_amount) : null,
            'approved_project_total' => $available ? BudgetAmounts::value($approved[$row->id] ?? null) : null,
            'unallocated_cap' => $available && $row->cap_amount !== null && $company ? BudgetAmounts::value(
                BigDecimal::of($row->cap_amount)->minus($approved[$row->id] ?? '0')
            ) : null,
        ]);
    }

    public function registerYear(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'annual_budget.manage');
        $input = $request->validate(['year' => ['required', 'integer', 'digits:4']]);
        $years = DB::table('engineering_funding_years');
        $created = $years->insertOrIgnore(['year' => $input['year'], 'created_at' => now()]);
        abort_unless($created === 1, 409, 'Tahun pendanaan sudah tersedia.');
        $id = $years->where('year', $input['year'])->value('id');
        Audit::record($user->id, 'create_funding_year', 'funding_year', $id);

        return response()->json(['data' => ['id' => (string) $id]], 201);
    }

    public function index(Request $request, int $id): JsonResponse
    {
        BudgetReview::project($request->user(), $id);
        $input = $request->validate(ProjectPlanController::paginationRules() + [
            'funding_year_id' => ['sometimes', 'integer', 'min:1'], 'revision_id' => ['sometimes', 'integer', 'min:1'],
        ]);
        $explicit = isset($input['revision_id']);
        $revisions = BudgetReview::revisions()->where('project_id', $id);
        $snapshot = $explicit
            ? $revisions->where('id', $input['revision_id'])->first()
            : $revisions->where('status', 'draft')->orderByDesc('number')->first();
        abort_if($explicit && ! $snapshot, 404);
        $query = $this->items()->where('line.project_id', $id)
            ->where('revision.id', $snapshot?->id)
            ->when(! $explicit, fn ($items) => $items->where('revision.status', 'draft'))
            ->when(isset($input['funding_year_id']), fn ($items) => $items->where('line.funding_year_id', $input['funding_year_id']));

        $totals = (clone $query)->selectRaw('COALESCE(SUM(item.amount), 0) AS draft_total');
        $page = $query->join('engineering_wbs_nodes as node', 'node.id', '=', 'item.wbs_id')
            ->join('engineering_funding_years as year', 'year.id', '=', 'line.funding_year_id')
            ->orderBy('year.year')->orderBy('line.code')->orderBy('item.id')
            ->select([
                'item.*', 'line.code', 'year.year', 'year.id as funding_year_id',
                'node.code as wbs_code', 'node.title as wbs_title',
            ])->selectSub($totals, 'draft_total')->paginate($input['per_page'] ?? 25);
        $total = $page->getCollection()->first()?->draft_total ?? $totals->first()?->draft_total;

        $data = $page->getCollection()->map(fn ($item) => [
            'id' => (string) $item->id, 'budget_line_id' => (string) $item->budget_line_id,
            'wbs_id' => (string) $item->wbs_id, 'wbs_label' => $item->wbs_code.' · '.$item->wbs_title,
            'funding_year_id' => (string) $item->funding_year_id, 'year' => (int) $item->year,
            'code' => $item->code, 'description' => $item->description, 'unit' => $item->unit,
            'category' => $item->category, 'classification' => $item->classification,
            'quantity' => BudgetAmounts::value($item->quantity, 4), 'unit_price' => BudgetAmounts::value($item->unit_price),
            'amount' => BudgetAmounts::value($item->amount), 'notes' => $item->notes, 'version' => (int) $item->version,
        ]);

        $isDraft = $snapshot?->status === 'draft';
        $previousTotal = null;
        if ($snapshot?->based_on_revision_id !== null) {
            $previousTotal = $this->items()->where('revision.id', $snapshot->based_on_revision_id)
                ->where('revision.project_id', $id)->where('line.project_id', $id)
                ->when(isset($input['funding_year_id']), fn ($items) => $items->where('line.funding_year_id', $input['funding_year_id']))
                ->sum('item.amount');
        }

        return response()->json(['data' => $data, 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(), 'total' => $page->total(),
        ], 'summary' => [
            'approval_available' => BudgetApproval::available(), 'delegation_available' => AuthorityDelegation::available(),
            'currency' => 'IDR', 'draft_revision' => $isDraft ? (int) $snapshot->number : null,
            'draft_total' => BudgetAmounts::value($isDraft ? $total : null),
            'snapshot_total' => BudgetAmounts::value($total),
            'previous_snapshot_total' => $previousTotal === null ? null : BudgetAmounts::value($previousTotal),
            'snapshot_delta' => $previousTotal === null ? null : BudgetAmounts::value(
                BigDecimal::of(BudgetAmounts::value($total))->minus(BudgetAmounts::value($previousTotal))
            ),
            'snapshot' => $snapshot ? BudgetReview::serialize($snapshot) : null,
        ]]);
    }

    public function create(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'budget.draft');
        $input = $request->validate($this->itemRules() + [
            'funding_year_id' => ['required', 'integer', 'min:1'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/D'],
        ]);
        $project = Access::projects($user)->lockForUpdate()->findOrFail($id);
        PlanningAccess::lead($user, $project, 'budget.draft');
        WorkPlan::wbs($id, (int) $input['wbs_id']);
        if (! DB::table('engineering_funding_years')->where('id', $input['funding_year_id'])->exists()) {
            throw ValidationException::withMessages(['funding_year_id' => 'Pilih tahun pendanaan yang tersedia.']);
        }
        $amount = BudgetAmounts::subtotal($input['quantity'], $input['unit_price']);
        $revision = $this->draft($project, $user->id);
        $keys = [
            'project_id' => $id, 'funding_year_id' => $input['funding_year_id'], 'code' => strtoupper($input['code']),
        ];
        if (DB::table('engineering_budget_lines')->where($keys)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['code' => 'Kode anggaran sudah digunakan pada tahun pendanaan ini.']);
        }
        $lineId = DB::table('engineering_budget_lines')->insertGetId($keys);
        $fields = $this->fields($input);
        $itemId = DB::table('engineering_budget_items')->insertGetId($fields + [
            'budget_revision_id' => $revision, 'budget_line_id' => $lineId,
            'amount' => $amount, 'version' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        BudgetReview::revisions()->where('id', $revision)->increment('version', 1, ['updated_at' => now()]);
        Audit::record($user->id, 'create_budget_item', 'project', $id, ['budget_line_id' => $lineId, 'version' => 1]);

        return response()->json(['data' => ['id' => (string) $itemId, 'version' => 1]], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'budget.draft');
        $input = $request->validate($this->itemRules(true) + [
            'version' => ['required', 'integer', 'min:1'], 'code' => ['prohibited'], 'funding_year_id' => ['prohibited'],
        ]);

        $visible = $this->items()->where('item.id', $id)->whereIn('line.project_id', Access::projects($user)->select('id'))
            ->first(['line.project_id', 'revision.id as revision_id']);
        abort_unless($visible, 404);
        $project = Access::projects($user)->lockForUpdate()->findOrFail($visible->project_id);
        PlanningAccess::lead($user, $project, 'budget.draft');
        $revision = DB::table('engineering_budget_revisions')->where('project_id', $project->id)
            ->where('id', $visible->revision_id)->lockForUpdate()->first();
        abort_unless($revision?->status === 'draft', 409, 'Hanya draf RAB yang dapat diubah.');
        $item = DB::table('engineering_budget_items')->where('budget_revision_id', $revision->id)->where('id', $id)
            ->lockForUpdate()->first();
        abort_unless($item, 404);
        abort_unless((int) $item->version === (int) $input['version'], 409, 'Versi baris RAB berubah. Muat ulang draf.');
        if (isset($input['wbs_id'])) {
            WorkPlan::wbs($project->id, (int) $input['wbs_id']);
        }

        $fields = $this->fields($input);
        $amount = BudgetAmounts::subtotal(
            $fields['quantity'] ?? BudgetAmounts::value($item->quantity, 4),
            $fields['unit_price'] ?? BudgetAmounts::value($item->unit_price),
        );
        $version = (int) $item->version + 1;
        DB::table('engineering_budget_items')->where('id', $id)->update($fields + [
            'amount' => $amount, 'version' => $version, 'updated_at' => now(),
        ]);
        BudgetReview::revisions()->where('id', $revision->id)->increment('version', 1, ['updated_at' => now()]);
        Audit::record($user->id, 'update_budget_item', 'project', $project->id, [
            'budget_line_id' => $item->budget_line_id, 'version' => $version,
        ]);

        return response()->json(['data' => ['id' => (string) $id, 'version' => $version]]);
    }

    private function draft(EngineeringProject $project, int $creatorId): int
    {
        $revisions = DB::table('engineering_budget_revisions')->where('project_id', $project->id);
        $draft = (clone $revisions)->where('status', 'draft')->orderByDesc('number')->lockForUpdate()->first();
        if ($draft) {
            return (int) $draft->id;
        }
        abort_if($revisions->lockForUpdate()->first(['id']), 409, 'Proyek ini tidak memiliki draf RAB aktif.');

        return DB::table('engineering_budget_revisions')->insertGetId((BudgetApproval::available() ? ['created_by' => $creatorId] : []) + [
            'project_id' => $project->id, 'number' => 1, 'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function items(): Builder
    {
        return DB::table('engineering_budget_items as item')
            ->join('engineering_budget_lines as line', 'line.id', '=', 'item.budget_line_id')
            ->join('engineering_budget_revisions as revision', function ($join): void {
                $join->on('revision.id', '=', 'item.budget_revision_id')->on('revision.project_id', '=', 'line.project_id');
            });
    }

    private function years(Request $request)
    {
        $input = $request->validate(ProjectPlanController::paginationRules() + ['q' => ['nullable', 'digits_between:1,4']]);

        return DB::table('engineering_funding_years')
            ->when(isset($input['q']), fn ($years) => $years->where('year', 'like', $input['q'].'%'))
            ->orderByDesc('year')->paginate($input['per_page'] ?? 25);
    }

    private function itemRules(bool $patch = false): array
    {
        $presence = $patch ? ['sometimes', 'required'] : ['required'];

        return [
            'wbs_id' => [...$presence, 'integer', 'min:1'],
            'description' => [...$presence, 'string', 'max:200'],
            'unit' => [...$presence, 'string', 'max:40'],
            'category' => [...$presence, 'string', 'max:100'],
            'classification' => [...$presence, 'in:capex,opex'],
            'quantity' => [...$presence, 'string', BudgetAmounts::QUANTITY],
            'unit_price' => [...$presence, 'string', BudgetAmounts::UNIT_PRICE],
            'notes' => ['nullable', 'string', 'max:10000'],
            'amount' => ['prohibited'],
            'status' => ['prohibited'],
        ];
    }

    private function fields(array $input): array
    {
        return array_intersect_key($input, array_flip([
            'wbs_id', 'description', 'unit', 'category', 'classification', 'quantity', 'unit_price', 'notes',
        ]));
    }
}
