<?php

namespace App\Engineering;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

final class EngineeringMfa
{
    public static function required(User $user): bool
    {
        $roles = config('engineering.mfa_roles', []);
        return $roles !== [] && $user->hasAnyRole($roles);
    }

    public static function proof(User $user): ?string
    {
        if (!$user->two_factor_secret || !$user->two_factor_confirmed_at) {
            return null;
        }
        return 'engineering:mfa:'.hash_hmac('sha256', implode('|', [
            $user->id, $user->engineering_account_version, $user->two_factor_secret,
        ]), (string) config('app.key'));
    }

    public static function verified(Request $request, User $user): bool
    {
        if (!self::required($user)) {
            return true;
        }
        $proof = self::proof($user);
        if ($proof === null) {
            return false;
        }
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            return in_array($proof, $token->abilities ?? [], true);
        }
        return $request->hasSession() && hash_equals($proof, (string) $request->session()->get('engineering_mfa_proof'));
    }

    public static function enforce(Request $request, User $user): void
    {
        abort_unless(self::verified($request, $user), 403, 'Aktifkan autentikasi dua faktor pada Pengaturan Keamanan dan masuk kembali dengan kode verifikasi.');
    }
}
