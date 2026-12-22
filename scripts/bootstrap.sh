#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
project_dir=$(cd -- "$(dirname -- "$0")/.." && pwd)
cd -- "$project_dir"
php_bin=${PHP_BIN:-php}
composer_bin=$(command -v "${COMPOSER_BIN:-composer}")
[[ -f artisan && -f composer.lock && -f package-lock.json ]] || {
    echo 'Checkout Laravel dan lockfile harus tersedia pada workspace ini.' >&2
    exit 1
}
[[ $(id -u) != 0 ]] || { echo 'Jalankan sebagai pengguna aplikasi non-root.' >&2; exit 1; }
"$php_bin" -r 'if (PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 80400) { fwrite(STDERR, "Gunakan PHP 8.3.x.\n"); exit(1); }'
node -e 'if (process.versions.node.split(".")[0] !== "24") process.exit(1)'
"$php_bin" "$composer_bin" install --prefer-dist --no-interaction --no-scripts
"$php_bin" "$composer_bin" validate --strict
"$php_bin" "$composer_bin" check-platform-reqs
npm ci --strict-peer-deps
if [[ ! -f .env ]]; then
    cp .env.example .env
    chmod 600 .env
    "$php_bin" artisan key:generate --no-interaction
fi
"$php_bin" artisan package:discover --ansi
npm run build
node scripts/test-workspace-ui.mjs
npm run types:check
npm run check -- resources/js
printf 'Dependensi dan build tersedia pada %s.\n' "$project_dir"
