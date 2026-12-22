<?php

namespace Tests\Feature\Engineering;

use Tests\Support\CoreWorkFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class RequestSelfReviewTest extends TestCase
{
    use CoreWorkFixtures, EngineeringRefreshDatabase;

    public function test_multi_role_ope_requester_cannot_approve_but_distinct_manager_can(): void
    {
        $this->configureCoreWork();
        config(['app.debug' => true]);
        $requester = $this->coreActor('client');
        $requester->assignRole(['engineering_administration', 'engineering_manager']);
        $leader = $this->coreActor('project_leader');
        $this->coreAs($requester);
        $id = $this->postJson('/api/v1/core/ope', $this->coreOpeInput(), $this->coreKey())->assertCreated()->json('data.id');
        $path = "/api/v1/core/ope/$id/actions";
        $this->postJson("$path/submit", ['version' => 1], $this->coreKey())->assertOk();
        $input = ['version' => 2, 'leader_id' => $leader->id];
        $this->postJson("$path/approve", $input, $this->coreKey())->assertForbidden()->assertJsonPath('code', 'FORBIDDEN')->assertJsonMissingPath('trace');
        $this->assertDatabaseHas('engineering_opes', ['id' => $id, 'approval_status' => 'submitted', 'version' => 2]);
        $this->coreAs($this->coreActor('engineering_manager'));
        $this->postJson("$path/approve", $input, $this->coreKey())->assertOk()->assertJsonPath('data.approval_status', 'approved');
    }
}
