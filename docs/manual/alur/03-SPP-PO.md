# SPP, Procurement eksternal dan PO

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Kendala umum](../KENDALA.md)

Berlaku untuk source handover1 setelah prasyarat akses dan kesiapan lingkungan terpenuhi. Nama tombol dapat mengikuti konteks daftar/detail; gunakan tindakan dengan tujuan yang sama pada dokumen yang benar.

<a id="k17"></a>

## K17 · Pencatatan SPP baru

**Pelaksana:** EA menyiapkan; tim Engineering meninjau bersama; Manager menyetujui isi.

**Siapkan:** Proyek belum closed/cancelled; item dari RAB approved tersedia.

**Langkah:** Buka **Operasional → SPP**. Pilih Project pencatatan dan Tahun Budget, lalu klik **Buka** dan **Tambah pencatatan SPP**. Isi nomor dan tanggal aktual. Tambahkan minimal satu item dari Project pencatatan. Tambahkan item RAB dari Project tersebut dan isi kuantitas aktual. Catat SPP tersendiri untuk Project lain. Bukti privat dipilih dari dokumen Project pencatatan.

**Hasil dan penyerahan:** Engineering Manager mengambil satu keputusan untuk seluruh isi SPP. Setelah disetujui, tiap Project dapat menggunakan baris miliknya untuk pencatatan PO. Actual cost bersumber dari PO.

**Jika terhenti:** Pastikan semua item berasal dari Tahun Budget yang sama, versi RAB tersedia, dan Project masih dapat diproses.

<a id="k18"></a>

## K18 · Persetujuan isi SPP

**Pelaksana:** Manager; EA/Analyst menyiapkan bahan dan tim Engineering meninjau bersama.

**Siapkan:** Isi aktif SPP dapat dibaca dan Manager bukan pembuat/pengoreksi sendiri.

**Langkah:** Periksa isi SPP satu kali bersama tim Engineering. Manager langsung memilih approve/return/reject pada versi aktif; EA melakukan koreksi yang disepakati. Hanya isi yang berubah perlu ditinjau dan disetujui ulang.

**Hasil dan penyerahan:** Persetujuan terikat isi, terpisah dari status serah terima. Catatan approval dan handoff tetap terpisah meski dituntaskan dalam satu rangkaian kerja. Approval biaya PO memerlukan approval isi terbaru seluruh SPP terkait.

**Jika terhenti / batas:** Approval isi dan tanggal/bukti handoff ke Procurement adalah dua catatan berbeda, tetapi tidak memerlukan rapat/antrean approval kedua. Jangan menganggap handoff sebagai approval atau memasukkan tanggal rencana sebagai tanggal SPP aktual.

<a id="k19"></a>

## K19 · Serah terima SPP ke Procurement

**Pelaksana:** EA → Procurement eksternal/Analyst.

**Siapkan:** Dokumen SPP dan bukti penerimaan siap; kode RAB masih sah.

**Langkah:** Buka SPP → serah terima. Isi tanggal diterima Procurement dan pilih bukti dari SPP yang sama, lalu simpan. Beri informasi kepada Analyst untuk follow-up.

**Hasil dan penyerahan:** Status submitted_to_procurement; tanggal masuk menjadi dasar antrean/umur SPP.

**Jika terhenti / batas:** Tanggal tidak boleh sebelum tanggal SPP atau di masa depan. Procurement tidak diberi akun aplikasi; penyerahan dokumen eksternal tetap kegiatan nyata di luar aplikasi.

<a id="k20"></a>

## K20 · Koreksi SPP sebelum atau setelah handoff

**Pelaksana:** EA → Manager/Analyst.

**Siapkan:** Alasan dan bukti koreksi tersedia; periksa alokasi PO yang sudah memakai item.

**Langkah:** Sebelum handoff gunakan edit yang tersedia. Sesudah handoff gunakan koreksi tercatat dengan alasan/bukti; bandingkan sebelum/sesudah dan periksa item aktif. Bila isi berubah, minta Manager menyetujui isi terbaru sebelum approval biaya PO terkait.

**Hasil dan penyerahan:** Riwayat koreksi dipertahankan; data bukan ditimpa tanpa jejak.

**Jika terhenti / batas:** Koreksi yang merusak kuantitas/alokasi PO yang telah ada ditolak. Jangan menghapus item historis untuk menyembunyikan PO atau mengulang handoff tanpa kebutuhan.

<a id="k21"></a>

## K21 · Pembatalan SPP

**Pelaksana:** EA → Analyst.

**Siapkan:** Ada alasan dan bukti resmi; alokasi PO yang masih mengikat telah ditinjau.

**Langkah:** Buka pembatalan SPP, pilih bukti, isi alasan dan simpan. Jika ditolak karena alokasi, selesaikan rekonsiliasi PO/sisanya dahulu melalui alur resmi. Periksa status dan riwayat pembatalan.

**Hasil dan penyerahan:** SPP cancelled tercatat dengan status sebelumnya dan bukti; kebutuhan tersisa tidak diperlakukan sebagai kebutuhan aktif.

**Jika terhenti / batas:** Tidak ada hard delete. Pembatalan SPP bukan pembatalan PO otomatis; aplikasi tetap memeriksa hubungan alokasi.

<a id="k22"></a>

## K22 · Follow-up dan pengadaan bertahap

