<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_wbs_nodes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('engineering_wbs_nodes')->restrictOnDelete();
            $table->string('code', 40);
            $table->string('title', 200);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->unique(['project_id', 'code']);
        });

        Schema::create('engineering_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('wbs_id')->constrained('engineering_wbs_nodes')->restrictOnDelete();
            $table->foreignId('assignee_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 200);
            $table->date('start_date');
            $table->date('due_date');
            $table->unsignedSmallInteger('weight_units');
            $table->unsignedSmallInteger('reported_units')->nullable();
            $table->unsignedSmallInteger('verified_units')->nullable();
            $table->string('status', 24)->default('todo');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['project_id', 'due_date', 'id']);
            $table->index(['project_id', 'assignee_id']);
        });

        Schema::create('engineering_task_dependencies', function (Blueprint $table): void {
            $table->foreignId('task_id')->constrained('engineering_tasks')->restrictOnDelete();
            $table->foreignId('predecessor_id')->constrained('engineering_tasks')->restrictOnDelete();
            $table->primary(['task_id', 'predecessor_id'], 'engineering_task_dependencies_pk');
        });

        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->foreignId('task_id')->nullable()->constrained('engineering_tasks')->restrictOnDelete();
        });

        Schema::create('engineering_task_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('engineering_tasks')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('evidence_id')->nullable()->constrained('engineering_documents')->restrictOnDelete();
            $table->string('event', 12);
            $table->unsignedSmallInteger('progress_units');
            $table->text('notes')->nullable();
            $table->date('work_date')->nullable();
            $table->timestamp('created_at');
            $table->index(['task_id', 'id']);
        });

        Schema::create('engineering_milestones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('wbs_id')->nullable()->constrained('engineering_wbs_nodes')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('acceptance_criteria');
            $table->date('planned_date');
            $table->date('actual_date')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['project_id', 'planned_date', 'id']);
        });

        Schema::create('engineering_progress_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('progress_units')->nullable();
            $table->timestamp('created_at');
            $table->index(['project_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_progress_publications');
        Schema::dropIfExists('engineering_milestones');
        Schema::dropIfExists('engineering_task_progress');
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('task_id');
        });
        Schema::dropIfExists('engineering_task_dependencies');
        Schema::dropIfExists('engineering_tasks');
        Schema::dropIfExists('engineering_wbs_nodes');
    }
};
