<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_bast_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained('engineering_projects')->restrictOnDelete();
            $table->string('number', 80)->nullable();
            $table->char('number_key', 64)->nullable()->unique();
            $table->string('status', 20);
            $table->unsignedInteger('version');
            $table->unsignedInteger('handover_number');
            $table->unsignedInteger('current_draft_number')->nullable();
            $table->timestamps();
        });

        Schema::create('engineering_bast_handovers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bast_id')->constrained('engineering_bast_documents')->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->json('basis');
            $table->char('basis_hash', 64);
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->unique(['bast_id', 'number']);
        });

        Schema::create('engineering_bast_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bast_id')->constrained('engineering_bast_documents')->restrictOnDelete();
            $table->foreignId('handover_id')->constrained('engineering_bast_handovers')->restrictOnDelete();
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->date('document_on');
            $table->text('work_summary');
            $table->string('engineering_representative', 200);
            $table->string('engineering_title', 120);
            $table->string('client_representative', 200);
            $table->string('client_title', 120);
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
            $table->unique(['bast_id', 'number']);
        });

        Schema::create('engineering_bast_reviews', function (Blueprint $table): void {
            $table->foreignId('bast_version_id')->primary()->constrained('engineering_bast_versions')->restrictOnDelete();
            $table->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $table->string('decision', 12);
            $table->text('reason')->nullable();
            $table->timestamp('created_at');
        });

        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->foreignId('bast_version_id')->nullable()->constrained('engineering_bast_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('bast_version_id');
        });
        Schema::dropIfExists('engineering_bast_reviews');
        Schema::dropIfExists('engineering_bast_versions');
        Schema::dropIfExists('engineering_bast_handovers');
        Schema::dropIfExists('engineering_bast_documents');
    }
};
