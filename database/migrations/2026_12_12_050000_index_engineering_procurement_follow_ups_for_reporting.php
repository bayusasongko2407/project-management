<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_procurement_follow_ups', function (Blueprint $table): void {
            $table->index(['spp_id', 'spp_item_id', 'followed_up_on', 'id'], 'engineering_follow_ups_target_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('engineering_procurement_follow_ups', function (Blueprint $table): void {
            $table->dropIndex('engineering_follow_ups_target_date_idx');
        });
    }
};
