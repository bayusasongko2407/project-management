# Laporan pengembangan persetujuan RAB

Rilis source **2026.12.14-rab1**, 14 Desember 2026. Cakupan independen dari pilihan basis Actual Cost yang masih bertentangan: persetujuan RAB Manager, snapshot/revisi dan cap rollup tahunan sesuai D11/D15. [ADR-031](decisions/ADR-031-rab-approval-and-annual-cap.md).

## Checklist fitur

- [x] Antrean persetujuan Manager setelah rekomendasi Analyst, terpisah dari antrean review.
- [x] Keputusan approve/return/reject, alasan return/reject, versi terkini, latest revision, transaksi dan idempotensi.
- [x] Larangan self-approval pengaju/pembuat draf, termasuk multi-role; Manager pengganti/setara dan penolakan bypass Administrator. RAB lama tanpa pembuat terlacak harus dikembalikan untuk draf revisi sebelum approval.
- [x] Snapshot immutable isi RAB/alokasi per tahun, pelaku/waktu, cap/versi dan SHA-256; baca bukti dengan scope proyek dan penolakan integritas tidak sesuai.
- [x] Draf revisi dari versi approved/returned/rejected, ID budget line stabil, snapshot sebelumnya tetap dan alokasi lama tetap aktif sampai pengganti disetujui.
- [x] Cap tahunan configurable dengan versi/alasan dan riwayat; tidak dapat turun di bawah approved rollup; cap kosong menolak approval.
- [x] Rollup latest approved per proyek/tahun, pemisahan draf/approved/cap/sisa cap; penggantian revisi tidak menjumlahkan versi lama dan baru.
- [x] Lock funding year bersama untuk cap/approval dan rollback lintas tahun; uji dua proses sungguhan.
- [x] Notifikasi keputusan ke Leader dan audit bisnis approval; riwayat khusus perubahan cap.
- [x] UI Manager/proyek/tahunan, petunjuk skema lama, kontrak API, migration source dan skrip provision diperbarui.
- [ ] DoA berbatas waktu; pekerjaan ini mendukung jalur Manager lain yang sudah berwenang.
- [ ] Acceptance browser desktop/ponsel/keyboard dan PHP-FPM.
- [ ] Migrasi database trial/shared oleh operator atas instruksi pengguna; tidak dilakukan pada sesi ini.

## API baru

| Endpoint | Akses/perilaku |
| --- | --- |
| GET /api/v1/budget-approvals | Manager dengan budget.approve; scope proyek, latest pending_approval, pengaju/pembuat sendiri tidak masuk antrean |
| POST /api/v1/budgets/{id}/decision | Manager approve/return/reject, version, note; idempotency wajib |
| GET /api/v1/budgets/{id}/approval-snapshot | Pembaca anggaran dalam scope internal proyek; hash diverifikasi; bukti legacy tidak dipalsukan |
| PATCH /api/v1/annual-budgets/{id}/cap | Manager annual_budget.manage; version, cap_amount dan reason; idempotency wajib |
| GET /api/v1/annual-budgets/{id}/cap-history | Manager/Analyst yang dapat membaca anggaran tahunan |

API lama mempertahankan field sebelumnya. Metadata opsional mencakup approved_by/at/hash/created_by, approval_available dan rekap approved/cap. Revisions kini juga menerima latest approved/rejected sebagai sumber draf. Jumlah kontrak: 138 operasi. Tidak ada perubahan API actual cost.

## Berkas utama

