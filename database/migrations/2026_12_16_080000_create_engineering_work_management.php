<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_plants', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('budget_prefix', 40);
            $t->string('name', 200);
            $t->text('address')->nullable();
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('engineering_divisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plant_id')->constrained('engineering_plants')->restrictOnDelete();
            $t->string('code', 40);
            $t->string('name', 120);
            $t->boolean('active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['plant_id', 'code']);
        });
        Schema::table('engineering_departments', function (Blueprint $t) {
            $t->foreignId('division_id')->nullable()->constrained('engineering_divisions')->restrictOnDelete();
            $t->dropUnique(['code']);
            $t->dropUnique(['name_key']);
            $t->unique(['division_id', 'code']);
            $t->unique(['division_id', 'name_key']);
        });
        Schema::create('engineering_settings', function (Blueprint $t) {
            $t->string('key', 80)->primary();
            $t->json('value');
            $t->unsignedInteger('version')->default(1);
            $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamps();
        });
        Schema::create('engineering_number_configs', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 40);
            $t->unsignedInteger('version');
            $t->json('definition');
            $t->dateTime('effective_at');
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->text('reason');
            $t->timestamp('created_at');
            $t->unique(['kind', 'version']);
            $t->index(['kind', 'effective_at']);
        });
        Schema::create('engineering_number_sequences', function (Blueprint $t) {
            $t->string('scope_key', 180)->primary();
            $t->unsignedBigInteger('counter')->default(0);
        });
        Schema::create('engineering_number_issues', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 40);
            $t->unsignedBigInteger('subject_id');
            $t->foreignId('config_id')->constrained('engineering_number_configs')->restrictOnDelete();
            $t->string('number', 160);
            $t->json('snapshot');
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at');
            $t->unique(['kind', 'subject_id']);
            $t->unique(['kind', 'number']);
        });
        Schema::create('engineering_opes', function (Blueprint $t) {
            $t->id();
            $t->string('number', 160)->unique();
            $t->string('temporary_number', 160)->unique();
            $t->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('leader_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->json('organization');
            $t->string('title', 200);
            $t->date('request_date');
            $t->text('background');
            $t->text('current_condition');
            $t->text('expected_condition');
            $t->string('location', 200);
            $t->string('priority', 20);
            $t->date('required_date');
            $t->string('approval_status', 32)->default('draft');
            $t->string('work_status', 32)->default('planning');
            $t->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('decision_reason')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['requester_id', 'approval_status']);
            $t->index(['leader_id', 'work_status']);
        });
        Schema::table('engineering_projects', function (Blueprint $t) {
            // Nullable legacy links preserve historical records; independent drafts never populate them.
            $t->unsignedBigInteger('request_id')->nullable()->change();
            $t->unsignedBigInteger('client_id')->nullable()->change();
            $t->unsignedBigInteger('leader_id')->nullable()->change();
            $t->string('code', 160)->change();
            $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('area_department_id')->nullable()->constrained('engineering_departments')->restrictOnDelete();
            $t->json('organization')->nullable();
            $t->unsignedSmallInteger('budget_year')->nullable();
            $t->string('approval_status', 32)->nullable()->index();
            $t->string('work_status', 32)->nullable();
            $t->string('temporary_number', 160)->nullable()->unique();
            $t->text('decision_reason')->nullable();
        });
        Schema::create('engineering_work_events', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->unsignedBigInteger('subject_id');
            $t->unsignedInteger('version');
            $t->string('event', 60);
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->text('reason')->nullable();
            $t->json('snapshot');
            $t->timestamp('created_at');
            $t->unique(['kind', 'subject_id', 'version']);
        });
        Schema::create('engineering_work_notices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('event_id')->constrained('engineering_work_events')->restrictOnDelete();
            $t->timestamp('read_at')->nullable();
            $t->unique(['recipient_id', 'event_id']);
        });
        Schema::create('engineering_work_members', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->unsignedBigInteger('subject_id');
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $t->timestamp('created_at');
            $t->timestamp('revoked_at')->nullable();
            $t->index(['kind', 'subject_id', 'user_id']);
        });
        Schema::create('engineering_work_plans', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->unsignedBigInteger('subject_id');
            $t->unsignedInteger('version')->default(1);
            $t->boolean('active')->default(false);
            $t->timestamps();
            $t->unique(['kind', 'subject_id']);
        });
        Schema::create('engineering_plan_nodes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('engineering_work_plans')->restrictOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('engineering_plan_nodes')->restrictOnDelete();
            $t->string('key', 40);
            $t->string('title', 200);
            $t->unsignedSmallInteger('weight_units');
            $t->boolean('active')->default(true);
            $t->unique(['plan_id', 'key']);
        });
        Schema::create('engineering_plan_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('engineering_work_plans')->restrictOnDelete();
            $t->foreignId('node_id')->constrained('engineering_plan_nodes')->restrictOnDelete();
            $t->string('key', 40);
            $t->string('title', 200);
            $t->foreignId('assignee_id')->constrained('users')->restrictOnDelete();
            $t->date('start_date');
            $t->date('due_date');
            $t->unsignedSmallInteger('weight_units');
            $t->json('predecessors');
            $t->unsignedSmallInteger('reported_units')->nullable();
            $t->unsignedSmallInteger('verified_units')->nullable();
            $t->string('status', 24)->default('todo');
            $t->unsignedInteger('version')->default(1);
            $t->boolean('active')->default(true);
            $t->unique(['plan_id', 'key']);
        });
        Schema::create('engineering_plan_milestones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('engineering_work_plans')->restrictOnDelete();
            $t->string('key', 40);
            $t->string('title', 200);
            $t->date('planned_date');
            $t->date('actual_date')->nullable();
            $t->text('criteria');
            $t->boolean('active')->default(true);
            $t->unique(['plan_id', 'key']);
        });
        Schema::create('engineering_plan_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('engineering_work_plans')->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->text('reason');
            $t->json('snapshot');
            $t->timestamp('created_at');
            $t->unique(['plan_id', 'version']);
        });
        Schema::create('engineering_plan_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('task_id')->constrained('engineering_plan_tasks')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('event', 24);
            $t->unsignedSmallInteger('progress_units');
            $t->text('notes');
            $t->date('work_date')->nullable();
            $t->timestamp('created_at');
        });
        Schema::table('engineering_documents', function (Blueprint $t) {
            $t->foreignId('ope_id')->nullable()->constrained('engineering_opes')->restrictOnDelete();
            $t->string('purpose', 32)->nullable();
            $t->foreignId('supersedes_id')->nullable()->constrained('engineering_documents')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_documents', function (Blueprint $t) {
            $t->dropConstrainedForeignId('supersedes_id');
            $t->dropConstrainedForeignId('ope_id');
            $t->dropColumn('purpose');
        });
        foreach (['engineering_plan_reports', 'engineering_plan_history', 'engineering_plan_milestones', 'engineering_plan_tasks', 'engineering_plan_nodes', 'engineering_work_plans', 'engineering_work_members', 'engineering_work_notices', 'engineering_work_events'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('engineering_projects', function (Blueprint $t) {
            foreach (['created_by', 'submitted_by', 'area_department_id'] as $column) {
                $t->dropConstrainedForeignId($column);
            }
            $t->dropColumn(['organization', 'budget_year', 'approval_status', 'work_status', 'temporary_number', 'decision_reason']);
        });
        foreach (['engineering_opes', 'engineering_number_issues', 'engineering_number_sequences', 'engineering_number_configs', 'engineering_settings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('engineering_departments', function (Blueprint $t) {
            // MariaDB may use either composite unique as the FK's supporting index.
            $t->dropForeign(['division_id']);
            $t->dropUnique(['division_id', 'code']);
            $t->dropUnique(['division_id', 'name_key']);
            $t->dropColumn('division_id');
            // Do not recreate legacy global uniques: two divisions may now share a department code/name.
        });
        Schema::dropIfExists('engineering_divisions');
        Schema::dropIfExists('engineering_plants');
    }
};
