<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_project_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->json('before');
            $t->json('after');
            $t->text('reason');
            $t->string('status', 24)->default('pending');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('decision_reason')->nullable();
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_project_revisions');
    }
};
