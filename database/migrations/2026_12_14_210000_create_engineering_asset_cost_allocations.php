<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_assets', fn (Blueprint $t) => $t->unsignedInteger('cost_version')->default(0));
        Schema::create('engineering_asset_cost_allocations', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('asset_id')->constrained('engineering_assets')->restrictOnDelete();
            $t->foreignId('po_allocation_id')->constrained('engineering_po_allocations')->restrictOnDelete();
            $t->decimal('amount_idr', 24, 0);
            $t->unique(['asset_id', 'po_allocation_id'], 'asset_cost_source_unique');
        });
        Schema::create('engineering_asset_cost_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('asset_id')->constrained('engineering_assets')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('cost_version');
            $t->text('reason');
            $t->json('before_snapshot');
            $t->json('after_snapshot');
            $t->char('snapshot_hash', 64);
            $t->timestamp('created_at');
            $t->unique(['asset_id', 'cost_version']);
        });
        Schema::create('engineering_asset_cost_verifications', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('asset_id')->constrained('engineering_assets')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->unsignedInteger('cost_version');
            $t->unsignedInteger('asset_version');
            $t->text('reason');
            $t->json('snapshot');
            $t->char('basis_hash', 64);
            $t->timestamp('created_at');
            $t->unique(['asset_id', 'cost_version', 'basis_hash'], 'engineering_asset_cost_verification_basis_unique');
        });
        Schema::create('engineering_asset_cost_source_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('asset_id')->constrained('engineering_assets')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('po_event_id')->constrained('engineering_po_cost_events')->restrictOnDelete();
            $t->unsignedInteger('cost_version');
            $t->string('status', 30);
            $t->json('snapshot');
            $t->char('snapshot_hash', 64);
            $t->timestamp('created_at');
            $t->unique(['asset_id', 'po_event_id'], 'asset_cost_po_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_asset_cost_source_events');
        Schema::dropIfExists('engineering_asset_cost_verifications');
        Schema::dropIfExists('engineering_asset_cost_events');
        Schema::dropIfExists('engineering_asset_cost_allocations');
        Schema::table('engineering_assets', fn (Blueprint $t) => $t->dropColumn('cost_version'));
    }
};
