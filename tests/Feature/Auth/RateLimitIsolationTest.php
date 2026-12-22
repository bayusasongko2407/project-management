<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RateLimitIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_reads_do_not_exhaust_password_confirmation_quota(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $this->getJson('/api/v1/me')->assertOk();
        }

        $this->postJson(route('password.confirm.store'), ['password' => 'password'])
            ->assertCreated()->assertSessionHas('auth.password_confirmed_at');
    }

    public function test_password_confirmation_remains_limited_and_other_users_are_independent(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson(route('password.confirm.store'), ['password' => 'incorrect-fixture'])
                ->assertUnprocessable();
        }
        $this->postJson(route('password.confirm.store'), ['password' => 'password'])
            ->assertStatus(429)->assertHeader('Retry-After')
            ->assertSessionMissing('auth.password_confirmed_at');
        $this->getJson('/api/v1/me')->assertOk();

        Auth::forgetGuards();
        $this->actingAs(User::factory()->create(), 'web');
        $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertCreated();
    }

    public function test_verification_resends_do_not_exhaust_password_confirmation_quota(): void
    {
        Notification::fake();
        $this->actingAs(User::factory()->unverified()->create(), 'web');
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson(route('verification.send'))->assertStatus(202);
        }
        $this->postJson(route('verification.send'))->assertStatus(429)->assertHeader('Retry-After');
        $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertCreated();
    }

    public function test_password_update_quota_is_separate_from_confirmation(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $input = [
            'current_password' => 'incorrect-fixture',
            'password' => 'NewFixturePassword123',
            'password_confirmation' => 'NewFixturePassword123',
        ];
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->putJson(route('user-password.update'), $input)->assertUnprocessable();
        }
        $this->putJson(route('user-password.update'), $input)->assertStatus(429)->assertHeader('Retry-After');
        $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertCreated();
        $this->getJson('/api/v1/me')->assertOk();
    }

    public function test_api_quota_is_still_enforced_without_blocking_confirmation(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        for ($attempt = 0; $attempt < 60; $attempt++) {
            $this->getJson('/api/v1/me')->assertOk();
        }
        $this->getJson('/api/v1/me')->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED')
            ->assertHeader('Retry-After');
        $this->postJson(route('password.confirm.store'), ['password' => 'password'])->assertCreated();
    }
}
