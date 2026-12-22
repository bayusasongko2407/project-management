# Changelog

## Ruang kerja Project Engineering

Rilis `2026.12.22-project-modules1` menyediakan daftar dan tautan terfilter untuk RAB Kebutuhan, SPP, PO, Penerimaan, dan Aset dari Ringkasan Project. SPP baru dan koreksi memakai satu Project. [Rincian perubahan dan verifikasi](docs/sessions/20261222T153016Z-e08194ae-project-modules.md).

## 22 Desember 2026 · Hierarki tugas, Kode Budget RAB dan SPP lintas Project

Rilis `2026.12.22-wbs-rab1` memperjelas hierarki tugas, menampilkan bobot lokal dan efektif dalam WBS, dan memakai Kode Budget resmi pada RAB. Modul SPP mendukung baris dari beberapa Project dalam satu Tahun Budget dengan satu keputusan Manager per dokumen. [Rincian rilis dan verifikasi](docs/sessions/20261222T084818Z-b14e6ab1-wbs-rab1.md).

## 22 Desember 2026 · Form desktop dan tabel isian

Rilis `2026.12.22-form-ui1` menerapkan penanda baris aktif, kepadatan editor desktop, perataan input angka, label field pada ringkasan validasi, dan fokus ke kontrol dalam rincian bersarang. Editor alokasi biaya aset memakai tabel sumber, nilai IDR, dan aksi. Kontrak penyimpanan tetap. [Verifikasi dan batas pengujian](docs/sessions/20261222T065140Z-8581815f-form-ui1.md).

## 2026-12-22 · Akses fungsional Engineering (D22)

- Engineering Administration dan Engineering Analyst memiliki cakupan operasional langsung atas Project/OPE sesuai izin. Fixed Asset pada Project applicable. Leader/Member dapat melihat Project/OPE lainnya, dengan tindakan yang memerlukan penugasan tetap dibatasi.

## 2026-12-22 · Cloudflare Turnstile

- Login email/password dan lupa password mendukung widget Managed, validasi Siteverify server-side dan proteksi replay. Aktifkan melalui konfigurasi environment setelah key asli dipasang.

## 2026-12-22 · Master Satuan

- Menu Master Satuan dan dropdown PO menggunakan master RAB yang sama. Satuan historis tetap dapat digunakan sesuai dokumen sumber dan terlindungi dari penghapusan.

## 2026-12-22 · Format kuantitas

- Format kuantitas global pada Konfigurasi → Mata Uang, pilihan desimal otomatis atau 0–4, tanda desimal dan ribuan. Tampilan RAB, SPP, PO, penerimaan dan histori mengikuti pengaturan. Input mempertahankan presisi empat desimal tanpa nol tambahan.

## 2026-12-22 · Format tampilan mata uang

- Master Mata Uang menambah jumlah angka desimal, pemisah desimal, pemisah ribuan dan contoh format per mata uang.

## 2026-12-22 · Tampilan Tugas Project

- Rilis `2026.12.22-task-ui1` merapikan daftar tugas, jadwal, subtugas dan fokus formulir.

## 2026-12-22 · Daftar Anggota Project

- `2026.12.22-project-team1` menempatkan tabel Daftar Anggota di Perencanaan dan Penugasan. Leader utama tampil sebagai Owner. Leader yang ditunjuk dapat memilih peserta, kategori kontribusi KPI, status keanggotaan, serta menghapus anggota dari daftar dengan histori tercatat.

## 2026-12-22 · Budget Code D29 dan persetujuan massal

- Rilis `2026.12.22-budget-bulk1` menambahkan pilihan semua alokasi yang memenuhi syarat pada daftar Budget untuk Project dan tahun yang dipilih. Manager dapat menyetujui bersama tanpa catatan. Pengembalian memerlukan alasan.
- Konfigurasi Budget Code mewajibkan kategori dan tahun. Trial menggunakan format D29 melalui versi baru. Register nomor terbit dan urutan historis dipertahankan.

## 2026-12-22 · Keputusan langsung Alokasi Budget resmi

- Rilis `2026.12.22-budget-direct1` menjalankan revisi D32. Draf dan rekomendasi historis masuk ke antrean Engineering Manager untuk disetujui atau dikembalikan dengan alasan. Notifikasi pengajuan juga ditujukan kepada Manager.

## 2026-12-22 · Master Mata Uang dan simbol

- Rilis `2026.12.22-currency1` menambahkan menu Konfigurasi → Mata Uang dengan pengelolaan berversi, simbol, urutan, status dan aturan penggunaan historis.
- PO memilih mata uang aktif, IDR memakai kurs 1, valas memerlukan kurs. Tampilan Budget, RAB, PO, aset, persetujuan dan laporan memakai simbol master serta format angka Indonesia tanpa mengubah perhitungan.

## 2026-12-22 · Rekonsiliasi regresi PO/Receipt dan OPE–Project

- Rilis `2026.12.22-regression1` menyelaraskan 42 kasus pengujian lama dengan alur D31/D39 dan cakupan historis yang sah.
- Pembacaan versi PO dan penerimaan dikunci di dalam transaksi. Penutupan Project memeriksa keputusan dan saldo pengadaan mandiri yang belum selesai sesuai D24.
- Rute, skema, permission dan status integrasi eksternal dipertahankan. Suite penuh 231/261 lulus, 30 gagal lama, 42 selesai tanpa regresi baru.

## 2026-12-22 · Validasi tanggal bisnis Jakarta

- Rilis `2026.12.22-jakarta-date1` menerima tanggal kalender Jakarta hari ini untuk progres, milestone, PO, penerimaan/retur, pengujian dan BAST. Tanggal aktual esok serta tenggat penutupan sebelum hari ini tetap ditolak. Timestamp tetap UTC.
- Lima kasus regresi API memakai batas tanggal Jakarta ketika UTC masih pada hari sebelumnya. Suite penuh 188/260 lulus, 72 kegagalan historis identik, tanpa regresi baru. 26 skenario browser lulus. Lembar UAT menambah skenario pembaca layar nyata.

## 2026-12-22 · Audit dan pembersihan codebase

- Rilis `2026.12.22-cleanup1` menghapus 26 primitive UI tanpa consumer dan mempersempit 21 export internal. Pagination, sanitasi CSV dan pembaruan query URL yang identik dikonsolidasikan. Satu file source dihapus, 39 file diperbarui dan enam residu npm di-prune tanpa perubahan lockfile.
- Build aktif, lint frontend, TypeScript, 83 SSR/helper, registry route, kontrak API, serta perbandingan suite MariaDB sebelum/sesudah lulus gate regresi. Suite tetap 185/260 lulus, 75 kegagalan baseline dengan pesan identik. [Laporan audit](docs/audit/CODE-CLEANUP-REPORT.md).

## 2026-12-22 · Pemindai dokumen trial dan acceptance

- Rilis `2026.12.22-clamd1` mengaktifkan socket ClamD persisten pada trial sesuai persetujuan pengguna; PDF bersih, EICAR, unduh dan retensi teruji.
- Acceptance scope aktif menutup 18 dari 20 task Testing. Lembar UAT 14 skenario tersedia.
- Rilis sebelumnya `2026.12.21-acceptance1` memperbaiki status aksesibel tombol tema, fokus keyboard dan pembungkusan kontrol pada layar sempit; regresi kapasitas batch RAB 100 baris ditambahkan.

## 2026-12-21 · Workspace desktop administrasi, laporan dan audit

- Master organisasi, jenis OPE dan satuan material menyediakan editor dari baris terkait. Editor koleksi mengirim versi yang dibaca saat dibuka, sehingga konflik versi mempertahankan isian.
- Pengguna memakai daftar-detail dengan filter URL serta aksi status, peran, organisasi, izin dan verifikasi per akun.
- Penomoran dan template PDF menyediakan detail versi. Urutan field PDF, batas lampiran per MIME dan daftar pemeriksa SPP dikelola dalam tabel.
- Laporan biaya, umur SPP, audit dan notifikasi menyediakan pilihan record, detail serta filter yang dapat dibuka ulang. Sinkronisasi eksternal PO/Receipt berstatus Deferred mengikuti D39.

## 2026-12-21 · Workspace desktop Persetujuan Saya, OPE, Dokumen dan Penyelesaian

