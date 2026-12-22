# Laporan progres 24–25 · biaya PO

Rilis source **2026.12.14-cost1**, 14 Desember 2026. Pengembangan mengikuti skill engineering-cost-control, approval, RBAC/security, API-development, UI-design dan testing pada specification/.agents/skills/. Keputusan final ADR-030 mengungguli baseline skill lama tanpa persetujuan SPP/PO. [ADR-034](decisions/ADR-034-po-cost-ledger-and-reconciliation.md), [inventaris perubahan](PO_COST_CHANGED_FILES.md).

## Checklist progres 24 — ledger, revisi dan pembatalan

- [x] Persetujuan isi SPP oleh Manager berbeda dari pembuat/pengoreksi, dengan snapshot/hash; isi yang berubah memerlukan persetujuan ulang sebelum biaya PO disetujui.
- [x] Analyst mengajukan versi biaya beserta bukti resmi privat; Manager berbeda dari pembuat PO/pengaju memberi keputusan.
- [x] Net/diskon/tambahan/PPN nonkredit, kurs per versi approved, Half-Up dan tahun terbit PO dihitung dengan desimal server.
- [x] Ledger delta append-only: approval 120, revisi 130 menghasilkan delta 120 dan 10; pending/reject tidak mengubah saldo aktif.
- [x] Overbudget soft warning, audit dan notifikasi Manager/Analyst; tidak menaikkan RAB/cap otomatis.
- [x] Pembatalan penuh/parsial berversi dengan alasan/bukti; actual bagian diterima dipertahankan proporsional, sisa direversal atomik, kebutuhan SPP dibuka kembali.
- [x] Rollback error/idempotensi/versi, self-approval multi-role, pemindaian/storage privat dan scope bukti bersama.

## Checklist progres 25 — realisasi dan sisa biaya

- [x] Rekap per proyek/tahun: RAB approved, actual PO, available=B−A, exposure SPP dan proyeksi tanpa double deduction commitment.
- [x] Estimasi tidak lengkap diberi status unknown dan forecast null; kebutuhan yang sudah dicakup PO approved tidak dihitung dua kali.
- [x] Penerimaan/retur terverifikasi mengubah kuantitas dan nilai informatif belum diterima tanpa posting actual tambahan.
- [x] Pending receipt/return memblokir pembatalan; PO batal menolak penerimaan baru, tetapi retur sah tetap tersedia.
- [x] Rekonsiliasi ledger versus snapshot/hash versi approved/cancel; selisih dan ledger yang hilang terdeteksi.
- [x] NCR kritis pada proyek terkait menahan persetujuan biaya seluruh PO sampai resolved; riwayat actual lama tetap utuh.
- [x] Leader membaca hanya proyek yang dipimpin; Client/Member/Administrator sistem/EA tidak mendapat akses biaya baru.

## Lokasi UI dan kontrak

Manager membuka proyek → Material → SPP → Setujui isi SPP. Analyst membuka PO → Ajukan biaya/revisi, mengisi seluruh komponen alokasi dan bukti. Manager membuka PO yang sama untuk meninjau rincian/bukti, approve/reject atau membatalkan sisa. Riwayat biaya memuat alasan, aktor, versi, bukti dan SHA-256. Proyek → RAB menyediakan **Realisasi dan sisa biaya**, filter tahun serta ledger paginated.

| Endpoint baru | Tujuan |
| --- | --- |
| POST /api/v1/spp/{id}/approve | Persetujuan hash isi SPP |
| POST /api/v1/purchase-orders/{id}/cost-revisions | Usulan biaya/revisi dengan multipart terms/file |
| POST /api/v1/purchase-orders/{id}/cost-decision | Keputusan Manager |
| POST /api/v1/purchase-orders/{id}/cancel | Pembatalan sisa dengan bukti |
| GET /api/v1/purchase-orders/{id}/cost-history | Event/snapshot biaya paginated |
| GET /api/v1/projects/{id}/cost-summary?year=YYYY | Rekap dan rekonsiliasi current |
| GET /api/v1/projects/{id}/cost-entries?year=YYYY | Delta ledger proyek/tahun paginated |

[OpenAPI sumber](api/openapi-implemented-draft.json) memiliki **150 operasi / 1.419 referensi lokal**. Field baru kompatibel: header PO costs_available/financial_version/cancelled/cost_revisions, allocation_id, serta cost_approval pada detail SPP. API lama tetap dapat mencatat fakta operasional; pencatatan tersebut tidak otomatis mengakui biaya atau mengesahkan SPP.

## Validasi aktual

- Suite penuh akhir **175 tes / 2.663 assertion PASS**, MariaDB **10.11.10** terisolasi, **169,840 detik**. Ini hasil setelah perbaikan guard deadlock, fixture rate limit dan validasi payload malformed. [Artefak hasil](bootstrap/po-cost-acceptance.json).

