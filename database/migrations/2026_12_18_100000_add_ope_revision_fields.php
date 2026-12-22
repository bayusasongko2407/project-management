<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_opes', function (Blueprint $table): void {
            $table->date('target_date')->nullable();
            $table->text('scope')->nullable();
            $table->text('specification')->nullable();
            $table->string('ope_type_key', 40)->nullable();
            $table->string('ope_type_name', 120)->nullable();
            $table->json('ope_attachment_requirements')->nullable();
        });
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->string('ope_category', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_documents', function (Blueprint $table): void {
            $table->dropColumn('ope_category');
        });
        Schema::table('engineering_opes', function (Blueprint $table): void {
            $table->dropColumn(['target_date', 'scope', 'specification', 'ope_type_key', 'ope_type_name', 'ope_attachment_requirements']);
        });
    }
};
