<?php

// A private, disposable native MariaDB instance. Never changes .env or .env.testing.
if (($argv[1] ?? null) === '--report') {
    $options = array_slice($argv, 2);
    if ($options === []) {
        $options = ['--filter=WorkManagementTest', '--stop-on-failure', '--stop-on-error', '--colors=never', '--fail-on-empty-test-suite'];
    }
    $reportDirectory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).'/engiboard-qa-'.bin2hex(random_bytes(8));
    if (! mkdir($reportDirectory, 0700)) {
        fwrite(STDERR, "Tidak dapat membuat direktori laporan.\n");
        exit(1);
    }
    $reportPath = $reportDirectory.'/work-management-mariadb.txt';
    $report = fopen($reportPath, 'xb');
    if ($report === false) {
        fwrite(STDERR, "Tidak dapat membuka file laporan: {$reportPath}\n");
        exit(1);
    }
    fwrite($report, "Laporan tes Engiboard pada MariaDB privat\nMulai: ".gmdate('Y-m-d H:i:s').' UTC'."\n");
    fwrite($report, 'Argumen PHPUnit: '.json_encode($options, JSON_INVALID_UTF8_SUBSTITUTE)."\n\n");
    fclose($report);
    fwrite(STDOUT, "Laporan TXT: {$reportPath}\nTes berjalan. Keluaran disimpan di file tersebut.\n");
    $child = proc_open([PHP_BINARY, __FILE__, ...$options], [
        0 => ['file', '/dev/null', 'r'],
        1 => ['file', $reportPath, 'a'],
        2 => ['redirect', 1],
    ], $pipes, dirname(__DIR__));
    if (is_resource($child)) {
        $status = proc_close($child);
    } else {
        $status = 1;
        file_put_contents($reportPath, "Runner tidak dapat dimulai.\n", FILE_APPEND);
    }
    $result = $status === 0 ? 'PASS' : 'GAGAL';
    file_put_contents($reportPath, "\nHasil: {$result} (exit code {$status})\nSelesai: ".gmdate('Y-m-d H:i:s').' UTC'."\n", FILE_APPEND);
    fwrite(STDOUT, "Hasil: {$result} (exit code {$status})\nLaporan TXT: {$reportPath}\n");
    exit($status >= 0 ? $status : 1);
}

require dirname(__DIR__).'/vendor/autoload.php';

use Dotenv\Dotenv;

