# Checklist pengembangan Engiboard

**Pembaruan kebijakan:** keputusan final pengguna telah disahkan pada 14 Desember 2026. Yang tersisa adalah penerapan dan rincian akses/posting, bukan menunggu pengesahan ulang D11/D15/D16/D17. Klarifikasi sudah diterima: tanpa role/posting Finance; Cost Control = Engineering Analyst; Actual Cost berbasis PO. D21.1 hanya relasi SPP–proyek dan tidak mengatur Client Request. [Checklist implementasi baru](../FINAL_DECISIONS_IMPLEMENTATION.md), [ADR-030](../decisions/ADR-030-final-financial-and-operational-policy.md). Pengesahan dokumen tidak menambah persentase implementasi.

**Estimasi cakupan baseline lama: 61,4%**, dengan **27 dari 44** kelompok pekerjaan tercapai. D30–D32 memperbarui scope Project, mengaktifkan Client terbatas untuk OPE, dan memisahkan OPE dari Project. Estimasi 27/44 di bawah merupakan hitungan sebelum scope OPE/Project terbaru dan perlu dihitung ulang; jangan gunakan sebagai progress terkini sampai roadmap direbaselined. Fitur source yang sudah ada belum sesuai keseluruhan scope.

Source handover1 memiliki **179 operasi API**. Suite penuh **203 tes / 3.210 assertion PASS** pada MariaDB 10.11.10 privat. Build/TypeScript/lint 106 berkas dan 28 URL/ReactSSR PASS. [Laporan progres 28–30](../HANDOVER_IMPLEMENTATION.md), [progres](../DEVELOPMENT_PROGRESS.md). Trial dipertahankan; schema/permission baru belum diterapkan. Browser lintas peran/ponsel/keyboard, PHP-FPM dan workflow produksi tetap terbuka.

## P0 · Audit dan kompatibilitas

- [x] Inventaris PHP CLI, Composer, Node, dan ekstensi target.
- [x] Verifikasi versi server MariaDB dan skema dev serta pengujian terpisah.
- [x] Pilih dan pin commit Laravel React Starter Kit.
- [ ] Lengkapi verifikasi runtime web, keputusan infrastruktur, dan keputusan bisnis terbuka.

## P1 · Aplikasi dasar di dev

- [x] Bootstrap Laravel/React dengan lockfile aktual.
- [x] Jalankan build, lint, TypeScript, dan quality gate awal di dev.
- [x] Siapkan Administrator awal dan konfirmasi halaman dasar di browser dev.
- [ ] Selesaikan smoke test PHP-FPM dan verifikasi tooling pengembangan yang masih direncanakan.

## P2 · Akses, audit, dan dokumen

- [ ] Bangun master organisasi Plant → Divisi → Departemen untuk profil Client OPE dan Project Area internal: default Plant Sepanjang → Operational → Engineering, penugasan profile dan ownership proyek Engineering. Minta Kode Plant, Budget prefix dan alamat Sepanjang sebelum membuat master lengkap; jangan samakan dengan SJA-SPJ. D30; implementasi belum tersedia.

- [x] Implementasikan peran, cakupan akses, dan siklus akun.
- [x] Implementasikan dokumen privat, pemindaian, dan audit terlingkup di paket sumber.
- [x] Siapkan REST API v1 dengan autentikasi, respons error, dan kontrak sumber.
- [ ] Terapkan perubahan terbaru ke dev, uji browser/ClamD dan acceptance database khusus, lalu lengkapi master data dan kebijakan MFA.

## P3 · Permintaan dan perencanaan proyek

- [ ] Buat modul OPE terpisah untuk Client: form/list/detail/edit, lampiran privat, nomor sementara, profil organisasi snapshot, akses own-record dan alur langsung Client → Manager → Project Leader. Hapus approval EA. Jangan otomatis membuat Project. Sesuaikan API/policy/UI/kontrak, notifikasi dan acceptance; belum diimplementasikan sesuai D31/ADR-040.

