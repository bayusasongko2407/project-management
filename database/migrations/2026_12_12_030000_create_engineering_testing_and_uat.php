<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_testing_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('proof_id')->nullable()->constrained('engineering_documents')->restrictOnDelete();
            $table->string('title', 200);
            $table->date('tested_on');
            $table->text('criteria');
            $table->text('result');
            $table->string('outcome', 12);
            $table->string('status', 20);
            $table->unsignedInteger('version');
            $table->text('review_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedInteger('uat_number')->nullable();
            $table->unsignedInteger('retest_for_uat_number')->nullable();
            $table->string('uat_status', 16)->nullable();
            $table->text('uat_summary')->nullable();
            $table->text('uat_reason')->nullable();
            $table->foreignId('uat_client_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('uat_submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('uat_submitted_at')->nullable();
            $table->timestamp('uat_decided_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'uat_number']);
            $table->index(['project_id', 'id']);
        });

        Schema::create('engineering_punch_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('testing_record_id')->constrained('engineering_testing_records')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('severity', 12);
            $table->text('description');
            $table->date('due_on')->nullable();
            $table->string('status', 20);
            $table->unsignedInteger('version');
            $table->timestamps();
            $table->index(['project_id', 'status', 'severity']);
        });

        Schema::create('engineering_punch_repairs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('punch_item_id')->constrained('engineering_punch_items')->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status', 20);
            $table->text('note');
            $table->text('review_reason')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->unique(['punch_item_id', 'document_id']);
        });

        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->foreignId('testing_record_id')->nullable()->constrained('engineering_testing_records')->restrictOnDelete();
            $table->foreignId('punch_item_id')->nullable()->constrained('engineering_punch_items')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('punch_item_id');
            $table->dropConstrainedForeignId('testing_record_id');
        });
        Schema::dropIfExists('engineering_punch_repairs');
        Schema::dropIfExists('engineering_punch_items');
        Schema::dropIfExists('engineering_testing_records');
    }
};
