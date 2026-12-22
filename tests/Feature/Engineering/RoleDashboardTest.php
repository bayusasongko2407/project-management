<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringTask;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class RoleDashboardTest extends TestCase
{
    use EngineeringRefreshDatabase;

    public function test_dashboard_uses_project_role_and_record_scopes_for_all_roles(): void
    {
        $this->seed(EngineeringRolesSeeder::class);
        $this->travelTo(Carbon::parse('2027-01-03T17:15:00Z'));
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $client = $this->actor('client');
        $assetOfficer = $this->actor('engineering_fixed_asset');
        $administrator = $this->actor('administrator');
        [$project, $source] = $this->project($leader, $client);
        [$other, $otherSource] = $this->project($this->actor('project_leader'), $this->actor('client'));
        DB::table('engineering_project_members')->insert(['project_id' => $project->id, 'user_id' => $member->id]);
        $this->task($project, $member, 'pending_review');
        $this->task($project, $this->actor('project_member'), 'in_progress');
        $this->task($other, $this->actor('project_member'), 'todo');
        $source->update(['status' => 'submitted']);
        $otherSource->update(['status' => 'verified']);
        $this->request($client, 'draft');
        $this->actor('client')->forceFill(['active' => false])->save();
        DB::table('engineering_progress_publications')->insert([
            ['project_id' => $project->id, 'actor_id' => $leader->id, 'progress_units' => 2000, 'created_at' => now()],
            ['project_id' => $project->id, 'actor_id' => $leader->id, 'progress_units' => 2500, 'created_at' => now()],
        ]);
        DB::table('engineering_asset_impacts')->insert([
            'project_id' => $project->id, 'status' => 'applicable', 'version' => 1, 'recorded_by' => $leader->id, 'recorded_at' => now(),
        ]);
        DB::table('engineering_assets')->insert([
            'project_id' => $project->id, 'code' => 'A1', 'code_key' => hash('sha256', 'A1'), 'name' => 'Aset fixture',
            'category' => 'Fixture', 'location' => 'Plant', 'department' => 'Engineering', 'status' => 'identified',
            'version' => 1, 'recorded_by' => $assetOfficer->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $admin = $this->summary($administrator);
        $this->assertSame(['accounts' => User::query()->count(), 'inactive_accounts' => 1], $admin);
        $this->getJson('/api/v1/reports')->assertForbidden();

        $clientMetrics = $this->summary($client);
        $this->assertSame(['requests' => 2, 'projects' => 1, 'projects_with_published_progress' => 1, 'uat_to_review' => 0, 'final_bast_pending' => 0, 'final_bast_archived' => 0], $clientMetrics);
        $this->getJson('/api/v1/client-requests')->assertOk()->assertJsonPath('meta.total', $clientMetrics['requests']);
        $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('meta.total', $clientMetrics['projects']);

        $memberMetrics = $this->summary($member);
        $this->assertSame(1, $memberMetrics['open_tasks']);
        $this->assertArrayNotHasKey('assets_to_verify', $memberMetrics);
        $this->assertArrayNotHasKey('procurement_follow_up_due', $memberMetrics);
        $this->getJson('/api/v1/tasks?project_id='.$project->id)->assertOk()->assertJsonPath('meta.total', $memberMetrics['open_tasks']);

        $leaderMetrics = $this->summary($leader);
        $this->assertSame(2, $leaderMetrics['open_tasks']);
        $this->assertSame(1, $leaderMetrics['tasks_to_verify']);
        $this->assertSame(1, $leaderMetrics['projects']);
        $this->assertArrayNotHasKey('uat_to_review', $leaderMetrics);

        $managerMetrics = $this->summary($this->actor('engineering_manager'));
        $this->assertSame(1, $managerMetrics['requests_to_decide']);
        $this->assertSame(2, $managerMetrics['projects']);
        $this->assertArrayNotHasKey('accounts', $managerMetrics);

        $eaMetrics = $this->summary($this->actor('engineering_administration'));
        $this->assertSame(1, $eaMetrics['requests_to_verify']);
        $this->assertArrayHasKey('bast_to_prepare', $eaMetrics);
        $this->assertArrayNotHasKey('outstanding_spp', $eaMetrics);

        $faMetrics = $this->summary($assetOfficer);
        $this->assertSame(1, $faMetrics['asset_projects']);
        $this->assertSame(1, $faMetrics['assets_to_verify']);
        $this->assertArrayNotHasKey('open_tasks', $faMetrics);
        $this->getJson('/api/v1/asset-projects')->assertOk()->assertJsonPath('meta.total', $faMetrics['asset_projects']);

        $analyst = $this->summary($this->actor('engineering_analyst'));
        $this->assertSame(0, $analyst['budgets_to_review']);
        $this->assertSame(0, $analyst['outstanding_spp']);
        $this->assertArrayNotHasKey('bast_to_prepare', $analyst);
        $this->travelBack();
    }

    private function summary(User $user): array
    {
        Sanctum::actingAs($user, ['engineering:api']);

        return array_column($this->getJson('/api/v1/dashboard')->assertOk()
            ->assertJsonPath('data.as_of', '2027-01-04')->json('data.metrics'), 'value', 'key');
    }

    private function project(User $leader, User $client): array
    {
        $source = $this->request($client, 'approved');
        $source->update(['leader_id' => $leader->id]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $source->id, 'client_id' => $client->id, 'leader_id' => $leader->id,
            'name' => 'Fixture dashboard', 'department' => 'Engineering', 'location' => 'Plant',
            'classification' => 'capex', 'target_date' => '2027-01-10', 'status' => 'planning',
        ]);

        return [$project, $source];
    }

    private function request(User $client, string $status): EngineeringRequest
    {
        return EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture dashboard', 'request_date' => '2027-01-01', 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture',
            'location' => 'Plant', 'priority' => 'normal', 'required_date' => '2027-01-10', 'status' => $status,
        ]);
    }

    private function task(EngineeringProject $project, User $member, string $status): void
    {
        $wbs = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => (string) Str::uuid(), 'title' => 'Fixture']);
        EngineeringTask::create([
            'project_id' => $project->id, 'wbs_id' => $wbs->id, 'assignee_id' => $member->id, 'title' => 'Fixture',
            'start_date' => '2027-01-01', 'due_date' => '2027-01-10', 'weight_units' => 100, 'status' => $status,
        ]);
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }
}
