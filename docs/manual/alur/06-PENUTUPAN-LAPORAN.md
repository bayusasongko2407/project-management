# Penutupan dan pemantauan

[Indeks manual](../README.md) · [Kendala umum](../KENDALA.md)

Berlaku untuk source handover1 setelah prasyarat akses dan kesiapan lingkungan terpenuhi. Nama tombol dapat mengikuti konteks daftar/detail; gunakan tindakan dengan tujuan yang sama pada dokumen yang benar.

<a id="k45"></a>

## K45 · Penutupan tanpa kewajiban tersisa

**Pelaksana:** Leader → Manager.

**Siapkan:** BAST final archived; SPP/PO/pengiriman/retur tuntas/dibatalkan, ledger/aset cocok dan dokumen lengkap.

**Langkah:** Buka Penyelesaian → Penutupan. Periksa daftar blocker dan nyatakan dokumen pelengkap lengkap. Isi alasan dan ajukan. Manager berbeda dari pengaju memeriksa basis, alasan serta daftar pengecualian kosong, kemudian memutuskan dengan kata sandi.

**Hasil dan penyerahan:** Approved mengubah proyek menjadi closed. Analyst/EA/FA bukan tahap review wajib; bantuan diminta hanya bila ada kekurangan tertentu.

**Jika terhenti / batas:** Jika ada blocker, selesaikan pada modul asal lalu muat ulang pemeriksaan. BAST saja tidak menutup proyek otomatis.

<a id="k46"></a>

## K46 · Penutupan dengan pengecualian

**Pelaksana:** Leader → Manager → PIC.

**Siapkan:** Hanya kewajiban yang diperbolehkan D24 tersisa; tidak ada blocker integritas/fisik/ledger.

**Langkah:** Tandai dokumen pelengkap belum lengkap bila sesuai, unggah bukti pengecualian lalu muat ulang basis. Untuk setiap kewajiban isi alasan, PIC aktif, tenggat dan bukti. Minor mengikuti PIC/tenggat temuan yang disepakati. Ajukan seluruh daftar, bukan sebagian. Manager menyetujui/menolak daftar utuh melalui keputusan penutupan.

**Hasil dan penyerahan:** Proyek dapat closed dengan kewajiban tercatat yang tetap terbuka untuk ditindaklanjuti.

**Jika terhenti / batas:** Yang boleh: minor belum lewat tenggat, administrasi Procurement, dokumen pelengkap non-BAST, finalisasi admin/nilai aset. Kebutuhan SPP/pengiriman/retur, temuan kritis, ledger mismatch dan alokasi aset berlebih tetap memblokir.

<a id="k47"></a>

## K47 · Pengajuan penutupan dikembalikan atau basis berubah

**Pelaksana:** Manager → Leader.

**Siapkan:** Pengajuan submitted; daftar/bukti/prasyarat perlu diperbaiki atau sudah berubah.

**Langkah:** Manager pilih kembalikan dengan alasan/kata sandi. Leader membaca alasan, memperbaiki modul asal dan bukti/PIC/tenggat lalu memuat ulang pemeriksaan dan mengajukan kembali.

**Hasil dan penyerahan:** Keputusan lama tersimpan; pengajuan baru memakai basis terbaru.

**Jika terhenti / batas:** Jangan mengirim approval dari halaman lama berulang. Tidak boleh menyetujui data yang sudah berubah atau bukti yang tidak cocok.

<a id="k48"></a>

## K48 · Tindak lanjut dan penyelesaian kewajiban setelah closed

**Pelaksana:** PIC → Manager pemeriksa.

**Siapkan:** Kewajiban berasal dari penutupan approved dan belum fulfilled; akun berwenang.

**Langkah:** Buka detail pengajuan/kewajiban. PIC/Manager mencatat perkembangan dengan catatan dan file. PIC mengajukan penyelesaian; Manager berbeda dari pengaju memeriksa bukti lalu memverifikasi atau mengembalikan. Untuk minor, selesaikan perbaikan dan verifikasi Leader melalui modul temuan terlebih dahulu.

**Hasil dan penyerahan:** Kewajiban menjadi fulfilled setelah review yang sah; riwayat dan file tetap ada.

