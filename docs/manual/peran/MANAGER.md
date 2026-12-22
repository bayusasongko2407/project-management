# Manual Engineering Manager

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Mulai menggunakan](../MULAI.md)

Peran akun: `engineering_manager`. Memutuskan pengajuan dan mengawasi penggunaan anggaran serta penutupan.

## Prasyarat dan cakupan

Akun aktif, ketentuan email/MFA terpenuhi dan izin peran tersedia. Penugasan serta status dokumen tetap menentukan tindakan. Fitur baru mengikuti kesiapan schema trial yang dijelaskan pada indeks manual.

## Menu yang digunakan

Ringkasan, Permintaan Client, Proyek, Anggaran Tahunan, Review & persetujuan RAB, SPP, Purchase Order, BAST, Notifikasi dan Audit Bisnis.

## Langkah kerja

### 1. Permintaan dan penugasan

Periksa permintaan yang sudah diverifikasi EA. Setujui, kembalikan, tolak atau tunda sesuai kondisi; tulis alasan yang diperlukan. Setelah disetujui, tunjuk satu Leader aktif sebelum EA meregistrasikan proyek. Pergantian Leader proyek memakai tindakan khusus dengan alasan.

### 2. Plafon, RAB dan DoA

Siapkan plafon tahun kalender. Bahas RAB bersama Leader/Analyst dalam rapat Engineering; tinjau nilai, pembagian tahun, rekomendasi dan selisih versi, lalu putuskan versi yang sama. Putuskan hanya RAB yang bukan dibuat/diajukan sendiri. DoA RAB hanya antar Manager berwenang, satu proyek/periode; pemberi dapat mencabutnya. Periksa apakah keputusan memakai otoritas langsung atau delegasi yang sah.

### 3. SPP dan PO

Bahas SPP/PO bersama tim Engineering agar koreksi dan rekomendasi selesai dalam satu rapat bila memungkinkan. Setujui isi SPP versi aktif dan putuskan biaya PO yang bukan dibuat/diajukan sendiri; catat keputusan formal pada masing-masing dokumen. Overbudget adalah peringatan, bukan penambahan anggaran otomatis. Persetujuan biaya versi baru berbeda dari pencatatan PO. Manager yang bukan pembuat/pengaju juga menangani pembatalan sisa PO dengan bukti/alasan setelah rekonsiliasi.

### 4. BAST dan penutupan

Buka persiapan draf BAST yang sudah diverifikasi Leader. Tentukan metode dan pihak, baca PDF rilis, lalu ikuti persetujuan sesuai jalur. Tinjau pengajuan penutupan dan seluruh pengecualian Leader; setujui atau kembalikan dengan alasan dan kata sandi. Setelah closed, tinjau penyelesaian kewajiban dari orang lain.

## Batas kewenangan

Tidak menyetujui pengajuan sendiri meski memiliki beberapa peran. DoA RAB tidak berlaku untuk SPP/PO/BAST. Tidak mengabaikan temuan kritis, ledger tidak cocok, alokasi aset berlebih atau kebutuhan fisik tersisa saat penutupan.

## Pemeriksaan sebelum selesai

- Pastikan proyek/nomor dokumen, versi, pihak dan tanggal benar.
- Periksa hasil simpan/status dan alasan keputusan pada riwayat; jangan hanya mengandalkan notifikasi.
- Pastikan petugas berikutnya mengetahui pekerjaan yang perlu dilanjutkan.
- Jika menjadi PIC kewajiban, periksa tenggat dan bukti yang masih harus diserahkan.

## Alur dan bantuan

Kasus terkait: K02–K07, K14–K16, K18, K24–K26, K40–K49, K50. Baca [alur utama](../alur/02-RENCANA-ANGGARAN.md) dan [katalog semua alur](../README.md#alur-kerja). Jika akses/tombol/error tidak sesuai, gunakan [penanganan kendala](../KENDALA.md).
