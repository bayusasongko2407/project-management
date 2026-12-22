# Memulai penggunaan

[Kembali ke manual](README.md)

## Persiapan

Minta Administrator membuat akun bernama sesuai petugas dan memilih peran/departemen yang benar. Gunakan browser di komputer atau ponsel Anda untuk membuka alamat Engiboard yang diberikan operator; browser tidak perlu dipasang di Ubuntu Server untuk penggunaan manual. Gunakan HTTPS. Jangan memakai akun bersama untuk pengajuan dan persetujuan.

Administrator dapat mewajibkan verifikasi email atau menyetujui akses email saat membuat akun. Default adalah wajib verifikasi. Persetujuan akses oleh Administrator tidak berarti email sudah dikirim atau kepemilikan inbox telah dibuktikan. Perubahan email kemudian memerlukan verifikasi kembali.

## Masuk dan keamanan akun

1. Buka halaman login dan masukkan email/kata sandi akun Anda.
2. Jika diminta verifikasi, gunakan tautan terbaru dari email pada browser dengan akun yang sama. Jika belum perlu verifikasi menurut kebijakan organisasi, minta Administrator memproses persetujuan akun secara individual.
3. Jika MFA diwajibkan pada akun/peran Anda, lengkapi tantangan yang ditampilkan. Simpan kode pemulihan secara privat; jangan mengirimkannya dalam laporan bug.
4. Buka pengaturan profil untuk memeriksa identitas akun. Gunakan prosedur pemulihan kata sandi yang tersedia; jika pengiriman email belum berfungsi, hubungi Administrator/operator.
5. Keluar setelah menggunakan perangkat bersama. Jangan menyimpan kata sandi atau token pada dokumen proyek.

## Navigasi pekerjaan

Mulai dari **Ringkasan**. Angka indikator dapat membawa Anda ke area terkait. Menu yang mungkin muncul: Pekerjaan Saya, OPE (target desain; belum tersedia di source), Proyek, Anggaran Tahunan, Pengguna, Review & persetujuan RAB, SPP, Antrean Procurement, Purchase Order, Laporan, Notifikasi, Aset Proyek, BAST dan Audit. Tidak semua menu berlaku untuk semua peran.

Pada detail **Proyek**, gunakan bagian Ringkasan, Perencanaan, RAB, Material, Penyelesaian dan Dokumen sesuai izin. Penyelesaian dapat memuat Pengujian, UAT Client, BAST, Penutupan dan Aset proyek. Bagian yang tampak tetapi hanya baca tidak otomatis memberi hak membuat data.

Cari atau filter sebelum memilih dokumen. Periksa nama/kode proyek, nomor dokumen, versi dan status. URL detail/filter yang dipertahankan aplikasi dapat dipakai untuk kembali ke pekerjaan; penerima tautan tetap harus memiliki izin. Tautan bukan pemberian akses.

## Mengisi dan menyimpan

1. Siapkan data dan bukti sebelum membuka formulir. Gunakan tanggal kejadian dan dokumen resmi yang sesuai.
2. Lengkapi field wajib; baca penjelasan dan pesan kesalahan per field.
3. Tekan simpan satu kali dan tunggu hasilnya. Periksa status/nomor/riwayat sesudah berhasil.
4. Jika versi berubah, muat ulang dan bandingkan data terbaru sebelum mengulangi. Jangan mengirim formulir lama berkali-kali.
5. Setelah keputusan atau perubahan petugas, refresh data dan periksa hak akses terbaru. Tugas/temuan lama menyimpan sejarah penugasan.

Bukti unggahan umum berupa PDF, PNG atau JPEG maksimal 20 MB per berkas. PDF BAST bertanda tangan harus PDF. Mengganti ekstensi tidak mengubah jenis file; file diperiksa pemindai keamanan. Gunakan nama informatif tanpa informasi rahasia yang tidak diperlukan. Simpan bukti melalui kontrol unggah aplikasi, bukan URL publik storage.

## Contoh perpindahan pekerjaan

Target OPE: Client mengajukan → Engineering Manager meninjau dan mendelegasikan kepada Project Leader. OPE terpisah dari Project dan source belum menyediakan alur OPE baru. Notifikasi membantu mengetahui perubahan; menandai notifikasi dibaca tidak menyetujui dokumen. Selalu buka dan periksa data sebelum mengambil keputusan.

Jika diperlukan konfirmasi kata sandi, masukkan kata sandi **akun Anda saat ini**, bukan kata sandi pengaju. Persetujuan BAST juga mengikat PDF tertentu; baca dokumen yang diunduh sebelum mencentang persetujuan.

## Token API bila memang diperlukan

Penggunaan browser biasa tidak memerlukan membuat token. Jika Anda mendapat tugas integrasi/development yang sah, buka Token API, beri nama perangkat dan terbitkan token milik sendiri melalui kontrol yang tersedia. Source membatasi maksimal 10 token dengan masa berlaku 30 hari; token hanya ditampilkan sekali. Simpan dalam penyimpanan privat yang disetujui, lalu cabut token ketika perangkat tidak dipakai/terpapar. Token tetap mengikuti peran/penugasan akun dan bukan cara melewati otorisasi. Jangan memberikan token pengguna kepada Procurement eksternal.

## Jika fitur belum tersedia

Pesan schema/migrasi belum diterapkan, renderer/pemindai belum tersedia atau tombol yang tidak sesuai hak akses memerlukan pemeriksaan operator. Pengguna tidak perlu menjalankan perintah server/database. [Panduan kendala](KENDALA.md) menjelaskan informasi yang aman untuk dilaporkan.
