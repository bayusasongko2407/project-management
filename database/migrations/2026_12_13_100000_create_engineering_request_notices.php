<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_request_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('request_id')->constrained('engineering_requests')->restrictOnDelete();
            $table->unsignedInteger('request_version');
            $table->string('event', 24);
            $table->string('permission', 80);
            $table->timestamp('created_at');
            $table->timestamp('read_at')->nullable();
            $table->unique(['user_id', 'request_id', 'request_version', 'event'], 'engineering_request_notice_key');
            $table->index(['user_id', 'read_at', 'id'], 'engineering_request_notice_inbox');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_request_notices');
    }
};
