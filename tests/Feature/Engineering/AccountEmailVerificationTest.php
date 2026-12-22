<?php

namespace Tests\Feature\Engineering;

use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

class AccountEmailVerificationTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
        Notification::fake();
    }

    private function administrator(): User
    {
        $user = User::factory()->create()->assignRole('administrator');
        $this->actingAs($user, 'web');

        return $user;
    }

    private function input(): array
    {
        return [
            'name' => 'Fixture account', 'email' => 'new-account@example.test',
            'department_id' => DB::table('engineering_departments')->where('code', 'ENG')->value('id'), 'password' => 'FixturePassword123', 'roles' => ['client'],
        ];
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    public function test_administrator_can_approve_email_access_at_creation_with_audit_and_retry_safety(): void
    {
        $administrator = $this->administrator();
        $input = [...$this->input(), 'require_email_verification' => false];
        $key = $this->key();
        $result = $this->postJson('/api/v1/users', $input, $key)->assertCreated()->json();
        $this->postJson('/api/v1/users', $input, $key)->assertCreated()->assertExactJson($result);
        $account = User::findOrFail($result['data']['id']);
        $this->assertTrue($account->hasVerifiedEmail());
        $this->assertTrue((bool) $account->active);
        $this->assertTrue($account->hasRole('client'));
        $this->assertDatabaseCount('engineering_audit', 1);
        $audit = DB::table('engineering_audit')->where('action', 'create')->first();
        $this->assertEquals($administrator->id, $audit->actor_id);
        $this->assertFalse(json_decode($audit->changes, true)['require_email_verification']);
        $this->getJson('/api/v1/audit/system')->assertOk()
            ->assertJsonPath('data.0.require_email_verification', false)
            ->assertJsonMissingPath('data.0.changes');
        Notification::assertNothingSent();

        $this->post('/logout');
        Auth::forgetGuards();
        $this->post('/login', ['email' => $account->email, 'password' => $input['password']])
            ->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/work');
        $this->get('/work')->assertOk();
        $this->getJson('/api/v1/me')->assertOk();
        $this->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_omitted_or_checked_option_requires_email_verification(): void
    {
        $this->administrator();
        foreach ([null, true] as $index => $choice) {
            $input = [...$this->input(), 'email' => "required-$index@example.test"];
            if ($choice !== null) {
                $input['require_email_verification'] = $choice;
            }
            $id = $this->postJson('/api/v1/users', $input, $this->key())->assertCreated()->json('data.id');
            $account = User::findOrFail($id);
            $this->assertFalse($account->hasVerifiedEmail());
            $this->assertTrue(json_decode(DB::table('engineering_audit')->where('entity_id', $id)->value('changes'), true)['require_email_verification']);
        }
        $this->getJson('/api/v1/audit/system')->assertOk()->assertJsonPath('data.0.require_email_verification', true);
        Auth::forgetGuards();
        $this->actingAs($account, 'web')->get('/dashboard')->assertRedirect(route('verification.notice'));
    }

    public function test_non_administrator_cannot_create_an_email_approved_account(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('engineering_manager'), 'web');
        $this->postJson('/api/v1/users', [...$this->input(), 'require_email_verification' => false], $this->key())
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => $this->input()['email']]);
        $this->assertDatabaseCount('engineering_audit', 0);
    }

    public function test_invalid_choice_cannot_approve_email_access(): void
    {
        $this->administrator();
        foreach (['false', null, [], 2] as $invalid) {
            $this->postJson('/api/v1/users', [...$this->input(), 'require_email_verification' => $invalid], $this->key())
                ->assertUnprocessable()->assertJsonValidationErrors('require_email_verification');
        }
        $this->assertDatabaseMissing('users', ['email' => $this->input()['email']]);
    }

    public function test_profile_cannot_self_approve_email_and_email_changes_require_verification_again(): void
    {
        $this->administrator();
        $id = $this->postJson('/api/v1/users', [...$this->input(), 'require_email_verification' => false], $this->key())
            ->assertCreated()->json('data.id');
        Auth::forgetGuards();
        $this->actingAs(User::findOrFail($id), 'web')->patch('/settings/profile', [
            'name' => 'Fixture account', 'email' => 'changed@example.test',
            'require_email_verification' => false, 'email_verified_at' => now()->toISOString(),
        ])->assertRedirect('/settings/profile');
        $this->assertFalse(User::findOrFail($id)->hasVerifiedEmail());
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    }
}