$root = dirname(__DIR__);
chdir($root);
$env = Dotenv::createArrayBacked($root, '.env.testing')->load();
if (($env['DB_DATABASE'] ?? '') !== 'engineering_test' || ($env['DB_USERNAME'] ?? '') !== 'engineering_test'
    || empty($env['DB_PASSWORD']) || is_file($root.'/bootstrap/cache/config.php')) {
    fwrite(STDERR, "Require uncached configuration and engineering_test database/user/password in .env.testing.\n");
    exit(1);
}
$base = getenv('MARIADB_BASEDIR') ?: '/www/server/mysql';
$installer = $base.'/scripts/mariadb-install-db';
$binary = $base.'/bin/mariadbd';
if (! is_executable($installer) || ! is_executable($binary)) {
    fwrite(STDERR, "Native MariaDB not found; set MARIADB_BASEDIR to its installation.\n");
    exit(1);
}
$runtime = sys_get_temp_dir().'/eng-mariadb-'.bin2hex(random_bytes(8));
mkdir($runtime, 0700);
$socket = $runtime.'/mysql.sock';
$daemon = null;
$remove = function (string $path) use (&$remove): void {
    if (is_dir($path) && ! is_link($path)) {
        foreach (new FilesystemIterator($path) as $entry) {
            $remove($entry->getPathname());
        }
        rmdir($path);
    } else {
        unlink($path);
    }
};
register_shutdown_function(function () use (&$daemon, $runtime, $remove): void {
    if (is_resource($daemon)) {
        proc_terminate($daemon);
        $deadline = microtime(true) + 15;
        while (proc_get_status($daemon)['running'] && microtime(true) < $deadline) {
            usleep(100000);
        }
        if (proc_get_status($daemon)['running']) {
            fwrite(STDERR, "MariaDB still running; private runtime retained: $runtime\n");

            return;
        }
        proc_close($daemon);
    }
    if (is_dir($runtime)) {
        $remove($runtime);
    }
});
$run = function (array $command, array $descriptors, ?array $environment = null): int {
    $process = proc_open($command, $descriptors, $pipes, getcwd(), $environment);
    if (! is_resource($process)) {
        throw new RuntimeException('Cannot start acceptance process.');
    }

    return proc_close($process);
};
try {
    $log = $runtime.'/setup.log';
    $status = $run([$installer, '--no-defaults', '--basedir='.$base, '--datadir='.$runtime.'/data', '--auth-root-authentication-method=normal', '--skip-test-db'], [0 => ['file', '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']]);
    if ($status !== 0) {
        throw new RuntimeException('MariaDB initialization failed: '.file_get_contents($log));
    }
    $daemon = proc_open([$binary, '--no-defaults', '--basedir='.$base, '--datadir='.$runtime.'/data', '--socket='.$socket, '--pid-file='.$runtime.'/server.pid', '--skip-networking', '--log-error='.$runtime.'/server.log', '--innodb-buffer-pool-size=64M', '--max-connections=20', '--performance-schema=OFF'], [0 => ['file', '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']], $pipes);
    $admin = null;
    for ($attempt = 0; $attempt < 150; $attempt++) {
        try {
            $admin = new PDO('mysql:unix_socket='.$socket, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            break;
        } catch (PDOException) {
            if (! is_resource($daemon) || ! proc_get_status($daemon)['running']) {
                break;
            }
            usleep(100000);
        }
    }
    if (! $admin) {
        throw new RuntimeException('MariaDB startup failed: '.(is_file($runtime.'/server.log') ? file_get_contents($runtime.'/server.log') : 'no server log'));
    }
    $admin->exec('CREATE DATABASE engineering_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $admin->exec("CREATE USER 'engineering_test'@'localhost' IDENTIFIED BY ".$admin->quote($env['DB_PASSWORD']));
    $admin->exec("GRANT ALL PRIVILEGES ON engineering_test.* TO 'engineering_test'@'localhost'");
    fwrite(STDOUT, 'Isolated MariaDB '.$admin->query('SELECT VERSION()')->fetchColumn()."; private socket; engineering_test; networking disabled.\n");
    $childEnv = array_merge(getenv(), [
        'APP_ENV' => 'testing', 'APP_URL' => 'http://localhost', 'APP_CONFIG_CACHE' => $runtime.'/uncached.php',
        'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'engineering_test', 'DB_USERNAME' => 'engineering_test',
        'DB_PASSWORD' => $env['DB_PASSWORD'], 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306', 'DB_SOCKET' => $socket, 'DB_URL' => '',
        'SANCTUM_STATEFUL_DOMAINS' => 'localhost,127.0.0.1', 'SESSION_DOMAIN' => '', 'SESSION_SECURE_COOKIE' => 'false',
        'ENGINEERING_TRIAL_DATABASE' => 'false',
    ]);
    // Fail on the original migration error before feature requests report secondary SQL errors.
    fwrite(STDOUT, "Checking fresh schema on the private MariaDB instance.\n");
    $status = $run([PHP_BINARY, 'artisan', 'migrate', '--force', '--no-interaction'], [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $childEnv);
    if ($status !== 0) {
        fwrite(STDERR, "Private schema migration failed; PHPUnit was not started.\n");
        exit($status);
    }
    $expected = [
        'engineering_documents' => ['attachment_policy_version', 'retain_until'],
        'engineering_work_handovers' => ['signature_method', 'manager_signature'],
        'engineering_work_followups' => ['status', 'reviewed_by'],
    ];
    $columns = $admin->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
    foreach ($expected as $table => $required) {
        $columns->execute(['engineering_test', $table]);
        $missing = array_diff($required, $columns->fetchAll(PDO::FETCH_COLUMN));
        if ($missing !== []) {
            fwrite(STDERR, "Private schema incomplete: {$table}.".implode(", {$table}.", $missing)." missing; PHPUnit was not started.\n");
            exit(1);
        }
    }
    fwrite(STDOUT, "Private schema prerequisites present.\n");
    // The framework still prepares and rolls back its own fixtures with the existing guards.
    $status = $run(array_merge([PHP_BINARY, 'vendor/bin/phpunit'], array_slice($argv, 1)), [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $childEnv);
    exit($status);
} catch (Throwable $e) {
    // Initialization errors contain no application password; never print a PDO exception or child environment.
    fwrite(STDERR, $e instanceof PDOException ? "Acceptance database provisioning failed.\n" : $e->getMessage()."\n");
    exit(1);
}
