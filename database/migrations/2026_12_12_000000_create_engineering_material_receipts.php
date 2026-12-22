<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_material_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('purchase_order_id')->constrained('engineering_purchase_orders')->restrictOnDelete();
            $table->foreignId('source_receipt_id')->nullable()->constrained('engineering_material_receipts')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('number', 80);
            $table->char('number_key', 64);
            $table->date('occurred_on');
            $table->string('status', 20);
            $table->text('reason')->nullable();
            $table->text('review_reason')->nullable();
            $table->unsignedInteger('version');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'purchase_order_id', 'number_key'], 'engineering_receipt_external_key');
            $table->index(['project_id', 'id']);
        });

        Schema::create('engineering_material_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('receipt_id')->constrained('engineering_material_receipts')->restrictOnDelete();
            $table->foreignId('allocation_id')->constrained('engineering_po_allocations')->restrictOnDelete();
            $table->decimal('quantity', 20, 4);
            $table->string('condition', 200);
            $table->unique(['receipt_id', 'allocation_id'], 'engineering_receipt_allocation_unique');
        });

        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->foreignId('material_receipt_id')->nullable()->constrained('engineering_material_receipts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('material_receipt_id');
        });
        Schema::dropIfExists('engineering_material_receipt_items');
        Schema::dropIfExists('engineering_material_receipts');
    }
};
