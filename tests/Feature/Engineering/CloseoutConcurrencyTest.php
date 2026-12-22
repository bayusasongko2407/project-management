<?php

namespace Tests\Feature\Engineering;

use App\Engineering\TrialDatabase;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BastFinalFixtures;
use Tests\TestCase;

final class CloseoutConcurrencyTest extends TestCase
{
    use BastFinalFixtures, DatabaseMigrations;

    protected function beforeRefreshingDatabase(): void
    {
        TrialDatabase::protectTestRun();
    }

    public function test_two_managers_cannot_decide_the_same_closeout_twice(): void
    {
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Storage::fake('local');
        Process::fake();
        $f = $this->archivedFixture();
        $this->as($f['leader']);
        $check = $this->getJson('/api/v1/projects/'.$f['project']->id.'/closeout-check')->assertOk()->json('data');
        $id = $this->postJson('/api/v1/projects/'.$f['project']->id.'/closeouts', ['project_version' => $check['project_version'], 'basis_hash' => $check['basis_hash'], 'documents_complete' => true, 'reason' => 'Concurrent closure fixture', 'exceptions' => []], $this->key())->assertCreated()->json('data.id');
        $other = $this->actor('engineering_manager');
        $barrier = sys_get_temp_dir().'/eng-closeout-race-'.bin2hex(random_bytes(8));
        mkdir($barrier, 0700);
        $workers = [];
        try {
            foreach ([$f['manager'], $other] as $slot => $actor) {
                $proc = proc_open([PHP_BINARY, base_path('tests/Support/closeout-decision-worker.php'), (string) $actor->id, $id, $barrier, (string) $slot], [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $barrier.'/stderr-'.$slot, 'w']], $pipes, base_path(), getenv());
                $this->assertIsResource($proc);
                $workers[] = [$proc, $pipes[1]];
            }
            $deadline = microtime(true) + 20;
            while (! is_file($barrier.'/ready-0') || ! is_file($barrier.'/ready-1')) {
                if (microtime(true) > $deadline) {
                    $this->fail('Workers failed to reach barrier');
                } usleep(10000);
            }
            touch($barrier.'/go');
            $statuses = [];
            foreach ($workers as [$proc,$stdout]) {
                stream_set_timeout($stdout, 30);
                $result = json_decode(stream_get_contents($stdout), true, flags: JSON_THROW_ON_ERROR);
                $statuses[] = $result['status'];
                fclose($stdout);
                $this->assertSame(0, proc_close($proc));
            }
            $workers = [];
            sort($statuses);
            $this->assertSame([200, 409], $statuses);
            $this->assertDatabaseHas('engineering_projects', ['id' => $f['project']->id, 'status' => 'closed']);
            $this->assertSame(1, DB::table('engineering_closeout_events')->where('action', 'approved')->count());
        } finally {
            foreach ($workers as [$proc,$stdout]) {
                if (is_resource($proc)) {
                    proc_terminate($proc);
                    proc_close($proc);
                } if (is_resource($stdout)) {
                    fclose($stdout);
                }
            }
            foreach (glob($barrier.'/*') ?: [] as $file) {
                unlink($file);
            } rmdir($barrier);
        }
    }
}
