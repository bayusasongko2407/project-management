# Laporan implementasi UI/UX Engiboard

> **Arsip historis, bukan acceptance terkini:** laporan ini merekam redesign ux1 pada 14 Desember 2026 dan menyebut route, komponen, serta checklist lama. Route `/engineering` dan banyak komponen yang dicatat telah dihapus atau digantikan. Gunakan [pedoman UI/UX aktif](DESIGN_SYSTEM.md), [cleanup repositori](REPOSITORY_CLEANUP.md), dan `resources/js` sekarang untuk kondisi aktual. Hasil tes di bawah berlaku hanya untuk tanggal/scope yang dicatat.

Pembaruan setelah pekerjaan UI/UX: suite source kini lulus **138 tes / 2.187 assertion pada MariaDB terisolasi**. Bukti berikut merekam hasil saat redesign; hasil database terbaru dan batas acceptance tertera pada [laporan MariaDB](MARIADB_ACCEPTANCE.md).

Rilis **2026.12.14-ux1**, 14 Desember 2026. Implementasi dilakukan setelah persetujuan pengguna atas cakupan [review UI/UX](UI_UX_REDESIGN_REVIEW.md). Source aktif tetap `/www/wwwroot/project-management`. Tidak ada migrasi, reset, seeding, atau perubahan akun/data pada database trial manual.

## Checklist pekerjaan source

- [x] Sidebar dikelompokkan menurut pekerjaan dan permission, dengan drawer ponsel serta indikator tujuan aktif.
- [x] URL daftar, detail proyek, bagian proyek, pencarian/filter/halaman; tautan langsung dilindungi autentikasi, permission dan scope server.
- [x] Pisahkan daftar proyek/permintaan dari detail dan formulir pembuatan. Tambahkan pencarian server serta filter status.
- [x] Header proyek memuat status, nama Leader/Client jika tersedia, tindakan berikutnya dan prasyarat. Bagian Ringkasan, Perencanaan, RAB, Material, Penyelesaian dan Dokumen hanya memuat panel aktif sesuai akses.
- [x] Penyimpanan memperbarui detail/versi dari server sambil mempertahankan konteks proyek. Respons usang setelah navigasi diabaikan pada penyimpanan utama.
- [x] WBS hierarkis dengan buka/tutup node dan tambah anak; mode daftar tetap tersedia. Form WBS/tugas/milestone dan editor RAB memakai dialog.
- [x] Pengguna dipisah menjadi daftar, pembuatan akun, pengaturan departemen dan dialog aksi. Alasan, password, audit serta persetujuan email yang sudah ada dipertahankan.
- [x] Komponen form bersama menyediakan ringkasan dan error per kolom bernama, fokus ke error serta penanda ARIA. Isian tidak dihapus ketika validasi gagal. Form inti melacak perubahan untuk konfirmasi navigasi; navigasi saat form sedang menyimpan ditahan.
- [x] Samakan tabel, kontrol, jarak, warna status, fokus, light/dark dan teks Bahasa Indonesia; pecah daftar/detail operasional SPP, PO, penerimaan, aset dan BAST.
- [x] Pilihan record operasional memakai query URL; inbox dipisah per kanal dan hanya kanal aktif dimuat.
- [x] Dashboard menyediakan tautan tindakan sesuai akses. Patch Pekerjaan Saya ditinjau dan diintegrasikan dengan antrean tugas nyata yang terlingkup, tanpa data contoh pada produk.
- [x] Otorisasi, kontrak API, regresi, skrip pemeriksaan, changelog, ADR, progres dan manifest diperbarui.
- [ ] Acceptance MariaDB, konkurensi database target dan PHP-FPM.
- [ ] Acceptance browser desktop/ponsel, keyboard, pembaca layar, kontras serta uji tugas pengguna lintas peran.

Checklist source tidak menyatakan seluruh aplikasi atau produksi telah selesai. Komponen operasional mengikuti pola bersama; beberapa formulir kompleks tetap memiliki tata letak khusus. File orkestrasi workspace masih besar dan dapat dipecah lebih lanjut jika kebutuhan berikutnya membenarkan perubahan.

## API dan otorisasi

Tambahan kompatibel: `GET /api/v1/my-tasks` serta opsi baca pada endpoint yang sudah ada. `q` pada proyek, permintaan dan pengguna dicocokkan sebagai teks literal dengan query terikat; wildcard `%`/`_` tidak memperlebar hasil. Filter diterapkan setelah scope. Pengguna tetap hanya Administrator.

`GET /projects/{id}/wbs?view=tree` memaginasi node akar berikut seluruh turunannya. Maksimum 1.000 node proyek pada mode tree; proyek lebih besar mendapat 422 dan petunjuk mode flat. Default API tetap flat. Metadata depth bersifat opsional. Nama Leader/Client ditambahkan secara opsional pada respons proyek tanpa alamat email.

Pekerjaan Saya: mode assigned memerlukan Member dan hanya tugas milik akun dengan keanggotaan proyek terkini. Mode team/review memerlukan Leader dan hanya proyek yang dipimpinnya; review mengecualikan laporan sendiri. Role gabungan Manager tidak memperluas antrean ini. Laporan/verifikasi tetap memakai API bisnis yang sudah ada; tidak ada endpoint mutasi baru.

