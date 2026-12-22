<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_departments', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('name_key', 120)->unique();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('version')->default(1);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('engineering_department_id')->nullable()->constrained('engineering_departments')->restrictOnDelete();
        });
        DB::table('users')->whereNotNull('department')->chunkById(200, function ($users): void {
            foreach ($users as $user) {
                $name = trim($user->department);
                if ($name === '') {
                    continue;
                }
                $key = mb_strtolower($name);
                $departments = DB::table('engineering_departments');
                $departmentId = (clone $departments)->where('name_key', $key)->value('id');
                $departmentId ??= $departments->insertGetId(['code' => 'LEGACY-'.$user->id, 'name' => $name, 'name_key' => $key]);
                DB::table('users')->where('id', $user->id)->update(['engineering_department_id' => $departmentId]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('engineering_department_id'));
        Schema::dropIfExists('engineering_departments');
    }
};
