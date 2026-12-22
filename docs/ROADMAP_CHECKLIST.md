# Roadmap Checklist Engiboard

## 22 Desember 2026 · Hierarki tugas, Kode Budget RAB dan SPP lintas Project

Rilis `2026.12.22-wbs-rab1` memperjelas hierarki tugas, menampilkan bobot lokal dan efektif dalam WBS, dan memakai Kode Budget resmi pada RAB. Modul SPP mendukung baris dari beberapa Project dalam satu Tahun Budget dengan satu keputusan Manager per dokumen. [Rincian rilis dan verifikasi](sessions/20261222T084818Z-b14e6ab1-wbs-rab1.md).

## 22 Desember 2026 · Form desktop dan tabel isian

Rilis `2026.12.22-form-ui1` menerapkan penanda baris aktif, kepadatan editor desktop, perataan input angka, label field pada ringkasan validasi, dan fokus ke kontrol dalam rincian bersarang. Editor alokasi biaya aset memakai tabel sumber, nilai IDR, dan aksi. Kontrak penyimpanan tetap. [Verifikasi dan batas pengujian](sessions/20261222T065140Z-8581815f-form-ui1.md).

22 Desember 2026 · `2026.12.22-role-scope1` merevisi scope D22 pada F2/F5/F7–F12 terkait akses fungsional dan monitoring. Status roadmap tetap. [Bukti sesi](sessions/20261222T061317Z-545d1a37-role-scope1.md).

22 Desember 2026 · `2026.12.22-turnstile1` menyiapkan verifikasi bot login dan lupa password. Status roadmap tetap; aktivasi key asli menunggu pengguna. [Bukti sesi](sessions/20261222T055737Z-86ea2820-turnstile1.md).

22 Desember 2026 · `2026.12.22-unit-master1` menautkan Master Satuan F2/F7 dan pengadaan F12. Status roadmap tetap. [Bukti sesi](sessions/20261222T051232Z-c9550ce6-unit-master1.md).

22 Desember 2026 · `2026.12.22-quantity-format1` menambah konfigurasi format kuantitas pada F2/F7/F8 dan pengadaan. Status roadmap tetap. [Bukti sesi](sessions/20261222T050546Z-c71076a2-quantity-format1.md).

22 Desember 2026 · `2026.12.22-currency-format1` menambah format desimal dan pemisah Mata Uang. [Bukti sesi](sessions/20261222T032644Z-27f6ddb7-currency-format1.md).

22 Desember 2026 · Perbaikan tampilan F6 pada `2026.12.22-task-ui1`. [Bukti sesi](sessions/20261222T031745Z-fd67b96c-task-ui1.md).

22 Desember 2026 · `2026.12.22-project-team1` menambah tabel Daftar Anggota Project di Perencanaan dan Penugasan, kategori kontribusi KPI, serta pengaktifan kembali anggota di F5/F6. Status baseline tetap. [Bukti sesi](sessions/20261222T025253Z-3f42f745-project-team1.md).

22 Desember 2026 · Penguatan F3/F7/F9 pada `2026.12.22-budget-bulk1`. Validasi format D29 dan persetujuan massal Alokasi Budget resmi per Project/Tahun Budget tersedia. Status roadmap tetap. [Bukti sesi](sessions/20261222T020051Z-7ffd4e22-budget-bulk1.md).

22 Desember 2026 · `2026.12.22-budget-direct1` merevisi alur F7/F9 sesuai D32. Project Leader mengajukan Alokasi Budget resmi langsung kepada Engineering Manager. Status dan denominator roadmap tetap. [Bukti sesi](sessions/20261222T013425Z-c3454daf-budget-direct1.md).

22 Desember 2026 · Penguatan master F2/F7/F12 melalui `2026.12.22-currency1`. Konfigurasi Mata Uang, dropdown PO, simbol finansial, validasi aktif dan perlindungan histori tersedia. Denominator baseline tetap. [Bukti sesi](sessions/20261222T005149Z-fc5c9784-currency1.md).

