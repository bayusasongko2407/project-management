#!/usr/bin/env bash
set -Eeuo pipefail
project_dir=$(cd -- "$(dirname -- "$0")/.." && pwd)
cd -- "$project_dir"
php_bin=$(command -v "${PHP_BIN:-php}")
export PATH="$(dirname -- "$php_bin"):$PATH"
# No migrations, seeders, cache resets, dependency installs or database test runs.
npm run build
npm run types:check
npm run check -- resources/js vite.config.ts scripts/test-workspace-ui.mjs
node scripts/test-workspace-ui.mjs
