<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_bast_releases', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('bast_id')->constrained('engineering_bast_documents')->restrictOnDelete();
            $t->foreignId('bast_version_id')->unique()->constrained('engineering_bast_versions')->restrictOnDelete();
            $t->foreignId('manager_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('asset_officer_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('canonical_document_id')->unique()->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('signed_document_id')->nullable()->unique()->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('upload_verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('supersedes_id')->nullable()->constrained('engineering_bast_releases')->restrictOnDelete();
            $t->string('method', 12);
            $t->string('acceptance', 16);
            $t->string('status', 16);
            $t->json('snapshot');
            $t->char('snapshot_hash', 64);
            $t->char('pdf_hash', 64);
            $t->text('reason');
            $t->timestamp('client_accepted_at')->nullable();
            $t->timestamp('upload_verified_at')->nullable();
            $t->timestamp('created_at');
        });
        Schema::create('engineering_bast_signatures', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('release_id')->constrained('engineering_bast_releases')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('party', 12);
            $t->string('actor_name', 255);
            $t->unsignedInteger('account_version');
            $t->char('document_hash', 64);
            $t->string('consent_version', 40);
            $t->string('ip', 45)->nullable();
            $t->string('device', 500);
            $t->string('request_id', 100)->nullable();
            $t->timestamp('created_at');
            $t->unique(['release_id', 'party']);
        });
        Schema::create('engineering_bast_final_events', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('bast_id')->constrained('engineering_bast_documents')->restrictOnDelete();
            $t->foreignId('release_id')->nullable()->constrained('engineering_bast_releases')->restrictOnDelete();
            $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->unsignedInteger('version');
            $t->string('action', 30);
            $t->text('reason');
            $t->json('snapshot');
            $t->char('snapshot_hash', 64);
            $t->timestamp('created_at');
            $t->unique(['bast_id', 'version']);
        });
        Schema::create('engineering_bast_archives', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('release_id')->unique()->constrained('engineering_bast_releases')->restrictOnDelete();
            $t->foreignId('pdf_document_id')->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('evidence_document_id')->unique()->constrained('engineering_documents')->restrictOnDelete();
            $t->foreignId('archived_by')->constrained('users')->restrictOnDelete();
            $t->char('pdf_hash', 64);
            $t->char('evidence_hash', 64);
            $t->dateTime('retained_until');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['engineering_bast_archives', 'engineering_bast_final_events', 'engineering_bast_signatures', 'engineering_bast_releases'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