**Jika terhenti / batas:** Setiap tindakan tindak lanjut wajib catatan/bukti. Pernyataan administrasi selesai tidak otomatis memverifikasi nilai aset atau membuat actual. Closed tidak mengizinkan transaksi fisik baru.

<a id="k49"></a>

## K49 · Mengganti PIC, tenggat dan menangani keterlambatan

**Pelaksana:** Manager → PIC baru.

**Siapkan:** Kewajiban approved masih terbuka dan alasan perubahan/bukti tersedia.

**Langkah:** Pada tindak lanjut pilih ubah PIC/tenggat, pilih petugas aktif terlingkup, isi tanggal baru dan catatan/bukti. Periksa indikator terlambat dan prioritaskan penyelesaian. Untuk minor, PIC harus Member proyek dan tenggat tidak diperpanjang.

**Hasil dan penyerahan:** Perubahan tercatat; tanggung jawab berikutnya mengikuti PIC terbaru.

**Jika terhenti / batas:** Tenggat yang lewat tidak otomatis menyelesaikan kewajiban. Minor yang terlambat setelah closed tetap dicatat/ditindaklanjuti, bukan disembunyikan dengan memperpanjang batas 14 hari.

<a id="k50"></a>

## K50 · Membaca KPI biaya dan proyeksi

**Pelaksana:** Manager/Analyst atau Leader dalam scope.

**Siapkan:** Schema biaya siap dan transaksi sumber tersedia.

**Langkah:** Buka Ringkasan, pilih tahun, cari proyek atau filter overbudget dan buka detail proyek untuk drill-down. Bandingkan B, A, available, exposure diketahui/tidak diketahui serta cap bila berwenang.

**Hasil dan penyerahan:** Manager/Analyst membaca perusahaan; Leader hanya proyek penugasannya dan tidak menerima cap perusahaan.

**Jika terhenti / batas:** Available=B−A. P tidak mengurangi available; forecast=A+P hanya lengkap bila seluruh estimasi diketahui. ILUSTRASI dalam juta IDR: B=100, A=60, P=20 → available=40, forecast=80; jangan mengurangkan PO yang sama dua kali. B nol membuat persentase belum tersedia.

<a id="k51"></a>

## K51 · Laporan umur SPP dan ekspor

**Pelaksana:** Analyst.

**Siapkan:** SPP/handoff dan cakupan laporan tersedia sesuai izin.

**Langkah:** Buka Laporan → umur SPP Procurement. Atur tanggal/filter yang tersedia, periksa daftar serta kebutuhan tersisa, kemudian ekspor CSV. Cocokkan hasil ekspor dengan filter yang sama sebelum membagikannya kepada penerima berwenang.

**Hasil dan penyerahan:** Ekspor mengikuti filter/scope laporan dan riwayat SPP.

**Jika terhenti / batas:** Umur SPP bukan lama barang belum diterima. Dashboard biaya adalah posisi kini menurut tahun, bukan laporan historis as-of; ekspor laporan lain tidak otomatis tersedia.

<a id="k52"></a>

## K52 · Notifikasi, audit dan pelacakan keputusan

**Pelaksana:** Semua peran untuk inbox sendiri; Manager/Analyst untuk Audit Bisnis; Administrator untuk Audit Akun.

**Siapkan:** Akun mempunyai hak melihat subjek yang dirujuk saat ini.

**Langkah:** Buka Notifikasi dan pilih kategori. Baca perubahan dan buka dokumen terkait melalui menu yang berwenang. Tandai dibaca setelah diperiksa. Bila perlu telusuri keputusan pada riwayat dokumen atau audit sesuai peran.

**Hasil dan penyerahan:** Inbox/riwayat membantu penyerahan pekerjaan dan penelusuran pelaku/versi/alasan.

**Jika terhenti / batas:** Menandai dibaca bukan approval. Akses notifikasi dapat berubah setelah penugasan/peran berubah. Pengingat terjadwal tergantung konfigurasi operator dan tidak menggantikan pemeriksaan daftar kewajiban.

## Rujukan

[ADR-036](../../decisions/ADR-036-final-bast-and-closeout.md) · [ADR-037](../../decisions/ADR-037-role-financial-dashboard.md) · [ADR-016](../../decisions/ADR-016-operational-reporting.md)
