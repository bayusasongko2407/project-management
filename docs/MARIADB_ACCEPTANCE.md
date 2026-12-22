# Acceptance MariaDB terisolasi

Tanggal: 14 Desember 2026. Pengguna mengizinkan penggunaan database/user `engineering_test` dengan password dari `.env.testing`, lalu memilih mempertahankan data trial dan memakai instance MariaDB terpisah.

## Pemisahan lingkungan

| Tujuan | Konfigurasi |
| --- | --- |
| Trial manual | `.env`, APP_ENV local, server yang sudah berjalan pada 127.0.0.1:3306; tidak diubah |
| Acceptance otomatis | Instance native MariaDB 10.11.10 baru, socket dalam direktori privat acak `/tmp/eng-mariadb-*`, jaringan dimatikan |
| Database/user tes | engineering_test; hak hanya pada engineering_test.* di instance sementara |
| Password tes | Dibaca dari `.env.testing` di memori; tidak dicetak atau ditulis ke argumen proses/SQL log |
| Data/runtime | Direktori baru mode 0700; server dihentikan dan direktori milik runner dibersihkan setelah tes |

Tidak ada Docker image, instalasi dependency, perubahan layanan MariaDB utama, perubahan `.env`/`.env.testing`, salinan aplikasi, migrasi pada database bersama, atau penghapusan data trial. Datadir dan socket instance utama tidak dipasang ke instance tes. Native binary berasal dari instalasi `/www/server/mysql`, dijalankan sebagai pengguna aplikasi, tanpa sudo.

## Menjalankan kembali

Dari root workspace:

```bash
/www/server/php/83/bin/php scripts/test-mariadb.php
```

Tes terarah:

Untuk workspace baru, jalankan satu baris ini. Opsi berhenti pada kegagalan pertama menjaga keluaran tetap terfokus.

```bash
/www/server/php/83/bin/php scripts/test-mariadb.php --report
```

Dengan `--report` saja runner memilih WorkManagementTest dan berhenti pada kegagalan pertama. Argumen PHPUnit yang digunakan tercatat di bagian awal laporan. Letakkan `--report` sebagai argumen pertama. Terminal mencetak lokasi laporan TXT di direktori sementara privat, diikuti status dan kode keluar. File menyimpan keluaran migrasi dan PHPUnit, termasuk pesan gagal dari runner.

Runner memeriksa migrasi dan kolom Project BAST, retensi dokumen dan tindak lanjut pada database privat sebelum menjalankan PHPUnit. Jika schema gagal, gunakan pesan migrasi pertama atau daftar kolom yang hilang untuk diagnosis.

Tes terarah historis:

```bash
/www/server/php/83/bin/php scripts/test-mariadb.php --filter=WorkspaceUxTest
/www/server/php/83/bin/php scripts/test-mariadb.php --filter=MariaDbRuntimeTest
```

Jika instalasi binary berbeda, tetapkan `MARIADB_BASEDIR` ke direktori instalasi MariaDB yang memiliki `bin/mariadbd` dan `scripts/mariadb-install-db`. Runner menolak cache konfigurasi aktif dan memerlukan database/user/password engineering_test di `.env.testing`. Aset frontend harus tersedia untuk tes halaman Inertia.

Runner membuat database kosong pada instance privat, lalu menjalankan PHPUnit dengan bootstrap source asli. RefreshDatabase hanya dijalankan pada instance privat. Tidak ada adaptor SQLite, penonaktifan guard, atau perubahan database trial. APP_ENV=testing dan DB_SOCKET diberikan hanya pada proses anak; aplikasi trial tetap local.

`scripts/verify.sh` kini menggunakan runner yang sama untuk tahap MariaDB. Quality gate lengkap tersebut juga memasang ulang dependency dari lockfile dan menjalankan audit/build; tidak diperlukan untuk mengulangi acceptance database saja. Pada sesi ini yang dijalankan adalah runner database, bukan keseluruhan verify.sh.

## Pengaman

