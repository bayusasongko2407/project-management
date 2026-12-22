<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_purchase_orders', function (Blueprint $t): void {
            $t->unsignedInteger('financial_version')->default(1);
            $t->boolean('cancelled')->default(false);
        });
        Schema::create('engineering_spp_approvals', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('spp_id')->constrained('engineering_spps')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->char('content_hash', 64);
            $t->json('snapshot');
            $t->text('reason');
            $t->timestamp('created_at');
        });
        Schema::create('engineering_po_cost_revisions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained('engineering_purchase_orders')->restrictOnDelete();
            $t->unsignedInteger('number');
            $t->foreignId('proposed_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->string('status', 16);
            $t->json('terms');
            $t->json('snapshot')->nullable();
            $t->char('snapshot_hash', 64)->nullable();
            $t->text('reason');
            $t->text('decision_reason')->nullable();
            $t->boolean('overbudget')->default(false);
            $t->timestamp('created_at');
            $t->timestamp('decided_at')->nullable();
            $t->unique(['purchase_order_id', 'number']);
        });
        Schema::create('engineering_po_cost_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained('engineering_purchase_orders')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('document_id')->nullable()->constrained('engineering_documents')->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->string('action', 20);
            $t->text('reason');
            $t->json('snapshot');
            $t->char('snapshot_hash', 64);
            $t->timestamp('created_at');
            $t->unique(['purchase_order_id', 'version']);
        });
        Schema::create('engineering_cost_entries', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('event_id')->constrained('engineering_po_cost_events')->restrictOnDelete();
            $t->foreignId('revision_id')->constrained('engineering_po_cost_revisions')->restrictOnDelete();
            $t->foreignId('allocation_id')->constrained('engineering_po_allocations')->restrictOnDelete();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->foreignId('budget_line_id')->constrained('engineering_budget_lines')->restrictOnDelete();
            $t->unsignedSmallInteger('fiscal_year');
            $t->decimal('delta_idr', 24, 0);
            $t->timestamp('created_at');
            $t->unique(['event_id', 'allocation_id']);
            $t->index(['project_id', 'fiscal_year', 'id']);
        });
    }

    public function down(): void
    {
        foreach (['engineering_cost_entries', 'engineering_po_cost_events', 'engineering_po_cost_revisions', 'engineering_spp_approvals'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('engineering_purchase_orders', fn (Blueprint $t) => $t->dropColumn(['financial_version', 'cancelled']));
    }
};
