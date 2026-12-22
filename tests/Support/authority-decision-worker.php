<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\Engineering\BudgetApproval;
use App\Engineering\TrialDatabase;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

try {
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('testing') || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
        throw new RuntimeException('Worker requires isolated MariaDB testing.');
    }
    TrialDatabase::protectTestRun();
    [$script, $actorId, $budgetId, $delegationId, $readyFile] = $argv;
    $connection = DB::selectOne('SELECT CONNECTION_ID() as connection_id');
    file_put_contents($readyFile, json_encode(['connection_id' => $connection->connection_id], JSON_THROW_ON_ERROR));
    BudgetApproval::decide(User::findOrFail($actorId), (int) $budgetId, 1, 'approve', 'Labelled authority-race fixture', (int) $delegationId);
    echo json_encode(['status' => 200], JSON_THROW_ON_ERROR);
} catch (HttpExceptionInterface $error) {
    echo json_encode(['status' => $error->getStatusCode()], JSON_THROW_ON_ERROR);
} catch (QueryException $error) {
    echo json_encode(['status' => 500, 'driver_code' => $error->errorInfo[1] ?? null], JSON_THROW_ON_ERROR);
    exit(1);
} catch (Throwable $error) {
    echo json_encode(['status' => 500, 'error_class' => $error::class], JSON_THROW_ON_ERROR);
    exit(1);
}
