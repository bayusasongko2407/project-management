<?php

namespace App\Engineering;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ApiErrors
{
    public static function render(\Throwable $e, Request $r)
    {
        if (! $r->is('api/v1/*')) {
            return null;
        }
        $id = $r->attributes->get('engineering_request_id') ?? (string) Str::uuid();
        $status = match (true) {
            $e instanceof ValidationException => 422,$e instanceof AuthenticationException => 401,$e instanceof HttpExceptionInterface => $e->getStatusCode(),default => 500
        };
        $codes = [400 => 'BAD_REQUEST', 401 => 'UNAUTHENTICATED', 403 => 'FORBIDDEN', 404 => 'NOT_FOUND', 409 => 'CONFLICT', 410 => 'SUPERSEDED_WORKFLOW', 413 => 'PAYLOAD_TOO_LARGE', 419 => 'CSRF_MISMATCH', 422 => 'VALIDATION_FAILED', 429 => 'RATE_LIMITED', 503 => 'DEVELOPMENT_GATE'];
        $messages = [400 => 'Permintaan tidak valid.', 401 => 'Silakan login.', 403 => 'Akses ditolak.', 404 => 'Data tidak ditemukan.', 409 => 'Data berubah atau terdapat konflik.', 410 => 'Alur ini sudah digantikan. Gunakan OPE dan Project independen.', 413 => 'Ukuran unggahan melebihi batas server.', 419 => 'Sesi berakhir. Muat ulang halaman.', 422 => 'Data tidak valid.', 429 => 'Terlalu banyak permintaan.', 503 => 'Rilis pengembangan belum diizinkan.'];
        $data = ['message' => $messages[$status] ?? 'Terjadi kesalahan sistem.', 'code' => $codes[$status] ?? 'SERVER_ERROR', 'request_id' => $id];
        if ($e instanceof RequestSelfReviewDenied) {
            $data['message'] = $e->getMessage();
        }
        if ($status === 403 && config('app.debug') && app()->environment('local') && config('engineering.trial_database')) {
            Log::debug('engineering.api.forbidden', [
                'request_id' => $id,
                'actor_id' => $r->user()?->getAuthIdentifier(),
                'route' => $r->route()?->getName(),
                'reason' => $e instanceof RequestSelfReviewDenied ? 'request_self_review' : 'forbidden',
            ]);
        }

        if ($e instanceof ValidationException) {
            $data['errors'] = $e->errors();
        }
        // Only the typed self-review denial exposes a fixed safe message; no trace or internal data.
        if (in_array($status, [409, 422, 503], true) && $e instanceof HttpExceptionInterface && $e->getMessage() !== '') {
            $data['message'] = $e->getMessage();
        }
        $headers = ['X-Request-Id' => $id, 'Cache-Control' => 'no-store'];
        if ($status === 429 && $e instanceof HttpExceptionInterface && isset($e->getHeaders()['Retry-After'])) {
            $headers['Retry-After'] = $e->getHeaders()['Retry-After'];
        }

        return response()->json($data, $status, $headers);
    }
}
