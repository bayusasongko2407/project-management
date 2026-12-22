<?php

namespace Tests\Feature\Engineering;

use App\Engineering\DocumentNumbering;
use App\Engineering\Organization;
use App\Engineering\TrialDatabase;
use App\Engineering\WorkManagement;
use App\Models\User;
use Database\Seeders\EngineeringOrganizationSeeder;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class NumberingConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beforeApplicationDestroyed(fn () => $this->truncateTablesForAllConnections());
    }

    protected function beforeTruncatingDatabase(): void
    {
        if (! app()->environment('testing') || config('database.default') !== 'mysql'
            || ! str_starts_with((string) config('database.connections.mysql.unix_socket'), sys_get_temp_dir().'/eng-mariadb-')
            || config('database.connections.mysql.database') !== 'engineering_test') {
            $this->markTestSkipped('Requires the isolated MariaDB acceptance runner.');
        }
        TrialDatabase::protectTestRun();
    }

    public function test_independent_ope_and_project_approvals_survive_concurrent_number_configuration(): void
    {
        $this->seed([EngineeringRolesSeeder::class, EngineeringOrganizationSeeder::class]);
        $admin = User::factory()->create()->assignRole('administrator');
        DB::transaction(function () use ($admin) {
            foreach (['project' => 'PRJ', 'ope' => 'OPE'] as $kind => $prefix) {
                DocumentNumbering::configure($admin, $kind, ['scope' => 'year', 'format' => $prefix.'/{year}/{sequence}', 'digits' => 2, 'start' => 1], '2020-01-01 00:00:00', 'Concurrency fixture');
            }
        });
        $records = [];
        foreach (['project', 'project', 'ope', 'ope'] as $index => $kind) {
            $manager = User::factory()->create()->assignRole('engineering_manager');
            $leader = User::factory()->create()->assignRole('project_leader');
            $record = DB::transaction(function () use ($leader, $index, $kind) {
                if ($kind === 'ope') {
                    $actor = User::factory()->create(['engineering_department_id' => Organization::setting('default_department_id')])->assignRole('client');
                    $input = ['title' => "OPE $index", 'background' => 'Fixture', 'current_condition' => 'Fixture', 'expected_condition' => 'Fixture', 'location' => 'Fixture', 'priority' => 'normal', 'required_date' => '2027-03-01'];
                } else {
                    $actor = $leader;
                    $input = ['name' => "Project $index", 'budget_year' => 2027, 'area_department_id' => Organization::setting('default_department_id'), 'location' => 'Fixture', 'classification' => 'capex', 'target_date' => '2027-03-01'];
                }
                $draft = WorkManagement::create($actor, $kind, $input);

                return WorkManagement::transition($actor, $kind, $draft->id, 'submit', $draft->version, []);
            });
            $records[] = [$manager->id, $record->id, $leader->id, $kind];
        }
        $records[] = [$admin->id, 0, 0, 'ope-config'];
        $barrier = sys_get_temp_dir().'/eng-number-race-'.bin2hex(random_bytes(8));
        mkdir($barrier, 0700);
        $workers = [];
        try {
            foreach ($records as $slot => [$actor, $record, $leader, $kind]) {
                $process = proc_open([PHP_BINARY, base_path('tests/Support/numbering-approval-worker.php'), (string) $actor, (string) $record, (string) $leader, $barrier, (string) $slot, $kind], [
                    0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $barrier.'/stderr-'.$slot, 'w'],
                ], $pipes, base_path(), getenv());
                $this->assertIsResource($process);
                $workers[] = [$process, $pipes[1]];
            }
            $deadline = microtime(true) + 20;
            while (count(glob($barrier.'/ready-*')) !== count($records)) {
                if (microtime(true) > $deadline) {
                    $this->fail('Workers did not reach the numbering barrier.');
                }
                usleep(10000);
            }
            touch($barrier.'/go');
            $numbers = [];
            foreach ($workers as [$process, $stdout]) {
                stream_set_timeout($stdout, 30);
                $result = json_decode(stream_get_contents($stdout), true, flags: JSON_THROW_ON_ERROR);
                fclose($stdout);
                $this->assertSame(0, proc_close($process), json_encode($result));
                if (isset($result['number'])) {
                    $numbers[$result['kind']][] = $result['number'];
                }
            }
            $workers = [];
            $year = now('Asia/Jakarta')->year;
            $this->assertEqualsCanonicalizing(['PRJ/2027/01', 'PRJ/2027/02'], $numbers['project']);
            $this->assertEqualsCanonicalizing(['01', '02'], array_map(fn ($number) => substr($number, -2), $numbers['ope']));
            $this->assertCount(4, array_unique(array_merge($numbers['project'], $numbers['ope'])));
            $this->assertDatabaseHas('engineering_number_sequences', ['scope_key' => 'project:2027', 'counter' => 2]);
            $this->assertDatabaseHas('engineering_number_sequences', ['scope_key' => 'ope:'.$year, 'counter' => 2]);
            $this->assertDatabaseCount('engineering_number_issues', 4);
            $this->assertDatabaseHas('engineering_number_configs', ['kind' => 'ope', 'version' => 2]);
            $this->assertSame(2, DB::table('engineering_projects')->where('approval_status', 'approved')->whereNotNull('leader_id')->count());
            $this->assertSame(2, DB::table('engineering_opes')->where('approval_status', 'approved')->whereNotNull('leader_id')->count());
            foreach (DB::table('engineering_number_issues as issue')->join('engineering_number_configs as config', 'config.id', 'issue.config_id')->where('issue.kind', 'ope')->get(['issue.number', 'issue.snapshot', 'config.version']) as $issue) {
                $snapshot = json_decode($issue->snapshot, true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame($issue->version === 2 ? 'OPE-V2/{year}/{sequence}' : 'OPE/{year}/{sequence}', $snapshot['definition']['format']);
                $this->assertStringStartsWith(($issue->version === 2 ? 'OPE-V2/' : 'OPE/').$year.'/', $issue->number);
            }
        } finally {
            foreach ($workers as [$process, $stdout]) {
                if (is_resource($process)) {
                    proc_terminate($process);
                    proc_close($process);
                }
                if (is_resource($stdout)) {
                    fclose($stdout);
                }
            }
            foreach (glob($barrier.'/*') as $file) {
                unlink($file);
            }
            rmdir($barrier);
        }
    }
}
