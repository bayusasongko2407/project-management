# ADR-037 · KPI biaya proyek dan anggaran tahunan

Status: diterapkan pada source handover1, 15 Desember 2026. Dasar D09–D11/D13/D16 dan klarifikasi actual berbasis PO pada ADR-030/034.

Manager dan Engineering Analyst membaca perusahaan; Leader hanya proyek penugasannya. Client, Member, EA, FA dan Administrator sistem tidak menerima DTO finansial ini. Scope berlaku sebelum agregasi/pagination/filter; cap perusahaan tidak dikirim kepada Leader.

Dashboard tahun kalender mengagregasi alokasi RAB disetujui B, ledger actual PO A, available B−A, pending exposure P yang diketahui serta item tanpa estimasi. Forecast A+P dan forecast available B−A−P adalah null jika estimasi belum lengkap. P tidak mengurangi available resmi. Outstanding commitment formal tidak dikurangkan lagi dari actual PO. Cap, sisa cap belum dialokasikan dan cap dikurangi actual merupakan indikator berbeda dari saldo RAB proyek.

Nilai uang berupa string desimal, operasi memakai Brick Math/server SQL DECIMAL. Persentase null ketika B nol. Filter kode/nama literal, tahun, overbudget dan pagination terlingkup; UI mempertahankan filter pada URL serta drill-down ke proyek. Peringatan overbudget operasional PO tetap mengikuti ADR-034.

KPI operasional juga mencakup BAST final, pengajuan penutupan dan kewajiban terbuka/terlambat. Pure Member hanya mendapat kewajiban miliknya. Schema belum diterapkan menampilkan readiness; bukan nol palsu.

Ini laporan posisi terkini menurut tahun pendanaan/ledger, bukan laporan historis as-of. Snapshot laporan historis, kapitalisasi dan Non-PO tidak ditambahkan. Tidak ada dependency atau posting biaya baru. [Laporan implementasi](../HANDOVER_IMPLEMENTATION.md).


## Addendum F11 · 19 Desember 2026

CSV finansial proyek kini tersedia untuk pengguna yang sama dengan endpoint dashboard dan daftar; akses dan filter dibangun dari query proyek yang sama. Ekspor memuat alokasi, Actual Cost PO, B−A, exposure SPP diketahui/tidak diketahui, forecast dan status overbudget. Posisi tetap current view, tanpa parameter as-of atau snapshot historis. Actual Cost tetap bersumber dari PO ledger berwenang; integrasi PO/Receipt tetap Deferred/Disabled tanpa fallback manual.


## Revisi source F11.2 · report-upload2

Untuk workspace core, Budget B berasal dari `engineering_official_budgets` active dan approved, Project independen. Manager seluruh Project core, Analyst menurut WorkScope, Leader sebagai PIC, Client ditolak. Cap tahunan dapat dibaca Manager/Analyst sesuai akses Budget; total alokasi cap dan sisa global hanya Manager, mencakup alokasi legacy yang masih membebani cap dan official aktif. Nilai estimasi SPP tercatat dihitung dari quantity aktif dokumen non-cancelled dikali harga versi RAB historis terkait, item tanpa harga dihitung terpisah. Exposure yang belum tercakup PO, Actual Cost dan turunan (available, forecast, utilization, overbudget) bernilai null selama integrasi Deferred/Disabled sesuai D39. Parameter overbudget_only=1 ditolak 422. Tidak ada posting atau fallback baru. Daftar dan CSV memakai scope/filter yang sama.
