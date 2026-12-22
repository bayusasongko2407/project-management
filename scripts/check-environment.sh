#!/usr/bin/env bash
# Read-only, no installs, no credential or full env output.
set -u
PHP_BIN="${PHP_BIN:-/www/server/php/83/bin/php}"
if [[ ! -x "$PHP_BIN" ]]; then PHP_BIN="$(command -v php || true)"; fi
printf '%s\n' '=== Runtime preflight (read only) ==='
uname -srm; command -v nproc >/dev/null && nproc; command -v free >/dev/null && free -h; df -h / /www 2>/dev/null || true
if [[ -n "$PHP_BIN" ]]; then
 "$PHP_BIN" -v
 for ext in ctype curl dom fileinfo filter hash mbstring openssl pcre pdo pdo_mysql session tokenizer xml bcmath intl zip gd; do
  "$PHP_BIN" -r 'echo $argv[1].": ".(extension_loaded($argv[1])?"OK":"MISSING").PHP_EOL;' "$ext"
 done
else echo 'PHP MISSING'; fi
for c in composer node npm git; do if command -v "$c" >/dev/null; then "$c" --version; else echo "$c MISSING"; fi; done
if [[ -x /www/server/mysql/bin/mysql ]]; then /www/server/mysql/bin/mysql --version; elif command -v mariadb >/dev/null; then mariadb --version; fi
printf '%s\n' 'Client version only; verify actual DB server SELECT VERSION() in authorized session, PHP-FPM runtime/extensions and web server separately. Do not paste credentials. No changes made.'
