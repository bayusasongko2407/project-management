# Perencanaan, progres dan anggaran

[Indeks manual](../README.md) · [Kendala umum](../KENDALA.md)

Berlaku untuk source handover1 setelah prasyarat akses dan kesiapan lingkungan terpenuhi. Nama tombol dapat mengikuti konteks daftar/detail; gunakan tindakan dengan tujuan yang sama pada dokumen yang benar.

<a id="k08"></a>

## K08 · Survei dan konfirmasi scope

**Pelaksana:** Leader → Client.

**Siapkan:** Proyek initiated/survey; Leader yang ditugaskan dan Client pemilik aktif.

**Langkah:** Leader membuka proyek, menyimpan survei, scope dan kriteria penerimaan. Client membaca hasil pada proyek sendiri; jika sesuai pilih Konfirmasi ruang lingkup. Jika belum sesuai, selaraskan survei dahulu.

**Hasil dan penyerahan:** Proyek dapat masuk planning dan kontrol perencanaan tersedia bagi Leader yang benar.

**Jika terhenti / batas:** WBS kosong saat status Survei dapat berarti konfirmasi Client belum dilakukan. Persetujuan request bukan konfirmasi scope.

<a id="k09"></a>

## K09 · Menyusun satu rencana proyek: WBS, Tugas, dan Milestone

**Pelaksana:** Leader → Member.

**Siapkan:** Scope telah dikonfirmasi; proyek pada status yang mengizinkan perencanaan.

**Langkah:** Kebutuhan yang dituju adalah satu form **Rencana Proyek**: pilih proyek sekali, lalu isi beberapa baris WBS, Tugas, dan Milestone. Tugas/Milestone dapat menunjuk WBS yang dibuat di form yang sama. Penanggung jawab tugas (D27) dapat berupa Project Leader proyek, Leader lain yang memiliki akses proyek, atau Member proyek. Tinjau ringkasan lalu simpan sekali. Urutan pengisian: WBS → Tugas → Milestone; baseline jadwal dapat diisi pada bagian Perencanaan yang sama.

**Hasil dan penyerahan:** Satu pengiriman menyimpan seluruh baris rencana atau tidak menyimpan apa pun; tugas yang ditugaskan tampil pada pekerjaan Member.

**Jika terhenti / batas:** D26/D27 belum diimplementasikan. UI sekarang masih memiliki editor terpisah dan hanya menerima Member aktif proyek sebagai penanggung jawab; penyimpanan bertahap bukan satu pengiriman atomik. Record tetap berbeda; kode WBS unik per proyek, rujukan harus satu proyek dan dependensi bebas siklus. Leader tidak boleh memverifikasi progresnya sendiri. Total bobot nol membuat progres fisik belum tersedia.

<a id="k10"></a>

## K10 · Menambah atau mencabut Member

**Pelaksana:** Leader → Member.

**Siapkan:** Akun Member aktif dan proyek masih mengizinkan perubahan anggota.

**Langkah:** Buka daftar anggota. Tambah petugas yang diperlukan; sebelum mencabut, tinjau tugas/temuan terbuka dan alihkan pekerjaan melalui kontrol yang tersedia. Cabut keanggotaan dengan alasan, lalu periksa daftar terbaru.

**Hasil dan penyerahan:** Akses baru mengikuti keanggotaan saat ini; sejarah tugas/temuan tidak dihapus.

**Jika terhenti / batas:** Pencabutan tidak memindahkan tugas/temuan otomatis dan tidak menghapus akses sah dari peran lain.

<a id="k11"></a>

## K11 · Laporan progres diterima atau dikembalikan

**Pelaksana:** Member → Leader.

**Siapkan:** Tugas ditugaskan ke Member tersebut.

**Langkah:** Member membuka Pekerjaan Saya dan mengirim tanggal kerja, progres serta catatan/bukti. Leader meninjau hasil; verifikasi jika sesuai atau kembalikan dengan alasan. Member memperbaiki dan mengajukan lagi.

**Hasil dan penyerahan:** Progres terverifikasi menjadi dasar progres fisik; verifikasi parsial memungkinkan laporan berikutnya, verifikasi100% menyelesaikan tugas.

**Jika terhenti / batas:** Persentase yang baru dilaporkan belum sama dengan terverifikasi. Dependensi jadwal tidak otomatis melarang pencatatan kerja aktual.

<a id="k12"></a>

## K12 · Baseline jadwal dan publikasi Client

**Pelaksana:** Leader → Client.

**Siapkan:** Tugas berbobot dan scope terkonfirmasi; kurva rencana disiapkan bila diperlukan.

**Langkah:** Dari area Perencanaan yang sama, Leader mengisi baseline tanggal/persentase kumulatif dengan alasan. Periksa progres rencana dan deviasi, lalu publikasikan snapshot progres terverifikasi untuk Client. Client membaca publikasi terbaru pada proyek sendiri.

