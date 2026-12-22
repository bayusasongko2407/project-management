#!/usr/bin/env bash
set -Eeuo pipefail
PHP_BIN=${PHP_BIN:-php}; COMPOSER_BIN=${COMPOSER_BIN:-composer}
COMPOSER_BIN=$(command -v "$COMPOSER_BIN")
[[ -f artisan && -f composer.lock && -f package-lock.json ]] || { echo 'Bootstrap belum lengkap'; exit 1; }
# RefreshDatabase can drop tables. Require explicit dedicated test environment.
[[ ! -f bootstrap/cache/config.php ]] || { echo "Clear configuration cache in development first"; exit 1; }
[[ -f .env.testing ]] || { echo 'Buat .env.testing dengan kredensial engineering_test untuk instance tes privat.'; exit 1; }
"$PHP_BIN" -r '$s=file_get_contents(".env.testing");if(!preg_match("/^DB_DATABASE=engineering_test\\s*$/m",$s)||!preg_match("/^DB_CONNECTION=mysql\\s*$/m",$s)||!preg_match("/^APP_ENV=testing\\s*$/m",$s)){fwrite(STDERR,"Isolated test database required\n");exit(1);}'
"$PHP_BIN" "$COMPOSER_BIN" validate --strict
"$PHP_BIN" "$COMPOSER_BIN" check-platform-reqs
"$PHP_BIN" "$COMPOSER_BIN" audit
npm ci --strict-peer-deps
npm ls --all >/dev/null
npm audit
# Starter page tests render assets from the production manifest.
npm run build
# Provision a private socket-only MariaDB instance; preserve manual trial data.
"$PHP_BIN" scripts/test-mariadb.php
# Check application source while keeping the copied specification and generated
# bootstrap reports in their original formatting.
python3 -m unittest discover -s tests/Scripts -p 'test_workspace_session.py'
node scripts/test-workspace-ui.mjs
npm run types:check
npm run check -- resources/js
"$PHP_BIN" artisan route:list --path=api/v1 --json > docs/bootstrap/routes.json
"$PHP_BIN" scripts/check-contract.php docs/bootstrap/routes.json docs/api/openapi-implemented-draft.json
