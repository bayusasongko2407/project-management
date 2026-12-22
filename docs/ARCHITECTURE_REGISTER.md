# Register arsitektur dan dependensi

> D30 menetapkan scope aplikasi internal Engineering dan mengecualikan akun/role Client. Catatan delapan role atau grant Client di register historis tidak menjadi target aktif; source dan seed belum disesuaikan.

D19 disahkan pengguna 14 Desember 2026: Laravel 13 beserta dependensi teruji saat ini. Setiap penambahan kebutuhan/dependensi baru wajib menambahkan entri di register ini dengan alasan, versi, dampak, ADR dan bukti pengujian. Register tidak menggantikan lockfile atau pemeriksaan keamanan/kompatibilitas.

## Baseline disahkan

Tanggal 14 Desember 2026. Tidak ada dependency yang ditambah/diubah oleh pencatatan ini. Versi berikut dibaca langsung dari lockfile; bukan hasil pencarian versi terbaru.

| Paket | Versi terkunci |
| --- | --- |
| inertiajs/inertia-laravel | v3.8.0 |
| laravel/fortify | v1.45.0 |
| laravel/framework | v13.46.0 |
| laravel/sanctum | v4.5.0 |
| spatie/laravel-permission | 7.4.2 |
| react | 19.3.1 |
| @inertiajs/react | 3.11.0 |
| vite | 8.3.8001 |
| typescript | 5.9.3 |

Bukti baseline: suite MariaDB 138 tes/2.187 assertion dan gate frontend ux1 sebelumnya. Pengesahan stack tidak berarti audit kerentanan atau semua acceptance sudah selesai.

- composer.lock SHA-256: `c233c035d34f3937bafe5bd0a7b811d3bdd214b6b2332bf56bd75ea998aeb1b2`
- package-lock.json SHA-256: `b1fe92f24e956bedfcb032ecc193bbe113844f9b83e8c44b29624a01e0550a0c`

## 2026-12-17 · Cleanup dependensi frontend

Lima paket Radix langsung dan satu dependensi transitif dihapus setelah konsumen terakhirnya terverifikasi tidak terjangkau. Versi paket lain dan `composer.lock` tetap sama. SHA-256 `package-lock.json` saat ini adalah `731550309134687d97fdc2c5be1551402edb3ec0e88e7299e2a78c60d836adcb`. Build browser/SSR, pemeriksaan peer lockfile, dan inventaris npm lulus. Instalasi bersih offline dan audit registry masih terbuka. [Rincian](REPOSITORY_CLEANUP.md).

## Kebutuhan arsitektur yang disahkan, belum diimplementasikan

Tanpa role/posting Finance; Cost Control = Engineering Analyst. DoA, biaya berbasis PO tanpa double counting, exposure SPP dan Non-PO, hybrid annual budget, partial/conditional BAST/NCR/retensi serta grant departemen read-only mengikuti ADR-030. Tidak ada paket tambahan yang diasumsikan perlu sebelum desain dan dependency gate.

## Format entri berikutnya

Tanggal; kebutuhan/paket; keputusan pengguna/ADR; versi dan perubahan lockfile; alasan; alternatif; dampak keamanan/kompatibilitas; tes yang benar-benar dijalankan; status penerapan.

## 2026-12-14 · Persetujuan RAB dan cap tahunan

Kebutuhan D11/D15/D12 diterapkan pada source melalui [ADR-031](decisions/ADR-031-rab-approval-and-annual-cap.md): otoritas Manager, snapshot immutable/hash, revisi, proyeksi approved per tahun dan locking cap lintas proyek. Menggunakan Laravel/Brick Math/React yang sudah terkunci, tanpa dependency baru. Migration hanya diuji pada instance MariaDB privat; DoA dan actual ledger tetap pekerjaan terpisah. [Laporan validasi](RAB_APPROVAL_IMPLEMENTATION.md).

## 2026-12-14 · Koordinasi lintas akun

[ADR-032](decisions/ADR-032-shared-workspace-handoff.md) menerapkan penanda satu penulis, checkpoint hash/ringkasan, handoff dan lampiran snapshot privat. Python 3.9+ standard library pada server Linux, tanpa paket baru/perubahan lockfile. Tidak menyinkronkan sesi GPT secara langsung. [Laporan dan tes](WORKSPACE_HANDOFF_IMPLEMENTATION.md).

## DoA RAB · D15 / ADR-033

