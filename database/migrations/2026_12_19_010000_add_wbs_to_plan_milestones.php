<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_plan_milestones', function (Blueprint $table): void {
            $table->foreignId('node_id')->nullable()->constrained('engineering_plan_nodes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_plan_milestones', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('node_id');
        });
    }
};