- [ ] Redesign daftar/form/detail Project untuk Engineering saja sesuai D30/D32; Project Area berjenjang, budget year/leader/location, enam tab, header hanya Manager yang boleh edit setelah approved. Client ditolak pada semua endpoint Project. Source lama masih berorientasi Client Request; belum diterapkan.
- [x] Implementasikan WBS, penugasan, dan dependensi yang bebas siklus.
- [x] Sesuaikan ownership dan visibilitas Project internal; milestone tetap ada pada rencana terpadu bersama WBS dan tugas (D26). Source lama masih memiliki relasi/permission Client; belum selaras D30–D32.
- [ ] Implementasikan satu form terpadu untuk input banyak WBS, Tugas, dan Milestone dengan konteks proyek sekali pilih, referensi antarbaris, penyimpanan atomik, kontrak API dan acceptance. D26; form dan endpoint saat ini masih terpisah.
- [ ] Perluas penanggung jawab tugas agar menerima Leader proyek, Leader lain yang mendapat akses, dan Member aktif proyek; selaraskan pencatatan progres/antrean, verifikasi independen, scope API dan acceptance. D27; source saat ini hanya menerima Member aktif proyek.
- [ ] Selesaikan acceptance di dev. Penugasan ulang Leader, pencabutan anggota, dan baseline jadwal sudah tersedia di source. Uji registrasi serentak pada MariaDB dan perpindahan akses pada dua sesi browser masih terbuka. [Checklist trial](../TRIAL_READINESS.md)

## P4 · Anggaran dan RAB

- [x] Siapkan tahun pendanaan dan draf RAB proyek per WBS dengan perhitungan desimal di server.
- [x] Implementasikan pengajuan oleh Leader dan review oleh Analyst.
- [x] Implementasikan persetujuan Manager tanpa self-approval, snapshot SHA-256 serta revisi yang mempertahankan riwayat. Manager pengganti/setara dan DoA RAB antar Manager berbatas proyek/waktu dengan revoke/audit sudah tersedia pada source doa1.
- [ ] Tuntaskan acceptance AC07–AC09. Cap+rollup, rollback lintas tahun dan race dua proses MariaDB sudah teruji pada rab1; rekonsiliasi saldo actual/komitmen sesuai model final, browser dan trial schema tetap perlu dituntaskan.
- [ ] Setelah validasi istilah terbuka D29 dikonfirmasi, implementasikan master/validasi Budget Code yang memetakan kategori, unit, tahun dan sequence sesuai data; jangan menetapkan kode atau nomor urut yang tidak bersumber dari register.

## P5 · SPP

- [x] Catat SPP dan detail item oleh Engineering Administrator.
- [x] Catat serah terima ke Procurement eksternal.
- [x] Sediakan log tindak lanjut Analyst dan riwayat koreksi dengan alasan, bukti, serta rekaman sebelum dan sesudah.
- [ ] Tuntaskan acceptance AC10–AC11 di dev. Pembatalan tercatat, pemenuhan per item dari alokasi PO, dan pengulangan serah terima tersedia serta teruji di paket sumber. Kelompok ini menunggu acceptance di dev.

## P6 · PO dan realisasi biaya

- [x] Catat PO resmi dengan bukti privat dan alokasi ke SPP, proyek, serta tahun pendanaan di paket sumber. Cakupan ini mencakup pencatatan operasional AC12.
- [x] Terapkan ledger delta actual PO approved, revisi nilai/kurs dengan keputusan Manager dan pembatalan sisa yang dapat direkonsiliasi; bukti/snapshot/history dipertahankan. Perubahan kuantitas/komposisi memakai pembatalan sisa dan dokumen pengganti.
- [x] Selesaikan kelompok penerimaan, retur, realisasi dan sisa biaya pada source: rekap proyek/tahun, B−A, exposure/proyeksi unknown, nilai belum diterima dan rekonsiliasi snapshot. Receipt/return tidak mem-posting actual kedua; keputusan tanpa Finance/actual PO telah diterapkan.
- [ ] Tuntaskan acceptance AC12–AC16 menyeluruh: race guard dua Manager, replay, rollback, shared PO, NCR dan rekonsiliasi current sudah teruji di MariaDB privat pada cost1. Penerapan trial/browser/PHP-FPM, cakupan race operasional lain dan laporan historis as-of tetap terbuka.

