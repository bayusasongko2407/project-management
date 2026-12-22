# M10 — Lampiran dan Dokumen Privat

22 Desember 2026 · ClamD trial aktif melalui socket Unix persisten. Kebijakan v1 disetujui pengguna: PDF 20 MB, PNG/JPEG 10 MB, maksimal 20 file, agregat 50 MB, retensi minimum 30 hari. Uji upload PDF bersih, penolakan EICAR, integritas unduhan, retensi dan backup/restore aktual lulus. [Bukti](../sessions/20261221T132542Z-47844bce-acceptance.md).

Pada D45 tahap 4, kebijakan lampiran memakai tabel batas PDF, PNG dan JPEG beserta jumlah, agregat dan retensi. Editor memakai versi saat dibuka. Konflik versi menjaga isian untuk diperiksa ulang sebelum menyimpan versi terbaru.

Pada D45 tahap 3, antrean multi-berkas memakai tabel dengan isian kategori per berkas dan konteks umum unggahan di header. Hasil per berkas menyediakan retry atau abaikan penolakan terkonfirmasi. Retry ambigu memakai kunci dan versi awal yang sama. Pratinjau dokumen tersimpan membaca byte lewat endpoint unduh privat existing, mengikuti izin, integritas dan audit unduhan serta melepas URL blob saat rincian ditutup.

Admin mengonfigurasi extension/MIME yang diizinkan/dilarang, ukuran per jenis, jumlah file per OPE, aggregate size, kategori, kewajiban lampiran dan retensi. Nilai awal hanya rekomendasi: image 10 MB, general docs 20 MB, drawing 50 MB, video 100 MB, archives 50 MB; total OPE 250 MB dan 20 file. Nilai rekomendasi tidak menjadi kebijakan wajib sampai Admin mengonfigurasinya.

Upload menerima multi-file dengan progress dan hasil per file; kegagalan satu file tidak menghapus form atau upload sukses lain. Server validasi extension, MIME/content, size, malware hook, executable rejection dan archive/macro policy. Storage privat; no public path. Download/preview terikat permission dan scope record. Dokumen pengajuan yang sudah disubmit tidak berubah diam-diam: replacement/new file memiliki versi, actor, time, purpose, reason, status dan hubungan ke file sebelumnya. Config changes tidak menghapus/membuat inaccessible file historis.

Workspace `/work` mendukung unggah beberapa PDF, PNG atau JPEG dengan hasil per berkas. Admin menentukan MIME yang diizinkan, ukuran per jenis, jumlah, agregat dan hari retensi minimum. Setiap unggahan baru mencatat versi kebijakan dan tanggal retensi minimum. Dokumen yang telah tersimpan mempertahankan tanggal tersebut saat konfigurasi berubah. Arsip Project BAST dipertahankan minimal sepuluh tahun sejak diarsipkan. Penghapusan otomatis dan format tambahan belum tersedia.

## Detail desain yang belum final

Lihat [backlog audit A1–A5](../design/AUDIT_DESIGN_BACKLOG.md) untuk pertanyaan, usulan mekanisme, PIC fungsi dan bukti sebelum implementasi. Prinsip keputusan aktif tetap berlaku; usulan bukan kontrak runtime atau izin aktivasi.

## Arsip PDF Ringkasan Project

PDF Ringkasan Project tersimpan pada disk dokumen privat dengan klasifikasi `project_summary`. Unduhan memeriksa izin, cakupan Project terkini dan integritas byte. Arsip generasi internal dikelola melalui riwayat PDF dan dikecualikan dari batas jumlah/agregat unggahan. Bukti BAST, pengujian dan penutupan memiliki alur bukti tersendiri. [Bukti sesi](../sessions/20261220T093104Z-b8282163-project-summary.md).
