<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class InstallEngineering extends Command
{
    protected $signature = 'engineering:install {--database= : Nama database kosong yang disiapkan operator} {--check : Periksa koneksi dan status tanpa mengubah database}';

    protected $description = 'Migrasi dan inisialisasi database kosong tanpa reset, lalu buat Administrator pertama';

    public function handle(): int
    {
        $expected = $this->option('database');
        if (! app()->environment('local') || app()->configurationIsCached() || config('database.default') !== 'mysql'
            || ! is_string($expected) || $expected === '' || config('database.connections.mysql.database') !== $expected) {
            $this->error('Gunakan APP_ENV=local, konfigurasi tanpa cache dan --database yang persis sesuai koneksi MariaDB yang telah disiapkan.');

            return self::FAILURE;
        }
        try {
            $identity = DB::selectOne('SELECT DATABASE() AS name, VERSION() AS version');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->error('Koneksi ke database tidak berhasil (kode '.$e->getCode().'). Jalankan pemeriksaan dari terminal yang dapat mengakses MariaDB aaPanel.');

            return self::FAILURE;
        }
        if ($identity->name !== $expected || ! str_contains(strtolower($identity->version), 'mariadb')) {
            $this->error('Identitas database bukan target MariaDB yang disebutkan.');

            return self::FAILURE;
        }
        $hasUsers = Schema::hasTable('users') && DB::table('users')->exists();
        if ($this->option('check')) {
            $this->info('Target terhubung: '.$identity->name.' · '.$identity->version);
            $this->line('Tabel tersedia: '.count(Schema::getTables()));
            $this->line('Akun pengguna: '.($hasUsers ? 'ada' : 'tidak ada'));
            if ($hasUsers) {
                $this->warn('Instalasi awal masih ditahan karena database mempunyai akun.');
            }

            return self::SUCCESS;
        }
        if ($hasUsers) {
            $this->error('Database masih mempunyai akun. Instalasi awal ditolak; perintah ini tidak membersihkan data.');

            return self::FAILURE;
        }
        $this->warn('Perintah ini tidak melakukan reset. Operator harus sudah menyiapkan database kosong dan backup yang diperlukan.');
        if (! $this->confirm('Jalankan migrasi dan inisialisasi pada '.$expected.'?', false)) {
            return self::FAILURE;
        }
        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        if ($this->call('db:seed', ['--class' => 'EngineeringRolesSeeder', '--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        if ($this->call('db:seed', ['--class' => 'EngineeringOrganizationSeeder', '--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        // Invalidate old file/database sessions without deleting private storage or changing APP_KEY.
        DB::table('engineering_settings')->updateOrInsert(['key' => 'auth_epoch'], ['value' => json_encode((string) Str::uuid()), 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        if ($this->call('engineering:admin') !== self::SUCCESS) {
            return self::FAILURE;
        }
        $this->info('Inisialisasi selesai. Login Administrator, atur nomor dokumen dan kebijakan lampiran, lalu buat akun dan assignment.');
        $this->info('PO/Receipt tetap Deferred/Disabled; tidak ada transaksi bisnis, persetujuan, Budget, RAB atau akun contoh yang dibuat.');

        return self::SUCCESS;
    }
}
