<?php

namespace App\Engineering;

use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class OfficialBudget
{
    public const AWAITING_DECISION = ['draft', 'recommended'];

    public const CATEGORIES = ['B', 'BP', 'INS', 'ME', 'NC', 'NBBP', 'NBINS', 'NBME', 'NBNC'];

    public static function preview(User $actor, int $projectId, array $input): array
    {
        $project = MaterialPlanning::project($actor, $projectId);
        Access::require($actor, 'budget.draft');
        abort_unless(WorkScope::hasTeamAccess($actor, 'project', $projectId), 403);
        abort_unless(Schema::hasTable('engineering_official_budgets'), 503, 'Migrasi alokasi Budget belum diterapkan.');
        abort_unless($project->approval_status === 'approved' && ! in_array($project->work_status, ['completed', 'cancelled'], true), 409, 'Project belum disetujui atau sudah dikunci.');
        $year = DB::table('engineering_funding_years')->where('year', $input['year'])->firstOrFail();
        if (! empty($input['previous_id'])) {
            $active = DB::table('engineering_official_budgets')->where('project_id', $projectId)
                ->where('funding_year_id', $year->id)->where('category', $input['category'])
                ->where('id', $input['previous_id'])->where('active', true)->firstOrFail(['code']);

            if ($active->code !== null) {
                return ['number' => $active->code, 'retained' => true];
            }
        }
        $org = json_decode($project->organization, true, 512, JSON_THROW_ON_ERROR);
        $preview = DocumentNumbering::preview('budget', self::numberContext($org, $input['category'], (int) $year->year));

        return ['number' => $preview['number'], 'retained' => false];
    }

    public static function create(User $actor, int $projectId, array $input): array
    {
        $project = MaterialPlanning::project($actor, $projectId, true);
        Access::require($actor, 'budget.draft');
        abort_unless(WorkScope::hasTeamAccess($actor, 'project', $projectId), 403);
        BudgetApproval::ready();
        $year = DB::table('engineering_funding_years')->where('year', $input['year'])->firstOrFail();
        $previous = null;
        if (! empty($input['previous_id'])) {
            $previous = DB::table('engineering_official_budgets')->where('project_id', $projectId)->where('funding_year_id', $year->id)->where('id', $input['previous_id'])->where('active', true)->lockForUpdate()->firstOrFail();
            abort_unless($previous->category === $input['category'], 422);
        }
        if (! $previous) {
            self::numberContext(json_decode($project->organization, true, 512, JSON_THROW_ON_ERROR), $input['category'], (int) $year->year);
        }
        abort_if(DB::table('engineering_official_budgets')->where('project_id', $projectId)->where('funding_year_id', $year->id)->where('category', $input['category'])->whereIn('status', self::AWAITING_DECISION)->exists(), 409, 'Masih ada proposal alokasi kategori ini.');
        abort_if(! $previous && DB::table('engineering_official_budgets')->where('project_id', $projectId)->where('funding_year_id', $year->id)->where('category', $input['category'])->where('active', true)->exists(), 409, 'Gunakan revisi untuk alokasi kategori existing.');
        abort_unless(BigDecimal::of($input['amount'])->isPositive(), 422);
        $id = DB::table('engineering_official_budgets')->insertGetId(['project_id' => $projectId, 'funding_year_id' => $year->id, 'previous_id' => $previous?->id, 'category' => $input['category'], 'amount' => $input['amount'], 'created_by' => $actor->id, 'reason' => $input['reason'], 'created_at' => now(), 'updated_at' => now()]);
        MaterialPlanning::event($actor, $projectId, 'official_budget', $id, 'budget_proposed', $input['reason'], $input);

        return ['id' => (string) $id, 'version' => 1];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{id: string, version: int}
     */
    public static function action(User $actor, int $projectId, int $id, array $input): array
    {
        self::requireManager($actor);
        /** @var \stdClass $project */
        $project = MaterialPlanning::project($actor, $projectId, true);
        BudgetApproval::ready();
        $proposal = DB::table('engineering_official_budgets')->where('project_id', $projectId)->where('id', $id)->firstOrFail();
        // Same annual mutex as legacy approvals/cap changes: cross-project cap cannot be overspent.
        $year = DB::table('engineering_funding_years')->where('id', $proposal->funding_year_id)->lockForUpdate()->firstOrFail();
        $proposal = DB::table('engineering_official_budgets')->where('id', $id)->lockForUpdate()->firstOrFail();

        return self::decide($actor, $project, $year, $proposal, $input);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return list<array{id: string, version: int}>
     */
    public static function approveBatch(User $actor, int $projectId, array $input): array
    {
        self::requireManager($actor);
        /** @var \stdClass $project */
        $project = MaterialPlanning::project($actor, $projectId, true);
        BudgetApproval::ready();
        $year = DB::table('engineering_funding_years')->where('year', $input['year'])->lockForUpdate()->firstOrFail();
        $versions = array_column($input['items'], 'version', 'id');
        $proposals = DB::table('engineering_official_budgets as b')
            ->leftJoin('engineering_official_budgets as prior', 'prior.id', '=', 'b.previous_id')
            ->where('b.project_id', $projectId)->where('b.funding_year_id', $year->id)->whereIn('b.id', array_keys($versions))
            ->orderByRaw('b.amount - COALESCE(prior.amount, 0)')->orderBy('b.id')->lockForUpdate()->get(['b.*']);
        abort_unless($proposals->count() === count($versions), 404, 'Alokasi pilihan tidak ditemukan pada Project dan Tahun Budget ini.');

        // Apply decreases first so the annual limit also holds at every intermediate decision.
        return $proposals->map(fn ($proposal) => self::decide($actor, $project, $year, $proposal, [
            'version' => $versions[$proposal->id],
            'action' => 'approve',
            'reason' => $input['reason'] ?? null,
        ]))->all();
    }

    private static function requireManager(User $actor): void
    {
        Access::require($actor, 'budget.approve');
        abort_unless($actor->hasRole('engineering_manager'), 403);
    }

    /**
     * @param  \stdClass  $project
     * @param  \stdClass  $year
     * @param  \stdClass  $proposal
     * @param  array<string, mixed>  $input
     * @return array{id: string, version: int}
     */
    private static function decide(User $actor, object $project, object $year, object $proposal, array $input): array
    {
        $id = $proposal->id;
        $reason = $input['reason'] ?? '';
        WorkScope::version($proposal, (int) $input['version']);
        abort_if((int) $proposal->created_by === (int) $actor->id, 403, 'Pengaju tidak boleh memutuskan alokasi sendiri.');
        abort_unless(in_array($proposal->status, self::AWAITING_DECISION, true), 409);
        if ($input['action'] === 'approve') {
            abort_if((int) $proposal->reviewed_by === (int) $actor->id, 403, 'Rekomendasi dan keputusan membutuhkan aktor berbeda.');
            $previous = $proposal->previous_id ? DB::table('engineering_official_budgets')->where('id', $proposal->previous_id)->lockForUpdate()->firstOrFail() : null;
            if ($previous) {
                abort_unless($previous->active, 409, 'Alokasi sebelumnya sudah berubah.');
            }
            $total = BudgetApproval::allocationTotal($year->id)->minus($previous->amount ?? '0')->plus($proposal->amount);
            if ($year->cap_amount === null || $total->isGreaterThan($year->cap_amount)) {
                throw ValidationException::withMessages(['amount' => 'Plafon tahunan belum diatur atau tidak mencukupi.']);
            }
            $org = json_decode($project->organization, true, 512, JSON_THROW_ON_ERROR);
            $code = $previous->code ?? DocumentNumbering::issue(
                'budget', $proposal->id, self::numberContext($org, $proposal->category, (int) $year->year), $actor->id,
            );
            if ($previous) {
                DB::table('engineering_official_budgets')->where('id', $previous->id)->update(['active' => false]);
            }
            $snapshot = ['proposal' => $proposal, 'cap' => $year, 'total_after' => (string) $total, 'actor_id' => $actor->id,
                'approved_at' => now()->toIso8601String(), 'code' => $code, 'reason' => $reason, 'authority' => 'manager'];
            $snapshot['hash'] = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
            $changes = ['status' => 'approved', 'active' => true, 'approved_by' => $actor->id, 'code' => $code, 'approval_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)];
        } else {
            $changes = ['status' => 'returned'];
        }
        DB::table('engineering_official_budgets')->where('id', $id)->update($changes + ['version' => (int) $proposal->version + 1, 'updated_at' => now()]);
        MaterialPlanning::event($actor, (int) $project->id, 'official_budget', $id, 'budget_'.$input['action'], $reason, ['before' => $proposal, 'changes' => $changes]);

        return ['id' => (string) $id, 'version' => (int) $proposal->version + 1];
    }

    public static function snapshotIntegrity(object $budget): ?string
    {
        if ($budget->status !== 'approved') {
            return null;
        }
        $snapshot = json_decode($budget->approval_snapshot ?? 'null', true);
        if (! is_array($snapshot) || ! isset($snapshot['hash'])) {
            return isset($snapshot['authority']) || isset($snapshot['code']) ? 'mismatch' : 'historical';
        }
        $hash = $snapshot['hash'];
        unset($snapshot['hash']);

        return is_string($hash) && hash_equals($hash, hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)))
            && (string) ($snapshot['proposal']['amount'] ?? '') === (string) $budget->amount
            && (int) ($snapshot['proposal']['id'] ?? 0) === (int) $budget->id
            && (int) ($snapshot['proposal']['version'] ?? 0) + 1 === (int) $budget->version
            && (int) ($snapshot['actor_id'] ?? 0) === (int) $budget->approved_by
            && ($snapshot['code'] ?? null) === $budget->code ? 'verified' : 'mismatch';
    }

    public static function numberContext(array $org, string $category, int $year): array
    {
        $unit = config('engineering.budget_code_units')[$org['budget_prefix'] ?? ''] ?? null;
        abort_unless($unit !== null, 409, 'Pemetaan kategori/unit Budget Code Plant ini belum disahkan.');
        abort_unless(in_array($category, self::CATEGORIES, true), 422);
        $base = str_starts_with($category, 'NB') ? substr($category, 2) : $category;
        abort_if($base === 'B' && $unit !== '1', 409, 'Kombinasi Budget Code ini belum disahkan.');
        $prefix = $category.$unit.(in_array($base, ['B', 'NC'], true) ? 'ENG' : '');

        return array_replace(DocumentNumbering::workContext($org, $year, $prefix), [
            'sequence_category' => $base,
            'unit' => $unit,
            'year' => substr((string) $year, -2),
        ]);
    }
}
