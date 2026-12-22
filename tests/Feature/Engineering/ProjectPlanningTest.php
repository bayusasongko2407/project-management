<?php

namespace Tests\Feature\Engineering;

use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class ProjectPlanningTest extends TestCase
{
    use EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
    }

    public function test_wbs_and_dependencies_reject_cycles_and_foreign_records(): void
    {
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $client = $this->actor('client');
        $project = $this->project($leader, $client, $member);
        $other = $this->project($leader, $client, $member);
        $this->as($leader);
        $root = $this->node($project, '01');
        $leaf = $this->node($project, '01.1', $root);
        $otherLeaf = $this->node($other, '01');
        $this->patchJson("/api/v1/wbs/$root", ['version' => 1, 'parent_id' => $leaf], $this->key())->assertUnprocessable();
        $this->patchJson("/api/v1/wbs/$leaf", ['version' => 1, 'parent_id' => $otherLeaf], $this->key())->assertUnprocessable();
        $this->patchJson("/api/v1/wbs/$leaf", ['version' => 1, 'code' => '02'], $this->key())->assertUnprocessable();
        $this->postJson("/api/v1/projects/$project->id/wbs", ['code' => '01', 'title' => 'Duplicate'], $this->key())->assertUnprocessable();
        $this->postJson('/api/v1/tasks', $this->taskData($project, $root, $member) + ['weight' => '1'], $this->key())->assertUnprocessable();
        $this->postJson('/api/v1/tasks', $this->taskData($project, $otherLeaf, $member) + ['weight' => '1'], $this->key())->assertUnprocessable();
        $a = $this->postJson('/api/v1/tasks', $this->taskData($project, $leaf, $member) + ['weight' => '1'], $this->key())->assertCreated()->json('data.id');
        $b = $this->postJson('/api/v1/tasks', $this->taskData($project, $leaf, $member) + ['predecessor_ids' => [$a], 'weight' => '1'], $this->key())->assertCreated()->json('data.id');
        $c = $this->postJson('/api/v1/tasks', $this->taskData($project, $leaf, $member) + ['predecessor_ids' => [$b], 'weight' => '1'], $this->key())->assertCreated()->json('data.id');
        $foreign = $this->postJson('/api/v1/tasks', $this->taskData($other, $otherLeaf, $member) + ['weight' => '1'], $this->key())->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/tasks/$a", ['version' => 1, 'predecessor_ids' => [$c]], $this->key())->assertUnprocessable();
        $this->patchJson("/api/v1/tasks/$a", ['version' => 1, 'predecessor_ids' => [$a]], $this->key())->assertUnprocessable();
        $this->patchJson("/api/v1/tasks/$a", ['version' => 1, 'predecessor_ids' => [$foreign]], $this->key())->assertUnprocessable();
        $this->postJson("/api/v1/projects/$project->id/wbs", ['code' => '01.1.1', 'title' => 'Blocked', 'parent_id' => $leaf], $this->key())->assertUnprocessable();
        $this->getJson("/api/v1/projects/$project->id/planning-options?kind=members")->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertDatabaseCount('engineering_task_dependencies', 2);
    }

    public function test_verified_progress_uses_leaf_weights_and_legacy_client_publication_is_disabled(): void
    {
        Process::fake();
        Storage::fake('local');
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $otherMember = $this->actor('project_member');
        $client = $this->actor('client');
        $outsider = $this->actor('client');
        $project = $this->project($leader, $client, $member, $otherMember);
        $progress = "/api/v1/projects/$project->id/progress";
        $this->as($leader);
        $this->getJson($progress)->assertOk()->assertJsonPath('data.verified_percent', null);
        $leaf = $this->node($project, '01');
        $idempotency = $this->key();
        $body = $this->taskData($project, $leaf, $member) + ['weight' => '25'];
        $task = $this->postJson('/api/v1/tasks', $body, $idempotency)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/tasks', $body, $idempotency)->assertCreated()->assertJsonPath('data.id', $task);
        $this->postJson('/api/v1/tasks', $this->taskData($project, $leaf, $otherMember) + ['weight' => '75'], $this->key())->assertCreated();
        $path = "/api/v1/tasks/$task";
        $this->as($otherMember);
        $this->getJson("$path/history")->assertNotFound();
        $this->as($member);
        $this->getJson("/api/v1/tasks?project_id=$project->id")->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonMissingPath('data.0.predecessors');
        $file = $this->post('/api/v1/files', [
            'subject_type' => 'task', 'subject_id' => $task, 'version' => 1,
            'file' => UploadedFile::fake()->createWithContent('evidence.pdf', '%PDF-1.4 fixture'),
        ], $this->key() + ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.version', 2)->json('data.id');
        $this->postJson("$path/progress", $this->report(1, '80.00'), $this->key())->assertConflict();
        $this->postJson("$path/progress", $this->report(2, '80.00') + ['evidence_id' => $file], $this->key())
            ->assertOk()->assertJsonPath('data.status', 'pending_review');
        $this->postJson("$path/verify", ['version' => 3, 'decision' => 'approve'], $this->key())->assertForbidden();

        $this->as($leader);
        $this->getJson($progress)->assertOk()->assertJsonPath('data.verified_percent', '0.00');
        $this->postJson("$path/verify", ['version' => 3, 'decision' => 'return'], $this->key())->assertUnprocessable();
        $this->postJson("$path/verify", ['version' => 3, 'decision' => 'return', 'reason' => 'Tambahkan pemeriksaan'], $this->key())
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->as($member);
        $this->postJson("$path/progress", $this->report(4, '80.00') + ['evidence_id' => $file], $this->key())->assertOk();
        $this->as($leader);
        $this->postJson("$path/verify", ['version' => 5, 'decision' => 'approve'], $this->key())->assertOk();
        $this->getJson($progress)->assertOk()->assertJsonPath('data.verified_percent', '20.00')->assertJsonPath('data.planned_percent', null);
        $this->getJson("$path/history?per_page=2")->assertOk()->assertJsonPath('meta.total', 4)
            ->assertJsonPath('data.0.event', 'verified')->assertJsonPath('data.1.evidence_id', $file);
        $this->get('/api/v1/files/'.$file)->assertOk()->assertDownload('evidence.pdf');
        $this->postJson("/api/v1/projects/$project->id/publish-progress", [], $this->key())->assertGone();

        $this->as($member);
        $this->postJson("$path/progress", $this->report(6, '100'), $this->key())->assertOk();
        $this->as($leader);
        $this->postJson("$path/verify", ['version' => 7, 'decision' => 'approve'], $this->key())->assertOk()
            ->assertJsonPath('data.status', 'completed');
        $this->getJson($progress)->assertOk()->assertJsonPath('data.verified_percent', '25.00');
        $this->as($client);
        $this->getJson($progress)->assertForbidden();
        $this->getJson("/api/v1/projects/$project->id/wbs")->assertForbidden();
        $this->getJson("/api/v1/tasks?project_id=$project->id")->assertForbidden();
        $this->getJson("$path/history")->assertForbidden();
        $this->getJson('/api/v1/files/'.$file)->assertForbidden();
        $this->as($outsider);
        $this->getJson($progress)->assertForbidden();
    }

    public function test_milestones_are_scoped_and_record_actual_date_with_optimistic_lock(): void
    {
        $leader = $this->actor('project_leader');
        $client = $this->actor('client');
        $project = $this->project($leader, $client);
        $other = $this->project($leader, $client);
        $this->as($leader);
        $leaf = $this->node($project, '01');
        $foreign = $this->node($other, '01');
        $base = "/api/v1/projects/$project->id/milestones";
        $input = ['title' => 'Instalasi selesai', 'acceptance_criteria' => 'Mesin siap diuji', 'planned_date' => '2027-01-15'];
        $this->postJson($base, $input + ['wbs_id' => $foreign], $this->key())->assertUnprocessable();
        $id = $this->postJson($base, $input + ['wbs_id' => $leaf], $this->key())->assertCreated()->json('data.id');
        $path = "/api/v1/milestones/$id";
        $this->patchJson($path, ['version' => 1, 'actual_date' => '2027-01-14'], $this->key())->assertOk()->assertJsonPath('data.version', 2);
        $this->patchJson($path, ['version' => 1, 'actual_date' => null], $this->key())->assertConflict();
        $this->getJson($base)->assertOk()->assertJsonPath('data.0.status', 'achieved')->assertJsonPath('data.0.actual_date', '2027-01-14');
        $this->as($client);
        $this->getJson($base)->assertNotFound();
        $this->as($this->actor('engineering_manager'));
        $this->getJson($base)->assertOk()->assertJsonPath('meta.total', 1);
        $this->patchJson($path, ['version' => 2, 'actual_date' => null], $this->key())->assertForbidden();
    }

    public function test_schedule_baseline_is_scoped_versioned_and_interpolated_in_jakarta(): void
    {
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $client = $this->actor('client');
        $project = $this->project($leader, $client, $member);
        $summary = "/api/v1/projects/$project->id/progress";
        $route = "/api/v1/projects/$project->id/schedule-baselines";
        $points = [
            ['date' => '2027-01-01', 'percent' => '0'],
            ['date' => '2027-01-03', 'percent' => '0.51'],
            ['date' => '2027-01-05', 'percent' => '100'],
        ];
        $this->travelTo(Carbon::parse('2027-01-01 17:01:00', 'UTC'));
        $input = ['version' => 0, 'points' => $points, 'reason' => 'Jadwal uji fixture'];
        $this->as($client);
        $this->postJson($route, $input, $this->key())->assertForbidden();
        $this->as($this->actor('project_leader'));
        $this->postJson($route, $input, $this->key())->assertNotFound();
        $this->as($leader);
        $this->getJson($summary)->assertOk()->assertJsonPath('data.planned_percent', null);
        $this->postJson($route, [...$input, 'points' => array_reverse($points)], $this->key())->assertUnprocessable();
        $invalid = $points;
        $invalid[1]['date'] = $points[0]['date'];
        $this->postJson($route, [...$input, 'points' => $invalid], $this->key())->assertUnprocessable();
        $key = $this->key();
        $first = $this->postJson($route, $input, $key)->assertCreated()->assertJsonPath('data.version', 1)->json();
        $this->postJson($route, $input, $key)->assertCreated()->assertExactJson($first);
        $this->postJson($route, $input, $this->key())->assertConflict();
        $this->getJson($summary)->assertOk()->assertJsonPath('data.planned_percent', '0.26')->assertJsonPath('data.schedule_variance', null);
        $this->postJson('/api/v1/tasks', $this->taskData($project, $this->node($project, '01'), $member) + ['weight' => '1'], $this->key())->assertCreated();
        $this->getJson($summary)->assertOk()->assertJsonPath('data.schedule_variance', '-0.26');
        $points[1]['percent'] = '25.00';
        $this->postJson($route, [...$input, 'version' => 1, 'points' => $points], $this->key())->assertCreated();
        $this->getJson($summary)->assertOk()->assertJsonPath('data.schedule_baseline.version', 2)->assertJsonPath('data.schedule_variance', '-12.50');
        $this->assertDatabaseCount('engineering_schedule_baselines', 2);
        $stored = DB::table('engineering_schedule_baselines')->where('id', $first['data']['id'])->value('points');
        $this->assertSame('0.51', json_decode($stored, true, 512, JSON_THROW_ON_ERROR)[1]['percent']);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'record_schedule_baseline', 'entity_id' => $project->id]);
        $this->travelTo(Carbon::parse('2026-12-30', 'Asia/Jakarta'));
        $this->getJson($summary)->assertOk()->assertJsonPath('data.planned_percent', '0.00');
        $this->travelTo(Carbon::parse('2027-01-08', 'Asia/Jakarta'));
        $this->getJson($summary)->assertOk()->assertJsonPath('data.planned_percent', '100.00');
        $this->as($client);
        $this->getJson($summary)->assertOk()->assertJsonMissingPath('data.schedule_baseline')->assertJsonMissingPath('data.schedule_variance');
    }

    public function test_member_removal_revokes_project_and_task_access_and_retains_work(): void
    {
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $client = $this->actor('client');
        $project = $this->project($leader, $client, $member);
        $route = "/api/v1/projects/$project->id/members";
        $input = ['version' => $project->version, 'reason' => 'Rotasi anggota fixture'];
        $this->as($member);
        $this->getJson($route)->assertForbidden();
        $this->deleteJson("$route/$member->id", $input, $this->key())->assertForbidden();
        $this->as($this->actor('project_leader'));
        $this->getJson($route)->assertNotFound();
        $this->as($leader);
        $this->getJson($route)->assertOk()->assertJsonPath('data.0.id', (string) $member->id);
        $task = $this->postJson('/api/v1/tasks', $this->taskData($project, $this->node($project, '01'), $member) + ['weight' => '1'], $this->key())->assertCreated()->json('data.id');
        $this->deleteJson("$route/$member->id", [...$input, 'version' => $project->version + 1], $this->key())->assertConflict();
        $this->deleteJson("$route/$member->id", [...$input, 'reason' => ''], $this->key())->assertUnprocessable();
        $this->deleteJson("$route/$client->id", $input, $this->key())->assertNotFound();
        $key = $this->key();
        $result = $this->deleteJson("$route/$member->id", $input, $key)->assertOk()->json();
        $this->deleteJson("$route/$member->id", $input, $key)->assertExactJson($result);
        $this->getJson($route)->assertOk()->assertJsonPath('meta.total', 0);
        $this->assertDatabaseHas('engineering_tasks', ['id' => $task, 'assignee_id' => $member->id]);
        $this->assertDatabaseHas('engineering_audit', ['action' => 'remove_member', 'entity_id' => $project->id]);
        $this->as($member);
        $this->getJson("/api/v1/projects/$project->id")->assertNotFound();
        $this->getJson("/api/v1/tasks/$task/history")->assertNotFound();
        $this->postJson("/api/v1/tasks/$task/progress", $this->report(1, '10'), $this->key())->assertNotFound();
    }

    public function test_task_notices_follow_current_membership_and_idempotent_reads(): void
    {
        $leader = $this->actor('project_leader');
        $member = $this->actor('project_member');
        $project = $this->project($leader, $this->actor('client'), $member);
        $this->as($leader);
        $input = $this->taskData($project, $this->node($project, '01'), $member) + ['weight' => '1'];
        $key = $this->key();
        $task = $this->postJson('/api/v1/tasks', $input, $key)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/tasks', $input, $key)->assertCreated();
        $this->assertDatabaseCount('engineering_task_notices', 1);
        $this->as($member);
        $id = $this->getJson('/api/v1/notifications/tasks')->assertOk()->assertJsonPath('meta.unread_count', 1)->json('data.0.id');
        $readKey = $this->key();
        $saved = $this->postJson("/api/v1/notifications/tasks/$id/read", [], $readKey)->assertOk()->json();
        $this->postJson("/api/v1/notifications/tasks/$id/read", [], $readKey)->assertExactJson($saved);
        $this->getJson('/api/v1/notifications/tasks')->assertOk()->assertJsonPath('meta.unread_count', 0);
        $this->as($leader);
        $this->postJson("/api/v1/notifications/tasks/$id/read", [], $this->key())->assertNotFound();
        $this->as($member);
        $this->postJson("/api/v1/tasks/$task/progress", $this->report(1, '10'), $this->key())->assertOk();
        $this->as($leader);
        $this->getJson('/api/v1/notifications/tasks')->assertOk()->assertJsonPath('data.0.event', 'reported');
        DB::table('engineering_project_members')->where('project_id', $project->id)->delete();
        $this->as($member);
        $this->getJson('/api/v1/notifications/tasks')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/notifications/tasks/$id/read", [], $this->key())->assertNotFound();
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['active' => true])->assignRole($role);
    }

    private function as(User $actor): void
    {
        Sanctum::actingAs($actor, ['engineering:api']);
    }

    private function key(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function project(User $leader, User $client, User ...$members): EngineeringProject
    {
        $request = EngineeringRequest::create([
            'number' => (string) Str::uuid(), 'requester_id' => $client->id, 'department' => 'Engineering',
            'title' => 'Fixture', 'request_date' => '2026-12-11', 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture',
            'location' => 'Plant A', 'priority' => 'normal', 'required_date' => '2027-03-01',
            'status' => 'approved', 'version' => 1,
        ]);
        $project = EngineeringProject::create([
            'code' => (string) Str::uuid(), 'request_id' => $request->id, 'client_id' => $client->id,
            'leader_id' => $leader->id, 'name' => 'Fixture', 'department' => 'Engineering', 'location' => 'Plant A',
            'classification' => 'capex', 'target_date' => '2027-03-01', 'status' => 'planning', 'version' => 1,
        ]);
        foreach ($members as $member) {
            DB::table('engineering_project_members')->insert(['project_id' => $project->id, 'user_id' => $member->id]);
        }

        return $project;
    }

    private function node(EngineeringProject $project, string $code, ?string $parent = null): string
    {
        return $this->postJson("/api/v1/projects/$project->id/wbs", [
            'code' => $code, 'title' => 'Fixture '.$code, 'parent_id' => $parent,
        ], $this->key())->assertCreated()->json('data.id');
    }

    private function taskData(EngineeringProject $project, string $node, User $assignee): array
    {
        return [
            'project_id' => $project->id, 'wbs_id' => $node, 'assignee_id' => $assignee->id,
            'title' => 'Instalasi', 'start_date' => '2027-01-01', 'due_date' => '2027-01-15',
        ];
    }

    private function report(int $version, string $progress): array
    {
        return ['version' => $version, 'progress' => $progress, 'work_date' => '2026-12-11', 'notes' => 'Fixture pekerjaan'];
    }
}
