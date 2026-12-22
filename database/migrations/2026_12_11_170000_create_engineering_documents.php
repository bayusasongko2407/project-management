<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('request_id')->nullable()->constrained('engineering_requests')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->uuid('storage_key')->unique();
            $table->string('original_name', 180);
            $table->string('mime', 60);
            $table->unsignedInteger('size_bytes');
            $table->char('sha256', 64);
            $table->timestamp('created_at');
            $table->index(['request_id', 'id']);
            $table->index(['project_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_documents');
    }
};