- Antrean persetujuan dan OPE memakai daftar-detail serta pilihan URL. Dasar keputusan dan histori dibaca dari record sumber.
- Form OPE menyatukan informasi dan lampiran. Perencanaan OPE memakai tabel WBS, tugas, milestone dan jadwal.
- Dokumen dan versi PDF memakai tabel, pratinjau privat dan hasil retry per berkas. Penyelesaian Project memiliki navigasi lokal dan detail pengujian, temuan, BAST serta penutupan per record.

## 2026-12-21 · Workspace desktop SPP, PO dan Budget

- Form SPP dan PO memakai header dokumen, tabel item, dan tabel alokasi SPP. Kesalahan domain terkait kuantitas dan pilihan item terhubung ke baris.
- PO menampilkan saldo dan riwayat penerimaan serta retur per item.
- Budget memakai daftar-detail alokasi dengan filter URL dan editor plafon per tahun.

## 2026-12-21 · Workspace desktop dan tabel pengisian Project

- Sidebar workspace desktop dikelompokkan dan dapat diciutkan.
- RAB mendukung tambah dan ubah hingga 100 baris dengan satu kali simpan. Jika satu baris gagal, semua perubahan dalam batch dibatalkan.
- Tugas, subtugas dan bobot WBS tampil dalam tabel. Progres dan verifikasi tersedia dari baris tugas terkait.

## 2026-12-21 · Form konfigurasi Budget Code

- Pemilihan Budget Code menerapkan lingkup D29 untuk pratinjau dan penyimpanan. Form menyediakan format awal kategori, unit, tahun dua digit dan urutan.

## 2026-12-21 · Engineering Administration dan akun trial

- Nama role EA diganti menjadi Engineering Administration. Migrasi mempertahankan ID, penugasan pengguna, dan izin pada instalasi yang diperbarui tanpa reset.
- Seeder trial menginisialisasi delapan akun pada database `engineering_test` kosong dengan kata sandi dari input privat.

## 2026-12-21 · Tugas dan WBS Project otomatis

- Project Leader menyimpan tugas dan subtugas per penugasan. Subtugas dapat memiliki beberapa Project Member aktif.
- Bobot WBS dihitung ulang saat penugasan berubah. Pelaporan tersedia setelah tugas disimpan.

## 2026-12-21 · Draf dan revisi Project

- Engineering Manager membuat Draft dan memilih Project Leader dalam satu form. Leader melengkapi detail, lalu Manager pembuat dapat menyetujui Rev.1.
- Leader mengusulkan perubahan setelah persetujuan. Revisi aktif berganti setelah keputusan Manager dan nomor resmi dipertahankan.
- Daftar Project menampilkan Draft, Disetujui, Ditunda dan Batal. Arsip inisiatif lama tetap tersedia sesuai scope.

## 2026-12-21 · Buat tugas pertama

- Project Leader dapat membuat tugas pertama dengan mengisi nama, penanggung jawab, dan tanggal. Engiboard membuat paket kerja dasar dan mengaktifkan rencana saat tugas disimpan.

## 2026-12-21 · Perencanaan dan tugas

- Editor mengurutkan paket kerja, tugas, dan penyimpanan. Tugas memilih paket dari daftar. Saran bobot, milestone, dan kurva jadwal tampil sebagai bagian yang dapat dibuka.

## 2026-12-21 · Inisiatif Engineering Manager

- Manager mencatat dan menugaskan inisiatif pada halaman Project. Project Leader membuat serta mengajukan draf dari penugasannya.
- Detail Project menunjukkan sumber inisiatif dan pembuat draf. Manager tetap memutuskan draf Leader sesuai D15.

## 2026-12-21 · Pencatatan PO mandiri

- Tab Material mencatat PO resmi berbasis bukti, alokasi ke item SPP, serta penerimaan parsial dan retur terverifikasi.
- Rekonsiliasi menampilkan jumlah diminta, dipesan, dan diterima bersih. Laporan tahunan menampilkan Actual Cost PO mandiri yang sudah disetujui.

## 2026-12-20 · Pemantauan Administrator `2026.12.20-admin-monitor1`

- Role Administrator mendapat akses baca lintas Plant, Divisi dan Departemen untuk OPE, Project, WBS, Budget, RAB, SPP eksternal, status BAST, register aset teknis, dashboard, laporan dan audit bisnis.
- Persetujuan Saya menyediakan **Pantau antrean**. Daftar dokumen dan riwayat PDF dapat dibaca sebagai metadata. Pratinjau dan unduh memakai izin serta cakupan dokumen yang berlaku.
- Persetujuan dan perubahan data memakai role bisnis, penugasan, status dan aturan D15.

## 2026-12-20 · Impor dan Ekspor Master `2026.12.20-master-transfer1`

- Administrator dapat mengunduh template dan mengekspor CSV Satuan Material, Plant, Divisi dan Departemen.
- Pratinjau menampilkan perubahan dan kesalahan per baris. Impor memeriksa ulang versi dan cakupan induk, menerapkan perubahan dalam satu transaksi dan menyimpan audit.

## 2026-12-20 · PDF Ringkasan Project `2026.12.20-project-summary1`

- Project menampilkan pratinjau, penyimpanan generasi, dan unduhan PDF internal di tab Dokumen. Arsip menyimpan data dan template yang dipakai.
- Administrator menerbitkan versi judul, catatan kaki, dan pilihan field lewat Konfigurasi → Template PDF Project. PDF membaca nomor resmi Project dari register yang sudah ada.

## 2026-12-20 · Persetujuan Saya `2026.12.20-my-approvals1`

- Buka antrean pengajuan dari menu Persetujuan Saya. Filter menampilkan tindakan akun, pengajuan terkait yang menunggu pihak lain, dan pengajuan dikembalikan dengan alasan.
- Tautan membuka detail, tindakan berversi, dan riwayat pada modul sumber. Cakupan Client tetap OPE miliknya.

## 2026-12-20 · Master Satuan Material `2026.12.20-material-units1`

- Administrator dapat menambah, mengubah, mengurutkan, mengaktifkan, menonaktifkan, dan menghapus satuan yang belum digunakan. Dropdown RAB memakai satuan aktif dan mempertahankan satuan tersimpan pada item lama.

## 2026-12-20 · Akses Administrator `2026.12.20-admin-access1`

- Selaraskan akses Konfigurasi pada workspace dan API dengan peran Administrator dan izin pengaturan. Pengelolaan master dapat diakses dari Konfigurasi dengan izin tersebut.
- Pembuatan akun dengan peran dan pengelolaan izin eksplisit membutuhkan izin pengelolaan akun serta peran.

## 2026-12-20 · Area tujuan Project `2026.12.20-project-area1`

- Pilih Plant, Divisi, dan Departemen tujuan client dari master aktif saat membuat atau mengedit Project. Lokasi pelaksanaan dicatat terpisah.
- Pertahankan snapshot area proyek lama. Project approved mengubah area melalui revisi mayor dan menyimpan nomor resmi yang sudah terbit.

## 2026-12-19 · Poin effort planning `2026.12.19-effort1`

- Project Leader dapat menyarankan bobot lokal dari poin effort tugas. Bobot akhir dapat disesuaikan manual. Poin dan dasar usulan tercatat di versi rencana, tanpa migrasi.

## 2026-12-19 · Project Area dan rehearsal rilis `2026.12.19-roadmap1`

- Tambahkan pilihan Plant, Divisi dan Departemen yang saling bergantung pada draf dan editor Project. Perubahan area mengikuti default Engineering dan tinjauan revisi mayor untuk Project approved.
- Administrator dapat mencatat status PO/Receipt nonaktif dengan versi dan audit. Aktivasi ditolak selama integrasi Deferred/Disabled, dan endpoint serta pengingat PO/Receipt tetap nonaktif.
- Tambahkan inventaris baca-saja Client Request lama dan panduan backup, pemulihan, penerapan schema/permission serta UAT per peran.

## 2026-12-19 · QA dan pembatasan akses `2026.12.19-qa1`

- Scope Project core konsisten saat dibaca melalui API lama. Lampiran berklasifikasi memakai endpoint core dengan pemeriksaan integritas dan audit. Alasan unggahan internal disembunyikan dari Client.
- Endpoint delivery dan biaya Project core berbasis PO lama melaporkan integrasi nonaktif. Perbaiki urutan pelepasan foreign key saat rollback skema work management.
- Tambahkan cakupan tes akses, CSRF, dan approval OPE/Project serentak dengan perubahan penomoran.

## 2026-12-19 · Revisi F11.2 dan F10.3 `2026.12.19-report-upload2`