**Pelaksana:** Analyst ↔ Procurement eksternal.

**Siapkan:** SPP sudah diserahkan dan masih mempunyai kebutuhan tersisa.

**Langkah:** Buka Antrean Procurement, pilih SPP, catat tanggal komunikasi, hasil/kendala, estimasi PO serta tindak lanjut berikutnya. Setelah PO diterima, catat per item/alokasi dan periksa waiting/partial/full pada SPP.

**Hasil dan penyerahan:** Kebutuhan dapat dipenuhi melalui beberapa alokasi PO; riwayat komunikasi dan umur tersedia.

**Jika terhenti / batas:** Full berdasarkan alokasi PO tidak berarti fisik sudah diterima. Jika antrean tidak menampilkan SPP yang sudah full, buka detail melalui SPP/PO terkait untuk riwayat.

<a id="k23"></a>

## K23 · Pencatatan PO resmi dan alokasi gabungan

**Pelaksana:** Analyst menyiapkan; tim Engineering meninjau bersama; Manager memutuskan.

**Siapkan:** Dokumen PO resmi tersedia; item SPP dapat dialokasikan dan scope seluruh proyek terkait sah.

**Langkah:** Buka Purchase Order → catat PO. Isi dokumen resmi, nomor/tanggal/vendor/mata uang dan bukti. Alokasikan kuantitas serta nilai ke setiap item SPP/WBS/proyek/tahun; periksa total.

**Hasil dan penyerahan:** PO operasional tersimpan. Satu PO dapat memuat banyak SPP; penelusuran per item tetap ada.

**Jika terhenti / batas:** Pencatatan PO belum menjadi actual sebelum keputusan biaya. Jangan menggandakan nomor resmi atau mengalokasikan lebih dari kebutuhan; jangan membuat PO fiktif untuk mengisi actual.

<a id="k24"></a>

## K24 · Persetujuan biaya PO dan overbudget

**Pelaksana:** Analyst menyiapkan; Manager memutuskan setelah review bersama.

**Siapkan:** Seluruh isi SPP terkait sudah approved; versi biaya lengkap dan tidak terhalang temuan kritis.

**Langkah:** Analyst menyiapkan dokumen PO resmi, alokasi, nilai net, diskon/biaya tambahan, perlakuan PPN, kurs dan bukti untuk diperiksa bersama. Manager yang bukan pembuat/pengaju langsung memutuskan versi biaya yang sama. Tinjau ledger dan peringatan setelah keputusan; tidak ada paraf teknis tambahan setelahnya.

**Hasil dan penyerahan:** Approved mencatat actual sekali pada tahun terbit PO. Overbudget memberi flag/audit/notifikasi tanpa menambah budget atau otomatis memblokir PO.

**Jika terhenti / batas:** PPN dapat dikreditkan dikecualikan dari biaya; yang tidak dapat dikreditkan termasuk beban. Kurs dikunci saat approval; IDR dibulatkan Half-Up 0 desimal, valas 2 desimal. GR/invoice tidak menambah actual kedua.

<a id="k25"></a>

## K25 · Revisi nilai atau kurs PO

**Pelaksana:** Analyst → Manager.

**Siapkan:** PO memiliki basis versi aktif; dokumen revisi/alasan/bukti resmi tersedia.

**Langkah:** Ajukan versi biaya baru dari PO terkait, isi nilai/kurs yang benar dan kirim keputusan. Manager memutuskan; sesudah approved periksa delta ledger dan dampak sumber aset.

**Hasil dan penyerahan:** Versi approved lama tetap berlaku selama revisi pending/rejected; perubahan disimpan sebagai sejarah/delta setelah disetujui.

**Jika terhenti / batas:** Semua revisi nilai/kurs melalui keputusan baru. Kuantitas/komposisi tidak diubah melalui revisi biaya: gunakan pembatalan sisa dan PO pengganti. Periode biaya tetap tahun terbit PO.

<a id="k26"></a>

## K26 · Pembatalan sisa PO

**Pelaksana:** Analyst menyiapkan rekonsiliasi → Manager bukan pembuat/pengaju membatalkan.

**Siapkan:** Alasan/bukti resmi, kuantitas penerimaan net dan biaya aktif sudah direkonsiliasi.

**Langkah:** Analyst menyiapkan bukti dan rekonsiliasi. Manager membuka tindakan pembatalan pada PO, periksa bagian sudah diterima dan sisanya, unggah bukti/alasan dan konfirmasi. Tinjau ledger/realisasi serta kebutuhan SPP yang kembali tersisa bila relevan.

**Hasil dan penyerahan:** Sisa dibalik secara tercatat; nilai proporsional bagian diterima tetap dipertahankan.

**Jika terhenti / batas:** Review penerimaan/retur pending harus dituntaskan dahulu. Manager pembuat PO/pengaju revisi tidak dapat membatalkan sendiri. Pembatalan bukan penghapusan actual seluruh PO. Penerimaan baru atas PO cancelled ditolak; retur tetap mengikuti penerimaan asal dan aturan yang ditampilkan. Jangan memalsukan retur untuk menghapus biaya.

## Rujukan

[ADR-009](../../decisions/ADR-009-spp-registration.md) · [ADR-010](../../decisions/ADR-010-po-recording.md) · [ADR-034](../../decisions/ADR-034-po-cost-ledger-and-reconciliation.md)
