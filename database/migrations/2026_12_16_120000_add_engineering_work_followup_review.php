<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_work_followups', function (Blueprint $table) {
            $table->string('status', 24)->default('recorded');
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('review_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            // Keep the foreign key's closeout_id index independent of this review index.
            $table->index(['obligation_key', 'closeout_id', 'status'], 'work_followup_obligation_status');
        });
    }

    public function down(): void
    {
        Schema::table('engineering_work_followups', function (Blueprint $table) {
            $table->dropIndex('work_followup_obligation_status');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'version', 'review_reason', 'reviewed_at']);
        });
    }
};