- Dashboard/CSV Budget resmi Project core dan estimasi SPP tercatat berdasarkan versi historis RAB, scope Manager/Analyst/Leader serta cap sesuai scope. Actual Cost, available, exposure belum tercakup PO dan forecast null selama integrasi belum tersedia. Aging membaca fakta serah terima eksternal terbaru.
- Filter laporan menampilkan hasil yang cocok dengan query aktif dan menahan ekspor selama data belum terkonfirmasi.
- Antrean upload create OPE dan detail OPE/Project mempertahankan key dan versi request pada hasil ambigu, melanjutkan file lain, retry berkas gagal saja dan menampilkan status per file. Replay tidak mengurangi versi terbaru.

## 2026-12-19 · Reporting, Dashboard dan Monitoring `2026.12.19-reporting1`

- Laporan finansial current view dengan filter proyek dan ekspor CSV memakai cakupan akses identik; nilai PO, B−A, exposure SPP, forecast dan overbudget disajikan tanpa snapshot historis.
- Dashboard lifecycle OPE/Project serta indikator progres fisik terverifikasi dan SPP/material terpisah.
- Workspace `/work/reports` menyediakan laporan finansial dan aging procurement. PO/Receipt tetap Deferred/Disabled.

## 2026-12-19 · Attachment Management `2026.12.19-attachments1`

- Kebijakan Admin lampiran mencakup jenis MIME yang diizinkan, batas per jenis, jumlah/agregat dan retensi. MIME ganda ditolak server.
- Form OPE/Project menampilkan status unggah per berkas dan mencoba ulang berkas gagal saja dengan versi record terbaru; isian form tetap tersedia.
- Histori menampilkan purpose, kategori OPE, nomor BAST, relasi penggantian, alasan, pengunggah, waktu dan retensi.

## 2026-12-19 · Approval, notifikasi dan audit `2026.12.19-approval-audit1`

- Menu Jejak audit untuk Administrator serta Manager/Analyst berwenang, filter objek dan riwayat BAST, pagination, perubahan master sebelum/sesudah dan penomoran.
- Notifikasi core dengan filter status baca, jumlah belum dibaca, pagination dan waktu Jakarta yang konsisten. Penugasan berakhir hanya menampilkan pemberitahuan tanpa tautan record. Client melihat peristiwa OPE publik miliknya.
- Status approval dan pelaksanaan, PIC dan anggota tercatat pada audit. Alokasi Budget resmi memiliki snapshot/hash keputusan, deteksi mismatch dan bukti agregat tahunan terbatas pada Manager.

## 2026-12-19 · SPP aktual `2026.12.19-spp-recording1`

- Rincian SPP multi-item, konteks Project/PIC/Tahun, vendor/lokasi/keterangan dan referensi/bukti privat.
- Manager memutuskan isi dengan snapshot/hash. Handoff mencatat tanggal aktual dan referensi independen dari approval.
- Koreksi berversi mempertahankan before/after dan identitas baris; baris historis tidak ikut cakupan SPP. Pembatalan mempertahankan histori.

## 2026-12-19 · Budget dan RAB `2026.12.19-budget-material1`

- Menu Budget memilih tahun terdaftar, Plant dan Project terlingkup serta mengelola alokasi resmi. Tab Project menyediakan daftar baca alokasi.
- RAB menampilkan subtotal estimasi diketahui dan total lengkap apabila seluruh harga tersedia. Tab Material menampilkan proses dan SPP eksternal secara terpisah.
- SPP satu RAB/tahun, agregasi kuantitas per satuan historis dan revisi item menunggu pemeriksa dampak yang ditunjuk. Keputusan SPP memperbarui versi item terkait.

## 2026-12-19 · Histori jadwal `2026.12.19-planning2`

- Milestone dalam editor rencana OPE/Project dapat mengaitkan WBS dari batch yang sama.
- Kurva jadwal kumulatif eksplisit menghasilkan progres rencana dan deviasi terhadap progres terverifikasi. Realisasi milestone menampilkan selisih hari.
- Daftar dan detail histori rencana terlingkup menampilkan snapshot versi terdahulu beserta aktor, alasan, jadwal dan bobot.

## 2026-12-19 · Rencana kerja `2026.12.19-planning1`

- OPE dan Project memakai rencana terpadu dengan kode unik, proteksi tugas menunggu verifikasi dan histori revisi.
- Usulan bobot merata, jumlah tugas dan durasi kalender dapat disesuaikan manual. Progres rollup dibulatkan sekali pada hasil akar.
- Form pelaporan dan verifikasi memakai kemampuan yang dihitung server; PIC dan scope keanggotaan aktif diperjelas.

## 2026-12-19 · Pemulihan bundle publik

- Pulihkan izin baca file di `public/build` setelah mode 0600 menyebabkan Nginx membalas 403 untuk bundle JavaScript. Form login kembali dirender tanpa mengubah isi build atau versi aplikasi.

## 2026-12-19 · Tinjauan pembatalan Project `2026.12.19-project-cancel1`

- Manager meninjau tugas, RAB, persiapan SPP, SPP dan alokasi Budget sebelum membatalkan Project.
- Pembatalan memerlukan alasan, tindak lanjut, dan tinjauan terbaru. Histori menyimpan ringkasan dampak serta keputusan. Project dengan revisi mayor tertunda perlu menyelesaikan keputusan revisi dahulu.

## 2026-12-19 · Lifecycle OPE `2026.12.19-ope-lifecycle1`

- Manager yang menjadi PIC dapat menetapkan target awal, mengajukan revisi dan pembatalan, mencatat carry over, serta memberi pembaruan kepada Client. Manager lain tetap diperlukan untuk keputusan atas usulan PIC tersebut.
- Client dan Manager dapat melihat permintaan pengembalian yang sedang menunggu. Satu pengajuan hanya menampung satu permintaan pengembalian sampai diputuskan.
- Leader lama tetap menerima notifikasi saat penugasan dialihkan. Daftar dan detail OPE menampilkan peringatan target terlewati kepada Engineering berwenang.

## 2026-12-19 · Penomoran dokumen dan Budget Code `2026.12.19-numbering1`

- Administrator dapat mencoba format baru sebelum menyimpan versi, melihat versi efektif, serta menelusuri histori konfigurasi dan alasan. Seri mendukung reset bulanan kalender dan validasi kapasitas digit.
- Project Leader dapat melihat calon Budget Code dari tahun, kategori, dan organisasi pemilik Project. Reguler dan Non-Budget memakai seri kategori dasar, unit, dan tahun yang sama serta melanjutkan urutan dari register lama.
- Approval mengunci seri saat menerbitkan nomor. Perubahan format mempertahankan kode terbit dan revisi alokasi mempertahankan kodenya.

## 2026-12-19 · Master organisasi dan akun Client `2026.12.19-identity1`

- Administrator dapat meninjau dan mengubah organisasi akun dengan pilihan Plant → Divisi → Departemen aktif. Daftar akun memperlihatkan hierarki yang terpasang.
- Validasi server melindungi seluruh hierarki default Engineering dari penonaktifan. Administrator dapat memilih default baru untuk Project baru. Perubahan master dan profil mempertahankan snapshot dokumen yang sudah dibuat.
- Client dengan organisasi yang belum ditetapkan atau sudah nonaktif tetap dapat membuka OPE miliknya. Pembuatan draf memerlukan organisasi aktif. Penetapan role Client membersihkan izin langsung lama dan mencabut kredensial terkait.

## 2026-12-18 · Review revisi mayor Project `2026.12.18-project-revision1`

- Ringkasan Project menautkan usulan pending; panel review menyajikan pengaju, histori keputusan, perbandingan nilai serta konflik header. Otorisasi dan alasan keputusan diperiksa server.
- Persetujuan menerapkan field yang berubah, termasuk kompatibilitas usulan lama. Pengembalian stale dapat dilakukan Manager lain. Notifikasi untuk Manager peninjau dan pengaju revisi dilengkapi.

## 2026-12-18 · Filter daftar pekerjaan `2026.12.18-work-filters1`

- Status pelaksanaan OPE/Project dapat difilter terpisah dari persetujuan, digabungkan dengan pencarian, dan direset bersama. Memakai query API existing; tampilan mobile/desktop dan scope diuji dengan Playwright pada MariaDB privat.

## 2026-12-18 · Tooling browser automation

