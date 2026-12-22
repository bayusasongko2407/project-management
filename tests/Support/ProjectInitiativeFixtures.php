<?php

namespace Tests\Support;

use App\Engineering\ProjectInitiatives;
use App\Engineering\WorkManagement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait ProjectInitiativeFixtures
{
    protected function seedInitiatedProject(array $input): object
    {
        $drafter = auth('sanctum')->user();
        $manager = User::factory()->create(['active' => true])->assignRole('engineering_manager');

        return DB::transaction(function () use ($drafter, $manager, $input): object {
            $project = WorkManagement::create($drafter, 'project', $input);
            DB::table(ProjectInitiatives::TABLE)->insert([
                'manager_id' => $manager->id, 'drafter_id' => $drafter->id, 'name' => $input['name'],
                'project_id' => $project->id, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $project;
        });
    }

    protected function seedHistoricalProjectDraft(User $author, array $input): string
    {
        return (string) DB::transaction(fn () => WorkManagement::create($author, 'project', $input)->id);
    }
}