[TrialDatabase](../app/Engineering/TrialDatabase.php) memeriksa konfigurasi trial terpisah dari konfigurasi PHPUnit. Ketika nama database sama, identitas server diperiksa dengan hostname dan datadir aktual melalui query baca-saja. Endpoint alias yang mengarah ke server yang sama tetap ditolak. Identitas tidak lengkap atau koneksi yang tidak dapat diverifikasi juga ditolak. Rahasia/kesalahan PDO tidak dimasukkan ke pesan penolakan.

Tes [TrialDatabaseIsolationTest](../tests/Unit/TrialDatabaseIsolationTest.php) meliputi server sama lewat alias, instance terpisah dengan nama database sama, gagal koneksi dan identitas tidak lengkap. Pemeriksaan bootstrap baca-saja terhadap server trial nyata juga membuktikan penolakan sebelum RefreshDatabase dapat berjalan.

## Bukti pelaksanaan

Hasil akhir dicatat pada [artefak ringkas](bootstrap/mariadb-acceptance.json) dan [catatan progres](DEVELOPMENT_PROGRESS.md).

- **Suite penuh akhir: 138 tes / 2.187 assertion PASS**, MariaDB 10.11.10, 110,632 detik, mencakup semua tes baru.
- Preflight: 9 tes / 57 assertion PASS, mencakup guard baru dan WorkspaceUxTest pada MariaDB.
- Suite penuh awal: 135 tes / 2.174 assertion PASS pada MariaDB, 105,007 detik.
- Tiga tes engine tambahan: 3 tes / 13 assertion PASS. Fixture khusus membuktikan presisi DECIMAL, rollback, UNIQUE/CHECK, row lock lintas dua koneksi independen dan pemulihan setelah lock dilepas.
- Pint dan PHP lint berkas berubah serta sintaks shell verify.sh PASS. Kontrak tetap 133 operasi / 1.256 referensi PASS.
- Hitungan metadata trial sebelum/sesudah tetap: 63 tabel, 6 akun, 1 proyek, 1 permintaan, 30 migrasi. Tidak ada instance/datadir sementara tersisa setelah tes.

Tes engine memakai tabel fixture acak yang dibersihkan, bukan posting finansial atau keputusan bisnis contoh pada database trial. Suite penuh mencakup migrasi dan tes fitur yang tersedia di source; keberhasilan tes ini tidak membuktikan seluruh acceptance spesifikasi sudah ditutup.

## Yang tetap terbuka

- Browser desktop/ponsel, keyboard, uji pengguna dan PHP-FPM belum dijalankan pada pekerjaan database ini.
- Tes row lock membuktikan perilaku engine pada dua koneksi. Skenario race bisnis serentak seperti registrasi proyek, alokasi PO dan plafon tahunan belum boleh disamakan dengan tes engine tersebut.
- D11/D15/D16/D17 dan keputusan lain yang berstatus usulan/terbuka tetap mengikuti register. Approval finansial dan BAST final produksi tidak diaktifkan.
- Roadmap tetap 22/44 (50%); bukti MariaDB bertambah, tetapi kelompok yang juga memerlukan acceptance browser/SOP belum otomatis selesai.

## Berkas perubahan

- [Runner MariaDB](../scripts/test-mariadb.php): provisioning sementara, kredensial di memori, eksekusi suite dan cleanup.
- [Guard trial](../app/Engineering/TrialDatabase.php): identitas instance aktual serta penolakan yang tidak membocorkan rahasia.
- [Tes guard](../tests/Unit/TrialDatabaseIsolationTest.php) dan [tes engine](../tests/Feature/Engineering/MariaDbRuntimeTest.php).
- [Quality gate](../scripts/verify.sh): tahap database memakai runner terisolasi.
- [ADR-029](decisions/ADR-029-isolated-mariadb-acceptance.md), [artefak hasil](bootstrap/mariadb-acceptance.json), README, strategi tes, panduan trial, changelog, validasi, progres, scope dan checklist diperbarui. Kontrak 133 operasi tetap; tidak ada migrasi atau perubahan API/UI.

Baca [Browser Automation](BROWSER-AUTOMATION.md) untuk acceptance browser, setup MCP terisolasi, fixture dan bukti pengujian aktual.
