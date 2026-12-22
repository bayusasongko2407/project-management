# ADR-006 WBS, tugas dan milestone proyek

Perencanaan dapat diubah setelah Client mengonfirmasi scope. Leader yang ditugaskan membuat WBS, tugas, dependensi, dan milestone. Kode WBS unik per proyek dan dipertahankan setelah dibuat. Tugas hanya berada pada WBS paling bawah. Induk WBS, pendahulu tugas, dan kaitan milestone harus berasal dari proyek yang sama. Perubahan struktur dikunci per proyek dan siklus ditolak.

Project Member melaporkan progres tugas yang ditugaskan kepadanya dengan tanggal kerja, catatan, dan bukti privat opsional. Leader yang ditugaskan memverifikasi laporan atau mengembalikannya dengan alasan. Progres verifikasi parsial membuka laporan berikutnya. Verifikasi 100% menyelesaikan tugas. Dependensi menggambarkan hubungan jadwal. Pencatatan kerja aktual tetap dapat dilakukan saat pendahulu belum selesai.

Progres fisik dihitung dari jumlah bobot dikalikan progres terverifikasi, dibagi total bobot tugas pada WBS paling bawah. Tugas yang belum diverifikasi berkontribusi nol. Total bobot nol menghasilkan nilai kosong. Aplikasi menyimpan bobot dan persentase sebagai bilangan bulat dalam satuan seperseratus untuk menjaga presisi. Biaya dan milestone tidak ikut membobotkan progres fisik.

Leader dapat memublikasikan snapshot persentase terverifikasi untuk Client pemilik proyek. Publikasi menyimpan persentase dan waktu, sehingga perubahan internal berikutnya tidak mengubah tampilan Client sampai publikasi berikutnya. Progres rencana dan deviasi jadwal tetap kosong sampai tersedia baseline jadwal yang disetujui atau kurva eksplisit.

## Baseline jadwal eksplisit pada development

Leader yang ditugaskan dapat memasukkan tanggal target dan persentase kumulatif dari 0 sampai 100 setelah scope dikonfirmasi. Antara dua tanggal, aplikasi melakukan interpolasi linear per hari kalender dan membulatkan ke seperseratus persen. Sebelum titik pertama rencana bernilai 0, setelah titik terakhir 100. Tanggal acuan memakai Asia/Jakarta. Deviasi adalah progres terverifikasi dikurangi progres rencana dalam poin persentase. Proyek lama tanpa kurva tetap menampilkan rencana kosong. Deviasi juga kosong jika belum ada bobot tugas.

Setiap penyimpanan memerlukan alasan, versi kurva yang sedang dibaca dan izin perencanaan proyek. Snapshot lama tetap tersimpan dan audit mencatat aktor serta versi. Manager dapat mengganti Leader proyek aktif dengan alasan dan versi proyek. Penugasan pada permintaan asal ikut berubah. Hak akses lain yang sah tetap ditentukan oleh peran dan keanggotaan pengguna. Mekanisme ini berlaku dalam workflow development.

Leader dapat mencabut keanggotaan proyek yang belum ditutup dengan alasan dan versi proyek. Tugas dan temuan mempertahankan penugasan historis. Leader dapat mengalihkan pekerjaan yang masih terbuka melalui alur tugas atau punch list yang sudah tersedia. Permintaan baru memakai cakupan keanggotaan terkini. Pengguna dengan peran lain yang sah tetap mengikuti cakupan peran tersebut.

## Petunjuk prasyarat pada UI · 14 Desember 2026

Pada status initiated, Leader diminta menyimpan survei, scope, dan kriteria penerimaan. Pada status survey, panel perencanaan menjelaskan bahwa Client pemilik proyek harus memilih Konfirmasi ruang lingkup sebelum tombol WBS/tugas/milestone tersedia. Client mendapat penjelasan pada tindakan konfirmasinya. Status di luar planning/ready_to_execute/in_progress dan Leader yang tidak ditugaskan mendapat petunjuk akses baca. Tidak ada perubahan permission, alur status, atau bypass konfirmasi Client.

## Endpoint core aktif · 19 Desember 2026

D26/D27/D36 dan ADR-041 mengatur rencana OPE/Project melalui `HierarchicalPlan` pada `/api/v1/core/{kind}/{id}/plan`. Scope object terpisah, referensi dalam batch divalidasi atomik, bobot lokal dijumlahkan saat aktivasi dan progres rollup dibulatkan pada akar. Dasar usulan bobot merata, jumlah tugas atau durasi disimpan dalam snapshot bersama nilai final manual. Task menunggu review harus diselesaikan sebelum penghapusan dari rencana atau penonaktifan baseline. Assignee dan reviewer mengikuti scope active dengan larangan verifikasi diri. Rute di bagian historis di atas merupakan konteks legacy. Lihat roadmap untuk gap milestone–WBS dan tampilan histori/variance.

## Kurva jadwal dan histori core · 19 Desember 2026

Rilis planning2 menambahkan relasi milestone ke WBS satu object dalam batch rencana, opsional agar record lama dapat dipertahankan. Relasi menggunakan foreign key nullable dan validasi referensi pada batch yang sama. Klien lama yang tidak mengirim `node_key` mempertahankan kaitan existing; null melepaskannya secara eksplisit.

Kurva jadwal eksplisit memakai `schedule_points` pada PUT rencana core, dengan aturan kumulatif/interpolasi legacy yang sama. Array kosong menghapus kurva; field tidak dikirim mempertahankan kurva sebelumnya. Kurva, tanggal acuan, progres dan deviasi tersimpan pada snapshot revisi. Progres rencana dan deviasi untuk rencana aktif dihitung dari kurva pada tanggal Jakarta. Milestone menampilkan deviasi hari aktual terhadap rencana. Histori daftar dan snapshot versi tersedia melalui dua GET terlingkup; histori lama yang tidak memiliki kurva tetap terbaca.
