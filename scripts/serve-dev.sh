#!/usr/bin/env bash
set -u
umask 077

project_dir=$(cd -- "$(dirname -- "$0")/.." && pwd) || exit 1
checkout=${1:-"$project_dir"}
tunnel_url=${2:-${DEV_TUNNEL_URL:-}}
php_bin=${PHP_BIN:-php}
mkdir -p "$project_dir/storage/logs" || exit 1
log_file=$(mktemp --suffix=.txt "$project_dir/storage/logs/serve-dev-$(date +%Y%m%d-%H%M%S)-XXXXXX") || exit 1

(
    set -e
    trap 'status=$?; printf "\nExit code: %s\n" "$status"' EXIT
    printf 'Log: %s\n' "$log_file"
    cd -- "$checkout"
    printf 'Checkout aplikasi: %s\n' "$PWD"
    export ENGINEERING_WORKFLOW_ENABLED=true

    # Reuse the configured HTTPS origin when launched without a URL argument.
    if [[ -z "$tunnel_url" ]]; then
        tunnel_url=$("$php_bin" -r '
            require "vendor/autoload.php";
            $values = Dotenv\Dotenv::createArrayBacked(getcwd(), ".env")->safeLoad();
            $url = getenv("APP_URL") ?: ($values["APP_URL"] ?? "");
            if (str_starts_with($url, "https://")) echo $url;
        ')
    fi

    if [[ -n "$tunnel_url" ]]; then
        if [[ ! "$tunnel_url" =~ ^https://[a-zA-Z0-9]([a-zA-Z0-9.-]*[a-zA-Z0-9])?$ ]]; then
            printf 'Gunakan URL HTTPS berisi nama host, misalnya https://testing.example.com.\n' >&2
            exit 1
        fi
        export APP_URL="$tunnel_url"
        export SANCTUM_STATEFUL_DOMAINS="${tunnel_url#https://}"
        export SESSION_SECURE_COOKIE=true
        export SESSION_DOMAIN=null
        export ASSET_URL="$tunnel_url"
    fi

    "$php_bin" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$expectedDatabase = config('engineering.trial_database') ? 'engineering_test' : 'engineering_dev';

if (!$app->environment('local') ||
    $app->configurationIsCached() ||
    config('database.default') !== 'mysql' ||
    config('database.connections.mysql.database') !== $expectedDatabase ||
    !in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true) ||
    config('database.connections.mysql.url') ||
    !config('engineering.workflow_enabled')
) {
    fwrite(STDERR, "Jalankan checkout development dengan koneksi lokal $expectedDatabase dan konfigurasi tanpa cache.\n");
    exit(1);
}
PHP

    if [[ -n "$tunnel_url" ]]; then
        printf 'URL browser: %s\n' "$tunnel_url"
    else
        printf 'Mode browser: lokal melalui http://localhost:20283\n'
    fi

    printf 'Membuka development server di http://127.0.0.1:20283\n'
    "$php_bin" artisan serve --host=127.0.0.1 --port=20283 --no-reload
) 2>&1 | sed -u -E 's@(/reset-password/)[^[:space:]]+@\1[disamarkan]@g' | tee -i "$log_file"

statuses=("${PIPESTATUS[@]}")
printf '\nHasil tersimpan di %s\n' "$log_file"
for status in "${statuses[@]}"; do
    if (( status != 0 )); then
        exit "$status"
    fi
done
