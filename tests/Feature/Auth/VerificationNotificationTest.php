<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;
use Tests\TestCase;

class VerificationNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::emailVerification());
    }

    public function test_sends_verification_notification(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect(route('home'));

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_tunnel_verification_link_uses_https_and_verifies_the_signed_in_user(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->from('https://project.engiboard.web.id/email/verify')
            ->post('http://project.engiboard.web.id/email/verification-notification')
            ->assertRedirect('https://project.engiboard.web.id/email/verify')
            ->assertSessionHas('status', 'verification-link-sent');

        $verificationUrl = null;
        Notification::assertSentTo($user, VerifyEmail::class, function ($notification) use ($user, &$verificationUrl) {
            $verificationUrl = $notification->toMail($user)->actionUrl;

            return str_starts_with($verificationUrl, 'https://project.engiboard.web.id/email/verify/');
        });

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->get($verificationUrl)->assertRedirect(route('dashboard', absolute: false).'?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_does_not_send_verification_notification_if_email_is_verified(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect(route('dashboard', absolute: false));

        Notification::assertNothingSent();
    }
}
