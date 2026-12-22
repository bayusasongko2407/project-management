<?php

use App\Engineering\LoggedVerificationLink;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (PHP_SAPI !== 'cli' || ! $app->environment('local')
    || ! config('engineering.trial_database') || config('mail.default') !== 'log') {
    fwrite(STDERR, "Perintah ini hanya untuk trial manual lokal dengan mailer log.\n");
    exit(1);
}

$path = storage_path('logs/laravel.log');
$link = LoggedVerificationLink::latestValid(
    is_readable($path) ? file_get_contents($path) : '',
    config('app.url'),
);
if ($link === null) {
    fwrite(STDERR, "Tautan verifikasi valid untuk URL trial ini belum ditemukan. Klik Kirim ulang tautan verifikasi pada browser, lalu ulangi perintah ini.\n");
    exit(1);
}

// Operator-only output: never expose this signed URL through an HTTP endpoint.
fwrite(STDOUT, $link.PHP_EOL);
