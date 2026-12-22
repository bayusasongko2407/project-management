<?php
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
Artisan::command('engineering:admin', function () {
    if (!app()->environment('local')) { $this->error('Hanya environment development lokal.'); return 1; }
    if (User::role('administrator')->exists()) { $this->error('Administrator awal sudah tersedia. Buat akun tambahan melalui aplikasi.'); return 1; }
    $v=['name'=>$this->ask('Nama Administrator'),'email'=>$this->ask('Email Administrator'),'department'=>$this->ask('Departemen'),'password'=>$this->secret('Password (minimal 12 karakter, huruf dan angka)')];
    $val=Validator::make($v,['name'=>'required|string|max:150','email'=>'required|email|unique:users,email','department'=>'required|string|max:120','password'=>['required',Password::min(12)->letters()->numbers()]]);
    if ($val->fails()) { $this->error($val->errors()->first()); return 1; }
    if (!$this->confirm('Konfirmasi alamat email telah diverifikasi secara administratif?')) return 1;
    DB::transaction(function() use($v){
        $u=new User; $u->name=$v['name']; $u->email=$v['email']; $u->department=$v['department']; if (\App\Engineering\Organization::available()) { $u->engineering_department_id=\App\Engineering\Organization::setting('default_department_id'); } $u->password=Hash::make($v['password']); $u->email_verified_at=now(); $u->active=true; $u->save(); $u->assignRole('administrator');
        \App\Engineering\Audit::record($u->id,'bootstrap_admin','user',$u->id);
    });
    $this->info('Administrator development dibuat.'); return 0;
})->purpose('Membuat Administrator awal tanpa password bawaan');

Artisan::command('engineering:notifications:procurement-follow-ups', function (\App\Engineering\ProcurementFollowUpReminders $reminders): int {
    $created = $reminders->sendDue();
    $this->info("Pengingat tindak lanjut dibuat: {$created}.");

    return 0;
})->purpose('Membuat pengingat privat untuk tindak lanjut SPP yang jatuh tempo');

Schedule::command('engineering:notifications:procurement-follow-ups')
    ->dailyAt('08:00')->timezone('Asia/Jakarta')->withoutOverlapping();

Artisan::command('engineering:notifications:delivery-due', function (): int {
    $this->info('Pengingat PO/Receipt nonaktif: integrasi Deferred/Disabled.');

    return 0;
})->purpose('Membuat pengingat pengiriman terlambat bagi Leader dan Analyst');

Schedule::command('engineering:notifications:delivery-due')
    ->dailyAt('08:00')->timezone('Asia/Jakarta')->withoutOverlapping();
