<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_spp_corrections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('spp_id')->constrained('engineering_spps')->restrictOnDelete();
            $table->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->text('reason');
            $table->json('previous_snapshot');
            $table->json('corrected_snapshot');
            $table->timestamp('created_at');
            $table->unique(['spp_id', 'version']);
        });

        Schema::create('engineering_procurement_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('spp_id')->constrained('engineering_spps')->restrictOnDelete();
            $table->foreignId('spp_item_id')->nullable()->constrained('engineering_spp_items')->restrictOnDelete();
            $table->string('item_name', 200)->nullable();
            $table->foreignId('document_id')->nullable()->constrained('engineering_documents')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->date('followed_up_on');
            $table->string('contact', 160)->nullable();
            $table->string('method', 80);
            $table->string('external_status', 160)->nullable();
            $table->text('result');
            $table->text('issue')->nullable();
            $table->date('expected_po_date')->nullable();
            $table->date('next_follow_up_date')->nullable();
            $table->timestamp('created_at');
            $table->index(['spp_id', 'followed_up_on', 'id'], 'engineering_follow_ups_spp_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_procurement_follow_ups');
        Schema::dropIfExists('engineering_spp_corrections');
    }
};
