<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineering_project_initiatives', function (Blueprint $table) {
            $table->id();
            $table->string('name', 200);
            $table->text('brief')->nullable();
            $table->foreignId('manager_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('drafter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('project_id')->nullable()->unique()->constrained('engineering_projects')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['drafter_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_project_initiatives');
    }
};
