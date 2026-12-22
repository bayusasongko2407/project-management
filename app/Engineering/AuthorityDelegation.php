<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class AuthorityDelegation
{
    public const SCOPE = 'budget.decision';

    public static function available(): bool
    {
        return BudgetApproval::available() && Schema::hasTable('engineering_authority_delegations')
            && Schema::hasTable('engineering_authority_events') && Schema::hasTable('engineering_authority_uses');
    }

    public static function ready(): void
    {
        abort_unless(self::available(), 503, 'Migrasi DoA dan persetujuan RAB belum tersedia. Operator perlu menerapkan skema sebelum fitur ini digunakan.');
    }

    public static function eligible(?User $user): bool
    {
        return $user !== null && $user->active && $user->hasRole('engineering_manager')
            && $user->can('budget.approve') && $user->can('budget.view') && $user->can('projects.view');
    }

    public static function requireManager(User $user): void
    {
        abort_unless(self::eligible($user), 403, 'DoA RAB hanya untuk Manager yang berwenang.');
    }

    /** Resolve immutable participant IDs before starting the API transaction/read view. */
    public static function participants(User $actor, ?int $delegationId = null, ?int $delegateId = null, bool $revoking = false): array
    {
        $ids = [(int) $actor->id];
        if (! self::eligible($actor)) {
            return $ids;
        }
        if ($delegateId !== null) {
            $recipient = User::query()->with(['roles.permissions', 'permissions'])->find($delegateId);
            if (self::eligible($recipient)) {
                $ids[] = (int) $recipient->id;
            }
        }
        if ($delegationId !== null && self::available()) {
            $grant = DB::table('engineering_authority_delegations')->where('id', $delegationId)
                ->where($revoking ? 'grantor_id' : 'delegate_id', $actor->id)->first(['grantor_id', 'delegate_id']);
            if ($grant) {
                $ids = [...$ids, (int) $grant->grantor_id, (int) $grant->delegate_id];
            }
        }
        $ids = array_values(array_unique($ids));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }

    public static function requestParticipants(Request $request): array
    {
        $actor = $request->user();
        $positiveId = static fn ($value): ?int => filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        if ($request->is('api/v1/projects/*/authority-delegations')) {
            return self::participants($actor, delegateId: $positiveId($request->input('delegate_id')));
        }
        if ($request->is('api/v1/authority-delegations/*/revoke')) {
            return self::participants($actor, delegationId: $positiveId($request->route('id')), revoking: true);
        }
        if ($request->is('api/v1/budgets/*/decision') && $positiveId($request->input('delegation_id')) !== null) {
            return self::participants($actor, delegationId: $positiveId($request->input('delegation_id')));
        }

        return [(int) $actor->id];
    }

    public static function lockParticipants(User $actor, array $ids): void
    {
        $users = DB::table('users')->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id', 'active', 'engineering_account_version']);
        $current = $users->firstWhere('id', $actor->id);
        abort_unless($current?->active && (int) $current->engineering_account_version === (int) ($actor->engineering_account_version ?? 1),
            401, 'Sesi akun berubah. Masuk ulang sebelum menggunakan otoritas.');
    }

    public static function visible(User $user): Builder
    {
        self::requireManager($user);
        self::ready();

        return DB::table('engineering_authority_delegations as delegation')
            ->whereIn('delegation.project_id', Access::projects($user)->select('id'))
            ->where(fn ($query) => $query->where('delegation.grantor_id', $user->id)->orWhere('delegation.delegate_id', $user->id));
    }

    public static function state(object $row, ?User $grantor, ?User $delegate): string
    {
        if ($row->revoked_at !== null) {
            return 'revoked';
        }
        $now = now()->utc();
        if ($now->greaterThanOrEqualTo(Carbon::parse($row->ends_at, 'UTC'))) {
            return 'expired';
        }
        if (! self::eligible($grantor) || ! self::eligible($delegate)
            || (int) $grantor->engineering_account_version !== (int) $row->grantor_account_version
            || (int) $delegate->engineering_account_version !== (int) $row->delegate_account_version) {
            return 'invalid_account';
        }
        if ($now->lessThan(Carbon::parse($row->starts_at, 'UTC'))) {
            return 'scheduled';
        }

        return 'active';
    }

    public static function password(User $actor, string $password): void
    {
        $hash = DB::table('users')->where('id', $actor->id)->value('password');
        if (! is_string($hash) || ! Hash::check($password, $hash)) {
            throw ValidationException::withMessages(['password' => 'Password saat ini tidak sesuai.']);
        }
    }

    public static function create(User $actor, int $projectId, array $input): int
    {
        self::requireManager($actor);
        self::ready();

        $participants = self::participants($actor, delegateId: (int) $input['delegate_id']);

        return DB::transaction(function () use ($actor, $projectId, $input, $participants): int {
            self::lockParticipants($actor, $participants);
            self::password($actor, $input['password']);
            $project = BudgetReview::project($actor, $projectId, true);
            PlanningAccess::editable($project);
            $delegate = User::query()->with(['roles.permissions', 'permissions'])->find($input['delegate_id']);
            if (! self::eligible($delegate) || (int) $delegate->id === (int) $actor->id) {
                throw ValidationException::withMessages(['delegate_id' => 'Pilih Manager aktif lain yang sudah memiliki akses persetujuan RAB.']);
            }
            abort_unless(Access::projects($delegate)->whereKey($projectId)->exists(), 403);
            $start = Carbon::parse($input['starts_at'])->utc()->startOfSecond();
            $end = Carbon::parse($input['ends_at'])->utc()->startOfSecond();
            if ($end->lessThanOrEqualTo($start) || $end->lessThanOrEqualTo(now()->utc())) {
                throw ValidationException::withMessages(['ends_at' => 'Waktu selesai harus setelah waktu mulai dan masih di masa depan.']);
            }
            $overlap = DB::table('engineering_authority_delegations')->where('project_id', $projectId)
                ->where('grantor_id', $actor->id)->where('delegate_id', $delegate->id)->where('scope', self::SCOPE)
                ->whereNull('revoked_at')->where('starts_at', '<', $end)->where('ends_at', '>', $start)->lockForUpdate()->first();
            if ($overlap) {
                throw ValidationException::withMessages(['starts_at' => 'Delegasi dengan pihak dan cakupan yang sama sudah memiliki periode bertumpang tindih.']);
            }
            $id = DB::table('engineering_authority_delegations')->insertGetId([
                'project_id' => $projectId, 'grantor_id' => $actor->id, 'delegate_id' => $delegate->id, 'scope' => self::SCOPE,
                'starts_at' => $start, 'ends_at' => $end, 'version' => 1, 'reason' => $input['reason'], 'created_at' => now(),
                'grantor_account_version' => $actor->engineering_account_version,
                'delegate_account_version' => $delegate->engineering_account_version,
            ]);
            self::event($id, $actor, $projectId, 'create', 1, $input['reason']);

            return $id;
        });
    }

    public static function revoke(User $actor, int $id, array $input): int
    {
        self::requireManager($actor);
        self::ready();

        $participants = self::participants($actor, delegationId: $id, revoking: true);

        return DB::transaction(function () use ($actor, $id, $input, $participants): int {
            self::lockParticipants($actor, $participants);
            self::password($actor, $input['password']);
            $reference = self::visible($actor)->where('delegation.id', $id)->first(['delegation.id', 'delegation.project_id']);
            abort_unless($reference, 404);
            $row = DB::table('engineering_authority_delegations')->where('id', $id)->where('project_id', $reference->project_id)->lockForUpdate()->first();
            abort_unless($row, 404);
            abort_unless((int) $row->grantor_id === (int) $actor->id, 403, 'Hanya pemberi delegasi yang dapat mencabut delegasi ini.');
            abort_unless((int) $row->version === (int) $input['version'], 409, 'Versi delegasi berubah. Muat ulang daftar.');
            abort_unless($row->revoked_at === null, 409, 'Delegasi sudah dicabut.');
            $version = (int) $row->version + 1;
            DB::table('engineering_authority_delegations')->where('id', $id)->update([
                'revoked_by' => $actor->id, 'revoked_at' => now(), 'revocation_reason' => $input['reason'], 'version' => $version,
            ]);
            self::event($id, $actor, $row->project_id, 'revoke', $version, $input['reason']);

            return $version;
        });
    }

    /** Called under the project's decision transaction; the grant row also serializes revocation. */
    public static function forDecision(User $actor, int $id, int $projectId, object $revision): array
    {
        self::ready();
        $reference = self::visible($actor)->where('delegation.id', $id)->where('delegation.project_id', $projectId)->first(['delegation.id']);
        abort_unless($reference, 404);
        $row = DB::table('engineering_authority_delegations')->where('id', $id)->where('project_id', $projectId)->lockForUpdate()->first();
        abort_unless($row, 404);
        abort_unless((int) $row->delegate_id === (int) $actor->id && $row->scope === self::SCOPE, 403, 'Delegasi bukan untuk akun/cakupan ini.');
        $grantor = User::query()->with(['roles.permissions', 'permissions'])->find($row->grantor_id);
        $delegate = User::query()->with(['roles.permissions', 'permissions'])->find($row->delegate_id);
        abort_unless(self::state($row, $grantor, $delegate) === 'active', 409, 'Delegasi belum aktif, kedaluwarsa, dicabut atau akun pemberi/penerima berubah.');
        abort_unless(Access::projects($grantor)->whereKey($projectId)->exists(), 403);
        abort_if(in_array((int) $row->grantor_id, [(int) $revision->created_by, (int) $revision->submitted_by], true), 403,
            'Otoritas pengaju/pembuat RAB tidak dapat digunakan untuk persetujuan melalui delegasi. Manager lain dapat menilai secara mandiri.');

        return ['delegation_id' => (string) $row->id, 'delegation_version' => (int) $row->version,
            'project_id' => (string) $projectId, 'scope' => self::SCOPE, 'principal_id' => (string) $grantor->id,
            'principal_name' => $grantor->name, 'delegate_id' => (string) $actor->id,
            'starts_at' => Carbon::parse($row->starts_at, 'UTC')->toISOString(),
            'ends_at' => Carbon::parse($row->ends_at, 'UTC')->toISOString(), 'checked_at' => now()->utc()->toISOString()];
    }

    public static function assertTime(array $authority): void
    {
        abort_unless(now()->utc()->lessThan(Carbon::parse($authority['ends_at'])), 409, 'Delegasi kedaluwarsa sebelum keputusan disimpan.');
    }

    public static function recordUse(User $actor, int $budgetId, int $eventId, int $version, string $decision, array $authority): void
    {
        self::assertTime($authority);
        $useId = DB::table('engineering_authority_uses')->insertGetId([
            'delegation_id' => $authority['delegation_id'], 'budget_revision_id' => $budgetId, 'budget_event_id' => $eventId,
            'actor_id' => $actor->id, 'principal_id' => $authority['principal_id'], 'principal_name' => $authority['principal_name'],
            'delegation_version' => $authority['delegation_version'], 'budget_version' => $version, 'decision' => $decision,
            'authority_snapshot' => json_encode($authority, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
        WorkflowNotifications::record((int) $authority['project_id'], (int) $authority['delegation_id'], $useId, $actor->id, 'use_authority_delegation');
        Audit::record($actor->id, 'use_authority_delegation', 'project', (int) $authority['project_id'],
            ['delegation_id' => $authority['delegation_id'], 'budget_revision_id' => $budgetId, 'version' => $version]);
    }

    private static function event(int $id, User $actor, int $projectId, string $action, int $version, string $reason): void
    {
        DB::table('engineering_authority_events')->insert(['delegation_id' => $id, 'actor_id' => $actor->id,
            'action' => $action, 'version' => $version, 'reason' => $reason, 'created_at' => now()]);
        WorkflowNotifications::record($projectId, $id, $version, $actor->id, $action.'_authority_delegation');
        Audit::record($actor->id, $action.'_authority_delegation', 'project', $projectId, ['delegation_id' => $id, 'version' => $version]);
    }
}
