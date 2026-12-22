# Manual Administrator sistem

[Indeks manual](../README.md) · [Mulai menggunakan](../MULAI.md)

Peran akun: `administrator`. Mengelola identitas dan akses akun, bukan memberi persetujuan bisnis.

## Prasyarat dan cakupan

Akun aktif, ketentuan email/MFA terpenuhi dan izin peran tersedia. Penugasan serta status dokumen tetap menentukan tindakan. Fitur baru mengikuti kesiapan schema trial yang dijelaskan pada indeks manual.

## Menu yang digunakan

Pengguna, master Plant/Divisi/Departemen, Audit Akun, pengaturan profil dan Token API milik sendiri.

## Langkah kerja

### 1. Membuat akun

Buka Pengguna → pembuatan akun. Isi nama, email, departemen aktif, kata sandi dan peran yang sesuai. Tentukan checklist kewajiban verifikasi email; default wajib. Simpan dan periksa akun yang terbentuk. Berikan akses secara privat sesuai prosedur organisasi.

### 2. Akun lama belum terverifikasi

Cari akun aktif lain pada Pengguna. Pilih persetujuan akses email, tinjau email yang benar, tulis alasan dan konfirmasi kata sandi Administrator. Pengguna perlu login ulang karena sesi/token lamanya dicabut. Tidak ada persetujuan massal atau persetujuan untuk akun sendiri.

### 3. Peran, status dan departemen

Gunakan tindakan edit akun/peran/status yang tersedia, periksa alasan yang diminta dan hasil audit. Pilih departemen aktif; departemen yang dinonaktifkan tidak menjadi pilihan akun baru. Jangan menonaktifkan petugas aktif sebelum pekerjaan dan penggantinya ditinjau.

### 4. Master organisasi Plant, Divisi dan Departemen

Kelola master melalui menu terpisah dengan hirarki Plant → Divisi → Departemen. Plant menyimpan kode, Budget prefix, nama dan alamat; Divisi terikat ke Plant; Departemen terikat ke Divisi. Seed terbaru: SJA-I/SJA 1 (Sidoarjo), SJA-II/SJA 2 (Karawang), SJA-III/SJA 3 (Sukodono), SJA-IV/SJA 5 (Semarang), dengan nama/alamat pada [Master Identity](../../modules/identity.md). OPS—Operational dan ENG—Engineering ditentukan pada SJA-I. Daftar kode SJA-SPJ/KRW/SKD/SMG merupakan versi historis yang sudah digantikan. Default Engineering Sepanjang → Operational → Engineering telah dikonfirmasi menggunakan Master Plant SJA-I; implementasikan sebagai referensi konfigurasi, bukan Plant duplikat. Client memiliki akun OPE-only; tetapkan profil Client pada kombinasi organisasi yang valid.

### 5. Audit dan bantuan

Periksa Audit Akun untuk pelaku, perubahan dan alasan. Saat pengguna melapor tombol hilang, periksa status akun/peran dahulu; penugasan proyek tetap dikelola Manager/Leader.

## Batas kewenangan

Tidak mendapat akses proyek/biaya atau bypass approval hanya karena Administrator. Tidak menjadikan akun sendiri petugas pengganti untuk menyetujui pengajuan sendiri. Konfigurasi SMTP/backup/SLA lengkap bukan menu operasional yang sudah dijamin tersedia.

## Pemeriksaan sebelum selesai

- Pastikan proyek/nomor dokumen, versi, pihak dan tanggal benar.
- Periksa hasil simpan/status dan alasan keputusan pada riwayat; jangan hanya mengandalkan notifikasi.
- Pastikan petugas berikutnya mengetahui pekerjaan yang perlu dilanjutkan.
- Jika menjadi PIC kewajiban, periksa tenggat dan bukti yang masih harus diserahkan.

## Alur dan bantuan

Kasus terkait: Login/peran/email: E01–E04. Error lingkungan: E08–E12. Baca [alur utama](../MULAI.md) dan [katalog semua alur](../README.md#alur-kerja). Jika akses/tombol/error tidak sesuai, gunakan [penanganan kendala](../KENDALA.md).
