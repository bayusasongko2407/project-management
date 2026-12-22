# M10 — Reports & Notifications

Pada D45 tahap 4, laporan biaya Project dan umur SPP memakai navigasi laporan, tabel hasil dan detail record terpilih. Filter URL dipakai pada ekspor sesuai cakupan server. Audit dan notifikasi memakai daftar-detail dan pilihan URL. Detail notifikasi mengambil informasi sumber sesuai izin terkini.

PIC: All roles scoped.

KPI per DESIGN_SYSTEM. Procurement aging = as-of − received date for outstanding items, PO lead time per allocation = PO issue − received date, full fulfillment lead time last active PO − received date; negative dates flagged. Delivery delay = verified receipt date − onsite date, partial receipt per allocation, overdue when remaining qty and date passed. No qty sum across units; item-complete ratio or amount-based separately labeled. Dashboard scope same as list/export. Report filters project/year/status/cutoff; async Excel/PDF if necessary, private download and expiry. Notifications: new request EA, verified Manager, assigned Leader, RAB Analyst/Manager, SPP Analyst, PO Leader, overbudget Manager, due delivery Leader/Analyst, testing Client, asset FA, BAST EA/Leader/Manager/Client. Use event dedupe key, after commit, scheduled alerts, read/unread; no external Procurement messages automatically. Dependencies: preceding modules incrementally.

## Acceptance
AC22, AC23. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
