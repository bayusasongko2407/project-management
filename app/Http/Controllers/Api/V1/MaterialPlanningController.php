<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\BudgetAmounts;
use App\Engineering\ExternalSpp;
use App\Engineering\MaterialPlanning as M;
use App\Engineering\OfficialBudget;
use App\Engineering\WorkScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MaterialPlanningController
{
    public function index(Request $r, int $project)
    {
        $v = $r->validate(['year' => 'required|integer|min:2000|max:2200']);

        return response()->json(['data' => DB::transaction(fn () => M::read($r->user(), $project, (int) $v['year']))]);
    }

    public function item(Request $r, int $project, ?int $item = null)
    {
        $v = $r->validate($this->itemRules() + ['year' => 'required|integer|min:2000|max:2200'] + ($item ? ['version' => 'required|integer|min:1'] : []));

        return response()->json(['data' => M::item($r->user(), $project, (int) $v['year'], $v, $item)], $item ? 200 : 201);
    }

    public function items(Request $r, int $project)
    {
        $fields = $this->itemRules();
        $rules = [
            'year' => 'required|integer|min:2000|max:2200',
            'items' => 'required|array|list|min:1|max:100',
            'items.*' => 'required|array:'.implode(',', [...array_keys($fields), 'id', 'version']),
            'items.*.id' => 'required_with:items.*.version|integer|min:1|distinct',
            'items.*.version' => 'required_with:items.*.id|integer|min:1',
        ];
        foreach ($fields as $field => $rule) {
            $rules['items.*.'.$field] = $rule;
        }
        $rules['items.*.code'] .= '|distinct:ignore_case';
        $validated = $r->validate($rules);

        return response()->json(['data' => M::items($r->user(), $project, (int) $validated['year'], $validated['items'])]);
    }

    private function itemRules(): array
    {
        return [
            'code' => 'required|string|max:40', 'description' => 'required|string|max:500',
            'budget_code' => 'nullable|string|max:255', 'vendor' => 'nullable|string|max:200', 'specification' => 'nullable|string|max:5000',
            'required_date' => 'required|date_format:Y-m-d', 'priority' => 'required|in:low,normal,high,urgent',
            'quantity' => ['required', 'string', BudgetAmounts::QUANTITY],
            'unit' => 'required|string|max:40', 'estimate_price' => ['nullable', 'string', BudgetAmounts::UNIT_PRICE],
            'reason' => 'required|string|max:2000',
        ];
    }

    public function resolve(Request $r, int $project, int $revision)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'accept' => 'required|boolean', 'resolution' => 'required|string|max:5000', 'external_reference' => 'required|string|max:200']);

        return response()->json(['data' => M::resolve($r->user(), $project, $revision, $v)]);
    }

    public function process(Request $r, int $project, int $item)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'action' => 'required|in:start,cancel', 'reason' => 'required|string|max:2000']);

        return response()->json(['data' => M::process($r->user(), $project, $item, $v)]);
    }

    public function spp(Request $r, int $project)
    {
        return response()->json(['data' => ExternalSpp::record($r->user(), $project, $r->validate($this->sppRules()))], 201);
    }

    public function sppDetail(Request $r, int $project, int $spp)
    {
        return response()->json(['data' => DB::transaction(fn () => ExternalSpp::detail($r->user(), $project, $spp))]);
    }

    public function sppCorrect(Request $r, int $project, int $spp)
    {
        $v = $r->validate(array_replace($this->sppRules(), ['version' => 'required|integer|min:1', 'external_reference' => 'required|string|max:200']));

        return response()->json(['data' => ExternalSpp::correct($r->user(), $project, $spp, $v)]);
    }

    public function sppAction(Request $r, int $project, int $spp)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'action' => 'required|in:approve,return,reject,cancel,handoff', 'reason' => 'required|string|max:2000',
            'content_hash' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/D'], 'handoff_date' => 'required_if:action,handoff|nullable|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(),
            'external_reference' => 'required_if:action,handoff|nullable|string|max:200', 'evidence_id' => 'nullable|integer|min:1']);

        return response()->json(['data' => ExternalSpp::action($r->user(), $project, $spp, $v)]);
    }

    private function sppRules(): array
    {
        return ['number' => 'required|string|max:120', 'document_date' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Jakarta')->toDateString(), 'reason' => 'required|string|max:2000',
            'external_reference' => 'nullable|string|max:200', 'evidence_id' => 'nullable|integer|min:1', 'items' => 'required|array|list|min:1|max:500',
            'items.*.item_id' => 'required|integer|min:1', 'items.*.item_version_id' => 'required|integer|min:1', 'items.*.quantity' => ['required', 'string', BudgetAmounts::QUANTITY],
            'items.*.project_id' => 'nullable|integer|min:1', 'items.*.vendor' => 'nullable|string|max:200', 'items.*.location' => 'nullable|string|max:500', 'items.*.notes' => 'nullable|string|max:2000'];
    }

    public function budgetCatalog(Request $r)
    {
        Access::requireRead($r->user(), 'budget.view');
        $input = $r->validate(['plant_id' => 'nullable|integer|min:1', 'q' => 'nullable|string|max:120', 'page' => 'sometimes|integer|min:1']);
        $scope = WorkScope::readQuery($r->user(), 'project');
        $plants = (clone $scope)->whereNotNull('organization')->pluck('organization')->map(function ($snapshot) {
            $org = json_decode($snapshot, true, 512, JSON_THROW_ON_ERROR);

            return ['id' => $org['plant_id'], 'code' => $org['plant_code'], 'name' => $org['plant_name']];
        })->unique('id')->sortBy('code')->values();
        $projects = (clone $scope)->when(isset($input['plant_id']), fn ($q) => $q->where('organization->plant_id', (int) $input['plant_id']));
        if (filled($input['q'] ?? null)) {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $input['q']).'%';
            $projects->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("code LIKE ? ESCAPE '!'", [$term])->orWhereRaw("temporary_number LIKE ? ESCAPE '!'", [$term]));
        }
        $page = $projects->orderBy('name')->orderBy('id')->paginate(25, ['id', 'name', 'code', 'temporary_number', 'organization', 'budget_year', 'approval_status', 'work_status']);

        return response()->json(['data' => [
            'plants' => $plants,
            'years' => DB::table('engineering_funding_years')->orderByDesc('year')->pluck('year'),
            'projects' => $page->getCollection()->map(fn ($row) => ['id' => (string) $row->id, 'name' => $row->name, 'code' => $row->code ?? $row->temporary_number,
                'budget_year' => $row->budget_year, 'approval_status' => $row->approval_status, 'work_status' => $row->work_status,
                'organization' => $row->organization ? json_decode($row->organization, true, 512, JSON_THROW_ON_ERROR) : null]),
        ], 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]]);
    }

    public function budgets(Request $r, int $project)
    {
        $actor = $r->user();
        $work = WorkScope::readRecord($actor, 'project', $project);
        Access::requireRead($actor, 'budget.view');
        $editable = WorkScope::hasOperationalAccess($actor, 'project', $project) && $work->approval_status === 'approved' && ! in_array($work->work_status, ['completed', 'cancelled'], true);
        $input = $r->validate(['year' => 'nullable|integer|min:2000|max:2200']);

        return response()->json(['data' => DB::table('engineering_official_budgets as b')->join('engineering_funding_years as y', 'y.id', '=', 'b.funding_year_id')->where('b.project_id', $project)->when(isset($input['year']), fn ($q) => $q->where('y.year', $input['year']))->orderByDesc('b.id')->get(['b.*', 'y.year'])->map(function ($row) use ($actor, $editable) {
            $canDecide = $editable && (int) $row->created_by !== (int) $actor->id
                && in_array($row->status, OfficialBudget::AWAITING_DECISION, true)
                && $actor->hasRole('engineering_manager') && $actor->can('budget.approve');
            $row->can_recommend = false; // Compatibility for clients of the previous workflow.
            $row->can_approve = $canDecide && (int) $row->reviewed_by !== (int) $actor->id;
            $row->can_return = $canDecide;
            $row->approval_integrity = OfficialBudget::snapshotIntegrity($row);
            if (! $actor->hasRole('engineering_manager')) {
                // The annual total and cap basis are company-wide decision evidence.
                $row->approval_snapshot = null;
            }
            $row->amount = BudgetAmounts::value($row->amount);

            return $row;
        })]);
    }

    public function budget(Request $r, int $project)
    {
        $v = $r->validate($this->budgetCodeRules() + ['amount' => ['required', 'string', BudgetAmounts::UNIT_PRICE], 'reason' => 'required|string|max:2000']);

        return response()->json(['data' => OfficialBudget::create($r->user(), $project, $v)], 201);
    }

    public function budgetPreview(Request $r, int $project)
    {
        return response()->json(['data' => OfficialBudget::preview($r->user(), $project, $r->validate($this->budgetCodeRules()))]);
    }

    private function budgetCodeRules(): array
    {
        return ['year' => 'required|integer|min:2000|max:2200', 'category' => 'required|in:'.implode(',', OfficialBudget::CATEGORIES), 'previous_id' => 'nullable|integer|min:1'];
    }

    public function budgetAction(Request $r, int $project, int $budget)
    {
        $v = $r->validate(['version' => 'required|integer|min:1', 'action' => 'required|in:approve,return', 'reason' => 'required_if:action,return|nullable|string|max:2000']);

        return response()->json(['data' => OfficialBudget::action($r->user(), $project, $budget, $v)]);
    }

    public function approveBudgets(Request $r, int $project): JsonResponse
    {
        $v = $r->validate([
            'year' => 'required|integer|min:2000|max:2200',
            'reason' => 'nullable|string|max:2000',
            'items' => 'required|array|list|min:1|max:'.count(OfficialBudget::CATEGORIES),
            'items.*' => 'required|array:id,version',
            'items.*.id' => 'required|integer|min:1|distinct',
            'items.*.version' => 'required|integer|min:1',
        ]);

        return response()->json(['data' => OfficialBudget::approveBatch($r->user(), $project, $v)]);
    }
}