22 Desember 2026 · `2026.12.22-regression1` merekonsiliasi 42 kasus regresi di F5, F6, F12 dan F13. Pengadaan mandiri kembali diuji melalui endpoint core, ledger historis melalui fixture service terisolasi dan API aset terlingkup. Penutupan Project memeriksa transaksi material yang diketahui. [Bukti sesi](sessions/20261222T002706Z-880f80b7-regression1.md). Suite penuh 231/261 lulus, 30 kegagalan baseline lama, 42 terselesaikan dan 0 baru.

22 Desember 2026 · Revisi validasi tanggal Jakarta `2026.12.22-jakarta-date1` pada F6, F12 dan penyelesaian Project telah diimplementasikan. F13.8 tetap menunggu pembaca layar nyata; lembar UAT ditambah lima skenario pembaca layar. F14.6 menunggu penerimaan pemilik proses, F14.4 menunggu izin target/keputusan rilis, F12.1–F12.4 Deferred. [Bukti sesi](sessions/20261222T000405Z-11f10507-jakarta-date1.md).

22 Desember 2026 · Audit code cleanup `2026.12.22-cleanup1` selesai tanpa perubahan status task. Pemeriksaan baseline dan final suite MariaDB memiliki 75 kegagalan identik, 185 lulus dan 3.821 assertion. Build, TypeScript, REST dan role browser teruji. Tersisa F13.8/F14.6 Testing, F14.4 Blocked dan F12.1–F12.4 Deferred. [Laporan audit](audit/CODE-CLEANUP-REPORT.md).

## Penguatan UI/UX desktop A+B+D

