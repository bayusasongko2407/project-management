<?php

namespace App\Http\Controllers\Api\V1;

use App\Engineering\Access;
use App\Engineering\Audit;
use App\Engineering\BudgetAmounts;
use App\Engineering\BudgetReview;
use App\Engineering\PoCostLedger;
use App\Engineering\SppAccess;
use App\Engineering\SppFulfillment;
use App\Engineering\WorkflowNotifications;
use App\Engineering\WorkPlan;
use App\Http\Requests\Engineering\CancelSpp;
use App\Http\Requests\Engineering\RecordSpp;
use App\Models\EngineeringSpp;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SppController
{
    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(ProjectPlanController::paginationRules() + [
            'project_id' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'in:registered,submitted_to_procurement,cancelled'],
        ]);
        $query = $this->headers($request->user())
            ->when(isset($input['project_id']), fn ($q) => $q->where('engineering_spps.project_id', $input['project_id']))
            ->when(isset($input['status']), fn ($q) => $q->where('engineering_spps.status', $input['status']))
            ->orderByDesc('engineering_spps.id');

        return ProjectPlanController::collection($query->paginate($input['per_page'] ?? 25), $this->header(...));
    }

    public function detail(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id): JsonResponse {
            $spp = $this->headers($request->user())->findOrFail($id);
            $cancellation = DB::table('engineering_spp_cancellations as cancellation')
                ->join('users as actor', 'actor.id', '=', 'cancellation.recorded_by')
                ->where('cancellation.spp_id', $id)->first(['cancellation.*', 'actor.name as actor_name']);

            return response()->json(['data' => $this->header($spp) + [
                'cost_approval' => $this->costApproval($spp, $request),
                'items' => $this->items($spp, fulfillment: true),
                'cancellation' => $cancellation ? [
                    'reason' => $cancellation->reason, 'document_id' => (string) $cancellation->document_id,
                    'recorded_by' => ['id' => (string) $cancellation->recorded_by, 'name' => $cancellation->actor_name],
                    'previous_status' => $cancellation->previous_status, 'version' => (int) $cancellation->version,
                    'created_at' => Carbon::parse($cancellation->created_at)->utc()->toISOString(),
                ] : null,
            ]]);
        });
    }

    private function costApproval(EngineeringSpp $spp, Request $request): ?array
    {
        if (! PoCostLedger::available()) {
            return null;
        }
        $hash = hash('sha256', PoCostLedger::encode(PoCostLedger::sppContent((object) $spp->getRawOriginal())));

        return ['approved' => DB::table('engineering_spp_approvals')->where('spp_id', $spp->id)->where('content_hash', $hash)->exists(),
            'can_approve' => $request->user()->hasRole('engineering_manager') && $request->user()->can('po.approve')];
    }

    private function items(EngineeringSpp $spp, bool $lock = false, bool $fulfillment = false): array
    {
        $items = DB::table('engineering_spp_items as item')
            ->join('engineering_budget_lines as line', 'line.id', '=', 'item.budget_line_id')
            ->join('engineering_funding_years as year', 'year.id', '=', 'line.funding_year_id')
            ->where('item.spp_id', $spp->id)->where('item.active', true)->orderBy('item.line_no')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['item.*', 'line.code as budget_code', 'year.year as funding_year']);

        $allocated = $fulfillment ? SppFulfillment::quantities($items->pluck('id')->all()) : [];

        return $items->map(fn ($item) => [
            'id' => (string) $item->id, 'line_no' => (int) $item->line_no,
            'budget_line_id' => (string) $item->budget_line_id, 'budget_code' => $item->budget_code,
            'funding_year' => (int) $item->funding_year, 'name' => $item->name, 'description' => $item->description,
            'quantity' => BudgetAmounts::value($item->quantity, 4), 'unit' => $item->unit, 'onsite_date' => $item->onsite_date,
            'estimate_unit_price' => $item->estimate_unit_price === null ? null : BudgetAmounts::value($item->estimate_unit_price),
        ] + ($fulfillment ? $this->fulfillment($spp, $item, $allocated[$item->id] ?? BigDecimal::zero()) : []))->all();
    }

    private function fulfillment(EngineeringSpp $spp, object $item, BigDecimal $allocated): array
    {
        $remaining = BigDecimal::of(BudgetAmounts::value($item->quantity, 4))->minus($allocated);
        $status = $allocated->isZero() ? 'waiting' : ($remaining->isPositive() ? 'partial' : 'full');

        return [
            'allocated_quantity' => BudgetAmounts::value($allocated, 4),
            'outstanding_quantity' => $spp->status === 'cancelled' ? '0.0000' : BudgetAmounts::value($remaining, 4),
            'fulfillment_status' => $spp->status === 'cancelled' ? null : $status,
        ];
    }

    public function budgetOptions(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'spp.record');
        $project = Access::internalProjects($user)->findOrFail($id);
        $input = $request->validate(ProjectPlanController::paginationRules() + ['q' => ['nullable', 'string', 'max:100']]);
        $term = $input['q'] ?? '';
        $revision = BudgetReview::revisions()->where('project_id', $project->id)->where('status', 'approved')
            ->orderByDesc('number')->first(['id']);

        $options = DB::table('engineering_budget_items as item')
            ->join('engineering_budget_lines as line', 'line.id', '=', 'item.budget_line_id')
            ->join('engineering_funding_years as year', 'year.id', '=', 'line.funding_year_id')
            ->where('line.project_id', $project->id)->where('item.budget_revision_id', $revision?->id)
            ->when($term !== '', fn ($query) => $query->where(fn ($q) => $q->where('line.code', 'like', '%'.$term.'%')
                ->orWhere('item.description', 'like', '%'.$term.'%')))
            ->orderByDesc('year.year')->orderBy('line.code')->orderBy('line.id')
            ->paginate($input['per_page'] ?? 25, ['line.id', 'line.code', 'year.year', 'item.description', 'item.unit']);

        return ProjectPlanController::collection($options, fn ($item) => [
            'id' => (string) $item->id, 'code' => $item->code, 'year' => (int) $item->year,
            'description' => $item->description, 'unit' => $item->unit,
        ]);
    }

    public function create(RecordSpp $request): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'spp.record');
        $input = $request->validated();
        $project = Access::internalProjects($user)->lockForUpdate()->findOrFail($input['project_id']);
        abort_if(in_array($project->status, ['closed', 'cancelled'], true), 409, 'Kebutuhan baru tidak dapat dicatat pada proyek yang ditutup.');
        $key = $this->numberKey($project->id, $input['number']);
        $spp = EngineeringSpp::create([
            'project_id' => $project->id, 'created_by' => $user->id, 'number' => $input['number'],
            'number_key' => $key, 'spp_date' => $input['spp_date'], 'status' => 'registered', 'version' => 1,
        ]);
        $this->saveItems($spp, $input['items'], $spp->spp_date);
        Audit::record($user->id, 'register_spp', 'project', $project->id, ['spp_id' => $spp->id, 'version' => 1]);

        return $this->mutation($spp, 201);
    }

    public function update(RecordSpp $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'spp.record');
        $input = $request->validated();
        $spp = SppAccess::locked($user, $id);
        abort_if(in_array(DB::table('engineering_projects')->where('id', $spp->project_id)->value('status'), ['closed', 'cancelled'], true), 409, 'Perubahan kebutuhan proyek sudah ditutup.');
        SppAccess::editable($spp);
        WorkPlan::version($spp, $input['version']);
        $this->applyChanges($spp, $input);
        Audit::record($user->id, 'update_spp', 'project', $spp->project_id, ['spp_id' => $id, 'version' => $spp->version]);

        return $this->mutation($spp);
    }

    public function corrections(Request $request, int $id): JsonResponse
    {
        $spp = SppAccess::scope($request->user())->findOrFail($id);
        $input = $request->validate(ProjectPlanController::paginationRules());
        $rows = DB::table('engineering_spp_corrections as correction')->join('users as actor', 'actor.id', '=', 'correction.recorded_by')
            ->where('correction.spp_id', $spp->id)->orderByDesc('correction.version')
            ->paginate($input['per_page'] ?? 10, ['correction.*', 'actor.name as actor_name']);

        return ProjectPlanController::collection($rows, fn (object $row) => [
            'id' => (string) $row->id, 'version' => (int) $row->version, 'reason' => $row->reason,
            'document_id' => (string) $row->document_id,
            'recorded_by' => ['id' => (string) $row->recorded_by, 'name' => $row->actor_name],
            'before' => json_decode($row->previous_snapshot, true, flags: JSON_THROW_ON_ERROR),
            'after' => json_decode($row->corrected_snapshot, true, flags: JSON_THROW_ON_ERROR),
            'created_at' => Carbon::parse($row->created_at)->utc()->toISOString(),
        ]);
    }

    public function correct(RecordSpp $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'spp.record');
        $input = $request->validated();
        $spp = SppAccess::locked($user, $id);
        abort_if(in_array(DB::table('engineering_projects')->where('id', $spp->project_id)->value('status'), ['closed', 'cancelled'], true), 409, 'Perubahan kebutuhan proyek sudah ditutup.');
        $handoff = SppAccess::handoff($spp);
        WorkPlan::version($spp, $input['version']);
        if (isset($input['spp_date']) && $input['spp_date'] > $handoff->received_date) {
            throw ValidationException::withMessages(['spp_date' => 'Tanggal SPP tidak boleh sesudah tanggal masuk Procurement.']);
        }

        $proof = SppAccess::proof($spp, $input['document_id']);
        if ((int) $handoff->document_id === (int) $proof->id) {
            throw ValidationException::withMessages(['document_id' => 'Pilih dokumen yang membuktikan koreksi SPP.']);
        }

        $before = $this->snapshot($spp);
        $this->applyChanges($spp, $input, correction: true);
        $after = $this->snapshot($spp);
        if ($before === $after) {
            throw ValidationException::withMessages(['reason' => 'Ubah data SPP sebelum menyimpan koreksi.']);
        }
        DB::table('engineering_spp_corrections')->insert([
            'spp_id' => $spp->id, 'document_id' => $proof->id, 'recorded_by' => $user->id,
            'version' => $spp->version, 'reason' => $input['reason'],
            'previous_snapshot' => json_encode($before, JSON_THROW_ON_ERROR),
            'corrected_snapshot' => json_encode($after, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
        Audit::record($user->id, 'correct_spp', 'project', $spp->project_id, ['spp_id' => $id, 'version' => $spp->version]);

        return $this->mutation($spp, 201);
    }

    public function cancel(CancelSpp $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'spp.revise');
        $input = $request->validated();
        $spp = SppAccess::locked($user, $id);
        abort_if(in_array(DB::table('engineering_projects')->where('id', $spp->project_id)->value('status'), ['closed', 'cancelled'], true), 409, 'Perubahan kebutuhan proyek sudah ditutup.');
        abort_unless(in_array($spp->status, ['registered', 'submitted_to_procurement'], true), 409, 'SPP sudah dibatalkan.');
        WorkPlan::version($spp, $input['version']);
        $itemIds = DB::table('engineering_spp_items')->where('spp_id', $id)->orderBy('id')->lockForUpdate()->pluck('id')->all();
        abort_if(SppFulfillment::quantities($itemIds, lock: true) !== [], 409, 'SPP masih memiliki alokasi PO dan belum dapat dibatalkan.');

        $proof = SppAccess::proof($spp, $input['document_id']);
        if (DB::table('engineering_spp_handoffs')->where('spp_id', $id)->where('document_id', $proof->id)->lockForUpdate()->first()) {
            throw ValidationException::withMessages(['document_id' => 'Pilih dokumen yang membuktikan pembatalan SPP.']);
        }

        $previous = $spp->status;
        $spp->status = 'cancelled';
        $spp->version++;
        $spp->save();
        DB::table('engineering_spp_cancellations')->insert([
            'spp_id' => $id, 'document_id' => $proof->id, 'recorded_by' => $user->id, 'reason' => $input['reason'],
            'previous_status' => $previous, 'version' => $spp->version, 'created_at' => now(),
        ]);
        Audit::record($user->id, 'cancel_spp', 'project', $spp->project_id, [
            'spp_id' => $id, 'version' => $spp->version, 'from' => $previous, 'to' => $spp->status,
        ]);

        return $this->mutation($spp);
    }

    private function snapshot(EngineeringSpp $spp): array
    {
        return ['number' => $spp->number, 'spp_date' => $spp->spp_date, 'items' => $this->items($spp, lock: true)];
    }

    private function applyChanges(EngineeringSpp $spp, array $input, bool $correction = false): void
    {
        $date = $input['spp_date'] ?? $spp->spp_date;
        if (isset($input['items'])) {
            $this->saveItems($spp, $input['items'], $date, $correction);
        } elseif (DB::table('engineering_spp_items')->where('spp_id', $spp->id)->where('active', true)
            ->where('onsite_date', '<', $date)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['spp_date' => 'Tanggal SPP tidak boleh sesudah tanggal kebutuhan item.']);
        }
        if (isset($input['number'])) {
            $spp->number_key = $this->numberKey((int) $spp->project_id, $input['number'], $spp->id);
            $spp->number = $input['number'];
        }
        $spp->spp_date = $date;
        $spp->version++;
        $spp->save();
    }

    public function handoff(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'spp.submit_external');
        $input = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'procurement_received_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'document_id' => ['required', 'integer', 'min:1'],
        ]);
        $spp = SppAccess::locked($user, $id);
        abort_if(in_array(DB::table('engineering_projects')->where('id', $spp->project_id)->value('status'), ['closed', 'cancelled'], true), 409, 'Perubahan kebutuhan proyek sudah ditutup.');
        SppAccess::editable($spp);
        WorkPlan::version($spp, $input['version']);
        if ($input['procurement_received_date'] < $spp->spp_date) {
            throw ValidationException::withMessages(['procurement_received_date' => 'Tanggal masuk Procurement tidak boleh sebelum tanggal SPP.']);
        }
        $proof = SppAccess::proof($spp, $input['document_id']);
        $budgetIds = DB::table('engineering_spp_items')->where('spp_id', $id)->where('active', true)->lockForUpdate()
            ->pluck('budget_line_id')->unique();
        abort_unless($budgetIds->isNotEmpty() && $this->approvedItems((int) $spp->project_id, $budgetIds->all())->count() === $budgetIds->count(),
            409, 'Periksa kembali kode anggaran SPP sebelum mencatat serah terima.');

        DB::table('engineering_spp_handoffs')->insert([
            'spp_id' => $id, 'document_id' => $proof->id, 'recorded_by' => $user->id,
            'received_date' => $input['procurement_received_date'], 'created_at' => now(),
        ]);
        $spp->status = 'submitted_to_procurement';
        $spp->version++;
        $spp->save();
        WorkflowNotifications::record($spp->project_id, $spp->id, $spp->version, $user->id, 'handoff_spp');
        Audit::record($user->id, 'handoff_spp', 'project', $spp->project_id, ['spp_id' => $id, 'version' => $spp->version]);

        return $this->mutation($spp);
    }

    public function queue(Request $request): JsonResponse
    {
        $user = $request->user();
        Access::require($user, 'procurement.follow_up');
        $input = $request->validate(ProjectPlanController::paginationRules() + ['project_id' => ['sometimes', 'integer', 'min:1']]);
        $queue = $this->headers($user, SppAccess::outstanding($user))->whereNotNull('handoff.received_date')
            ->when(isset($input['project_id']), fn ($q) => $q->where('engineering_spps.project_id', $input['project_id']))
            ->orderBy('handoff.received_date')->orderBy('engineering_spps.id');

        return ProjectPlanController::collection($queue->paginate($input['per_page'] ?? 25), $this->header(...));
    }

    private function headers(User $user, ?Builder $source = null): Builder
    {
        return ($source ?? SppAccess::scope($user))->join('engineering_projects as project', 'project.id', '=', 'engineering_spps.project_id')
            ->leftJoin('engineering_spp_handoffs as handoff', 'handoff.spp_id', '=', 'engineering_spps.id')
            ->select([
                'engineering_spps.*', 'project.name as project_name', 'handoff.received_date',
                'handoff.document_id as handoff_document_id', 'handoff.created_at as handoff_recorded_at',
            ])->selectSub(DB::table('engineering_spp_items as item')->selectRaw('COUNT(*)')
            ->whereColumn('item.spp_id', 'engineering_spps.id')->where('item.active', true), 'item_count');
    }

    private function header(EngineeringSpp $spp): array
    {
        return [
            'id' => (string) $spp->id, 'project_id' => (string) $spp->project_id, 'project_name' => $spp->project_name,
            'number' => $spp->number, 'spp_date' => $spp->spp_date, 'status' => $spp->status, 'version' => $spp->version,
            'item_count' => (int) $spp->item_count, 'procurement_received_date' => $spp->received_date,
            'handoff_document_id' => $spp->handoff_document_id === null ? null : (string) $spp->handoff_document_id,
            'handoff_recorded_at' => $spp->handoff_recorded_at === null ? null : Carbon::parse($spp->handoff_recorded_at)->utc()->toISOString(),
        ];
    }

    private function mutation(EngineeringSpp $spp, int $status = 200): JsonResponse
    {
        return response()->json(['data' => [
            'id' => (string) $spp->id, 'status' => $spp->status, 'version' => $spp->version,
        ]], $status);
    }

    private function numberKey(int $projectId, string $number, ?int $except = null): string
    {
        $normalized = mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $number) ?? ''));
        if ($normalized === '') {
            throw ValidationException::withMessages(['number' => 'Nomor SPP wajib diisi.']);
        }
        $key = hash('sha256', $normalized);
        $existing = EngineeringSpp::query()->where('project_id', $projectId)->where('number_key', $key)
            ->when($except !== null, fn ($query) => $query->where('id', '!=', $except))->lockForUpdate()->first(['id']);
        abort_if($existing, 409, 'Nomor SPP sudah tercatat untuk proyek ini.');

        return $key;
    }

    private function approvedItems(int $projectId, array $budgetIds)
    {
        $approved = BudgetReview::revisions()->where('project_id', $projectId)->where('status', 'approved')
            ->orderByDesc('number')->lockForUpdate()->first(['id']);
        if (! $approved) {
            return collect();
        }

        return DB::table('engineering_budget_items as item')->join('engineering_budget_lines as line', 'line.id', '=', 'item.budget_line_id')
            ->where('line.project_id', $projectId)->where('item.budget_revision_id', $approved->id)
            ->whereIn('item.budget_line_id', $budgetIds)->lockForUpdate()
            ->get(['item.id', 'item.budget_line_id'])->keyBy('budget_line_id');
    }

    private function saveItems(EngineeringSpp $spp, array $input, string $date, bool $correction = false): void
    {
        $source = $this->approvedItems((int) $spp->project_id, array_column($input, 'budget_line_id'));
        $items = DB::table('engineering_spp_items')->where('spp_id', $spp->id)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $allocated = $correction ? SppFulfillment::quantities($items->keys()->all(), lock: true) : [];
        $lastLine = (int) $items->max('line_no');
        $keep = [];

        foreach ($input as $index => $item) {
            $existing = isset($item['id']) ? $items->get($item['id']) : null;
            if (isset($item['id']) && ! $existing?->active) {
                throw ValidationException::withMessages(["items.$index.id" => 'Item tidak aktif atau bukan milik SPP ini.']);
            }
            $budgetItemId = $correction && $existing && (int) $existing->budget_line_id === (int) $item['budget_line_id']
                ? $existing->approved_budget_item_id
                : $source->get($item['budget_line_id'])?->id;
            if ($budgetItemId === null) {
                throw ValidationException::withMessages(["items.$index.budget_line_id" => 'Pilih kode dari RAB proyek yang sudah disetujui.']);
            }
            if (! BigDecimal::of($item['quantity'])->isPositive()) {
                throw ValidationException::withMessages(["items.$index.quantity" => 'Jumlah kebutuhan harus lebih besar dari nol.']);
            }
            if ($existing && isset($allocated[$existing->id])) {
                if ($allocated[$existing->id]->isGreaterThan($item['quantity'])) {
                    throw ValidationException::withMessages(["items.$index.quantity" => 'Jumlah kebutuhan tidak boleh kurang dari kuantitas yang sudah dialokasikan PO.']);
                }
                if ($item['unit'] !== $existing->unit || (int) $item['budget_line_id'] !== (int) $existing->budget_line_id) {
                    throw ValidationException::withMessages(["items.$index.id" => 'Satuan dan kode anggaran item yang sudah dialokasikan PO harus dipertahankan.']);
                }
            }
            if ($item['onsite_date'] < $date) {
                throw ValidationException::withMessages(["items.$index.onsite_date" => 'Tanggal kebutuhan tidak boleh sebelum tanggal SPP.']);
            }
            $fields = [
                'budget_line_id' => $item['budget_line_id'], 'approved_budget_item_id' => $budgetItemId,
                'name' => $item['name'], 'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'], 'unit' => $item['unit'], 'onsite_date' => $item['onsite_date'],
                'estimate_unit_price' => $item['estimate_unit_price'] ?? null, 'updated_at' => now(),
            ];
            if ($existing) {
                DB::table('engineering_spp_items')->where('spp_id', $spp->id)->where('id', $existing->id)->update($fields);
                $keep[] = $existing->id;
            } else {
                $keep[] = DB::table('engineering_spp_items')->insertGetId($fields + [
                    'spp_id' => $spp->id, 'line_no' => ++$lastLine, 'created_at' => now(),
                ]);
            }
        }
        if (array_diff(array_keys($allocated), $keep) !== []) {
            throw ValidationException::withMessages(['items' => 'Item yang sudah dialokasikan PO harus dipertahankan.']);
        }
        DB::table('engineering_spp_items')->where('spp_id', $spp->id)->where('active', true)->whereNotIn('id', $keep)
            ->update(['active' => false, 'updated_at' => now()]);
    }
}
