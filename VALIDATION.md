# Verifikasi source Engiboard · 14 Desember 2026

> **SNAPSHOT VALIDASI HISTORIS 14–15 Desember 2026.** Versi rilis, jenis pemeriksaan, PASS/NOT RUN dan keterbatasan di setiap bagian berlaku pada pengujian bertanggal tersebut. Angka 27/44 dan 30/44 adalah roadmap v1. Ini bukan acceptance seluruh target D31–D41 atau hasil pengujian ulang saat koreksi dokumentasi 16 Desember. Lihat [roadmap v2](docs/ROADMAP_BASELINE.md) dan [QA audit dokumentasi](docs/MARKDOWN_AUDIT_QA.md).

## Gate source handover1 · 15 Desember 2026

Rilis **2026.12.15-handover1** menutup tiga kelompok source: final BAST dua jalur, arsip/penutupan D24, serta dashboard/KPI finansial per peran. [Laporan/checklist](docs/HANDOVER_IMPLEMENTATION.md), [inventaris](docs/HANDOVER_CHANGED_FILES.md), [ADR-036](docs/decisions/ADR-036-final-bast-and-closeout.md), [ADR-037](docs/decisions/ADR-037-role-financial-dashboard.md).

- BAST proyek penuh, Manager+Client menandatangani dan FA mengetahui bila relevan; Leader meninjau teknis. PDF kanonis/hash/consent/password dan bukti audit akun/waktu/IP/perangkat. Jalur unggah memerlukan EA bukan pengunggah, penerimaan Client dan acknowledgment FA. Arsip minimal 10 tahun, koreksi formal mempertahankan arsip lama.
- Leader mengajukan, Manager bukan pengaju memutuskan. Review Analyst/EA/FA tidak wajib. SPP/pengiriman/retur dan ledger/aset tidak boleh dikecualikan; minor sesuai batas14 hari, administrasi Procurement/dokumen/nilai aset dapat ditunda dengan alasan/PIC/tenggat/bukti dan tindak lanjut setelah closed. Tidak ada posting Finance/actual kedua.
- Suite penuh **203 tes / 3.210 assertion PASS**, MariaDB privat10.11.10, **260,087 detik**; termasuk konkurensi dua Manager, hash/PDF nyata/Unicode, scope/no-self, minor pascapenutupan, ledger/over-allocation dan notifikasi rilis ulang. Suite awal gagal dan diperbaiki; hanya hasil terbaru ini menjadi gate source.
- Build **3,35 detik**, TypeScript, format/lint **106 berkas**, **28 URL/ReactSSR checks** PASS. Kontrak **179 operasi/1.711 referensi** PASS. PHP lint/Pint39 berkas terkait dan sintaks provision/verify PASS. Helper sesi **15 tes PASS**. Tes BAST terarah terakhir setelah pengetatan flag UI/API: **12 tes / 263 assertion PASS**, 29,379 detik.
- Trial baca-saja: **6 akun,1 proyek,1 permintaan,30 migrasi**, readiness BAST/penutupan false. Tidak melakukan migration/reset/seed trial, perubahan environment/dependency/lockfile atau specification asli. Binary wkhtmltopdf existing dicatat sebagai kebutuhan runtime baru; belum diuji sebagai pengguna FPM.
- Browser nyata desktop/ponsel/keyboard, ClamD nyata, PHP-FPM, dependency audit dan full verify.sh **NOT RUN**. Tidak ada executable browser atau MCP aktif pada sesi ini. Snapshot asli belum tersedia dari terminal; checkpoint adalah ringkasan berlabel.

Roadmap **30/44 (68,2%)**; **14 kelompok** tersisa, termasuk acceptance/runtime dan kesiapan produksi. P8/P9 acceptance menyeluruh, trial schema, as-of historis, Non-PO, DoA PO, grant departemen dan konfigurasi operasional belum dianggap selesai. Keputusan D24 lengkap; D21 historis Client Request tetap usulan berbeda dari D21.1.


## Progres 26–27 selesai pada source · 14 Desember 2026

