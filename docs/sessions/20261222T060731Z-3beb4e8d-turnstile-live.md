# Aktivasi Turnstile pada trial

Sesi `20261222T060731Z-3beb4e8d`. Rilis tetap `2026.12.22-turnstile1`.

- Pengguna memasang key asli pada .env aktif. Pemeriksaan hanya menampilkan keberadaan key dan hostname, tanpa nilai key. Sebelum verifikasi, config cache masih disabled; config cache dibuat ulang. Saat ini enabled=true, kedua key tersedia, hostname project.engiboard.web.id.
- PASS konektivitas Siteverify dari server: HTTP 200, success=false dan invalid-input-response untuk token uji sengaja tidak valid. Tidak ada key dalam laporan.
- PASS origin HTTPS melalui permintaan ber-CSRF: POST /login dan /forgot-password tanpa token masing-masing mendapat 422 field cf-turnstile-response. Tidak ada login atau email reset yang dikirim.
- PASS browser origin HTTPS: widget Cloudflare dimuat (iframe hadir); login dan lupa password menunggu token, tombol submit disabled; Passkey terlihat. Browser otomatis belum memperoleh token asli dalam jendela pengamatan. Verifikasi login sukses dengan token asli dan permintaan reset setelah verifikasi manusia masih perlu diuji. Tidak mengubah konfigurasi Cloudflare atau memintas challenge.
- Tidak ada perubahan aplikasi, migrasi, perubahan .env oleh agen, atau data trial. Status roadmap tetap. Snapshot Share/ekspor asli tidak tersedia.
