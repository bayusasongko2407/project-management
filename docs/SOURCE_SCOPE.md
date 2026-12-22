# Rilis source v0.1 — development

## 22 Desember 2026 · Hierarki tugas, Kode Budget RAB dan SPP lintas Project

Rilis `2026.12.22-wbs-rab1` memperjelas hierarki tugas, menampilkan bobot lokal dan efektif dalam WBS, dan memakai Kode Budget resmi pada RAB. Modul SPP mendukung baris dari beberapa Project dalam satu Tahun Budget dengan satu keputusan Manager per dokumen. [Rincian rilis dan verifikasi](sessions/20261222T084818Z-b14e6ab1-wbs-rab1.md).

## 22 Desember 2026 · Form desktop dan tabel isian

Rilis `2026.12.22-form-ui1` menerapkan penanda baris aktif, kepadatan editor desktop, perataan input angka, label field pada ringkasan validasi, dan fokus ke kontrol dalam rincian bersarang. Editor alokasi biaya aset memakai tabel sumber, nilai IDR, dan aksi. Kontrak penyimpanan tetap. [Verifikasi dan batas pengujian](sessions/20261222T065140Z-8581815f-form-ui1.md).

22 Desember 2026 · `2026.12.22-role-scope1`: role internal membaca Project/OPE sesuai izin; EA/Analyst beroperasi fungsional tanpa membership, Fixed Asset applicable; Leader/Member berdasarkan penugasan. Scope tim, dokumen privat, dan approval tetap diperiksa. [Bukti sesi](sessions/20261222T061317Z-545d1a37-role-scope1.md).

22 Desember 2026 · `2026.12.22-unit-master1` menghubungkan Master Satuan ke PO mandiri, dengan validasi satuan aktif, preservasi satuan dokumen sumber, dan proteksi histori. Tidak memerlukan migrasi.

22 Desember 2026 · `2026.12.22-currency-format1` menambah format angka berversi per Mata Uang tanpa migrasi. [Bukti sesi](sessions/20261222T032644Z-27f6ddb7-currency-format1.md).

22 Desember 2026 · `2026.12.22-project-team1` menambah tabel Daftar Anggota Project di Perencanaan dan Penugasan, kategori kontribusi KPI, serta pengaktifan kembali anggota di F5/F6. Status baseline tetap. [Bukti sesi](sessions/20261222T025253Z-3f42f745-project-team1.md).

22 Desember 2026 · Source aktif pada `2026.12.22-budget-bulk1`. Validasi format D29 dan persetujuan massal Alokasi Budget resmi per Project/Tahun Budget tersedia. Status roadmap tetap. [Bukti sesi](sessions/20261222T020051Z-7ffd4e22-budget-bulk1.md).

Rilis `2026.12.22-budget-direct1` menjalankan revisi D32 untuk Alokasi Budget resmi. Engineering Manager memutuskan draf dan rekomendasi historis melalui Budget atau Persetujuan Saya. Skema dan migrasi tetap. [Bukti sesi](sessions/20261222T013425Z-c3454daf-budget-direct1.md).

Rilis `2026.12.22-currency1` menambahkan Master Mata Uang melalui pengaturan berversi yang sudah tersedia. Dropdown PO dan simbol finansial mengikuti master, IDR tetap dasar D11/D16. Tidak memerlukan migrasi. [Bukti sesi](sessions/20261222T005149Z-fc5c9784-currency1.md).

Rilis `2026.12.22-regression1` memakai pembacaan terkunci pada mutasi PO/Receipt mandiri dan memasukkan saldo material mandiri pada pemeriksaan penutupan. 33 tes pengadaan/ledger/aset dan sembilan Client Request direkonsiliasi dengan scope aktif dan data historis. [Bukti sesi](sessions/20261222T002706Z-880f80b7-regression1.md).

Rilis `2026.12.22-jakarta-date1` menyelaraskan validasi REST tanggal bisnis pada core WBS/progres, milestone, PO/Receipt, pengujian, BAST dan tenggat penutupan dengan Asia/Jakarta. Timestamp tetap UTC. Skema existing tersedia tanpa migrasi. [Bukti sesi](sessions/20261222T000405Z-11f10507-jakarta-date1.md).

Rilis `2026.12.22-cleanup1` merapikan primitive UI tanpa consumer, export internal, pagination, sanitasi CSV dan query URL. Kode source berkurang 568 baris, enam paket instalasi npm yatim dibersihkan dengan manifest/lockfile identik. Route, workflow, izin, migrasi dan fitur Deferred dipertahankan. [Laporan audit dan validasi](audit/CODE-CLEANUP-REPORT.md).

