# Engiboard

## Target terkini dan batas source

Acuan target adalah [register keputusan aktif](docs/DECISIONS.md), [ADR-041](docs/decisions/ADR-041-final-engineering-scope-and-roadmap.md) dan [roadmap v2](docs/ROADMAP_BASELINE.md). OPE dan Project independen. Client hanya OPE miliknya. BAST OPE hanya lihat/unggah Engineering berwenang. Budget allocation terpisah dari RAB. D39 memprioritaskan pencatatan mandiri PO/Receipt berbasis bukti. Sinkronisasi eksternal Deferred/Disabled.

Source legacy belum memenuhi seluruh target; [SOURCE_SCOPE](docs/SOURCE_SCOPE.md) memetakan gap, [overlay specification](docs/SPECIFICATION_OVERLAY.md) mengatur precedence. Koreksi dokumentasi tidak mengubah runtime, grant atau acceptance. Status trial dicatat per migrasi/tanggal pada handoff; bukan satu klaim seluruh schema sudah/belum diterapkan. [Register audit Markdown](docs/MARKDOWN_AUDIT_REGISTER.md).

Panduan penggunaan: **[Manual 8 peran dan 52 kasus operasional](docs/manual/README.md)** · [katalog kasus](docs/manual/KATALOG_KASUS.md) · [penanganan kendala](docs/manual/KENDALA.md).

Aplikasi Laravel/React dikembangkan dan dijalankan langsung dari /www/wwwroot/project-management. Direktori ini adalah satu workspace aktif.

## Struktur aplikasi

- app/, config/, database/, routes/ untuk backend Laravel.
- resources/js/ untuk frontend React.
- tests/ untuk pengujian.
- docs/ untuk kontrak, keputusan, roadmap, dan catatan pengembangan.
- public/ sebagai document root web.
- storage/ untuk data privat dan runtime.
- specification/ sebagai referensi spesifikasi asli.
- .archive/ sebagai cadangan privat sebelum penyatuan. dev adalah symlink ke root untuk kompatibilitas path lama.

## Trial manual

Konfigurasi privat .env menggunakan APP_ENV=local dan database engineering_test yang ditandai sebagai trial manual. Database, key, dan private storage yang sudah tersedia dipertahankan saat penyatuan. Pemeriksaan aplikasi menolak boot suite MySQL yang dapat mereset database trial.

URL trial saat ini adalah https://project.engiboard.web.id. Launcher tanpa argumen memakai APP_URL HTTPS yang tersimpan. Dari SSH sebagai pengguna aplikasi:

```bash
cd /www/wwwroot/project-management
PHP_BIN=/www/server/php/83/bin/php bash scripts/serve-dev.sh
```

Untuk menetapkan atau mengganti origin Cloudflare (hanya konfigurasi local, tanpa migrasi):

```bash
/www/server/php/83/bin/php scripts/configure-dev-tunnel.php https://project.engiboard.web.id
PHP_BIN=/www/server/php/83/bin/php bash scripts/serve-dev.sh /www/wwwroot/project-management https://project.engiboard.web.id
```

Administrator dapat melepas checkbox **Wajib verifikasi email** pada form Buat akun untuk menyetujui akses email akun baru tanpa tautan. Default tetap wajib dan pilihan dicatat pada audit akun. [Keputusan D23](docs/decisions/ADR-025-administrator-email-verification-choice.md).

Untuk akun yang sudah dibuat dan masih menunggu verifikasi, Administrator dapat memilih **Pengguna → Setujui akses email**, mengisi alasan dan password Administrator, lalu meminta pengguna login ulang. Pilihan ini tersedia untuk akun aktif lain yang belum terverifikasi dan tercatat pada audit akun. [Panduan](docs/DEV_TRIAL_SETUP.md).

Jika akun menunggu verifikasi email pada trial dengan mailer log, klik kirim ulang pada browser lalu jalankan `/www/server/php/83/bin/php scripts/trial-verification-link.php` melalui SSH. Buka URL yang dicetak pada browser dengan akun yang sama. Skrip memeriksa signature dan masa berlaku tanpa mengubah database.

Proses lama perlu dihentikan dari terminalnya dan dijalankan kembali dari root workspace agar memuat source aktif. Origin tunnel adalah http://127.0.0.1:20283. Browser digunakan dari laptop atau ponsel.