- [BudgetApproval](../app/Engineering/BudgetApproval.php), [controller](../app/Http/Controllers/Api/V1/BudgetApprovalController.php), [Form Request keputusan](../app/Http/Requests/Engineering/DecideBudget.php), [Form Request cap](../app/Http/Requests/Engineering/UpdateAnnualCap.php).
- [Migration](../database/migrations/2026_12_14_180000_add_engineering_budget_approval.php), [rute](../routes/engineering-api.php), [kontrak](api/openapi-implemented-draft.json).
- [Draft controller](../app/Http/Controllers/Api/V1/BudgetDraftController.php), [review controller](../app/Http/Controllers/Api/V1/BudgetReviewController.php), [review domain](../app/Engineering/BudgetReview.php), [notifikasi](../app/Engineering/BudgetNotifications.php), [audit](../app/Http/Controllers/Api/V1/BusinessAuditController.php).
- [Panel RAB dan tahun pendanaan](../resources/js/components/engineering/project-budget.tsx), [workspace](../resources/js/pages/engineering/index.tsx), [notifikasi UI](../resources/js/components/engineering/task-notifications.tsx), [tautan peran](../resources/js/components/engineering/workspace/role-actions.tsx), [guard URL](../app/Http/Controllers/EngineeringWorkspaceController.php).
- [Tes fitur](../tests/Feature/Engineering/BudgetApprovalTest.php), [tes migrasi/konkurensi](../tests/Feature/Engineering/BudgetCapConcurrencyTest.php), [worker fixture](../tests/Support/budget-approval-worker.php), [provision](../scripts/provision-dev.sh), [versi](../config/engineering.php).

## Pemeriksaan

Hasil akhir: **148 tes / 2.337 assertion PASS** pada MariaDB 10.11.10 privat, 132,921 detik. Build **3,39 detik**, TypeScript, format/lint **97 berkas**, **16 URL/React SSR checks**, PHP lint **16 berkas berubah**, Pint **15 berkas relevan**, serta sintaks provision PASS. Kontrak **138 operasi / 1.303 referensi PASS**. [Artefak hasil](bootstrap/rab-approval-acceptance.json), [progres](DEVELOPMENT_PROGRESS.md). Bukti terarah yang sudah dijalankan: backend awal 9 tes/248 assertion PASS dan concurrency/migration 2 tes/11 assertion PASS pada MariaDB privat 10.11.10. Tes baru lanjutan ikut suite akhir. UI gate mencakup build, TypeScript, format/lint 97 berkas dan 16 URL/React SSR checks; SSR bukan uji browser.

Perintah suite: `/www/server/php/83/bin/php scripts/test-mariadb.php`, menggunakan database/user engineering_test pada instance socket privat, bootstrap/guard asli dan tanpa adaptor SQLite. Perintah frontend: `PHP_BIN=/www/server/php/83/bin/php bash scripts/check-ui.sh`. Tidak menjalankan verify.sh keseluruhan atau install dependency baru.

## Dampak trial dan batas pekerjaan

Pemeriksaan baca-saja pada trial menunjukkan skema approval belum diterapkan; 6 akun, 1 proyek, 1 permintaan dan 30 migration tetap. Source menyediakan fallback untuk pembacaan lama dan pesan kebutuhan migrasi, bukan mencoba menerapkan migration melalui request web. Versi footer source terbaru rab1 hanya mengidentifikasi source, bukan bukti migration sudah diterapkan.

Setelah backup dan instruksi penerapan migration diberikan, operator dapat memakai alur provision root yang sudah ada. Script tersebut menampilkan kesiapan skema dan petunjuk menetapkan cap. Script tidak dijalankan pada database trial pada pekerjaan ini. Tidak ada cap default atau data persetujuan yang ditanam.

Langkah trial fitur setelah skema tersedia: Manager menetapkan cap → Leader menyusun/mengajukan RAB per tahun → Analyst merekomendasikan → Manager lain dari pengaju memberi keputusan → periksa snapshot/hash dan rollup → Leader membuat draf revisi → ulangi review/approval dan pastikan rollup menggantikan alokasi lama.

Persetujuan SPP/PO, DoA, ledger actual, Non-PO, partial/conditional BAST dan monitoring departemen belum ditambahkan pada pekerjaan ini. Pilihan Finance/accrual versus PO langsung belum diputuskan ulang oleh agen. Workflow produksi tetap diblokir; capaian source tidak dianggap acceptance seluruh aplikasi.

Progres setelah source rab1: **23/44 kelompok (52,3%)**, bertambah satu kelompok persetujuan/snapshot/revisi P4. Kelompok acceptance/rekonsiliasi finansial tetap terbuka.

[Inventaris lengkap 40 berkas perubahan](RAB_APPROVAL_CHANGED_FILES.md). Manifest source diperbarui dan checksum diverifikasi; lockfile dan environment dipertahankan.