Rilis `2026.12.22-clamd1` mengaktifkan konfigurasi socket ClamD pada trial dan menerapkan kebijakan lampiran yang disetujui. Rilis `2026.12.21-acceptance1` memperbaiki semantik kontrol tema dan menambah regresi batas batch RAB. [Bukti sesi](sessions/20261221T132542Z-47844bce-acceptance.md).

Rilis `2026.12.21-desktop4` menerapkan tahap 4 D45 pada Master Data, Pengguna, Konfigurasi, Laporan, Audit dan Notifikasi. [Catatan tahap 4](sessions/20261221T122634Z-2cba4909-desktop4.md).

Rilis `2026.12.21-desktop3` menerapkan tahap 3 D45 pada Persetujuan Saya, OPE, dokumen dan penyelesaian Project. [Catatan tahap 3](sessions/20261221T094439Z-5b43d1a9-desktop3.md).

Rilis `2026.12.21-desktop2` menerapkan D45 tahap 2 pada SPP, PO mandiri, penerimaan/retur dan Budget. Kontrak route existing digunakan dengan pemetaan validasi domain ke indeks field tabel. [Catatan tahap 2](sessions/20261221T082838Z-7db81103-desktop2.md).

Rilis `2026.12.21-desktop1` menerapkan tahap 1 D45. RAB menerima hingga 100 baris dalam satu transaksi lewat `POST /api/v1/core/materials/{project}/items/batch`. Endpoint per item dan penyimpanan satu tugas induk bersama subtugas tetap tersedia. [Kerangka desktop](design/DESKTOP_WORKSPACE.md) · [Kontrak API](api/openapi-implemented-draft.json).

