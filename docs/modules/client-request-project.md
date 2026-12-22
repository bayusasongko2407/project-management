# M02 — Project Management

D22 revisi 22 Desember 2026: EA/Analyst memiliki akses fungsional Project/OPE lintas tim berdasarkan role/izin, Fixed Asset pada Project applicable, dan role internal membaca Project/OPE sesuai izin modul. Penugasan tim diperlukan untuk tanggung jawab Leader/Member. Cakupan Client tetap OPE sendiri. [Keputusan aktif](../DECISIONS.md).

Acceptance 21 Desember 2026 menutup F5.1, F5.3, F5.6 dan F5.8 melalui uji Manager membuat/menyetujui Draft, Leader melengkapi dan merevisi, keputusan Rev.2, tunda/lanjut, konflik serta cakupan akses. [Bukti](../sessions/20261221T132542Z-47844bce-acceptance.md).

D45 menetapkan target desktop untuk [tab dan form Project](../design/DESKTOP_WORKSPACE.md#3-peta-menu-dan-form).

## Draf dan persetujuan awal

1. Engineering Manager membuka **Project → Buat Project**. Form memuat nama Project dan dropdown **Project Leader** dari akun Leader aktif yang berwenang. Penyimpanan membuat Project berstatus **Draft** dan menetapkan Leader pada transaksi yang sama. Sistem memberikan nomor sementara sesuai konfigurasi jika komponen nomornya tersedia. Jika konfigurasi belum tersedia atau seri membutuhkan detail yang masih kosong, sistem memberikan referensi sementara UUID yang tetap dapat dilacak.
2. Leader yang ditugaskan membuka Draft dan melengkapi Project Area, lokasi pelaksanaan, Tahun Budget, klasifikasi, target, ruang lingkup, dan kriteria penerimaan sesuai validasi yang berlaku. Penyimpanan Draft dapat diulang. **Siap ditinjau** adalah penanda untuk Manager di dalam Draft.
3. Manager meninjau versi Draft terkini. Ia dapat menyetujui draf yang dibuatnya sendiri hanya pada persetujuan pertama sesuai pengecualian D15. Sistem memeriksa kelengkapan, Leader aktif, versi draf, dan kesiapan penomoran. Persetujuan menerbitkan nomor resmi dan menetapkan **Rev.1** serta status **Disetujui**.
4. Manager dapat menetapkan **Ditunda** atau **Batal** dengan alasan. Ketika penundaan dicabut, kembalikan fase sebelumnya yaitu Draft atau Disetujui sesuai posisi sebelum ditunda. Gunakan tinjauan dampak yang berlaku untuk pembatalan pekerjaan berjalan. Pertahankan histori, nomor yang pernah diterbitkan, dan identitas aktor.

Project tetap internal Engineering. Project Area adalah Plant → Divisi → Departemen client tujuan dari master aktif. Lokasi pelaksanaan dicatat terpisah. Client tetap hanya mengakses OPE miliknya. [Keputusan D15/D34/D43](../DECISIONS.md).

## Daftar dan form

Daftar menampilkan kode atau nomor sementara, nama Project, Project Leader, area dan status utama. Empat label status utama adalah **Draft**, **Disetujui**, **Ditunda**, dan **Batal**. Simpan status pelaksanaan, progres, BAST dan penutupan sesuai modulnya. Detail menampilkan nomor resmi, revisi aktif dan indikator usulan yang menunggu persetujuan bila ada.

## Tab Project

1. **Ringkasan** — ruang lingkup dan kriteria penerimaan.
2. **Alokasi Budget** — baca alokasi resmi dari menu Budget. Budget Generator memilih Tahun Budget, Plant, Project; sequence dikelola sistem sesuai konfigurasi Admin.
3. **Perencanaan dan Tugas** — Leader menambahkan tugas dan subtugas. WBS, bobot dan pelaporan tersedia setelah simpan. Catatan historis tetap terhubung. [Alur tugas dan WBS](wbs-tasks.md).
4. **RAB** — satu RAB kebutuhan per Project/Tahun Budget. Material/service estimates; harga opsional; bukan sumber/pengurang alokasi Budget. Perubahan sebelum/selepas digunakan dalam SPP mengikuti lock/revision control [SPP](spp.md).
5. **Material** — subtab SPP untuk SPP eksternal yang dicatat dan ditautkan ke RAB. Pencatatan mandiri PO/Receipt dan batas sinkronisasi eksternal mengikuti [D39 dan status penerapannya](procurement-po.md).
6. **Dokumen** — file privat, klasifikasi, snapshot, histori, dan akses terlingkup.

## Revisi Project setelah disetujui

1. Leader yang ditugaskan mengusulkan perubahan detail dari versi aktif dan mengisi alasan. Jika versi aktif Rev.1, calon versi berikutnya adalah Rev.2. Pengembalian dan perubahan pada usulan yang sama direkam pada histori.
2. Usulan menyimpan versi dasar, bidang yang berubah, nilai sebelum dan sesudah, pengaju dan waktu. Usulan menunggu persetujuan secara terpisah. Detail Rev.1 tetap berlaku pada Ringkasan, daftar dan modul terkait sampai Manager menyetujui.
3. Manager menyetujui atau mengembalikan usulan dengan alasan. D15 memeriksa aktor pengaju revisi. Setelah persetujuan, sistem menerapkan perubahan secara atomik, menetapkan versi aktif berikutnya dan mempertahankan nomor resmi yang sudah terbit.
4. Periksa konflik versi dan izin Project di server. Usulan yang didasarkan pada data usang harus ditinjau ulang sebelum ditetapkan. Waktu, aktor dan alasan keputusan tersimpan.

## Source, kompatibilitas, dan acceptance

Source `2026.12.21-project-draft2` menggunakan Draft langsung dari Manager. Endpoint baca inisiatif historis tetap terlingkup. Detail Project yang terkait menampilkan sumber inisiatif. Data status dan histori lama dipertahankan, dengan pemetaan status utama pada daftar dan detail. Pembatalan Project Disetujui mempertahankan nomor resmi. Migrasi D34 sudah diterapkan pada trial. Acceptance pengguna masih terbuka.

- Manager membuat Draft dan memilih Leader pada form yang sama. Leader lain dan Client ditolak saat mencoba mengubah draf.
- Leader penugasan dapat menyimpan Draft dan menandainya siap ditinjau. Penyimpanan tidak menerbitkan nomor resmi.
- Manager pembuat Draft dapat menyetujui sekali pada tahap awal. Percobaan ulang tidak menerbitkan nomor atau Rev.1 kedua. Pengecualian ini ditolak pada persetujuan revisi sendiri dan modul lain.
- Leader mengusulkan Rev.2. Data aktif tetap Rev.1 sampai Manager menyetujui. Revisi yang dikembalikan atau usang tidak mengganti data aktif. Setelah disetujui, versi baru tampil dengan nomor Project yang sama.
- Tunda, lanjutkan dan batal memeriksa kewenangan, versi dan histori. Pengguna lama masih dapat melihat catatan yang sah sesuai scope.

[Roadmap F5](../ROADMAP_BASELINE.md).

### Pembatalan Project

Manager membuka tinjauan dampak di Ringkasan Project. Tinjauan menampilkan tugas terbuka, item RAB, proses persiapan SPP, SPP tercatat dan disetujui, serta alokasi Budget aktif. Manager mencatat alasan dan tindak lanjut. Keputusan memakai versi Project dan hash tinjauan terbaru, serta ditahan selama revisi mayor masih menunggu. Pembatalan menetapkan status utama Batal dan mengunci pekerjaan. Histori persetujuan, nomor, alokasi, fakta material dan SPP tetap dapat ditelusuri.

## PDF Ringkasan Project

Tab **Dokumen** menyediakan pratinjau dan riwayat PDF internal dengan nomor Project, area tujuan Client, lokasi pelaksanaan, PIC, dan field lain yang diaktifkan pada template. Akses baca menggunakan cakupan aktif Project dan izin laporan. Manager yang berwenang serta pengelola dokumen terlingkup dapat menyimpan generasi. [Cakupan dan bukti](../sessions/20261220T093104Z-b8282163-project-summary.md).