Rilis **2026.12.14-asset2** menutup dua kelompok P7: alokasi nilai aset dari sumber actual PO yang memenuhi syarat, lalu verifikasi nilai dan rekonsiliasi. Batas lintas seluruh aset per sumber, scope proyek, versi/source event, snapshot/hash/history, verifikasi independen, audit dan notifikasi tersedia. Revisi/cancel PO memberi flag tanpa mengubah nilai/verifikasi lama diam-diam. Alokasi bukan actual atau kapitalisasi/Finance tambahan. [Laporan/checklist](docs/ASSET_COST_IMPLEMENTATION.md), [inventaris](docs/ASSET_COST_CHANGED_FILES.md), [ADR-035](docs/decisions/ADR-035-asset-po-value-allocation.md).

- Suite penuh **186 tes / 2.913 assertion PASS**, MariaDB 10.11.10 privat, **203,158 detik**, bootstrap/guard asli. Sebelas tes baru (sepuluh fitur, satu race dua proses) mencakup source 120 diperebutkan dua alokasi 80, replay/rollback, batas/scope negatif, sumber stale, independensi dan rekonsiliasi revisi/cancel/ledger hilang.
- Build **3,63 detik**, TypeScript, format/lint **101 berkas**, **22 URL/React SSR checks** PASS. Kontrak **156 operasi / 1.478 referensi** PASS. PHP lint **15 berkas** / Pint **13 berkas terkait** dan sintaks provision/verify PASS. **15 tes helper sesi** terisolasi PASS.
- Trial baca-saja tetap **6 akun, 1 proyek, 1 permintaan, 30 migration**, readiness nilai aset false. Tidak menjalankan migration/reset/seed trial, mengganti environment/dependency/lockfile/private storage existing atau mengubah specification asli. Schema/permission baru menunggu penerapan yang diizinkan.
- Browser desktop/ponsel/keyboard dan PHP-FPM **NOT RUN**. Full verify.sh/dependency audit tidak diulang. Snapshot chat asli masih menunggu Share/ekspor manual; checkpoint merupakan ringkasan berlabel.

Roadmap source kini **27/44 (61,4%)**, bukan klaim kesiapan produksi. Verifikasi teknis, lampiran dan draf handover lama tetap; tidak mengaktifkan BAST final/penutupan atau kebijakan kapitalisasi melalui asumsi. Acceptance P7 menyeluruh, P8 BAST/penutupan, laporan historis as-of, Non-PO, DoA PO, dashboard finansial tahunan dan konfigurasi operasional tetap terbuka.

## Progres 24–25 selesai pada source · 14 Desember 2026

Rilis **2026.12.14-cost1** menyelesaikan dua kelompok P6: ledger delta PO beserta revisi nilai/kurs dan pembatalan sisa, lalu rekap realisasi/sisa biaya yang terhubung dengan penerimaan/retur. Persetujuan isi SPP dan biaya PO oleh Manager, guard no-self, bukti privat, snapshot/hash, overbudget audit/notifikasi dan blokir NCR kritis proyek turut tersedia. Tanpa role/posting Finance; receipt/return tidak mengakui actual tambahan. [Laporan/checklist](docs/PO_COST_IMPLEMENTATION.md), [inventaris](docs/PO_COST_CHANGED_FILES.md), [ADR-034](docs/decisions/ADR-034-po-cost-ledger-and-reconciliation.md).

- Suite penuh akhir **175 tes / 2.663 assertion PASS**, MariaDB 10.11.10 privat, 169,840 detik; bootstrap/guard asli. Race dua proses mencakup guard akun, overbudget/notifikasi dan korban deadlock yang rollback + 409, dengan satu delta/replay sukses. Kegagalan awal dan perbaikannya dicatat pada laporan.
- Build **3,34 detik**, TypeScript, format/lint **100 berkas**, **20 URL/React SSR checks** PASS. Kontrak **150 operasi / 1.419 referensi** PASS. PHP lint 20/Pint 18 berkas terkait dan sintaks provision/verify PASS; 15 tes helper sesi terisolasi PASS.
- Pemeriksaan baca-saja trial tetap **6 akun, 1 proyek, 1 permintaan, 30 migration**; schema ledger belum tersedia. Tidak ada migration/reset/seed trial, perubahan environment/dependency/lockfile atau aktivasi produksi.
- Browser desktop/ponsel/keyboard dan PHP-FPM **NOT RUN** pada sesi ini. Full verify.sh/audit dependency tidak diulang. Snapshot asli chat masih menunggu Share/ekspor manual; checkpoint merupakan ringkasan berlabel.

