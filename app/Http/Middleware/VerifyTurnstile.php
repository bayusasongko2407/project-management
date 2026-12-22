<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class VerifyTurnstile
{
    public function handle(Request $request, Closure $next): Response
    {
        $action = match ($request->route()?->getName()) {
            'login.store' => 'login',
            'password.email' => 'password_reset',
            default => null,
        };

        if (! config('services.turnstile.enabled') || $action === null) {
            return $next($request);
        }

        $secret = config('services.turnstile.secret_key');
        $hostname = config('services.turnstile.hostname') ?: parse_url(config('app.url'), PHP_URL_HOST);
        if (blank($secret) || blank(config('services.turnstile.site_key')) || blank($hostname)) {
            $this->reject('Verifikasi keamanan belum tersedia. Hubungi Administrator.');
        }

        $token = $request->validate(['cf-turnstile-response' => 'required|string|max:2048'], [
            'cf-turnstile-response.required' => 'Selesaikan verifikasi keamanan terlebih dahulu.',
            'cf-turnstile-response.string' => 'Token verifikasi tidak valid.',
            'cf-turnstile-response.max' => 'Token verifikasi tidak valid.',
        ])['cf-turnstile-response'];

        try {
            $result = Http::asForm()->connectTimeout(3)->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (ConnectionException) {
            $this->reject('Verifikasi keamanan tidak dapat dihubungi. Silakan coba lagi.');
        }

        if (! $result->successful()) {
            $this->reject('Verifikasi keamanan tidak dapat dihubungi. Silakan coba lagi.');
        }

        if ($result->json('success') !== true
            || $result->json('hostname') !== $hostname
            || $result->json('action') !== $action
            || ! Cache::add('turnstile:'.hash('sha256', $token), true, 300)) {
            $this->reject('Verifikasi keamanan gagal atau kedaluwarsa. Silakan ulangi.');
        }

        return $next($request);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['cf-turnstile-response' => $message]);
    }
}
