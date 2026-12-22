<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_funding_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->timestamp('created_at');
        });

        Schema::create('engineering_budget_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->string('status', 30);
            $table->timestamps();
            $table->unique(['project_id', 'number']);
        });

        Schema::create('engineering_budget_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('funding_year_id')->constrained('engineering_funding_years')->restrictOnDelete();
            $table->string('code', 40);
            $table->unique(['project_id', 'funding_year_id', 'code'], 'engineering_budget_line_codes');
        });

        Schema::create('engineering_budget_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_revision_id')->constrained('engineering_budget_revisions')->restrictOnDelete();
            $table->foreignId('budget_line_id')->constrained('engineering_budget_lines')->restrictOnDelete();
            $table->foreignId('wbs_id')->constrained('engineering_wbs_nodes')->restrictOnDelete();
            $table->string('description', 200);
            $table->string('unit', 40);
            $table->string('category', 100);
            $table->string('classification', 12);
            $table->decimal('quantity', 20, 4);
            $table->decimal('unit_price', 20, 2);
            $table->decimal('amount', 20, 2);
            $table->text('notes')->nullable();
            $table->unsignedInteger('version');
            $table->timestamps();
            $table->unique(['budget_revision_id', 'budget_line_id'], 'engineering_budget_revision_items');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_budget_items');
        Schema::dropIfExists('engineering_budget_lines');
        Schema::dropIfExists('engineering_budget_revisions');
        Schema::dropIfExists('engineering_funding_years');
    }
};
