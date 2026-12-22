<?php

namespace Tests\Feature\Engineering;

use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

class AccountEmailApprovalTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
    }

    private function actor(string $role, bool $verified = true): User
    {
        $account = $verified ? User::factory()->create() : User::factory()->unverified()->create();

        return $account->assignRole($role);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function input(User $account): array
    {
        return [
            'email' => $account->email,
            'version' => (int) $account->engineering_account_version,
            'password' => 'password',
            'reason' => 'Persetujuan akun fixture oleh Administrator',
        ];
    }

    private function asUser(User $account): void
    {
        Auth::forgetGuards();
        $this->actingAs($account, 'web');
    }

    public function test_approval_is_audited_idempotent_and_allows_login_without_changing_roles(): void
    {
        $administrator = $this->actor('administrator');
        $account = $this->actor('client', false);
        $account->forceFill(['remember_token' => 'old-fixture'])->save();
        $token = $account->createToken('Old fixture token', ['engineering:api']);
        $this->asUser($administrator);
        $this->getJson('/api/v1/users')->assertOk()->assertJsonPath('data.0.email_verified', false);
        $path = "/api/v1/users/$account->id/email-approval";
        $input = $this->input($account);
        $key = $this->key();
        $expected = ['data' => ['id' => (string) $account->id, 'email_verified' => true, 'version' => 2]];
        $this->patchJson($path, $input, $key)->assertOk()->assertExactJson($expected);
        $this->patchJson($path, $input, $key)->assertOk()->assertExactJson($expected);
        $this->patchJson($path, [...$input, 'version' => 2], $this->key())->assertOk()->assertExactJson($expected);
        $account->refresh();
        $this->assertTrue($account->hasVerifiedEmail());
        $this->assertTrue($account->hasRole('client'));
        $this->assertSame(2, (int) $account->engineering_account_version);
        $this->assertNull($account->remember_token);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseCount('engineering_audit', 1);
        $audit = DB::table('engineering_audit')->first();
        $this->assertEquals($administrator->id, $audit->actor_id);
        $this->assertEquals($account->id, $audit->entity_id);
        $this->getJson('/api/v1/audit/system')->assertOk()
            ->assertJsonPath('data.0.action', 'approve_email')
            ->assertJsonPath('data.0.reason', $input['reason'])
            ->assertJsonPath('data.0.require_email_verification', false)
            ->assertJsonPath('data.0.version', 2)
            ->assertJsonMissingPath('data.0.changes');
        $this->getJson('/api/v1/users')->assertOk()->assertJsonPath('data.0.email_verified', true);

        $this->post('/logout');
        Auth::forgetGuards();
        $this->post('/login', ['email' => $account->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/work');
        $this->get('/work')->assertOk();
        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_guest_other_roles_and_self_approval_cannot_use_the_action(): void
    {
        $account = $this->actor('client', false);
        $path = "/api/v1/users/$account->id/email-approval";
        $this->patchJson($path, $this->input($account), $this->key())->assertUnauthorized();
        foreach (['client', 'engineering_manager', 'engineering_administration'] as $role) {
            $this->asUser($this->actor($role));
            $this->patchJson($path, $this->input($account), $this->key())->assertForbidden();
        }
        $administrator = $this->actor('administrator');
        $this->asUser($administrator);
        $this->patchJson("/api/v1/users/$administrator->id/email-approval", $this->input($administrator), $this->key())
            ->assertForbidden();
        $this->assertFalse($account->fresh()->hasVerifiedEmail());
        $this->assertDatabaseCount('engineering_audit', 0);
    }

    public function test_password_reason_version_email_binding_and_active_status_are_checked(): void
    {
        $account = $this->actor('client', false);
        $this->asUser($this->actor('administrator'));
        $path = "/api/v1/users/$account->id/email-approval";
        $input = $this->input($account);
        $this->patchJson($path, [...$input, 'password' => 'incorrect'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->patchJson($path, [...$input, 'reason' => ''], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->patchJson($path, [...$input, 'version' => 99], $this->key())->assertConflict();
        $this->patchJson($path, [...$input, 'email' => 'stale-fixture@example.test'], $this->key())->assertConflict();
        $account->forceFill(['active' => false])->save();
        $this->patchJson($path, $input, $this->key())->assertConflict();
        $this->assertFalse($account->fresh()->hasVerifiedEmail());
        $this->assertDatabaseCount('engineering_audit', 0);
    }

    public function test_existing_session_is_revoked_after_approval_and_email_changes_still_require_verification(): void
    {
        $account = $this->actor('client', false);
        $this->asUser($this->actor('administrator'));
        $this->patchJson("/api/v1/users/$account->id/email-approval", $this->input($account), $this->key())->assertOk();
        $this->asUser($account->fresh());
        $this->withSession(['engineering_account_version' => 1])->get('/settings/profile')->assertRedirect(route('login'));
        Auth::forgetGuards();
        $this->post('/login', ['email' => $account->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->patch('/settings/profile', ['name' => $account->name, 'email' => 'changed-after-approval@example.test'])
            ->assertRedirect('/settings/profile');
        $this->assertFalse($account->fresh()->hasVerifiedEmail());
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    }
}
