<?php

namespace Tests\Feature\Engineering;

use App\Engineering\TrialDatabase;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CoreProcurementFixtures;
use Tests\TestCase;

final class PoCostConcurrencyTest extends TestCase
{
    use CoreProcurementFixtures, DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        $this->beforeApplicationDestroyed(fn () => $this->truncateTablesForAllConnections());
    }

    protected function beforeTruncatingDatabase(): void
    {
        if (! app()->environment('testing') || app()->configurationIsCached() || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
            throw new \RuntimeException('Isolated MariaDB required.');
        }
        TrialDatabase::protectTestRun();
    }

    public function test_competing_manager_processes_approve_manual_order_exactly_once(): void
    {
        $this->configureCoreWork();
        Process::fake();
        Storage::fake('local');
        $f = $this->coreProcurement();
        $order = $this->coreOrder($f, ['lines' => [['unit_price' => '55']]], false);
        $other = $this->coreActor('engineering_manager');
        $replaysBefore = DB::table('engineering_idempotency')->count();
        $barrier = sys_get_temp_dir().'/eng-po-race-'.bin2hex(random_bytes(8));
        mkdir($barrier, 0700);
        $workers = [];
        try {
            foreach ([$f['manager'], $other] as $slot => $actor) {
                $process = proc_open([PHP_BINARY, base_path('tests/Support/po-cost-decision-worker.php'), (string) $actor->id, (string) $f['project'], (string) $order, $barrier, (string) $slot, Storage::disk('local')->path('')], [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $barrier.'/stderr-'.$slot, 'w']], $pipes, base_path(), getenv());
                $this->assertIsResource($process);
                $workers[] = [$process, $pipes[1]];
            }
            $deadline = microtime(true) + 20;
            while (! is_file($barrier.'/ready-0') || ! is_file($barrier.'/ready-1')) {
                if (microtime(true) > $deadline) {
                    $this->fail('Workers failed to reach barrier.');
                }usleep(10000);
            }
            touch($barrier.'/go');
            $statuses = [];
            $results = [];
            foreach ($workers as [$process,$stdout]) {
                stream_set_timeout($stdout, 30);
                $result = json_decode(stream_get_contents($stdout), true, flags: JSON_THROW_ON_ERROR);
                $statuses[] = $result['status'];
                $results[] = $result;
                fclose($stdout);
                $this->assertSame(0, proc_close($process));
            }
            $workers = [];
            sort($statuses);
            $this->assertSame([200, 409], $statuses, json_encode($results));
            $this->assertSame($replaysBefore + 1, DB::table('engineering_idempotency')->count());
            $this->assertDatabaseHas('engineering_manual_orders', ['id' => $order, 'version' => 2, 'status' => 'approved']);
            $this->assertDatabaseCount('engineering_cost_entries', 0);
            $this->coreRead($f)->assertJsonPath('data.actual_idr', '550');
            $this->getJson($f['path']."/orders/$order/history")->assertOk()->assertJsonPath('meta.total', 2);
        } finally {
            foreach ($workers as [$process,$stdout]) {
                if (is_resource($process)) {
                    proc_terminate($process);
                    proc_close($process);
                }if (is_resource($stdout)) {
                    fclose($stdout);
                }
            }
            foreach (glob($barrier.'/*') ?: [] as $file) {
                unlink($file);
            }rmdir($barrier);
        }
    }
}
