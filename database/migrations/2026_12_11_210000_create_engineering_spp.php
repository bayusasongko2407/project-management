<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_spps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('number', 80);
            $table->char('number_key', 64);
            $table->date('spp_date');
            $table->string('status', 30);
            $table->unsignedInteger('version');
            $table->timestamps();
            $table->unique(['project_id', 'number_key']);
        });

        Schema::create('engineering_spp_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('spp_id')->constrained('engineering_spps')->restrictOnDelete();
            $table->foreignId('budget_line_id')->constrained('engineering_budget_lines')->restrictOnDelete();
            $table->foreignId('approved_budget_item_id')->constrained('engineering_budget_items')->restrictOnDelete();
            $table->unsignedInteger('line_no');
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->decimal('quantity', 20, 4);
            $table->string('unit', 40);
            $table->date('onsite_date');
            $table->decimal('estimate_unit_price', 20, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->unique(['spp_id', 'line_no']);
        });

        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->foreignId('spp_id')->nullable()->constrained('engineering_spps')->restrictOnDelete();
        });

        Schema::create('engineering_spp_handoffs', function (Blueprint $table): void {
            $table->foreignId('spp_id')->primary()->constrained('engineering_spps')->restrictOnDelete();
            $table->foreignId('document_id')->constrained('engineering_documents')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->date('received_date')->index();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_spp_handoffs');
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('spp_id');
        });
        Schema::dropIfExists('engineering_spp_items');
        Schema::dropIfExists('engineering_spps');
    }
};
