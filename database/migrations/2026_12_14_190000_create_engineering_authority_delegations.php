<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_authority_delegations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('grantor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('delegate_id')->constrained('users')->restrictOnDelete();
            $table->string('scope', 40);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('grantor_account_version');
            $table->unsignedInteger('delegate_account_version');
            $table->unsignedInteger('version')->default(1);
            $table->text('reason');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->text('revocation_reason')->nullable();
            $table->timestamp('created_at');
            $table->index(['project_id', 'grantor_id', 'delegate_id'], 'engineering_delegation_parties');
        });
        Schema::create('engineering_authority_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delegation_id')->constrained('engineering_authority_delegations')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 20);
            $table->unsignedInteger('version');
            $table->text('reason');
            $table->timestamp('created_at');
            $table->unique(['delegation_id', 'version'], 'engineering_authority_event_version');
        });
        Schema::create('engineering_authority_uses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delegation_id')->constrained('engineering_authority_delegations')->restrictOnDelete();
            $table->foreignId('budget_revision_id')->constrained('engineering_budget_revisions')->restrictOnDelete();
            $table->foreignId('budget_event_id')->unique()->constrained('engineering_budget_review_events')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('principal_id')->constrained('users')->restrictOnDelete();
            $table->string('principal_name', 255);
            $table->unsignedInteger('delegation_version');
            $table->unsignedInteger('budget_version');
            $table->string('decision', 20);
            $table->json('authority_snapshot');
            $table->timestamp('created_at');
            $table->index(['delegation_id', 'id'], 'engineering_authority_use_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_authority_uses');
        Schema::dropIfExists('engineering_authority_events');
        Schema::dropIfExists('engineering_authority_delegations');
    }
};