Tidak ada perubahan permission, status bisnis atau skema. D11/D15/D16/D17 dan keputusan usulan/terbuka lain tetap dalam [register](DECISIONS.md). Persetujuan RAB, posting biaya dan BAST final produksi belum diaktifkan.

## Berkas utama

| Area | Berkas |
| --- | --- |
| Shell aktif | [`resources/js/pages/engineering/work.tsx`](../resources/js/pages/engineering/work.tsx), [`resources/js/components/engineering/core/work-shell.tsx`](../resources/js/components/engineering/core/work-shell.tsx), [`routes/engineering-web.php`](../routes/engineering-web.php) |
| Komponen aktif | [`resources/js/components/engineering/core/`](../resources/js/components/engineering/core/), [`resources/js/components/ui/`](../resources/js/components/ui/), [`resources/css/app.css`](../resources/css/app.css) |
| API dan kontrak | [`resources/js/api/engineering.ts`](../resources/js/api/engineering.ts), [`routes/engineering-core.php`](../routes/engineering-core.php), [`routes/engineering-web.php`](../routes/engineering-web.php) |
| Referensi implementasi ux1 | Nama file yang telah dihapus tetap tercatat pada [inventaris historis](UI_UX_CHANGED_FILES.md), bukan tautan source aktif. |
| Dokumentasi aktif | [design system](DESIGN_SYSTEM.md), [ADR-028 historis](decisions/ADR-028-workspace-ux-structure.md), dan [laporan cleanup](REPOSITORY_CLEANUP.md). |

Komponen operasional, pengaturan profil/keamanan/tampilan, primitive dialog/sheet dan bootstrap juga diperbarui untuk pola form, pemilihan record, lokalisasi dan pemeriksaan yang sama. Daftar berkas lengkap pada [inventaris perubahan](UI_UX_CHANGED_FILES.md).

## Pemeriksaan yang benar-benar dijalankan

| Pemeriksaan | Hasil dan batas bukti |
| --- | --- |
| PHPUnit suite penuh | **PASS 131 tes / 2.167 assertion**, SQLite in-memory, 90,582 detik. Bootstrap trait sementara di `/tmp` mengadaptasi pengujian; guard MariaDB di source tetap. Tidak menyentuh engineering_test. |
| Tes fitur baru | **PASS 5 tes / 50 assertion** pada pengulangan akhir setelah perapian format PHP. Mencakup URL/IDOR, role negatif, filter literal/terlingkup, paginasi tree/default flat, dan antrean multi-role/keanggotaan/self-review. Termasuk dalam suite penuh. |
| UI gate `PHP_BIN=/www/server/php/83/bin/php bash scripts/check-ui.sh` | **PASS** build produksi (2,77 detik), `tsc --noEmit`, format/lint **97 berkas**, dan **16 pemeriksaan URL/React SSR** memakai fixture berlabel. SSR bukan E2E browser. |
| PHP lint | **PASS 220 berkas** pada app/config/routes/tests/scripts/migrasi yang tersedia; tidak menjalankan migrasi. Pint pada PHP yang diubah lulus. |
| Kontrak | **PASS 133 operasi / 1.256 referensi**, dibandingkan dengan `artisan route:list --json`. |
| MariaDB/PHP-FPM | **NOT RUN** pada perubahan ini. Sandbox tidak menyediakan akses runtime database/web target yang diperlukan. SQLite tidak membuktikan locking/konkurensi MariaDB. |
| Browser nyata | **BLOCKED**. Probe Chromium headless gagal mulai dengan `setsockopt: Operation not permitted`/SIGTRAP. Tidak ada klaim screenshot, uji keyboard, mobile atau browser publik lulus. |

Perintah suite: `APP_ENV=testing APP_URL=http://localhost SANCTUM_STATEFUL_DOMAINS=localhost,127.0.0.1 SESSION_DOMAIN= SESSION_SECURE_COOKIE=false DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL='' /www/server/php/83/bin/php vendor/bin/phpunit --bootstrap=/tmp/eng-one-workspace-test-bootstrap.php`. Adaptor sementara bukan jalur acceptance MariaDB dan tidak disalin menjadi pengabaian guard source.

Build mempertahankan aset ber-hash terdahulu agar tab trial yang sudah terbuka masih dapat mengambil chunk lama. Tidak ada dependency baru, perubahan lockfile atau kredensial. Manifest 553 berkas source diperbarui dan `sha256sum --check --quiet SOURCE_MANIFEST.sha256` lulus. `check-ui.sh` dapat diulang tanpa migrasi, reset cache atau database. Quality gate lengkap `verify.sh` tetap membutuhkan database otomatis terpisah yang aman.

## Catatan acceptance historis

Checklist trial ux1 dihapus dari instruksi aktif karena route `/engineering` dan beberapa alur yang dicontohkan telah berubah atau bertentangan dengan keputusan aktif. Acceptance berikutnya harus dimulai dari `/work`, mengikuti `docs/DESIGN_SYSTEM.md`, scope/permission aktif, dan panduan modul terbaru. Status browser acceptance terkini dicatat pada `docs/SESSION_NOTES.md` dan `docs/DEVELOPMENT_PROGRESS.md`.

Estimasi roadmap tetap **22/44 kelompok (50%)**. Redesign menambah kualitas implementasi pada kelompok yang sudah ada; tidak menutup acceptance, SOP finansial/BAST, atau kelompok produksi melalui asumsi.
