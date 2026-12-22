<?php

use App\Engineering\ProjectCloseout;
use App\Engineering\TrialDatabase;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'engineering_test') {
    exit(2);
}
TrialDatabase::protectTestRun();
[$script, $actor, $closeout, $barrier, $slot] = $argv;
config(['engineering.workflow_enabled' => true, 'filesystems.disks.local.root' => storage_path('framework/testing/disks/local')]);
file_put_contents($barrier.'/ready-'.$slot, 'ready');
$deadline = microtime(true) + 20;
while (! is_file($barrier.'/go')) {
    if (microtime(true) > $deadline) {
        exit(3);
    } usleep(10000);
}
try {
    ProjectCloseout::decide(User::findOrFail($actor), (int) $closeout, ['version' => 1, 'decision' => 'approve', 'reason' => 'Independent concurrent decision fixture', 'password' => 'password']);
    echo json_encode(['status' => 200]);
} catch (HttpExceptionInterface $e) {
    echo json_encode(['status' => $e->getStatusCode()]);
} catch (Throwable $e) {
    echo json_encode(['status' => 500, 'exception' => get_class($e)]);
}
