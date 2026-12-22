<?php

namespace App\Engineering;

use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class BudgetApproval
{
    public static function available(): bool
    {
        return Schema::hasTable('engineering_budget_allocations')
            && Schema::hasColumns('engineering_budget_revisions', ['created_by', 'approval_hash'])
            && Schema::hasColumns('engineering_funding_years', ['cap_amount', 'version']);
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Migrasi persetujuan RAB belum diterapkan oleh operator. Data lama tetap dapat dibaca.');
    }

    public static function manager(User $user, string $permission = 'budget.approve'): void
    {
        Access::require($user, $permission);
        abort_unless($user->hasRole('engineering_manager'), 403);
    }

    /** Funding-year locks serialize cap changes and approvals across different projects. */
    public static function allocationTotal(int $yearId, ?int $excludingProject = null): BigDecimal
    {
        $rows = DB::table('engineering_budget_allocations')->where('funding_year_id', $yearId)
            ->when($excludingProject !== null, fn ($query) => $query->where('project_id', '!=', $excludingProject))
            ->orderBy('project_id')->lockForUpdate()->get(['amount']);
        $total = BigDecimal::zero();
        foreach ($rows as $row) {
            $total = $total->plus($row->amount);
        }

        if (Schema::hasTable('engineering_official_budgets')) {
            $official = DB::table('engineering_official_budgets')->where('funding_year_id', $yearId)->where('active', true)
                ->orderBy('project_id')->orderBy('id')->lockForUpdate()->get(['amount']);
            foreach ($official as $allocation) {
                $total = $total->plus($allocation->amount);
            }
        }

        return $total;
    }

    public static function cap(User $actor, int $id, int $version, string $amount, string $reason): int
    {
        self::manager($actor, 'annual_budget.manage');
        self::ready();

        return DB::transaction(function () use ($actor, $id, $version, $amount, $reason): int {
            $year = DB::table('engineering_funding_years')->where('id', $id)->lockForUpdate()->first();
            abort_unless($year, 404);
            abort_unless((int) $year->version === $version, 409, 'Versi plafon berubah. Muat ulang anggaran tahunan.');
            $cap = BigDecimal::of($amount)->toScale(2);
            if ($cap->isLessThan(self::allocationTotal($id))) {
                throw ValidationException::withMessages(['cap_amount' => 'Plafon tidak boleh lebih rendah dari total alokasi Budget yang sudah disetujui.']);
            }
            DB::table('engineering_funding_years')->where('id', $id)->update(['cap_amount' => (string) $cap, 'version' => $version + 1]);
            DB::table('engineering_annual_cap_events')->insert([
                'funding_year_id' => $id, 'actor_id' => $actor->id, 'previous_amount' => $year->cap_amount,
                'cap_amount' => (string) $cap, 'version' => $version + 1, 'reason' => $reason, 'created_at' => now(),
            ]);
            Audit::record($actor->id, 'set_annual_budget_cap', 'funding_year', $id, ['version' => $version + 1]);

            return $version + 1;
        });
    }

    public static function decide(User $actor, int $id, int $version, string $decision, ?string $note, ?int $delegationId = null): array
    {
        self::manager($actor);
        self::ready();

        $participants = $delegationId === null ? null : AuthorityDelegation::participants($actor, delegationId: $delegationId);

        return DB::transaction(function () use ($actor, $id, $version, $decision, $note, $delegationId, $participants): array {
            if ($participants !== null) {
                AuthorityDelegation::lockParticipants($actor, $participants);
            }
            [$project, $revision] = BudgetReview::locked($actor, $id, $version);
            PlanningAccess::editable($project);
            $latest = BudgetReview::revisions()->where('project_id', $project->id)->orderByDesc('number')->lockForUpdate()->first(['id']);
            abort_unless((int) $latest?->id === $id, 409, 'Hanya versi RAB terakhir yang dapat diputuskan.');
            abort_unless($revision->status === 'pending_approval' && $revision->submitted_by !== null, 409, 'RAB belum direkomendasikan Analyst untuk persetujuan.');
            abort_if(in_array((int) $actor->id, [(int) $revision->submitted_by, (int) $revision->created_by], true), 403,
                'Pengusul atau pembuat draf tidak dapat menyetujui RAB sendiri. Gunakan Manager lain yang berwenang.');
            $authority = $delegationId === null ? null : AuthorityDelegation::forDecision($actor, $delegationId, $project->id, $revision);
            $status = match ($decision) {
                'approve' => 'approved', 'return' => 'revision_required', 'reject' => 'rejected'
            };
            $fields = ['status' => $status, 'version' => $version + 1, 'updated_at' => now()];
            if ($decision === 'approve') {
                abort_unless($revision->created_by !== null, 409, 'Pembuat draf lama belum terekam. Kembalikan RAB untuk membuat draf revisi dengan identitas pembuat.');
                $approvedAt = now()->startOfSecond();
                $items = DB::table('engineering_budget_items as item')
                    ->join('engineering_budget_lines as line', 'line.id', 'item.budget_line_id')
                    ->where('item.budget_revision_id', $id)->where('line.project_id', $project->id)
                    ->orderBy('line.funding_year_id')->orderBy('line.code')->orderBy('item.id')->lockForUpdate()
                    ->get(['item.*', 'line.funding_year_id', 'line.code']);
                abort_if($items->isEmpty(), 409, 'RAB tidak memiliki baris anggaran.');
                $totals = [];
                foreach ($items as $item) {
                    $yearId = (int) $item->funding_year_id;
                    $totals[$yearId] = ($totals[$yearId] ?? BigDecimal::zero())->plus($item->amount);
                }
                // Include previously allocated years so a replacement can release a removed year's allocation.
                $previousYears = DB::table('engineering_budget_allocations')->where('project_id', $project->id)->pluck('funding_year_id');
                $ids = array_unique([...array_keys($totals), ...$previousYears->all()]);
                sort($ids, SORT_NUMERIC);
                $years = DB::table('engineering_funding_years')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                foreach ($years as $year) {
                    $amount = $totals[$year->id] ?? BigDecimal::zero();
                    if ($year->cap_amount === null || self::allocationTotal($year->id, $project->id)->plus($amount)->isGreaterThan($year->cap_amount)) {
                        throw ValidationException::withMessages(['cap_amount' => 'Plafon tahun '.$year->year.' belum diatur atau tidak mencukupi. Periksa anggaran tahunan.']);
                    }
                }
                $snapshot = [
                    'project_id' => (string) $project->id, 'revision_id' => (string) $id,
                    'number' => (int) $revision->number, 'currency' => 'IDR',
                    'submitted_by' => (string) $revision->submitted_by, 'approved_by' => (string) $actor->id, 'approved_by_name' => $actor->name,
                    'approved_at' => $approvedAt->copy()->utc()->toISOString(),
                    'items' => $items->map(fn ($item) => [
                        'budget_line_id' => (string) $item->budget_line_id, 'funding_year_id' => (string) $item->funding_year_id,
                        'code' => $item->code, 'wbs_id' => (string) $item->wbs_id, 'description' => $item->description,
                        'unit' => $item->unit, 'category' => $item->category, 'classification' => $item->classification,
                        'quantity' => BudgetAmounts::value($item->quantity, 4), 'unit_price' => BudgetAmounts::value($item->unit_price),
                        'amount' => BudgetAmounts::value($item->amount), 'notes' => $item->notes,
                    ])->all(),
                    'years' => $years->map(fn ($year) => ['id' => (string) $year->id, 'year' => (int) $year->year,
                        'cap_amount' => BudgetAmounts::value($year->cap_amount), 'cap_version' => (int) $year->version,
                        'allocated_amount' => BudgetAmounts::value($totals[$year->id] ?? null)])->all(),
                ];
                if ($authority !== null) {
                    $snapshot['authority'] = $authority;
                }
                $json = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $fields += ['approved_by' => $actor->id, 'approved_at' => $approvedAt, 'approval_snapshot' => $json, 'approval_hash' => hash('sha256', $json)];
                foreach ($years as $year) {
                    DB::table('engineering_budget_allocations')->updateOrInsert(['funding_year_id' => $year->id, 'project_id' => $project->id],
                        ['budget_revision_id' => $id, 'amount' => BudgetAmounts::value($totals[$year->id] ?? null)]);
                }
            }
            if ($authority !== null) {
                AuthorityDelegation::assertTime($authority);
            }
            BudgetReview::revisions()->where('id', $id)->update($fields);
            $eventId = BudgetReview::event($actor, $project->id, $id, $decision, 'pending_approval', $status, $version + 1, $note);
            if ($authority !== null) {
                AuthorityDelegation::recordUse($actor, $id, $eventId, $version + 1, $decision, $authority);
            }

            return ['id' => (string) $id, 'status' => $status, 'version' => $version + 1];
        });
    }
}