## P7 · Aset tetap proyek

- [x] Catat aset pada proyek yang ditetapkan terkait aset, dengan data teknis dan bukti privat.
- [x] Batasi nilai aset pada sumber actual PO approved/cancel positif yang direkonsiliasi dan berasal dari proyek yang sama; total lintas seluruh aset tidak melebihi sumber.
- [x] Selesaikan verifikasi nilai independen dan rekonsiliasi terpisah dari teknis; perubahan/cancel PO ditandai, nilai/verifikasi lama dipertahankan, koreksi/version/history/audit/notifikasi tersedia pada source asset2.
- [ ] Tuntaskan acceptance AC17 menyeluruh di trial/browser/FPM. Scope, batas lintas aset, race dua petugas, rollback/replay, verifikasi independen dan perubahan sumber sudah teruji pada MariaDB privat; penerapan schema/permission dan acceptance runtime tetap terbuka.

## P8 · UAT, BAST, dan penutupan

- [ ] Selaraskan penerimaan UAT eksternal: hasil/masukan Client harus dicatat Engineering tanpa akun Client; source saat ini masih memakai UAT Client. D30.
- [ ] Selaraskan BAST dengan D30: Client tidak login atau menandatangani in-app; tanda tangan/penerimaan Client eksternal dicatat melalui dokumen bukti yang diunggah Engineering, sambil mempertahankan approval internal yang diwajibkan. Source dan acceptance belum disesuaikan. [ADR-039](../decisions/ADR-039-engineering-project-ownership.md)
- [x] Arsipkan PDF dan bukti audit minimal 10 tahun; penutupan Leader→Manager berbeda pengaju, pemeriksaan ledger/SPP/PO/aset dan pengecualian D24 dengan alasan/PIC/tenggat/bukti/tindak lanjut pascapenutupan.
- [ ] Uji kedua jalur BAST dan penutupan sesuai AC18–AC21.

## P9 · Laporan dan notifikasi

- [x] Lengkapi dashboard/KPI operasional dan finansial proyek/tahun terlingkup, cap/rollup, B−A, exposure/forecast unknown/overbudget serta drill-down/filter URL. [ADR-037](../decisions/ADR-037-role-financial-dashboard.md)
- [x] Buat laporan umur SPP Procurement dan ekspor CSV dengan filter serta cakupan akses yang sama.
- [x] Terapkan notifikasi dan pengingat idempoten pada semua alur operasional yang tersedia. Inbox permintaan, tugas, RAB, SPP, PO, penerimaan, aset, uji teknis, UAT, temuan, dan draf BAST beserta pengingat pengiriman tersedia di source. Notifikasi biaya PO, BAST final dan penutupan telah mengikuti implementasi source P6/P8. Acceptance runtime tetap terbuka pada kelompok berikutnya. [ADR-022](../decisions/ADR-022-workflow-notifications.md)
- [ ] Selesaikan acceptance AC22–AC26 serta pemeriksaan kontrak API menyeluruh.

## P10 · Persiapan produksi

- [ ] Selesaikan SOP dan persetujuan penggunaan data serta infrastruktur.
- [ ] Jalankan uji staging end-to-end dan pemeriksaan keamanan.
- [ ] Uji backup, pemulihan, beban, dan rollback.
- [ ] Tutup acceptance AC27–AC29 dan verifikasi kesiapan rilis.

## Urutan pekerjaan P4

1. Tutup acceptance pengajuan, review, dan draf revisi di lingkungan dev.
2. Tetapkan otorisasi persetujuan D15 dan aturan tahunan D11 untuk menyelesaikan persetujuan, baseline, dan revisi resmi.
3. Uji alur finansial dan konkurensi di MariaDB terisolasi sebelum menandai P4 selesai.

## Penyatuan workspace · 14 Desember 2026

- [x] Satu source aktif langsung di root workspace Laravel/React.
- [x] Konfigurasi privat, data, lockfile, dan pekerjaan belum selesai dipertahankan.
- [x] Bootstrap dan launcher memakai root; source lama menjadi cadangan privat.
- [ ] Restart proses server dari root melalui SSH dan verifikasi browser pada URL trial.

