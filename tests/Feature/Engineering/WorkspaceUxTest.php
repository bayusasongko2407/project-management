<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringTask;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

class WorkspaceUxTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
    }

    private function actor(string ...$roles): User
    {
        return User::factory()->create()->assignRole($roles);
    }

    private function project(User $leader, User $client, string $name = 'Fixture project'): EngineeringProject
    {
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Fixture',
            'title' => $name, 'request_date' => '2026-12-14', 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture',
            'location' => 'Fixture', 'priority' => 'normal', 'required_date' => '2027-03-01',
            'status' => 'approved', 'version' => 1,
        ]);

        return EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id,
            'leader_id' => $leader->id, 'name' => $name, 'department' => 'Fixture', 'location' => 'Fixture',
            'classification' => 'capex', 'target_date' => '2027-03-01', 'status' => 'planning', 'version' => 1,
        ]);
    }

    private function asUser(User $user): void
    {
        Auth::forgetGuards();
        $this->actingAs($user, 'web');
    }

    public function test_project_and_request_filters_are_scoped_and_percent_is_literal(): void
    {
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $own = $this->project($leader, $client, 'Fixture% account');
        $this->project($leader, $this->actor('client'), 'FixtureX account');
        $this->asUser($client);
        $this->getJson('/api/v1/projects?q=Fixture&status=planning')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/projects?q=FixtureX')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/client-requests?q=Fixture&status=approved')->assertOk()->assertJsonCount(1, 'data');
        $this->asUser($leader);
        $this->getJson('/api/v1/projects?q=Fixture%25')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (string) $own->id);
        $this->getJson('/api/v1/projects?status=invalid')->assertUnprocessable();
    }

    public function test_user_search_and_email_filter_remain_administrator_only(): void
    {
        $admin = $this->actor('administrator');
        $this->actor('client')->forceFill(['name' => 'Unique% fixture', 'email_verified_at' => null])->save();
        $this->actor('client')->forceFill(['name' => 'UniqueX fixture'])->save();
        $this->asUser($admin);
        $this->getJson('/api/v1/users?q=Unique%25&status=pending_email')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email_verified', false);
        $this->asUser($this->actor('client'));
        $this->getJson('/api/v1/users?q=Unique')->assertForbidden();
    }

    public function test_wbs_tree_paginates_roots_with_complete_children_and_preserves_flat_contract(): void
    {
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $project = $this->project($leader, $client);
        $root = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01', 'title' => 'Root', 'version' => 1]);
        $child = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01.1', 'title' => 'Child', 'parent_id' => $root->id, 'version' => 1]);
        EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01.1.1', 'title' => 'Grandchild', 'parent_id' => $child->id, 'version' => 1]);
        EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '02', 'title' => 'Second', 'version' => 1]);
        $this->asUser($leader);
        $base = "/api/v1/projects/$project->id/wbs";
        $this->getJson($base.'?view=tree&per_page=1')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 2)->assertJsonPath('data.2.depth', 2);
        $this->getJson($base.'?view=tree&per_page=1&page=2')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Second');
        $this->getJson($base.'?per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.depth');
        $this->asUser($client);
        $this->getJson($base.'?view=tree')->assertNotFound();
    }

    public function test_work_queue_respects_assignment_membership_review_and_role_union(): void
    {
        $leader = $this->actor('project_leader', 'engineering_manager');
        $member = $this->actor('project_member', 'engineering_manager');
        $project = $this->project($leader, $this->actor('client'));
        $foreign = $this->project($this->actor('project_leader'), $this->actor('client'));
        foreach ([$project, $foreign] as $p) {
            $node = EngineeringWbsNode::create(['project_id' => $p->id, 'code' => '01', 'title' => 'Node', 'version' => 1]);
            EngineeringTask::create(['project_id' => $p->id, 'wbs_id' => $node->id, 'title' => 'Fixture task',
                'assignee_id' => $member->id, 'start_date' => '2026-12-01', 'due_date' => '2026-12-10',
                'weight_units' => 100, 'status' => 'pending_review', 'version' => 1]);
        }
        EngineeringTask::create(['project_id' => $project->id, 'wbs_id' => EngineeringWbsNode::where('project_id', $project->id)->value('id'), 'title' => 'Own report fixture',
            'assignee_id' => $leader->id, 'start_date' => '2026-12-01', 'due_date' => '2026-12-10',
            'weight_units' => 100, 'status' => 'pending_review', 'version' => 1]);
        DB::table('engineering_project_members')->insert(['project_id' => $project->id, 'user_id' => $member->id]);
        $this->asUser($member);
        $this->getJson('/api/v1/my-tasks?mode=assigned')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.project_id', (string) $project->id)->assertJsonMissingPath('data.0.predecessors');
        $this->asUser($leader);
        $this->getJson('/api/v1/my-tasks?mode=review')->assertOk()->assertJsonCount(1, 'data');
        $this->asUser($member);
        DB::table('engineering_project_members')->where('user_id', $member->id)->delete();
        $this->getJson('/api/v1/my-tasks?mode=assigned')->assertOk()->assertJsonCount(0, 'data');
        $this->asUser($this->actor('engineering_manager'));
        $this->getJson('/api/v1/my-tasks?mode=team')->assertForbidden();
    }
}
