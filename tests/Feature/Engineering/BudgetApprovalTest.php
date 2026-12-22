<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class BudgetApprovalTest extends TestCase
{
    use EngineeringRefreshDatabase;

    private User $manager;

    private User $leader;

    private User $analyst;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        $this->manager = User::factory()->create()->assignRole('engineering_manager');
        $this->leader = User::factory()->create()->assignRole('project_leader');
        $this->analyst = User::factory()->create()->assignRole('engineering_analyst');
    }

    private function as(User $user): void
    {
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function year(int $year, ?string $cap): int
    {
        $this->as($this->manager);
        $id = (int) $this->postJson('/api/v1/annual-budgets', ['year' => $year], $this->key())->assertCreated()->json('data.id');
        if ($cap !== null) {
            $this->postCap($id, $cap)->assertOk();
        }

        return $id;
    }

    private function postCap(int $id, string $amount, int $version = 1)
    {
        return $this->patchJson("/api/v1/annual-budgets/$id/cap", ['version' => $version, 'cap_amount' => $amount, 'reason' => 'Labelled fixture cap'], $this->key());
    }

    private function project(?User $leader = null): array
    {
        $leader ??= $this->leader;
        $client = User::factory()->create()->assignRole('client');
        $request = EngineeringRequest::create(['number' => (string) Str::uuid(), 'requester_id' => $client->id,
            'department' => 'Fixture', 'title' => 'Fixture', 'request_date' => '2026-12-14', 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Fixture',
            'priority' => 'normal', 'required_date' => '2027-01-01', 'status' => 'approved']);
        $project = EngineeringProject::create(['code' => (string) Str::uuid(), 'request_id' => $request->id,
            'client_id' => $client->id, 'leader_id' => $leader->id, 'name' => 'Fixture', 'department' => 'Fixture',
            'location' => 'Fixture', 'classification' => 'capex', 'target_date' => '2027-01-01', 'status' => 'planning']);
        $wbs = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01', 'title' => 'Fixture']);

        return [$project, $wbs];
    }

    private function item(EngineeringProject $project, EngineeringWbsNode $wbs, int $year, string $amount): string
    {
        return $this->postJson("/api/v1/projects/$project->id/budgets", ['funding_year_id' => $year,
            'wbs_id' => $wbs->id, 'code' => 'F-'.$year, 'description' => 'Labelled fixture', 'unit' => 'unit',
            'category' => 'Fixture', 'classification' => 'capex', 'quantity' => '1.0000', 'unit_price' => $amount], $this->key())
            ->assertCreated()->json('data.id');
    }

    private function pending(EngineeringProject $project, ?User $submitter = null): array
    {
        $this->as($submitter ?? $this->leader);
        $revision = $this->getJson("/api/v1/projects/$project->id/budget-revisions")->assertOk()->json('data.0');
        $submitted = $this->postJson('/api/v1/budgets/'.$revision['id'].'/submit', ['version' => $revision['version']], $this->key())->assertOk()->json('data');
        $this->as($this->analyst);

        return $this->postJson('/api/v1/budgets/'.$revision['id'].'/review', ['version' => $submitted['version'], 'decision' => 'recommend'], $this->key())->assertOk()->json('data');
    }

    private function decision(array $revision, string $decision = 'approve', ?array $key = null)
    {
        return $this->postJson('/api/v1/budgets/'.$revision['id'].'/decision', ['version' => $revision['version'], 'decision' => $decision, 'note' => 'Labelled fixture decision'], $key ?? $this->key());
    }

    public function test_approval_snapshot_revision_replacement_and_multi_year_rollup(): void
    {
        $year = $this->year(2027, '1000.00');
        $nextYear = $this->year(2028, '500.00');
        [$project, $wbs] = $this->project();
        $this->as($this->leader);
        $item = $this->item($project, $wbs, $year, '600.00');
        $this->item($project, $wbs, $nextYear, '200.00');
        $revision = $this->pending($project);
        $this->as($this->manager);
        $this->getJson('/api/v1/budget-approvals')->assertOk()->assertJsonPath('data.0.id', $revision['id']);
        $key = $this->key();
        $saved = $this->decision($revision, key: $key)->assertOk()->assertJsonPath('data.status', 'approved')->json();
        $this->decision($revision, key: $key)->assertExactJson($saved);
        $this->decision($revision)->assertConflict();
        $this->getJson('/api/v1/budget-approvals')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/annual-budgets?q=2027')->assertOk()->assertJsonPath('data.0.approved_project_total', '600.00')->assertJsonPath('data.0.unallocated_cap', '400.00');
        $snapshotPath = '/api/v1/budgets/'.$revision['id'].'/approval-snapshot';
        $snapshot = $this->getJson($snapshotPath)->assertOk()->assertJsonPath('data.hash_verified', true)->assertJsonPath('data.snapshot.items.0.amount', '600.00')->json();
        $this->assertSame($snapshot['data']['approval_hash'], hash('sha256', DB::table('engineering_budget_revisions')->where('id', $revision['id'])->value('approval_snapshot')));
        $this->getJson('/api/v1/audit/business?subject_type=project&subject_id='.$project->id)->assertOk()->assertJsonPath('data.0.action', 'approve_budget');
        $this->as($this->leader);
        $this->patchJson('/api/v1/budget-lines/'.$item, ['version' => 1, 'unit_price' => '700.00'], $this->key())->assertConflict();
        $this->getJson('/api/v1/notifications/budgets')->assertOk()->assertJsonPath('data.0.event', 'approve');
        $draft = $this->postJson('/api/v1/budgets/'.$revision['id'].'/revisions', ['version' => $saved['data']['version']], $this->key())->assertCreated()->json('data');
        $newItem = $this->getJson("/api/v1/projects/$project->id/budgets?revision_id=".$draft['id'])->assertOk()->json('data.0');
        $this->patchJson('/api/v1/budget-lines/'.$newItem['id'], ['version' => 1, 'unit_price' => '700.00'], $this->key())->assertOk();
        $new = $this->pending($project);
        $this->as($this->manager);
        $this->decision($new)->assertOk();
        $this->getJson('/api/v1/annual-budgets?q=2027')->assertOk()->assertJsonPath('data.0.approved_project_total', '700.00')->assertJsonPath('data.0.unallocated_cap', '300.00');
        $this->getJson($snapshotPath)->assertExactJson($snapshot);
        $this->assertDatabaseCount('engineering_budget_allocations', 2);
    }

    public function test_cap_failure_rolls_back_all_years_and_cap_cannot_underfund_approved_rollup(): void
    {
        $year = $this->year(2027, '1000.00');
        $nextYear = $this->year(2028, null);
        [$project, $wbs] = $this->project();
        $this->as($this->leader);
        $this->item($project, $wbs, $year, '100.00');
        $this->item($project, $wbs, $nextYear, '200.00');
        $revision = $this->pending($project);
        $this->as($this->manager);
        $this->decision($revision)->assertUnprocessable()->assertJsonValidationErrors('cap_amount');
        $this->assertDatabaseCount('engineering_budget_allocations', 0);
        $this->assertDatabaseHas('engineering_budget_revisions', ['id' => $revision['id'], 'status' => 'pending_approval', 'approval_hash' => null]);
        $this->postCap($nextYear, '100.00')->assertOk();
        $this->decision($revision)->assertUnprocessable();
        $this->postCap($nextYear, '300.00', 2)->assertOk();
        $this->decision($revision)->assertOk();
        $this->postCap($year, '99.00', 2)->assertUnprocessable();
        $this->postCap($year, '999.00', 1)->assertConflict();
        $this->getJson("/api/v1/annual-budgets/$year/cap-history")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.cap_amount', '1000.00');
    }

    public function test_self_approval_and_permission_bypass_are_denied_and_alternate_manager_can_approve(): void
    {
        $year = $this->year(2027, '1000.00');
        $this->manager->assignRole('project_leader');
        [$project, $wbs] = $this->project($this->manager);
        $this->as($this->manager);
        $this->item($project, $wbs, $year, '100.00');
        $revision = $this->pending($project, $this->manager);
        $this->as($this->manager);
        $this->getJson('/api/v1/budget-approvals')->assertOk()->assertJsonCount(0, 'data');
        $this->decision($revision)->assertForbidden();
        $this->decision($revision, 'return')->assertForbidden();
        $admin = User::factory()->create()->assignRole('administrator')->givePermissionTo('budget.approve');
        $this->as($admin);
        $this->decision($revision)->assertForbidden();
        $this->as($this->analyst);
        $this->decision($revision)->assertForbidden();
        $this->postCap($year, '2000.00', 2)->assertForbidden();
        $alternate = User::factory()->create()->assignRole('engineering_manager');
        $this->as($alternate);
        $this->decision($revision)->assertOk();
        $this->as(User::findOrFail($project->client_id));
        $this->getJson('/api/v1/budget-approvals')->assertForbidden();
        $this->getJson('/api/v1/budgets/'.$revision['id'].'/approval-snapshot')->assertForbidden();
    }

    public function test_return_reject_require_reasons_and_preserve_previous_active_approval(): void
    {
        $year = $this->year(2027, '1000.00');
        [$project, $wbs] = $this->project();
        $this->as($this->leader);
        $this->item($project, $wbs, $year, '100.00');
        $revision = $this->pending($project);
        $this->as($this->manager);
        $approved = $this->decision($revision)->assertOk()->json('data');
        $this->as($this->leader);
        $this->postJson('/api/v1/budgets/'.$approved['id'].'/revisions', ['version' => $approved['version']], $this->key())->assertCreated();
        $pending = $this->pending($project);
        $this->as($this->manager);
        $this->postJson('/api/v1/budgets/'.$pending['id'].'/decision', ['version' => $pending['version'], 'decision' => 'reject'], $this->key())->assertUnprocessable();
        $returned = $this->decision($pending, 'return')->assertOk()->assertJsonPath('data.status', 'revision_required')->json('data');
        $this->as($this->leader);
        $this->postJson('/api/v1/budgets/'.$returned['id'].'/revisions', ['version' => $returned['version']], $this->key())->assertCreated();
        $pending = $this->pending($project);
        $this->as($this->manager);
        $this->decision($pending, 'reject')->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->assertDatabaseHas('engineering_budget_allocations', ['project_id' => $project->id, 'budget_revision_id' => $approved['id'], 'amount' => '100.00']);
        $this->getJson('/api/v1/budgets/'.$approved['id'].'/approval-snapshot')->assertOk();
    }

    public function test_draft_creator_cannot_approve_after_a_different_leader_submits(): void
    {
        $year = $this->year(2027, '1000.00');
        $this->manager->assignRole('project_leader');
        [$project, $wbs] = $this->project($this->manager);
        $this->as($this->manager);
        $this->item($project, $wbs, $year, '100.00');
        DB::table('engineering_projects')->where('id', $project->id)->update(['leader_id' => $this->leader->id]);
        $revision = $this->pending($project);
        $this->as($this->manager);
        $this->getJson('/api/v1/budget-approvals')->assertOk()->assertJsonCount(0, 'data');
        $this->decision($revision)->assertForbidden();
    }

    public function test_snapshot_is_scoped_and_tampered_evidence_is_rejected(): void
    {
        $year = $this->year(2027, '1000.00');
        [$project, $wbs] = $this->project();
        $this->as($this->leader);
        $this->item($project, $wbs, $year, '100.00');
        $revision = $this->pending($project);
        $path = '/api/v1/budgets/'.$revision['id'].'/approval-snapshot';
        $this->as($this->manager);
        $this->getJson($path)->assertConflict();
        $this->decision($revision)->assertOk();
        $this->as(User::factory()->create()->assignRole('project_leader'));
        $this->getJson($path)->assertNotFound();
        $this->as($this->manager);
        DB::table('engineering_budget_revisions')->where('id', $revision['id'])->update(['approval_snapshot' => '{}']);
        $this->getJson($path)->assertStatus(503);
    }

    public function test_legacy_pending_rab_requires_a_tracked_revision_before_approval(): void
    {
        $year = $this->year(2027, '1000.00');
        [$project, $wbs] = $this->project();
        $this->as($this->leader);
        $this->item($project, $wbs, $year, '100.00');
        $revision = $this->pending($project);
        DB::table('engineering_budget_revisions')->where('id', $revision['id'])->update(['created_by' => null]);
        $this->as($this->manager);
        $this->decision($revision)->assertConflict();
        $returned = $this->decision($revision, 'return')->assertOk()->json('data');
        $this->as($this->leader);
        $this->postJson('/api/v1/budgets/'.$returned['id'].'/revisions', ['version' => $returned['version']], $this->key())->assertCreated();
        $tracked = $this->pending($project);
        $this->as($this->manager);
        $this->decision($tracked)->assertOk();
    }

    public function test_missing_migration_keeps_legacy_reads_and_blocks_new_commands(): void
    {
        $year = $this->year(2027, null);
        $this->as($this->manager);
        // Keep the real schema connection for all unrelated readiness checks.
        $schema = \Mockery::mock(Schema::getFacadeRoot())->makePartial();
        $schema->shouldReceive('hasTable')->with('engineering_budget_allocations')->andReturn(false);
        Schema::swap($schema);
        $this->getJson('/api/v1/annual-budgets')->assertOk()->assertJsonPath('data.0.approval_available', false)->assertJsonPath('data.0.cap_amount', null);
        $this->postCap($year, '100.00')->assertStatus(503);
        $this->getJson('/api/v1/budget-approvals')->assertStatus(503);
    }
}
