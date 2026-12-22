<?php

namespace Tests\Feature\Engineering;

use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class FinancialDashboardTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
    }

    public function test_company_and_assigned_project_metrics_export_with_the_same_scope(): void
    {
        $manager = $this->actor('engineering_manager');
        $analyst = $this->actor('engineering_analyst');
        $leader = $this->actor('project_leader');
        $first = $this->project($manager, $leader, '100% ledger');
        $second = $this->project($manager, $this->actor('project_leader'), 'Another portfolio project');
        DB::table('engineering_projects')->where('id', $first)->update(['code' => '=1+1']);
        $year = DB::table('engineering_funding_years')->insertGetId(['year' => 2026, 'cap_amount' => '1000.00', 'version' => 1, 'created_at' => now()]);
        $this->allocate($manager, $first, $year, '700.00');
        $this->allocate($manager, $second, $year, '100.00');
        $this->allocate($manager, $first, $year, '900.00', false);
        // Historical allocations still reserve annual cap but are not core project Budget.
        $revision = DB::table('engineering_budget_revisions')->insertGetId(['project_id' => $first, 'number' => 1, 'status' => 'approved', 'created_by' => $manager->id, 'approved_by' => $manager->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('engineering_budget_allocations')->insert(['funding_year_id' => $year, 'project_id' => $first, 'budget_revision_id' => $revision, 'amount' => '50.00']);
        $this->as($manager);
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()
            ->assertJsonPath('data.budget_idr', '800.00')->assertJsonPath('data.actual_idr', null)
            ->assertJsonPath('data.available_idr', null)->assertJsonPath('data.cap_idr', '1000.00')
            ->assertJsonPath('data.cap_allocated_idr', '850.00')->assertJsonPath('data.unallocated_cap_idr', '150.00')
            ->assertJsonPath('data.cap_available_idr', null)->assertJsonPath('data.projects', 2)
            ->assertJsonPath('data.integration.data_complete', false)->assertJsonPath('data.overbudget_projects', null);
        $this->getJson('/api/v1/dashboard/financial/projects?year=2026')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.budget_idr', '700.00')->assertJsonPath('data.0.available_idr', null);
        $export = $this->get('/api/v1/dashboard/financial/projects/export?year=2026&q=%25')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $csv = $export->streamedContent();
        $this->assertStringContainsString("'=1+1", $csv);
        $this->assertStringContainsString('700.00', $csv);
        $this->assertStringContainsString('Deferred/Disabled', $csv);
        $this->assertStringNotContainsString('Another portfolio project', $csv);
        $this->getJson('/api/v1/dashboard/financial/projects?year=2026&overbudget_only=1')->assertUnprocessable();
        $this->get('/api/v1/dashboard/financial/projects/export?year=2026&overbudget_only=1', ['Accept' => 'application/json'])->assertUnprocessable();
        foreach ([$leader] as $actor) {
            $this->as($actor);
            $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()
                ->assertJsonPath('data.scope', 'assigned_projects')->assertJsonPath('data.budget_idr', '700.00')
                ->assertJsonPath('data.unallocated_cap_idr', null)->assertJsonPath('data.cap_allocated_idr', null)->assertJsonPath('data.projects', 1);
            $this->assertStringNotContainsString('Another portfolio project', $this->get('/api/v1/dashboard/financial/projects/export?year=2026')->assertOk()->streamedContent());
        }
        $this->as($analyst);
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()
            ->assertJsonPath('data.scope', 'company')->assertJsonPath('data.budget_idr', '800.00')
            ->assertJsonPath('data.projects', 2)->assertJsonPath('data.unallocated_cap_idr', null);
        $this->assertStringContainsString('Another portfolio project', $this->get('/api/v1/dashboard/financial/projects/export?year=2026')->assertOk()->streamedContent());
        $this->as($this->actor('project_leader'));
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()->assertJsonPath('data.projects', 0);
        $this->as($this->actor('administrator'));
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()
            ->assertJsonPath('data.scope', 'company')->assertJsonPath('data.projects', 2)
            ->assertJsonPath('data.budget_idr', '800.00')->assertJsonPath('data.actual_idr', null);
        $this->getJson('/api/v1/dashboard/financial/projects?year=2026&q=Another')->assertOk()->assertJsonPath('meta.total', 1);
        $export = $this->get('/api/v1/dashboard/financial/projects/export?year=2026&q=Another')->assertOk()->streamedContent();
        $this->assertStringContainsString('Another portfolio project', $export);
        $this->assertStringNotContainsString('100% ledger', $export);
        foreach (['client', 'project_member', 'engineering_administration', 'engineering_fixed_asset'] as $role) {
            $this->as($this->actor($role));
            $this->getJson('/api/v1/dashboard/financial?year=2026')->assertForbidden();
            $this->get('/api/v1/dashboard/financial/projects/export?year=2026')->assertForbidden();
        }
    }

    public function test_recorded_spp_uses_historical_price_and_handoff_without_assuming_fulfillment(): void
    {
        $manager = $this->actor('engineering_manager');
        $analyst = $this->actor('engineering_analyst');
        $leader = $this->actor('project_leader');
        $project = $this->project($manager, $leader, 'Literal % fixture');
        $rab = DB::table('engineering_material_rabs')->insertGetId(['project_id' => $project, 'year' => 2026, 'created_at' => now(), 'updated_at' => now()]);
        $spp = DB::table('engineering_external_spps')->insertGetId(['project_id' => $project, 'number' => '=SPP1', 'document_date' => '2026-12-01', 'status' => 'approved', 'created_by' => $manager->id, 'reason' => 'Fixture', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([['25.50', true], [null, true], ['999.00', false]] as $index => [$price, $active]) {
            $item = DB::table('engineering_material_items')->insertGetId(['rab_id' => $rab, 'code' => 'M'.$index]);
            $version = DB::table('engineering_material_versions')->insertGetId(['item_id' => $item, 'number' => 1, 'description' => 'Fixture', 'required_date' => '2027-01-01', 'priority' => 'normal', 'quantity' => '4', 'unit' => 'unit', 'estimate_price' => $price, 'status' => 'superseded', 'created_by' => $manager->id, 'reason' => 'Fixture', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('engineering_external_spp_items')->insert(['spp_id' => $spp, 'item_id' => $item, 'item_version_id' => $version, 'quantity' => '2', 'snapshot' => json_encode(['external_record' => ['active' => $active]])]);
        }
        foreach (['2026-12-02', '2026-12-03'] as $date) {
            DB::table('engineering_material_events')->insert(['project_id' => $project, 'entity' => 'external_spp', 'entity_id' => $spp, 'event' => 'handoff', 'actor_id' => $manager->id, 'reason' => 'Fixture', 'snapshot' => json_encode(['handoff_date' => $date]), 'created_at' => now()]);
        }
        $this->as($manager);
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()->assertJsonPath('data.recorded_spp_known_idr', '51.00')->assertJsonPath('data.recorded_spp_unknown_items', 1)->assertJsonPath('data.pending_known_idr', null)->assertJsonPath('data.forecast_idr', null);
        $this->getJson('/api/v1/dashboard/financial/projects?year=2026&q=%25')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/dashboard/financial/projects?year=2026&q=_')->assertOk()->assertJsonPath('meta.total', 0);
        $this->as($analyst);
        $this->getJson('/api/v1/reports/procurement-aging')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.received_date', '2026-12-03')->assertJsonPath('data.0.outstanding_item_count', null)->assertJsonPath('data.0.follow_up_status', null);
        $this->getJson('/api/v1/reports/procurement-aging?received_through=2026-12-02')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/reports/procurement-aging?follow_up=due')->assertUnprocessable();
        $csv = $this->get('/api/v1/reports/procurement-aging/export')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->streamedContent();
        $this->assertStringContainsString("'=SPP1", $csv);
        $this->assertStringContainsString('Deferred/Disabled', $csv);
        $this->as($this->actor('engineering_analyst'));
        $this->getJson('/api/v1/reports/procurement-aging')->assertOk()->assertJsonPath('meta.total', 1);
        DB::table('engineering_external_spps')->where('id', $spp)->update(['status' => 'cancelled']);
        $this->as($manager);
        $this->getJson('/api/v1/dashboard/financial?year=2026')->assertOk()->assertJsonPath('data.recorded_spp_known_idr', '0.00')->assertJsonPath('data.recorded_spp_unknown_items', 0);
    }

    private function project(User $creator, User $leader, string $name): int
    {
        return DB::table('engineering_projects')->insertGetId([
            'code' => (string) Str::uuid(), 'leader_id' => $leader->id, 'created_by' => $creator->id,
            'name' => $name, 'department' => 'Fixture', 'location' => 'Plant', 'classification' => 'capex',
            'target_date' => '2027-01-01', 'status' => 'planning', 'approval_status' => 'approved', 'work_status' => 'in_progress',
            'version' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function allocate(User $manager, int $project, int $year, string $amount, bool $active = true): void
    {
        DB::table('engineering_official_budgets')->insert(['project_id' => $project, 'funding_year_id' => $year, 'category' => 'B', 'amount' => $amount, 'status' => 'approved', 'active' => $active, 'created_by' => $manager->id, 'approved_by' => $manager->id, 'reason' => 'Fixture', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }

    private function as(User $actor): void
    {
        Sanctum::actingAs($actor, ['engineering:api']);
    }
}
