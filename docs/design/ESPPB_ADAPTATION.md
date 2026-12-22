# Rekomendasi adaptasi E-SPPB untuk Engiboard

20 Desember 2026. **Master Satuan Material, PDF Ringkasan Project, Persetujuan Saya, serta Impor dan Ekspor Master telah diterapkan.** Dasarnya peninjauan source E-SPPB Enterprise di `/www/wwwroot/e-sppb-enterprise` dan perbandingan dengan source Engiboard. Adaptasi ini tercatat terpisah dari task acceptance baseline v2. Keputusan yang berlaku tetap mengikuti [register Engiboard](../DECISIONS.md).

E-SPPB juga menjadi rujukan bentuk desktop untuk bagian Detail Barang. Pemetaan terbaru untuk input berulang, master dan persetujuan mengikuti [kerangka workspace desktop](DESKTOP_WORKSPACE.md).

## 1. Master Data dan dropdown

Gunakan pola pengelolaan opsi dari `app/Models/EnumControl.php` dan master spesifik dari `app/Models/Unit.php` di E-SPPB. Di Engiboard, tampilkan kelompok master yang didukung di **Konfigurasi → Master Data**, dengan pengelolaan oleh Administrator berizin sesuai D44.

| Kelompok | Rekomendasi |
|---|---|
| Organisasi | Pakai master Plant → Divisi → Departemen yang sudah tersedia untuk Project Area dan profil Client. Pertahankan snapshot Project Area dan lokasi pelaksanaan terpisah sesuai D43. |
| Jenis OPE | Pakai daftar Jenis OPE yang sudah ada, termasuk kategori lampiran yang diwajibkan. Perubahan master berlaku untuk pemilihan berikutnya. |
| Satuan Material | Mulai implementasi di sini. Buat master satuan berkode stabil dengan nama, kelompok opsional, urutan, dan status aktif. Dropdown RAB memilih satuan dari master. Simpan nilai yang digunakan pada histori RAB/SPP agar perubahan label master tidak mengubah dokumen lama. |
| Status dan aksi bisnis | Status approval, aksi Setujui/Kembalikan/Tolak, dan peran sistem mengikuti kontrak workflow serta otorisasi Engiboard. |

Administrator dapat menambah, mengubah label, mengatur urutan, mengaktifkan, dan menonaktifkan opsi. Hapus hanya ketika opsi tidak pernah digunakan dan tidak memiliki turunan. Periksa penggunaan di server dan catat perubahan di audit. Opsi nonaktif tidak tersedia untuk pemilihan baru, tetapi nilai tersimpan tetap terlihat ketika membuka rekaman lama.

Penerimaan awal Master Satuan Material:

- Satuan aktif dapat dipilih pada draf RAB oleh pengguna yang berwenang. API memvalidasi pilihan yang sama dengan UI.
- Satuan yang dinonaktifkan tidak dapat dipakai untuk item baru. Item lama dan snapshot SPP tetap terbaca, termasuk jika label master diperbarui.
- Penghapusan satuan yang sudah dirujuk ditolak. Perubahan master tercatat dengan aktor dan waktu.
- Saat daftar kosong, form menjelaskan kebutuhan master aktif. Daftar panjang mendukung pencarian. Pada organisasi, perubahan Plant mengosongkan pilihan Divisi dan Departemen.

Rujukan Engiboard: [identitas dan organisasi](../modules/identity.md), [RAB dan Budget](../modules/budget.md), [pencatatan SPP](../modules/spp.md).

## 2. Template dan generator dokumen

Tersedia pada `2026.12.20-project-summary1`. **Konfigurasi → Template PDF Project** menerbitkan versi judul, catatan kaki, dan pilihan field terkontrol. **Project → Dokumen → PDF Ringkasan Project** membuka pratinjau PDF dan riwayat pembuatan. Penyimpanan memeriksa kembali data dan template yang dilihat. Arsip menyimpan PDF dan snapshot sumber, termasuk hubungan dengan generasi sebelumnya. [Bukti sesi](../sessions/20261220T093104Z-b8282163-project-summary.md).

Pola E-SPPB yang relevan terdapat pada `app/Services/DocumentGenerationService.php`: simpan versi template, snapshot sumber, dan hubungan dengan generasi sebelumnya. Jalur antreannya terikat ke `DummyDocumentRenderer` melalui `app/Providers/AppServiceProvider.php`; pratinjau web melalui renderer halaman terpisah. Uji renderer asli Engiboard sebelum memakai hasil sebagai artefak dokumen.

