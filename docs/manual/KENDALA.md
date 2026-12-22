# Penanganan kendala

[Indeks manual](README.md) · [Memulai](MULAI.md)

Mulai dengan memastikan akun, proyek, nomor dokumen dan status benar. Jangan mengubah database/status, mematikan pemeriksaan keamanan atau meminta password petugas lain untuk melewati penolakan. Catat pesan yang tampil sebelum memuat ulang.

## E01 · Tidak dapat login atau akun nonaktif

**Pengguna:** periksa email, kata sandi dan apakah sesi browser memakai akun yang dimaksud. Gunakan pemulihan kata sandi yang tersedia. Jika akun nonaktif, hubungi Administrator.

**Administrator:** periksa status akun dan peran melalui Pengguna. Aktifkan hanya sesuai otorisasi organisasi. Jika pemulihan email tidak terkirim, minta operator memeriksa layanan email. Jangan membagikan daftar password atau membuat akun bersama.

## E02 · Verifikasi email belum selesai atau akun lama seharusnya tidak perlu verifikasi

Gunakan tautan verifikasi terbaru dan login dengan akun email yang sama. Jika Administrator telah menyetujui akses email, pengguna perlu login ulang. Untuk akun lama aktif yang belum diverifikasi, Administrator lain dapat memberi persetujuan individual dengan alasan dan konfirmasi kata sandinya; sesi/token akun sasaran akan dicabut.

Perubahan email memerlukan verifikasi ulang. Pilihan “tidak perlu verifikasi” pada pembuatan akun tidak menjadi pengecualian permanen untuk semua email berikutnya.

## E03 · Tautan verifikasi “Invalid signature”

Minta tautan terbaru, buka tautan utuh dari email, pastikan alamat HTTPS dan akun sesuai. Jangan memakai tautan terpotong, kedaluwarsa atau salinan HTML mentah yang mengandung bentuk seperti `amp;signature`. Jika tetap gagal, laporkan waktu kejadian dan pesan kepada operator untuk pemeriksaan origin/proxy/tanda tangan. Jangan menonaktifkan signature atau memasukkan URL bertoken ke dokumen publik/laporan bersama.

## E04 · Menu hilang, 403, atau dokumen tidak ditemukan/404

Periksa panduan peran, penugasan proyek, pemilik dokumen dan status akun. Peran tambahan tidak otomatis memberikan akses semua proyek dan tidak membolehkan self-approval. Untuk review pengajuan sendiri, gunakan petugas berbeda yang memang berwenang.

Administrator memeriksa akun/peran; Manager memeriksa penugasan Leader; Leader memeriksa keanggotaan/tugas/temuan. Refresh atau login ulang sesudah perubahan akses. Jangan mencoba ID dokumen lain untuk mencari akses. 404 dapat berarti dokumen tidak ada atau di luar cakupan Anda.

## E05 · Leader belum dapat membuat WBS atau “Belum ada WBS”

Periksa apakah proyek masih Survei. Leader perlu menyimpan survei, scope dan kriteria; Client pemilik proyek harus memilih Konfirmasi ruang lingkup. Setelah planning, Leader yang ditugaskan dapat membuat WBS. Akun Leader lain atau proyek yang tidak lagi dapat direncanakan dapat hanya baca.

Rencana/deviasi “Belum tersedia” juga dapat berarti baseline jadwal belum diisi atau total bobot tugas nol. “Progres terpublikasi belum tersedia” berarti Leader belum memublikasikan snapshot untuk Client.

## E06 · Konflik versi/409 atau tombol yang semula tersedia kemudian ditolak

Petugas lain mungkin mengubah data, status sudah berganti, atau prasyarat telah berubah. Simpan catatan input yang belum terkirim tanpa menyalin rahasia, muat ulang detail, bandingkan versi/status/riwayat, lalu ulangi hanya tindakan yang masih sah. Untuk penutupan, hitung ulang pemeriksaan/basis; untuk BAST, gunakan rilis dan PDF terkini.

Jika koneksi terputus setelah simpan, periksa apakah dokumen sudah tercatat sebelum membuat ulang. Jangan klik berulang atau mengganti nomor resmi semata-mata untuk melewati pesan duplikat. Catat waktu/nomor dokumen untuk pemeriksaan operator bila hasil tidak jelas.

## E07 · Validasi gagal/422 atau lampiran ditolak

Baca pesan di field dan ringkasan error. Periksa tanggal, angka positif, satuan, baris wajib, sisa alokasi serta bukti dari dokumen/proyek yang benar. Angka “tidak diketahui” tidak boleh diganti nol untuk melewati validasi.

