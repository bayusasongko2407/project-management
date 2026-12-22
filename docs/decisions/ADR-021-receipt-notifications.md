# ADR-021 Notifikasi penerimaan dan retur material

Pencatatan penerimaan atau retur memberi notifikasi kepada Leader aktif proyek yang memiliki izin verifikasi dan akses dokumen. Verifikasi atau penolakan memberi notifikasi kepada Member pencatat yang masih aktif, berizin, dan menjadi anggota proyek. Aktor aksi dikecualikan dan pengguna tidak memverifikasi dokumennya sendiri sesuai alur penerimaan yang telah tersedia.

Notifikasi disimpan bersama transaksi penerimaan atau hasil verifikasinya. Kombinasi penerima, dokumen, versi, dan peristiwa unik. Replay mutasi memakai guard idempotensi API. Daftar dan tandai dibaca mengulang pemeriksaan penerima, role, permission, scope dokumen, keanggotaan Member, dan Leader aktif. Riwayat notifikasi tetap tersedia selama aksesnya berlaku.

Inbox menampilkan nama proyek, nomor dokumen penerimaan atau retur, peristiwa, versi dokumen, dan waktu. Nomor serta nilai PO lintas proyek tidak ikut disajikan. Detail dokumen tetap melalui API penerimaan dan lampiran privat yang sudah tersedia. Leader pengganti membaca histori penerimaan melalui proyek dan menerima notifikasi peristiwa berikutnya.

API menambahkan GET /notifications/receipts dan POST /notifications/receipts/{id}/read. UI memakai kembali komponen inbox yang mendukung pagination, retry, dan status dibaca. Badge navigasi yang sudah ada menghitung pengingat Procurement.

Pekerjaan ini memperluas notifikasi operasional AC23. Actual Cost, posting PO, alokasi biaya aset, dan KPI finansial tetap memerlukan D16. SLA dan penerapan runtime produksi masih terbuka.
