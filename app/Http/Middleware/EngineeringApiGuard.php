<?php

namespace App\Http\Middleware;

use App\Engineering\AuthorityDelegation;
use App\Engineering\EngineeringMfa;
use App\Http\Requests\Engineering\UploadDocument;
use Closure;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final class EngineeringApiGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->active, 403, 'Akun tidak aktif.');
        abort_unless($request->user()->tokenCan('engineering:api'), 403, 'Token tidak memiliki scope.');
        // Development release: production acceptance remains separate.
        abort_unless(app()->environment(['local', 'testing']), 503, 'Rilis pengembangan: belum diizinkan untuk produksi.');
        EngineeringMfa::enforce($request, $request->user());
        // Enforce target boundaries before any query, count, replay or financial mutation.
        EngineeringTargetBoundary::enforce($request);
        if ($request->isMethodSafe()) {
            return $next($request);
        }
        abort_unless(config('engineering.workflow_enabled'), 503, 'Workflow pengembangan belum diaktifkan.');
        // User-row mutex serializes mutations per actor. Services lock business rows separately.
        // Never cache credentials or token secrets. Tokens use a separate session-only route.
        $key = $request->header('Idempotency-Key');
        abort_unless(is_string($key) && preg_match('/^[A-Za-z0-9._:-]{16,128}$/D', $key), 422, 'Idempotency-Key wajib.');
        $actor = (int) $request->user()->id;
        $kh = hash('sha256', $key);
        $rh = hash_hmac('sha256', $request->method().' '.$request->path().' '.$this->fingerprint($request).' '.$request->user()->getAllPermissions()->pluck('name')->sort()->implode(','), (string) config('app.key'));
        $participants = AuthorityDelegation::requestParticipants($request);
        DB::beginTransaction();
        try {
            // DoA actors are locked in a stable order before project/grant/FK rows.
            $users = DB::table('users')->whereIn('id', $participants)->orderBy('id')->lockForUpdate()->get();
            $user = $users->firstWhere('id', $actor);
            abort_unless($user?->active, 403);
            // Recheck credentials after taking the same lock used by account updates.
            abort_unless((int) $user->engineering_account_version === (int) ($request->user()->engineering_account_version ?? 1), 401, 'Sesi akun tidak berlaku.');
            $token = $request->user()->currentAccessToken();
            if ($request->bearerToken() && $token instanceof PersonalAccessToken) {
                abort_unless($request->user()->tokens()->whereKey($token->getKey())->exists(), 401, 'Token tidak berlaku.');
            }
            $saved = DB::table('engineering_idempotency')->where('actor_id', $actor)->where('key_hash', $kh)->first();
            if ($saved) {
                abort_unless(hash_equals($saved->request_hash, $rh), 409, 'Idempotency-Key telah digunakan untuk permintaan berbeda.');
                // Replayed bodies contain IDs/status only, not confidential data.
                DB::commit();

                return response($saved->response, $saved->status, ['Content-Type' => 'application/json']);
            }
            $result = $next($request);
            if ($result->getStatusCode() >= 200 && $result->getStatusCode() < 300) {
                DB::table('engineering_idempotency')->insert(['actor_id' => $actor, 'key_hash' => $kh, 'request_hash' => $rh, 'status' => $result->getStatusCode(), 'response' => $result->getContent(), 'created_at' => now()]);
                DB::commit();
            } else {
                DB::rollBack();
            }

            return $result;
        } catch (\Throwable $e) {
            DB::rollBack();
            // A lock conflict must roll back the entire command, including its replay record.
            if ($e instanceof DeadlockException || ($e instanceof QueryException && in_array((int) ($e->errorInfo[1] ?? 0), [1205, 1213], true))) {
                abort(409, 'Transaksi lain sedang mengubah data terkait. Muat ulang dan ulangi tindakan dengan kunci yang sama.');
            }
            throw $e;
        }
    }

    private function fingerprint(Request $request): string
    {
        $documentUpload = $request->routeIs('engineering.documents.store');
        $uploadFields = match (true) {
            $documentUpload => ['subject_type', 'subject_id', 'version'],
            $request->routeIs('engineering.work.files.store') => ['purpose', 'reason', 'version', 'supersedes_id', 'ope_category'],
            $request->routeIs('engineering.po.store') => ['order'],
            $request->routeIs('engineering.closeout.proof') => ['project_version'],
            $request->routeIs('engineering.bast.signed.upload') => ['version', 'canonical_hash', 'reason'],
            $request->routeIs('engineering.closeout.followup') => ['version', 'action', 'note'],
            $request->routeIs('engineering.po.cost.propose') => ['version', 'reason', 'terms'],
            $request->routeIs('engineering.po.cost.cancel') => ['version', 'reason'],
            $request->routeIs('engineering.receipts.store') => ['receipt'],
            default => [],
        };
        if ($uploadFields === []) {
            return $request->getContent();
        }

        // PHP consumes the raw multipart body before Laravel receives the request.
        $file = $request->file('file');
        if (! $file instanceof UploadedFile || ! $file->isValid() || ! $file->getSize() || $file->getSize() > ($request->routeIs('engineering.work.files.store') ? 1024 * 1024 * 1024 : UploadDocument::MAX_KIB * 1024)) {
            throw ValidationException::withMessages(['file' => 'Pilih berkas yang tidak kosong dengan ukuran maksimal 20 MB.']);
        }
        $digest = hash_file('sha256', $file->getPathname());
        abort_unless(is_string($digest), 503, 'Berkas unggahan tidak dapat dibaca.');
        $request->attributes->set('engineering_file_digest', $digest);

        return json_encode([
            $request->only($uploadFields),
            $file->getClientOriginalName(), $digest,
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
