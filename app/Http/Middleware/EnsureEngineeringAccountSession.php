<?php

namespace App\Http\Middleware;

use Closure;
use App\Engineering\EngineeringMfa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureEngineeringAccountSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && ($user = $request->user('web'))) {
            $session = $request->session();
            $version = (int) $session->get('engineering_account_version', 1);
            $epoch = \App\Engineering\Organization::available() ? \App\Engineering\Organization::setting('auth_epoch') : null;
            if (!$user->active || $version !== (int) $user->engineering_account_version || ($epoch !== null && $session->get('engineering_auth_epoch') !== $epoch)) {
                Auth::guard('web')->logoutCurrentDevice();
                $session->invalidate();
                $session->regenerateToken();
                if ($request->expectsJson()) {
                    abort(401, 'Sesi akun tidak berlaku.');
                }

                return redirect()->route('login');
            }
            if ($request->routeIs('dashboard') && !EngineeringMfa::verified($request, $user)) {
                return redirect()->route('security.edit');
            }
        }

        return $next($request);
    }
}
