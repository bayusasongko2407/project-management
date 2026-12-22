# Product requirements
## Tujuan
Sistem Engineering untuk mengelola permintaan Client hingga BAST dan closing internal; menyediakan visibilitas biaya operasional berbasis PO, pengadaan eksternal dan hasil aset. Satu backend, web Indonesia dan API untuk mobile masa depan.

## Ruang lingkup v1
| ID | Modul | Hasil |
|---|---|---|
| M01 | Identity & Governance | Akun internal, 8 role, permission, audit, private files |
| M02 | Client Request & Project | Request, verifikasi, approval, assignment, survey, scope |
| M03 | WBS, Tasks, Milestones | Plan, dependency, progress dan bukti pekerjaan |
| M04 | Annual/Project Budget & RAB | Baseline, kode budget, revision, rollup dan plafon opsional |
| M05 | SPP | Pencatatan header/item, tanggal masuk Procurement, revisi |
| M06 | Procurement & PO | Follow-up, PO resmi, alokasi item, status, delivery |
| M07 | Cost Control | Actual PO, exposure, variance, exception, dashboard biaya |
| M08 | Fixed Asset | Register aset proyek, identifikasi, alokasi nilai teknis |
| M09 | Testing, UAT, BAST | Punch list, dual signing, archive, acceptance |
| M10 | Reports & Notifications | Dashboard per role, SLA, export, audit, laporan |
| M11 | API & Integration | Versioned REST, token, docs, contract tests |
| M12 | Deployment & Operations | Dev/prod separation, backup, restore, monitoring |

Tidak termasuk: penerbitan PO, tender/pemilihan vendor, role Procurement, GL/accounting/payment, asset depreciation/disposal, ERP integration live, native mobile app, multi-company. Expense management hanya referensi biaya non-PO sampai D20 diputuskan; tidak boleh menyamarkan actual berbasis invoice.

## KPI bisnis
Request lead time, project delivery on-time, planned vs actual physical progress, annual/project budget utilization, PO actual, unallocated annual budget, SPP aging, PO lead time, item fulfillment, on-site delay, UAT pass rate, BAST turnaround. Setiap KPI mengikuti scope role dan data cutoff; N/A untuk denominator 0; jangan menjumlahkan qty beda satuan.

## NFR
RBAC server-side, audit mutasi, idempotent writes, no data leak, Indonesian UI, responsive 360px+; pagination default 25/max 100; streaming/chunk export; target awal uji 10 user aktif dan 50 ribu PO items dengan p95 API list < 1 s pada staging (target usulan, ukur dulu). Backup encrypted offsite dan restore drill. Tidak menjamin SLA pada home server tanpa pengujian dan approval.
