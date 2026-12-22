#!/usr/bin/env bash
set -u
umask 077

project_dir=$(cd -- "$(dirname -- "$0")/.." && pwd) || exit 1
checkout=${1:-"$project_dir"}
php_bin=${PHP_BIN:-php}
mkdir -p "$project_dir/storage/logs" || exit 1
log_file=$(mktemp --suffix=.txt "$project_dir/storage/logs/provision-dev-$(date +%Y%m%d-%H%M%S)-XXXXXX") || exit 1

(
    set -e
    trap 'status=$?; printf "\nExit code: %s\n" "$status"' EXIT
    printf 'Log: %s\n' "$log_file"
    cd -- "$checkout"
    printf 'Checkout aplikasi: %s\n' "$PWD"

    "$php_bin" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$expectedDatabase = config('engineering.trial_database') ? 'engineering_test' : 'engineering_dev';

if (!$app->environment('local') ||
    config('database.default') !== 'mysql' ||
    config('database.connections.mysql.database') !== $expectedDatabase ||
    !in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true) ||
    config('database.connections.mysql.url')
) {
    fwrite(STDERR, "Gunakan APP_ENV=local dan koneksi MySQL lokal ke $expectedDatabase tanpa DB_URL.\n");
    exit(1);
}

try {
    $database = Illuminate\Support\Facades\DB::selectOne('SELECT DATABASE() AS name, VERSION() AS version');
} catch (Illuminate\Database\QueryException $exception) {
    fwrite(STDERR, 'Koneksi database trial gagal. Kode database: '.$exception->getCode().PHP_EOL);
    exit(1);
}

if ($database->name !== $expectedDatabase || !str_contains(strtolower($database->version), 'mariadb')) {
    fwrite(STDERR, "Koneksi aktif harus mengarah ke $expectedDatabase pada MariaDB.\n");
    exit(1);
}

printf("Database: %s, MariaDB %s\n", $expectedDatabase, $database->version);
PHP

    "$php_bin" artisan migrate --no-interaction
    "$php_bin" artisan db:seed --class=EngineeringRolesSeeder --no-interaction
    # Migrations above run only when the operator explicitly invokes this provisioning script.
    "$php_bin" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Engineering\BastFinal::available()
            ? "Schema BAST final siap; rilis memerlukan UAT/draf terverifikasi, pihak yang sah dan renderer PDF lokal.\n"
            : "Schema BAST final belum tersedia.\n";
        echo App\Engineering\ProjectCloseout::available()
            ? "Schema penutupan siap; Leader mengajukan, Manager bukan pengaju memutuskan pengecualian D24.\n"
            : "Schema penutupan belum tersedia.\n";
        $pdf = config("engineering.bast_pdf_binary");
        echo is_string($pdf) && is_executable($pdf) && function_exists("proc_open")
            ? "Binary renderer PDF tersedia; smoke PHP-FPM tetap wajib.\n"
            : "Renderer PDF/proc_open belum tersedia pada runtime ini.\n";
        echo App\Engineering\BudgetApproval::available()
            ? "Schema persetujuan RAB siap. Manager perlu mengatur plafon tahunan sebelum menyetujui RAB.\n"
            : "Schema persetujuan RAB belum tersedia.\n";
        echo App\Engineering\AssetCosts::available()
            ? "Schema alokasi nilai aset siap; biaya lama tidak dialokasikan/diverifikasi otomatis.\n"
            : "Schema alokasi nilai aset belum tersedia.\n";
        echo App\Engineering\PoCostLedger::available()
            ? "Schema ledger PO siap; transaksi lama tidak otomatis disetujui/di-post.\n"
            : "Schema ledger PO belum tersedia.\n";
        echo App\Engineering\AuthorityDelegation::available()
            ? "Schema DoA RAB siap. Delegasi tetap memerlukan Manager penerima dan periode yang sah.\n"
            : "Schema DoA RAB belum tersedia.\n";
    '


    administrator_exists=$("$php_bin" -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\User::role("administrator")->exists() ? "yes" : "no";
    ')

    if [[ "$administrator_exists" == yes ]]; then
        printf 'Administrator development sudah tersedia.\n'
    else
        printf 'Membuat Administrator awal. Prompt dibuka langsung di terminal.\n'
        if "$php_bin" artisan engineering:admin </dev/tty >/dev/tty 2>&1; then
            printf 'Administrator development berhasil dibuat.\n'
        else
            admin_status=$?
            printf 'Pembuatan Administrator belum selesai (exit code %s).\n' "$admin_status" >&2
            exit "$admin_status"
        fi
    fi
) 2>&1 | tee "$log_file"

statuses=("${PIPESTATUS[@]}")
printf '\nHasil tersimpan di %s\n' "$log_file"
if (( statuses[1] != 0 )); then
    exit "${statuses[1]}"
fi
exit "${statuses[0]}"
