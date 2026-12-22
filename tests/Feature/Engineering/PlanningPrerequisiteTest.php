<?php

namespace Tests\Feature\Engineering;

use Tests\Support\CoreWorkFixtures;
use Tests\Support\EngineeringRefreshDatabase;
use Tests\TestCase;

final class PlanningPrerequisiteTest extends TestCase
{
    use CoreWorkFixtures, EngineeringRefreshDatabase;

    public function test_assigned_leader_can_plan_after_manager_approves_independent_project(): void
    {
        $this->configureCoreWork();
        $manager = $this->coreActor('engineering_manager');
        $leader = $this->coreActor('project_leader');
        $client = $this->coreActor('client');
        $this->coreAs($manager);
        $project = $this->postJson('/api/v1/core/project', $this->coreProjectInput($leader), $this->coreKey())->assertCreated()->json('data.id');
        $path = "/api/v1/core/project/$project";
        $task = ['version' => 0, 'task' => ['title' => 'Planning fixture', 'assignee_ids' => [$leader->id], 'start_date' => '2026-12-22', 'due_date' => '2027-03-01', 'subtasks' => []]];
        $this->coreAs($leader);
        $this->putJson("$path/task-plan", $task, $this->coreKey())->assertConflict();
        $this->coreAs($client);
        $this->postJson("/api/v1/projects/$project/confirm-scope", ['version' => 1], $this->coreKey())->assertGone();
        $this->putJson("$path/task-plan", $task, $this->coreKey())->assertForbidden();
        $this->assertDatabaseCount('engineering_work_plans', 0);
        $this->coreAs($manager);
        $this->postJson("$path/actions/approve", ['version' => 1], $this->coreKey())->assertOk();
        $this->coreAs($this->coreActor('project_leader'));
        $this->putJson("$path/task-plan", $task, $this->coreKey())->assertNotFound();
        $this->coreAs($leader);
        $this->putJson("$path/task-plan", $task, $this->coreKey())->assertOk();
        $this->getJson("$path/plan")->assertOk()->assertJsonPath('data.project_tasks.0.title', 'Planning fixture');
    }
}