**Hasil dan penyerahan:** Client melihat snapshot waktu publikasi, bukan seluruh perubahan internal. Deviasi memakai terverifikasi dikurangi rencana dalam poin persentase.

**Jika terhenti / batas:** Tanpa baseline atau bobot, nilai rencana/deviasi dapat belum tersedia; jangan mengisi angka progres fiktif. Publikasi perlu diulang untuk memperbarui tampilan Client.

<a id="k13"></a>

## K13 · Menyusun dan mengajukan RAB

**Pelaksana:** Leader; ditinjau bersama Analyst dan tim Engineering.

**Siapkan:** WBS/kode dan tahun pendanaan tersedia; Leader mempunyai hak proyek.

**Langkah:** Buka RAB, buat draf dan isi kode/baris, kuantitas, harga serta tahun pendanaan. Proyek lintas tahun dipisah per tahun kalender. Sebelum diajukan, bahas bersama tim Engineering dalam rapat kerja dan catat versi, isu, PIC serta tenggat. Analyst dapat menyiapkan pemeriksaan pada rapat yang sama.

**Hasil dan penyerahan:** RAB siap untuk rekomendasi Analyst; jumlah dihitung aplikasi. Analyst dan Manager dapat menuntaskan rekomendasi serta keputusan pada rapat yang sama.

**Jika terhenti / batas:** Tahun anggaran Jan–Des, mata uang dasar IDR. Pengajuan belum menjadi budget approved atau saldo yang dapat dipakai untuk item SPP.

<a id="k14"></a>

## K14 · Review dan keputusan RAB

**Pelaksana:** Leader + Analyst + Manager dalam rapat Engineering bila tersedia.

**Siapkan:** RAB under_review; cap tahun terkait telah disiapkan. Analyst dan Manager hadir pada satu rapat keputusan bila memungkinkan.

**Langkah:** Bahas nilai, kode/tahun, cap dan selisih versi satu kali dalam rapat Engineering. Analyst mencatat rekomendasi; Manager langsung memutuskan versi yang sama: approve, return atau reject. Catat alasan dan tindak lanjut sekali. Leader merevisi hanya butir yang dikembalikan/berubah.

**Hasil dan penyerahan:** Approved membekukan snapshot; return/reject disertai alasan dan riwayat. Tindakan Analyst dan Manager tetap dicatat, tetapi tidak perlu menjadi rapat/putaran review berbeda.

**Jika terhenti / batas:** Manager pembuat/pengaju tidak dapat memutuskan sendiri. Jika cap belum ada/tidak cukup, perbaiki cap atau alokasi secara sah sebelum approval; batas cap RAB berbeda dari soft warning PO.

<a id="k15"></a>

## K15 · Revisi RAB atau kendala plafon lintas tahun

**Pelaksana:** Leader + Analyst; Manager memutuskan revisi.

**Siapkan:** Versi asal dan alasan perubahan jelas; anggaran tiap tahun tersedia.

**Langkah:** Buat draf revisi dari versi yang mengizinkan revisi, perbaiki baris/tahun dan bandingkan selisih. Tinjau revisi pada rapat Engineering berikutnya atau rapat khusus bila mendesak; Analyst merekomendasikan dan Manager memutuskan. Manager mengubah plafon dengan alasan sesuai otoritas; periksa riwayat cap.

**Hasil dan penyerahan:** Approved lama tetap historis; versi baru berlaku setelah keputusan yang sah.

**Jika terhenti / batas:** Approval lintas tahun tidak diterapkan sebagian jika salah satu tahun gagal. Sisa cap belum dialokasikan bukan available budget setelah actual.

<a id="k16"></a>

## K16 · Delegasi otoritas RAB

**Pelaksana:** Manager pemberi → Manager penerima.

**Siapkan:** Kedua akun Manager aktif dan sudah berwenang; proyek/periode jelas.

**Langkah:** Buka kontrol DoA RAB, pilih penerima lain, proyek, waktu mulai/selesai dan alasan; konfirmasi kata sandi. Penerima memilih otoritas tersebut saat keputusan RAB. Pemberi dapat mencabut dengan alasan/kata sandi.

**Hasil dan penyerahan:** Penerbitan, penggunaan dan pencabutan dicatat; keputusan menyimpan pelaku serta konteks otoritas.

**Jika terhenti / batas:** DoA kedaluwarsa/dicabut/perubahan akun yang membatalkan bukti ditolak. Tidak memberi role baru, tidak berlaku untuk SPP/PO/BAST dan tidak membolehkan pengaju menyetujui sendiri.

## Rujukan

[ADR-006](../../decisions/ADR-006-project-planning.md) · [ADR-031](../../decisions/ADR-031-rab-approval-and-annual-cap.md) · [ADR-033](../../decisions/ADR-033-rab-authority-delegation.md)
