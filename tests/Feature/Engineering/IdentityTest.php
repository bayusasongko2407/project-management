<?php
namespace Tests\Feature\Engineering;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\Support\EngineeringRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
final class IdentityTest extends TestCase
{
    use EngineeringRefreshDatabase;
    public function test_roles_and_registration(): void {
        config(['engineering.workflow_enabled'=>true]);
        $this->seed(EngineeringRolesSeeder::class);
        $this->assertSame(8,Role::count());
        $this->assertFalse(Role::where('name','procurement')->exists());
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/register',[])->assertNotFound();
        $u=User::factory()->create(['department'=>'Engineering','active'=>true]);$u->assignRole('administrator');
        Sanctum::actingAs($u,['engineering:api']);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.roles.0','administrator')->assertJsonPath('data.application_version', config('engineering.application_version'));
        $this->getJson('/api/v1/projects')->assertForbidden();
        $this->postJson('/api/v1/auth/tokens',['name'=>'Test','password'=>'password'])->assertForbidden();
    }

    public function test_administrator_can_change_account_status_and_revoke_credentials(): void
    {
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        $administrator = User::factory()->create()->assignRole('administrator')->fresh();
        $account = User::factory()->create(['remember_token' => 'remember-device'])->assignRole('client')->fresh();
        $oldToken = $account->createToken('Device', ['engineering:api']);
        $url = '/api/v1/users/'.$account->id;
        $key = fn () => ['Idempotency-Key' => (string) Str::uuid()];
        $deactivate = ['active' => false, 'version' => 1, 'password' => 'password'];

        $this->actingAs($account, 'web');
        $this->patchJson($url, $deactivate, $key())->assertForbidden();

        $this->actingAs($administrator, 'web');
        Auth::guard('sanctum')->forgetUser();
        $this->patchJson('/api/v1/users/'.$administrator->id, $deactivate, $key())->assertForbidden();
        $this->patchJson($url, [...$deactivate, 'password' => 'invalid'], $key())
            ->assertUnprocessable()->assertJsonValidationErrors(['password']);
        $requestKey = $key();
        $this->patchJson($url, $deactivate, $requestKey)->assertOk()->assertJsonPath('data.active', false)
            ->assertJsonPath('data.version', 2);
        $this->patchJson($url, $deactivate, $requestKey)->assertOk()->assertJsonPath('data.version', 2);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $oldToken->accessToken->id]);
        $this->assertDatabaseHas('users', ['id' => $account->id, 'remember_token' => null]);
        $this->assertDatabaseHas('engineering_audit', ['actor_id' => $administrator->id, 'entity_id' => $account->id, 'action' => 'deactivate']);

        $reactivate = ['active' => true, 'version' => 2, 'password' => 'password'];
        $this->patchJson($url, [...$reactivate, 'version' => 1], $key())->assertConflict();
        $this->patchJson($url, $reactivate, $key())->assertOk()->assertJsonPath('data.active', true)
            ->assertJsonPath('data.version', 3);
        $this->assertDatabaseHas('engineering_audit', ['actor_id' => $administrator->id, 'entity_id' => $account->id, 'action' => 'activate']);

        $this->actingAs($account->fresh(), 'web')->withSession(['engineering_account_version' => 1]);
        $this->get('/settings/profile')->assertRedirect(route('login'));
        $this->assertGuest('web');
        Auth::guard('sanctum')->forgetUser();
        $this->withToken($oldToken->plainTextToken)->getJson('/api/v1/me')->assertUnauthorized();

        $this->post('/login', ['email' => $account->email, 'password' => 'password'])
            ->assertRedirect('/dashboard')->assertSessionHas('engineering_account_version', 3);
        $this->assertAuthenticatedAs($account, 'web');
    }

    public function test_device_token_routes_have_a_separate_rate_limit(): void
    {
        config(['engineering.workflow_enabled' => true]);
        $account = User::factory()->create(['active' => true]);
        $this->actingAs($account, 'web');

        for ($request = 0; $request < 6; $request++) {
            $this->getJson('/api/v1/me')->assertOk();
        }

        $token = $this->postJson('/api/v1/auth/tokens', ['name' => 'Test device', 'password' => 'password'])
            ->assertCreated()->json('data.id');
        for ($request = 0; $request < 4; $request++) {
            $this->getJson('/api/v1/auth/tokens')->assertOk();
        }
        $this->postJson('/api/v1/auth/tokens/'.$token.'/revoke', ['password' => 'password'])->assertOk();

        $this->getJson('/api/v1/auth/tokens')->assertTooManyRequests()->assertJsonPath('code', 'RATE_LIMITED');
        $this->getJson('/api/v1/me')->assertOk();
    }

    public function test_inactive_account_cannot_log_in_with_password(): void
    {
        $account = User::factory()->create(['active' => false]);

        $this->post('/login', ['email' => $account->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email']);
        $this->assertGuest('web');
    }
}
