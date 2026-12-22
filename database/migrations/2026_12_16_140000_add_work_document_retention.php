<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_documents', function (Blueprint $table) {
            $table->unsignedInteger('attachment_policy_version')->nullable();
            $table->date('retain_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_documents', function (Blueprint $table) {
            $table->dropColumn(['attachment_policy_version', 'retain_until']);
        });
    }
};