Untuk migrasi tambahan yang sudah diizinkan, lakukan backup terlebih dahulu lalu jalankan scripts/provision-dev.sh dari SSH. Skrip memeriksa target database sebelum migrasi dan seed role.

## Panduan AI dan skill

AI wajib membaca [AGENTS.md](AGENTS.md) dan [indeks skill aktif](SKILL.md) sebelum mengedit. Indeks memetakan empat skill teknis di docs/skills/ untuk Laravel–Inertia, React–TypeScript, MariaDB dan acceptance browser, serta skill domain asli di specification/.agents/skills/. Pilih panduan sesuai area perubahan; lokasi docs/skills/ ditemukan melalui tautan ini, bukan jaminan discovery otomatis. Keputusan aktif/ADR mengungguli baseline skill lama.

## Workspace OPE dan Project

Workspace aktif tersedia di `/work`. `/dashboard` mengarah ke sana. Halaman web lama di `/engineering` telah dihapus.

Source `2026.12.16-work` menyediakan workspace `/work`. Status verifikasi ada pada [catatan implementasi](docs/VIBE_IMPLEMENTATION.md). Langkah 3 setelah operator menyiapkan database trial kosong dijelaskan pada [instalasi awal aaPanel](docs/INITIAL_INSTALL.md).

## Pengembangan dan verifikasi

Peta direktori dan entry point tersedia di [struktur repositori](docs/REPOSITORY_STRUCTURE.md). [Laporan audit dan cleanup](docs/REPOSITORY_CLEANUP.md) mencatat hasil verifikasi dan pekerjaan yang masih terbuka.

`python3 scripts/update-source-manifest.py` memperbarui checksum source tanpa rahasia atau runtime.

scripts/bootstrap.sh memasang dependensi dari lockfile dan membangun aplikasi pada workspace ini. Skrip tidak membuat checkout lain. scripts/verify.sh menjalankan quality gate menggunakan database otomatis yang terpisah dari trial.

Baca docs/DEV_TRIAL_SETUP.md, docs/ROADMAP_CHECKLIST.md dan docs/DEVELOPMENT_PROGRESS.md. Pekerjaan Saya sudah diintegrasikan pada ux1 setelah peninjauan scope dan tes; docs/wip/PEKERJAAN_SAYA.patch merupakan riwayat dan jangan diterapkan ulang.

Database serta private storage tidak dimigrasikan atau direset saat penyatuan folder. Penggunaan source satu folder tidak menutup acceptance MariaDB/browser atau keputusan bisnis yang masih terbuka.

Jangan membagikan .env, .env.testing, storage privat, atau .archive. SOURCE_MANIFEST.sha256 mencakup source terpilih tanpa kredensial, cadangan, vendor, node_modules, atau runtime.

## Repositori GitHub

Gunakan [panduan penyiapan GitHub](docs/GITHUB_SETUP.md) untuk meninjau isi commit pertama dan menghubungkan workspace ke repositori Anda.

## Rilis source historis (roadmap v1, bukan acceptance target D41)

Bagian rilis ux1/rab1/doa1/cost1/asset2/handover1 berikut mempertahankan riwayat source dan batas tes pada tanggalnya. Nomor 24–30/44 adalah roadmap v1; progres terkini mengikuti v2 di atas. Fitur source Client Project/UAT/BAST dan PO/Receipt manual tidak menjadi izin operasional target. Kontrak implemented tetap mendeskripsikan source legacy.

## Dokumentasi UI/UX aktif

Panduan UI/UX aktif dan ringkasan stack tersedia di [design system](docs/DESIGN_SYSTEM.md). Route web `/engineering` dihapus 17 Desember 2026; workspace sekarang `/work`, dengan OPE/Project di `/work/ope` dan `/work/project`. Gunakan [laporan implementasi ux1](docs/UI_UX_IMPLEMENTATION_REPORT.md) sebagai sejarah pekerjaan, bukan inventory komponen atau acceptance terkini.

Pemeriksaan frontend sesuai permintaan dan gate aktif: `PHP_BIN=/www/server/php/83/bin/php bash scripts/check-ui.sh`. Build mempertahankan aset ber-hash lama untuk tab trial yang masih terbuka. Laporan sesi terbaru mencatat browser acceptance trial per peran belum dijalankan.

## Acceptance MariaDB tanpa mereset trial