Tambahan kebutuhan: delegasi persetujuan RAB antar existing Manager berbatas proyek dan periode UTC, revoke/version, snapshot penggunaan, audit/notifikasi. Tiga tabel baru melalui migration 2026_12_14_190000; DATETIME untuk periode pasca-2038. Mutex akun peserta terurut menjaga FK dan serialisasi revoke/keputusan. Tidak ada dependency/lockfile baru; Laravel/React yang sudah teruji tetap dipakai.

[Laporan dan bukti](DOA_RAB_IMPLEMENTATION.md).

## D09–D17 · cost1 / ADR-034

Tambahan kebutuhan: approval isi SPP, versi biaya PO beserta bukti, delta ledger, partial cancellation dan rekonsiliasi pemenuhan. Lima tabel melalui migration 2026_12_14_200000 dan state finansial pada PO; tanpa backfill approved/actual. Gunakan Brick Math, Laravel transaction/idempotency, private storage dan React primitives existing. Tambahan permission po.approve/costs.view, tetap delapan role. Tidak ada dependency atau perubahan lockfile. [Desain](decisions/ADR-034-po-cost-ledger-and-reconciliation.md).

## Nilai aset proyek · D07/D09/D16 / ADR-035

Source asset2 menambah atribusi actual PO pada aset, cost_version, empat tabel alokasi/event/verifikasi/perubahan sumber, permission assets.allocate/assets.costs.view serta rekonsiliasi berbasis event/hash PO. Tidak menambah actual, Finance, kapitalisasi atau dependency; Brick Math/Laravel/React existing dipakai. [Desain](decisions/ADR-035-asset-po-value-allocation.md). Migrasi/seeder trial belum dijalankan.

## 2026-12-15 · Skill teknis AI lokal

Atas instruksi pengguna, empat skill teknis dipelihara di docs/skills/ dan dirutekan melalui [indeks root](../SKILL.md), AGENTS.md, README serta panduan sesi. Lokasi .agents/ pada sesi ini hanya baca; specification asli tetap utuh. Tidak ada dependency/runtime/lockfile baru atau perubahan arsitektur aplikasi. Boost, Context7 dan Playwright tetap rekomendasi alat opsional, bukan instalasi atau klaim tersedia. Validasi terbatas frontmatter, referensi lokal, routing dokumen dan checksum; tes aplikasi/browser tidak diulang untuk perubahan dokumentasi ini.

## 2026-12-15 · Penyiapan MCP Codex CLI

[Runbook](CODEX_MCP_SETUP.md) dan template konfigurasi proyek disiapkan untuk Context7 HTTP OAuth, Playwright stdio headless/isolated kandidat 0.0.87, serta Boost kandidat 2.11.1 dev-only yang tetap disabled. Boost memakai allowlist dokumentasi awal untuk menjaga data trial. Tidak ada ADR aplikasi baru atau dependency/lockfile/config efektif berubah: .codex hanya baca dan metadata Composer terhalang DNS. Resolver, audit, handshake serta browser masih terbuka; template adalah artefak setup, bukan penerapan.

## 15 Desember 2026 · handover1 / PDF BAST

Kebutuhan runtime baru pada source: wkhtmltopdf **0.12.6.1 (patched qt)**, binary existing `/usr/local/bin/wkhtmltopdf`, dipanggil melalui Symfony Process yang sudah terkunci. Renderer tersedia dan menghasilkan PDF nyata dalam tes CLI; pengujian pembacaan memakai pdftotext existing. Tidak mengubah Composer/npm manifest atau lockfile dan tidak memasang paket. HTML di-escape, JavaScript/akses file lokal/gambar/link eksternal dinonaktifkan, input stdin/output stdout, timeout25 detik dan batas20MiB. [ADR-036](decisions/ADR-036-final-bast-and-closeout.md).

Operator harus menyediakan binary lokal tepercaya pada host target dan menguji sebagai user PHP-FPM; path melalui config engineering.bast_pdf_binary. Paket sistem legacy ini belum diaudit kerentanan pada sesi ini. Proses tanpa dependensi jaringan; isolasi OS dan lifecycle patch runtime tetap tanggung jawab deployment. Kegagalan renderer menghasilkan503 dan rollback source, tanpa PDF palsu. Retensi aplikasi bukan WORM/backup; bukti penyimpanan/pemulihan di luar server tetap gate operasional.
