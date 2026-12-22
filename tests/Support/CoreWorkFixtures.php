<?php

namespace Tests\Support;

use App\Engineering\DocumentNumbering;
use App\Engineering\Organization;
use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

trait CoreWorkFixtures
{
    private function configureCoreWork(): void
    {
        config(['engineering.workflow_enabled' => true]);
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
        $admin = $this->coreActor('administrator');
        DB::transaction(function () use ($admin) {
            foreach (['ope', 'project'] as $kind) {
                DocumentNumbering::configure($admin, $kind, ['scope' => 'year', 'format' => strtoupper($kind).'/{year}/{sequence}', 'digits' => 4, 'start' => 1], '2026-01-01 00:00:00', 'Fixture');
            }
            Organization::set('attachment_policy', ['max_files' => 20, 'aggregate_mb' => 10, 'retention_days' => 30, 'types' => [['mime' => 'application/pdf', 'max_mb' => 1]]], $admin->id, 0);
        });
    }

    private function coreActor(string $role): User
    {
        return User::factory()->create(['active' => true, 'engineering_department_id' => Organization::setting('default_department_id')])->assignRole($role);
    }

    private function coreAs(User $user): void
    {
        auth()->forgetGuards();
        Sanctum::actingAs($user, ['engineering:api']);
    }

    private function coreKey(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }

    private function coreOpeInput(): array
    {
        return ['title' => 'Fixture OPE', 'background' => 'Need', 'current_condition' => 'Current', 'expected_condition' => 'Expected', 'location' => 'Plant', 'priority' => 'normal', 'required_date' => '2027-03-01'];
    }

    private function coreProjectInput(User $leader): array
    {
        return ['name' => 'Fixture Project', 'leader_id' => $leader->id, 'budget_year' => 2027, 'classification' => 'capex', 'location' => 'Plant', 'target_date' => '2027-03-01', 'area_department_id' => Organization::setting('default_department_id')];
    }
}
