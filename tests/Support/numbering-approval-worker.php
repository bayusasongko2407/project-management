<?php

use App\Engineering\DocumentNumbering;
use App\Engineering\TrialDatabase;
use App\Engineering\WorkManagement;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'mysql'
    || ! str_starts_with((string) config('database.connections.mysql.unix_socket'), sys_get_temp_dir().'/eng-mariadb-')
    || config('database.connections.mysql.database') !== 'engineering_test') {
    exit(2);
}
TrialDatabase::protectTestRun();

[, $actor, $project, $leader, $barrier, $slot] = $argv;
$kind = $argv[6] ?? 'project';
$manager = User::findOrFail($actor);
file_put_contents($barrier.'/ready-'.$slot, 'ready');
$deadline = microtime(true) + 20;
while (! is_file($barrier.'/go')) {
    if (microtime(true) > $deadline) {
        exit(3);
    }
    usleep(10000);
}
try {
    if ($kind === 'ope-config') {
        $id = DB::transaction(fn () => DocumentNumbering::configure($manager, 'ope', ['scope' => 'year', 'format' => 'OPE-V2/{year}/{sequence}', 'digits' => 2, 'start' => 1], '2020-01-02 00:00:00', 'Concurrent config fixture'));
        echo json_encode(['config_id' => $id], JSON_THROW_ON_ERROR);
    } else {
        $result = DB::transaction(fn () => WorkManagement::transition($manager, $kind, (int) $project, 'approve', 2, ['leader_id' => (int) $leader]));
        echo json_encode(['kind' => $kind, 'number' => $kind === 'ope' ? $result->number : $result->code], JSON_THROW_ON_ERROR);
    }
} catch (Throwable $exception) {
    echo json_encode(['exception' => get_class($exception)], JSON_THROW_ON_ERROR);
    exit(1);
}
