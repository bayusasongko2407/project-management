<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_spp_cancellations', function (Blueprint $table): void {
            $table->foreignId('spp_id')->primary()->constrained('engineering_spps')->restrictOnDelete();
            $table->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->string('previous_status', 30);
            $table->text('reason');
            $table->timestamp('created_at');
        });

        Schema::create('engineering_purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('issuer', 160);
            $table->string('number', 80);
            $table->char('external_key', 64)->unique();
            $table->date('issued_on');
            $table->string('vendor', 160);
            $table->char('currency', 3);
            $table->foreignId('document_id')->unique()->constrained('engineering_documents')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at');
        });

        Schema::create('engineering_po_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('engineering_purchase_orders')->restrictOnDelete();
            $table->unsignedInteger('line_no');
            $table->string('description', 200);
            $table->string('unit', 40);
            $table->decimal('quantity', 20, 4);
            $table->decimal('document_amount', 20, 4);
            $table->unique(['purchase_order_id', 'line_no']);
        });

        Schema::create('engineering_po_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('po_line_id')->constrained('engineering_po_lines')->restrictOnDelete();
            $table->foreignId('spp_item_id')->constrained('engineering_spp_items')->restrictOnDelete();
            $table->foreignId('budget_line_id')->constrained('engineering_budget_lines')->restrictOnDelete();
            $table->decimal('quantity', 20, 4);
            $table->decimal('document_amount', 20, 4);
            $table->unique(['po_line_id', 'spp_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_po_allocations');
        Schema::dropIfExists('engineering_po_lines');
        Schema::dropIfExists('engineering_purchase_orders');
        Schema::dropIfExists('engineering_spp_cancellations');
    }
};
