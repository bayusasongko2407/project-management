<?php

use App\Engineering\TrialDatabase;
use App\Http\Controllers\Api\V1\ManualProcurementController;
use App\Http\Middleware\EngineeringApiGuard;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
    exit(2);
}
TrialDatabase::protectTestRun();
[$script, $actorId, $projectId, $poId, $barrier, $slot, $fixtureStorage] = $argv;
// Read the exact private file created by the parent test, never trial storage.
if (realpath($fixtureStorage) !== realpath(storage_path('framework/testing/disks/local'))) {
    exit(4);
}
config(['filesystems.disks.local.root' => $fixtureStorage]);
file_put_contents($barrier.'/ready-'.$slot, 'ready');
$deadline = microtime(true) + 20;
while (! is_file($barrier.'/go')) {
    if (microtime(true) > $deadline) {
        exit(3);
    }
    usleep(10000);
}
try {
    config(['engineering.workflow_enabled' => true]);
    $actor = User::findOrFail((int) $actorId);
    $actor->withAccessToken(new TransientToken);
    $request = Request::create('/api/v1/core/procurement/'.$projectId.'/orders/'.$poId.'/decision', 'POST', server: [
        'CONTENT_TYPE' => 'application/json', 'HTTP_IDEMPOTENCY_KEY' => 'po-race-fixture-'.$slot.'-'.basename($barrier),
    ], content: json_encode(['version' => 1, 'action' => 'approve', 'reason' => 'Guarded two-process PO fixture']));
    $request->setUserResolver(fn () => $actor);
    $response = app(EngineeringApiGuard::class)->handle($request, function ($request) use ($projectId, $poId, $barrier, $slot) {
        file_put_contents($barrier.'/locked-'.$slot, 'actor locked');
        $deadline = microtime(true) + 15;
        while (! is_file($barrier.'/locked-0') || ! is_file($barrier.'/locked-1')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Actor-lock barrier timed out');
            }
            usleep(10000);
        }

        return app(ManualProcurementController::class)->decide($request, (int) $projectId, (int) $poId);
    });
    echo json_encode(['status' => $response->getStatusCode()]);
} catch (HttpExceptionInterface $e) {
    echo json_encode(['status' => $e->getStatusCode(), 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    echo json_encode(['status' => 500, 'exception' => get_class($e)]);
}
