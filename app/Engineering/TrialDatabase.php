<?php

namespace App\Engineering;

use Dotenv\Dotenv;
use Illuminate\Database\ConfigurationUrlParser;
use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Throwable;

final class TrialDatabase
{
    public static function protectTestRun(): void
    {
        if (! app()->runningUnitTests() || config('database.default') !== 'mysql') {
            return;
        }

        $live = Dotenv::createArrayBacked(base_path(), '.env')->safeLoad();
        if (! filter_var($live['ENGINEERING_TRIAL_DATABASE'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || ($live['DB_CONNECTION'] ?? '') !== 'mysql') {
            return;
        }

        $liveConnection = (new ConfigurationUrlParser)->parseConfiguration([
            'driver' => 'mysql', 'url' => $live['DB_URL'] ?? null,
            'host' => $live['DB_HOST'] ?? '127.0.0.1', 'port' => $live['DB_PORT'] ?? '3306',
            'database' => $live['DB_DATABASE'] ?? '', 'username' => $live['DB_USERNAME'] ?? '',
            'password' => $live['DB_PASSWORD'] ?? '', 'unix_socket' => $live['DB_SOCKET'] ?? '',
        ]);
        $testing = DB::connection()->getConfig();
        if ($liveConnection['database'] !== $testing['database']) {
            return;
        }

        self::assertDistinctInstances($liveConnection, $testing, function (array $connection): array {
            $socket = $connection['unix_socket'] ?? '';
            $dsn = $socket !== '' ? 'mysql:unix_socket='.$socket : 'mysql:host='.$connection['host'].';port='.$connection['port'];
            $pdo = new PDO($dsn.';dbname='.$connection['database'].';charset=utf8mb4', $connection['username'], $connection['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            return $pdo->query('SELECT @@hostname AS server_host, @@datadir AS data_path')->fetch(PDO::FETCH_ASSOC);
        });
    }

    /** Resolve actual server identities so aliases, sockets and forwarded ports cannot bypass the guard. */
    public static function assertDistinctInstances(array $live, array $testing, callable $identity): void
    {
        try {
            $liveIdentity = $identity($live);
            $testIdentity = $identity($testing);
        } catch (Throwable) {
            throw new RuntimeException('Identitas instance database trial/testing tidak dapat diverifikasi. Tes reset ditolak.');
        }
        foreach ([$liveIdentity, $testIdentity] as $server) {
            if (empty($server['server_host']) || empty($server['data_path'])) {
                throw new RuntimeException('Identitas instance database tidak lengkap. Tes reset ditolak.');
            }
        }
        if ($liveIdentity['server_host'] === $testIdentity['server_host']
            && rtrim($liveIdentity['data_path'], '/') === rtrim($testIdentity['data_path'], '/')) {
            throw new RuntimeException('Database ini sedang dipakai untuk trial manual. Jalankan suite reset pada instance database testing yang terpisah dari trial.');
        }
    }
}
