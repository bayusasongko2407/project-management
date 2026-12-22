<?php

namespace Tests\Feature\Engineering;

use Laravel\Sanctum\Sanctum;
use Tests\Support\CoreWorkFixtures;
use Tests\Support\EngineeringCsrfMiddleware;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class ClientRequestWorkflowTest extends TestCase
{
    use CoreWorkFixtures, EngineeringRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureCoreWork();
    }

    public function test_web_session_ope_requires_csrf_preserves_version_and_replays_once(): void
    {
        config(['sanctum.middleware.validate_csrf_token' => EngineeringCsrfMiddleware::class]);
        $client = $this->coreActor('client');
        $this->actingAs($client, 'web');
        $this->withCredentials()->withHeader('Referer', 'http://localhost/');
        $this->withSession(['_token' => 'csrf-fixture-project']);
        $path = '/api/v1/core/ope';
        $key = $this->coreKey();
        $input = $this->coreOpeInput();
        $this->postJson($path, $input, $key)->assertStatus(419);
        $this->withHeader('X-CSRF-TOKEN', 'incorrect')->postJson($path, $input, $key)->assertStatus(419);
        $this->assertDatabaseCount('engineering_opes', 0);
        $this->withHeader('X-CSRF-TOKEN', 'csrf-fixture-project');
        $created = $this->postJson($path, $input, $key)->assertCreated()->json();
        $this->postJson($path, $input, $key)->assertExactJson($created);
        $id = $created['data']['id'];
        $this->postJson("$path/$id/actions/submit", ['version' => 2], $this->coreKey())->assertConflict();
        $this->postJson("$path/$id/actions/submit", ['version' => 1], $this->coreKey())->assertOk();
        auth()->forgetGuards();
        $this->actingAs($this->coreActor('client'), 'web');
        $this->getJson("$path/$id")->assertNotFound();
        $this->assertDatabaseCount('engineering_opes', 1);
        $this->assertDatabaseCount('engineering_requests', 0);
    }

    public function test_ope_notifications_follow_recipient_permissions_and_retries(): void
    {
        $client = $this->coreActor('client');
        $manager = $this->coreActor('engineering_manager');
        $other = $this->coreActor('client');
        $this->coreAs($client);
        $id = $this->postJson('/api/v1/core/ope', $this->coreOpeInput(), $this->coreKey())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id/actions";
        $key = $this->coreKey();
        $saved = $this->postJson("$path/submit", ['version' => 1], $key)->assertOk()->json();
        $this->postJson("$path/submit", ['version' => 1], $key)->assertExactJson($saved);
        $this->coreAs($manager);
        $notice = $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.event', 'submit')->json('data.0.id');
        $readKey = $this->coreKey();
        $read = $this->postJson("/api/v1/core/notices/$notice/read", [], $readKey)->assertOk()->json();
        $this->postJson("/api/v1/core/notices/$notice/read", [], $readKey)->assertExactJson($read);
        $this->coreAs($other);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson("/api/v1/core/notices/$notice/read", [], $this->coreKey())->assertNotFound();
        $this->coreAs($manager);
        $this->postJson("$path/return", ['version' => 2, 'reason' => 'Perlu rincian'], $this->coreKey())->assertOk();
        $this->coreAs($client);
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonPath('data.0.event', 'return');
        $manager->syncRoles(['project_member']);
        $this->coreAs($manager->fresh());
        $this->getJson('/api/v1/core/notices')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_ope_and_project_have_independent_lifecycles_and_assignments(): void
    {
        $client = $this->coreActor('client');
        $manager = $this->coreActor('engineering_manager');
        $leader = $this->coreActor('project_leader');
        $nextLeader = $this->coreActor('project_leader');
        $this->coreAs($client);
        $body = $this->coreOpeInput();
        $key = $this->coreKey();
        $id = $this->postJson('/api/v1/core/ope', $body, $key)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/core/ope', $body, $key)->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson('/api/v1/core/ope', [...$body, 'title' => 'Changed'], $key)->assertConflict();
        $this->postJson('/api/v1/client-requests', $body, $this->coreKey())->assertGone();
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->coreKey())->assertOk();
        $this->coreAs($manager);
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->coreKey())->assertOk();
        $this->assertDatabaseCount('engineering_projects', 0);
        $this->postJson("/api/v1/client-requests/$id/register-project", ['version' => 3], $this->coreKey())->assertGone();
        $project = $this->postJson('/api/v1/core/project', $this->coreProjectInput($leader), $this->coreKey())->assertCreated()->json('data.id');
        $work = "/api/v1/core/project/$project";
        $this->postJson("$work/actions/approve", ['version' => 1], $this->coreKey())->assertOk();
        $this->postJson("$work/actions/assign", ['version' => 1, 'leader_id' => $nextLeader->id, 'reason' => 'Rotation'], $this->coreKey())->assertConflict();
        $this->coreAs($leader);
        $this->postJson("$work/actions/assign", ['version' => 2, 'leader_id' => $nextLeader->id, 'reason' => 'Rotation'], $this->coreKey())->assertForbidden();
        $this->coreAs($manager);
        $this->postJson("$work/actions/assign", ['version' => 2, 'leader_id' => $nextLeader->id, 'reason' => 'Rotation'], $this->coreKey())->assertOk();
        $this->getJson("/api/v1/core/ope/$id")->assertOk()->assertJsonPath('data.leader_id', $leader->id);
        $this->assertDatabaseHas('engineering_projects', ['id' => $project, 'request_id' => null, 'client_id' => null, 'leader_id' => $nextLeader->id]);
        $this->coreAs($leader);
        $this->getJson($work)->assertNotFound();
        $this->coreAs($nextLeader);
        $this->getJson($work)->assertOk();
        $this->coreAs($client);
        $this->getJson($work)->assertForbidden();
        $this->getJson("/api/v1/core/ope/$id")->assertOk();
    }

    public function test_ope_decisions_require_manager_and_preserve_reasons(): void
    {
        $client = $this->coreActor('client');
        $ea = $this->coreActor('engineering_administration');
        $manager = $this->coreActor('engineering_manager');
        $leader = $this->coreActor('project_leader');
        $this->coreAs($client);
        $id = $this->postJson('/api/v1/core/ope', $this->coreOpeInput(), $this->coreKey())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id/actions";
        $this->postJson("$path/submit", ['version' => 1], $this->coreKey())->assertOk();
        $this->coreAs($ea);
        $this->postJson("$path/return", ['version' => 2, 'reason' => 'Unauthorized'], $this->coreKey())->assertStatus(404);
        $this->coreAs($manager);
        $this->postJson("$path/approve", ['version' => 2], $this->coreKey())->assertUnprocessable();
        $this->postJson("$path/return", ['version' => 2], $this->coreKey())->assertUnprocessable();
        $this->postJson("$path/return", ['version' => 2, 'reason' => 'Ubah target'], $this->coreKey())->assertOk()->assertJsonPath('data.approval_status', 'revision_required');
        $this->coreAs($client);
        $this->postJson("$path/submit", ['version' => 3], $this->coreKey())->assertOk();
        $this->coreAs($manager);
        $this->postJson("$path/approve", ['version' => 3, 'leader_id' => $leader->id], $this->coreKey())->assertConflict();
        $this->postJson("$path/approve", ['version' => 4, 'leader_id' => $leader->id], $this->coreKey())->assertOk();
        $this->assertDatabaseHas('engineering_work_events', ['kind' => 'ope', 'subject_id' => $id, 'event' => 'return', 'reason' => 'Ubah target']);
    }

    public function test_disabled_workflow_and_inactive_user_are_denied_on_core_ope(): void
    {
        $client = $this->coreActor('client');
        $this->coreAs($client);
        config(['engineering.workflow_enabled' => false]);
        $this->postJson('/api/v1/core/ope', $this->coreOpeInput(), $this->coreKey())->assertServiceUnavailable();
        $this->postJson('/api/v1/client-requests', $this->coreOpeInput(), $this->coreKey())->assertGone();
        $client->active = false;
        $client->save();
        $this->coreAs($client);
        $this->getJson('/api/v1/me')->assertForbidden();
        $this->assertDatabaseCount('engineering_opes', 0);
    }

    public function test_ope_self_approval_and_token_scope_are_denied(): void
    {
        $client = $this->coreActor('client');
        $client->assignRole('engineering_manager');
        $leader = $this->coreActor('project_leader');
        $this->coreAs($client);
        $id = $this->postJson('/api/v1/core/ope', $this->coreOpeInput(), $this->coreKey())->assertCreated()->json('data.id');
        $this->postJson("/api/v1/core/ope/$id/actions/submit", ['version' => 1], $this->coreKey())->assertOk();
        $this->postJson("/api/v1/core/ope/$id/actions/approve", ['version' => 2, 'leader_id' => $leader->id], $this->coreKey())->assertForbidden();
        auth()->forgetGuards();
        Sanctum::actingAs($client, ['unrelated']);
        $this->getJson('/api/v1/me')->assertForbidden();
    }
}
