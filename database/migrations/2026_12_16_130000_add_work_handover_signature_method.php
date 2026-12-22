<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_work_handovers', function (Blueprint $table) {
            $table->string('signature_method', 24)->default('signed_pdf');
            $table->json('manager_signature')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('engineering_work_handovers', function (Blueprint $table) {
            $table->dropColumn(['manager_signature', 'signature_method']);
        });
    }
};
