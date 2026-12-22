<?php

namespace Tests\Feature\Engineering;

use App\Engineering\Organization;
use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Database\Seeders\EngineeringTrialAccountsSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class TrialAccountsTest extends TestCase
{
    use EngineeringRefreshDatabase;

    public function test_fresh_trial_has_eight_active_verified_accounts_with_exact_roles(): void
    {
        config(['engineering.trial_database' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
        $password = Str::random(48);
        app(EngineeringTrialAccountsSeeder::class)->run($password);

        $expected = EngineeringTrialAccountsSeeder::ACCOUNTS;
        $this->assertCount(8, Role::query()->get());
        $this->assertDatabaseMissing('roles', ['name' => 'engineering_administrator']);
        $this->assertDatabaseCount('users', 8);
        $this->assertNotEmpty(Organization::setting('auth_epoch'));
        foreach ($expected as $role => [$name, $email]) {
            $account = User::query()->where('email', $email)->firstOrFail();
            $this->assertSame($name, $account->name);
            $this->assertTrue((bool) $account->active);
            $this->assertTrue($account->hasVerifiedEmail());
            $this->assertSame([$role], $account->getRoleNames()->all());
            $this->assertTrue(Hash::check($password, $account->password));
        }

        $this->expectExceptionMessage('Seeder ini hanya menginisialisasi akun pada trial kosong.');
        app(EngineeringTrialAccountsSeeder::class)->run($password);
    }

    public function test_the_role_migration_preserves_existing_user_and_permission_bindings(): void
    {
        $legacy = Role::findOrCreate('engineering_administrator', 'web');
        $person = User::factory()->create();
        $person->assignRole($legacy);
        $permission = Permission::findOrCreate('projects.view', 'web');
        $legacy->givePermissionTo($permission);

        $migration = require database_path('migrations/2026_12_21_140000_rename_engineering_administration_role.php');
        $migration->up();

        $updated = Role::findByName('engineering_administration', 'web');
        $this->assertSame($legacy->id, $updated->id);
        $this->assertTrue($person->fresh()->hasRole($updated));
        $this->assertTrue($person->fresh()->can('projects.view'));
        $this->assertDatabaseMissing('roles', ['name' => 'engineering_administrator']);
    }
}
