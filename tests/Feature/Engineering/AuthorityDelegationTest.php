<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class AuthorityDelegationTest extends TestCase
{
    use EngineeringRefreshDatabase;

    private User $grantor;

    private User $delegate;

    private User $leader;

    private EngineeringProject $project;

    private EngineeringWbsNode $wbs;

    private int $year;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-14T12:00:00Z'));
        $this->grantor = User::factory()->create()->assignRole('engineering_manager');
        $this->delegate = User::factory()->create()->assignRole('engineering_manager');
        $this->leader = User::factory()->create()->assignRole('project_leader');
        $client = User::factory()->create()->assignRole('client');
        $request = EngineeringRequest::create(['number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Fixture',
            'title' => 'Fixture', 'request_date' => '2026-12-14', 'background' => 'Fixture', 'current_condition' => 'Fixture',
            'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Fixture', 'priority' => 'normal',
            'required_date' => '2027-01-01', 'status' => 'approved']);
        $this->project = EngineeringProject::create(['code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id,
            'leader_id' => $this->leader->id, 'name' => 'Fixture', 'department' => 'Fixture', 'location' => 'Fixture',
            'classification' => 'capex', 'target_date' => '2027-01-01', 'status' => 'planning']);
        $this->wbs = EngineeringWbsNode::create(['project_id' => $this->project->id, 'code' => '01', 'title' => 'Fixture']);
        $this->year = DB::table('engineering_funding_years')->insertGetId(['year' => 2027, 'cap_amount' => '1000.00', 'created_at' => now()]);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function as(User $user): void
    {
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function path(): string
    {
        return '/api/v1/projects/'.$this->project->id.'/authority-delegations';
    }

    private function input(array $replace = []): array
    {
        return array_replace(['delegate_id' => $this->delegate->id, 'starts_at' => now()->subMinute()->toIso8601String(),
            'ends_at' => now()->addHour()->toIso8601String(), 'reason' => 'Labelled delegated-authority fixture', 'password' => 'password'], $replace);
    }

    private function grant(array $replace = []): string
    {
        $this->as($this->grantor);

        return $this->postJson($this->path(), $this->input($replace), $this->key())->assertCreated()->json('data.id');
    }

    private function pending(?User $creator = null): string
    {
        $number = DB::table('engineering_budget_revisions')->where('project_id', $this->project->id)->max('number') + 1;
        $id = DB::table('engineering_budget_revisions')->insertGetId(['project_id' => $this->project->id, 'number' => $number,
            'status' => 'pending_approval', 'version' => 1, 'submitted_by' => ($creator ?? $this->leader)->id,
            'created_by' => ($creator ?? $this->leader)->id, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $line = DB::table('engineering_budget_lines')->insertGetId(['project_id' => $this->project->id, 'funding_year_id' => $this->year, 'code' => 'F-'.$number]);
        DB::table('engineering_budget_items')->insert(['budget_revision_id' => $id, 'budget_line_id' => $line, 'wbs_id' => $this->wbs->id,
            'description' => 'Labelled pending RAB fixture', 'unit' => 'unit', 'category' => 'Fixture', 'classification' => 'capex',
            'quantity' => '1.0000', 'unit_price' => '100.00', 'amount' => '100.00', 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);

        return (string) $id;
    }

    private function decide(string $budget, string $grant, string $decision = 'approve', ?array $key = null)
    {
        return $this->postJson('/api/v1/budgets/'.$budget.'/decision', ['version' => 1, 'decision' => $decision, 'note' => 'Labelled fixture decision', 'delegation_id' => $grant], $key ?? $this->key());
    }

    public function test_creation_replay_candidates_privacy_and_party_scoped_lists(): void
    {
        $this->as($this->grantor);
        $key = $this->key();
        $first = $this->postJson($this->path(), $this->input(), $key)->assertCreated()->json();
        $this->postJson($this->path(), $this->input(), $key)->assertExactJson($first);
        $this->postJson($this->path(), $this->input(), $this->key())->assertUnprocessable();
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.0.state', 'active')->assertJsonPath('data.0.scope', 'budget.decision')
            ->assertJsonMissingPath('data.0.grantor_account_version')->assertJsonMissingPath('data.0.password');
        $this->getJson('/api/v1/projects/'.$this->project->id.'/authority-delegates')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $this->delegate->id)->assertJsonMissingPath('data.0.email');
        $this->as(User::factory()->create()->assignRole('engineering_manager'));
        $this->getJson($this->path())->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/authority-delegations/'.$first['data']['id'].'/history')->assertNotFound();
        $this->as($this->delegate);
        $this->getJson($this->path().'?direction=incoming&active_only=1')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonPath('data.0.event', 'create_authority_delegation');
        $this->assertDatabaseCount('engineering_authority_delegations', 1);
        $this->assertDatabaseCount('engineering_authority_events', 1);
    }

    public function test_delegated_approval_has_immutable_authority_snapshot_history_and_replay(): void
    {
        $grant = $this->grant();
        $budget = $this->pending();
        $this->as($this->delegate);
        $key = $this->key();
        $saved = $this->decide($budget, $grant, key: $key)->assertOk()->assertJsonPath('data.status', 'approved')->json();
        $this->decide($budget, $grant, key: $key)->assertExactJson($saved);
        $this->assertDatabaseCount('engineering_authority_uses', 1);
        $this->getJson('/api/v1/budgets/'.$budget.'/approval-snapshot')->assertOk()->assertJsonPath('data.hash_verified', true)
            ->assertJsonPath('data.snapshot.authority.principal_id', (string) $this->grantor->id)->assertJsonPath('data.snapshot.authority.delegate_id', (string) $this->delegate->id);
        $this->getJson('/api/v1/budgets/'.$budget.'/history')->assertOk()->assertJsonPath('data.0.authority.delegation_id', $grant);
        $this->getJson('/api/v1/authority-delegations/'.$grant.'/history')->assertOk()->assertJsonPath('data.0.kind', 'use')->assertJsonPath('data.0.decision', 'approve');
        $this->as($this->grantor);
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonPath('data.0.event', 'use_authority_delegation');
    }

    public function test_revocation_requires_grantor_password_and_version_then_blocks_use(): void
    {
        $grant = $this->grant();
        $budget = $this->pending();
        $route = '/api/v1/authority-delegations/'.$grant.'/revoke';
        $body = ['version' => 1, 'reason' => 'Labelled revocation fixture', 'password' => 'password'];
        $this->as($this->delegate);
        $this->postJson($route, $body, $this->key())->assertForbidden();
        $this->as($this->grantor);
        $this->postJson($route, array_replace($body, ['password' => 'wrong-fixture']), $this->key())->assertUnprocessable();
        $this->postJson($route, array_replace($body, ['version' => 2]), $this->key())->assertConflict();
        $key = $this->key();
        $saved = $this->postJson($route, $body, $key)->assertOk()->json();
        $this->postJson($route, $body, $key)->assertExactJson($saved);
        $this->as($this->delegate);
        $this->decide($budget, $grant)->assertConflict();
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.0.state', 'revoked');
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonPath('data.0.event', 'revoke_authority_delegation');
        $this->assertDatabaseCount('engineering_authority_uses', 0);
    }

    public function test_scheduled_start_is_inclusive_and_end_exclusive(): void
    {
        $grant = $this->grant(['starts_at' => '2026-12-14T12:10:00Z', 'ends_at' => '2026-12-14T12:20:00Z']);
        $budget = $this->pending();
        $this->as($this->delegate);
        $this->decide($budget, $grant)->assertConflict();
        $this->travelTo(Carbon::parse('2026-12-14T12:10:00Z'));
        $this->decide($budget, $grant)->assertOk();
        $next = $this->pending();
        $this->travelTo(Carbon::parse('2026-12-14T12:20:00Z'));
        $this->decide($next, $grant)->assertConflict();
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.0.state', 'expired');
    }

    public function test_grantor_and_delegate_changes_invalidate_without_granting_new_permissions(): void
    {
        $grant = $this->grant();
        $budget = $this->pending();
        $this->as($this->delegate);
        DB::table('users')->where('id', $this->grantor->id)->update(['active' => false]);
        $this->decide($budget, $grant)->assertConflict();
        DB::table('users')->where('id', $this->grantor->id)->update(['active' => true, 'engineering_account_version' => 2]);
        $this->decide($budget, $grant)->assertConflict();
        DB::table('users')->where('id', $this->grantor->id)->update(['engineering_account_version' => 1]);
        DB::table('users')->where('id', $this->delegate->id)->update(['engineering_account_version' => 2]);
        $this->as($this->delegate->fresh());
        $this->decide($budget, $grant)->assertConflict();
        $this->getJson($this->path().'?active_only=1')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('engineering_budget_revisions', ['id' => $budget, 'status' => 'pending_approval']);
        DB::table('users')->where('id', $this->delegate->id)->update(['engineering_account_version' => 1]);
        $this->grantor->syncRoles(['project_leader']);
        $this->as($this->delegate->fresh());
        $this->decide($budget, $grant)->assertConflict();
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.0.state', 'invalid_account');
    }

    public function test_delegation_does_not_bypass_self_approval_or_principal_self_approval(): void
    {
        $grant = $this->grant();
        $budget = $this->pending($this->grantor);
        $this->as($this->delegate);
        $this->decide($budget, $grant)->assertForbidden();
        // A different Manager may still review independently on their existing authority.
        $this->postJson('/api/v1/budgets/'.$budget.'/decision', ['version' => 1, 'decision' => 'approve'], $this->key())->assertOk();
        $own = $this->pending($this->delegate);
        $this->decide($own, $grant)->assertForbidden();
        $this->assertDatabaseCount('engineering_authority_uses', 0);
    }

    public function test_wrong_project_recipient_and_privileged_admin_cannot_use_delegation(): void
    {
        $grant = $this->grant();
        $budget = $this->pending();
        $this->as($this->grantor);
        $this->decide($budget, $grant)->assertForbidden();
        $other = User::factory()->create()->assignRole('engineering_manager');
        $this->as($other);
        $this->decide($budget, $grant)->assertNotFound();
        $admin = User::factory()->create()->assignRole('administrator')->givePermissionTo(['budget.approve', 'budget.view', 'projects.view']);
        $this->as($admin);
        $this->postJson($this->path(), $this->input(), $this->key())->assertForbidden();
        $this->as($this->leader);
        $this->getJson($this->path())->assertForbidden();
        $request = EngineeringRequest::findOrFail($this->project->request_id)->replicate();
        $request->number = (string) Str::uuid();
        $request->save();
        $otherProject = $this->project->replicate();
        $otherProject->code = (string) Str::uuid();
        $otherProject->request_id = $request->id;
        $otherProject->save();
        DB::table('engineering_authority_delegations')->where('id', $grant)->update(['project_id' => $otherProject->id]);
        $this->as($this->delegate);
        $this->decide($budget, $grant)->assertNotFound();
    }

    public function test_validation_password_role_dates_and_missing_schema_are_safe(): void
    {
        $this->as($this->grantor);
        foreach ([['password' => 'wrong'], ['delegate_id' => $this->grantor->id], ['delegate_id' => $this->leader->id],
            ['starts_at' => '2026-12-14T12:00:00'], ['ends_at' => '2026-12-14T11:00:00Z']] as $invalid) {
            $this->postJson($this->path(), $this->input($invalid), $this->key())->assertUnprocessable();
        }
        $schema = \Mockery::mock(Schema::getFacadeRoot())->makePartial();
        $schema->shouldReceive('hasTable')->with('engineering_budget_allocations')->andReturn(false);
        Schema::swap($schema);
        $this->getJson($this->path())->assertStatus(503);
        $this->assertDatabaseCount('engineering_authority_delegations', 0);
    }

    public function test_candidate_search_treats_percent_as_literal_and_excludes_nonmanagers(): void
    {
        $literal = User::factory()->create(['name' => 'Literal% Manager'])->assignRole('engineering_manager');
        User::factory()->create(['name' => 'LiteralX Manager'])->assignRole('engineering_manager');
        User::factory()->create(['name' => 'Literal% Member'])->assignRole('project_member');
        $this->as($this->grantor);
        $this->getJson('/api/v1/projects/'.$this->project->id.'/authority-delegates?q=Literal%25&per_page=1')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', (string) $literal->id)->assertJsonMissingPath('data.0.email');
    }

    public function test_direct_budget_decision_remains_available_before_doa_migration(): void
    {
        $budget = $this->pending();
        $this->as($this->delegate);
        $schema = \Mockery::mock(Schema::getFacadeRoot())->makePartial();
        $schema->shouldReceive('hasTable')->with('engineering_authority_delegations')->andReturn(false);
        Schema::swap($schema);
        $this->getJson('/api/v1/projects/'.$this->project->id.'/budgets?revision_id='.$budget)->assertOk()
            ->assertJsonPath('summary.approval_available', true)->assertJsonPath('summary.delegation_available', false);
        $this->getJson($this->path())->assertStatus(503);
        $this->postJson('/api/v1/budgets/'.$budget.'/decision', ['version' => 1, 'decision' => 'approve'], $this->key())->assertOk();
    }

    public function test_password_confirmation_uses_current_locked_account_hash(): void
    {
        DB::table('users')->where('id', $this->grantor->id)->update(['password' => Hash::make('new-labelled-fixture')]);
        $this->as($this->grantor);
        $this->postJson($this->path(), $this->input(), $this->key())->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson($this->path(), $this->input(['password' => 'new-labelled-fixture']), $this->key())->assertCreated();
    }

    public function test_explicit_future_period_is_not_limited_by_timestamp_2038_storage(): void
    {
        $grant = $this->grant(['starts_at' => '2099-01-01T00:00:00Z', 'ends_at' => '2099-01-02T00:00:00Z']);
        $this->getJson($this->path())->assertOk()->assertJsonPath('data.0.id', $grant)->assertJsonPath('data.0.state', 'scheduled')
            ->assertJsonPath('data.0.ends_at', '2099-01-02T00:00:00.000000Z');
    }

    public function test_repeated_uses_across_revisions_have_distinct_notices_and_return_history(): void
    {
        $grant = $this->grant();
        $budget = $this->pending();
        $this->as($this->delegate);
        $this->decide($budget, $grant, 'return')->assertOk();
        $next = $this->pending();
        $this->decide($next, $grant, 'reject')->assertOk();
        $this->assertDatabaseCount('engineering_authority_uses', 2);
        $this->as($this->grantor);
        $this->getJson('/api/v1/notifications/workflows')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/authority-delegations/'.$grant.'/history')->assertOk()->assertJsonPath('meta.total', 3);
        $this->assertDatabaseCount('engineering_budget_allocations', 0);
    }
}