- Playwright MCP dan Chrome DevTools MCP terpasang pada Codex dan diverifikasi melalui smoke browser Engiboard terisolasi. Workflow dan panduan permanen tersedia di [Browser Automation](docs/BROWSER-AUTOMATION.md).

## Pemuatan akun Pemeriksa SPP · 18 Desember 2026 · `2026.12.18-reviewers1`

- Di /work/configuration, daftar akun hanya diminta saat submenu Pemeriksa SPP dibuka dengan settings.manage dan users.manage. Kesalahan halaman akun dapat dicoba ulang di panel tersebut. Form menunggu seluruh halaman dan mempertahankan pilihan saat panel disembunyikan. API, izin, dependency dan data trial tidak berubah.

## 2026-12-18 · Tabel master dan verifikasi aset `2026.12.18-master-table1`

- Daftar Plant, Divisi, Departemen, jenis OPE dan histori penomoran disajikan sebagai tabel berkolom di desktop dan daftar berlabel di layar sempit. Daftar pengguna menampilkan kolom identitas, peran, departemen dan status. Aksi dan permission server tidak diubah.
- Setelah laporan perubahan tidak terlihat, endpoint publik login terbukti memuat entry build terbaru dan bundle workspace publik cocok hash lokal. Verifikasi browser login tidak dilakukan.

## 2026-12-18 · Penyajian menu dan validasi `2026.12.18-menu-presentation1`

- Pengelolaan pengguna menampilkan daftar, pencarian server, filter status, loading/error/empty dan form tambah yang dibuka melalui aksi; pemilihan peran memakai checkbox dengan aturan Client tetap berdiri sendiri.
- Tambahkan pencarian jenis OPE dan histori penomoran serta pencarian/filter master organisasi. Notifikasi menampilkan status dibaca dan waktu terformat. ActionForm dan Field bersama menampilkan ringkasan serta pesan validasi server di field terkait.
- Build aktif, TypeScript, lint dan 60 cek SSR/helper lulus. WorkspaceUxTest pada SQLite ditolak pelindung database sebelum pengujian; trial tidak di-reset. Browser/peran aktual belum diuji.

## 2026-12-18 · Submenu dan daftar konfigurasi `2026.12.18-config-crud1`

- Tempatkan Ringkasan, Jenis OPE, Organisasi, Penomoran, Lampiran, Pemeriksa SPP dan Integrasi sebagai submenu Konfigurasi sesuai hak akses, dengan navigasi horizontal pada layar sempit.
- Daftar ditampilkan lebih dahulu; form tambah/ubah dibuka berdasarkan tindakan. Kebijakan tunggal dan penunjukan menampilkan nilai saat ini sebelum diubah; histori penomoran tetap terlihat. Aksi hapus tidak ditambahkan pada pengaturan yang tidak mendukungnya.
- Build aktif, lint, TypeScript dan 52 pemeriksaan SSR/helper lulus; browser dan penyimpanan trial belum diuji.

## 2026-12-18 · UI/UX konfigurasi `2026.12.18-config-ux1`

- Bagi konfigurasi menjadi ringkasan dan navigasi jenis OPE, organisasi, penomoran, lampiran, pemeriksa SPP dan integrasi; status belum siap ditampilkan tanpa menetapkan nilai kebijakan baru.
- Form kebijakan lampiran memuat nilai tersimpan. Penunjukan pemeriksa ditampilkan sebagai pilihan tercentang, termasuk akun nonaktif/tidak ditemukan, dan daftar akun diambil dari seluruh halaman agar penyimpanan tidak diam-diam menghapus penunjukan yang tidak terlihat. Server tetap memvalidasi kelayakan dan versi.
- Navigasi/aksi mengikuti izin API dan role; tambah retry pemuatan serta keadaan kosong. Verifikasi dan batas browser ada pada catatan progres.

## 2026-12-18 · Tab lampiran OPE `2026.12.18-ope-attachments1`

- Form OPE baru memiliki tab lampiran untuk memilih PDF/PNG/JPEG, menentukan kategori dan alasan serta melihat pratinjau lokal dalam dialog. PDF menggunakan penampil browser; gambar mendukung zoom dan rotasi. Pola popup diadaptasi dari e-sppb-enterprise tanpa menyalin kode atau menambah dependency.
- Draf dibuat lebih dahulu; berkas diunggah berurutan menggunakan versi dari server dan kebijakan existing. Jika unggahan gagal atau hasilnya tidak pasti, proses berhenti dan pengguna dapat membuka riwayat draf sebelum mengulang.
- Pemeriksaan trial baca saja: kebijakan lampiran belum tersedia, jenis aktif 0. Browser dan unggahan trial belum diuji.

## 2026-12-18 · Pembuatan OPE dan versi footer `2026.12.18-ope-create1`

- Form pembuatan OPE dipisahkan dari form edit dengan kelompok isian, konteks tanggal kebutuhan, tahapan setelah simpan, organisasi pemohon dan persyaratan lampiran berdasarkan jenis aktif. Penyimpanan tetap membuat draf; pengajuan dan lampiran dilakukan pada detail sesuai konfigurasi dan hak akses.
- Footer workspace dan pengaturan menampilkan kode versi dari `config/engineering.php`; AGENTS mewajibkan kode baru setiap rilis perubahan aplikasi.
- Validasi lokal: React SSR, TypeScript, lint, tes workflow SQLite in-memory dan build aktif lulus. Browser/peran aktual dan acceptance MariaDB belum diuji.

## 2026-12-18 · Verifikasi akses dan skema trial OPE

- Akses TCP dan koneksi baca saja ke `engineering_test` berhasil setelah perubahan izin sesi. Pemeriksaan grant langsung mendeteksi `ALL PRIVILEGES` untuk database atau cakupan global; kredensial tidak dicatat.
- Migrasi `2026_12_18_100000_add_ope_revision_fields` sudah tercatat dan tujuh kolom terkait tersedia. Pemeriksaan ini tidak menjalankan migrasi dan tidak membuktikan acceptance workflow.
- Jenis OPE aktif belum dikonfigurasi dan kebijakan lampiran belum tersimpan. Pengaturan membutuhkan nilai dari Admin; tes workflow dan browser trial belum dilakukan.

## 2026-12-18 · OPE: status, pembatalan, revisi dan dokumen

- Perjelas ringkasan status/tanggal, tindakan per peran, pilihan keputusan Manager, perubahan status di histori, loading detail/dokumen dan hasil unggah sebagian. Status pelaksanaan OPE tidak lagi menyediakan pembatalan langsung oleh Manager.
- Source menambahkan pembatalan Client untuk draft/rejected; permintaan pengembalian selama approval; pembatalan pascadelegasi oleh Leader dengan keputusan Manager; carry over manual dan pembaruan ringkas untuk Client. Event, alasan resmi, scope dan notifikasi memakai histori OPE existing.
- Siapkan target awal Leader, revisi berurutan Manager–Client dan jenis/kategori lampiran yang dikelola Admin. Pada saat pengerjaan migrasi belum diverifikasi pada trial; verifikasi berikutnya tercatat di atas. Tidak ada pembatalan otomatis atau SLA prioritas.
- Pemeriksaan lokal tercatat pada `docs/DEVELOPMENT_PROGRESS.md`. Acceptance MariaDB, browser dan deployment database masih terbuka.

## 2026-12-18 · Shell workspace untuk pengaturan akun

- Halaman profil, keamanan dan tampilan memakai shell dan navigasi yang sama dengan `/work`; menu terfilter berdasarkan izin dari API `me`. Kondisi memuat/gagal menampilkan feedback dan opsi coba lagi.
- Pemeriksaan lint/format, TypeScript, build aktif dan referensi manifest lulus. Acceptance browser lintas peran masih terbuka.

## 2026-12-18 · Penyempurnaan antarmuka lintas aplikasi

- Perjelas identitas dan konteks tiap modul di shell workspace, navigasi aktif, pemisah panel bersama, daftar pekerjaan, dan navigasi bagian detail OPE/Project. Perbaiki kontras item navigasi aktif di tema gelap.
- Selaraskan tampilan autentikasi dan pengaturan akun dengan workspace; urutan keyboard halaman masuk mengikuti urutan kontrol pada layar.
- Validasi lokal: format/lint terarah, TypeScript, build aktif `public/build`, dan referensi manifest lulus. Acceptance browser, keyboard aktual, peran dan layar sempit belum dilakukan.

## 2026-12-18 · Konsistensi UI workspace dan validasi referensi MCP

