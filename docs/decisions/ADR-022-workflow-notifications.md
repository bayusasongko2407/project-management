# ADR-022 Notifikasi operasional lintas modul

Inbox proyek menambahkan peristiwa PO, SPP, rekomendasi RAB kepada Manager, aset, pengujian teknis, UAT Client, punch list, dan draf BAST. Setiap peristiwa memiliki aturan penerima, permission, role, dan hubungan ke proyek atau dokumen. Penerima aktif diperiksa saat transaksi, dan cakupan yang sama diperiksa ulang sebelum pagination, hitungan belum dibaca, serta tandai dibaca. Pelaku aksi dikecualikan.

Pencatatan notifikasi berlangsung di dalam transaksi workflow yang sudah tersedia. Kunci unik penerima, proyek, jenis subjek, ID subjek, versi, dan peristiwa membuat retry idempoten. PO bersama menghasilkan satu pemberitahuan per proyek dan PO, meskipun memiliki beberapa SPP. Notifikasi PO untuk Leader dan Member memuat nama proyek tanpa nilai atau nomor dokumen PO lintas proyek. Untuk peristiwa ini subjek adalah proyek dan versi peristiwa memakai ID PO sebagai pembeda dokumen resmi.

Pengujian teknis memberi notifikasi kepada Leader dan pencatat. UAT yang diterbitkan memberi notifikasi kepada Client proyek. Hasil UAT kembali kepada Leader. Punch list mengikuti penugasan anggota dan verifikasi Leader. Aset baru atau revisi memberi notifikasi kepada petugas yang memenuhi pemisahan tugas. Verifikasi aset memberi notifikasi kepada Leader. Pengajuan BAST memberi notifikasi kepada EA, draf kepada Leader, dan hasil review kepada EA serta informasi kesiapan teknis kepada Manager.

Pengingat pengiriman terlambat berjalan melalui engineering:notifications:delivery-due setiap pukul 08.00 Asia/Jakarta. Pengingat memakai sisa kuantitas dari penerimaan dan retur yang sudah diverifikasi serta estimasi tiba terbaru. Leader dan Analyst menerima satu pengingat per alokasi dan versi estimasi. API menyembunyikan pengingat setelah kuantitas terpenuhi atau estimasi terbaru berubah. Scheduler hanya menulis pada local/testing saat workflow diaktifkan. Tidak ada pesan otomatis ke Procurement eksternal.

Daftar waktu, judul proyek, subjek, peristiwa dan status dibaca tersedia di GET /notifications/workflows dan POST /notifications/workflows/{id}/read. Badge navigasi menghitung seluruh inbox yang tersedia. Peristiwa finansial produksi, overbudget, tanda tangan final, rilis dan pengarsipan BAST akan mengikuti implementasi serta SOP D11/D15/D16/D17.

Kelompok implementasi notifikasi P9 mencakup semua alur operasional yang tersedia dalam paket sumber dan pengingat idempoten AC23. Acceptance runtime lintas modul tetap dicatat pada kelompok P9 AC22–AC26 dan P10. Penyelesaian source ini belum menutup acceptance MariaDB, browser, dan produksi.

## Rilis core 2026.12.19-approval-audit1

Endpoint `/api/v1/core/notices` menambah filter `status=all|unread|read`, pagination dan meta `unread_count` berdasarkan scope yang sama. Timestamp UTC ISO ditampilkan Asia/Jakarta. Client hanya mendapat event publik OPE miliknya ketika membaca maupun menandai dibaca. Pemberitahuan penggantian PIC OPE/Project tetap tersedia untuk PIC lama dengan subject_id null bila penugasan sudah berakhir. Notifikasi member baru dan event material yang merujuk subjek terkait ditambahkan pada event core. Replay mutasi memakai idempotency existing dan unique notice existing.
