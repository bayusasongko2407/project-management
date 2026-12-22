<?php

namespace App\Http\Controllers\Settings;

use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EngineeringProfileController extends ProfileController
{
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        try {
            DB::transaction(function () use ($request): void {
                $account = User::query()->lockForUpdate()->findOrFail($request->user()->id);
                $account->tokens()->delete();
                $account->delete();
            });
        } catch (QueryException $error) {
            // MariaDB reports ER_ROW_IS_REFERENCED_2. SQLite reports the specific FK failure in its message.
            if ((int) ($error->errorInfo[1] ?? 0) !== 1451
                && ! str_contains($error->getMessage(), 'FOREIGN KEY constraint failed')) {
                throw $error;
            }
            throw ValidationException::withMessages([
                'password' => 'Akun masih digunakan dalam riwayat Engineering. Hubungi Administrator untuk menonaktifkan akun.',
            ]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
