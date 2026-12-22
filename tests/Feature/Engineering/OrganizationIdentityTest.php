<?php

namespace Tests\Feature\Engineering;

use App\Engineering\Organization;
use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\Support\ProjectInitiativeFixtures;
use Tests\TestCase;

final class OrganizationIdentityTest extends TestCase
{
    use EngineeringRefreshDatabase;
    use ProjectInitiativeFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
    }

    private function asUser(User $user): void
    {
        auth()->forgetGuards();
        $user->refresh();
        $this->actingAs($user, 'web')->withSession(['engineering_account_version' => $user->engineering_account_version]);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function branch(): array
    {
        $plant = DB::table('engineering_plants')->where('code', 'SJA-II')->value('id');
        $division = $this->postJson('/api/v1/core/organizations/divisions', [
            'plant_id' => $plant, 'code' => 'OPS', 'name' => 'Operasional Karawang', 'active' => true, 'reason' => 'Fixture',
        ], $this->key())->assertOk()->json('data.id');
        $department = $this->postJson('/api/v1/core/organizations/departments', [
            'division_id' => $division, 'code' => 'ENG', 'name' => 'Engineering', 'active' => true, 'reason' => 'Fixture',
        ], $this->key())->assertOk()->json('data.id');

        return [$plant, $division, $department];
    }

    private function draft(): array
    {
        return [
            'title' => 'OPE fixture', 'background' => 'Latar belakang', 'current_condition' => 'Kondisi awal',
            'expected_condition' => 'Hasil', 'location' => 'Lokasi', 'priority' => 'normal', 'required_date' => '2027-03-01',
        ];
    }

    public function test_seed_and_default_are_configurable_without_rewriting_project_organization(): void
    {
        $this->assertSame([
            'SJA-I' => 'SJA 1', 'SJA-II' => 'SJA 2', 'SJA-III' => 'SJA 3', 'SJA-IV' => 'SJA 5',
        ], DB::table('engineering_plants')->orderBy('code')->pluck('budget_prefix', 'code')->all());
        $this->assertDatabaseCount('engineering_divisions', 1);
        $this->assertDatabaseCount('engineering_departments', 1);
        $default = Organization::setting('default_department_id');
        $original = Organization::snapshot($default);
        $this->assertSame(['SJA-I', 'OPS', 'ENG'], [$original['plant_code'], $original['division_code'], $original['department_code']]);

        $manager = User::factory()->create()->assignRole('engineering_manager');
        $admin = User::factory()->create()->assignRole('administrator');
        $this->asUser($manager);
        $header = [
            'name' => 'Project fixture', 'budget_year' => 2027, 'area_department_id' => $default,
            'location' => 'Lokasi', 'classification' => 'capex', 'target_date' => '2027-03-01',
        ];
        $project = $this->seedHistoricalProjectDraft($manager, $header);

        $this->asUser($admin);
        $master = ['code' => 'ENG', 'name' => 'Engineering', 'active' => false, 'reason' => 'Fixture', 'version' => 1, 'division_id' => $original['division_id']];
        $this->patchJson("/api/v1/core/organizations/departments/$default", $master, $this->key())->assertConflict();
        $this->patchJson("/api/v1/departments/$default", ['version' => 1, 'active' => false], $this->key())->assertConflict();
        $this->patchJson('/api/v1/core/organizations/divisions/'.$original['division_id'], [
            'code' => 'OPS', 'name' => 'Operational', 'active' => false, 'reason' => 'Fixture', 'version' => 1, 'plant_id' => $original['plant_id'],
        ], $this->key())->assertConflict();
        [, , $newDepartment] = $this->branch();
        $setting = '/api/v1/core/settings/default_department_id';
        $this->putJson($setting, ['value' => $newDepartment, 'version' => 1, 'reason' => 'Pindah default'], $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->putJson($setting, ['value' => $default, 'version' => 1, 'reason' => 'Versi lama'], $this->key())->assertConflict();
        $this->patchJson("/api/v1/core/organizations/departments/$default", $master, $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->seed(EngineeringOrganizationSeeder::class);
        $this->assertSame((int) $newDepartment, Organization::setting('default_department_id'));
        $this->assertDatabaseHas('engineering_departments', ['id' => $default, 'active' => false, 'version' => 2]);

        $this->asUser($manager);
        $this->getJson('/api/v1/core/options')->assertOk()->assertJsonPath('data.organization.plant_code', 'SJA-II');
        $leader = User::factory()->create(['active' => true])->assignRole('project_leader');
        $this->postJson('/api/v1/core/project', $header + ['leader_id' => $leader->id], $this->key())->assertUnprocessable()->assertJsonValidationErrors('area_department_id');
        $this->asUser($manager);
        $this->patchJson("/api/v1/core/project/$project", array_replace($header, ['location' => 'Lokasi baru', 'version' => 1, 'reason' => 'Lokasi diperbarui']), $this->key())->assertOk();
        $this->getJson("/api/v1/core/project/$project")->assertOk()
            ->assertJsonPath('data.organization', $original)->assertJsonPath('data.location', 'Lokasi baru');
    }

    public function test_master_validates_all_ancestors_versions_and_administrator_role(): void
    {
        $admin = User::factory()->create()->assignRole('administrator');
        $manager = User::factory()->create()->assignRole('engineering_manager');
        $manager->givePermissionTo(['users.manage', 'settings.manage', 'roles.manage']);
        $this->asUser($manager);
        $this->getJson('/api/v1/core/organizations')->assertForbidden();
        $this->postJson('/api/v1/core/organizations/plants', [], $this->key())->assertForbidden();
        $this->putJson('/api/v1/core/settings/default_department_id', [], $this->key())->assertForbidden();
        $this->postJson('/api/v1/users', [], $this->key())->assertForbidden();
        $this->patchJson("/api/v1/users/$admin->id/roles", [], $this->key())->assertForbidden();
        $this->get('/work/accounts')->assertForbidden();

        $this->asUser($admin);
        $this->getJson('/api/v1/core/organizations')->assertOk()->assertJsonPath('data.plants.0.active', true);
        $plant = ['code' => 'SITE', 'budget_prefix' => 'SITE 1', 'name' => 'Site', 'address' => 'Alamat site', 'active' => true, 'reason' => 'Fixture'];
        $this->postJson('/api/v1/core/organizations/plants', $plant, $this->key())->assertOk();
        $this->postJson('/api/v1/core/organizations/plants', $plant, $this->key())->assertUnprocessable()->assertJsonValidationErrors('code');

        $default = Organization::snapshot(Organization::setting('default_department_id'));
        $this->patchJson('/api/v1/core/organizations/plants/'.$default['plant_id'], array_replace($plant, ['code' => 'SJA-I', 'active' => false, 'version' => 1]), $this->key())->assertConflict();

        [$plantId, $division, $department] = $this->branch();
        $branchPlant = array_replace($plant, ['code' => 'SJA-II', 'budget_prefix' => 'SJA 2', 'active' => false, 'version' => 1]);
        $this->patchJson("/api/v1/core/organizations/plants/$plantId", $branchPlant, $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson("/api/v1/core/organizations/plants/$plantId", $branchPlant, $this->key())->assertConflict();
        $new = ['division_id' => $division, 'code' => 'QA', 'name' => 'Quality', 'active' => true, 'reason' => 'Fixture'];
        $this->postJson('/api/v1/core/organizations/departments', $new, $this->key())->assertUnprocessable()->assertJsonValidationErrors('division_id');
        $this->putJson('/api/v1/core/settings/default_department_id', ['version' => 1, 'value' => $department, 'reason' => 'Fixture'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('value');
        $existing = array_replace($new, ['code' => 'ENG', 'name' => 'Engineering', 'active' => false, 'version' => 1]);
        $this->patchJson("/api/v1/core/organizations/departments/$department", $existing, $this->key())->assertOk();
        $this->patchJson("/api/v1/core/organizations/departments/$department", array_replace($existing, ['division_id' => $default['division_id'], 'version' => 2]), $this->key())->assertConflict();
        $this->patchJson("/api/v1/core/organizations/departments/$department", array_replace($existing, ['active' => true, 'version' => 2]), $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('division_id');
        $this->assertDatabaseHas('engineering_audit', ['action' => 'configure_organization', 'entity_id' => $department]);
    }

    public function test_client_keeps_old_ope_after_master_deactivation_and_profile_reassignment(): void
    {
        $this->asUser($admin = User::factory()->create()->assignRole('administrator'));
        [$plant, , $department] = $this->branch();
        $input = [
            'name' => 'Client fixture', 'email' => 'f2-client@example.test', 'password' => 'FixturePassword1234',
            'roles' => ['client'], 'department_id' => $department, 'require_email_verification' => false,
        ];
        $this->postJson('/api/v1/users', array_replace($input, ['roles' => ['client', 'project_leader']]), $this->key())->assertUnprocessable();
        $this->postJson('/api/v1/users', array_replace($input, ['department_id' => 999999]), $this->key())->assertUnprocessable();
        $id = $this->postJson('/api/v1/users', $input, $this->key())->assertCreated()->json('data.id');
        $client = User::findOrFail($id);
        $this->assertSame(['client'], $client->getRoleNames()->all());
        $this->getJson('/api/v1/users?q=f2-client')->assertOk()->assertJsonPath('data.0.department_id', $department);

        $this->asUser($client);
        $ope = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/users/$id/organization", [], $this->key())->assertForbidden();
        $this->getJson('/api/v1/core/project')->assertForbidden();

        $this->asUser($admin);
        $this->patchJson("/api/v1/core/organizations/plants/$plant", [
            'code' => 'SJA-II', 'name' => 'Karawang', 'budget_prefix' => 'SJA 2', 'active' => false, 'reason' => 'Fixture', 'version' => 1,
        ], $this->key())->assertOk();
        $this->postJson('/api/v1/users', array_replace($input, ['email' => 'f2-inactive@example.test']), $this->key())->assertUnprocessable();
        $this->asUser($client);
        $this->getJson('/api/v1/core/options')->assertOk()->assertJsonPath('data.organization', null)->assertJsonCount(0, 'data.people');
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/core/ope/$ope")->assertOk()->assertJsonPath('data.organization.plant_code', 'SJA-II');
        $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertUnprocessable();

        $this->asUser($admin);
        $token = $client->createToken('Fixture device');
        $move = ['department_id' => Organization::setting('default_department_id'), 'reason' => 'Penempatan baru', 'version' => 1, 'password' => 'password'];
        $this->patchJson("/api/v1/users/$id/organization", $move, $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'update_organization', 'entity_id' => $id]);

        $this->asUser($client);
        $this->getJson('/api/v1/core/options')->assertOk()->assertJsonPath('data.organization.plant_code', 'SJA-I');
        $this->getJson("/api/v1/core/ope/$ope")->assertOk()->assertJsonPath('data.organization.plant_code', 'SJA-II');
        $next = $this->postJson('/api/v1/core/ope', $this->draft(), $this->key())->assertCreated()->json('data.id');
        $this->getJson("/api/v1/core/ope/$next")->assertOk()->assertJsonPath('data.organization.plant_code', 'SJA-I');

        $this->asUser(User::factory()->create()->assignRole('client'));
        $this->getJson('/api/v1/core/ope')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/core/ope/$ope")->assertNotFound();
    }

    public function test_saving_a_client_role_revokes_stale_direct_grants_and_credentials(): void
    {
        $client = User::factory()->create(['engineering_department_id' => Organization::setting('default_department_id')])
            ->assignRole('client')->givePermissionTo(['projects.view', 'projects.create_draft']);
        $token = $client->createToken('Fixture device', ['engineering:api']);
        $this->asUser($client);
        $this->getJson('/api/v1/core/project')->assertForbidden();
        $this->get('/work/project/create')->assertForbidden();

        $this->asUser(User::factory()->create()->assignRole('administrator'));
        $this->patchJson("/api/v1/users/$client->id/roles", ['roles' => ['client'], 'password' => 'password', 'version' => 1], $this->key())
            ->assertOk()->assertJsonPath('data.version', 2)->assertJsonPath('data.roles', ['client']);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertTrue($client->fresh()->getDirectPermissions()->isEmpty());
    }
}
