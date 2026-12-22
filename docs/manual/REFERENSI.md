# Rujukan dan pemeliharaan manual

[Indeks manual](README.md)

Baseline: source **2026.12.15-handover1**, 15 Desember 2026. D30/D31 menetapkan Project internal Engineering dan Client berakun terbatas OPE saja. Manual OPE menjelaskan target yang belum diterapkan; Client tidak mengakses Project. Panduan ini bukan spesifikasi fitur yang belum dibuat atau bukti acceptance browser.

## Sumber yang diperiksa

| Area | Bukti source dan keputusan |
| --- | --- |
| Aturan dan lingkup | [Keputusan D01–D30](../DECISIONS.md), [scope aktif](../SOURCE_SCOPE.md), [progres](../DEVELOPMENT_PROGRESS.md), [checklist](../ROADMAP_CHECKLIST.md) |
| Peran dan akses aktual | [Permission seed](../../spec/permissions.json), [Access](../../app/Engineering/Access.php), [matriks dengan catatan perubahan](../ROLE_PERMISSION_MATRIX.md) |
| Navigasi/akun | [Halaman workspace](../../resources/js/pages/engineering/index.tsx), [pengguna](../../resources/js/components/engineering/workspace/users.tsx), [D23 akun baru](../decisions/ADR-025-administrator-email-verification-choice.md), [akun lama](../decisions/ADR-027-existing-account-email-approval.md) |
| Permintaan/proyek | [RequestWorkflow](../../app/Engineering/RequestWorkflow.php), [perencanaan](../decisions/ADR-006-project-planning.md), [workspace UX](../decisions/ADR-028-workspace-ux-structure.md) |
| RAB/cap/DoA | [ADR-031](../decisions/ADR-031-rab-approval-and-annual-cap.md), [ADR-033](../decisions/ADR-033-rab-authority-delegation.md), [BudgetApproval](../../app/Engineering/BudgetApproval.php) |
| SPP/PO/biaya | [SppController](../../app/Http/Controllers/Api/V1/SppController.php), [PoCostLedger](../../app/Engineering/PoCostLedger.php), [ADR-034](../decisions/ADR-034-po-cost-ledger-and-reconciliation.md) |
| Penerimaan/aset | [MaterialReceiptWorkflow](../../app/Engineering/MaterialReceiptWorkflow.php), [AssetAccess](../../app/Engineering/AssetAccess.php), [ADR-035](../decisions/ADR-035-asset-po-value-allocation.md) |
| UAT/BAST/penutupan | [TestingWorkflow](../../app/Engineering/TestingWorkflow.php), [BastFinal](../../app/Engineering/BastFinal.php), [ProjectCloseout](../../app/Engineering/ProjectCloseout.php), [ADR-036](../decisions/ADR-036-final-bast-and-closeout.md) |
| KPI dan laporan | [ADR-037](../decisions/ADR-037-role-financial-dashboard.md), [laporan umur SPP](../../resources/js/components/engineering/procurement-aging-report.tsx), [notifikasi](../../app/Engineering/WorkflowNotifications.php) |
| Kesiapan trial dan API | [Laporan handover1](../HANDOVER_IMPLEMENTATION.md), [kontrak API source](../api/openapi-implemented-draft.json), [panduan trial operator](../DEV_TRIAL_SETUP.md) |

Bila baseline dokumen lama berbeda dari keputusan terbaru atau guard source, keputusan pengguna terbaru mengatur target; source yang belum diselaraskan tetap harus dikenali sebagai legacy. D31 mengizinkan akun Client untuk OPE saja; source lama masih memiliki Client Request/Project permission yang harus dianggap legacy dan tidak boleh menjadi akses target. BAST tetap proyek penuh dan tanda tangan Manager+Client eksternal tetap diwajibkan; bukti Client dicatat Engineering. Review Analyst/EA/FA bukan syarat wajib penutupan. Metadata grant atau label status saja tidak dianggap bukti akses/tindakan bebas.

## Kasus yang sengaja belum dijadikan prosedur aktif

Non-PO, DoA selain RAB, grant monitoring departemen, pembukaan ulang proyek closed, kapitalisasi akuntansi, laporan historis biaya as-of dan konfigurasi operasional lengkap tetap mengikuti pekerjaan yang belum selesai. Pengguna dapat menyampaikan kebutuhan/keputusan, tetapi tidak diarahkan membuat transaksi pengganti yang menyamarkan fitur belum tersedia.

D31 memisahkan OPE dari Project dan tidak membuat relasi/konversi otomatis. D21 historis Client Request–satu proyek tetap bukan keputusan yang berlaku; source sekarang memiliki guard registrasi duplikat. D21.1 yang disahkan mengatur satu SPP–satu proyek dan satu PO–banyak SPP. Manual menjelaskan kedua hal itu secara terpisah.

## Memperbarui panduan

Setiap perubahan menu, cakupan peran, prasyarat, dokumen, approval atau status perlu meninjau file peran dan kasus K terkait. Tambahkan ID kasus baru tanpa memakai ulang ID untuk arti lain, sesuaikan katalog indeks serta rujukan. Perubahan aturan mengikuti register keputusan/ADR dahulu; manual tidak menjadi tempat menetapkan kewenangan baru.

Uji ulang langkah melalui akun/peran serta environment yang diizinkan ketika acceptance runtime tersedia. Catat hasil nyata; validasi tautan/kelengkapan manual tidak membuktikan interaksi browser. Jangan menaruh password, data akun trial, dokumen privat, snapshot percakapan mentah atau tautan verifikasi di manual.

## Pemeriksaan edisi ini

20 berkas manual memuat tujuh panduan role internal Engineering dan satu panduan Client historis, 52 kasus K01–K52 (sebagian langkah Client ditandai historis) serta 12 kendala E01–E12. Kelengkapan lima unsur setiap kasus,185 tautan lokal dan anchor katalog diperiksa. Aturan penting dicocokkan dengan source, termasuk pembatalan PO oleh Manager, kebutuhan uji ulang setelah UAT gagal dan batas kedua jalur BAST.

Ini pemeriksaan dokumentasi. Tes aplikasi/build/database serta langkah browser tidak dijalankan ulang untuk edisi ini. Hasil tes aplikasi sebelumnya ada pada laporan handover1; bukan bukti seluruh langkah manual sudah diacceptance oleh pengguna. Tidak ada perubahan fungsi, migrasi/data atau dependency melalui penulisan manual.

[Rekaman pemeriksaan dokumentasi](../qa/2026-12-15-user-manual.json).
