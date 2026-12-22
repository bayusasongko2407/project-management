<?php

namespace Tests\Feature\Engineering;

use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class DepartmentMfaTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(EngineeringRolesSeeder::class);
        config(['engineering.workflow_enabled' => true]);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    public function test_department_selection_and_deactivation_preserve_existing_accounts(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('client'));
        $this->getJson('/api/v1/departments')->assertForbidden();
        $this->postJson('/api/v1/departments', ['code' => 'OPS', 'name' => 'Operasi'], $this->key())->assertForbidden();
        Auth::forgetGuards();
        $this->actingAs(User::factory()->create()->assignRole('administrator'), 'web');
        $input = ['code' => 'ops', 'name' => 'Operasi'];
        $key = $this->key();
        $id = $this->postJson('/api/v1/departments', $input, $key)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/departments', $input, $key)->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson('/api/v1/departments', $input, $this->key())->assertConflict();
        $new = ['name' => 'Petugas fixture', 'email' => 'department@example.test', 'department_id' => $id, 'roles' => ['client'], 'password' => 'Password1234567'];
        $this->postJson('/api/v1/users', $new, $this->key())->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->postJson('/api/v1/users', array_replace($new, ['roles' => ['project_member']]), $this->key())->assertCreated();
        $this->patchJson("/api/v1/departments/$id", ['version' => 1, 'active' => false], $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson('/api/v1/departments?active=1')->assertOk()->assertJsonPath('meta.total', 0);
        $this->patchJson("/api/v1/departments/$id", ['version' => 1, 'active' => true], $this->key())->assertConflict();
        $this->assertDatabaseHas('users', ['email' => $new['email'], 'department' => 'Operasi', 'engineering_department_id' => $id]);
        $new['email'] = 'second@example.test';
        $this->postJson('/api/v1/users', $new, $this->key())->assertUnprocessable();
        unset($new['department_id']);
        $this->postJson('/api/v1/users', $new + ['department' => 'operasi'], $this->key())->assertUnprocessable();
        $this->patchJson("/api/v1/departments/$id", ['version' => 2, 'active' => true], $this->key())->assertOk();
        $new['roles'] = ['project_member'];
        $this->postJson('/api/v1/users', $new + ['department' => 'Operasi'], $this->key())->assertCreated();
    }

    public function test_fortify_challenge_is_required_before_engineering_and_new_device_tokens(): void
    {
        config(['engineering.mfa_roles' => ['administrator']]);
        $admin = User::factory()->withTwoFactor()->create()->assignRole('administrator');
        $oldToken = $admin->createToken('Fixture lama', ['engineering:api'])->plainTextToken;
        $this->actingAs($admin);
        $this->get('/dashboard')->assertRedirect(route('security.edit'));
        $this->getJson('/api/v1/me')->assertForbidden();
        $this->postJson('/api/v1/auth/tokens', ['name' => 'Fixture baru', 'password' => 'password'])->assertForbidden();
        Auth::forgetGuards();
        $this->app['session']->flush();
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
        $code = $admin->recoveryCodes()[0];
        $this->post('/two-factor-challenge', ['recovery_code' => $code])->assertSessionHasNoErrors()->assertSessionHas('engineering_mfa_proof')->assertRedirect();
        Auth::forgetGuards();
        $this->withCredentials()->withHeader('Referer', 'http://localhost/')
            ->withCookie(config('session.cookie'), $this->app['session']->getId())
            ->getJson('/api/v1/me')->assertOk();
        $newToken = $this->postJson('/api/v1/auth/tokens', ['name' => 'Fixture baru', 'password' => 'password'])->assertCreated()->json('data.token');
        $this->app['session']->flush();
        Auth::forgetGuards();
        $this->flushHeaders();
        $this->withToken($oldToken)->getJson('/api/v1/me')->assertForbidden();
        Auth::forgetGuards();
        $this->withToken($newToken)->getJson('/api/v1/me')->assertOk();
        $admin->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        Auth::forgetGuards();
        $this->withToken($newToken)->getJson('/api/v1/me')->assertForbidden();
    }
}
