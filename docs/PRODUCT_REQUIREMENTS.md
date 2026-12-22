# Product requirements

> **Scope final 16 Desember 2026 (D31–D41 / ADR-041):** Client berakun hanya untuk OPE sendiri. OPE dan Project adalah record/workflow mandiri, memiliki approval/PIC/planning/execution/monitoring/nomor/BAST sendiri; komponen WBS/progress dapat reusable. Semua Project dimiliki Engineering dan Client tidak mengakses Project. Default Engineering memakai referensi Master Plant SJA-I untuk Sepanjang → Operational → Engineering, sesuai konfirmasi pengguna. PO/Receipt integration Deferred dan Disabled; tidak ada input manual fallback.

## Tujuan
Aplikasi Engineering mengelola OPE Client terbatas, Project Engineering internal, Budget allocation, RAB estimate, pencatatan SPP eksternal, dokumen, planning, audit dan integrasi PO/Receipt di masa depan.

## Modul v1
| ID | Modul | Hasil |
|---|---|---|
| M01 | Identity & Master Data | User/role, Plant → Divisi → Departemen, OPE-only Client scope |
| M02 | OPE dan Project | Dua lifecycle terpisah; approval Manager; PIC wajib; nomor terpisah |
| M03 | Document Numbering | Konfigurasi format/sequence OPE, Project, Budget dan dua BAST |
| M04 | WBS, Tasks, Milestones | Satu planning form per work record, hierarchical weight/progress |
| M05 | Project Budget & Material RAB | Budget allocation resmi terpisah dari estimate kebutuhan |
| M06 | SPP Recording | Catat dokumen SPP eksternal dan kontrol revision item RAB |
| M07 | Attachment Management | Policy configurable, private uploads, revisions and audit |
| M08 | Approvals & Notifications | Manager decision, PIC assignment, history, no-self approval |
| M09 | Reports & Monitoring | Scope OPE/Project terpisah; engineering progress vs material |
| M10 | PO/Receipt Integration | Deferred/Disabled default; future Header/Lines/receipts sync |
| M11 | API & Security | Server policies, REST v1, no data leaks/idempotency |
| M12 | Deployment & Operations | Release gates, backup/restore, monitoring, UAT |

Financial model D09–D20 berlaku saat modul/ledger yang relevan diaktifkan: Finance tidak punya role, actual PO-based. Integrasi PO saat ini tetap Disabled; status operational source lama tidak dianggap target flow. Specification v1.0 tetap referensi asli; [D41 roadmap](ROADMAP_BASELINE.md) mengukur 90 task dengan Deferred ikut denominator keseluruhan.

## KPI bisnis
Request lead time, project delivery on-time, planned vs actual physical progress, annual/project budget utilization, PO actual, unallocated annual budget, SPP aging, PO lead time, item fulfillment, on-site delay, UAT pass rate, BAST turnaround. Setiap KPI mengikuti scope role dan data cutoff; N/A untuk denominator 0; jangan menjumlahkan qty beda satuan.

## NFR
RBAC server-side, audit mutasi, idempotent writes, no data leak, Indonesian UI, responsive 360px+; pagination default 25/max 100; streaming/chunk export; target awal uji 10 user aktif dan 50 ribu PO items dengan p95 API list < 1 s pada staging (target usulan, ukur dulu). Backup encrypted offsite dan restore drill. Tidak menjamin SLA pada home server tanpa pengujian dan approval.