Mulai dari **PDF ringkasan Project internal**. Sediakan pratinjau, status draf yang jelas, daftar field yang diizinkan, versi template dan riwayat pembuatan. Untuk Project yang sudah memiliki nomor resmi, PDF membaca nomor dari register penomoran existing. Pembuatan ulang menghasilkan generasi baru, sementara PDF dan data sumber versi lama tetap tersedia sesuai hak akses.

Target penerimaan: akses mengikuti Project, pratinjau tidak mengambil nomor baru, perubahan template tidak mengubah arsip lama, dan kegagalan render tidak menandai dokumen sebagai siap. Template OPE dan laporan RAB menjadi kandidat berikutnya. SPP diterbitkan di sistem eksternal (D38); lingkup BAST mengikuti jenis dan otorisasi dokumen yang berlaku (D31/D40).

Rujukan Engiboard: [penomoran dokumen](../modules/document-numbering.md), [Project](../modules/client-request-project.md), [lampiran privat](../modules/attachments.md).

## 3. Persetujuan Saya

Tersedia pada `2026.12.20-my-approvals1` melalui menu **Persetujuan Saya**. Antrean mencakup tahap pengajuan, revisi dan pembatalan OPE, pengajuan dan revisi Project, keputusan langsung Engineering Manager pada Alokasi Budget resmi sesuai revisi D32, persetujuan isi SPP eksternal, rilis BAST Project oleh Manager yang ditunjuk, serta penutupan Project. Alasan pengembalian tampil pada pengajuan terkait yang dikembalikan. Pemilik rekaman atau penanggung jawab terkait dapat melihat item yang menunggu pihak lain sesuai scope. Detail bertaut ke kontrol keputusan dan riwayat sumber. [Bukti sesi](../sessions/20261220T052035Z-bd4a6573-my-approvals.md).

Adaptasi cara E-SPPB menyajikan antrean tindakan dari `app/Filament/Resources/MyApprovals/MyApprovalResource.php` dan memotret workflow dari `app/Services/WorkflowService.php`. Mulai dengan satu halaman **Persetujuan Saya** yang membaca penugasan dan status existing. Tampilkan jenis pengajuan, pihak yang perlu bertindak, status, alasan pengembalian, dan riwayat. Pisahkan pekerjaan yang menunggu tindakan akun dari pekerjaan yang menunggu pihak lain.

Aksi memakai endpoint dan pemeriksaan otorisasi yang sudah berlaku per modul. D15 menetapkan Manager berwenang, larangan self-approval dan delegasi yang sah. OPE dan Project mempertahankan proses terpisah. Revisi OPE mengikuti persetujuan Manager dan Client sesuai D42. Penambahan jenjang persetujuan baru memerlukan keputusan bisnis tersendiri.

Target penerimaan: antrean dan jumlah item berasal dari penugasan yang sah; pencabutan wewenang menghapus akses ke tindakan; Client hanya melihat kasus OPE miliknya; penggantian penugasan tercatat di histori. [Alur persetujuan Engiboard](../APPROVAL_WORKFLOW.md)

## 4. Impor dan ekspor master

Tersedia pada `2026.12.20-master-transfer1` melalui **Konfigurasi → Impor dan Ekspor Master**. Administrator dapat mengunduh template, mengekspor, dan meninjau impor CSV UTF-8 untuk Satuan Material, Plant, Divisi, serta Departemen berinduk. Pratinjau memuat baris baru, nilai sebelum dan sesudah, status tanpa perubahan, dan kesalahan. Server memvalidasi ulang basis sebelum menerapkan satu berkas dalam satu transaksi. [Cakupan dan bukti](../sessions/20261220T095255Z-1dc48e68-master-transfer.md).

Referensi E-SPPB: `app/Filament/Pages/ImportManager.php` menyediakan template spreadsheet sesuai master. `app/Jobs/ProcessDataImportJob.php` masih memuat simulasi validasi dan commit. Engiboard dapat menerapkan unduh template, pratinjau perubahan, laporan kesalahan per baris, pemeriksaan ulang sebelum commit dan audit. Mulai dengan satuan dan organisasi setelah manajemen master stabil. Impor umum dibatasi pada master yang dipilih. PO/Receipt tetap Deferred/Disabled sesuai D39.

## Penempatan dalam roadmap

Urutan usulan adalah **Master Satuan Material → PDF Ringkasan Project → Persetujuan Saya → Impor/Ekspor Master**. Usulan ini dicatat terpisah dari [baseline roadmap v2](../ROADMAP_BASELINE.md) sehingga status dan denominator acceptance tetap dapat dibandingkan. Bukti implementasi dan hasil pengujian keempat adaptasi tercatat pada [progres pengembangan](../DEVELOPMENT_PROGRESS.md).
