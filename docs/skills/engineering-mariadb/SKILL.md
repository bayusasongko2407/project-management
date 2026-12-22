---
name: engineering-mariadb
description: Design or debug Engiboard MariaDB schemas, queries, decimal calculations and transactional concurrency while preserving the manual trial database.
---
# MariaDB Engiboard

Baca [panduan aktif](../../../AGENTS.md), [ADR-029](../../decisions/ADR-029-isolated-mariadb-acceptance.md), [runbook acceptance](../../MARIADB_ACCEPTANCE.md) dan ADR modul terkait. Scope data/keputusan finansial mengikuti dokumen aktif, bukan asumsi database atau skill baseline.

## Target database
- engineering_test pada server utama adalah trial manual dengan data pengguna, meskipun namanya mengandung test. Jangan menjalankan RefreshDatabase, migrate:fresh, reset atau seed otomatis ke sana.
- Pengujian yang mereset database menggunakan /www/server/php/83/bin/php scripts/test-mariadb.php pada instance privat terisolasi. Periksa runbook dan guard identitas server; nama database, alias host atau port berbeda saja tidak membuktikan isolasi.
- Jangan mengubah .env/.env.testing atau melemahkan guard agar tes dapat jalan. Penerapan migration pada trial/shared memerlukan instruksi yang sesuai, backup dan runbook; pembuatan migration source bukan izin menerapkannya.

## Desain dan query
- Baca migration, model/cast dan indeks existing. Pertahankan foreign key, urutan migration, unique/check constraint, indeks untuk query terlingkup dan jalur upgrade data lama tanpa approval/snapshot palsu.
- Gunakan DECIMAL dan utilitas desimal/rounding existing untuk uang; jangan memakai float atau perhitungan browser. Skala, kurs, tahun biaya dan sumber actual mengikuti docs/DECISIONS.md serta ADR modul.
- Mutasi lintas saldo/alokasi memakai transaksi atomik dan row lock berurutan konsisten. Tentukan row yang menyerialkan persaingan lintas record; validasi ulang versi, scope dan batas di dalam lock.
- Tangani duplicate/replay, rollback dan deadlock sesuai kontrak existing. Jangan retry efek eksternal tanpa idempotensi atau mengembalikan sukses ketika transaksi rollback.
- Scope query sebelum pagination/agregasi/export. Periksa eager loading/N+1 dan EXPLAIN bila perubahan query besar membutuhkan bukti; jangan menambah indeks spekulatif tanpa query yang dilayani.

## Verifikasi
Uji constraint/DECIMAL/rollback pada MariaDB. Untuk perubahan locking/batas bersama, gunakan koneksi atau proses independen yang benar-benar bersaing, bukan simulasi urutan dalam satu transaksi. SQLite tidak membuktikan perilaku lock atau SQL MariaDB. Catat runner, engine, hasil dan keterbatasan aktual; jangan membaca atau menampilkan kredensial/data privat dalam laporan. Gunakan inspeksi schema baca-saja melalui alat existing/Boost bila tersedia; MCP database tambahan tidak diwajibkan.
