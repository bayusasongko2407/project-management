<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('active')->default(true);
            $t->string('department',120)->nullable();
        });
        Schema::create('engineering_requests', function (Blueprint $t) {
            $t->id(); $t->uuid('number')->unique();
            $t->foreignId('requester_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('leader_id')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('department',120); $t->string('title',200);
            $t->date('request_date'); $t->text('background'); $t->text('current_condition');
            $t->text('expected_condition'); $t->text('scope'); $t->string('location',200);
            $t->string('priority',20); $t->date('required_date');
            $t->string('status',32)->default('draft')->index();
            $t->text('decision_reason')->nullable(); $t->unsignedInteger('version')->default(1); $t->timestamps();
            $t->index(['requester_id','status']);
        });
        Schema::create('engineering_projects', function (Blueprint $t) {
            $t->id(); $t->uuid('code')->unique(); $t->foreignId('request_id')->unique()->constrained('engineering_requests')->restrictOnDelete();
            $t->foreignId('client_id')->constrained('users')->restrictOnDelete(); $t->foreignId('leader_id')->constrained('users')->restrictOnDelete();
            $t->string('name',200); $t->string('department',120); $t->string('location',200);
            $t->string('classification',16); $t->date('target_date'); $t->string('status',32)->default('initiated')->index();
            $t->text('survey')->nullable(); $t->text('scope')->nullable(); $t->text('acceptance_criteria')->nullable();
            $t->unsignedInteger('version')->default(1); $t->timestamps();
        });
        Schema::create('engineering_project_members', function (Blueprint $t) {
            $t->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->primary(['project_id','user_id']);
        });
        Schema::create('engineering_audit', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('action',80); $t->string('entity',80); $t->unsignedBigInteger('entity_id');
            $t->json('changes'); $t->uuid('request_id')->nullable(); $t->timestamp('created_at');
            $t->index(['entity','entity_id']);
        });
        Schema::create('engineering_idempotency', function (Blueprint $t) {
            $t->id(); $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('key_hash',64); $t->string('request_hash',64); $t->unsignedSmallInteger('status')->nullable();
            $t->longText('response')->nullable(); $t->timestamp('created_at'); $t->unique(['actor_id','key_hash']);
        });
    }
    public function down(): void {
        foreach (['engineering_idempotency','engineering_audit','engineering_project_members','engineering_projects','engineering_requests'] as $table) Schema::dropIfExists($table);
        Schema::table('users',fn(Blueprint $t)=>$t->dropColumn(['active','department']));
    }
};