Jalankan `/www/server/php/83/bin/php scripts/test-mariadb.php`. Runner memakai database/user/password engineering_test dari .env.testing pada instance native baru dengan socket privat dan jaringan dimatikan. Database trial di server utama dipertahankan; file environment tidak diubah. [Runbook, hasil dan batas acceptance](docs/MARIADB_ACCEPTANCE.md).

## Persetujuan RAB rab1

Source 2026.12.14-rab1 menambahkan persetujuan Manager setelah review Analyst, snapshot/hash, revisi approved dan cap rollup tahunan. [Laporan dan checklist](docs/RAB_APPROVAL_IMPLEMENTATION.md). Pada rilis rab1 migrasi trial belum diterapkan. Handoff mencatat migrasi RAB tunggal diterapkan 15 Desember 2026; itu tidak berarti seluruh schema/fitur trial siap. Status readiness per fitur harus dibaca pada catatan terbaru. Tidak ada persetujuan/cap yang dibuat otomatis.

## Melanjutkan dengan akun GPT lain

Gunakan workspace ini secara bergantian. Mulai dari [handoff terbaru](docs/SESSION_HANDOFF.md), [panduan koordinasi](docs/WORKSPACE_COLLABORATION.md) dan [prompt awal siap salin](docs/SESSION_START_PROMPT.md). Periksa `python3 scripts/workspace-session.py status` sebelum mengedit, lalu gunakan start/checkpoint/attach-snapshot/finish. Ringkasan serta progres disimpan pada workspace; snapshot Share/ekspor asli dilampirkan manual dan disimpan privat. Ini tidak menyinkronkan thread atau terminal antar akun secara langsung.

## DoA RAB doa1

Source **2026.12.14-doa1** menambahkan delegasi RAB antar Manager berbatas proyek/waktu, pencabutan, password, snapshot/audit serta notifikasi. [Laporan/checklist dan tes](docs/DOA_RAB_IMPLEMENTATION.md). Skema trial belum diterapkan; tombol DoA ditahan sampai skema tersedia. Tidak ada migrasi trial otomatis atau perluasan hak akses.

## Ledger PO cost1

Source **2026.12.14-cost1** menambahkan persetujuan isi SPP/biaya PO oleh Manager, revisi nilai/kurs, pembatalan sisa, ledger delta dan rekap realisasi/sisa biaya proyek. Actual hanya berasal dari PO approved; penerimaan/retur tidak menambah posting. [Laporan progres 24–25](docs/PO_COST_IMPLEMENTATION.md). Schema/permission trial belum diterapkan; tidak ada backfill approval/actual otomatis atau migrasi trial pada pekerjaan ini.

## Nilai aset asset2

Source **2026.12.14-asset2** menambahkan alokasi nilai aset dari actual PO approved yang direkonsiliasi, batas bersama seluruh aset, verifikasi nilai independen serta flag/histori perubahan sumber PO. Alokasi tidak menambah actual cost. [Laporan progres 26–27](docs/ASSET_COST_IMPLEMENTATION.md). Schema/permission trial belum diterapkan; data lama tidak dialokasikan/diverifikasi otomatis.

## MCP untuk Codex CLI

Baca [panduan setup dan status MCP](docs/CODEX_MCP_SETUP.md) sebelum memasang/menggunakan Boost, Context7 atau browser MCP. [Template konfigurasi proyek](docs/codex/engiboard-mcp.toml) adalah referensi registrasi. Playwright dan Chrome DevTools telah diregistrasikan global pada host ini. Periksa `codex mcp list` dan `/mcp`; jangan menganggap rekomendasi/template sebagai koneksi berhasil. Scope trial dan dependency gate tetap berlaku.

## BAST, penutupan dan KPI handover1

Source **2026.12.15-handover1** menambahkan BAST final dua jalur, arsip sepuluh tahun, penutupan D24 dengan kewajiban pascapenutupan dan KPI finansial terlingkup. [Laporan/checklist progres 28–30](docs/HANDOVER_IMPLEMENTATION.md). Runtime renderer memerlukan wkhtmltopdf lokal dan proc_open pada PHP-FPM. Schema/permission trial belum diterapkan; fitur baru menampilkan readiness sampai penerapan diizinkan. Tidak menjalankan provision/migrasi bersama secara otomatis.

### Browser automation

Gunakan [panduan Browser Automation](docs/BROWSER-AUTOMATION.md) untuk instalasi MCP, acceptance per role, diagnosis dan hasil verifikasi.
