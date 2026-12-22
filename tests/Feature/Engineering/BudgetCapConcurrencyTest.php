<?php

namespace Tests\Feature\Engineering;

use App\Engineering\AuthorityDelegation;
use App\Engineering\TrialDatabase;
use App\Models\EngineeringProject;
use App\Models\EngineeringRequest;
use App\Models\EngineeringWbsNode;
use App\Models\User;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class BudgetCapConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || app()->configurationIsCached() || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
            throw new \RuntimeException('Isolated MariaDB engineering_test required.');
        }
        TrialDatabase::protectTestRun();
    }

    private function fixture(User $leader, int $year, int $number = 1): array
    {
        $client = User::factory()->create()->assignRole('client');
        $request = EngineeringRequest::create(['number' => (string) Str::uuid(), 'requester_id' => $client->id,
            'department' => 'Fixture', 'title' => 'Fixture', 'request_date' => '2026-12-14', 'background' => 'Fixture',
            'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'scope' => 'Fixture', 'location' => 'Fixture',
            'priority' => 'normal', 'required_date' => '2027-01-01', 'status' => 'approved']);
        $project = EngineeringProject::create(['code' => (string) Str::uuid(), 'request_id' => $request->id,
            'client_id' => $client->id, 'leader_id' => $leader->id, 'name' => 'Fixture', 'department' => 'Fixture',
            'location' => 'Fixture', 'classification' => 'capex', 'target_date' => '2027-01-01', 'status' => 'planning']);
        $wbs = EngineeringWbsNode::create(['project_id' => $project->id, 'code' => '01', 'title' => 'Fixture']);
        $revision = DB::table('engineering_budget_revisions')->insertGetId(['project_id' => $project->id, 'number' => $number,
            'status' => 'pending_approval', 'submitted_by' => $leader->id, 'created_by' => $leader->id, 'submitted_at' => now(),
            'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $line = DB::table('engineering_budget_lines')->insertGetId(['project_id' => $project->id, 'funding_year_id' => $year, 'code' => 'F']);
        DB::table('engineering_budget_items')->insert(['budget_revision_id' => $revision, 'budget_line_id' => $line,
            'wbs_id' => $wbs->id, 'description' => 'Labelled concurrency fixture', 'unit' => 'unit', 'category' => 'Fixture',
            'classification' => 'capex', 'quantity' => '1.0000', 'unit_price' => '600.00', 'amount' => '600.00',
            'version' => 1, 'created_at' => now(), 'updated_at' => now()]);

        return [$project, $revision];
    }

    public function test_two_processes_cannot_approve_a_combined_amount_above_one_annual_cap(): void
    {
        $this->seed(EngineeringRolesSeeder::class);
        $leader = User::factory()->create()->assignRole('project_leader');
        $managerA = User::factory()->create()->assignRole('engineering_manager');
        $managerB = User::factory()->create()->assignRole('engineering_manager');
        $year = DB::table('engineering_funding_years')->insertGetId(['year' => 2027, 'cap_amount' => '1000.00', 'created_at' => now()]);
        [, $first] = $this->fixture($leader, $year);
        [, $second] = $this->fixture($leader, $year);
        $barrier = sys_get_temp_dir().'/eng-cap-race-'.bin2hex(random_bytes(8));
        mkdir($barrier, 0700);
        $workers = [];
        try {
            foreach ([[$managerA->id, $first], [$managerB->id, $second]] as $slot => [$actor, $revision]) {
                $process = proc_open([PHP_BINARY, base_path('tests/Support/budget-approval-worker.php'), (string) $actor, (string) $revision, $barrier, (string) $slot],
                    [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $barrier.'/error-'.$slot, 'w']], $pipes, base_path(), getenv());
                $this->assertIsResource($process);
                $workers[] = [$process, $pipes[1]];
            }
            $deadline = microtime(true) + 15;
            while (! is_file($barrier.'/ready-0') || ! is_file($barrier.'/ready-1')) {
                if (microtime(true) > $deadline) {
                    $this->fail('Acceptance workers did not reach the start barrier.');
                }
                usleep(20000);
            }
            file_put_contents($barrier.'/start', 'start');
            $statuses = [];
            foreach ($workers as [$process, $output]) {
                $body = stream_get_contents($output);
                fclose($output);
                $exit = proc_close($process);
                $this->assertSame(0, $exit, $body);
                $statuses[] = json_decode($body, true, 512, JSON_THROW_ON_ERROR)['status'];
            }
            sort($statuses);
            $this->assertSame([200, 422], $statuses);
            $this->assertSame(1, DB::table('engineering_budget_revisions')->where('status', 'approved')->count());
            $this->assertSame(1, DB::table('engineering_budget_revisions')->where('status', 'pending_approval')->count());
            $this->assertSame('600.00', DB::table('engineering_budget_allocations')->sum('amount'));
        } finally {
            foreach ($workers as [$process, $output]) {
                if (is_resource($process)) {
                    proc_terminate($process);
                    proc_close($process);
                }
                if (is_resource($output)) {
                    fclose($output);
                }
            }
            foreach (glob($barrier.'/*') as $file) {
                unlink($file);
            }
            rmdir($barrier);
        }
    }

    public function test_revocation_transaction_wins_before_a_waiting_delegated_approval(): void
    {
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        $leader = User::factory()->create()->assignRole('project_leader');
        $grantor = User::factory()->create()->assignRole('engineering_manager');
        $delegate = User::factory()->create()->assignRole('engineering_manager');
        $year = DB::table('engineering_funding_years')->insertGetId(['year' => 2027, 'cap_amount' => '1000.00', 'created_at' => now()]);
        [$project, $revision] = $this->fixture($leader, $year);
        $grant = AuthorityDelegation::create($grantor, $project->id, ['delegate_id' => $delegate->id,
            'starts_at' => now()->subMinute()->toIso8601String(), 'ends_at' => now()->addHour()->toIso8601String(),
            'password' => 'password', 'reason' => 'Labelled authority-race fixture']);
        $directory = sys_get_temp_dir().'/eng-authority-race-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $process = null;
        DB::beginTransaction();
        try {
            AuthorityDelegation::lockParticipants($grantor, [$grantor->id, $delegate->id]);
            DB::table('engineering_authority_delegations')->where('id', $grant)->lockForUpdate()->first();
            $process = proc_open([PHP_BINARY, base_path('tests/Support/authority-decision-worker.php'),
                (string) $delegate->id, (string) $revision, (string) $grant, $directory.'/ready.json'],
                [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $directory.'/error.log', 'w']], $pipes, base_path(), getenv());
            $this->assertIsResource($process);
            $deadline = microtime(true) + 15;
            $waiting = false;
            while (microtime(true) < $deadline) {
                if (is_file($directory.'/ready.json')) {
                    $connectionId = json_decode(file_get_contents($directory.'/ready.json'), true, 512, JSON_THROW_ON_ERROR)['connection_id'];
                    foreach (DB::select('SHOW FULL PROCESSLIST') as $connection) {
                        if ((int) $connection->Id === (int) $connectionId && str_contains(strtolower($connection->Info ?? ''), '`users`')
                            && str_contains(strtolower($connection->Info ?? ''), 'for update')) {
                            $waiting = true;
                        }
                    }
                }
                if ($waiting) {
                    break;
                }
                usleep(20000);
            }
            $this->assertTrue($waiting, 'The approval must wait on the authority participant mutex before revocation commits.');
            Sanctum::actingAs($grantor, ['engineering:api']);
            $this->postJson('/api/v1/authority-delegations/'.$grant.'/revoke', ['version' => 1, 'password' => 'password',
                'reason' => 'Labelled concurrent revocation'], ['Idempotency-Key' => (string) Str::uuid()])->assertOk();
            DB::commit();
            $body = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $this->assertSame(0, proc_close($process), $body);
            $this->assertSame(409, json_decode($body, true, 512, JSON_THROW_ON_ERROR)['status']);
            $this->assertDatabaseHas('engineering_budget_revisions', ['id' => $revision, 'status' => 'pending_approval']);
            $this->assertDatabaseCount('engineering_authority_uses', 0);
            $this->assertDatabaseCount('engineering_budget_allocations', 0);
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
            if (isset($pipes[1]) && is_resource($pipes[1])) {
                fclose($pipes[1]);
            }
            foreach (glob($directory.'/*') as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function test_migration_backfills_legacy_latest_approval_without_inventing_approval_evidence(): void
    {
        $this->seed(EngineeringRolesSeeder::class);
        $leader = User::factory()->create()->assignRole('project_leader');
        $year = DB::table('engineering_funding_years')->insertGetId(['year' => 2027, 'created_at' => now()]);
        [$project, $revision] = $this->fixture($leader, $year);
        DB::table('engineering_budget_revisions')->where('id', $revision)->update(['status' => 'approved']);
        $migration = require database_path('migrations/2026_12_14_180000_add_engineering_budget_approval.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseHas('engineering_budget_allocations', ['project_id' => $project->id, 'budget_revision_id' => $revision, 'amount' => '600.00']);
        $this->assertDatabaseHas('engineering_budget_revisions', ['id' => $revision, 'status' => 'approved', 'approved_by' => null, 'approval_hash' => null]);
        $this->assertDatabaseHas('engineering_funding_years', ['id' => $year, 'cap_amount' => null]);
    }
}
