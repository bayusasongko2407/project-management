<?php

namespace App\Providers;

use App\Http\Controllers\Settings\EngineeringProfileController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Middleware\EnsureEngineeringAccountSession;
use App\Models\User;
use App\Engineering\EngineeringMfa;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

final class EngineeringIdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProfileController::class, EngineeringProfileController::class);
    }

    public function boot(Router $router): void
    {
        \App\Engineering\TrialDatabase::protectTestRun();
        // Keep newly inserted users consistent with the database defaults before their first reload.
        User::creating(static function (User $user): void {
            $user->setRawAttributes($user->getAttributes() + [
                'active' => true,
                'engineering_account_version' => 1,
            ]);
        });

        $router->pushMiddlewareToGroup('web', EnsureEngineeringAccountSession::class);
        Auth::guard('web')->getProvider()->withQuery(
            fn (Builder $query) => $query->where('active', true),
        );

        Event::listen([ValidTwoFactorAuthenticationCodeProvided::class, TwoFactorAuthenticationConfirmed::class], static function ($event): void {
            if (request()->hasSession() && ($proof = EngineeringMfa::proof($event->user))) {
                request()->session()->put('engineering_mfa_proof', $proof);
            }
        });

        Event::listen(Login::class, static function (Login $event): void {
            if ($event->guard !== 'web' || !$event->user instanceof User || !request()->hasSession()) {
                return;
            }

            $session = request()->session();
            if (!$event->user->active) {
                Auth::guard('web')->logoutCurrentDevice();
                $session->invalidate();
                $session->regenerateToken();
                throw ValidationException::withMessages([Fortify::username() => __('auth.failed')]);
            }

            if (\App\Engineering\Organization::available()) { $session->put('engineering_auth_epoch', \App\Engineering\Organization::setting('auth_epoch')); }
            $session->put('engineering_account_version', (int) $event->user->engineering_account_version);
        });
    }
}
