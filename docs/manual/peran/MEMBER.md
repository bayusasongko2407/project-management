# Manual Project Member

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Mulai menggunakan](../MULAI.md)

Peran akun: `project_member`. Mencatat pelaksanaan lapangan dan bukti pada pekerjaan yang ditugaskan.

## Prasyarat dan cakupan

Akun aktif, ketentuan email/MFA terpenuhi dan izin peran tersedia. Penugasan serta status dokumen tetap menentukan tindakan. Fitur baru mengikuti kesiapan schema trial yang dijelaskan pada indeks manual.

## Menu yang digunakan

Pekerjaan Saya, proyek keanggotaan, tugas, penerimaan/retur, pengujian/temuan dan Notifikasi sesuai izin.

## Langkah kerja

### 1. Tugas harian

Buka Pekerjaan Saya, pilih tugas yang ditugaskan kepada Anda, periksa uraian/target lalu catat tanggal kerja, progres, catatan dan bukti bila relevan. Kirim untuk ditinjau Leader; laporan belum terverifikasi belum menjadi progres resmi.

### 2. Penerimaan dan retur

Pada Material → Penerimaan & retur, pilih PO/alokasi proyek yang benar. Masukkan nomor/tanggal/kuantitas/kondisi dan bukti resmi. Untuk retur, pilih penerimaan terverifikasi asal serta alasan. Tunggu verifikasi Leader; penerimaan tidak menambah actual cost baru.

### 3. Pengujian dan temuan

Catat hasil uji dengan kriteria dan bukti. Jika ditugaskan memperbaiki temuan, baca uraian/tenggat, unggah bukti ke temuan yang benar dan ajukan perbaikan. Leader dapat menerima atau mengembalikan; lakukan ulang bila belum memenuhi kriteria.

### 4. Kewajiban setelah penutupan

Jika Anda PIC pengecualian disetujui, buka Penutupan pada proyek terkait untuk catatan/bukti tindak lanjut. Minor tetap diselesaikan melalui modul temuan dahulu; lalu ajukan penyelesaian kewajiban kepada Manager.

## Batas kewenangan

Tidak mengubah WBS/RAB, menyetujui penerimaan sendiri, melihat biaya internal atau pekerjaan di luar penugasan. Status closed tidak mengizinkan penerimaan/retur atau temuan baru; hanya kewajiban yang disetujui tetap ditindaklanjuti.

## Pemeriksaan sebelum selesai

- Pastikan proyek/nomor dokumen, versi, pihak dan tanggal benar.
- Periksa hasil simpan/status dan alasan keputusan pada riwayat; jangan hanya mengandalkan notifikasi.
- Pastikan petugas berikutnya mengetahui pekerjaan yang perlu dilanjutkan.
- Jika menjadi PIC kewajiban, periksa tenggat dan bukti yang masih harus diserahkan.

## Alur dan bantuan

Kasus terkait: K11, K27–K29, K34–K37, K48–K49. Baca [alur utama](../alur/04-PENERIMAAN-ASET.md) dan [katalog semua alur](../README.md#alur-kerja). Jika akses/tombol/error tidak sesuai, gunakan [penanganan kendala](../KENDALA.md).