Progres roadmap **25/44 (56,8%)** mengukur source, bukan kesiapan produksi. Revisi komposisi/kuantitas menggunakan pembatalan sisa dan dokumen pengganti; laporan historis as-of, DoA PO, Non-PO, alokasi/verifikasi biaya aset, BAST final/retensi dan dashboard finansial tahunan masih terbuka. Kelompok acceptance P6 menyeluruh tetap terbuka. Keputusan Finance/actual PO sudah final dan tidak ditanyakan ulang.

## DoA RAB selesai pada source · 14 Desember 2026

Rilis **2026.12.14-doa1** menambahkan DoA RAB antar Manager yang sudah berwenang, dibatasi proyek/periode UTC, konfirmasi password, pencabutan berversi, snapshot penggunaan, audit dan notifikasi. Pengaju/pembuat serta pemberi DoA tidak boleh menyetujui proposal sendiri. Tidak menambah role atau permission; delegasi SPP/PO/BAST belum termasuk. [Laporan/checklist](docs/DOA_RAB_IMPLEMENTATION.md), [ADR-033](docs/decisions/ADR-033-rab-authority-delegation.md).

- Suite penuh **162 tes / 2.455 assertion PASS**, MariaDB 10.11.10 privat, 149,969 detik. Termasuk 13 tes fitur DoA dan race dua proses pencabutan melawan keputusan RAB; inversi kunci pada pengujian awal diperbaiki dengan urutan kunci akun peserta sebelum mutex aktor.
- Build **2,92 detik**, TypeScript, format/lint **98 berkas**, **16 URL/React SSR checks** PASS. Kontrak **143 operasi / 1.351 referensi** PASS; 15 tes helper sesi terisolasi PASS.
- Database trial tetap 6 akun, 1 proyek, 1 permintaan, 30 migration pada pemeriksaan baca-saja. Schema RAB/DoA belum diterapkan; aksi baru ditahan sampai tersedia. Tidak ada reset/seed/migration trial, perubahan environment/dependency/lockfile atau aktivasi produksi.
- Browser desktop/ponsel/keyboard dan PHP-FPM **belum dijalankan** untuk rilis ini. Snapshot percakapan asli masih perlu Share/ekspor manual; checkpoint berisi ringkasan berlabel.

Progres roadmap tetap **23/44 (52,3%)**: DoA RAB melengkapi kelompok persetujuan yang sudah dihitung. Berikutnya persetujuan SPP/PO serta rekonsiliasi actual berbasis PO sesuai keputusan final; tidak ada role/posting Finance. Rincian teknis yang belum diimplementasikan tetap terbuka pada checklist, bukan pengesahan ulang keputusan pengguna.

Koordinasi lintas akun: **15 tes Python helper PASS** pada fixture filesystem terisolasi; mencakup dua proses start bersamaan, private snapshot/checkpoint, manifest, path/input, kegagalan dan recovery. Smoke workspace serta sintaks verify.sh dan checksum diperiksa. Tidak menjalankan ulang tes Laravel/MariaDB/frontend karena tidak ada perubahan aplikasi. Snapshot asli chat masih menunggu Share/ekspor manual; ringkasan konteks tidak dianggap transkrip penuh. [Laporan](docs/WORKSPACE_HANDOFF_IMPLEMENTATION.md).

Terbaru **2026.12.14-rab1**: **PASS 148 tes / 2.337 assertion**, suite penuh MariaDB 10.11.10 privat, 132,921 detik, termasuk 10 tes baru (persetujuan/snapshot/revisi/cap, legacy/scope/self guards, migration backfill dan dua proses bersaing atas cap). PASS build 3,39 detik, TypeScript, lint/format 97 berkas, 16 URL/React SSR checks, PHP lint/Pint relevan dan sintaks provision. Kontrak PASS 138 operasi / 1.303 referensi. Migration shared/trial tidak dijalankan. Browser/ponsel/keyboard dan PHP-FPM NOT RUN pada pekerjaan ini. [Laporan](docs/RAB_APPROVAL_IMPLEMENTATION.md).