Rilis `2026.12.21-trial-roles1` menerapkan role Engineering Administration dan seeder terpisah untuk akun trial. Setelah reset yang disetujui pengguna, semua migrasi aktif diterapkan ulang pada `engineering_test`. [Daftar akun trial](DEV_TRIAL_SETUP.md#akun-trial-setelah-reset-21-desember-2026).

Rilis `2026.12.21-project-tasks1` menerapkan form tugas dan subtugas, PIC jamak pada subtugas, serta WBS berbobot otomatis pada Project. Data memakai tabel progres dan snapshot historis yang sudah tersedia di trial. [Alur Project dan OPE](modules/wbs-tasks.md).

Rilis `2026.12.21-project-draft2` menerapkan Draft langsung oleh Manager, Leader yang melengkapi detail dan mengusulkan revisi, serta persetujuan awal Manager sesuai D15/D34. Migrasi Project D34 sudah diterapkan pada trial. Tabel inisiatif lama menyimpan arsip baca beserta tautannya ke Project. [Keputusan aktif](DECISIONS.md).

Rilis `2026.12.20-master-transfer1` menyediakan impor dan ekspor CSV master Satuan Material serta Organisasi melalui Konfigurasi. Impor dapat menambah, memperbarui, mengaktifkan, atau menonaktifkan berdasarkan kode dan hierarki dengan pratinjau dan audit. [Cakupan dan bukti](sessions/20261220T095255Z-1dc48e68-master-transfer.md).

Rilis `2026.12.20-project-summary1` menyediakan PDF Ringkasan Project internal pada tab Dokumen dan template berversi pada Konfigurasi. Penyimpanan mengikuti cakupan Project, izin laporan dan kewenangan dokumen. Skema existing menampung arsip privat dan snapshot data. [Bukti sesi](sessions/20261220T093104Z-b8282163-project-summary.md).

Rilis `2026.12.20-my-approvals1` menyediakan antrean baca pada `/work/approvals` dan `GET /api/v1/core/approvals`. Alur core membaca cakupan record dan tahap berjalan. Detail serta tindakan memakai layar/endpoint modul yang sudah tersedia. Rilis memakai skema yang ada. [Cakupan dan bukti](sessions/20261220T052035Z-bd4a6573-my-approvals.md).

Rilis `2026.12.20-material-units1` menyediakan master Satuan Material dan dropdown RAB melalui pengaturan berversi yang sudah tersedia. Tidak memerlukan migrasi.

Rilis `2026.12.20-admin-access1` menerapkan batas administrasi D44 pada konfigurasi dan pemberian izin akun. Tidak memerlukan migrasi.

Rilis `2026.12.20-project-area1` memperbaiki Project Area agar mengikuti Plant, Divisi, dan Departemen tujuan dari master aktif. Snapshot lama dipertahankan hingga koreksi. Tidak memerlukan migrasi.

Rilis `2026.12.19-effort1` menambah saran bobot WBS berdasarkan poin effort relatif dan menyimpan poin di snapshot rencana. API tetap menerima payload lama. [Bukti acceptance](sessions/20261219T155415Z-c41ca817-acceptance.md).

Rilis `2026.12.19-roadmap1` menambah pemilih Project Area, pencatatan status integrasi nonaktif oleh Administrator dan inventaris Client Request historis. F14 diuji pada MariaDB fixture melalui backup, restore, upgrade, role seed dan rehearsal browser. Rilis ini memakai skema aplikasi yang sudah ada. [Rencana penerapan dan UAT](RELEASE_REHEARSAL.md).

Rilis `2026.12.19-qa1` menyelaraskan pembacaan legacy dengan cakupan Project core, menjaga lampiran core pada endpoint yang memeriksa integritas, meredaksi alasan internal dari Client dan melaporkan status PO Disabled pada pembacaan terkait. Rollback skema work management diperbaiki. [Hasil QA dan gate yang terbuka](sessions/20261219T150224Z-0931ff3c-f13.md).


Rilis `2026.12.19-report-upload2` merevisi F11.2 dan F10.3. Budget laporan memakai alokasi resmi aktif, SPP core dan data PO tidak tersedia sebagai null. Aging memakai tanggal handoff eksternal tercatat. Antrean upload create/detail mempertahankan versi dan identitas request yang sama saat retry hasil ambigu. Status audit sebelumnya dipertahankan sebagai histori.

Audit ulang F10/F11 atas rilis reporting1: query finansial dan aging masih memakai tabel legacy; alokasi Budget resmi core tidak masuk laporan, nilai PO belum sync tampil sebagai nol. Retry multi-file create OPE/detail masih memiliki gap. Lihat [audit aktual](sessions/20261219T142439Z-c8ead1fa-f10-f11-audit.md) sebelum memasuki fase berikutnya.

Rilis `2026.12.19-attachments1`: kebijakan Admin lampiran existing divalidasi MIME unik dan mencakup batas jenis, jumlah/agregat serta retensi. Form workspace OPE/Project kini menyimpan hasil per berkas dan hanya mengulang item gagal menggunakan versi record terkini. Histori klasifikasi/versi existing diperjelas. Tidak mengubah scope akses Client, Project atau BAST; tidak memerlukan skema baru.

Rilis `2026.12.19-approval-audit1`: `/work/audit` dan endpoint audit existing memperluas jejak core OPE/Project, master, penomoran dan riwayat BAST sesuai scope. Inbox core menambah pagination/filter baca, membatasi event Client dan menutup tautan PIC lama. Snapshot keputusan alokasi Budget resmi di-hash, diverifikasi, dan bukti agregat tahunan dibatasi pada Manager. Otoritas langsung Manager independen pada core dan DoA RAB legacy tetap mengikuti D15/ADR-033. Tidak memerlukan skema baru.

Rilis `2026.12.19-spp-recording1`: rincian SPP eksternal core, koreksi header/item, approval isi snapshot/hash, handoff faktual dan bukti operasi privat opsional, histori dan cakupan kuantitas versi aktif. Tidak memerlukan skema baru. PO/Receipt Deferred/Disabled.

Rilis `2026.12.19-budget-material1`: menu `/work/budget`, pilihan Tahun/Plant/Project berscope, alokasi Project baca-saja di detail, RAB estimasi dan Material/SPP terpisah, total estimasi nullable, kuantitas menurut satuan dan revisi dampak berversi. Tidak memerlukan skema baru untuk F7.

Rilis `2026.12.19-planning2`: endpoint batch core menambah kaitan milestone–WBS, kurva eksplisit serta deviasi jadwal. Histori rencana berversi tersedia di workspace dan dua GET terlingkup. Kaitan milestone memerlukan skema baru; readiness API mempertahankan fungsi sebelumnya ketika skema belum tersedia.

Rilis `2026.12.19-planning1`: workspace aktif `/work/{ope|project}/{id}?tab=planning` memakai endpoint core rencana batch berversi, bobot hierarkis, saran jumlah tugas/durasi, histori revisi dan verifikasi independen. Kaitan milestone ke WBS dan tampilan histori/variance jadwal masih terbuka. Jalur legacy dibahas pada riwayat berikut.

## Source 2026.12.19-project-cancel1

Pembatalan Project melalui Manager meninjau kondisi pekerjaan, RAB, Budget dan SPP saat keputusan. Status approval, nomor resmi dan record terkait dipertahankan. Pada rilis tersebut, form Project memakai area default Engineering. [Status F5](ROADMAP_BASELINE.md#fase-5--project-management).

## Source 2026.12.19-ope-lifecycle1

F4.1–F4.9 tersedia pada source. Perbaikan D42 meliputi hak Manager PIC, permintaan pengembalian tertunda, notifikasi alih tugas dan peringatan target terlewati. Bukti pengujian terarah dan status acceptance dicatat pada [catatan sesi F4](sessions/20261218T174319Z-d16e8428.md).

## Source 2026.12.19-numbering1

F3.1–F3.4 tersedia pada source. Administrator dapat menguji format sebelum menyimpan versi. Register penomoran melindungi nomor terbit dan meneruskan urutan Budget Code lama. Project Leader dapat melihat pratinjau kode di Alokasi Budget. Status verifikasi ada pada [roadmap F3](ROADMAP_BASELINE.md#fase-3--document-numbering-dan-budget-code-generator).

## Source 2026.12.19-identity1

F2.1–F2.5 tersedia pada source. Administrator mengelola hierarki Plant → Divisi → Departemen, penempatan akun Client, dan default Engineering. Penonaktifan terjaga untuk hierarki default. Client terlingkup pada OPE miliknya dan perubahan master atau penempatan mempertahankan snapshot dokumen. Status dan bukti saat ini ada pada [roadmap F2](ROADMAP_BASELINE.md#fase-2--user-management-role-permission-dan-master-data).

## Source 2026.12.16-work

Workspace `/work` dan API `/api/v1/core` menangani OPE, Project independen, konfigurasi organisasi dan nomor, perencanaan, alokasi Budget, RAB/SPP eksternal dan bukti penyelesaian. Grant Client lama telah diganti pada seed dan boundary runtime membatasi Client ke OPE miliknya. PO/Receipt manual dinonaktifkan. Skema dan seed target baru tersedia sebagai source. MariaDB trial belum diterapkan, dan acceptance browser/FPM serta konkurensi MariaDB masih terbuka. Rincian ada pada [status implementasi](VIBE_IMPLEMENTATION.md) dan [panduan instalasi awal](INITIAL_INSTALL.md).

Bagian berikut mempertahankan kondisi source rilis terdahulu dan gap yang ditemukan sebelum implementasi ini.

Source `/work/reports` menyajikan dashboard finansial terkini dengan filter dan CSV berscope sama, laporan aging procurement, lifecycle dashboard OPE/Project, serta indikator progres terverifikasi dan material/SPP terpisah. Nilai finansial current view, bukan as-of historis; PO/Receipt tetap Deferred/Disabled. Status F11 dan acceptance ada pada [roadmap](ROADMAP_BASELINE.md#fase-11--reporting-dashboard-dan-monitoring).

## Peta source legacy → target → gap implementasi

| Perilaku source/rujukan | Target aktif | Keputusan | Gap implementasi (bukan perubahan sesi dokumentasi) |
|---|---|---|---|
| RequestWorkflow/Project registration mengikat approved Client Request ke Project | agregat OPE dan Project independen | D31/D34, ADR-041 | model, approval, numbering, API/UI dan migrasi aman belum sesuai |
| Access/grant Client Project, scope confirmation, publikasi progres | Client hanya OPE miliknya; semua Project/list/count/search/export/file ditolak | D02/D31/D40 | spec/permissions.json dikonsumsi seeder; perubahan runtime ditunda, lihat overlay permission |
| PO/Receipt source manual, PO cost ledger cost1 | D39 revisi memprioritaskan pencatatan mandiri berbasis bukti pada scope core. Sinkronisasi eksternal Deferred/Disabled. | D09/D39 | Source jalur mandiri tersedia. Skema dan acceptance target masih terbuka. Endpoint legacy dibatasi dan adapter eksternal Deferred. |
| UAT/BAST source handover1 menerima aksi Client berakun | Project UAT/BAST pihak eksternal dicatat Engineering, tanpa grant Client Project; D24 tetap | D24/D31/D40 | UI/API/policy/kontrak dan bukti eksternal perlu desain/implementasi; kontrak implemented dipertahankan |
| Source hanya BAST Project legacy | BAST OPE terpisah: lihat/unggah Engineering berwenang, tanpa sign/accept/approve/Client | D40 | record, permission terlingkup, history dan acceptance OPE belum tersedia |
| Approved RAB line dipakai Budget/SPP | alokasi Budget resmi terpisah dari estimasi RAB satu Project/Tahun, harga opsional | D32/D38 | model, link SPP parsial, snapshot/review dampak belum tersedia |

[Overlay permission dan consumer](design/PERMISSIONS_TARGET.md) · [peta supersession](SPECIFICATION_OVERLAY.md). Tabel ini bukan hasil penerapan runtime atau introspeksi trial terkini.

> **Keputusan target 16 Desember 2026:** lihat [ADR-041](decisions/ADR-041-final-engineering-scope-and-roadmap.md) dan [roadmap v2](ROADMAP_BASELINE.md). Source yang dijelaskan di bawah adalah kondisi legacy aktual, bukan implementasi lengkap OPE/Project final. Project masih tertaut ke Client Request; PO/Receipt manual source harus dinonaktifkan dalam target; master organisasi, numbering dinamis, bobot WBS bertingkat dan SPP external capture belum seluruhnya tersedia. Snapshot source/document tidak diubah dalam pembaruan dokumentasi ini.

> **Scope produk terbaru D31–D41 berbeda dari source handover1:** Project hanya untuk tim internal dan dimiliki Departemen Engineering. Client memiliki akses terbatas untuk OPE miliknya; OPE terpisah dari Project. Source lama masih memakai Client Request dan izin Client pada Project/UAT/BAST; skema, API, UI, permission dan acceptance OPE/Project terbaru belum diterapkan.

Source ini adalah vertical slice awal, bukan keseluruhan aplikasi. Semua workflow bisnis diblokir di production; development memerlukan `ENGINEERING_WORKFLOW_ENABLED=true`. Keputusan finansial/operasional D09–D20, D21.1, D21.2 dan D22 disahkan 14 Desember 2026, dan source telah menerapkan bagian RAB/DoA serta ledger PO cost1 yang diuji terisolasi. BAST final/penutupan/KPI tersedia pada source handover1 sesuai D24; fitur di luar cakupan tercatat tetap terbuka. Pernyataan belum dimigrasikan di riwayat rilis bersifat per fitur/tanggal: handoff mencatat migrasi RAB tunggal diterapkan 15 Desember 2026, tanpa berarti seluruh schema trial siap. Status sekarang tidak diperiksa ulang ke database dalam audit dokumentasi ini. Lihat [ADR-030](decisions/ADR-030-final-financial-and-operational-policy.md) dan [checklist penerapan](FINAL_DECISIONS_IMPLEMENTATION.md).

- P0/P1: bootstrap dan quality gate melalui SSH lulus. Lima tes API dengan 63 assertion lulus pada MariaDB `engineering_test`. Skema `engineering_dev` sudah terkini, seed role berhasil, dan Administrator awal tersedia. Smoke test browser lokal, smoke test FPM, dan E2E browser menunggu pelaksanaan.
- P2 parsial. Administrator dapat membuat akun, mengubah status, mengubah peran akun lain, dan membaca audit akun. Engineering Manager dan Engineering Analyst dapat membaca audit bisnis sesuai akses. Lampiran privat tersedia untuk permintaan dan proyek dengan pemindaian ClamAV. Master data lengkap, penerapan wajib MFA, dan login mobile langsung masih dalam rencana.
- P3 parsial. Source historis mencakup registrasi, survei/konfirmasi scope oleh akun Client, penambahan anggota, WBS, dependensi tugas, verifikasi progres, milestone, dan publikasi Client. Akses/konfirmasi Client tidak termasuk target scope D30; intake internal dan tanggapan eksternal perlu diselaraskan. Manager dapat mengganti Leader dengan alasan dan Leader proyek dapat mencatat atau merevisi baseline jadwal eksplisit. Leader dapat melihat daftar anggota dan mencabut akses dengan alasan. Notifikasi alur proyek masih terbuka. [Laporan kesiapan trial](TRIAL_READINESS.md)
- P4 parsial. Tahun pendanaan, draf RAB per WBS, subtotal desimal, pengajuan oleh Leader, review oleh Analyst, draf revisi dari versi yang dikembalikan, dan riwayat versi tersedia di paket sumber. Persetujuan akhir Manager, revisi approved dengan riwayat/snapshot dan cap+rollup tahunan tersedia pada source rab1 serta diuji pada MariaDB privat. DoA RAB tersedia pada source doa1. Migration trial, DoA modul lain, rekonsiliasi finansial dan browser acceptance tetap terpisah.
- P5 parsial. Pencatatan SPP, item dari RAB disetujui, bukti privat, serah terima eksternal, antrean dan log Analyst, riwayat koreksi, pembatalan dengan bukti, dan pemenuhan per item dari alokasi PO tersedia di paket sumber. Acceptance di dev masih terbuka.
- P6 parsial. Analyst dapat mencatat PO resmi, menyimpan bukti privat, dan merekonsiliasi alokasi kuantitas serta nilai dokumen lintas SPP dan proyek. Member mencatat penerimaan dan retur, Leader memverifikasi, EA mengarsipkan bukti tambahan, dan Analyst mencatat estimasi tiba per alokasi serta memantau pengiriman terlambat. Ledger delta PO approved, revisi nilai/kurs, pembatalan sisa dan rekap realisasi/sisa biaya tersedia pada source cost1. Trial schema/permission, browser/PHP-FPM dan acceptance menyeluruh tetap terbuka.
- P7 parsial. Register teknis aset atau modifikasi mencakup penetapan dampak aset proyek, WBS, koreksi, lampiran privat, dan verifikasi oleh petugas lain. Alokasi nilai dari PO eligible dan verifikasi/rekonsiliasi nilai tersedia pada source asset2. Acceptance trial/browser/FPM dan kapitalisasi akuntansi tetap terpisah; final BAST source mengikuti D24.
- P8 parsial. Source historis memiliki catatan uji teknis, UAT Client berakun, punch list, bukti privat, verifikasi perbaikan, dan evaluasi prasyarat. D30 mengecualikan akun Client; pencatatan UAT/tanda tangan eksternal oleh Engineering masih memerlukan penyesuaian. Leader mengajukan serah terima, EA membuat draf BAST berversi, dan Leader memverifikasi atau mengembalikan draf. Rilis dua jalur, tanda tangan/persetujuan, arsip sepuluh tahun dan penutupan dengan kewajiban D24 tersedia pada source handover1; acceptance runtime terpisah.
- P9 parsial. Dashboard operasional terlingkup, laporan umur SPP Procurement dengan ekspor CSV, serta slice pengingat jatuh tempo SPP privat dan idempoten tersedia di paket sumber. Notifikasi alur yang sudah diimplementasikan serta KPI biaya per tahun/proyek tersedia; acceptance P9 dan laporan historis as-of masih terbuka. P10 tetap dalam spesifikasi.

`docs/api/openapi-implemented-draft.json` kontrak untuk source v0.1, bukan hasil generator dari runtime. Kontrak perencanaan 110 endpoint tetap terpisah. Scramble/Boost dan contract diff dipasang setelah gate foundation lulus. Lockfile dan dependensi runtime tersedia pada workspace aktif; dependensi tidak masuk manifest source.

Keputusan desain tambahan: ID UUID untuk nomor dokumen awal (format final SOP belum disahkan), gate email verified dipenuhi melalui tautan atau persetujuan Administrator saat pembuatan sesuai D23, issue token development maksimum 10 token 30 hari; pemberian token melalui web sebagai first slice. Semua peran yang sudah ada dalam spec tetap terdaftar tetapi tidak semua memiliki modul aktif. Permission matrix tetap usulan.

Aplikasi berbasis official starter Laravel 13; bootstrap memasang dependensi langsung pada workspace aktif. Baca README-SOURCE.md untuk langkah dev/test dan [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md) untuk hasil quality gate. Spec v1.0 mendokumentasikan baseline kebutuhan.

Upstream public registration sengaja dinonaktifkan sesuai SOP, termasuk blok import/UI registration bertanda Chisel dan halaman/register test bawaan yang diarsipkan sebagai `.txt` pada `docs/bootstrap/disabled-upstream/`. Test pengganti mengharapkan endpoint registration tidak tersedia. Perubahan upstream tersebut sudah menjadi bagian source aktif. Rute dan build harus diverifikasi ulang di runtime.

Departemen berversi dan konfigurasi MFA per role tersedia pada paket development. Ringkasan RAB dapat membandingkan versi asal. Inbox notifikasi tugas mencakup penugasan dan review progres. Lihat [ADR-018](decisions/ADR-018-identity-and-task-notices.md). Delapan kelompok coding masih memerlukan finalisasi SOP finansial/BAST dan acceptance runtime.

Inbox permintaan Client meliputi pengajuan, keputusan, revisi, penugasan Leader, dan registrasi proyek. Notifikasi ditulis dalam transaksi workflow dan akses diperiksa ulang. [ADR-019](decisions/ADR-019-request-notifications.md)

Inbox RAB menambahkan notifikasi pengajuan ke Analyst serta pengembalian dan rekomendasi kepada Leader aktif proyek. Pemeriksaan role dan scope diterapkan pada setiap pembacaan. [ADR-020](decisions/ADR-020-budget-notifications.md)

Notifikasi penerimaan dan retur mencakup pengajuan kepada Leader dan hasil review kepada Member pencatat. Keanggotaan dan penugasan terkini menentukan akses inbox. [ADR-021](decisions/ADR-021-receipt-notifications.md)

Inbox proyek melengkapi notifikasi operasional PO, serah terima SPP, rekomendasi RAB, aset, uji teknis, UAT, temuan, serta draf BAST. Scheduler pengiriman terlambat memakai ETA terbaru dan kuantitas terverifikasi. Badge menjumlahkan seluruh inbox. [ADR-022](decisions/ADR-022-workflow-notifications.md)

Suite source kini mencakup jalur sesi web dengan pemeriksaan CSRF aktif serta token Sanctum sebenarnya untuk P3/P5. Quality gate membangun frontend sebelum tes halaman. Uji browser nyata dan konkurensi MariaDB tetap memerlukan runtime target.

Atas instruksi pengguna, source dan runtime trial kini berada langsung pada /www/wwwroot/project-management. dev hanya symlink kompatibilitas. Database manual tetap engineering_test; tidak ada migrasi atau reset saat penyatuan. Proses server lama perlu dijalankan ulang dari root melalui SSH. [Panduan trial](DEV_TRIAL_SETUP.md)

Instruksi terbaru menetapkan engineering_test untuk trial manual pada checkout dev di dalam workspace project. Flag ENGINEERING_TRIAL_DATABASE=true memilih target ini pada skrip serve/provision. Pemeriksaan boot suite menolak reset MySQL ketika mengarah ke database trial yang ditandai. [Panduan terkini](DEV_TRIAL_SETUP.md)

Tampilan 2026.12.14-ui1 mengganti welcome/login starter dengan identitas Engiboard dan workspace dengan navigasi tunggal per peran. API profil menyediakan versi server opsional untuk identifikasi checkout. [ADR-023](decisions/ADR-023-engiboard-workspace-ui.md)

Rilis 2026.12.14-ui2 memperbaiki mixed content pada origin tunnel lokal, mempertahankan konfigurasi URL/sesi HTTPS, dan menyatukan entry dashboard legacy ke workspace. Tidak ada perubahan skema atau kontrak API. [ADR-024](decisions/ADR-024-loopback-tunnel-https.md)

Rilis 2026.12.14-ui3 memperjelas verifikasi email dalam Bahasa Indonesia dan petunjuk mailer log khusus trial manual. Verifikasi bertanda tangan tetap wajib. Tidak ada perubahan kontrak API bisnis atau database.

Perintah operator trial-verification-link mengekstrak URL verifikasi log yang telah didekode serta lolos signature/expiry/origin. Terbatas pada trial local dengan mailer log, tanpa API baru atau perubahan database.

Rilis 2026.12.14-ui4 memperjelas penolakan review permintaan sendiri untuk akun multi-peran. Guard server tetap berlaku, UI menyembunyikan aksi terlarang, dan debug trial lokal menyediakan metadata penolakan privat yang terbatas. Tidak ada migrasi, perubahan permission, atau aktivasi keputusan bisnis produksi.

Rilis 2026.12.14-ui5 menambahkan checkbox kewajiban verifikasi email pada pembuatan akun Administrator (D23/ADR-025). Default wajib; persetujuan tanpa tautan memakai timestamp Laravel yang sudah tersedia dan direkam dalam audit. Tidak ada migrasi, perubahan akun lama, atau pengecualian permanen setelah email berubah.

Rilis 2026.12.14-ui6 memisahkan penghitung API, konfirmasi password, verifikasi email, dan perubahan password tanpa menaikkan kuota atau mengubah otorisasi. Frontend dan skema database tetap. [ADR-026](decisions/ADR-026-rate-limit-isolation.md).

Rilis 2026.12.14-ui7 menambahkan persetujuan akses email akun lama oleh Administrator, dengan password/alasan, audit dan pencabutan sesi/token. Menambah satu endpoint (total 132), status email pada daftar akun, dan alasan audit yang disaring. Tidak ada migrasi atau perubahan massal akun. [ADR-027](decisions/ADR-027-existing-account-email-approval.md).

Rilis 2026.12.14-ui8 memperjelas prasyarat WBS pada panel perencanaan: survei disimpan Leader, scope dikonfirmasi Client pemilik proyek, baru Leader yang ditugaskan dapat menyusun WBS. Tidak mengubah permission, alur status, API, atau skema database. [ADR-006](decisions/ADR-006-project-planning.md).

Rilis **2026.12.14-ux1** menata workspace secara menyeluruh dengan URL terjaga, bagian proyek terfokus, WBS tree opsional, form/daftar bersama dan administrasi pengguna terpisah. Patch Pekerjaan Saya telah ditinjau, diintegrasikan dan diuji; jangan diterapkan ulang. API menambah satu antrean baca terlingkup serta filter/atribut opsional kompatibel, total 133 operasi. Tidak ada migrasi atau perubahan database manual. Suite penuh 131 tes/2.167 assertion dan UI gate lulus; acceptance MariaDB/browser/PHP-FPM tetap terbuka. [Laporan](UI_UX_IMPLEMENTATION_REPORT.md), [ADR-028](decisions/ADR-028-workspace-ux-structure.md).

Acceptance suite source kini lulus pada MariaDB 10.11.10 terisolasi: **138 tes / 2.187 assertion**, bootstrap/guard asli. Runner memakai nama engineering_test dan password .env.testing pada instance privat, mempertahankan data trial utama. Tidak ada perubahan skema/API/UI; guard dan quality gate diperbarui. Race bisnis khusus, browser/PHP-FPM dan keputusan finansial tetap terbuka. [Bukti](MARIADB_ACCEPTANCE.md), [ADR-029](decisions/ADR-029-isolated-mariadb-acceptance.md).

Source **2026.12.14-rab1** melengkapi RAB dengan keputusan Manager, snapshot SHA-256, draf revisi approved/rejected, cap+rollup tahunan dan pengaman konkurensi. Migration hanya diuji pada database privat; trial belum dimigrasikan dan legacy reads mempunyai fallback. Tidak mengaktifkan DoA, ledger, Finance, SPP/PO approval atau produksi. Pilihan actual yang bertentangan tidak ditentukan pada pekerjaan ini. [Laporan](RAB_APPROVAL_IMPLEMENTATION.md), [ADR-031](decisions/ADR-031-rab-approval-and-annual-cap.md).

Koordinasi lintas akun memakai satu penulis aktif, checkpoint/handoff terkurasi dan lampiran snapshot privat sesuai [ADR-032](decisions/ADR-032-shared-workspace-handoff.md). Helper tidak membaca .env atau data aplikasi, tidak menjalankan DB/build, dan tidak menyinkronkan thread GPT. Tidak ada perubahan role/API/UI/skema atau progres roadmap bisnis. [Panduan](WORKSPACE_COLLABORATION.md).

## Tambahan scope doa1

DoA RAB antar Manager yang sudah memiliki budget.approve, dibatasi proyek/waktu, password/revoke/version/audit, UI dan lima operasi API tersedia pada source. Tidak memberi permission baru atau mengaktifkan persetujuan SPP/PO, ledger, BAST maupun produksi. Klarifikasi tanpa Finance dan actual berbasis PO tetap final; catatan keraguan pada riwayat rab1 tidak berlaku sebagai blocker. Lihat [laporan](DOA_RAB_IMPLEMENTATION.md).

## Scope source cost1 · progres 24–25

Ledger delta PO, persetujuan hash isi SPP dan biaya PO, revisi nilai/kurs, pembatalan sisa dengan bukti, serta rekap realisasi/sisa/exposure dan rekonsiliasi proyek tersedia pada source. Manager/Analyst dapat melihat bukti PO bersama; Leader hanya rekap/ledger proyeknya. Tanpa role/posting Finance; tidak ada backfill biaya transaksi lama. Dua kelompok source P6 ditutup setelah validasi akhir, menjadi 25/44; penerapan schema/permission trial dan browser/PHP-FPM tetap terpisah. [Laporan](PO_COST_IMPLEMENTATION.md), [ADR-034](decisions/ADR-034-po-cost-ledger-and-reconciliation.md).

## Scope source asset2 · progres 26–27

Alokasi nilai aset dari sumber actual PO proyek yang sama dan direkonsiliasi, batas nilai lintas aset, cost_version/history, verifikasi independen serta flag/histori perubahan sumber tersedia pada source. Status teknis/aset lama tetap; tidak ada posting actual/kapitalisasi/Finance tambahan atau perubahan final BAST. [Laporan](ASSET_COST_IMPLEMENTATION.md), [ADR-035](decisions/ADR-035-asset-po-value-allocation.md). Dalam baseline roadmap historis sesi tersebut, progres source 27/44 (61,4%) setelah QA akhir lulus; penerapan schema/permission trial dan browser/FPM tetap terpisah.

## Scope handover1 · progres 28–30

BAST penuh Manager+Client/FA mengetahui, dua jalur persetujuan, arsip minimal 10 tahun, koreksi formal sebelum penutupan, penutupan Leader→Manager dengan pengecualian D24 dan tindak lanjut terlingkup; dashboard biaya perusahaan/proyek menurut tahun kalender. Detail [laporan](HANDOVER_IMPLEMENTATION.md), [ADR-036](decisions/ADR-036-final-bast-and-closeout.md) dan [ADR-037](decisions/ADR-037-role-financial-dashboard.md). Tanpa BAST parsial, pembukaan ulang proyek closed, posting Finance, kapitalisasi atau as-of historis. Source satu root. Penerapan schema/permission trial dan acceptance browser/FPM terpisah; bukan siap produksi.
