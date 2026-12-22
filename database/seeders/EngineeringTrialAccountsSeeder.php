<?php

namespace Database\Seeders;

use App\Engineering\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class EngineeringTrialAccountsSeeder extends Seeder
{
    public const ACCOUNTS = [
        'administrator' => ['Administrator', 'trial.administrator@engiboard.test'],
        'engineering_manager' => ['Engineering Manager', 'trial.engineering-manager@engiboard.test'],
        'project_leader' => ['Project Leader', 'trial.project-leader@engiboard.test'],
        'project_member' => ['Project Member', 'trial.project-member@engiboard.test'],
        'engineering_administration' => ['Engineering Administration', 'trial.engineering-administration@engiboard.test'],
        'engineering_fixed_asset' => ['Engineering Fixed Asset', 'trial.engineering-fixed-asset@engiboard.test'],
        'engineering_analyst' => ['Engineering Analyst', 'trial.engineering-analyst@engiboard.test'],
        'client' => ['Client', 'trial.client@engiboard.test'],
    ];

    public function run(?string $password = null): void
    {
        if (! app()->runningInConsole() || ! app()->environment(['local', 'testing'])
            || ! config('engineering.trial_database') || DB::connection()->getDatabaseName() !== 'engineering_test') {
            throw new RuntimeException('Seeder akun trial hanya untuk database engineering_test pada lingkungan trial.');
        }

        $password ??= $this->command?->secret('Kata sandi awal akun trial');
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
            throw new RuntimeException('Masukkan kata sandi trial yang valid melalui input privat.');
        }

        $department = (int) Organization::setting('default_department_id');
        if ($department < 1 || Organization::activeSnapshot($department) === null) {
            throw new RuntimeException('Jalankan seeder master organisasi sebelum membuat akun trial.');
        }

        DB::transaction(function () use ($department, $password): void {
            if (User::query()->exists()) {
                throw new RuntimeException('Seeder ini hanya menginisialisasi akun pada trial kosong.');
            }

            foreach (self::ACCOUNTS as $role => [$name, $email]) {
                $user = new User;
                $user->forceFill([
                    'name' => $name, 'email' => $email, 'password' => $password,
                    'active' => true, 'email_verified_at' => now(), 'engineering_department_id' => $department,
                ])->save();
                $user->assignRole($role);
            }
            DB::table('engineering_settings')->updateOrInsert(
                ['key' => 'auth_epoch'],
                ['value' => json_encode((string) Str::uuid(), JSON_THROW_ON_ERROR), 'version' => 1, 'created_at' => now(), 'updated_at' => now()],
            );
        });
    }
}
