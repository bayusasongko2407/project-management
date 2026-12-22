# Instalasi awal Engiboard pada aaPanel

Panduan ini berlaku untuk source `2026.12.16-work` di `/www/wwwroot/project-management`. Jalankan setelah operator menyelesaikan langkah 2 dan menyiapkan database trial kosong. Gunakan target MariaDB `engineering_test` yang terhubung melalui konfigurasi lokal Engiboard. Simpan backup database dan private storage serta periksa nama database yang dipilih sebelum konfirmasi di terminal.

## Migrasi dan Administrator awal

Dari terminal aaPanel atau SSH, gunakan pemeriksaan baca saja dari root proyek:

```sh
/www/server/php/83/bin/php artisan engineering:install --database=engineering_test --check
```

Pemeriksaan mencetak identitas target, jumlah tabel, dan keberadaan akun. Jika target masih berisi data, siapkan backup dan target kosong sesuai langkah 2 sebelum menjalankan instalasi di bawah.

Dari terminal aaPanel atau SSH, masuk ke direktori aplikasi dan jalankan:

```sh
cd /www/wwwroot/project-management
/www/server/php/83/bin/php artisan engineering:install --database=engineering_test
```

Perintah memeriksa `APP_ENV=local`, konfigurasi tanpa cache, koneksi driver MySQL, nama database aktual dan identitas MariaDB. Jika tabel pengguna berisi akun, instalasi ditolak. Konfirmasi target saat diminta. Perintah kemudian menerapkan migrasi, seed peran dan organisasi, mengganti penanda sesi agar sesi web lama tidak berlaku, dan meminta input akun Administrator awal. Perlakukan langkah menyiapkan database kosong sebagai tanggung jawab operator. Jika pembuatan akun batal setelah migrasi dan seed selesai, gunakan perintah yang sama untuk melanjutkan pada target tanpa akun. Tinjau status migrasi terlebih dahulu jika migrasi sebelumnya gagal di tengah jalan.

Masukkan nama, email, departemen dan password Administrator saat diminta. Gunakan password unik dengan minimal 12 karakter yang memuat huruf dan angka. Konfirmasi email secara administratif hanya setelah operator memeriksa alamat tersebut.

## Konfigurasi setelah login

1. Buka domain trial melalui Cloudflare Tunnel dan login ke workspace `/work`. Periksa versi `2026.12.16-work`.
2. Pada Konfigurasi, periksa Plant SJA-I/II/III/IV dan default SJA-I → Operational → Engineering. Buat bagian tambahan sesuai struktur organisasi aktual sebelum membuat akun Client.
3. Tentukan format nomor resmi OPE, Project, BAST OPE, BAST Project dan Budget Code. Periksa hasil preview. Nomor sementara dapat memakai konfigurasi sendiri. Draft yang dibuat sebelum format sementaranya aktif memakai nomor sementara UUID.
4. Konfigurasikan kebijakan lampiran dan reviewer dampak SPP. PDF, PNG dan JPEG tersedia pada source ini. Periksa kemampuan scanner serta batas upload PHP dan origin aaPanel. Versi kebijakan dan tanggal retensi minimum dicatat pada setiap unggahan baru. Arsip Project BAST memakai minimum sepuluh tahun sejak pengarsipan. Penghapusan otomatis belum tersedia.
5. Buat akun Engineering dan Client, lalu tetapkan penanggung jawab dan anggota melalui alur OPE atau Project. Manager menetapkan tahun dan plafon sebelum pengesahan alokasi resmi.
6. Periksa login, akses setiap peran, persetujuan oleh aktor berbeda, dokumen privat dan penyelesaian dari browser. Gunakan [strategi acceptance](TRIAL_READINESS.md) dan catat bukti runtime baru. PO/Receipt tetap Deferred dan Disabled.

## Status verifikasi tahap 1

Lihat [hasil verifikasi implementasi](VIBE_IMPLEMENTATION.md). Operator mengonfirmasi instalasi awal pada `engineering_test` berhasil pada 17 Desember 2026. Pemeriksaan sebelum instalasi menunjukkan 0 tabel dan tidak ada akun. Login Administrator dan konfigurasi awal melalui domain trial masih menunggu verifikasi.
