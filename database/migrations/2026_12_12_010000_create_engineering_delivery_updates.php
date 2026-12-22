<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_delivery_updates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('allocation_id')->constrained('engineering_po_allocations')->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->date('expected_on')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at');
            $table->unique(['allocation_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_delivery_updates');
    }
};
