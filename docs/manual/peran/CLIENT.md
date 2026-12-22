# Manual Client — Order Permintaan Engineering (OPE)

[Indeks manual](../README.md) · [Modul OPE](../../modules/ope.md)

Client menggunakan akun untuk membuat dan memantau OPE miliknya. Akun ini tidak memberi akses ke Project Engineering. Rancangan OPE D31 belum diimplementasikan pada source; panduan ini menjelaskan target, bukan langkah yang tersedia pada trial saat ini.

## Profil organisasi

Administrator menetapkan Plant → Divisi → Departemen pada profil Client. Pilihan harus mengikuti hirarki; data organisasi disimpan sebagai snapshot ketika OPE dibuat. Jika organisasi pada profil salah, minta Administrator memperbaikinya sebelum membuat permintaan.

## Mengajukan OPE

Buat OPE, lalu isi judul pekerjaan, latar belakang, kondisi saat ini, kondisi yang diharapkan, lokasi, tanggal kebutuhan, prioritas, dan lampiran. Ruang Lingkup tidak diisi. Nomor sementara dan tanggal permintaan dibuat aplikasi; tanggal permintaan tidak dapat diedit. Periksa isi dan kirim langsung kepada Engineering Manager.

## Memantau dan memperbaiki

Lihat status, keputusan Manager, Project Leader yang ditugaskan, dan riwayat pada OPE milik sendiri. Jika Manager meminta perbaikan, edit OPE sesuai alasan dan kirim ulang. Status rinci dan aturan return/reject masih menunggu desain implementasi.

## Batas akses

Client hanya dapat melihat/mengubah OPE miliknya sesuai status. Client tidak dapat melihat Project, daftar Project, WBS/tugas, budget, RAB, SPP, PO, dokumen Project, UAT, Project BAST atau BAST OPE dalam scope saat ini. Pendelegasian Manager ke Project Leader tidak membuat Project secara otomatis.
