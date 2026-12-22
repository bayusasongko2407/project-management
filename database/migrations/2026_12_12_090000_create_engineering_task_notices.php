<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_task_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('task_id')->constrained('engineering_tasks')->restrictOnDelete();
            $table->unsignedInteger('task_version');
            $table->string('event', 24);
            $table->timestamp('created_at');
            $table->timestamp('read_at')->nullable();
            $table->unique(['user_id', 'task_id', 'task_version', 'event'], 'engineering_task_notice_key');
            $table->index(['user_id', 'read_at', 'id'], 'engineering_task_notice_inbox');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_task_notices');
    }
};
