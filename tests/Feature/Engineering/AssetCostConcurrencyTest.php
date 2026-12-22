<?php

namespace Tests\Feature\Engineering;

use App\Engineering\TrialDatabase;
use Database\Seeders\EngineeringRolesSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Support\AssetCostFixtures;
use Tests\Support\PoCostFixtures;
use Tests\TestCase;

final class AssetCostConcurrencyTest extends TestCase
{
    use AssetCostFixtures, DatabaseMigrations, PoCostFixtures;

    protected function beforeRefreshingDatabase(): void
    {
        if (! app()->environment('testing') || app()->configurationIsCached() || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
            throw new \RuntimeException('Isolated MariaDB required.');
        }
        TrialDatabase::protectTestRun();
    }

    public function test_two_asset_officers_cannot_overallocate_one_po_source(): void
    {
        config(['engineering.workflow_enabled' => true]);
        $this->seed(EngineeringRolesSeeder::class);
        Process::fake();
        Storage::fake('local');
        $f = $this->assetsFixture();
        $second = $this->createAsset($f);
        $other = $this->assignedAssetOfficer($f);
        $replaysBefore = DB::table('engineering_idempotency')->count();
        $barrier = sys_get_temp_dir().'/eng-asset-race-'.bin2hex(random_bytes(8));
        mkdir($barrier, 0700);
        $workers = [];
        try {
            foreach ([$f['officer'], $other] as $slot => $actor) {
                $process = proc_open([PHP_BINARY, base_path('tests/Support/asset-cost-allocation-worker.php'), (string) $actor->id, (string) ($slot === 0 ? $f['asset'] : $second['asset']), (string) $f['allocation'], (string) $f['event'], $barrier, (string) $slot], [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['file', $barrier.'/stderr-'.$slot, 'w']], $pipes, base_path(), getenv());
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
            $this->assertSame(200, $statuses[0], json_encode($results));
            $this->assertContains($statuses[1], [409, 422], json_encode($results));
            $this->assertSame($replaysBefore + 1, DB::table('engineering_idempotency')->count());
            $this->assertDatabaseCount('engineering_asset_cost_allocations', 1);
            $this->assertSame('80', DB::table('engineering_asset_cost_allocations')->sum('amount_idr'));
            $this->assertDatabaseCount('engineering_asset_cost_events', 1);
            $this->assertDatabaseCount('engineering_cost_entries', 1);
            $this->assertDatabaseCount('engineering_po_cost_events', 2);
            $this->summary($f)->assertJsonPath('data.actual_idr', '120')->assertJsonPath('data.reconciled', true);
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