Butir pemeliharaan ini tidak menambah capaian 22/44 kelompok roadmap.

## Perbaikan HTTPS trial · 14 Desember 2026

- [x] Trusted scheme khusus proxy loopback, URL/aset HTTPS, sesi secure host-only, dan launcher mengikuti origin tersimpan.
- [x] Entry dashboard legacy mengarah ke workspace; tes Inertia dan regresi proxy lulus.
- [x] 98 tes / 1.818 assertion fixture SQLite; build, tipe, lint, kontrak, serta fixture konfigurator/launcher lulus.
- [ ] Restart origin asli dan verifikasi login, aset, serta navigasi HTTPS melalui browser pengguna.

Pemeliharaan ini mempertahankan progres 22/44; keputusan bisnis tidak berubah.

## Verifikasi email trial · 14 Desember 2026

- [x] Petunjuk Bahasa Indonesia untuk email trial yang dicatat di server dan status kirim ulang yang sesuai transport.
- [x] Tes metadata trial/SMTP dan tautan HTTPS bertanda tangan lulus; 28 tes autentikasi / 110 assertion fixture SQLite.
- [ ] Pengguna membuka tautan miliknya dari log privat dan memastikan dashboard dapat diakses pada browser publik.

Perbaikan ini tidak mengubah progres 22/44 kelompok roadmap.

## Signature tautan trial · 14 Desember 2026

- [x] Ekstraksi URL HTML/Markdown dari log privat dengan validasi origin, signature dan expiry; guard local/manual-trial/log.
- [x] 33 tes / 118 assertion fixture SQLite dan Pint lulus; helper diverifikasi pada log nyata tanpa memaparkan URL.
- [ ] Pengguna membuka URL hasil helper pada browser dengan akun yang sama.

Progres tetap 22/44; tidak ada kelompok fitur bisnis tambahan yang ditutup.

## Debug trial dan review permintaan sendiri · 14 Desember 2026

- [x] APP_DEBUG diaktifkan hanya pada konfigurasi local manual trial sesuai permintaan pengguna.
- [x] Guard self-review multi-peran dipertahankan, pesan aman ditambahkan, dan UI mengikuti kepemilikan permintaan.
- [x] Tes terarah 10 tes / 122 assertion dan suite penuh 111 tes / 1.894 assertion fixture SQLite lulus; TypeScript, format/lint 84 berkas frontend, build, dan kontrak lulus.
- [ ] Konfirmasi browser menggunakan akun petugas berbeda untuk verifikasi dan keputusan.

Perbaikan ini mempertahankan progres 22/44 (50%).

## Pilihan verifikasi email oleh Administrator · 14 Desember 2026

- [x] D23/ADR-025 mencatat keputusan pengguna; checkbox default wajib pada form pembuatan akun.
- [x] API memvalidasi pilihan dan mencatat persetujuan Administrator, dengan idempotensi dan audit yang terotorisasi.
- [x] Tes login tanpa tautan, default wajib, akses negatif, validasi input, dan perubahan email lulus; suite penuh 116 tes / 1.944 assertion SQLite fixture.
- [x] TypeScript, format/lint frontend, build, PHP lint, Pint berkas relevan, dan kontrak 131 operasi lulus.
- [ ] Trial browser pembuatan akun baru dengan checkbox aktif/nonaktif pada origin publik.

Perubahan memakai kolom email_verified_at yang sudah ada; tanpa migrasi dan perubahan akun lama. Progres tetap 22/44 (50%).

## Isolasi rate limit konfirmasi password · 14 Desember 2026

- [x] Regresi 429 setelah delapan request API direproduksi, kemudian diperbaiki lewat prefix penghitung terpisah.
- [x] Batas 60 request API/menit dan enam request/alur sensitif/menit dipertahankan, dengan Retry-After.
- [x] Tes terarah 7 tes / 114 assertion dan suite penuh 121 tes / 2.048 assertion SQLite fixture lulus; PHP lint, Pint tes, dan kontrak lulus.
- [ ] Konfirmasi password pada browser publik setelah memakai dashboard/API.

