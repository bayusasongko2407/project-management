<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_work_tests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->string('type', 24);
            $t->string('title', 200);
            $t->text('criteria');
            $t->text('result');
            $t->string('external_party', 200)->nullable();
            $t->date('performed_on');
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->boolean('passed');
            $t->string('status', 24)->default('recorded');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('engineering_work_findings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->string('severity', 16);
            $t->text('description');
            $t->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $t->date('due_on');
            $t->string('status', 24)->default('open');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained('engineering_documents')->restrictOnDelete();
            $t->text('resolution')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('engineering_work_handovers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->unsignedInteger('number');
            $t->string('official_number', 160)->nullable();
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('manager_id')->constrained('users')->restrictOnDelete();
            $t->string('external_client', 200);
            $t->date('signed_on');
            $t->string('acceptance', 24);
            $t->boolean('asset_related');
            $t->foreignId('asset_acknowledged_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('released_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('archived_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->json('snapshot');
            $t->string('basis_hash', 64);
            $t->string('document_hash', 64);
            $t->string('status', 24)->default('draft');
            $t->text('reason');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['project_id', 'number']);
        });
        Schema::create('engineering_work_closeouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->foreignId('handover_id')->constrained('engineering_work_handovers')->restrictOnDelete();
            $t->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->text('material_review');
            $t->text('reason');
            $t->json('obligations');
            $t->string('status', 24)->default('submitted');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
        Schema::create('engineering_work_followups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('closeout_id')->constrained('engineering_work_closeouts')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('obligation_key', 80);
            $t->text('note');
            $t->date('due_on')->nullable();
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['engineering_work_followups', 'engineering_work_closeouts', 'engineering_work_handovers', 'engineering_work_findings', 'engineering_work_tests'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