[Kerangka desktop](design/DESKTOP_WORKSPACE.md) · [D45](DECISIONS.md) · [AC41](ACCEPTANCE_CRITERIA.md#ac41--workspace-desktop-abd)

- [x] Setujui pola desktop dan dokumentasikan form, modul, menu serta kontrak penyimpanan.
- [ ] Tahap 1 · **Testing** pada rilis `2026.12.21-desktop1`. Shell desktop, tabel RAB dengan simpan batch atomik, serta tabel tugas dan subtugas Project dengan bobot WBS otomatis. [Bukti pengujian F5–F7 dan AC41](sessions/20261221T080104Z-d662e220-desktop1.md).
- [ ] Tahap 2 · **Testing** pada rilis `2026.12.21-desktop2`. Tabel SPP, PO dan alokasi SPP, saldo penerimaan/retur, daftar-detail Budget, serta plafon tahunan edit per baris. Terkait F7, F8 dan F12.6–F12.8. [Bukti dan batas pengujian](sessions/20261221T082838Z-7db81103-desktop2.md).
- [ ] Tahap 3 · **Testing** pada rilis `2026.12.21-desktop3`. Daftar-detail Persetujuan Saya dan OPE, form OPE satu halaman, tabel rencana OPE, antrean dokumen, riwayat PDF serta navigasi Penyelesaian Project. Terkait F4, F5, F9 dan F10. [Bukti dan batas pengujian](sessions/20261221T094439Z-5b43d1a9-desktop3.md).
- [ ] Tahap 4 · **Testing** pada rilis `2026.12.21-desktop4`. Editor per baris Master, panel detail Pengguna, konfigurasi berversi, serta daftar-detail Laporan, Audit dan Notifikasi. Terkait F1, F2, F3, F9 dan F11. [Bukti dan batas pengujian](sessions/20261221T122634Z-2cba4909-desktop4.md).

22 Desember 2026 · ClamD trial, backup/restore aktual dan retensi lulus. F1.4 dan F14.5 Completed. Progres 86/93 (92,5%) dan 86/89 (96,6%) aktif. [Lembar UAT](UAT_TRIAL_20261222.md) disiapkan; F13.8 dan F14.6 tetap Testing.

Acceptance 21 Desember 2026 · `2026.12.21-acceptance1`: 16 task baseline v2 ditutup. Scope Project, rencana, pengadaan mandiri dan kontrol Disabled lulus. Empat tahap desktop memiliki bukti role, keyboard, tema dan volume tambahan. AC41 tetap Testing sampai pemeriksaan pembaca layar dan UAT formal. [Bukti dan batas acceptance](sessions/20261221T132542Z-47844bce-acceptance.md).

Setiap tahap ditutup setelah pemeriksaan UI, izin, validasi, dan histori yang relevan. Progress task baseline v2 tetap dicatat pada [roadmap](ROADMAP_BASELINE.md).

## Riwayat roadmap

21 Desember 2026 · Role Engineering Administration dipakai pada rilis `2026.12.21-trial-roles1`. Trial dibangun ulang dengan 49 migrasi dan delapan akun sesuai konfirmasi pengguna. Status roadmap tetap. [Penerapan trial](sessions/20261221T063018Z-ca2aa480-trial-roles1.md).

21 Desember 2026 · Rilis `2026.12.21-project-tasks1` menerapkan tugas, subtugas dan WBS otomatis pada Project. F6.1–F6.5, F6.8 dan F6.9 masuk Testing. Progres 68/93 (73,1%) keseluruhan dan 68/89 (76,4%) aktif. [Alur tugas](modules/wbs-tasks.md).

21 Desember 2026 · Rilis `2026.12.21-project-draft2` menerapkan revisi D15/D34. F5.1, F5.3, F5.6, dan F5.8 masuk Testing setelah migrasi trial diterapkan, menunggu acceptance pengguna. Progres 75/93 (80,6%) keseluruhan dan 75/89 (84,3%) aktif. [Alur Project](modules/client-request-project.md).

21 Desember 2026 · Migrasi tabel inisiatif Project telah diterapkan pada trial dengan backup terverifikasi. F5.1 tetap Testing sampai acceptance pengguna. [Bukti penerapan](sessions/20261221T043210Z-10993be8-initiative-trial.md).

21 Desember 2026 · D34 memisahkan inisiatif Manager dari draf Project Leader. F5.1 kembali Testing. Progres 78/93 (83,9%) keseluruhan dan 78/89 (87,6%) aktif. [Alur Project](modules/client-request-project.md#inisiatif-manager-dan-pengajuan-project).

21 Desember 2026 · F12.6–F12.8 tersedia di source dan berstatus Testing pada rilis `2026.12.21-manual-procurement1`. Progres 79/93 (84,9%) keseluruhan dan 79/89 (88,8%) aktif, dengan 9 Testing, 1 Blocked dan 4 Deferred. [Bukti sesi](sessions/20261221T031422Z-0700217f-manual-procurement.md).

21 Desember 2026 · D39 menyetujui pencatatan mandiri PO/Receipt sebagai prioritas. Tiga task F12.6–F12.8 berstatus Not Started. Progres 79/93 (84,9%) keseluruhan dan 79/89 (88,8%) aktif. Sinkronisasi eksternal tetap Deferred/Disabled. [Rancangan](modules/procurement-po.md).

20 Desember 2026 · D44 revisi diterapkan pada `2026.12.20-admin-monitor1`, mencakup baca lintas hierarki, pemantauan antrean, dan pembatasan dokumen privat. [Cakupan dan bukti](sessions/20261220T124247Z-8a0f1f09-admin-monitor.md).

20 Desember 2026 · Impor dan Ekspor Master dengan pratinjau dan validasi tersedia pada `2026.12.20-master-transfer1`. Adaptasi terkait F2/F7 tercatat di luar baseline v2. [Cakupan dan bukti](sessions/20261220T095255Z-1dc48e68-master-transfer.md).

20 Desember 2026 · PDF Ringkasan Project dengan template berversi tersedia pada `2026.12.20-project-summary1`. Adaptasi terkait F3/F5/F10 tercatat di luar baseline v2. [Cakupan dan verifikasi](sessions/20261220T093104Z-b8282163-project-summary.md).

20 Desember 2026 · Persetujuan Saya tersedia pada `2026.12.20-my-approvals1` sebagai penguatan F9 di luar baseline v2. [Cakupan modul dan bukti](sessions/20261220T052035Z-bd4a6573-my-approvals.md).

20 Desember 2026 · Master Satuan Material dan dropdown RAB tersedia pada source `2026.12.20-material-units1`. Penguatan terkait F2/F7 ini tercatat terpisah dari denominator baseline v2. [Desain adaptasi E-SPPB](design/ESPPB_ADAPTATION.md).

20 Desember 2026 · Usulan Master Satuan Material, PDF Ringkasan Project, Persetujuan Saya, dan Impor/Ekspor Master ada di [rekomendasi adaptasi E-SPPB](design/ESPPB_ADAPTATION.md). Baseline tetap 79 Completed, 6 Testing, 1 Blocked, 4 Deferred.

20 Desember 2026 · Enam task Testing mendapat bukti baru dari regresi dan rehearsal. Gate yang belum terpenuhi dicatat per task. Completed tetap 79/90 overall dan 79/86 scope aktif. [Bukti](sessions/20261220T044246Z-63bbfa6f-roadmap-testing.md).

D44 · `2026.12.20-admin-access1` — pembaruan kontrol Administrator pada F1.2/F2 dan QA F13. Perhitungan ulang 90 task menghasilkan 79 Completed (87,8% overall; 91,9% dari 86 task aktif), 6 Testing, 1 Blocked dan 4 Deferred.

F5.2 · `2026.12.20-project-area1` — Project Area memilih hierarki client tujuan dari master aktif sesuai D43. Perubahan area Project approved memakai revisi mayor.

Acceptance scope aktif pada rilis `2026.12.19-effort1` menyelesaikan 66 task Implemented. Completed 79/90 overall dan 79/86 scope aktif. [Hasil verifikasi dan gate yang tersisa](sessions/20261219T155415Z-c41ca817-acceptance.md).

Rilis `2026.12.19-roadmap1` — F5.2 dan F12.5 Completed, F14.3 Implemented, F14.4 Blocked pada keputusan rilis target, F14.6 Testing setelah rehearsal empat jenis peran. Completed 13/90 overall dan 13/86 scope aktif, tanpa task Needs Revision atau Not Started. [Bukti dan batasan sesi](sessions/20261219T154247Z-6b5bd97e-roadmap1.md).

F13 · `2026.12.19-qa1` — F13.2–F13.5 Completed berdasarkan bukti terarah. F13.6–F13.8 Testing. Suite penuh masih merah dan audit Composer menemukan advisory. [Catatan F13](sessions/20261219T150224Z-0931ff3c-f13.md).

Revisi F11.2 dan F10.3 · `2026.12.19-report-upload2` — source dan tes terarah memperbaiki dua temuan audit. F11.2/F10.3 kembali Implemented. Completed 7/90 overall dan 7/86 aktif. Lihat catatan sesi revisi untuk hasil acceptance.

Audit ulang 19 Desember 2026 atas F10/F11 — F10.3/F11.2 Needs Revision; F11.1 Implemented. Bukti current core dan tes legacy dibedakan. Completed 7/90 overall (7,8%) dan 7/86 aktif (8,1%). [Temuan dan hasil tes](sessions/20261219T142439Z-c8ead1fa-f10-f11-audit.md).

Catatan 19 Desember 2026 (`2026.12.19-reporting1`) — F11.2–F11.4 Implemented: laporan finansial terlingkup/CSV, lifecycle dashboard OPE/Project, indikator progres terverifikasi dan SPP/material terpisah. Tes privat terarah 4/4 (178 assertion), build aktif dan kontrak 235 operasi lulus. Acceptance browser/FPM/trial masih terbuka. Completed tetap 8/90 overall dan 8/86 aktif.

Catatan 19 Desember 2026 (`2026.12.19-attachments1`) — F10.2–F10.5 Implemented: kebijakan Admin, pembatasan MIME unik, progress status per berkas, retry gagal tanpa mengulang sukses, dan histori klasifikasi OPE/BAST. F10.1 telah Completed. Completed tetap 8/90 overall dan 8/86 aktif; F10 menunggu acceptance browser, ClamD/FPM dan trial.

Catatan 19 Desember 2026 (`2026.12.19-approval-audit1`) — F9.2–F9.7 Implemented; F9.1 Completed existing. Approval core, audit master/penomoran/PIC/BAST, inbox terlingkup dan snapshot alokasi resmi direkonsiliasi. Completed tetap 8/90 overall dan 8/86 aktif.

Catatan 19 Desember 2026 (`2026.12.19-spp-recording1`) — F8.1–F8.7 Implemented. Koreksi, keputusan isi Manager, handoff faktual, histori dan cakupan SPP tersedia pada core. Completed tetap 8/90 overall dan 8/86 aktif.

Catatan 19 Desember 2026 (`2026.12.19-budget-material1`) — F7.1–F7.8 Implemented. Alokasi resmi melalui menu Budget dan tab baca Project, RAB per tahun serta subtotal nullable, agregasi SPP per satuan dan kontrol versi/review dampak tersedia. Completed tetap 8/90 overall dan 8/86 aktif.

Catatan 19 Desember 2026 (`2026.12.19-planning2`) — F6.3 Implemented dengan relasi milestone–WBS opsional dalam batch. F6.7 menambah kurva jadwal, deviasi dan tampilan histori. Penerapan skema trial dan acceptance menyeluruh mengikuti gate. Completed 8/90 overall dan 8/86 aktif.

Catatan 19 Desember 2026 (`2026.12.19-planning1`) — F6.4–F6.6, F6.8–F6.9 Implemented. F6.3 Needs Revision karena referensi milestone ke WBS masih terbuka. F6.7 menyimpan snapshot revisi; tampilan histori/variance jadwal masih terbuka. Completed 8/90 overall dan 8/86 aktif.

Catatan 19 Desember 2026 (`2026.12.19-project-cancel1`) — Pembatalan Project mencatat tinjauan dampak terkini dan mempertahankan histori. F5.2 masih Needs Revision untuk pemilih area berjenjang; Completed 8/90 overall dan 8/86 aktif. [Catatan sesi](sessions/20261218T175504Z-b45a6f55.md).

Catatan 19 Desember 2026 (`2026.12.19-ope-lifecycle1`) — F4.1–F4.9 Implemented. Verifikasi terarah mencakup Manager PIC, satu permintaan pengembalian per siklus, notifikasi alih tugas, peringatan target, dan regresi kategori lampiran serta BAST terlingkup. Completed 8/90 overall dan 8/86 aktif. [Catatan sesi](sessions/20261218T174319Z-d16e8428.md).

Catatan 19 Desember 2026 (`2026.12.19-numbering1`) — F3.1–F3.4 Implemented, F13.4 Testing. Pratinjau konfigurasi dan Budget Code tersedia. Uji terarah MariaDB membuktikan dua approval Project independen mendapat nomor unik dari seri yang sama. Completed 8/90 overall dan 8/86 aktif. [Catatan sesi](sessions/20261218T172603Z-46147a1a.md).

Catatan 19 Desember 2026 (`2026.12.19-identity1`) — F2.1–F2.5 Implemented. Master dan penempatan akun memakai hierarki aktif. Default Engineering terlindungi dan dapat diganti. OPE milik Client dan snapshot Project lama tetap dapat dibuka sesuai scope ketika organisasi berubah. Acceptance menyeluruh dan trial tetap terbuka. Completed tetap 8/90 overall dan 8/86 aktif.

Catatan 18 Desember 2026 (`2026.12.18-project-revision1`) — F5.6 Implemented. Panel review, notifikasi, delta revisi dan konflik diuji pada MariaDB privat dan browser. Versi Project/revisi, larangan self-approval, perubahan Tahun Budget, nomor resmi dan replay diverifikasi. Acceptance menyeluruh, konkurensi serta trial tetap terbuka. Completed tetap 8/90 overall dan 8/86 aktif. [Catatan sesi](sessions/20261218T162354Z-8d5a10d3.md).

Catatan 18 Desember 2026 (`2026.12.18-work-filters1`) — Filter pelaksanaan OPE dan Project tersedia. PASS browser Client/Manager, kombinasi/reset filter dan scope; 14 tes/316 assertion MariaDB privat. Pengujian alur OPE terarah sampai revisi Client dibuktikan dalam dua fixture. F11.3 sebagian tervalidasi; acceptance keseluruhan, konkurensi dan trial tetap terbuka. Status baseline tetap.

Catatan 18 Desember 2026: smoke browser Administrator/Client dengan dua MCP lulus pada instance privat dan origin loopback. [Bukti](BROWSER-AUTOMATION.md). Acceptance seluruh alur bisnis dan trial tetap terbuka. Status baseline tetap.

Catatan 18 Desember 2026 (`2026.12.18-reviewers1`) — Pemuatan akun Pemeriksa SPP terpisah dan diuji dengan fixture Chromium. Acceptance peran dan penyimpanan trial masih terbuka. Status baseline tetap.

**Baseline aktif:** [Roadmap v2, 16 Desember 2026](ROADMAP_BASELINE.md). Scope memuat 14 fase dan menghitung ulang persentase berdasarkan task terdefinisi; integrasi PO/Receipt Deferred termasuk denominator keseluruhan, dikeluarkan dari scope aktif. Baseline lama 27/44 sudah diganti dan tetap disimpan sebagai [arsip v1, 15 Desember 2026](roadmaps/ROADMAP_CHECKLIST_2026-12-15.md).

Baseline v2 disusun setelah mencocokkan keputusan final dengan source dan test evidence yang sudah ada. Test lama bersifat historis dan bukan hasil verifikasi perubahan scope pada 16 Desember. Lihat [ringkasan progres](DEVELOPMENT_PROGRESS.md), [decision register](DECISIONS.md), dan [ADR-041](decisions/ADR-041-final-engineering-scope-and-roadmap.md).

Catatan implementasi 18 Desember 2026: tab lampiran pada form OPE dan pratinjau lokal tersedia pada source; acceptance browser, kebijakan unggah Admin, dan uji trial tetap terbuka. Catatan ini tidak mengubah status baseline.

Catatan 18 Desember 2026: navigasi dan form konfigurasi disempurnakan pada source; validasi browser, peran dan pengaturan trial belum selesai. Status baseline tidak berubah.

Catatan 18 Desember 2026: submenu dan daftar konfigurasi tersedia pada source; acceptance browser dan uji penyimpanan trial tetap terbuka. Status baseline tidak berubah.

Catatan 18 Desember 2026: penyajian menu pengguna/master, notifikasi dan validasi form bersama ditingkatkan pada source; acceptance browser serta pengujian lintas role dan seluruh modul masih terbuka. Status baseline tidak berubah.

Catatan 18 Desember 2026: tabel master responsif dan bukti aset publik tersedia pada source/build; acceptance browser dan verifikasi per peran tetap terbuka. Status baseline tidak berubah.

## Fase aktif

1. Core System dan Master Data.
2. User Management, Role, Permission.
3. Document Numbering dan Budget Code Generator.
4. OPE Management.
5. Project Management.
6. WBS, Planning dan Progress Monitoring.
7. Project Budget, RAB estimasi dan Material Planning.
8. SPP Recording dan Revision Control.
9. Notification, Approval dan Audit Trail.
10. Attachment Management.
11. Reporting, Dashboard dan Monitoring.
12. Pencatatan mandiri PO, penerimaan dan retur. Sinkronisasi eksternal Deferred/Disabled.
13. Testing, Security dan Quality Assurance.
14. Deployment, Documentation dan User Acceptance Test.

Daftar ID, status, bukti, rumus Completed, denominator keseluruhan dan denominator scope aktif berada pada baseline v2; jangan mengedit copy arsip v1 untuk melaporkan progres.

## Verifikasi source 2026.12.16-work

- [x] Source OPE/Project independen, endpoint core, konfigurasi dan workspace baru tersedia.
- [x] Kontrak OpenAPI mencakup route API source aktif. Lihat [kontrak](api/openapi-implemented-draft.json).
- [x] Source tindak lanjut D24 menangani perbaikan minor dan keputusan penyelesaian kewajiban administratif dengan bukti.
- [x] Source pilihan tanda tangan Manager dan riwayat tanggal retensi minimum per dokumen tersedia.
- [ ] Acceptance MariaDB terisolasi dan konkurensi approval/numbering.
- [ ] Acceptance browser per peran, upload melalui PHP-FPM dan scanner aaPanel.
- [x] Build dan pemeriksaan statis pembaruan tampilan workspace `/work`.
- [x] Verifikasi terarah refactor workspace dan dokumen, termasuk perbandingan inventaris route API. [Hasil cleanup](REPOSITORY_CLEANUP.md)
- [x] Pemeriksaan fixture markup kartu dan tabel daftar OPE/Project, tautan detail, dan visibilitas aksi buat draf.
- [x] Route workspace lama merespons 404 dan `/dashboard` mengarah ke `/work` pada fixture terisolasi.
- [ ] Acceptance tampilan `/work` pada desktop, ponsel, dan keyboard setelah login.
- [x] Instalasi awal pada target yang telah dikosongkan operator. Output installer dikonfirmasi pengguna pada 17 Desember 2026.
- [ ] Login Administrator dan konfigurasi awal pada domain trial.

Hasil pemeriksaan terinci ada pada [status implementasi](VIBE_IMPLEMENTATION.md). Completed tetap 8/90 overall dan 8/86 aktif sampai bukti acceptance terkait tersedia.

## Audit dokumentasi 16 Desember 2026 (di luar hitungan task bisnis)

- [x] Verifikasi/disposisi seluruh C1–C4, H1–H8, M1–M8, L1–L5 dan A1–A7 pada [register audit](MARKDOWN_AUDIT_REGISTER.md).
- [x] Koreksi dokumentasi aman dan overlay baseline; consumer permission runtime diidentifikasi, JSON seed dipertahankan.
- [x] Catat detail usulan dan pertanyaan A1–A5 tanpa mengesahkan kebijakan baru.
- [ ] Tugas runtime berizin untuk H1 dan gap implementasi; review/jawaban A1–A5 sesuai register.

Status task roadmap v2 tetap; checklist audit ini bukan pembilang progres atau acceptance runtime. Bukti pemeriksaan ada pada [QA](MARKDOWN_AUDIT_QA.md).

## Pemeriksaan konsistensi UI · 18 Desember 2026 (di luar hitungan task bisnis)

- [x] Seragamkan token fokus/destructive terang-gelap, target kontrol umum mobile, dialog/menu, tabel workspace, dan komponen error/loading/empty sesuai [design system](DESIGN_SYSTEM.md).
- [x] Local check/typecheck dan build Vite selesai pada perubahan lokal; rincian ada di [development progress](DEVELOPMENT_PROGRESS.md).
- [ ] Acceptance browser lintas role, layar sempit/desktop, keyboard dan pembaca layar. Status ini tetap terbuka; build tidak dianggap bukti visual atau WCAG 2.2 AA.

Bagian ini mencatat pekerjaan kualitas presentasi saja, bukan perubahan status implementasi roadmap. Completed tetap 8/90 overall dan 8/86 aktif.

## F11 Reporting, Dashboard dan Monitoring · 19 Desember 2026 · `2026.12.19-reporting1`

- [x] Dashboard finansial per scope dan ekspor CSV memakai filter/cakupan proyek yang sama; Actual Cost hanya dari ledger PO yang tersedia, exposure SPP tidak menggandakan Actual Cost.
- [x] Dashboard lifecycle OPE dan Project menampilkan status approval/pelaksanaan independen; indikator progres hanya dari baseline aktif yang telah diverifikasi.
- [x] Indikator material/SPP ditampilkan terpisah. PO/Receipt tetap Deferred/Disabled.
- [x] `/work/reports`: ringkasan finansial tahunan, cari/filter proyek, ekspor CSV; laporan aging procurement dan ekspor CSV.
- [x] Dua tes `FinancialDashboardTest` (49 assertion), dua tes `WorkManagementTest` (129 assertion total) lulus pada MariaDB privat. Pengujian tidak memakai/reset `engineering_test` trial.
- [x] Build aktif `public/build` dan route contract diverifikasi; rincian ada di catatan sesi dan development progress.
- [ ] Acceptance browser per role/viewport, konkurensi report dan validasi PHP-FPM/trial. Current view belum mendukung historical as-of; integrasi PO/Receipt tidak diaktifkan.

F11.2–F11.4 Implemented; F11.1 tetap Completed. Completed tetap 8/90 overall dan 8/86 aktif karena acceptance untuk task ini belum lengkap.

## Tindak lanjut OPE D42 · 18 Desember 2026

- [x] Source UI/status/dokumen, pembatalan dan pengembalian, revisi berurutan, target, kategori lampiran, carry over serta pembaruan Client disiapkan.
- [x] Pengujian terarah SQLite in-memory dan pemeriksaan statis/build source selesai; rincian hasil pada development progress.
- [ ] Acceptance MariaDB terisolasi dan konkurensi; startup MariaDB terisolasi ditolak saat bind socket di lingkungan agen.
- [x] Migrasi `2026_12_18_100000_add_ope_revision_fields` tercatat pada trial dan kolom terkait tersedia (inspeksi baca saja).
- [ ] Konfigurasi jenis OPE/kebijakan lampiran dan acceptance browser lintas peran. Checklist ini tidak mengubah status roadmap bisnis.
