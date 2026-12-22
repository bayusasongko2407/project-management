<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('spp_id')->constrained('engineering_spps')->restrictOnDelete();
            $table->string('event_key', 180);
            $table->date('follow_up_date');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['user_id', 'event_key'], 'engineering_notifications_user_event_uq');
            $table->index(['user_id', 'read_at', 'created_at'], 'engineering_notifications_user_read_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_notifications');
    }
};
