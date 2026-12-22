<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_manual_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->string('number', 120);
            $t->date('ordered_on');
            $t->string('vendor', 160);
            $t->string('currency', 3);
            $t->decimal('rate', 18, 8);
            $t->decimal('total_idr', 26, 0);
            $t->foreignId('evidence_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $t->string('status', 16);
            $t->unsignedInteger('version')->default(1);
            $t->json('lines');
            $t->timestamps();
            $t->unique(['project_id', 'number']);
            $t->index(['status', 'ordered_on', 'project_id'], 'manual_order_annual');
        });
        Schema::create('engineering_manual_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained('engineering_manual_orders')->restrictOnDelete();
            $t->unsignedInteger('line');
            $t->string('reference', 120);
            $t->date('occurred_on');
            $t->string('kind', 12);
            $t->decimal('quantity', 20, 4);
            $t->foreignId('evidence_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $t->string('status', 16);
            $t->timestamps();
            $t->boolean('active')->nullable()->default(true);
            $t->unique(['order_id', 'line', 'kind', 'reference', 'active'], 'manual_receipt_reference_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_manual_receipts');
        Schema::dropIfExists('engineering_manual_orders');
    }
};
