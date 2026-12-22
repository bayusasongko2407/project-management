# ADR-027 · Persetujuan akses email akun yang sudah ada

Status: perluasan D23 sesuai permintaan pengguna, 14 Desember 2026.

Administrator perlu menangani akun lama yang telanjur menunggu verifikasi meskipun seharusnya dapat digunakan tanpa tautan email. Sediakan tindakan individual Setujui akses email pada daftar Pengguna untuk akun aktif lain yang belum terverifikasi. Tidak ada pembaruan massal atau persetujuan otomatis akun lama.

PATCH /api/v1/users/{id}/email-approval dilindungi users.manage dan seluruh guard API sebelumnya. Administrator memasukkan password saat ini, alasan, versi akun, dan alamat email yang dilihatnya. Pengikatan alamat diperlukan karena perubahan email pada profil tidak menaikkan versi akun; alamat berbeda atau versi usang ditolak 409. Akun sendiri ditolak 403; akun nonaktif ditolak 409 sampai diaktifkan melalui alur status yang sudah ada.

Dalam transaksi API guard, kunci target, tetapkan email_verified_at memakai waktu server, naikkan engineering_account_version, hapus remember token dan token API target, lalu catat audit approve_email dengan aktor/alasan/versi. Sesi lama ditolak melalui pemeriksaan versi yang sudah ada; pengguna login ulang. Ini persetujuan Administrator, bukan bukti pembukaan inbox, sehingga event Verified tidak dipalsukan. Penggantian email berikutnya tetap mewajibkan verifikasi.

Replay Idempotency-Key mengembalikan hasil yang sama tanpa audit ganda. Jika akun sudah terverifikasi pada versi/alamat yang sama, operasi menjadi no-op. Role, status aktif, MFA, scope dan data bisnis tidak diubah.

Daftar users menambahkan email_verified boolean. Audit sistem menampilkan approve_email serta reason terbatas pada aksi ini; require_email_verification false menandai persetujuan. Catatan historis/tindakan lain memakai reason null. Raw changes tetap tidak diekspos.

Tidak memerlukan migrasi karena memakai kolom Laravel yang sudah ada. Tidak ada operasi pada database trial manual saat pengembangan. D11/D15/D16/D17 dan keputusan bisnis lainnya tetap mengikuti register keputusan.