Perbaikan tanpa migrasi atau perubahan frontend; progres tetap 22/44 (50%).

## Persetujuan akses email akun lama · 14 Desember 2026

- [x] Status email dan tindakan individual Administrator dengan alasan/password pada daftar Pengguna.
- [x] Endpoint terotorisasi, pengikatan versi/alamat, idempotensi, audit dan pencabutan sesi/token, tanpa perubahan role/aktif.
- [x] Empat tes baru / 56 assertion dan suite penuh 125 tes / 2.104 assertion SQLite fixture lulus.
- [x] Build, TypeScript, format/lint frontend, PHP lint, Pint berkas relevan, dan kontrak 132 operasi / 1.246 referensi lulus.
- [ ] Trial browser persetujuan akun lama dan login ulang pengguna.

Tidak ada migrasi atau persetujuan otomatis/massal; progres tetap 22/44 (50%).

## Petunjuk prasyarat WBS · 14 Desember 2026

- [x] Petunjuk Leader untuk survei/konfirmasi Client dan akses baca ketika belum dapat mengedit.
- [x] Penjelasan Client pada tindakan konfirmasi ruang lingkup.
- [x] Tes alur scope → planning → WBS dan regresi terkait: 13 tes / 260 assertion SQLite fixture lulus.
- [x] TypeScript, format/lint, build, PHP lint, Pint tes, dan kontrak lulus.
- [ ] Pengguna mengonfirmasi scope sebagai Client lalu membuat WBS sebagai Leader di browser.

Tanpa perubahan status/permission/API bisnis atau migrasi; progres tetap 22/44 (50%).

## Kelanjutan lintas akun (pendukung pengembangan)

- [x] Panduan satu workspace, satu penulis aktif, checkpoint source/progres, catatan handoff dan lampiran snapshot privat tersedia.
- [x] Tes helper terisolasi termasuk konflik dua proses dan pemulihan sesi lulus.
- [ ] Snapshot asli chat saat ini menunggu lampiran Share/ekspor oleh pengguna; ringkasan lokal tersedia dan status pending dicatat.

Butir pendukung ini tidak menambah 44 kelompok roadmap bisnis. [Laporan](../WORKSPACE_HANDOFF_IMPLEMENTATION.md).

## Skill teknis AI · 15 Desember 2026

- [x] Empat skill teknis lokal dan pemilihan melalui AGENTS.md/SKILL.md, README serta panduan sesi tersedia; specification asli dipertahankan.
- [x] Panduan membedakan penggunaan MCP opsional, izin mutasi trial dan bukti acceptance aktual.

Pemeliharaan dokumentasi ini tidak menambah capaian **27/44** kelompok bisnis dan tidak memasang MCP/dependency. Lihat [indeks skill aktif](../../SKILL.md).

## MCP Codex CLI · 15 Desember 2026

- [x] Runbook SSH, template konfigurasi dan routing panduan AI tersedia.
- [ ] Terapkan konfigurasi proyek setelah akses tulis tersedia; login/handshake Context7 dan smoke Playwright.
- [ ] Selesaikan resolver/dependency gate Boost setelah DNS tersedia, aktifkan dan uji pencarian dokumentasi.

MCP belum aktif pada sesi ini. Pemeliharaan ini tidak mengubah progres bisnis **27/44**. [Status dan langkah](../CODEX_MCP_SETUP.md).

## Manual pengguna · pendukung dokumentasi

- [x] Panduan role dan 52 kasus tersedia; setelah D30, tujuh role internal aktif dan panduan Client/kasus terkait menjadi historis sampai direvisi. [Manual](../manual/README.md).
- [x] Kelengkapan kasus, cakupan role, tautan dan anchor kasus diperiksa.
- [ ] Validasi langkah melalui trial browser bersama petugas setelah lingkungan/fitur terkait siap.

Scope produk D30 membuka kembali tiga kelompok roadmap; cakupan terbaru 27/44 (61,4%). Dokumentasi tidak mengklaim fitur yang belum diterapkan pada trial sudah aktif.
