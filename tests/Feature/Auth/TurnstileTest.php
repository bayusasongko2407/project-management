<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

final class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'fixture-site-key',
            'services.turnstile.secret_key' => 'fixture-secret',
            'services.turnstile.hostname' => 'project.engiboard.web.id',
        ]);
        Http::preventStrayRequests();
    }

    public function test_guest_pages_expose_only_the_public_key(): void
    {
        foreach (['login', 'password.request'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertInertia(fn (AssertableInertia $page) => $page
                    ->where('turnstileSiteKey', 'fixture-site-key')
                    ->missing('turnstileSecretKey'))
                ->assertDontSee('fixture-secret');
        }
    }

    public function test_login_requires_a_valid_turnstile_token_before_authentication(): void
    {
        $user = User::factory()->create();
        $input = ['email' => $user->email, 'password' => 'password'];
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
                ->push(['success' => false, 'error-codes' => ['timeout-or-duplicate']])
                ->push(['success' => true, 'hostname' => 'other.engiboard.web.id', 'action' => 'login'])
                ->push(['success' => true, 'hostname' => 'project.engiboard.web.id', 'action' => 'password_reset'])
                ->push(['success' => true, 'hostname' => 'project.engiboard.web.id', 'action' => 'login']),
        ]);

        $this->postJson(route('login.store'), $input)->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
        Http::assertNothingSent();
        foreach (['expired', 'wrong-host', 'wrong-action'] as $token) {
            $this->postJson(route('login.store'), $input + ['cf-turnstile-response' => $token])
                ->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
            $this->assertGuest();
        }

        $this->post(route('login.store'), $input + ['cf-turnstile-response' => 'valid'])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn ($request) => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['secret'] === 'fixture-secret' && $request['response'] === 'valid'
            && ! isset($request['password']));
    }

    public function test_replayed_token_and_cloudflare_outage_keep_login_closed(): void
    {
        $user = User::factory()->create();
        $input = ['email' => $user->email, 'password' => 'wrong', 'cf-turnstile-response' => 'one-use'];
        Http::fake(['*' => Http::sequence()
            ->push(['success' => true, 'hostname' => 'project.engiboard.web.id', 'action' => 'login'])
            ->push(['success' => true, 'hostname' => 'project.engiboard.web.id', 'action' => 'login'])
            ->pushFailedConnection('Fixture timeout')]);

        $this->postJson(route('login.store'), $input)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson(route('login.store'), [...$input, 'password' => 'password'])->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
        $this->assertGuest();

        $this->postJson(route('login.store'), [...$input, 'cf-turnstile-response' => 'network-error'])
            ->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
        $this->assertGuest();
    }

    public function test_password_reset_email_is_sent_only_after_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        Http::fake(['*' => Http::response(['success' => true, 'hostname' => 'project.engiboard.web.id', 'action' => 'password_reset'])]);

        $this->postJson(route('password.email'), ['email' => $user->email])->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
        Notification::assertNothingSent();
        Http::assertNothingSent();

        $this->post(route('password.email'), ['email' => $user->email, 'cf-turnstile-response' => 'reset-token'])->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_rate_limiter_runs_before_remote_verification_and_missing_keys_fail_closed(): void
    {
        $user = User::factory()->create();
        Http::fake();
        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);
        $this->postJson(route('login.store'), [
            'email' => $user->email, 'password' => 'password', 'cf-turnstile-response' => 'token',
        ])->assertTooManyRequests();
        Http::assertNothingSent();

        config(['services.turnstile.secret_key' => '']);
        $this->postJson(route('password.email'), ['email' => $user->email, 'cf-turnstile-response' => 'token'])
            ->assertUnprocessable()->assertJsonValidationErrors('cf-turnstile-response');
        Http::assertNothingSent();
    }
}
