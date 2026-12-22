# Manual Project Leader

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Mulai menggunakan](../MULAI.md)

Peran akun: `project_leader`. Menyiapkan rencana proyek dan memastikan pekerjaan terverifikasi sampai pengajuan penutupan.

## Prasyarat dan cakupan

Akun aktif, ketentuan email/MFA terpenuhi dan izin peran tersedia. Penugasan serta status dokumen tetap menentukan tindakan. Fitur baru mengikuti kesiapan schema trial yang dijelaskan pada indeks manual.

## Menu yang digunakan

Proyek penugasan, Perencanaan, RAB, Material, Penyelesaian, dokumen proyek, Ringkasan dan Notifikasi.

## Langkah kerja

### 1. Survei dan tim

Simpan survei, ruang lingkup dan kriteria penerimaan. Minta Client pemilik proyek mengonfirmasi scope sebelum menyusun WBS. Tambah Member aktif sesuai kebutuhan; pindahkan tugas/temuan sebelum mencabut anggota bila diperlukan.

### 2. WBS, tugas dan jadwal

Kebutuhan D26 adalah satu form untuk memasukkan beberapa WBS, Tugas, dan Milestone sekaligus dengan konteks proyek dipilih sekali, kemudian menyimpan semuanya dalam satu pengiriman. D27 mengizinkan penanggung jawab tugas berupa Project Leader proyek (termasuk diri sendiri), Leader lain yang punya akses proyek, atau Member proyek. UI saat ini belum menyediakan form terpadu dan picker tugas masih hanya menerima Member proyek. Sampai diperbarui, gunakan pilihan yang tersedia; Leader tidak boleh memverifikasi progresnya sendiri. Tinjau laporan dan publikasikan progres yang boleh dilihat Client.

### 3. RAB dan pelaksanaan

Susun RAB per WBS/kode serta tahun fiskal. Bawa draf ke rapat Engineering untuk pemeriksaan bersama; Analyst memberi rekomendasi dan Manager memutuskan versi yang tercatat. Bila dikembalikan, tindak lanjuti hanya butir koreksi. Sampaikan kebutuhan barang/jasa kepada EA untuk SPP dan ikut tinjau isinya bersama. Periksa penerimaan/retur dan hasil pengujian; jangan memverifikasi pekerjaan yang Anda ajukan sendiri.

### 4. UAT, aset dan BAST

Ajukan UAT dari hasil uji yang sudah layak. Tetapkan temuan/PIC/tenggat dan tinjau perbaikan. Tetapkan dampak aset; bila tidak terkait aset wajib alasan. Setelah prasyarat cukup, ajukan handover; tinjau draf EA secara teknis sebelum Manager merilis.

### 5. Penutupan

Buka Penyelesaian → Penutupan. Selesaikan blocker, nyatakan dokumen pelengkap, unggah bukti dan lengkapi seluruh pengecualian. Ajukan kepada Manager; bila dikembalikan, perbaiki lalu ajukan ulang. Sesudah closed, verifikasi perbaikan minor yang termasuk pengecualian disetujui.

## Batas kewenangan

Tidak membuat WBS saat proyek masih Survei tanpa konfirmasi Client. Tidak menyusun SPP resmi/PO atau menyetujui RAB sebagai tugas Leader. Verifikasi teknis BAST tidak menggantikan tanda tangan final Manager dan Client.

## Pemeriksaan sebelum selesai

- Pastikan proyek/nomor dokumen, versi, pihak dan tanggal benar.
- Periksa hasil simpan/status dan alasan keputusan pada riwayat; jangan hanya mengandalkan notifikasi.
- Pastikan petugas berikutnya mengetahui pekerjaan yang perlu dilanjutkan.
- Jika menjadi PIC kewajiban, periksa tenggat dan bukti yang masih harus diserahkan.

## Alur dan bantuan

Kasus terkait: K08–K15, K27–K31, K34–K39, K45–K49, K50. Baca [alur utama](../alur/02-RENCANA-ANGGARAN.md) dan [katalog semua alur](../README.md#alur-kerja). Jika akses/tombol/error tidak sesuai, gunakan [penanganan kendala](../KENDALA.md).
