<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_project_closeouts', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->foreignId('archive_id')->constrained('engineering_bast_archives')->restrictOnDelete();
            $t->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->string('status', 16);
            $t->boolean('documents_complete');
            $t->text('reason');
            $t->text('decision_reason')->nullable();
            $t->json('snapshot');
            $t->char('basis_hash', 64);
            $t->timestamp('created_at');
            $t->timestamp('decided_at')->nullable();
        });
        Schema::create('engineering_closeout_obligations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('closeout_id')->constrained('engineering_project_closeouts')->restrictOnDelete();
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->string('obligation_key', 100);
            $t->string('kind', 30);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('title', 240);
            $t->text('reason');
            $t->date('due_on');
            $t->string('status', 20);
            $t->unsignedInteger('version');
            $t->timestamp('completed_at')->nullable();
            $t->unique(['closeout_id', 'obligation_key'], 'closeout_obligation_key_unique');
        });
        Schema::create('engineering_closeout_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('closeout_id')->constrained('engineering_project_closeouts')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->string('action', 20);
            $t->text('reason');
            $t->json('snapshot');
            $t->char('snapshot_hash', 64);
            $t->timestamp('created_at');
            $t->unique(['closeout_id', 'version']);
        });
        Schema::create('engineering_closeout_followups', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('obligation_id')->constrained('engineering_closeout_obligations')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->string('action', 30);
            $t->text('note');
            $t->json('snapshot');
            $t->timestamp('created_at');
            $t->unique(['obligation_id', 'version']);
        });
    }

    public function down(): void
    {
        foreach (['engineering_closeout_followups', 'engineering_closeout_events', 'engineering_closeout_obligations', 'engineering_project_closeouts'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
