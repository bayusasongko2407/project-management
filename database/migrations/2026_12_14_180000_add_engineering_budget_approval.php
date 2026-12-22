<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineering_funding_years', function (Blueprint $table): void {
            $table->decimal('cap_amount', 20, 2)->nullable();
            $table->unsignedInteger('version')->default(1);
        });
        Schema::table('engineering_budget_revisions', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->json('approval_snapshot')->nullable();
            $table->string('approval_hash', 64)->nullable();
        });
        Schema::create('engineering_annual_cap_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('funding_year_id')->constrained('engineering_funding_years')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->decimal('previous_amount', 20, 2)->nullable();
            $table->decimal('cap_amount', 20, 2);
            $table->unsignedInteger('version');
            $table->text('reason');
            $table->timestamp('created_at');
            $table->unique(['funding_year_id', 'version'], 'engineering_annual_cap_event_version');
        });
        // Current allocation projection. Historical approvals remain on immutable revision snapshots.
        Schema::create('engineering_budget_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('funding_year_id')->constrained('engineering_funding_years')->restrictOnDelete();
            $table->foreignId('project_id')->constrained('engineering_projects')->restrictOnDelete();
            $table->foreignId('budget_revision_id')->constrained('engineering_budget_revisions')->restrictOnDelete();
            $table->decimal('amount', 20, 2);
            $table->unique(['funding_year_id', 'project_id'], 'engineering_budget_year_project_allocation');
        });
        // Preserve any legacy approved totals without inventing actors, dates or approval hashes.
        $latest = DB::table('engineering_budget_revisions')->where('status', 'approved')
            ->groupBy('project_id')->selectRaw('project_id, MAX(number) as number');
        $totals = DB::table('engineering_budget_revisions as revision')->joinSub($latest, 'latest', fn ($join) => $join
            ->on('latest.project_id', 'revision.project_id')->on('latest.number', 'revision.number'))
            ->join('engineering_budget_items as item', 'item.budget_revision_id', 'revision.id')
            ->join('engineering_budget_lines as line', 'line.id', 'item.budget_line_id')
            ->whereColumn('line.project_id', 'revision.project_id')
            ->groupBy('line.funding_year_id', 'revision.project_id', 'revision.id')
            ->selectRaw('line.funding_year_id, revision.project_id, revision.id as budget_revision_id, SUM(item.amount) as amount')->get();
        foreach ($totals as $total) {
            DB::table('engineering_budget_allocations')->insert((array) $total);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('engineering_budget_allocations');
        Schema::dropIfExists('engineering_annual_cap_events');
        Schema::table('engineering_budget_revisions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approved_at', 'approval_snapshot', 'approval_hash']);
        });
        Schema::table('engineering_funding_years', fn (Blueprint $table) => $table->dropColumn(['cap_amount', 'version']));
    }
};
