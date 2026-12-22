# Penerimaan, retur dan aset

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Kendala umum](../KENDALA.md)

Berlaku untuk source handover1 setelah prasyarat akses dan kesiapan lingkungan terpenuhi. Nama tombol dapat mengikuti konteks daftar/detail; gunakan tindakan dengan tujuan yang sama pada dokumen yang benar.

<a id="k27"></a>

## K27 · Penerimaan sebagian atau seluruh alokasi

**Pelaksana:** Member → Leader → EA.

**Siapkan:** PO/alokasi proyek tersedia; barang/jasa benar-benar diterima dan bukti siap.

**Langkah:** Buka Material → Penerimaan & retur. Pilih PO, isi nomor/tanggal/kondisi/kuantitas per alokasi, unggah bukti lalu kirim. Leader membandingkan dokumen dan fisik serta memverifikasi. EA dapat menambahkan bukti administrasi sesuai izin.

**Hasil dan penyerahan:** Hanya penerimaan verified mengubah kuantitas terverifikasi; parsial menyisakan kuantitas untuk penerimaan berikutnya.

**Jika terhenti / batas:** Tanggal tidak sebelum PO; jumlah positif tidak melebihi sisa. Nomor dokumen duplikat pada PO/proyek ditolak. Tidak ada tambahan actual dari receipt.

<a id="k28"></a>

## K28 · Retur dari penerimaan terverifikasi

**Pelaksana:** Member → Leader.

**Siapkan:** Penerimaan asal verified pada proyek/PO yang sama, sisa yang dapat diretur cukup.

**Langkah:** Pilih tindakan retur dan penerimaan asal. Isi nomor/tanggal, alasan, kuantitas/kondisi serta bukti. Leader memeriksa dan memverifikasi atau menolak.

**Hasil dan penyerahan:** Retur verified mengurangi penerimaan net dan dapat membuka kebutuhan pengiriman kembali.

**Jika terhenti / batas:** Tanggal retur tidak sebelum penerimaan asal dan jumlah tidak melebihi sisa returnable. Retur tidak mem-posting actual baru atau membalik biaya secara otomatis.

<a id="k29"></a>

## K29 · Penerimaan/retur ditolak

**Pelaksana:** Leader → Member.

**Siapkan:** Dokumen pending_review dan pemeriksa bukan pencatat.

**Langkah:** Leader membaca bukti/kuantitas, memilih tolak dengan alasan. Member membaca hasil dan mencatat dokumen pengganti yang benar sesuai kontrol tersedia; gunakan nomor yang sah dan referensi yang jelas.

**Hasil dan penyerahan:** Dokumen rejected tetap historis, tidak ikut saldo penerimaan verified.

**Jika terhenti / batas:** Jangan mengubah status rejected menjadi verified melalui edit langsung. Hindari membuat berulang dokumen yang sama tanpa memahami sebab penolakan.

<a id="k30"></a>

## K30 · ETA dan pengiriman terlambat

**Pelaksana:** Analyst → Leader/Member.

**Siapkan:** Alokasi PO tersedia dan informasi terbaru dari Procurement/vendor diperoleh.

**Langkah:** Buka pengiriman/alokasi terkait, catat ETA dan alasan perubahan. Bandingkan ETA terakhir dengan penerimaan net terverifikasi, lalu tindak lanjuti sisa.

**Hasil dan penyerahan:** Riwayat ETA dan indikator keterlambatan mengikuti alokasi yang belum selesai diterima.

**Jika terhenti / batas:** ETA adalah estimasi, bukan bukti receipt. Pengingat otomatis juga bergantung scheduler operator; jangan menunggu notifikasi untuk kewajiban yang sudah diketahui.

<a id="k31"></a>

## K31 · Proyek tanpa aset atau dengan aset teknis

**Pelaksana:** Leader → FA → FA pemeriksa.

**Siapkan:** Dampak aset proyek sudah diperiksa.

**Langkah:** Leader menetapkan applicable bila menghasilkan/modifikasi aset, atau not_applicable dengan alasan. Untuk applicable, FA mencatat aset dan bukti; FA lain memverifikasi teknis. Koreksi memakai alasan dan riwayat.

**Hasil dan penyerahan:** Prasyarat aset teknis tersedia untuk handover; proyek N/A tidak memerlukan aset fiktif.

**Jika terhenti / batas:** Tidak boleh mengaku N/A hanya untuk melewati aset yang nyata. Aset diidentifikasi belum sama dengan verified; pencatat/pengoreksi tidak memverifikasi sendiri.

<a id="k32"></a>

## K32 · Alokasi dan verifikasi nilai aset

**Pelaksana:** FA pengalokasi → FA pemeriksa independen.

**Siapkan:** Aset proyek terkait, sumber actual PO eligible positif dan reconciled; bukti aset tersedia.

**Langkah:** Buka nilai aset, pilih sumber dari proyek sama dan masukkan nilai atribusi per sumber. Simpan dengan alasan. Petugas independen membuka basis terbaru, memeriksa bukti dan memverifikasi nilai setelah teknis verified.

**Hasil dan penyerahan:** Nilai aset teratribusi tanpa menambah actual. Rekap menampilkan sumber, allocated dan available.

**Jika terhenti / batas:** Batas sumber berlaku lintas semua aset. Aset tanpa sumber eligible tetap dapat dicatat teknis; nilai unallocated tidak boleh diklaim verified/kapitalisasi.

<a id="k33"></a>

## K33 · Nilai sumber berubah atau alokasi tidak cocok

**Pelaksana:** FA → Analyst/Manager bila perlu.

**Siapkan:** Ada perubahan PO, peringatan source_changed/overallocated/invalid_source atau rekonsiliasi gagal.

**Langkah:** Periksa riwayat sumber PO dan nilai aktif, lalu bandingkan alokasi semua aset. Koreksi alokasi beralasan terhadap sumber terbaru dan minta pemeriksa independen memverifikasi kembali. Jika ledger/sumber rusak, laporkan untuk rekonsiliasi; jangan membuat sumber manual.

**Hasil dan penyerahan:** Sejarah dan verifikasi lama tetap tersimpan; status baru menjelaskan perlunya koreksi.

**Jika terhenti / batas:** Overallocated dan ledger tidak cocok memblokir penutupan. Menutup notifikasi atau menyatakan administrasi selesai tidak memperbaiki sumber/nilai otomatis.

## Rujukan

[ADR-011](../../decisions/ADR-011-material-receipts.md) · [ADR-012](../../decisions/ADR-012-delivery-estimates.md) · [ADR-013](../../decisions/ADR-013-project-asset-register.md) · [ADR-035](../../decisions/ADR-035-asset-po-value-allocation.md)
