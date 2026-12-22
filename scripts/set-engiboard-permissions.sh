#!/usr/bin/env bash
set -euo pipefail

PROJECT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_USER="indosoftpedia"
APP_GROUP="${1:-www}"

if [[ "$(id -un)" != "$APP_USER" && "$(id -u)" != "0" ]]; then
    echo "Jalankan sebagai $APP_USER atau root."
    exit 1
fi

if ! getent group "$APP_GROUP" >/dev/null; then
    echo "Group '$APP_GROUP' belum ada."
    echo "Jalankan: sudo groupadd $APP_GROUP"
    exit 1
fi

if [[ "$(id -u)" != "0" ]]; then
    SUDO="sudo"
else
    SUDO=""
fi

$SUDO usermod -aG "$APP_GROUP" "$APP_USER"

# Beberapa hosting melarang chown pada file tertentu seperti .user.ini.
# Permission tetap dapat diperbaiki tanpa mengubah owner file tersebut.
if ! $SUDO chgrp -R "$APP_GROUP" "$PROJECT"; then
    echo "Peringatan: group file tidak dapat diubah oleh server ini. Melanjutkan dengan permission yang tersedia."
fi

# Direktori memakai setgid agar file baru mewarisi group www.
$SUDO find "$PROJECT" -type d -exec chmod 2775 {} +
$SUDO find "$PROJECT" -type f -exec chmod 0664 {} +

# Direktori runtime yang harus dapat ditulis Laravel dan PHP-FPM.
for path in "$PROJECT/storage" "$PROJECT/bootstrap/cache" "$PROJECT/public/build"; do
    if [[ -e "$path" ]]; then
        $SUDO find "$path" -type d -exec chmod 2775 {} +
        $SUDO find "$path" -type f -exec chmod 0664 {} +
    fi
done

# Data privat tidak dibuat world-readable.
PRIVATE="$PROJECT/storage/app/private"
if [[ -d "$PRIVATE" ]]; then
    $SUDO find "$PRIVATE" -type d -exec chmod 2770 {} +
    $SUDO find "$PRIVATE" -type f -exec chmod 0660 {} +
fi

echo "Permission Engiboard selesai."
echo "User:  $APP_USER"
echo "Group: $APP_GROUP"
echo "Project: $PROJECT"
echo "Logout lalu login kembali agar group baru aktif."