- Seragamkan token fokus terang/gelap, foreground aksi destruktif, target tombol/input/menu mobile, tombol tutup dialog/sheet, label navigasi, tabel workspace dan feedback error/loading/empty melalui komponen bersama. Daftar Notifikasi kini membedakan loading dari kondisi kosong.
- Aktifkan aturan `.workspace-content` yang sudah tersedia pada landmark utama `/work`; rapikan state di OPE, Project, akun, konfigurasi, lampiran dan ringkasan. Alur, API, hak akses, peran dan data tidak berubah.
- Perbarui [pedoman UI/UX](docs/DESIGN_SYSTEM.md) dan [status MCP](docs/CODEX_MCP_SETUP.md): skill Pro Max terbaca, Frontend Inspo/shadcn callable di runtime sesi ini; CLI masih menampilkan Auth `Unsupported`. Contoh registry dipakai sebagai referensi adaptasi tanpa dependency tambahan.
- Validasi lokal PASS: `npm run check` pada 31 file terpilih dan `npm run types:check`. Setelah menemukan manifest aktif masih lama, jalankan `npm run build` ke `public/build`; manifest kini menunjuk CSS dan bundle workspace terbaru, sementara aset hash sebelumnya dipertahankan.
- Tes aplikasi dan acceptance browser/peran/ponsel/keyboard/pembaca layar tidak dijalankan. Database trial, konfigurasi production, package manifest/lockfile dan status roadmap tetap utuh.

## 2026-12-17 · Penyelarasan UI lintas workspace dan akun

- Selaraskan shell, ringkasan, halaman sambutan, panel, status, error dan kontrol tema dengan token semantic yang sudah ada; status good/wait kini menggunakan token tema terang/gelap, dan aksi destruktif memakai foreground token yang benar.
- Samakan label dan feedback autentikasi, passkey, keamanan akun serta kata sandi ke Bahasa Indonesia. Warna permission/navigasi dan alur bisnis tidak berubah.
- Menambahkan aturan penggunaan `Panel`/`PanelSection`, token status dan istilah antarmuka pada [pedoman UI/UX](docs/DESIGN_SYSTEM.md).
- Validasi lokal PASS: typecheck, format/lint terarah 29 file UI, dan build ke `/tmp`; browser/trial serta tes aplikasi tidak dijalankan.
- Background HTML pre-paint mengikuti token `--background`, dengan fallback sebelum stylesheet tersedia.

## 2026-12-17 · Keputusan lifecycle OPE

- Catat D42/ADR-042: pembatalan Client vs pembatalan pasca-delegasi, evaluasi carry over tanpa pembatalan otomatis, revisi pasca-approval dengan persetujuan Manager dan Client, batas histori/progres Client, kebijakan lampiran Admin dan pengingat target tanpa SLA.
- Histori Client kini menyembunyikan catatan review internal; ringkasan progres Client menampilkan status, progres terverifikasi dan milestone tanpa detail tugas/kriteria. Pembatalan, revisi, target dan kewajiban lampiran masih terbuka untuk implementasi.

## 2026-12-17 · Label editor permintaan OPE

- Ganti label tombol “Ubah header” menjadi “Ubah permintaan” karena editor membuka field permintaan, bukan hanya header.

## 2026-12-17 · Penyempurnaan menyeluruh menu OPE

- Pisahkan informasi permintaan, tindakan, tim, dan histori dalam panel berjudul serta segmen yang memiliki pembatas konsisten. Form, daftar, status, dan navigasi detail OPE diperjelas dengan hierarki serta istilah yang sesuai.
- Histori keputusan kini menampilkan waktu lokal, pelaku, versi, dan alasan. Histori dokumen menampilkan pengunggah, waktu, alasan unggah, kategori, relasi versi pengganti, status versi, retensi, serta hash dan kebijakan lampiran.
- Respons detail menambahkan nama pelaku histori; respons daftar dokumen menambahkan nama pengunggah dan alasan unggah dari audit yang sudah tersimpan. Scope/permission dan workflow server tidak berubah.

## 2026-12-17 · Pedoman dokumentasi UI/UX

- Audit dan satukan stack, token, pola komponen, UX peran, responsif, aksesibilitas WCAG 2.2 AA target, workflow agent, status referensi dan batas kompatibilitas pada [pedoman UI/UX](docs/DESIGN_SYSTEM.md).
- Koreksi README dan panduan aktif agar menunjuk `/work`; tandai ADR/review/laporan ux1 yang menyebut `/engineering` sebagai sejarah. Tidak mengubah source aplikasi, dependency, konfigurasi MCP, database atau roadmap.

## 2026-12-17 · Cleanup repositori

- Pisahkan Ringkasan dan Notifikasi workspace, gunakan satu daftar label histori, dan satukan filter dokumen OPE/Project yang dipakai controller.
- Hapus komponen React tanpa pemanggil, lima dependensi Radix langsung, dan artefak pengujian usang. Inventaris route serta kontrak API tetap cocok dengan baseline. [Audit dan hasil pemeriksaan](docs/REPOSITORY_CLEANUP.md).

## 2026-12-17 · Hapus workspace web lama

- Hapus route `/engineering` beserta subhalaman, controller, tautan Arsip legacy, dan komponen React yang hanya dipakai workspace lama. `/dashboard` mengarah ke `/work`.

## 2026-12-17 · Daftar pekerjaan responsif

- Daftar OPE dan Project menampilkan kartu pada layar sempit dan tabel ringkas pada desktop. Pencarian judul, nama, atau nomor menyediakan reset filter, jumlah hasil, status pemuatan, dan percobaan ulang.

## 2026-12-17 · Tampilan workspace OPE dan Project

- Gunakan satu layout untuk `/work` dengan navigasi sesuai peran dan menu akun. Perbarui kartu ringkasan, daftar yang bisa digulir, header detail, dan kontrol formulir bersama.

## 2026-12-16 · Tanda tangan Manager dan retensi dokumen

- Tambahkan tanda tangan internal Manager pada Project BAST dengan persetujuan eksplisit, kata sandi, identitas, versi dan hash PDF. EA tetap memeriksa tanda tangan Client eksternal. Metode PDF dengan tanda tangan kedua pihak tetap tersedia.
- Simpan versi kebijakan serta tanggal retensi minimum pada unggahan. Arsip Project BAST mengikuti minimum sepuluh tahun. [Prosedur dokumen](docs/modules/attachments.md)

## 2026-12-16 · Tindak lanjut penutupan Project

- Hubungkan rilis dan arsip Project BAST ke hash PDF yang sedang ditinjau. Periksa kembali arsip dan basis teknis serta minta kata sandi Manager pada keputusan penutupan.
- Izinkan perbaikan temuan minor sesuai pengecualian yang disetujui dan verifikasi terpisah oleh Leader. Kewajiban administratif memiliki pengajuan penyelesaian, keputusan Manager lain, bukti privat dan histori.
- Tambahkan migration review tindak lanjut dan kontrak API. [Prosedur BAST dan penutupan](docs/modules/bast.md)

## 2026-12-16 · Source OPE dan Project independen

- Tambahkan workspace `/work`, migration dan API core untuk organisasi, penomoran, approval, perencanaan hierarkis, antrean tugas, Budget resmi, RAB dan SPP eksternal.
- Terapkan batas Client pada OPE sendiri, privasi BAST OPE, verifikasi terpisah, UAT dan BAST Project dengan bukti eksternal, serta penutupan proyek dengan kewajiban yang dicatat.
- Pertahankan histori legacy dan nonaktifkan PO/Receipt manual. Tambahkan kontrak API source dan prosedur instalasi Administrator pertama. Lihat [status implementasi](docs/VIBE_IMPLEMENTATION.md) dan [panduan instalasi](docs/INITIAL_INSTALL.md).

## 2026-12-16 · Perbaikan dokumentasi audit Markdown

- Terapkan koreksi C1–C4, overlay baseline H2–H8, sinkronisasi M1–M8 dan disposisi seluruh 32 ID pada [register](docs/MARKDOWN_AUDIT_REGISTER.md); riwayat dan specification asli dipertahankan.
- Inventaris desain API memakai lifecycle/ref/note, 110 baris asal dan 14 proposed OPE/Project independen. Kontrak implemented dan runtime tidak diubah.
- Identifikasi consumer runtime permission JSON; H1 tetap backlog implementasi dengan [overlay target](docs/design/PERMISSIONS_TARGET.md). A1–A5 mempunyai pertanyaan/usulan detail tanpa kebijakan sepihak; L1–L5 tidak memerlukan koreksi.
- [QA aktual dokumentasi](docs/MARKDOWN_AUDIT_QA.md): parse CSV/JSON, navigasi, integritas dan roadmap. Tidak menjalankan tes aplikasi/database. Progres bisnis tetap 8/90 overall dan 8/86 aktif.

