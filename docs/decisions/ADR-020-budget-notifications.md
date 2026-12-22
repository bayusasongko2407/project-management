# ADR-020 Notifikasi pengajuan dan hasil review RAB

Pengajuan draf RAB menghasilkan notifikasi kepada Analyst aktif yang memiliki izin review dan akses proyek. Aktor pengajuan dikecualikan, sehingga pemegang dua role tidak menerima tugas review atas pengajuannya sendiri.

Pengembalian dan rekomendasi Analyst menghasilkan notifikasi kepada Leader yang sedang ditugaskan pada proyek. Notifikasi memuat nama proyek, nomor versi RAB, jenis peristiwa, versi data, dan waktu. Catatan review tetap dibaca melalui riwayat RAB yang sudah memiliki pemeriksaan akses.

Notifikasi ditulis di dalam transaksi perubahan RAB bersama catatan review dan audit. Kombinasi penerima, revisi RAB, versi data, dan peristiwa unik. Replay menggunakan guard idempotensi API. Pembacaan dan tandai dibaca memeriksa ulang role, izin, proyek, dan penugasan Leader terkini. Notifikasi historis tetap tampil selama pengguna masih memiliki akses yang sesuai. Penggantian Leader menyembunyikan notifikasi dari Leader sebelumnya. Leader pengganti membaca histori RAB melalui proyek, dan menerima notifikasi dari peristiwa berikutnya.

Panel RAB menggunakan komponen inbox yang sama dengan tugas dan permintaan. Kontrak menambahkan GET /notifications/budgets dan POST /notifications/budgets/{id}/read. Badge navigasi yang sudah tersedia menghitung pengingat Procurement.

Rekomendasi Analyst tetap berstatus pending_approval. Otoritas persetujuan, plafon tahunan, dan persetujuan produksi memerlukan keputusan D11/D15. Notifikasi ini mengikuti alur review development yang telah diimplementasikan.
