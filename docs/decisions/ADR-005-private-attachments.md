# ADR-005 Lampiran privat dan audit bisnis di lingkungan pengembangan

Lampiran permintaan mengikuti cakupan akses permintaan. Pemilik dapat menambah lampiran ketika statusnya draf atau perlu revisi. Lampiran proyek diperlakukan sebagai dokumen internal. Engineering Manager, Engineering Administration, Engineering Analyst, dan Leader yang ditugaskan dapat membacanya. Engineering Administration dan Leader yang ditugaskan dapat mengunggah selama inisiasi, survei, dan perencanaan. Satu lampiran terhubung ke satu permintaan atau proyek. Dokumen yang dibagikan kepada Client memerlukan aturan publikasi ketika fitur itu dibangun.

Aplikasi menyimpan PDF, PNG, dan JPEG hingga 20 MiB pada disk lokal privat setelah jenis berkas dan ClamAV lulus pemeriksaan. Unggahan menggunakan bagian `multipart/form-data`. Sidik SHA-256 bersama nama, induk, dan versi menentukan pengulangan yang idempoten. Unggahan yang berhasil menambah versi induk. Setiap unduhan memeriksa cakupan akses saat itu. Respons daftar lampiran hanya memuat metadata yang diperlukan pengguna.

Runtime CLI dapat menjalankan `clamscan`. Untuk PHP-FPM yang membatasi `proc_open`, `ENGINEERING_CLAMD_SOCKET` mengarahkan aplikasi ke socket Unix `clamd` yang dapat diakses oleh pool FPM. Pengelola server perlu menyiapkan basis tanda tangan terkini, `StreamMaxLength` dan `MaxFileSize` setidaknya 20 MiB, serta `AlertEncrypted` dan `AlertExceedsMax` pada daemon. Respons pemindai yang gagal atau tidak lengkap menghentikan unggahan. [Protokol ClamD](https://docs.clamav.net/manual/Usage/ClamdProtocol.html) · [Konfigurasi ClamD](https://docs.clamav.net/manual/Usage/Configuration.html)

Audit bisnis hanya mencakup kegiatan permintaan dan proyek yang dapat dilihat pembaca audit. Cakupan diterapkan sebelum paginasi. Riwayat memuat pelaku, aktivitas, waktu, jenis dan ID catatan, serta versi dan perubahan status jika tersedia. Alasan keputusan dan metadata penyimpanan tetap berada di catatan internal. Ketentuan retensi dan publikasi menunggu keputusan bisnis terkait.


## Rekonsiliasi source aktif · F10 · 19 Desember 2026

Lampiran OPE/Project pada route `/work` memakai purpose dan scope core yang berlaku. Administrator mengatur MIME PDF/PNG/JPEG yang diizinkan, batas per MIME, jumlah file, agregat, dan retensi. Backend menolak MIME policy duplikat. Unggah multi-file dilakukan per file supaya version fence tetap berurutan; hasil parsial mempertahankan form, sementara retry hanya mengirim item gagal. Riwayat menampilkan klasifikasi, supersession, audit reason, pengunggah dan tanggal retensi. Client tetap hanya melihat submission OPE miliknya; BAST OPE tetap untuk Engineering berwenang. Penerimaan browser, ClamD/FPM dan trial belum ditutup oleh perubahan source ini.


## Revisi F10.3 · report-upload2

Antrean bersama create OPE dan detail Project/OPE menyimpan identitas request per file, payload klasifikasi dan versi awal. Retry atas hasil ambigu mengirim request identik. Respons guard versi stale secara eksplisit membolehkan refresh versi dan retry dengan key sebelumnya yang belum tercatat. Response replay historis tidak menurunkan versi terkini. Berkas lain tetap diproses independen. Penolakan 422 yang terkonfirmasi dapat diabaikan, hasil ambigu tetap dapat direkonsiliasi di halaman yang sama. Draft create hanya tersimpan sekali dan retry melanjutkan draft itu.