> **Konteks riwayat:** angka 27/44 atau 30/44 dan hasil tes rilis bertanggal di dokumen ini adalah roadmap v1, bukan progres atau acceptance scope D41 sekarang. Gunakan [roadmap v2](docs/ROADMAP_BASELINE.md) untuk progres terkini; riwayat implementasi tetap dipertahankan.

## 2026-12-16 · Konfirmasi default Sepanjang dan dokumen BAST OPE

- Catat konfirmasi bahwa Sepanjang adalah SJA-I; ubah F2.5 dari Blocked menjadi Not Started karena konfigurasi default belum diimplementasikan.
- Tegaskan BAST OPE dapat dilihat dan diunggah oleh Engineering yang berwenang pada OPE. Tanda tangan, penerimaan, persetujuan dan akses Client dikesampingkan dari scope aktif.
- Dokumentasi saja; tidak ada perubahan source/database atau tes aplikasi.


## 2026-12-16 · Finalisasi scope OPE/Project dan roadmap v2

- Tambahkan D33–D41/ADR-041: approval OPE dan Project, numbering dinamis, WBS hierarkis, master organisasi terbaru, pemisahan Budget/RAB/SPP, integrasi PO/Receipt disabled, lampiran configurable, dan aturan roadmap.
- Rebase roadmap dari 27/44 menjadi 90 unit kerja berbasis bukti source: 8 Completed; overall 8/90 (8,9%), aktif 8/86 (9,3%); 4 Deferred. Pertahankan baseline lama sebagai arsip.
- Perjelas konfirmasi Admin untuk alias Sepanjang–SJA-I dan isu terbuka BAST OPE. Koreksi manual agar workflow legacy tidak disalahartikan sebagai proses target.
- Dokumentasi saja; tidak mengubah runtime/API/UI/schema/database, menjalankan tes, atau menerapkan migrasi.


## 2026-12-15 · OPE dan Project dipisahkan

- D31/D32 dan ADR-040: Client dapat mengelola OPE miliknya; Manager mendelegasikan langsung ke Project Leader. Tidak ada approval EA atau pembuatan Project otomatis. Project tetap workspace internal Engineering.
- Catat desain master Plant → Divisi → Departemen, seed Plant/OPS/ENG, tab Project, Budget Generator, satu rencana WBS/tugas/milestone, RAB estimasi dan keterkaitan SPP/PO/receipt.
- Perbaiki permission matrix dan manual agar akun Client dibatasi pada OPE; dokumentasi alur Client Request lama diberi label legacy.
- Membaca struktur contoh PO lokal secara read-only. Tidak mengubah source atau database; tes NOT RUN. Roadmap perlu direbaselined akibat perubahan scope.


## 2026-12-15 · Scope Project Management internal Engineering

- D30 menetapkan seluruh proyek dimiliki Departemen Engineering; pengguna aplikasi internal Engineering, Client tetap pihak eksternal tanpa akun.
- Organisasi default: PT Santos Jaya Abadi Sepanjang Plant → Operational → Engineering. Kode Plant, Budget prefix dan alamat Sepanjang belum tersedia; tidak disamakan dengan SJA-SPJ.
- Batasi D28, ubah intake menjadi internal Engineering, tandai manual Client historis, dan catat penyelarasan intake, UAT eksternal serta penerimaan/tanda tangan BAST sebagai pekerjaan roadmap. Lokasi project terpisah dari organisasi pemilik; kode/prefix/alamat Plant Sepanjang belum diberikan.
- Dokumentasi/keputusan saja; source/API/UI/schema/database belum diubah. Tes otomatis NOT RUN.

## 2026-12-15 · Pemetaan Budget Code anggaran

- Dokumentasikan D29/ADR-038: pemetaan kategori untuk SJA 1/2/5 ke digit unit 1/2/4, format kode/tahun/urutan, dan lanjutan nomor Non-Budget berdasarkan urutan reguler terakhir yang cocok.
- Bedakan Budget Code kelompok anggaran dari kode RAB internal per item SPP. Konfirmasi arti NB/ENG dan pola B1ENG kepada pihak Finance tetap terbuka; tidak menambah role/posting Finance.
- Dokumentasi saja; master/validator Budget Code belum diimplementasikan. Tes runtime NOT RUN.

## 2026-12-15 · Hirarki organisasi Client dan Permintaan Client

- Catat D28: profil Client memakai Plant → Divisi → Departemen dengan master berjenjang dan pilihan parent-child aktif; Request mewarisi snapshot organisasi pemohon. Seed awal memuat empat Plant dan hanya OPS/ENG di SJA-SPJ sesuai data yang diberikan.
- Revisi field Plant: tambahkan Budget prefix dengan pemetaan SJA-SPJ / SJA 1, SJA-KRW / SJA 2, SJA-SKD / SJA 3, dan SJA-SMG / SJA 5; nama dan alamat tercatat di modul Identity.
- Hapus Ruang Lingkup dari form/detail/edit Request; scope proyek tetap pada survei. Tentukan kolom list dan metadata edit sesuai arahan, dengan nomor kode sementara sistem dan tanggal request read-only.
- Dokumentasi saja; source saat ini masih department datar, request scope wajib dan UI belum menampilkan Plant/Divisi. Tidak ada migration, data seed, atau perubahan runtime.

## 2026-12-15 · Penanggung jawab tugas

- Catat D27: penanggung jawab tugas dapat berupa Project Leader, Leader lain yang memiliki akses proyek, atau Project Member; larangan verifikasi pekerjaan sendiri tetap.
- Jelaskan batas source saat ini (hanya Member aktif proyek) dan pekerjaan implementasi akses/progres/verifikasi yang diperlukan. Tambahkan item roadmap P3.
- Dokumentasi saja; belum mengubah UI/API/otorisasi atau database.

## 2026-12-15 · Analisis pemangkasan approval

- Identifikasi antrean tunggu/review berulang RAB, SPP, PO sebagai langkah yang dapat dipangkas dengan rapat Engineering bersama; rekomendasi Analyst dan keputusan formal Manager tetap dicatat pada versi yang sama.
- Tegaskan review Analyst/EA/Fixed Asset bukan tahap wajib penutupan menurut D24; blocker operasional/ledger/aset serta keputusan Manager tetap.
- Selaraskan workflow, modul budget/BAST, manual RAB/SPP/PO dan strategi E2E. Current source RAB masih memiliki transisi Analyst lalu Manager; dokumen tidak mengklaim perubahan runtime.
- Dokumentasi saja; tidak mengubah source aplikasi/API/UI/database atau menjalankan tes otomatis.

## 2026-12-15 · Klarifikasi form rencana terpadu

- Catat D26: WBS, Tugas, dan Milestone perlu dapat dimasukkan bersama dalam satu form dan satu pengiriman atomik, tanpa mengulang konteks proyek; record tetap berbeda.
- Koreksi catatan sebelumnya yang hanya menyatukan area/menu. UI sekarang masih editor terpisah dan belum memenuhi kebutuhan tersebut; roadmap mencatat pekerjaan API/UI/acceptance yang tersisa.
- Dokumentasi/keputusan saja. Belum ada perubahan source aplikasi atau database.

## 2026-12-15 · Satu area Perencanaan proyek

- Perjelas WBS, Tugas, Milestone dan baseline jadwal sebagai satu area kerja Perencanaan pada detail proyek, dengan urutan penyusunan yang mudah diikuti.
- Tegaskan record tetap berbeda untuk menjaga fungsi struktur lingkup, progres/dependensi, dan kriteria penerimaan. Source UI saat ini sudah memakai satu bagian Perencanaan dengan tab internal.
- Dokumentasi saja; tidak ada perubahan UI/API/schema/data atau tes aplikasi.

## 2026-12-15 · Penyederhanaan panduan approval Engineering

- Selaraskan Business Workflow dengan keputusan aktif: Manager menyetujui RAB, isi SPP, dan biaya PO; hapus pernyataan lama bahwa SPP tidak memerlukan approval.
- Satukan pemeriksaan teknis/komersial internal dalam rapat Engineering bersama, dengan checklist ringkas, PIC/tenggat, dan keputusan formal dicatat pada versi dokumen terkait. Perbarui modul budget/SPP/PO serta panduan alur dan peran.
- Dokumentasi saja. Tidak mengubah otoritas, source/runtime, API/UI/schema, database trial, atau status implementasi. Rapat/notulen tidak otomatis didukung aplikasi.

