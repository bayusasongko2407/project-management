# Rehearsal enam task Testing · 20 Desember 2026

Sesi `20261220T044246Z-63bbfa6f`, source `2026.12.20-admin-access1`. Tes mutasi memakai MariaDB 10.11.10 privat, tanpa jaringan dan dengan storage terpisah. Browser memakai build aktif lewat nginx, PHP-FPM 8.3, dan TLS loopback. PHP-FPM menjalankan sesi uji sebagai pengguna fixture, dengan konfigurasi PHP host. Sertifikat fixture dipercaya secara eksplisit oleh curl. Data, deployment, dan pengaturan layanan trial tidak diubah.

| Task | Bukti terarah | Prasyarat yang masih terbuka |
|---|---|---|
| F1.4 | Backup SQL dan arsip file privat fixture dipulihkan ke lokasi terpisah dan cocok dengan metadata/hash. Login dan sesi berjalan melalui PHP-FPM dengan TLS lokal. | Uji upload sukses lewat ClamD nyata dan smoke lingkungan target. |
| F13.6 | Regresi lulus untuk pencatatan SPP eksternal, lock dan keputusan revisi RAB, histori harga, dan pemisahan alokasi dari estimasi. | Rekonsiliasi actual PO dan deteksi duplikasi actual melalui adapter setelah F12. |
| F13.7 | Status Disabled dan larangan manual fallback lulus. Administrator dapat mencatat keputusan Disabled. | Kontrak dan rekonsiliasi saat integrasi diaktifkan mengikuti tugas F12 Deferred. |
| F13.8 | Sesi browser terautentikasi, layar desktop 1280×800 dan ponsel 390×844, fokus keyboard, pohon aksesibilitas dan isolasi Client diperiksa. | Cakupan E2E lengkap dan verifikasi dengan pembaca layar. |
| F14.5 | TLS lokal, migrasi fixture 36 → 45, rekonsiliasi grant Client, backup/pemulihan SQL serta arsip file privat terisolasi lulus. | TLS/storage target, unggahan sukses serta retensi operasional. |
| F14.6 | Rehearsal Manager, Project Leader, Administrator dan dua Client melalui browser pada fixture. | Bukti pengesahan pemilik proses di lingkungan tujuan. Lembar pencatatan tersedia di [rehearsal](../RELEASE_REHEARSAL.md). |

Regresi terarah lulus **45 tes, 1.488 assertion**. Cakupan WorkManagement, CurrentScopeSecurity, AnnualBudgetCap, FinancialDashboard, OrganizationIdentity, DocumentNumbering dan AccountGovernance.

Playwright lulus sembilan skenario pada pengulangan final, termasuk konfirmasi 503 tanpa metadata lampiran saat scanner tidak tersedia. Build yang digunakan berasal dari `public/build`. Kontrak 235 operasi/1.721 referensi, Composer validate strict dan persyaratan platform PHP lokal juga lulus.

Pemindaian PDF sintetis dengan ClamAV CLI 1.5.5 lulus. Saat unggah melalui PHP-FPM pada konfigurasi host, aplikasi mengembalikan 503. ClamD tidak tersedia pada fixture dan konfigurasi PHP-FPM menonaktifkan `proc_open` yang diperlukan jalur CLI dari aplikasi. Gunakan ClamD nyata dengan socket Unix yang dapat diakses pool target, lalu uji unggah ulang. Tidak ada perubahan konfigurasi host untuk meloloskan uji.

Suite penuh MariaDB privat: 172/243 lulus, 71 gagal (3.225 assertion). Perbandingan identitas tes dengan baseline 19 Desember menemukan 71 kegagalan yang sama dan nol kegagalan baru. Gate regresi penuh tetap terbuka.

Audit Composer terhadap lockfile menemukan **33 advisori pada 8 paket** (13 high, 16 medium, 4 low). Gate dependensi tetap terbuka.

Progres terhitung **79/90 (87,8%) keseluruhan** dan **79/86 (91,9%) scope aktif**. Enam Testing, satu Blocked dan empat Deferred. Config cache dikembalikan ke versi source aktif.
