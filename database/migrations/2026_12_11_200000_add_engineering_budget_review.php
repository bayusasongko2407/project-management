<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_budget_revisions', function (Blueprint $table): void {
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('based_on_revision_id')->nullable()->constrained('engineering_budget_revisions')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->index(['status', 'id'], 'engineering_budget_review_queue_index');
        });

        Schema::create('engineering_budget_review_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_revision_id')->constrained('engineering_budget_revisions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 20);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->unsignedInteger('version');
            $table->text('note')->nullable();
            $table->timestamp('created_at');
            $table->index(['budget_revision_id', 'id'], 'engineering_budget_review_events_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_budget_review_events');

        Schema::table('engineering_budget_revisions', function (Blueprint $table): void {
            $table->dropIndex('engineering_budget_review_queue_index');
            $table->dropConstrainedForeignId('based_on_revision_id');
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropColumn(['version', 'submitted_at']);
        });
    }
};
