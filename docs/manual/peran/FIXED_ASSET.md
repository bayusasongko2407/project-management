# Manual Engineering Fixed Asset

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Mulai menggunakan](../MULAI.md)

Peran akun: `engineering_fixed_asset`. Menjaga data aset proyek serta atribusi dan verifikasi nilainya.

## Prasyarat dan cakupan

Akun aktif, ketentuan email/MFA terpenuhi dan izin peran tersedia. Penugasan serta status dokumen tetap menentukan tindakan. Fitur baru mengikuti kesiapan schema trial yang dijelaskan pada indeks manual.

## Menu yang digunakan

Aset Proyek, detail teknis/nilai aset, BAST proyek aset terkait, Notifikasi dan kewajiban penutupan sesuai scope.

## Langkah kerja

### 1. Register teknis

Pastikan Leader menetapkan proyek terkait aset. Catat aset baru/modifikasi, kode, nama, kategori, lokasi, departemen, tanggal siap pakai/garansi bila relevan serta bukti. Tautkan WBS/aset asal bila sesuai data yang diminta.

### 2. Verifikasi teknis independen

Petugas FA lain memeriksa data/bukti dan melakukan verifikasi. Jika perlu koreksi, gunakan perubahan beralasan yang mempertahankan riwayat. Satu orang tidak menggantikan pemeriksa independen dengan berganti peran.

### 3. Alokasi dan verifikasi nilai

Pilih sumber actual PO eligible dari proyek yang sama dan masukkan nilai atribusi. Total lintas aset tidak boleh melebihi sumber. Setelah teknis verified, petugas independen memverifikasi nilai dengan bukti dan basis terbaru. Status teknis dan nilai berbeda.

### 4. Sumber berubah

Jika PO direvisi/dibatalkan dan muncul source_changed/overallocated/invalid_source, periksa sumber serta rekap. Koreksi alokasi dengan alasan lalu minta verifikasi ulang; jangan menghapus nilai lama atau menganggap warning sebagai verifikasi.

### 5. Mengetahui BAST

Jika ditunjuk pada rilis BAST aset, unduh PDF yang tepat, baca daftar aset dan berikan pernyataan mengetahui dengan kata sandi/consent. Pada jalur upload, tunggu verifikasi unggahan EA. Tindak lanjuti pengecualian nilai aset setelah closed hanya bila termasuk kewajiban disetujui.

## Batas kewenangan

Tidak memberi persetujuan biaya PO atau melakukan kapitalisasi/Finance. Akses sumber nilai aset tidak memberikan bukti PO gabungan secara penuh. Tidak harus semua actual PO dialokasikan ke aset. Tidak menandatangani sebagai pengganti Manager atau Client.

## Pemeriksaan sebelum selesai

- Pastikan proyek/nomor dokumen, versi, pihak dan tanggal benar.
- Periksa hasil simpan/status dan alasan keputusan pada riwayat; jangan hanya mengandalkan notifikasi.
- Pastikan petugas berikutnya mengetahui pekerjaan yang perlu dilanjutkan.
- Jika menjadi PIC kewajiban, periksa tenggat dan bukti yang masih harus diserahkan.

## Alur dan bantuan

Kasus terkait: K31–K33, K40–K43, K46–K49. Baca [alur utama](../alur/04-PENERIMAAN-ASET.md) dan [katalog semua alur](../README.md#alur-kerja). Jika akses/tombol/error tidak sesuai, gunakan [penanganan kendala](../KENDALA.md).
