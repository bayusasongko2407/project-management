# ADR-026 · Pisahkan kuota API dan autentikasi sensitif

Status: koreksi teknis, 14 Desember 2026. Tidak mengubah limit atau keputusan bisnis.

Keluhan 429 pada POST /user/confirm-password berhasil direproduksi: delapan GET /api/v1/me yang sukses menyebabkan konfirmasi password benar ditolak. Middleware throttle numerik Laravel mengidentifikasi akun tanpa memasukkan path route ke penghitung default. API 60/menit, Fortify konfirmasi 6/menit, verifikasi email 6/menit, dan perubahan password 6/menit sebelumnya dapat memakai penghitung akun yang sama.

Gunakan prefix penghitung berbeda: engineering-api, engineering-password-confirmation, engineering-email-verification, dan engineering-password-update. Konfigurasikan Fortify melalui config/fortify.php, tanpa mengedit vendor. Pertahankan 60 request API/menit dan enam request/menit untuk masing-masing alur sensitif. Verifikasi tautan dan kirim ulang email tetap berbagi kuota verifikasi yang sama. Prefix upload dan token perangkat yang sudah terpisah tetap dipertahankan; login, MFA, dan passkey tidak diubah.

Tidak ada bypass, perubahan permission, peningkatan kuota, penghapusan cache, reset database, atau migrasi. Prefix baru tidak memakai penghitung lama. Respons yang benar-benar melewati kuota tetap 429 dengan Retry-After. Uji regresi memeriksa akses API sebelum konfirmasi, enam password salah, pengguna lain, kirim ulang email, perubahan password, dan batas API 60 request. Konfirmasi password tetap diperlukan untuk pengaturan keamanan.
