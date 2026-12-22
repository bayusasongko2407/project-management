<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_workflow_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->string('subject_type', 24);
            $table->unsignedBigInteger('subject_id');
            $table->unsignedInteger('subject_version');
            $table->string('event', 64);
            $table->timestamp('created_at');
            $table->timestamp('read_at')->nullable();
            $table->unique(['user_id', 'project_id', 'subject_type', 'subject_id', 'subject_version', 'event'], 'engineering_workflow_notice_key');
            $table->index(['user_id', 'read_at', 'id'], 'engineering_workflow_notice_inbox');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_workflow_notices');
    }
};
