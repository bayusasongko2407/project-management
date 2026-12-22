<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\Engineering\BudgetApproval;
use App\Engineering\TrialDatabase;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

try {
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    if (! $app->environment('testing') || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'engineering_test') {
        throw new RuntimeException('Worker requires the isolated testing environment.');
    }
    TrialDatabase::protectTestRun();
    [$script, $actorId, $revisionId, $barrier, $slot] = $argv;
    file_put_contents($barrier.'/ready-'.$slot, 'ready');
    $deadline = microtime(true) + 15;
    while (! is_file($barrier.'/start')) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Fixture barrier timed out.');
        }
        usleep(20000);
    }
    BudgetApproval::decide(User::findOrFail($actorId), (int) $revisionId, 1, 'approve', 'Labelled concurrent fixture');
    echo json_encode(['status' => 200], JSON_THROW_ON_ERROR);
} catch (ValidationException) {
    echo json_encode(['status' => 422], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    echo json_encode(['status' => 500, 'error_class' => $error::class], JSON_THROW_ON_ERROR);
    exit(1);
}