- Tes terarah awal **12 tes / 192 assertion PASS**, MariaDB native terisolasi. Mencakup D09/D10/D13/D15/D16/D17 serta AC13–AC16; fixture diberi label.
- Suite penuh pertama **174 tes / 2.647 assertion PASS**, 183,556 detik, sebelum perluasan race guard/notifikasi dan perbaikan respons deadlock.
- Suite sebelum tambahan guard PO lama **174 tes / 2.651 assertion PASS**, 180,434 detik, setelah perbaikan deadlock dan fixture limiter.
- Race guard/notifikasi overbudget terakhir **1 tes / 14 assertion PASS**, 3,401 detik: dua Manager memegang mutex akun dan memutuskan versi yang sama; satu sukses, satu 409, satu delta dan satu replay record tersimpan. Tidak ada respons sukses parsial.
- UI: build **3,34 detik**, TypeScript, format/lint **100 berkas** tanpa warning/error PASS. **20 URL/React SSR checks PASS** setelah tambahan empat pemeriksaan otoritas/tampilan biaya; bukan acceptance browser.
- **15 tes helper sesi PASS**, fixture filesystem terisolasi, 2,734 detik. Tidak ditambahkan ke hitungan PHPUnit.
- PHP lint **20 berkas** dan Pint **18 berkas terkait**, sintaks provision/verify, tautan dokumen, kontrak dan checksum diperiksa saat finalisasi.

Kegagalan pengujian awal: query notifikasi mengacu project_id yang tidak ada pada alias proyek; diperbaiki. Fixture receipt awal mengirim field retur kosong yang dilarang kontrak; diperbaiki. Race domain awal lulus, tetapi perluasan ke guard akun dan notifikasi menemukan nested DeadlockException yang masih menjadi 500. Guard kini menangani deadlock/lock-timeout sebagai rollback penuh + 409. Satu uji ulang sempat gagal karena import DB pada tes belum ditambahkan; diperbaiki. Suite berikutnya menemukan fixture validasi melewati enam unggahan/menit (429); fixture kini menguji 429 lalu memajukan waktu 61 detik sebelum menguji konflik revisi, tanpa melonggarkan limiter aplikasi. Hasil gagal tidak dihitung sebagai acceptance lulus.

Perintah: `php scripts/test-mariadb.php`, `PHP_BIN=/www/server/php/83/bin/php bash scripts/check-ui.sh`, `node scripts/test-workspace-ui.mjs`, Python unittest helper sesi. Full verify.sh, install/audit dependency tidak dijalankan ulang; tidak ada dependency baru.

## Data trial dan batas scope

Pemeriksaan baca-saja trial: **6 akun, 1 proyek, 1 permintaan, 30 migration**; readiness ledger false. Tidak menjalankan migrasi/reset/seed trial, tidak mengubah environment/lockfile/private storage existing. Migrasi hanya diuji pada instance MariaDB privat yang dibersihkan setelah selesai. Skrip provision hanya ditambah pesan readiness; tidak dijalankan pada trial.

Fitur biaya belum dapat dicoba pada database trial sampai operator menerapkan schema dan permission melalui prosedur yang diizinkan. Browser desktop/ponsel/keyboard dan PHP-FPM **NOT RUN** pada tahap ini. Rilis tetap dibatasi local/testing; produksi tidak diaktifkan.

Revisi mencakup komponen nilai/kurs pada alokasi yang sama. Perubahan kuantitas/komposisi memakai pembatalan sisa dan dokumen pengganti; tidak menimpa dokumen awal. Pembatalan mempertahankan bagian net diterima pada saat batal. Retur sesudahnya tetap tidak mengurangi actual secara otomatis. Scope NCR dipilih konservatif per proyek karena relasi temuan-ke-alokasi belum tersedia. Rekap merupakan keadaan current, bukan laporan historis as-of. DoA PO, Non-PO, alokasi/verifikasi nilai aset, BAST final/retensi, dashboard finansial tahunan dan acceptance produksi masih tersisa. Keputusan final tanpa Finance/actual berbasis PO tidak ditanyakan ulang.

Progres source menjadi **25/44 (56,8%)** setelah hasil akhir lulus: dua kelompok P6 ditutup; kelompok acceptance/konkurensi P6 menyeluruh tetap terbuka. Angka ini bukan klaim aplikasi siap produksi.

Catatan kompatibilitas: PO operasional lama yang sudah memiliki net penerimaan tetapi belum disetujui biayanya wajib mendapat approval biaya sebelum pembatalan sisa. Guard ini mencegah PO menjadi terminal dengan nilai bagian diterima yang belum pernah diotorisasi. Kasus tersebut diuji dengan receipt → cancel ditolak → approve biaya → cancel parsial, tanpa mengubah data lama otomatis.