## 2026-12-15 · Konvensi Kode Budget SPP

- Record user-confirmed D25: internal RAB item codes (such as RAB-001) are the Budget Code displayed per SPP item; approved aggregate RAB groups remain the sole source of budget allocation, and unpriced detail rows do not add to the annual rollup.
- Clarify that simulated SPP dates are planning data, not dates of issued documents. This is documentation only; SPP mapping, API/UI/schema and acceptance remain to be implemented.

## 2026-12-15 · Penyiapan MCP Codex CLI

- Add a project MCP configuration template and SSH activation runbook for Context7 OAuth, pinned Playwright headless/isolated and disabled-until-installed Laravel Boost.
- Link setup/status from AI entry points and record actual CLI/runtime checks, read-only configuration and Packagist DNS blocker. No effective MCP registration, dependency/lockfile change or database operation.

## 2026-12-15 · Panduan skill teknis AI

- Add four project-local skills for Laravel/Inertia, React/TypeScript, MariaDB and browser acceptance under docs/skills/, preserving the original specification.
- Route AI through AGENTS.md, SKILL.md, README and session/collaboration guidance; distinguish optional MCP tools from installed dependencies and actual test evidence.
- Documentation only; no runtime, database, dependency or lockfile changes.

## 2026.12.14-asset2

- Add project-scoped asset value allocation from reconciled approved PO actual, shared source limits, whole-IDR amounts, source/version fences and atomic release/history.
- Add independent asset value verification with private asset evidence and immutable basis snapshots, separate from technical verification and without extra actual/accounting posting.
- Flag changed/overallocated/invalid PO sources, retain prior asset values and verification history, persist idempotent source events and notify current asset officers.
- Add six API operations, a focused asset detail panel and explicit read/allocation permissions. Preserve legacy technical workflow, dependencies, manual-trial data and production gate.

## 2026.12.14-cost1

- Add Manager approval of current SPP content and Analyst-proposed PO cost revisions, with private evidence, no-self guards, net/VAT/FX/Half-Up calculations and locked fiscal-year attribution.
- Post append-only actual deltas on approved PO versions, retain prior balance for pending/rejected revisions and reconcile partial/full cancellation against verified net receipts.
- Add project actual/available/exposure/forecast and fulfillment reconciliation, critical-project NCR hold, private cross-project PO review for Managers, scoped Leader summaries and seven API operations.
- Preserve manual trial data and lockfiles. Handle lock-timeout/nested deadlock as rolled-back 409 with no success replay; test two real guarded processes including overbudget notification locks. Source-only migration/provisioning readiness; no production activation.

## 2026.12.14-doa1

- Add project/time-scoped RAB authority delegation between existing authorized Managers, current-password confirmation, versioned revocation, private history and workflow notices without new privileges.
- Integrate explicit delegation selection, no-self guards, immutable approval attribution and atomic usage records; order participant account locks before the mutation actor mutex to serialize revocation safely.
- Add five API operations, React management/decision dialogs, three-table migration, compatible schema readiness and provisioning output. Full isolated MariaDB suite: 162 tests / 2455 assertions; frontend and contract gates pass. No shared database migration or production activation.

## Shared-workspace handoff · 2026-12-14

- Add a cooperative single-writer session marker, private context/source/progress checkpoints, curated handoff/log, manual Share/export attachments and explicit pending-snapshot/recovery states.
- Document the cross-account start prompt and require checkpoint/progress updates in AGENTS.md. Keep raw snapshots and Share links out of source manifests; exclude Python bytecode/cache.
- Add 15 isolated script tests including concurrent writers and failure recovery; include them in verify.sh. No application/API/schema/environment/dependency changes or trial database operations.

## 2026.12.14-rab1

- Add Manager RAB approval/return/rejection after Analyst recommendation, with submitter/draft-creator separation, immutable SHA-256 approval evidence and revisions that retain previous approved allocations until replaced.
- Add versioned annual caps, audit history, latest-approved rollup projections and sorted funding-year locks shared by approvals and cap changes. Verify concurrent competing approvals on real MariaDB processes.
- Add five compatible API operations, Manager/project/annual UI, decision notices, migration preserving legacy approved totals without forged approval metadata, and safe legacy reads before migration. Update provisioning readiness output; no shared database migration or production activation.
- Keep DoA and disputed actual-cost/Finance policy outside this change; preserve dependencies and manual trial data.

## Final business-policy ratification · 2026-12-14

- Record user-approved D09–D20, D21.1, D21.2 and D22; revise prior no-SPP-approval in D03 and preserve the latest clarification that actual cost remains PO-based. Preserve original specification and document previous active rules as history.
- Document hybrid annual rollup/cap, PO-based actual without duplicate commitment deduction, tax/FX/rounding, Non-PO, Manager/DoA, internal signatures, partial/conditional BAST and department monitoring. Add implementation checklist and locked dependency architecture register.
- Apply clarification: no Finance role/posting, Cost Control maps to Engineering Analyst, and D21.1 governs SPP/project rather than Client Request. Documentation only: no runtime, API, UI, schema, environment or production workflow activation.

## MariaDB acceptance · 2026-12-14

- Add a private native MariaDB acceptance runner using engineering_test credentials from .env.testing without modifying environment files or resetting manual-trial data. Stop and clean its disposable socket-only instance after tests.
- Verify actual server identities before allowing tests against a database with the same name as the live trial; deny same-server aliases and unverifiable identities. Add guard regression and real MariaDB decimal/rollback/constraint/independent-connection locking tests.
- Route verify.sh database tests through the isolated runner; document reproducible commands and remaining acceptance limits. No application schema, API or UI changes.

## 2026.12.14-ux1

- Restructure the workspace with permission-aware grouped navigation, guarded persistent URLs, separate lists/details/create forms and focused project sections with next-actor guidance.
- Add hierarchical WBS rendering with compatible flat fallback, modal planning/budget editors, focused user administration, shared field validation, core-form navigation guards and consistent operational lists/dialogs/status styling.
- Integrate the reviewed My Work queue with strict assignment/current membership/active Leader scope and existing task mutation APIs. Add literal server search and status filters; optional project actor names and WBS tree metadata.
- Synchronize the 133-operation contract, security/architecture/trial documentation and quality scripts; add five feature tests and 16 URL/React SSR checks. Full isolated suite: 131 tests / 2167 assertions. No migrations or manual-trial database changes. Browser/MariaDB acceptance remains open.

## Unreleased

- Explain why WBS/task/milestone editing is unavailable before Client scope confirmation, and guide the assigned Leader and project Client through the existing survey-to-planning flow. Preserve backend authorization and state guards. Release identifier: 2026.12.14-ui8.

- Let Administrators approve email access for existing active accounts from the users list, with password confirmation, reason, account version and email binding. Revoke old sessions/tokens, preserve roles and record approval in system audit.
- Add email status to user listings and an idempotent email-approval API, with stale/inactive/self/unauthorized protection. No migration or automatic account changes. Release identifier: 2026.12.14-ui7.

- Fix false 429 responses on password confirmation after ordinary API requests by separating numeric throttle counters for API, password confirmation, email verification and password updates. Keep every existing quota, authentication check and Retry-After response. Release identifier: 2026.12.14-ui6.

- Add the default-checked Require email verification option to Administrator account creation. An unchecked option approves email access immediately using the existing Laravel timestamp, with unchanged role/MFA checks.
- Record and display the choice in account audit, keep email changes subject to verification, and preserve existing accounts. Add optional require_email_verification to the create API and a nullable audit field. Trial UI version: 2026.12.14-ui5.

- Explain blocked self-review for multi-role requesters in the workspace and hide forbidden review/decision and leader-assignment actions on their own requests.
- Keep 403/FORBIDDEN with a fixed safe self-review message. Add bounded private diagnostics only for debug-enabled local manual trials; preserve all authorization and generic internal error responses. Trial UI version: 2026.12.14-ui4.

- Add an operator-only trial verification link reader that decodes logged HTML/Markdown, checks configured origin, signature and expiry, and prints a copyable URL. Replace raw log-line copying instructions; preserve signed verification and database contents.