Unggahan umum hanya PDF/PNG/JPEG maksimal 20 MB; BAST bertanda tangan harus PDF. Ekstensi harus sesuai isi. Gunakan file yang sah dan tidak dilindungi sehingga pemeriksaan yang diwajibkan dapat berjalan. Jika file ditolak keamanan, jangan menonaktifkan pemindai; minta pemilik menyediakan file bersih dan hubungi operator bila perlu.

## E08 · Terlalu banyak permintaan/429

Hentikan klik berulang dan tunggu sesuai petunjuk coba lagi/Retry-After, lalu lakukan satu percobaan. Upload dan tindakan autentikasi mempunyai batas tersendiri. API bisnis juga dibatasi; membuka banyak tab/refresh cepat dapat menambah permintaan. Jangan memakai akun lain untuk menghindari pembatasan. Jika terus terjadi saat penggunaan normal, laporkan waktu dan tindakan kepada operator.

## E09 · Sesi berakhir/401/419 atau konfirmasi kata sandi gagal

Login ulang dan muat ulang halaman. Pastikan konfirmasi memakai kata sandi akun yang sedang login. Jangan membagikan kata sandi Manager/Client/FA kepada petugas yang sedang mengerjakan formulir. Jika memakai beberapa akun untuk trial, gunakan profil browser terpisah agar identitas tidak tertukar.

Bila MFA diminta, selesaikan tantangan atau pemulihan resmi dengan kode privat Anda. Perubahan keamanan/peran dapat membatalkan sesi/token; jangan menganggap login lama masih berwenang.

## E10 · “Migrasi belum diterapkan”, pemindai/renderer belum tersedia, atau 503

Ini kesiapan lingkungan yang harus diperiksa operator, bukan kekurangan input pengguna. Laporkan modul dan teks pesan. Trial utama tidak boleh di-reset demi mengaktifkan fitur. Operator perlu menyiapkan penerapan schema/permission yang diizinkan, layanan pemindai, renderer PDF, storage atau layanan lain sesuai penyebab.

Manual ini tidak memberi instruksi menjalankan migrasi/database bersama. Siapkan dan tinjau rencana penerapan terpisah; jangan mengarang dokumen pengganti atau memakai persetujuan di luar aplikasi untuk membuat status seolah sudah lengkap.

## E11 · Dashboard kosong, angka berbeda, tampilan starter atau mixed content

Dashboard kosong dapat disebabkan scope, filter/tahun atau belum ada data. Client hanya melihat progres terpublikasi; Leader hanya proyek penugasan; cap perusahaan tidak diberikan kepada Leader. Periksa definisi SPP dialokasikan, penerimaan net dan actual PO: ketiganya berbeda.

Jika tampilan tetap starter/aset gagal, lakukan refresh penuh dan periksa versi aplikasi yang ditampilkan. Laporkan origin HTTPS, versi dan pesan console yang sudah disaring kepada operator. Mixed content berarti ada resource HTTP pada halaman HTTPS; operator memeriksa build/URL/proxy sesuai runbook. Jangan menonaktifkan proteksi mixed content browser atau mengganti koneksi menjadi HTTP.

## E12 · Hash/integritas berbeda, file hilang atau error server/500

Hentikan persetujuan/arsip/penutupan dokumen terkait. Catat nomor/versi, waktu, aksi, pesan dan request ID jika tersedia. Operator memeriksa log privat serta storage/backup yang berwenang. Jangan mengganti file arsip diam-diam atau mengubah hash agar dianggap cocok. Koreksi BAST memakai pengembalian/revisi formal; proyek closed belum memiliki alur buka kembali yang aktif.

Untuk error server umum, laporkan langkah yang dapat diulang tanpa menyertakan password, token, tautan verifikasi, isi `.env`, data pribadi atau dokumen perusahaan yang tidak diizinkan. Pengguna tidak perlu mengaktifkan debug publik.

## Format laporan bantuan

| Informasi | Isi yang aman |
| --- | --- |
| Waktu | Tanggal/jam dan zona waktu |
| Identitas pekerjaan | Peran, kode proyek, nomor/versi/status dokumen |
| Tindakan | Menu dan langkah terakhir |
| Hasil | Teks pesan/error, request ID bila ada |
| Harapan | Hasil yang semestinya menurut kasus manual |
| Bukti | Screenshot yang disaring dan dibagikan hanya kepada petugas berwenang |

Sebutkan apakah terjadi pada satu dokumen atau semua dokumen, dan apakah baru terjadi setelah perubahan peran/penugasan. Jangan memasukkan kredensial dalam laporan.
