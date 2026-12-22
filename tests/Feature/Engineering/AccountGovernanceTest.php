<?php

namespace Tests\Feature\Engineering;

use App\Engineering\Audit;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class AccountGovernanceTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
    }

    public function test_referenced_profile_delete_preserves_session_history_role_and_tokens(): void
    {
        $user = User::factory()->create()->assignRole('project_member');
        $user->createToken('Fixture device');
        Audit::record($user->id, 'fixture_profile', 'user', $user->id);
        $this->actingAs($user)->from('/settings/profile')->delete('/settings/profile', ['password' => 'password'])
            ->assertRedirect('/settings/profile')->assertSessionHasErrors('password');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasRole('project_member'));
        $this->assertSame(1, $user->tokens()->count());
        $this->assertDatabaseHas('engineering_audit', ['actor_id' => $user->id, 'action' => 'fixture_profile']);
    }

    public function test_role_changes_require_authorization_and_revoke_old_access(): void
    {
        $administrator = User::factory()->create()->assignRole('administrator')->fresh();
        $account = User::factory()->create(['remember_token' => 'old-device'])->assignRole('client')->fresh();
        $token = $account->createToken('Old device', ['engineering:api']);
        $path = '/api/v1/users/'.$account->id.'/roles';
        $input = ['roles' => ['project_member', 'engineering_analyst'], 'version' => 1, 'password' => 'password'];

        $this->asWebUser($account);
        $this->patchJson($path, $input, $this->key())->assertForbidden();

        $this->asWebUser($administrator);
        $this->patchJson('/api/v1/users/'.$administrator->id.'/roles', $input, $this->key())->assertForbidden();
        $this->patchJson($path, [...$input, 'password' => 'wrong'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        foreach ([[], ['procurement'], ['client', 'client']] as $invalidRoles) {
            $this->patchJson($path, [...$input, 'roles' => $invalidRoles], $this->key())->assertUnprocessable();
        }

        $key = $this->key();
        $updated = ['data' => [
            'id' => (string) $account->id,
            'roles' => ['engineering_analyst', 'project_member'],
            'version' => 2,
        ]];
        $this->patchJson($path, $input, $key)->assertOk()->assertExactJson($updated);
        $this->patchJson($path, $input, $key)->assertOk()->assertExactJson($updated);
        $this->patchJson($path, [...$input, 'roles' => ['client']], $key)->assertConflict();
        $this->patchJson($path, $input, $this->key())->assertConflict();
        $this->patchJson($path, [...$input, 'version' => 2], $this->key())->assertOk()->assertExactJson($updated);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseHas('users', ['id' => $account->id, 'remember_token' => null]);

        $events = DB::table('engineering_audit')->where('action', 'update_roles')->get();
        $this->assertCount(1, $events);
        $this->assertEquals($administrator->id, $events[0]->actor_id);
        $this->assertSame([
            'roles' => ['from' => ['client'], 'to' => ['engineering_analyst', 'project_member']],
            'version' => 2,
        ], json_decode($events[0]->changes, true, 512, JSON_THROW_ON_ERROR));

        $this->asWebUser($account);
        $this->postJson('/api/v1/core/ope', [], $this->key())->assertUnauthorized();

        $this->asWebUser($account->fresh());
        $this->withSession(['engineering_account_version' => 1]);
        $this->get('/settings/profile')->assertRedirect(route('login'));
        $this->assertGuest('web');
        Auth::guard('sanctum')->forgetUser();
        $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token->plainTextToken])->assertUnauthorized();

        $this->post('/login', ['email' => $account->email, 'password' => 'password'])
            ->assertRedirect('/dashboard')->assertSessionHas('engineering_account_version', 2);
        $profile = $this->getJson('/api/v1/me')->assertOk()->json('data');
        $this->assertEqualsCanonicalizing(['engineering_analyst', 'project_member'], $profile['roles']);
        $this->assertNotContains('requests.create', $profile['permissions']);
    }

    public function test_system_audit_paginates_account_events_and_redacts_changes(): void
    {
        $administrator = User::factory()->create()->assignRole('administrator')->fresh();
        $manager = User::factory()->create()->assignRole('engineering_manager')->fresh();
        Audit::record($administrator->id, 'create', 'user', $manager->id);
        Audit::record($administrator->id, 'update_roles', 'user', $manager->id, [
            'roles' => ['from' => ['client', 'unexpected'], 'to' => ['engineering_manager']],
            'version' => 2,
            'internal' => 'fixture-secret',
        ]);
        Audit::record($manager->id, 'approve', 'client_request', 1, ['reason' => 'fixture-business-data']);

        $this->asWebUser($manager);
        $this->getJson('/api/v1/audit/system')->assertForbidden();

        $this->asWebUser($administrator);
        $this->getJson('/api/v1/audit/system?per_page=1')->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', 'update_roles')
            ->assertJsonPath('data.0.actor.id', (string) $administrator->id)
            ->assertJsonPath('data.0.account.id', (string) $manager->id)
            ->assertJsonPath('data.0.role_change', ['from' => ['client'], 'to' => ['engineering_manager']])
            ->assertJsonPath('data.0.version', 2)
            ->assertJsonMissingPath('data.0.changes')
            ->assertDontSee('fixture-secret')
            ->assertDontSee('fixture-business-data');
        $this->getJson('/api/v1/audit/system?per_page=1&page=2')->assertOk()
            ->assertJsonPath('data.0.action', 'create')
            ->assertJsonPath('data.0.role_change', null);
        $this->getJson('/api/v1/audit/system?per_page=101')->assertUnprocessable();
    }

    private function asWebUser(User $user): void
    {
        Auth::guard('sanctum')->forgetUser();
        $this->actingAs($user, 'web');
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }
}
