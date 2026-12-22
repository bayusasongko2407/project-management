<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $this->rename('engineering_administrator', 'engineering_administration');
    }

    public function down(): void
    {
        $this->rename('engineering_administration', 'engineering_administrator');
    }

    private function rename(string $from, string $to): void
    {
        $roles = DB::table(config('permission.table_names.roles'))->where('guard_name', 'web');
        $previous = (clone $roles)->where('name', $from)->first();
        if ($previous !== null) {
            if ((clone $roles)->where('name', $to)->exists()) {
                throw new RuntimeException('Kedua nama role EA sudah ada. Selaraskan penugasan role sebelum migrasi.');
            }
            $roles->where('id', $previous->id)->update(['name' => $to, 'updated_at' => now()]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
