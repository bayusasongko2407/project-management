<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_schedule_baselines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->json('points');
            $table->string('reason', 500);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->unique(['project_id', 'version'], 'engineering_schedule_version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_schedule_baselines');
    }
};
