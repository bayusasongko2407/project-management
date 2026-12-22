# Manual Engineering Analyst / Cost Control

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Mulai menggunakan](../MULAI.md)

Peran akun: `engineering_analyst`. Meninjau RAB, mengikuti pengadaan eksternal, mencatat PO dan menganalisis biaya.

## Prasyarat dan cakupan

Akun aktif, ketentuan email/MFA terpenuhi dan izin peran tersedia. Penugasan serta status dokumen tetap menentukan tindakan. Fitur baru mengikuti kesiapan schema trial yang dijelaskan pada indeks manual.

## Menu yang digunakan

Review & persetujuan RAB, Anggaran Tahunan sesuai akses baca, Antrean Procurement, Purchase Order, Laporan, Ringkasan, Audit Bisnis dan Notifikasi.

## Langkah kerja

### 1. Review RAB

Bawa pemeriksaan WBS/kode, kuantitas/harga, pembagian tahun dan selisih revisi ke rapat Engineering bersama Leader. Catat rekomendasi sekali; Manager memutuskan versi yang sama. Jika perlu revisi, sebutkan koreksi, PIC dan tenggat. Rekomendasi bukan persetujuan akhir.

### 2. Follow-up Procurement

Buka SPP yang sudah diserahkan dan masih memiliki kebutuhan tersisa. Catat komunikasi, kendala, estimasi serta tanggal tindak lanjut berikutnya. Procurement eksternal tidak login; hasil komunikasi dicatat oleh Analyst.

### 3. PO resmi dan biaya

Catat PO berdasarkan dokumen resmi: nomor/tanggal/vendor/mata uang dan alokasi item SPP/WBS. Bawa versi biaya, nilai net/pajak/kurs dan bukti ke rapat Engineering untuk pemeriksaan bersama; Manager memutuskan versi tersebut. Actual cost mengikuti versi yang disetujui, bukan sekadar pencatatan PO.

### 4. Pengiriman dan perubahan

Catat ETA per alokasi dan alasan perubahan. Pantau penerimaan net setelah retur. Untuk perubahan nilai/kurs, ajukan revisi biaya; untuk kuantitas/komposisi, siapkan rekonsiliasi/bukti untuk pembatalan sisa oleh Manager dan dokumen pengganti sesuai alur yang tersedia.

### 5. Rekonsiliasi dan laporan

Bandingkan rekap proyek/tahun dengan ledger serta exposure SPP. Periksa item tanpa estimasi, peringatan overbudget dan sumber aset berubah. Gunakan laporan umur SPP dan ekspor sesuai filter. Bantu penutupan bila ditunjuk, tetapi review Analyst bukan persetujuan wajib penutupan.

## Batas kewenangan

Tidak mengambil keputusan Manager atas RAB/SPP/PO, menjalankan posting Finance, mengubah PO approved tanpa revisi, atau membuat actual kedua dari GR/invoice/BAST. Tidak menganggap SPP full dialokasikan sama dengan barang sudah diterima.

## Pemeriksaan sebelum selesai

- Pastikan proyek/nomor dokumen, versi, pihak dan tanggal benar.
- Periksa hasil simpan/status dan alasan keputusan pada riwayat; jangan hanya mengandalkan notifikasi.
- Pastikan petugas berikutnya mengetahui pekerjaan yang perlu dilanjutkan.
- Jika menjadi PIC kewajiban, periksa tenggat dan bukti yang masih harus diserahkan.

## Alur dan bantuan

Kasus terkait: K14, K17–K26, K30, K33, K45–K52. Baca [alur utama](../alur/03-SPP-PO.md) dan [katalog semua alur](../README.md#alur-kerja). Jika akses/tombol/error tidak sesuai, gunakan [penanganan kendala](../KENDALA.md).
