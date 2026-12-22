<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_material_versions', fn (Blueprint $table) => $table->string('budget_code')->nullable());
    }

    public function down(): void
    {
        Schema::table('engineering_material_versions', fn (Blueprint $table) => $table->dropColumn('budget_code'));
    }
};