- Translate email verification into Indonesian and explain log-only mail delivery specifically for the manual trial. Distinguish recorded trial links from real email delivery and submit logout using POST.
- Keep signed verification and verified dashboard access mandatory; test trial/SMTP hints and HTTPS verification end to end. Release identifier: 2026.12.14-ui3.

- Fix mixed content behind a loopback Cloudflare Tunnel by trusting only its forwarded scheme; keep forwarded host and remote proxy headers untrusted.
- Persist local HTTPS origin, asset URL, Sanctum host and secure host-only cookies without touching database credentials. Reuse configured HTTPS origin in the launcher without patching source at startup.
- Replace the remaining starter dashboard entry with the Engiboard workspace; identify this release as 2026.12.14-ui2.

- Add a source manifest regeneration script that excludes private configuration, archives, dependencies and runtime data.

- Consolidate application source, dependencies, private configuration and storage into the workspace root. Archive previous directories privately and retain dev as a compatibility symlink.
- Install dependencies in place from existing lockfiles; run serve/provision scripts from the workspace root. Preserve unfinished My Work changes as a reviewable patch.

- Replace the starter welcome screen with Engiboard entry and Indonesian login, and remove duplicate starter/workspace navigation.
- Add role-scoped desktop sidebar, mobile drawer, account actions, Administrator setup guidance, and visible server version.
- Retain upstream starter and Engiboard UI changes directly in the active source.

- Configure the manual trial checkout to use engineering_test with its existing test credentials and a separate session/cache namespace.
- Allow the development serve/provision scripts to select the explicitly configured trial database. Stop test bootstrap before a database reset can affect the marked manual trial database.

- Prepare a complete development checkout for direct trial, with current source, private configuration, dependencies, and rebuilt assets. Document Ubuntu SSH and Cloudflare access.

- Build frontend assets before the full starter and Engineering test suite in the quality gate.
- Add cookie-session CSRF regression coverage for Client Requests and SPP, plus real Sanctum bearer-token scope, retry, and revocation checks.

- Complete in-app notifications for the available operational workflows, including PO project alerts, SPP handoff, assets, technical tests, UAT, punch repair, and BAST drafts.
- Add retry-safe delivery overdue reminders based on current ETA and verified quantities. Aggregate all notification inbox counts in the navigation badge.

- Add transactional material receipt and return notifications for assigned Leaders and recording Members, with current-scope inbox checks.

- Add scoped RAB submission and review-result notifications with transactional delivery, pagination, and private read state.

- Add transactional request workflow notifications for verification, Manager decisions, corrections, Leader assignment, and project registration. Recheck recipient permissions and scope on every inbox read.

- Add department master data with legacy user mapping and active department selection.
- Add configurable Fortify MFA enforcement for Engineering sessions and newly issued device tokens.
- Add decimal comparison against the preceding RAB version and scoped task lifecycle notifications.
- Add five API operations. The implementation contract now covers 123 operations.


- Preserve sessions, roles and tokens when project history prevents self-service profile deletion. Extend the contract gate to check unique operation IDs, required path variables, and local references.
- Add a project membership list and versioned, audited removal. Keep historical work and deny further project access derived from that membership. Align newly created user model state with database defaults and run the starter web suite in the full package check.
- Add versioned schedule baselines, Jakarta-date planned progress and signed schedule variance for internal project users. Retain prior curves and keep Client publications scoped.
- Add audited reassignment of a registered project's Leader and update access to the original request atomically. Paginate assignment candidates and in-app notifications.
- Update the Procurement aging response contract and collect all listed migration paths during a development update. Preserve locally edited documentation.

- Add scoped in-app reminders for due Procurement follow-ups, private read state, and retry-safe daily scheduling in development.

- Add role-scoped operational dashboard metrics and a Procurement SPP aging report with matching CSV export filters.

- Scope request and project records by the applicable role and record relationship. Asset-only users get no project records until asset-linked access is implemented.
- Allow an Engineering Manager to return a verified request for revision. Require a reason to resume review and retain decision reasons in the audit history.
- Align application frontend files and patched authentication pages with the selected starter formatter. Run the frontend gate on application source and validate the testing environment before dependency checks.
- Add account activation and deactivation to the Administrator console and API. Record status changes in the audit log, check the account version, and revoke existing sessions and tokens on deactivation.
- Give device-token management a separate rate-limit counter so regular API activity leaves the six-request token allowance available.
- Let Administrators change another user's assigned roles with password confirmation and an account version check. A changed role set revokes the user's credentials and records the previous and new assignments.
- Add a paginated account audit view with an allowlist of account actions and response fields.
- Add private request and project attachments with type validation, ClamAV scanning, version checks, and authorization on each download.
- Add paginated business audit for scoped request and project activity with redacted event fields.
- Add project WBS, task assignments and dependencies, progress review with private evidence, milestone dates and acceptance criteria, and client-safe progress publications.
- Add funding years, version-checked project budget drafts per WBS, and an annual rollup of draft amounts. Calculate line subtotals in IDR on the server with decimal arithmetic.
- Add RAB submission, an Analyst review queue, recommendations and returns, and a new draft from the latest returned version. Keep previous version lines and review history intact.
- Add SPP registration with items from approved project budget codes, private handoff evidence, and an Analyst queue based on recorded Procurement receipt dates.
- Record post-handoff SPP corrections with evidence, version checks, and before-and-after snapshots. Add Analyst follow-up logs with optional item, dates, and evidence.

- Record versioned SPP cancellation with private evidence, preserve the handoff and history, and stop follow-up on cancelled SPPs.
- Record official PO evidence and reconciled quantities and document amounts across SPPs. Derive item fulfillment and filter the Analyst queue by outstanding quantities.

- Record and review material receipts and returns against project-scoped PO allocations. Track verified delivery quantities and retain private proof and archive attachments.

- Track and revise expected arrival dates per PO allocation. Expose scoped ETA history and an overdue status based on verified receipts and returns.

- Register and verify technical project assets and improvements with scoped project access, private supporting files, and retained correction history.

- Record technical tests, publish scoped Client UAT, create punch list items from failed decisions, and verify repairs with private evidence. Show UAT, critical findings, and asset prerequisites for handover.

- Submit scoped handover requests, prepare versioned BAST drafts with private evidence, and record independent Leader review against the current UAT and asset prerequisites.

## v0.1.0-source — development candidate

- Preserve specification v1.0 in distribution. Official starter checkout/merge script, dependency gate and no invented lockfiles.
- Laravel code: 8 role seed, identity, token, API errors, audit, scoped request/project, workflow, survey & client scope confirmation, member assignment; React UI uses same REST API.
- Hand-authored OpenAPI draft for 19 route-method operations; route coverage checker, feature tests pending MariaDB runtime.
- No financial posting, SPP/PO, asset or BAST implementation; all production blocked until verified and SOP approved.

## 2026.12.15-handover1 · 15 Desember 2026

- BAST penuh dengan PDF kanonis/hash, persetujuan Manager+Client dan FA mengetahui bila relevan; jalur in-app atau unggah PDF diverifikasi EA independen. Reautentikasi, persetujuan eksplisit, audit akun/waktu/IP/perangkat, arsip PDF+bukti minimal 10 tahun dan koreksi formal tercatat.
- Penutupan D24 oleh Manager bukan Leader pengaju, pemeriksaan kebutuhan fisik/ledger/aset, pengecualian dengan PIC/tenggat/alasan/bukti, tindak lanjut setelah closed serta pembatasan transaksi baru.
- Dashboard biaya per proyek/tahun terlingkup, cap/rollup, B−A, exposure/forecast unknown, overbudget dan KPI BAST/penutupan.
- Delapan tabel source, API/UI/permission/kontrak 179 operasi, tes fitur/konkurensi, readiness provision dan dokumentasi. Tidak menerapkan schema ke trial. [Laporan](docs/HANDOVER_IMPLEMENTATION.md).

## Manual pengguna · 15 Desember 2026

- Panduan delapan peran, 52 kasus operasional lintas modul, 12penanganan kendala, diagram siklus, katalog kasus bertaut, glosarium dan referensi source handover1.
- Membedakan peran Administrator/EA, approval dan handoff SPP, pemenuhan alokasi vs penerimaan fisik, kewenangan pembatalan PO oleh Manager, dua jalur BAST dan kewajiban pascapenutupan.
- Hanya dokumentasi dan tautan README; tanpa perubahan runtime/API/schema/dependency atau data. Progres tetap 30/44. [Manual](docs/manual/README.md).