Acceptance MariaDB terbaru: **PASS 138 tes / 2.187 assertion** pada instance native **MariaDB 10.11.10** terpisah, 110,632 detik, memakai bootstrap/guard asli tanpa adaptor SQLite. Termasuk empat tes isolasi dan tiga tes engine (DECIMAL, rollback, constraint, row lock dua koneksi). Pint/PHP lint berkas berubah, sintaks verify.sh dan kontrak 133 operasi / 1.256 referensi PASS. Data trial dipertahankan; .env/.env.testing tidak diubah. Race bisnis spesifik, browser dan PHP-FPM tetap belum diacceptance. [Bukti/runbook](docs/MARIADB_ACCEPTANCE.md).

Rilis terbaru **2026.12.14-ux1**: PASS suite penuh **131 tes / 2.167 assertion** pada SQLite in-memory menggunakan adaptor trait sementara; guard MariaDB tetap. PASS UI gate (build 2,77 detik, TypeScript, format/lint 97 berkas, 16 pemeriksaan URL/React SSR), PHP lint 220 berkas dan Pint PHP terkait. PASS kontrak 133 operasi / 1.256 referensi. Tidak ada migrasi atau perubahan database trial. MariaDB/PHP-FPM NOT RUN; Chromium BLOCKED oleh sandbox (`setsockopt: Operation not permitted`), sehingga browser/ponsel/keyboard belum diacceptance. [Laporan lengkap](docs/UI_UX_IMPLEMENTATION_REPORT.md).

Terbaru ui8 (petunjuk prasyarat WBS): **13 tes terkait / 260 assertion lulus** pada SQLite terisolasi, termasuk tes baru alur survei → konfirmasi scope Client → WBS oleh Leader. TypeScript, format/lint 84 berkas frontend, build, PHP lint, Pint tes baru, dan kontrak 132 operasi / 1.246 referensi lulus. Tidak ada perubahan guard/API bisnis, migrasi, atau database trial. Suite penuh terakhir ui7 125 tes / 2.104 assertion tidak diulang untuk perubahan petunjuk visual ini. [Catatan progres](docs/DEVELOPMENT_PROGRESS.md).

Terbaru ui7 (persetujuan email akun lama): **125 tes / 2.104 assertion lulus** pada SQLite terisolasi, termasuk empat tes fitur baru / 56 assertion. Build, TypeScript, format/lint 84 berkas frontend, PHP lint, Pint berkas relevan, dan kontrak 132 operasi / 1.246 referensi lulus. Tidak ada migrasi atau perubahan database trial manual. Browser publik/MariaDB tetap belum diacceptance. [Catatan progres](docs/DEVELOPMENT_PROGRESS.md).

Terbaru ui6: regresi 429 konfirmasi password direproduksi sebelum perbaikan, lalu **121 tes / 2.048 assertion lulus** pada SQLite terisolasi. Tes terarah 7 tes / 114 assertion, PHP lint, Pint tes baru, dan kontrak 131 operasi / 1.236 referensi lulus. Route/config bootstrap menunjukkan penghitung terpisah. Tidak ada migrasi, perubahan cache bersama, vendor, environment, atau frontend. Acceptance browser publik/MariaDB tetap terbuka. [Catatan progres](docs/DEVELOPMENT_PROGRESS.md).

Terbaru rilis ui5 (pilihan verifikasi email akun baru): **116 tes / 1.944 assertion lulus** pada SQLite terisolasi, termasuk lima tes fitur baru / 50 assertion. TypeScript, format/lint 84 berkas frontend, PHP lint, Pint berkas relevan, build produksi, dan kontrak 131 operasi / 1.236 referensi lulus. Tidak ada migrasi atau perubahan database trial manual. Acceptance MariaDB/browser tetap terbuka. [Catatan progres](docs/DEVELOPMENT_PROGRESS.md).

