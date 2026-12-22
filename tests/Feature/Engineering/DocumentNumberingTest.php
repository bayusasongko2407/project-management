<?php

namespace Tests\Feature\Engineering;

use App\Engineering\DocumentNumbering;
use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\ProjectInitiativeFixtures;
use Tests\Support\WorkManagementDatabase;
use Tests\TestCase;

final class DocumentNumberingTest extends TestCase
{
    use ProjectInitiativeFixtures;
    use WorkManagementDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
        config(['engineering.workflow_enabled' => true]);
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00', 'UTC'));
    }

    private function asUser(User $user): void
    {
        auth()->forgetGuards();
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    public function test_draft_preview_is_read_only_for_series_and_respects_effective_history(): void
    {
        $admin = User::factory()->create()->assignRole('administrator');
        $manager = User::factory()->create()->assignRole('engineering_manager')->givePermissionTo('settings.manage');
        $base = '/api/v1/core/numbering';
        $rule = ['format' => 'OPE/{calendar_year}/{month}/{sequence}', 'scope' => 'year_month', 'digits' => 3, 'start' => 7];
        $preview = ['kind' => 'ope', 'context' => ['calendar_year' => '2027', 'month' => '01'], 'definition' => $rule];
        $this->asUser($manager);
        $this->postJson("$base/preview", $preview, $this->key())->assertForbidden();
        $this->postJson($base, [], $this->key())->assertForbidden();
        $this->asUser($admin);
        $this->postJson("$base/preview", $preview, $this->key())->assertOk()
            ->assertJsonPath('data.number', 'OPE/2027/01/007')->assertJsonPath('data.config_id', null)
            ->assertJsonPath('data.scope', 'ope:2027:01');
        $this->assertDatabaseCount('engineering_number_configs', 0);
        $this->assertDatabaseCount('engineering_number_sequences', 0);
        $this->assertDatabaseCount('engineering_number_issues', 0);
        $this->postJson("$base/preview", array_replace($preview, ['definition' => ['format' => '{unknown}/{sequence}'] + $rule]), $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('definition.format');
        $this->postJson("$base/preview", array_replace($preview, ['definition' => ['start' => 1000] + $rule]), $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('definition.start');

        $issue = fn (int $subject) => DB::transaction(fn () => DocumentNumbering::issue('ope', $subject, [], $admin->id));
        $this->postJson($base, $rule + ['kind' => 'ope', 'effective_at' => '2026-12-01 00:00:00', 'reason' => 'Versi pertama'], $this->key())->assertCreated();
        $this->postJson($base, array_replace($rule, ['format' => 'V2/{calendar_year}/{month}/{sequence}']) + [
            'kind' => 'ope', 'effective_at' => '2027-01-01 00:00:00', 'reason' => 'Versi terjadwal',
        ], $this->key())->assertCreated();
        $this->assertSame('OPE/2026/12/007', $issue(1));
        $this->assertSame('OPE/2026/12/008', $issue(2));
        $this->travelTo(Carbon::parse('2027-01-01 00:00:00', 'UTC'));
        $this->assertSame('V2/2027/01/007', $issue(3));
        $this->assertSame('OPE/2026/12/007', $issue(1));

        $this->postJson("$base/preview", [
            'kind' => 'ope', 'context' => [], 'definition' => array_replace($rule, ['scope' => 'global', 'format' => 'OPE/2026/12/{sequence}']),
        ], $this->key())->assertConflict();
        $this->assertDatabaseCount('engineering_number_issues', 3);
        $this->getJson('/api/v1/core/settings')->assertOk()
            ->assertJsonPath('data.numbering.0.version', 2)->assertJsonPath('data.numbering.0.actor_name', $admin->name)
            ->assertJsonPath('data.numbering.1.reason', 'Versi pertama');
        $this->asUser($manager);
        $this->getJson('/api/v1/core/settings')->assertForbidden();
    }

    public function test_budget_preview_uses_master_unit_and_old_issue_register_then_issues_at_approval(): void
    {
        $admin = User::factory()->create()->assignRole('administrator');
        $manager = User::factory()->create()->assignRole('engineering_manager');
        $leader = User::factory()->create()->assignRole('project_leader');
        $outside = User::factory()->create()->assignRole('project_leader');
        $this->asUser($admin);
        $plant = DB::table('engineering_plants')->where('code', 'SJA-IV')->value('id');
        $division = $this->postJson('/api/v1/core/organizations/divisions', [
            'code' => 'OPS', 'name' => 'Operasional fixture', 'plant_id' => $plant, 'active' => true, 'reason' => 'Fixture',
        ], $this->key())->assertOk()->json('data.id');
        $department = $this->postJson('/api/v1/core/organizations/departments', [
            'code' => 'ENG', 'name' => 'Engineering fixture', 'division_id' => $division, 'active' => true, 'reason' => 'Fixture',
        ], $this->key())->assertOk()->json('data.id');
        $this->putJson('/api/v1/core/settings/default_department_id', ['version' => 1, 'value' => $department, 'reason' => 'Fixture'], $this->key())->assertOk();
        foreach (['project' => ['PRJ/{sequence}', 'global'], 'budget' => ['{category} {year}-{sequence}', 'category_plant_year']] as $kind => [$format, $scope]) {
            $this->postJson('/api/v1/core/numbering', [
                'kind' => $kind, 'format' => $format, 'scope' => $scope, 'digits' => 2, 'start' => 1,
                'effective_at' => '2026-01-01 00:00:00', 'reason' => 'Fixture',
            ], $this->key())->assertCreated();
        }
        $this->postJson('/api/v1/core/numbering', [
            'kind' => 'budget', 'format' => '{budget_prefix}{budget_year}-{sequence}', 'scope' => 'category_plant_year',
            'digits' => 2, 'start' => 1, 'effective_at' => '2026-01-02 00:00:00', 'reason' => 'Ambiguous historical format',
        ], $this->key())->assertUnprocessable()->assertJsonValidationErrors('format');
        $this->postJson('/api/v1/core/numbering/preview', [
            'kind' => 'budget', 'context' => ['plant_id' => $plant, 'category' => 'NC', 'year' => '2027'],
        ], $this->key())->assertOk()->assertJsonPath('data.number', 'NC4ENG 27-01');
        $this->postJson('/api/v1/core/numbering/preview', [
            'kind' => 'budget', 'context' => ['plant_id' => DB::table('engineering_plants')->where('code', 'SJA-III')->value('id'), 'category' => 'NC', 'year' => '2027'],
        ], $this->key())->assertConflict();

        $this->asUser($leader);
        $project = (string) $this->seedInitiatedProject([
            'name' => 'Project Budget fixture', 'budget_year' => 2027, 'area_department_id' => $department,
            'location' => 'Lokasi', 'classification' => 'capex', 'target_date' => '2027-03-01',
        ])->id;
        $path = "/api/v1/core/materials/$project/budgets";
        $preview = "$path/preview?year=2027&category=NBME";
        $this->postJson("/api/v1/core/project/$project/actions/submit", ['version' => 1], $this->key())->assertOk();
        $this->asUser($manager);
        $this->postJson("/api/v1/core/project/$project/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->key())->assertOk();
        $year = $this->postJson('/api/v1/annual-budgets', ['year' => 2027], $this->key())->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/annual-budgets/$year/cap", ['version' => 1, 'cap_amount' => '100', 'reason' => 'Fixture cap'], $this->key())->assertOk();
        $this->getJson($preview)->assertForbidden();
        $this->asUser($outside);
        $this->getJson($preview)->assertNotFound();
        $this->asUser($leader);
        $this->getJson("$path/preview?year=2027&category=B")->assertConflict();

        $legacy = DB::table('engineering_official_budgets')->insertGetId([
            'project_id' => $project, 'funding_year_id' => $year, 'category' => 'ME', 'amount' => '20.00',
            'status' => 'approved', 'active' => true, 'code' => 'ME4 27-15', 'created_by' => $leader->id, 'reason' => 'Legacy fixture',
        ]);
        DB::table('engineering_number_issues')->insert([
            'kind' => 'budget', 'subject_id' => $legacy, 'config_id' => DB::table('engineering_number_configs')->where('kind', 'budget')->value('id'),
            'number' => 'ME4 27-15', 'actor_id' => $manager->id, 'created_at' => now(),
            'snapshot' => json_encode(['context' => ['plant' => 'OLD-IV', 'unit' => '4', 'year' => '27', 'sequence_category' => 'ME'], 'counter' => 15]),
        ]);

        $this->getJson($preview)->assertOk()->assertJsonPath('data.number', 'NBME4 27-16')->assertJsonPath('data.retained', false);
        $this->assertDatabaseMissing('engineering_number_sequences', ['scope_key' => 'budget:ME:unit-4:2027']);
        $this->getJson("$path/preview?year=2027&category=ME&previous_id=$legacy")->assertOk()
            ->assertJsonPath('data.number', 'ME4 27-15')->assertJsonPath('data.retained', true);
        $allocation = $this->postJson($path, ['year' => 2027, 'category' => 'NBME', 'amount' => '30', 'reason' => 'Fixture'], $this->key())->assertCreated()->json('data.id');
        $this->assertDatabaseMissing('engineering_number_sequences', ['scope_key' => 'budget:ME:unit-4:2027']);
        $this->asUser($manager);
        $this->postJson("$path/$allocation/action", ['action' => 'approve', 'version' => 1, 'reason' => 'Approved'], $this->key())->assertOk();

        $this->assertDatabaseHas('engineering_official_budgets', ['id' => $allocation, 'code' => 'NBME4 27-16', 'active' => true]);
        $this->assertDatabaseHas('engineering_number_sequences', ['scope_key' => 'budget:ME:unit-4:2027', 'counter' => 16]);
        $this->asUser($leader);
        $this->getJson("$path/preview?year=2027&category=ME")->assertOk()->assertJsonPath('data.number', 'ME4 27-17');
    }
}
