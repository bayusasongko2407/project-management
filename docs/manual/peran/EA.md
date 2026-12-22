# Manual Engineering Administration

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Mulai menggunakan](../MULAI.md)

Peran akun: `engineering_administration`. Menjaga kelengkapan administrasi dan dokumen dari permintaan sampai arsip.

## Prasyarat dan cakupan

Akun aktif, ketentuan email/MFA terpenuhi dan izin peran tersedia. Penugasan serta status dokumen tetap menentukan tindakan. Fitur baru mengikuti kesiapan schema trial yang dijelaskan pada indeks manual.

## Menu yang digunakan

Permintaan Client, Proyek, SPP, dokumen penerimaan, BAST, Notifikasi dan kewajiban penutupan yang terlihat.

## Langkah kerja

### 1. Permintaan dan registrasi

Periksa permintaan submitted beserta lampiran. Verifikasi kelengkapan untuk Manager atau kembalikan dengan alasan. Permintaan yang disetujui dan memiliki Leader dapat diregistrasikan menjadi proyek; periksa klasifikasi dan referensi, jangan mencatat proyek pengganti secara sembarang.

### 2. SPP resmi

Siapkan SPP melalui menu **Operasional → SPP** dengan nomor dan tanggal aktual, bukti, serta item dari Project yang sama dalam satu Tahun Budget. Bawa untuk pemeriksaan bersama tim Engineering; Manager menyetujui isi versi final. Catat tanggal/bukti penerimaan Procurement eksternal sebagai langkah terpisah. Koreksi pascahandoff dan pembatalan memakai tindakan resmi dengan alasan/bukti; jangan menimpa sejarah dokumen.

### 3. Dokumen dan draf BAST

Tambahkan bukti administrasi penerimaan sesuai izin. Pada BAST → Persiapan draf, susun dokumen dari handover Leader; isi nomor/tanggal/uraian/perwakilan dan unggah bukti draf. Jika dikembalikan, buat revisi lalu minta verifikasi teknis Leader kembali.

### 4. BAST final dan arsip

Jalur upload dapat diunggah EA atau Client; pemeriksa EA harus berbeda dari pengunggah. Unduh kedua PDF, periksa isi versi dan tanda tangan, lalu catat verifikasi. Setelah semua pihak lengkap, arsipkan PDF/bukti audit dengan alasan. BAST archived menghasilkan handed_over, bukan penutupan otomatis.

### 5. Administrasi tertunda

Jika menjadi PIC dokumen pelengkap atau administrasi pengecualian, kirim perkembangan dan bukti baru, lalu ajukan penyelesaian untuk tinjauan Manager.

## Batas kewenangan

EA berbeda dari Administrator sistem. Tidak membuat akun pengguna sebagai kewenangan EA, memberi persetujuan RAB/biaya PO, memverifikasi unggahan BAST sendiri atau menandatangani sebagai pengganti Manager/Client.

## Pemeriksaan sebelum selesai

- Pastikan proyek/nomor dokumen, versi, pihak dan tanggal benar.
- Periksa hasil simpan/status dan alasan keputusan pada riwayat; jangan hanya mengandalkan notifikasi.
- Pastikan petugas berikutnya mengetahui pekerjaan yang perlu dilanjutkan.
- Jika menjadi PIC kewajiban, periksa tenggat dan bukti yang masih harus diserahkan.

## Alur dan bantuan

Kasus terkait: K02, K06, K17–K21, K27, K39–K44, K48. Baca [alur utama](../alur/03-SPP-PO.md) dan [katalog semua alur](../README.md#alur-kerja). Jika akses/tombol/error tidak sesuai, gunakan [penanganan kendala](../KENDALA.md).
