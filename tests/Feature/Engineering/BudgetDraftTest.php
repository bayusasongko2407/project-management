<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class BudgetDraftTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
    }

    public function test_draft_amounts_and_annual_totals_use_funding_year_with_server_rounding(): void
    {
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        [$project, $wbs] = $this->project($leader, $client);
        [$second, $secondWbs] = $this->project($leader, $client);
        $this->as($manager);
        $year = $this->year(2027);
        $year2 = $this->year(2028);
        $this->postJson('/api/v1/annual-budgets', ['year' => 2027], $this->key())->assertConflict();

        $this->as($leader);
        $this->getJson('/api/v1/annual-budgets')->assertForbidden();
        $this->getJson('/api/v1/budget-funding-years?q=2028')->assertOk()
            ->assertJsonPath('data.0.year', 2028)->assertJsonMissingPath('data.0.draft_project_total');
        $route = "/api/v1/projects/$project->id/budgets";
        $this->getJson($route)->assertOk()->assertJsonPath('summary.draft_total', '0.00')
            ->assertJsonPath('summary.draft_revision', null);
        $model = $this->input($wbs, $year);
        $key = $this->key();
        $id = $this->postJson($route, $model, $key)->assertCreated()->assertJsonPath('data.version', 1)->json('data.id');
        $this->postJson($route, $model, $key)->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson($route, [...$model, 'quantity' => '3.0000'], $key)->assertConflict();
        $this->postJson($route, [...$model, 'code' => 'ITEM-1'], $this->key())->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson($route, [...$model, 'funding_year_id' => $year2, 'unit_price' => '2.00'], $this->key())->assertCreated();
        $this->postJson("/api/v1/projects/$second->id/budgets",
            $this->input($secondWbs, $year) + ['notes' => 'Fixture kedua'], $this->key())->assertCreated();

        $this->getJson($route.'?per_page=1')->assertOk()
            ->assertJsonPath('data.0.amount', '1.01')->assertJsonPath('data.0.quantity', '1.0050')
            ->assertJsonPath('data.0.code', 'ITEM-1')->assertJsonPath('summary.draft_total', '3.02')
            ->assertJsonPath('meta.total', 2);
        $this->patchJson('/api/v1/budget-lines/'.$id, ['version' => 1, 'unit_price' => '3.00'], $this->key())
            ->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson('/api/v1/budget-lines/'.$id, ['version' => 1, 'unit_price' => '2.00'], $this->key())->assertConflict();
        $this->getJson($route.'?funding_year_id='.$year)->assertOk()
            ->assertJsonPath('data.0.amount', '3.02')->assertJsonPath('summary.draft_total', '3.02');
        $this->assertDatabaseCount('engineering_budget_items', 3);

        $this->as($manager);
        $this->getJson('/api/v1/annual-budgets?q=2027')->assertOk()->assertJsonPath('data.0.draft_project_total', '4.03');
        $this->getJson('/api/v1/annual-budgets?q=2028')->assertOk()->assertJsonPath('data.0.draft_project_total', '2.01');
    }

    public function test_scope_and_validation_reject_foreign_wbs_and_changes_to_nondraft(): void
    {
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $outsider = $this->actor('project_leader');
        [$project, $wbs] = $this->project($leader, $client);
        [, $foreign] = $this->project($outsider, $client);
        $this->as($manager);
        $year = $this->year(2027);

        $this->as($leader);
        $route = "/api/v1/projects/$project->id/budgets";
        $input = $this->input($wbs, $year);
        $this->postJson($route, [...$input, 'wbs_id' => (string) $foreign->id], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('wbs_id');
        $this->postJson($route, [...$input, 'quantity' => '0.0000'], $this->key())->assertUnprocessable();
        $this->postJson($route, [...$input, 'quantity' => '10', 'unit_price' => '999999999999999999.99'], $this->key())->assertUnprocessable();
        $this->postJson($route, $input + ['amount' => '0.00'], $this->key())->assertUnprocessable();
        $this->postJson($route, $input + ['status' => 'approved'], $this->key())->assertUnprocessable();
        $id = $this->postJson($route, $input, $this->key())->assertCreated()->json('data.id');

        $this->as($client);
        $this->getJson($route)->assertForbidden();
        $this->as($outsider);
        $this->getJson($route)->assertNotFound();
        $this->patchJson('/api/v1/budget-lines/'.$id, ['version' => 1, 'unit_price' => '1.00'], $this->key())->assertNotFound();
        $this->as($manager);
        $this->getJson($route)->assertOk();
        $this->patchJson('/api/v1/budget-lines/'.$id, ['version' => 1, 'unit_price' => '1.00'], $this->key())->assertForbidden();

        $this->as($leader);
        DB::table('engineering_budget_revisions')->where('project_id', $project->id)->update(['status' => 'approved']);
        $this->patchJson('/api/v1/budget-lines/'.$id, ['version' => 1, 'unit_price' => '9.00'], $this->key())->assertConflict();
        $this->postJson($route, [...$input, 'code' => 'NEW-LINE'], $this->key())->assertConflict();
        $this->assertDatabaseCount('engineering_budget_revisions', 1);
        $this->assertDatabaseHas('engineering_budget_items', ['id' => $id, 'version' => 1]);
        $this->as($manager);
        $this->getJson('/api/v1/annual-budgets')->assertOk()->assertJsonPath('data.0.draft_project_total', '0.00');
    }

    public function test_submission_review_and_revision_preserve_the_previous_rab(): void
    {
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader');
        $analyst = $this->actor('engineering_analyst');
        $outsider = $this->actor('project_leader');
        [$project, $wbs] = $this->project($leader, $this->actor('client'));
        $this->as($manager);
        $year = $this->year(2027);
        $path = "/api/v1/projects/$project->id/budgets";
        $revisions = "/api/v1/projects/$project->id/budget-revisions";
        $this->as($leader);
        $line = $this->postJson($path, $this->input($wbs, $year), $this->key())->assertCreated()->json('data.id');
        $draft = $this->getJson($path)->assertOk()->json('summary.snapshot');
        $budget = '/api/v1/budgets/'.$draft['id'];
        $this->patchJson('/api/v1/budget-lines/'.$line, ['version' => 1, 'unit_price' => '3.00'], $this->key())->assertOk();
        $this->postJson($budget.'/submit', ['version' => $draft['version']], $this->key())->assertConflict();
        $current = $this->getJson($path)->assertOk()->json('summary.snapshot.version');
        $key = $this->key();
        $submitted = $this->postJson($budget.'/submit', ['version' => $current], $key)
            ->assertOk()->assertJsonPath('data.status', 'under_review')->json('data');
        $this->postJson($budget.'/submit', ['version' => $current], $key)->assertOk()->assertExactJson(['data' => $submitted]);
        $this->patchJson('/api/v1/budget-lines/'.$line, ['version' => 2, 'unit_price' => '2.00'], $this->key())->assertConflict();
        $this->postJson($path, [...$this->input($wbs, $year), 'code' => 'NEW'], $this->key())->assertConflict();

        $this->as($analyst);
        $this->getJson('/api/v1/budget-reviews')->assertOk()->assertJsonPath('data.0.id', $draft['id']);
        $original = $this->getJson($path.'?revision_id='.$draft['id'])->assertOk()
            ->assertJsonPath('summary.draft_total', '0.00')->assertJsonPath('summary.snapshot_total', '3.02')->json('data.0');
        $this->postJson($budget.'/review', ['version' => $submitted['version'], 'decision' => 'return'], $this->key())
            ->assertUnprocessable()->assertJsonValidationErrors('note');
        $returned = $this->postJson($budget.'/review', [
            'version' => $submitted['version'], 'decision' => 'return', 'note' => 'Periksa kuantitas material.',
        ], $this->key())->assertOk()->assertJsonPath('data.status', 'revision_required')->json('data');
        $this->getJson('/api/v1/budget-reviews')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson($budget.'/history')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.note', 'Periksa kuantitas material.')->assertJsonPath('data.1.action', 'submit');

        $this->as($outsider);
        $this->getJson($budget.'/history')->assertNotFound();
        $this->getJson($revisions)->assertNotFound();
        $this->as($leader);
        $new = $this->postJson($budget.'/revisions', ['version' => $returned['version']], $this->key())
            ->assertCreated()->assertJsonPath('data.status', 'draft')->json('data.id');
        $this->postJson($budget.'/revisions', ['version' => $returned['version']], $this->key())->assertConflict();
        $this->getJson($revisions)->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.number', 2)->assertJsonPath('data.0.based_on_revision_id', $draft['id']);
        $copy = $this->getJson($path)->assertOk()->assertJsonPath('summary.snapshot.id', $new)
            ->assertJsonPath('data.0.budget_line_id', $original['budget_line_id'])->assertJsonPath('data.0.amount', '3.02')->json('data.0');
        $this->assertNotSame($line, $copy['id']);
        $this->patchJson('/api/v1/budget-lines/'.$copy['id'], ['version' => 1, 'quantity' => '2.0000'], $this->key())->assertOk();
        $current = $this->getJson($path)->assertOk()->json('summary.snapshot.version');
        $newBudget = '/api/v1/budgets/'.$new;
        $submitted = $this->postJson($newBudget.'/submit', ['version' => $current], $this->key())->assertOk()->json('data');
        $this->as($analyst);
        $this->postJson($newBudget.'/review', ['version' => $submitted['version'], 'decision' => 'recommend'], $this->key())
            ->assertOk()->assertJsonPath('data.status', 'pending_approval');
        $this->getJson($path.'?revision_id='.$new)->assertOk()->assertJsonPath('summary.snapshot_total', '6.00')
            ->assertJsonPath('summary.previous_snapshot_total', '3.02')->assertJsonPath('summary.snapshot_delta', '2.98');
        $this->getJson($path.'?revision_id='.$draft['id'])->assertOk()->assertJsonPath('data.0.amount', '3.02')
            ->assertJsonPath('summary.snapshot.status', 'revision_required');
        $this->assertDatabaseCount('engineering_budget_review_events', 5);
        $this->assertDatabaseCount('engineering_budget_notices', 4);
        $this->as($leader);
        $notice = $this->getJson('/api/v1/notifications/budgets')->assertOk()
            ->assertJsonPath('data.0.event', 'recommend')->assertJsonPath('meta.unread_count', 2)->json('data.0.id');
        $readKey = $this->key();
        $saved = $this->postJson("/api/v1/notifications/budgets/$notice/read", [], $readKey)->assertOk()->json();
        $this->postJson("/api/v1/notifications/budgets/$notice/read", [], $readKey)->assertExactJson($saved);
        $this->getJson('/api/v1/notifications/budgets')->assertOk()->assertJsonPath('meta.unread_count', 1);
        $this->as($outsider);
        $this->getJson('/api/v1/notifications/budgets')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/notifications/budgets/$notice/read", [], $this->key())->assertNotFound();
        $this->as($analyst);
        $analystNotice = $this->getJson('/api/v1/notifications/budgets')->assertOk()->assertJsonPath('meta.total', 2)->json('data.0.id');
        $analyst->syncRoles(['project_member']);
        $this->as($analyst->fresh());
        $this->getJson('/api/v1/notifications/budgets')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/notifications/budgets/$analystNotice/read", [], $this->key())->assertNotFound();
        DB::table('engineering_projects')->where('id', $project->id)->update(['leader_id' => $outsider->id]);
        $this->as($leader);
        $this->getJson('/api/v1/notifications/budgets')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/notifications/budgets/$notice/read", [], $this->key())->assertNotFound();

    }

    public function test_dual_role_submitter_cannot_review_own_rab_and_empty_draft_cannot_submit(): void
    {
        $manager = $this->actor('engineering_manager');
        $leader = $this->actor('project_leader')->assignRole('engineering_analyst');
        [$project, $wbs] = $this->project($leader, $this->actor('client'));
        $this->as($manager);
        $year = $this->year(2027);
        $id = DB::table('engineering_budget_revisions')->insertGetId(['project_id' => $project->id, 'number' => 1, 'status' => 'draft']);
        $budget = '/api/v1/budgets/'.$id;
        $this->as($leader);
        $this->postJson($budget.'/submit', ['version' => 1], $this->key())->assertConflict();
        $path = "/api/v1/projects/$project->id/budgets";
        $this->postJson($path, $this->input($wbs, $year), $this->key())->assertCreated();
        $version = $this->getJson($path)->assertOk()->json('summary.snapshot.version');
        $newVersion = $this->postJson($budget.'/submit', ['version' => $version], $this->key())->assertOk()->json('data.version');
        $this->getJson('/api/v1/budget-reviews')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson($budget.'/review', ['version' => $newVersion, 'decision' => 'recommend'], $this->key())->assertForbidden();
        $this->as($manager);
        $this->postJson($budget.'/review', ['version' => $newVersion, 'decision' => 'recommend'], $this->key())->assertForbidden();
        $this->assertDatabaseHas('engineering_budget_revisions', ['id' => $id, 'status' => 'under_review']);
    }

    private function year(int $year): string
    {
        return $this->postJson('/api/v1/annual-budgets', ['year' => $year], $this->key())->assertCreated()->json('data.id');
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }

    private function as(User $user): void
    {
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function project(User $leader, User $client): array
    {
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture', 'request_date' => '2026-12-11', 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture',
            'location' => 'Plant', 'priority' => 'normal', 'required_date' => '2027-01-01', 'status' => 'approved',
        ]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id,
            'leader_id' => $leader->id, 'name' => 'Fixture', 'department' => 'Engineering', 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => '2027-01-01', 'status' => 'planning',
        ]);
        $wbs = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01', 'title' => 'Fixture']);

        return [$project, $wbs];
    }

    private function input(EngineeringWbsNode $wbs, string $year): array
    {
        return [
            'funding_year_id' => $year, 'wbs_id' => (string) $wbs->id, 'code' => 'item-1',
            'description' => 'Material uji', 'unit' => 'meter', 'category' => 'Material',
            'classification' => 'capex', 'quantity' => '1.0050', 'unit_price' => '1.00',
        ];
    }
}
