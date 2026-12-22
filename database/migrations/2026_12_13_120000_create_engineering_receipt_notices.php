<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_receipt_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('receipt_id')->constrained('engineering_material_receipts')->restrictOnDelete();
            $table->unsignedInteger('receipt_version');
            $table->string('event', 24);
            $table->timestamp('created_at');
            $table->timestamp('read_at')->nullable();
            $table->unique(['user_id', 'receipt_id', 'receipt_version', 'event'], 'engineering_receipt_notice_key');
            $table->index(['user_id', 'read_at', 'id'], 'engineering_receipt_notice_inbox');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_receipt_notices');
    }
};
