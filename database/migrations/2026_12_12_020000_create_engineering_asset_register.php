<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_asset_impacts', function (Blueprint $table): void {
            $table->foreignId('project_id')->primary()->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->string('status', 20);
            $table->text('reason')->nullable();
            $table->unsignedInteger('version');
            $table->timestamp('recorded_at');
        });

        Schema::create('engineering_assets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('wbs_id')->nullable()->constrained('engineering_wbs_nodes')->restrictOnDelete();
            $table->foreignId('improves_asset_id')->nullable()->constrained('engineering_assets')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('verification_document_id')->nullable()->constrained('engineering_documents')->restrictOnDelete();
            $table->string('code', 80);
            $table->char('code_key', 64)->unique();
            $table->string('name', 200);
            $table->string('category', 120);
            $table->string('location', 200);
            $table->string('department', 120);
            $table->string('model', 120)->nullable();
            $table->string('serial', 120)->nullable();
            $table->date('ready_on')->nullable();
            $table->date('warranty_until')->nullable();
            $table->string('status', 20);
            $table->unsignedInteger('version');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'id']);
        });

        Schema::create('engineering_asset_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')->constrained('engineering_assets')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->text('reason');
            $table->json('previous_snapshot');
            $table->json('corrected_snapshot');
            $table->timestamp('created_at');
            $table->unique(['asset_id', 'version']);
        });

        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->foreignId('asset_id')->nullable()->constrained('engineering_assets')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('asset_id');
        });
        Schema::dropIfExists('engineering_asset_revisions');
        Schema::dropIfExists('engineering_assets');
        Schema::dropIfExists('engineering_asset_impacts');
    }
};
