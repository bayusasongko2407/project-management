# ADR-029 · Instance MariaDB privat untuk acceptance

Tanggal: 14 Desember 2026. Status: diterapkan setelah pengguna secara eksplisit memilih mempertahankan data trial dan memakai instance terpisah.

## Konteks

Nama engineering_test digunakan oleh trial manual yang sudah berisi data. Skrip lama mengharapkan nama yang sama untuk RefreshDatabase. Memakai instance utama akan menghapus data trial; mengganti nama saja tidak membuktikan pemisahan server.

## Keputusan

Gunakan binary MariaDB existing untuk instance sekali pakai yang berjalan sebagai pengguna aplikasi. Datadir/socket berada dalam direktori privat acak, jaringan dimatikan, dan database/user tetap engineering_test dengan password dibaca dari .env.testing. Grant dibatasi pada database fixture. Runtime hanya hidup selama runner dan dibersihkan setelah server berhenti.

Tidak mengubah file environment, layanan utama, lockfile, source workspace atau data trial. PHPUnit memakai source guard dan bootstrap asli. verify.sh mendelegasikan tahap tes ke runner ini.

Guard trial membandingkan hostname/datadir server aktual ketika database sama; beda endpoint atau alias saja tidak cukup. Gagal memverifikasi identitas menolak tes. Pengaman dedicated engineering_test pada trait tetap berlaku.

## Konsekuensi

Suite MariaDB dapat diulang tanpa mereset trial dan tanpa membuka port baru. Runner memerlukan binary native dan hak membuat proses/socket/direktori lokal. Cache konfigurasi harus tidak aktif. Acceptance browser, PHP-FPM, race bisnis dan SOP finansial tetap terpisah. [Runbook dan bukti](../MARIADB_ACCEPTANCE.md).
