<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_projects', function (Blueprint $table) {
            $table->string('department', 120)->nullable()->change();
            $table->string('location', 200)->nullable()->change();
            $table->string('classification', 16)->nullable()->change();
            $table->date('target_date')->nullable()->change();
            $table->unsignedInteger('project_revision')->nullable();
            $table->timestamp('postponed_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('engineering_projects')->whereNotNull('project_revision')->orWhereNotNull('postponed_at')->exists()) {
            throw new RuntimeException('Project D34 sudah tercatat. Pulihkan backup untuk rollback skema.');
        }

        Schema::table('engineering_projects', function (Blueprint $table) {
            $table->dropColumn(['project_revision', 'postponed_at']);
            $table->string('department', 120)->nullable(false)->change();
            $table->string('location', 200)->nullable(false)->change();
            $table->string('classification', 16)->nullable(false)->change();
            $table->date('target_date')->nullable(false)->change();
        });
    }
};
