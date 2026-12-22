<?php

use App\Engineering\AssetCosts;
use App\Engineering\TrialDatabase;
use App\Http\Middleware\EngineeringApiGuard;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\TransientToken;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
    exit(2);
}
TrialDatabase::protectTestRun();
[$script, $actorId, $assetId, $allocationId, $eventId, $barrier, $slot] = $argv;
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
    $request = Request::create('/api/v1/assets/'.$assetId.'/costs', 'POST', server: [
        'CONTENT_TYPE' => 'application/json', 'HTTP_IDEMPOTENCY_KEY' => 'asset-race-fixture-'.$slot.'-'.basename($barrier),
    ], content: json_encode(['asset_version' => 3, 'cost_version' => 0, 'reason' => 'Guarded asset allocation fixture']));
    $request->setUserResolver(fn () => $actor);
    app(EngineeringApiGuard::class)->handle($request, function ($request) use ($actor, $assetId, $allocationId, $eventId, $barrier, $slot) {
        file_put_contents($barrier.'/locked-'.$slot, 'actor locked');
        $deadline = microtime(true) + 15;
        while (! is_file($barrier.'/locked-0') || ! is_file($barrier.'/locked-1')) {
            if (microtime(true) > $deadline) {
                throw new RuntimeException('Actor-lock barrier timed out');
            }
            usleep(10000);
        }

        return response()->json(['data' => AssetCosts::allocate($actor, (int) $assetId,
            ['asset_version' => 3, 'cost_version' => 0, 'reason' => 'Guarded asset allocation fixture',
                'allocations' => [['allocation_id' => $allocationId, 'source_event_id' => $eventId, 'amount_idr' => '80']]])]);
    });
    echo json_encode(['status' => 200]);
} catch (HttpExceptionInterface $e) {
    echo json_encode(['status' => $e->getStatusCode()]);
} catch (ValidationException $e) {
    echo json_encode(['status' => 422]);
} catch (Throwable $e) {
    echo json_encode(['status' => 500, 'exception' => get_class($e)]);
}
