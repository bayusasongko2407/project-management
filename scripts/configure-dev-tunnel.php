<?php

// Update only non-secret URL/session settings; never migrate or reset data.
require dirname(__DIR__).'/vendor/autoload.php';

$origin = $argv[1] ?? '';
if ($argc < 2 || $argc > 3 || !preg_match('~\Ahttps://[a-zA-Z0-9](?:[a-zA-Z0-9.-]*[a-zA-Z0-9])?\z~D', $origin)) {
    fwrite(STDERR, "Gunakan: php scripts/configure-dev-tunnel.php https://nama-domain [path-env-local]\n");
    exit(1);
}
$path = $argv[2] ?? dirname(__DIR__).'/.env';
if (!is_file($path) || is_link($path)) {
    fwrite(STDERR, "Berkas environment lokal tidak ditemukan atau berupa symlink.\n");
    exit(1);
}
$values = Dotenv\Dotenv::createArrayBacked(dirname($path), basename($path))->safeLoad();
if (($values['APP_ENV'] ?? '') !== 'local') {
    fwrite(STDERR, "Konfigurasi ini hanya untuk environment local.\n");
    exit(1);
}
$source = file_get_contents($path);
$settings = [
    'APP_URL' => $origin,
    'ASSET_URL' => $origin,
    'SANCTUM_STATEFUL_DOMAINS' => substr($origin, strlen('https://')),
    'SESSION_SECURE_COOKIE' => 'true',
    'SESSION_DOMAIN' => 'null',
];
foreach ($settings as $key => $value) {
    $pattern = '/^'.preg_quote($key, '/').'=[^\r\n]*$/m';
    if (preg_match($pattern, $source)) {
        $source = preg_replace($pattern, $key.'='.$value, $source);
    } else {
        $source = rtrim($source, "\r\n").PHP_EOL.$key.'='.$value.PHP_EOL;
    }
}
$temp = tempnam(dirname($path), '.tunnel-env-');
if ($temp === false || !chmod($temp, 0600) || file_put_contents($temp, $source, LOCK_EX) === false || !rename($temp, $path)) {
    if ($temp !== false && is_file($temp)) unlink($temp);
    fwrite(STDERR, "Gagal menyimpan konfigurasi tunnel.\n");
    exit(1);
}
echo "URL dan sesi HTTPS lokal disiapkan. Jalankan ulang scripts/serve-dev.sh dari workspace utama.\n";