Terbaru rilis trial ui4: **111 tes / 1.894 assertion lulus** pada SQLite terisolasi. Uji terarah 10 tes / 122 assertion, TypeScript, format/lint 84 berkas frontend, PHP lint berkas berubah, Pint tiga berkas baru, build produksi, dan kontrak 131 operasi / 1.236 referensi lulus. APP_DEBUG=true disetel hanya pada .env local manual trial sesuai permintaan pengguna. Proses origin --no-reload perlu restart melalui SSH; tidak ada migrasi/reset database. [Catatan progres](docs/DEVELOPMENT_PROGRESS.md).

Terbaru untuk ekstraksi tautan trial: **33 tes / 118 assertion** lulus pada SQLite terisolasi; Pint berkas berubah lulus. Helper diuji terhadap log nyata tanpa memaparkan signed URL. Frontend tidak berubah; verifikasi browser publik tetap menunggu pengguna. [Catatan progres](docs/DEVELOPMENT_PROGRESS.md).

Pemeriksaan verifikasi email ui3: 28 tes autentikasi / 110 assertion lulus pada SQLite terisolasi. Tes mencakup instruksi trial/SMTP dan alur tautan HTTPS bertanda tangan. Tidak ada pengiriman email eksternal atau perubahan database trial. Detail ada di [catatan progres](docs/DEVELOPMENT_PROGRESS.md).

Terbaru: rilis HTTPS/dashboard **2026.12.14-ui2** lulus **98 tes / 1.818 assertion** pada fixture SQLite terisolasi, TypeScript, lint/format 84 berkas frontend, build, kontrak 131 operasi / 1.236 referensi, PHP lint berkas berubah, shell syntax, dan fixture konfigurator/launcher. Guard MariaDB source dipertahankan. Restart origin nyata dan acceptance browser/MariaDB belum dilakukan. Lihat [catatan terbaru](docs/DEVELOPMENT_PROGRESS.md) dan [ADR-024](docs/decisions/ADR-024-loopback-tunnel-https.md).

Catatan penyatuan workspace sebelumnya:

Source aktif langsung di `/www/wwwroot/project-management`. Panduan menjalankan server ada di [README](README.md); riwayat pengembangan ada di [DEVELOPMENT_PROGRESS](docs/DEVELOPMENT_PROGRESS.md).

- Salinan source dan dependensi dibandingkan dengan runtime sebelumnya: tidak ada berkas berbeda/hilang sebelum regenerasi autoload dan build.
- `.env`, `.env.testing`, `composer.lock`, dan `package-lock.json` identik dengan runtime sebelumnya; kredensial tidak masuk manifest. Private storage dipertahankan. `dev` mengarah ke root.
- Composer validate strict dan platform requirements lulus. Autoload berhasil diregenerasi.
- PHP lint lulus pada 206 berkas; sintaks empat skrip shell lulus.
- TypeScript, format/lint 84 berkas frontend, dan build produksi lulus.
- Pemeriksaan kontrak lulus: 131 operasi route/method; 1.236 referensi lokal terselesaikan.
- Patch pekerjaan belum selesai lulus dry-run tanpa diterapkan.

Suite diuji dari source root dengan adaptor trait sementara di `/tmp` yang hanya mengizinkan SQLite `:memory:`. Trait source yang mensyaratkan MariaDB tidak diubah. Percobaan awal menghasilkan 91/94 tes lulus karena konfigurasi host trial tidak cocok dengan Referer localhost pada tiga tes sesi. Ketiganya lulus setelah host, domain sesi, dan Sanctum dibatasi ke localhost untuk fixture. **Pengulangan seluruh suite lulus: 94 tes, 1.801 assertion.**

Tidak ada migrasi/reset database trial. Acceptance MariaDB asli, browser, URL publik, dan restart proses server belum dijalankan pada tugas ini. Tidak ada klaim kesiapan produksi. Roadmap tetap 22/44 (50%); keputusan bisnis terbuka mengikuti [register keputusan](docs/DECISIONS.md).
