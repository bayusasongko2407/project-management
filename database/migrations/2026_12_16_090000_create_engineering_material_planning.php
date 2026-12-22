<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_official_budgets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->foreignId('funding_year_id')->constrained('engineering_funding_years')->restrictOnDelete();
            $t->foreignId('previous_id')->nullable()->constrained('engineering_official_budgets')->restrictOnDelete();
            $t->string('category', 20);
            $t->string('code', 160)->nullable();
            $t->decimal('amount', 20, 2);
            $t->string('status', 24)->default('draft');
            $t->boolean('active')->default(false);
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('reason');
            $t->json('approval_snapshot')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->index(['funding_year_id', 'active']);
            $t->index(['project_id', 'funding_year_id']);
        });
        Schema::create('engineering_material_rabs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->unsignedSmallInteger('year');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['project_id', 'year']);
        });
        Schema::create('engineering_material_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rab_id')->constrained('engineering_material_rabs')->restrictOnDelete();
            $t->string('code', 40);
            $t->unsignedBigInteger('active_version_id')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->unique(['rab_id', 'code']);
        });
        Schema::create('engineering_material_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('engineering_material_items')->restrictOnDelete();
            $t->unsignedInteger('number');
            $t->string('description', 500);
            $t->string('vendor', 200)->nullable();
            $t->text('specification')->nullable();
            $t->date('required_date');
            $t->string('priority', 20);
            $t->decimal('quantity', 20, 4);
            $t->string('unit', 40);
            $t->decimal('estimate_price', 20, 2)->nullable();
            $t->string('status', 24);
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('reason');
            $t->text('external_resolution')->nullable();
            $t->string('external_reference', 200)->nullable();
            $t->json('impact_snapshot')->nullable();
            $t->timestamps();
            $t->unique(['item_id', 'number']);
        });
        Schema::table('engineering_material_items', fn (Blueprint $t) => $t->foreign('active_version_id')->references('id')->on('engineering_material_versions')->restrictOnDelete());
        Schema::create('engineering_spp_processes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('engineering_material_items')->restrictOnDelete();
            $t->foreignId('item_version_id')->constrained('engineering_material_versions')->restrictOnDelete();
            $t->foreignId('started_by')->constrained('users')->restrictOnDelete();
            $t->string('status', 24)->default('in_process');
            $t->json('snapshot');
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('engineering_external_spps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->string('number', 120);
            $t->date('document_date');
            $t->string('status', 24)->default('recorded');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->text('reason');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['project_id', 'number']);
        });
        Schema::create('engineering_external_spp_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('spp_id')->constrained('engineering_external_spps')->restrictOnDelete();
            $t->foreignId('item_id')->constrained('engineering_material_items')->restrictOnDelete();
            $t->foreignId('item_version_id')->constrained('engineering_material_versions')->restrictOnDelete();
            $t->foreignId('process_id')->nullable()->constrained('engineering_spp_processes')->restrictOnDelete();
            $t->decimal('quantity', 20, 4);
            $t->json('snapshot');
            $t->unique(['spp_id', 'item_id']);
        });
        Schema::create('engineering_material_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->string('entity', 32);
            $t->unsignedBigInteger('entity_id');
            $t->string('event', 40);
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->text('reason');
            $t->json('snapshot');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['engineering_material_events', 'engineering_external_spp_items', 'engineering_external_spps', 'engineering_spp_processes'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('engineering_material_items', fn (Blueprint $t) => $t->dropForeign(['active_version_id']));
        foreach (['engineering_material_versions', 'engineering_material_items', 'engineering_material_rabs', 'engineering_official_budgets'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
