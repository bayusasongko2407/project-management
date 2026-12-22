# ADR-025 · Pilihan verifikasi email saat Administrator membuat akun

Status: CONFIRMED oleh pengguna, 14 Desember 2026 (D23).

Administrator membutuhkan checkbox untuk menentukan apakah akun baru wajib membuka tautan verifikasi email. Checkbox **Wajib verifikasi email** dicentang secara default. Opsi hanya tersedia pada pembuatan akun yang dilindungi users.manage; registrasi publik tetap nonaktif.

POST /api/v1/users menerima require_email_verification boolean opsional, default true. Nilai true atau tidak dikirim mempertahankan email_verified_at=null. Jika false, Administrator menyetujui akses email; aplikasi mengisi timestamp email_verified_at memakai waktu server. Timestamp ini adalah persetujuan Administrator untuk gate Laravel, bukan bukti bahwa pengguna telah membuka email. Pilihan dan identitas pembuat dicatat dalam audit create dan ditampilkan melalui audit akun yang terotorisasi. Event Verified tidak dipalsukan dan email tidak dikirim pada jalur persetujuan ini.

Tidak perlu kolom atau migrasi baru: pengguna meminta pilihan pada saat pembuatan, bukan pengecualian permanen atas seluruh perubahan email. Saat pengguna mengganti email melalui profil, Laravel tetap mengosongkan timestamp dan meminta verifikasi alamat baru. Payload profil tidak dapat mengubah opsi atau email_verified_at sendiri.

EngineeringApiGuard tetap membungkus pembuatan, role, audit, dan hasil idempotensi dalam transaksi yang sama. Pengulangan permintaan tidak membuat akun/audit ganda. Nilai non-boolean ditolak dan pemanggil tanpa users.manage tidak dapat memakai pilihan ini. Pilihan tidak mengubah permission, scope, MFA, penonaktifan akun, atau larangan review sendiri.

Akun yang sudah ada tidak diubah. D11/D15/D16/D17 tetap terbuka untuk jalur bisnis terkait. Pengujian dan build menggunakan source root tanpa migrasi pada database trial manual.

Perluasan 14 Desember 2026: akun lama dapat ditangani secara individual melalui tindakan Administrator yang terotorisasi dengan password dan alasan, sesuai [ADR-027](ADR-027-existing-account-email-approval.md). Tidak ada persetujuan massal otomatis.
