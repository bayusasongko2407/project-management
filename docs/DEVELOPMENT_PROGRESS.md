# Source v0.1 development progress

## Ruang kerja Project Engineering

Rilis `2026.12.22-project-modules1` menyediakan daftar dan tautan terfilter untuk RAB Kebutuhan, SPP, PO, Penerimaan, dan Aset dari Ringkasan Project. SPP baru dan koreksi memakai satu Project. [Rincian perubahan dan verifikasi](sessions/20261222T153016Z-e08194ae-project-modules.md).

## 22 Desember 2026 · Hierarki tugas, Kode Budget RAB dan SPP lintas Project

Rilis `2026.12.22-wbs-rab1` memperjelas hierarki tugas, menampilkan bobot lokal dan efektif dalam WBS, dan memakai Kode Budget resmi pada RAB. Modul SPP mendukung baris dari beberapa Project dalam satu Tahun Budget dengan satu keputusan Manager per dokumen. [Rincian rilis dan verifikasi](sessions/20261222T084818Z-b14e6ab1-wbs-rab1.md).

## 22 Desember 2026 · Form desktop dan tabel isian

Rilis `2026.12.22-form-ui1` menerapkan penanda baris aktif, kepadatan editor desktop, perataan input angka, label field pada ringkasan validasi, dan fokus ke kontrol dalam rincian bersarang. Editor alokasi biaya aset memakai tabel sumber, nilai IDR, dan aksi. Kontrak penyimpanan tetap. [Verifikasi dan batas pengujian](sessions/20261222T065140Z-8581815f-form-ui1.md).

## D22 akses fungsional Engineering · 22 Desember 2026

`2026.12.22-role-scope1` menerapkan akses baca departemen dan kewenangan fungsional berbasis role. Flag scope tim, redaksi dokumen/biaya dan notifikasi handoff konsisten. Final 32/32 (1.228 assertion), ulang 2/2 (98 assertion), browser fixture per role, build, TypeScript, lint, 97 SSR/helper, Pint dan kontrak lulus. Lima kegagalan historis baseline tercatat. Status roadmap tetap. [Bukti sesi](sessions/20261222T061317Z-545d1a37-role-scope1.md).

## Verifikasi Turnstile aktif · 22 Desember 2026

Key asli dipasang pengguna dan config cache diperbarui. Origin HTTPS login/lupa password menolak POST tanpa token (422). Siteverify menolak token uji palsu. Widget Cloudflare dimuat, tombol menunggu verifikasi, Passkey tersedia. Token asli belum diberikan pada browser otomatis; acceptance login manusia masih diperlukan. Rilis tetap dan status roadmap tetap. [Bukti sesi](sessions/20261222T060731Z-3beb4e8d-turnstile-live.md).

## Cloudflare Turnstile · 22 Desember 2026

`2026.12.22-turnstile1` menyiapkan perlindungan login dan lupa password. Status roadmap tetap. MariaDB privat 23/23 (205 assertion), build, TypeScript, lint, 97 SSR/helper, Pint, kontrak 260 operasi dan Playwright preview key pengujian lulus. Aktivasi dengan key asli menunggu pengguna. [Bukti sesi](sessions/20261222T055737Z-86ea2820-turnstile1.md).

## Master Satuan · 22 Desember 2026

`2026.12.22-unit-master1` memperkuat Master Satuan, dropdown PO, validasi dan proteksi histori pengadaan. Status roadmap tetap. MariaDB privat 21/21 (498 assertion), build, TypeScript, lint, 97 SSR/helper, Pint, kontrak 260 operasi dan browser master baca-saja lulus. [Bukti sesi](sessions/20261222T051232Z-c9550ce6-unit-master1.md).

## Format kuantitas · 22 Desember 2026

Rilis `2026.12.22-quantity-format1` menyelaraskan tampilan RAB, Material/SPP, PO, penerimaan, retur, histori dan persetujuan dengan format kuantitas global berversi. Presisi transaksi dipertahankan. Status roadmap tetap. MariaDB privat 3/3 (77 assertion), build, TypeScript, lint, 97 SSR/helper, Pint, kontrak 260 operasi dan browser baca-saja lulus. [Bukti sesi](sessions/20261222T050546Z-c71076a2-quantity-format1.md).

## Format tampilan mata uang · 22 Desember 2026

`2026.12.22-currency-format1` menambah format angka per mata uang pada workspace. Status roadmap tetap. Dua tes API (60 assertion), browser, build, TypeScript, lint, 89 SSR/helper dan kontrak lulus. [Bukti sesi](sessions/20261222T032644Z-27f6ddb7-currency-format1.md).

## Tampilan Tugas Project · 22 Desember 2026

Rilis `2026.12.22-task-ui1`: jadwal satu kolom, subtugas dapat dilipat, fokus form dan progres diperjelas. Status roadmap tetap. Build, TypeScript, lint, 87 SSR/helper, Playwright desktop dan layar 390 px lulus. [Bukti sesi](sessions/20261222T031745Z-fd67b96c-task-ui1.md).

## Daftar Anggota Project · 22 Desember 2026

Sesi `20261222T025253Z-3f42f745`, `2026.12.22-project-team1`. Pengelolaan anggota Project pindah dari Ringkasan ke Perencanaan dan Penugasan. Owner otomatis berasal dari Project Leader utama. Anggota tambahan memakai kategori kontribusi KPI dan bisa dinonaktifkan, diaktifkan kembali atau dihapus dari daftar. Empat tes MariaDB privat lulus dengan 235 assertion. Playwright memverifikasi tambah, kategori, toggle dan akses Leader kedua. Build, TypeScript, lint, 87 SSR/helper dan kontrak 260 operasi lulus. Migrasi aditif trial terpasang, data lama terverifikasi dan rilis aktif. [Bukti sesi](sessions/20261222T025253Z-3f42f745-project-team1.md).

## Budget Code D29 dan persetujuan massal · 22 Desember 2026

Sesi `20261222T020051Z-7ffd4e22`. Rilis `2026.12.22-budget-bulk1` memperbaiki format Budget Code trial dengan konfigurasi D29 berversi dan menjaga kode ME historis. Manager dapat mencentang dan menyetujui alokasi per Project/Tahun Budget, dengan catatan persetujuan opsional dan alasan pengembalian wajib. Lima tes MariaDB privat (289 assertion), empat skenario bisnis Playwright, build aktif, TypeScript, lint, 87 SSR/helper, Pint dan kontrak API lulus. Trial menunjukkan pratinjau INS1 26-01 tanpa menerbitkan nomor atau menyetujui draf. Suite MariaDB penuh 234/264 lulus (4.732 assertion), 30 kegagalan baseline identik dan nol kegagalan baru. [Bukti sesi](sessions/20261222T020051Z-7ffd4e22-budget-bulk1.md).

## Keputusan langsung Alokasi Budget resmi · 22 Desember 2026

- Sesi `20261222T013425Z-c3454daf`, rilis `2026.12.22-budget-direct1`. D32 melewati tahap rekomendasi Analyst. Pengajuan baru masuk antrean Manager. Rekomendasi historis tetap dapat diputuskan dengan penjagaan audit, versi dan plafon. Tidak diperlukan migrasi atau perubahan data trial.
- Empat tes fitur (256 assertion), tujuh skenario bisnis Playwright, build Vite, TypeScript, lint, 87 SSR/helper, Pint dan kontrak lulus. Versi config cache terverifikasi dan login/bundel HTTP 200. Suite MariaDB penuh 233/263 lulus (4.699 assertion), dengan 30 kegagalan baseline identik dan nol kegagalan baru. Roadmap 86/93 Completed (92,5%), 86/89 aktif (96,6%). [Bukti sesi](sessions/20261222T013425Z-c3454daf-budget-direct1.md).

## Master Mata Uang dan simbol · 22 Desember 2026

- Sesi `20261222T005149Z-fc5c9784`, rilis `2026.12.22-currency1`. Master Mata Uang, dropdown PO dan simbol finansial web mengikuti D11/D16. Administrator mengelola entri berversi. Mata uang historis terlindungi dan IDR tetap aktif. Tidak perlu migrasi atau perubahan data trial.
- Dua tes baru lulus (55 assertion), suite penuh 233/263 lulus (4.674 assertion), 30 kegagalan baseline identik dan nol kegagalan baru. 15 skenario Playwright, build aktif, TypeScript, lint, 87 SSR/helper, Pint dan kontrak 259 operasi/1.730 referensi lulus. PHPStan 1.588 diagnostik baseline. Versi config cache terverifikasi dan login/bundel HTTP 200. Status tetap 86/93 Completed (92,5%), 86/89 aktif (96,6%). [Bukti sesi](sessions/20261222T005149Z-fc5c9784-currency1.md).

## Rekonsiliasi 42 kegagalan baseline · 22 Desember 2026

- Sesi `20261222T002706Z-880f80b7`, rilis `2026.12.22-regression1`. 33 kasus PO/Receipt/ledger/aset dan sembilan Client Request direvisi sesuai D31/D39. Tes API aktif memakai core mandiri, fixture ledger historis memakai service nyata dan assignment sah. Seluruh 42 target lulus (816 assertion), satu tes tambahan penutupan material lulus (27 assertion).
- Perbaikan runtime: pembacaan status/versi PO dan receipt terkunci di dalam transaksi, persaingan dua Manager menghasilkan 200/409. Penutupan Project memeriksa saldo SPP/PO, keputusan dan penerimaan/retur pending/selisih sesuai D24. Endpoint legacy dan kondisi eksternal Deferred tetap berlaku.
- Suite MariaDB penuh **231/261 lulus, 30 gagal baseline, 4.619 assertion**. 42 kegagalan selesai, 0 baru, seluruh 30 pesan sisa identik. Browser 25 skenario, build, TypeScript, lint, 83 SSR/helper, Pint file disentuh, kontrak 259 operasi/1.727 referensi lulus. PHPStan 1.588 sama dengan baseline. Config cache, login dan bundle HTTP 200. Tidak ada perubahan schema/data trial. Progress 86/93 (92,5%) keseluruhan dan 86/89 (96,6%) aktif. [Bukti sesi](sessions/20261222T002706Z-880f80b7-regression1.md).

## Revisi tanggal bisnis dan verifikasi build · 22 Desember 2026

- Sesi `20261222T000405Z-11f10507`, rilis `2026.12.22-jakarta-date1`. Tujuh validasi tanggal aktual/tenggat core pada WBS, milestone, pengadaan, pengujian, BAST dan penutupan memakai kalender Jakarta. Timestamp UTC dipertahankan. Lima skenario regression MariaDB pada batas UTC/Jakarta lulus (280 assertion).
- Suite MariaDB penuh 188/260 lulus (72 kegagalan historis) dan 3.909 assertion. Tiga kegagalan tanggal dari cleanup terselesaikan, tidak ada kegagalan baru, pesan 72 kegagalan identik. 26 skenario Playwright, build, TypeScript, lint, 83 SSR/helper, Pint file diubah dan kontrak 259 operasi/1.727 referensi lulus. PHPStan 1.588 sama dengan baseline. Config cache versi baru, login/bundle HTTP 200.
- Progres tetap 86/93 (92,5%) keseluruhan dan 86/89 (96,6%) aktif. Tidak ada Not Started, Needs Revision atau Implemented. UAT ditambah lima skenario pembaca layar. F13.8/F14.6 Testing, F14.4 Blocked dan F12.1–F12.4 Deferred. Tidak ada migrasi atau mutasi trial. [Bukti sesi](sessions/20261222T000405Z-11f10507-jakarta-date1.md).

## Deep code cleanup · 22 Desember 2026

- Sesi `20261221T180319Z-b40ba2d0`, rilis `2026.12.22-cleanup1`. Audit source, entrypoint runtime, dependency, histori dan graph frontend. 39 file source diubah, satu file yatim dihapus, source berkurang 568 baris. 26 primitive UI tanpa consumer dihapus, 21 export internal dipersempit, pagination/CSV/query disederhanakan. Enam residu npm di-prune, lockfile identik.
- Build aktif, 83 SSR/helper, TypeScript ketat, lint frontend, 342 sintaks PHP dan Pint file terubah lulus. Registry 303 route identik, kontrak 259 operasi/1.727 referensi lulus. PHPUnit privat sebelum/sesudah 185/260 lulus dan 3.821 assertion, 75 kegagalan dan pesan identik. Pint global tetap 34 file, PHPStan 1.599 menjadi 1.588 diagnostik. Playwright matriks delapan role, scope, approval/report, pengaturan keamanan, tema dan RAB 100 baris serta 12 skenario pengadaan lulus. Empat skenario RAB, WBS, tugas/subtugas dan progres terverifikasi lulus saat diulang dengan penanganan input tanggal valid. Batas tanggal baseline tercatat pada laporan.
- Progres tetap 86/93 (92,5%) dan 86/89 (96,6%) aktif. F13.8/F14.6 Testing, F14.4 Blocked, F12.1–F12.4 Deferred. Trial tidak dimutasi dan tidak ada deployment otomatis. [Laporan audit](audit/CODE-CLEANUP-REPORT.md) · [Catatan sesi](sessions/20261221T180319Z-b40ba2d0-cleanup.md).

## Acceptance desktop dan ClamD trial · 21–22 Desember 2026

- Sesi `20261221T132542Z-47844bce`. Rilis `2026.12.21-acceptance1` menambah semantik tema keyboard dan tes kapasitas RAB. PASS 64 tes scope aktif MariaDB (2.162 assertion), 47 skenario Playwright unik, 83 SSR/helper, build/TypeScript/lint dan kontrak 259 operasi/1.727 referensi. Suite penuh historis: 187/259 lulus; 72 kegagalan pada kelas legacy dengan ekspektasi alur lama.
- Atas izin pengguna, rilis `2026.12.22-clamd1` menjalankan ClamD persisten melalui systemd user, socket grup www, dan signature freshclam. Trial Browser lulus login Administrator/Client, kebijakan lampiran v1, upload PDF, download cocok hash, penolakan file invalid dan EICAR setelah restart, retensi, akses anonim ditolak. Backup aktual trial dipulihkan ke MariaDB terisolasi: 117 tabel, 111 tabel stabil cocok hash baris, 49 migrasi dan satu dokumen cocok hash. Build aktif, versi dan kontrak lulus.
- 18 dari 20 task Testing ditutup. Completed 86/93 (92,5%) dan 86/89 (96,6%) aktif. Tersisa F13.8 (pembaca layar nyata) dan F14.6 (pengesahan UAT formal). F14.4 Blocked dan F12.1–F12.4 Deferred. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md) · [Lembar UAT](UAT_TRIAL_20261222.md).

## Desktop A+B+D tahap 4 · 21 Desember 2026

- Sesi `20261221T122634Z-2cba4909` menerapkan `2026.12.21-desktop4`. Master memakai editor per baris, Pengguna memakai panel detail dan aksi per akun. Konfigurasi berversi, laporan, audit dan notifikasi memakai tabel serta pilihan detail.
- PASS 30 tes MariaDB privat (801 assertion), ulang 1 tes integrasi (15 assertion), 15 skenario Playwright unik dalam dua rangkaian akhir, 83 SSR/helper, build Vite aktif, TypeScript, lint/format dan kontrak 259 operasi/1.727 referensi. Origin lokal login dan bundel HTTP 200. Pengujian memakai skema privat; tidak ada migrasi trial.
- Tahap 4 masuk Testing dan seluruh empat tahap D45 telah tersedia. Progres baseline tetap 68/93 (73,1%) keseluruhan dan 68/89 (76,4%) aktif. AC41 menunggu acceptance. [Catatan dan bukti](sessions/20261221T122634Z-2cba4909-desktop4.md).

## Desktop A+B+D tahap 3 · 21 Desember 2026

- Sesi `20261221T094439Z-5b43d1a9` menerapkan `2026.12.21-desktop3`. Daftar-detail Persetujuan Saya dan OPE, form OPE satu halaman, tabel rencana OPE, antrean file dengan retry per baris, dokumen versi dan navigasi penyelesaian tersedia.
- PASS 13 tes MariaDB privat (516 assertion), kontrak 259 operasi/1.727 referensi, 83 pemeriksaan SSR/helper dan build aktif. PASS 13 skenario Playwright melalui TLS nginx/PHP-FPM pada MariaDB privat, termasuk keputusan OPE, retry unggahan, rencana, UAT/BAST hingga penutupan Project. Scanner browser memakai simulasi privat.
- Tahap 3 masuk Testing, progres baseline tetap 68/93 (73,1%) keseluruhan dan 68/89 (76,4%) aktif. [Catatan dan bukti](sessions/20261221T094439Z-5b43d1a9-desktop3.md).


## Desktop A+B+D tahap 2 · 21 Desember 2026

- Sesi `20261221T082838Z-7db81103` menerapkan rilis `2026.12.21-desktop2`. Tabel SPP dan PO, alokasi SPP, detail saldo penerimaan/retur, serta daftar-detail Budget dan plafon tahunan per record tersedia di workspace.
- PASS 6 tes MariaDB privat (446 assertion), kontrak 259 operasi/1.727 referensi, build, TypeScript, lint, 79 pemeriksaan SSR dan 12 skenario Playwright pada MariaDB privat serta nginx/PHP-FPM. Pengujian ulang memperbaiki overflow pada layar sempit.
- Tahap 2 masuk Testing. Progres baseline tetap 68/93 (73,1%) keseluruhan dan 68/89 (76,4%) aktif. [Catatan rilis](sessions/20261221T082838Z-7db81103-desktop2.md).


## Desktop A+B+D tahap 1 · 21 Desember 2026

- Sesi `20261221T080104Z-d662e220` menerapkan rilis `2026.12.21-desktop1` pada workspace aktif. Sidebar desktop bisa diciutkan. RAB mendukung penyimpanan atomik hingga 100 baris. Project memakai tabel tugas, subtugas, dan bobot WBS otomatis.
- Build, TypeScript, lint, 79 pemeriksaan workspace dan kontrak 259 operasi API lulus. Playwright memeriksa alur Leader dan Member pada MariaDB privat. Enam tes MariaDB lulus dengan 328 assertion.
- Tahap 1 masuk Testing. Progres baseline 68/93 (73,1%) keseluruhan dan 68/89 (76,4%) aktif. Rilis ini memakai skema trial yang tersedia. [Bukti dan cakupan pengujian](sessions/20261221T080104Z-d662e220-desktop1.md).

## Desktop A+B+D · 21 Desember 2026

- Sesi `20261221T074630Z-f0a2cf9a` mencatat keputusan D45, kerangka menu dan form, dependensi API, serta acceptance AC41. Pola A untuk pengisian berulang, B untuk edit per baris, dan D untuk daftar-detail.
- Tahap desain selesai. Implementasi pertama menargetkan shell desktop, RAB dan Perencanaan Project. RAB memerlukan kontrak batch atomik. Tugas dan subtugas dapat memakai penyimpanan per induk yang tersedia. [Catatan sesi](sessions/20261221T074630Z-f0a2cf9a-workspace-desktop.md).

## Form Budget Code D29 · 21 Desember 2026

- Rilis `2026.12.21-budget-numbering-ui1` mengirim lingkup D29 secara otomatis saat membuat versi Budget Code. Build, 79 pemeriksaan workspace, Playwright, dan 3 tes MariaDB privat lulus.
- Trial memiliki konfigurasi Budget Code v1 dengan lingkup yang benar. Format lama masih menghasilkan tampilan tanpa kategori/unit dan tanpa tahun dua digit. [Catatan sesi](sessions/20261221T071655Z-753d17fc-budget-numbering-ui1.md).

## Engineering Administration dan reset trial · 21 Desember 2026

- Sesi `20261221T063018Z-ca2aa480`. Rilis `2026.12.21-trial-roles1` menyelaraskan nama dan kunci role Engineering Administration. Atas konfirmasi pengguna, 115 tabel lama pada `engineering_test` dihapus tanpa backup baru.
- Semua 49 migrasi berjalan ulang. Terdapat 117 tabel baru dan delapan akun trial aktif dengan satu role per akun. Login trial aktif, uji browser delapan role lulus pada MariaDB privat, dan satu tes Request legacy gagal karena endpoint tersebut mengembalikan 410. [Catatan penerapan](sessions/20261221T063018Z-ca2aa480-trial-roles1.md).

## Tugas dan WBS otomatis Project · 21 Desember 2026

- Sesi `20261221T060217Z-9c80766e`. Rilis `2026.12.21-project-tasks1` mengganti editor Project dengan form tugas dan subtugas. Sistem membuat WBS serta menghitung bobot saat tugas disimpan. Subtugas mendukung beberapa Project Member aktif.
- Build, TypeScript, lint, kontrak 258 operasi, 79 pemeriksaan workspace dan Playwright MCP lulus. MariaDB privat mencatat 46/49 lolos dengan tiga kegagalan pada ekspektasi Project legacy. Trial menggunakan skema existing. Tujuh item F6 masuk Testing. [Catatan sesi](sessions/20261221T060217Z-9c80766e-project-tasks1.md).

## Rilis alur Draft Project D15/D34 · 21 Desember 2026

- Sesi `20261221T054539Z-1e0850c5` menerapkan F5.1, F5.3, F5.6 dan F5.8 melalui rilis `2026.12.21-project-draft2`. Manager langsung menugaskan Leader dan dapat menyetujui Rev.1. Revisi Leader setelah persetujuan menunggu keputusan Manager.
- Migrasi aktif pada trial setelah backup dengan pemulihan SQL terverifikasi. Build dan pemeriksaan kualitas lulus. MariaDB privat meluluskan 47 tes dan 1.741 assertion. Empat task masuk Testing menunggu acceptance pengguna. Progres tetap 75/93 keseluruhan (80,6%) dan 75/89 aktif (84,3%). [Catatan sesi](sessions/20261221T054539Z-1e0850c5-project-draft2.md).

## Revisi alur Project D15/D34 · 21 Desember 2026

- Sesi `20261221T051923Z-aee9b556`. Manager langsung membuat Draft dan menunjuk Leader. Pengecualian D15 berlaku untuk keputusan awal Rev.1. Setelah disetujui, Leader mengajukan Rev.2 dan seterusnya untuk keputusan Manager.
- F5.1, F5.3, F5.6 dan F5.8 berstatus Needs Revision. Progres 75/93 (80,6%) keseluruhan dan 75/89 (84,3%) aktif. Tahap ini menyelaraskan Markdown. Runtime masih mengikuti alur inisiatif. [Catatan sesi](sessions/20261221T051923Z-aee9b556-project-draft-policy.md).

## Buat tugas pertama Project · 21 Desember 2026

- Sesi `20261221T044011Z-e564112a`. Rilis `2026.12.21-planning-quick1` menyediakan formulir singkat untuk Leader pada Project disetujui yang belum memiliki rencana. Paket dasar, bobot dan aktivasi disimpan bersama tugas. Editor lengkap tersedia lewat Rencana lanjutan.
- Build aktif, TypeScript, lint, 79 pemeriksaan workspace dan dua alur browser Project lulus. Progres baseline tetap 78/93 keseluruhan dan 78/89 aktif. [Bukti sesi](sessions/20261221T044011Z-e564112a-planning-quick.md).

## Penyederhanaan Perencanaan dan tugas · 21 Desember 2026

- Sesi `20261221T043640Z-041592b9`. Rilis `2026.12.21-planning-ux1` mengurutkan editor menjadi paket kerja, tugas dan simpan. Hubungan WBS memakai daftar pilihan. Pengaturan opsional dapat dibuka saat dibutuhkan. Tugas yang membutuhkan tindakan muncul lebih dahulu.
- Build, TypeScript, lint, 79 pemeriksaan workspace dan dua skenario browser Project lulus. Leader mengaktifkan rencana dari ponsel. Administrator memantau dari desktop dengan keyboard. Progres baseline 78/93 keseluruhan dan 78/89 aktif. [Bukti sesi](sessions/20261221T043640Z-041592b9-planning-ux.md).

## Penerapan skema inisiatif Project pada trial · 21 Desember 2026

- Sesi `20261221T043210Z-10993be8`. Atas persetujuan pengguna, tabel inisiatif Project diterapkan pada `engineering_test` melalui batch 3. Backup SQL lulus verifikasi restore pada MariaDB privat terpisah.
- Pemeriksaan baca saja mengonfirmasi skema dan query Manager/Administrator tersedia serta Project historis masih tercatat. F5.1 tetap Testing menunggu acceptance pengguna. [Cakupan rilis](sessions/20261221T043210Z-10993be8-initiative-trial.md).

## Revisi D34 · 21 Desember 2026

- Sesi `20261221T041137Z-76867ce2`. Rilis `2026.12.21-project-initiative1` mencatat Manager sebagai sumber dan Leader sebagai pembuat/pengaju. Satu inisiatif menghasilkan satu draf. D15 tetap berlaku untuk pengecekan pembuat/pengaju. Draf historis mempertahankan identitasnya.
- MariaDB privat menjalankan 47 tes. Sebanyak 46 lulus pada run pertama dan satu fixture lama yang belum menyertakan inisiatif dikoreksi. Uji ulang terarah lulus 2 tes dan 86 assertion. Playwright lulus untuk Manager membuat inisiatif, Leader menyiapkan draf dari ponsel dan Manager sumber menyetujui draf. Build, TypeScript, lint, 79 pemeriksaan SSR, Pint dan kontrak 257 operasi lulus.
- F5.1 berstatus Testing sampai skema diterapkan dan alur diterima pada target. Progres 78/93 (83,9%) keseluruhan dan 78/89 (87,6%) aktif. [Bukti sesi](sessions/20261221T041137Z-76867ce2-project-initiative.md).

## Pencatatan PO dan penerimaan mandiri · 21 Desember 2026

- Sesi `20261221T031422Z-0700217f`. F12.6–F12.8 tersedia di source `2026.12.21-manual-procurement1` dan masuk Testing. Tab Material menyediakan PO berbasis bukti, approval, penerimaan parsial, retur dan rekonsiliasi. Laporan tahunan menunjukkan biaya PO mandiri disetujui.
- PASS 9 tes MariaDB privat dan 265 assertion. Empat alur browser dengan Analyst, Manager, anggota dan Leader lulus. Build aktif, TypeScript, lint, SSR, Pint dan kontrak API lulus. Skema target dan acceptance operasional masih terbuka. Progres 79/93 (84,9%) keseluruhan dan 79/89 (88,8%) aktif. [Bukti sesi](sessions/20261221T031422Z-0700217f-manual-procurement.md).

## Revisi D39 · 21 Desember 2026

- Sesi `20261221T031109Z-568fb0ad`. D39 mendahulukan pencatatan mandiri PO, penerimaan, dan retur berbasis bukti. Sinkronisasi eksternal tetap Deferred/Disabled sampai izin dan kontrak siap. Dokumen modul memuat alokasi item, penerimaan parsial, retur, dan pencocokan dua sumber.
- Roadmap bertambah tiga task aktif F12.6–F12.8 dengan status Not Started. Progres 79/93 (84,9%) keseluruhan dan 79/89 (88,8%) aktif. F13.6 dan F13.7 tetap Testing. Pemeriksaan sesi mencakup konsistensi dokumen dan hitungan roadmap. Runtime, versi aplikasi, dan database mengikuti rilis sebelumnya. [Cakupan dan checkpoint](sessions/20261221T031109Z-568fb0ad-po-options.md).

## Revisi D44 · 20 Desember 2026

- Sesi `20261220T124247Z-8a0f1f09`. Role `administrator` mendapat pembacaan seluruh modul bisnis aktif lintas hierarki lewat policy eksplisit pada consumer. UI menampilkan **Pantau antrean** terpisah. Mutasi dan persetujuan tetap tunduk pada role serta assignment bisnis. Berkas privat tetap melewati otorisasi jenis dan project.
- Lulus browser MCP pada desktop, ponsel dan Client, lint, TypeScript, SSR workspace, build aktif ke `public/build`, Pint, kontrak 246 operasi/1.727 referensi, dan pemeriksaan cache konfigurasi produksi. PASS MariaDB privat: WorkManagementTest 30 tes/1.264 assertion; suite terarah CurrentScopeSecurity, FinancialDashboard, ProjectSummary dan dua regresi pemantauan/SPP 14 tes/593 assertion. Data trial tidak dimutasi atau di-reset. Baseline tetap 79/90 (87,8%) keseluruhan dan 79/86 (91,9%) aktif. [Cakupan](sessions/20261220T124247Z-8a0f1f09-admin-monitor.md).

## Impor dan Ekspor Master · 20 Desember 2026 · `2026.12.20-master-transfer1`

- Sesi `20261220T095255Z-1dc48e68`. Administrator dapat mengunduh template dan mengekspor CSV untuk Satuan Material, Plant, Divisi dan Departemen berinduk. Pratinjau menampilkan perubahan dan kesalahan per baris. Impor memeriksa ulang versi dan aturan hierarki, menerapkan satu berkas secara atomik dan mencatat alasan di audit.
- PASS 43 tes regresi MariaDB privat (1.464 assertion), tiga skenario Playwright MCP pada desktop dan ponsel, serta uji dua Administrator serentak dengan satu impor diterapkan dan satu basis usang ditolak. Build aktif, TypeScript, lint/format, SSR, Pint, kontrak 246 operasi dan cache versi lulus.
- Skema trial siap melalui pemeriksaan baca-saja. Pekerjaan tercatat di luar baseline v2. Progres tetap 79/90 (87,8%) keseluruhan dan 79/86 (91,9%) aktif. [Cakupan dan bukti sesi](sessions/20261220T095255Z-1dc48e68-master-transfer.md).

## PDF Ringkasan Project · 20 Desember 2026 · `2026.12.20-project-summary1`

- Sesi `20261220T093104Z-b8282163`. Administrator menerbitkan versi template dari judul, catatan kaki dan field yang diizinkan. Project menampilkan pratinjau, penyimpanan generasi, snapshot historis dan unduhan privat pada tab Dokumen. PDF memakai register nomor Project existing. Versi Project dan arsip yang sudah dibuat dipertahankan.
- PASS 38 tes regresi MariaDB privat (1.385 assertion), kemudian 3 tes terarah setelah pembacaan snapshot ditambahkan (97 assertion). PASS 4 skenario Playwright MCP pada desktop dan ponsel melalui nginx/PHP-FPM loopback tanpa `proc_open`. PDF A4 empat halaman terverifikasi melalui Poppler.
- Build aktif, TypeScript, lint/format 95 file, 79 SSR, Pint, kontrak 243 operasi dan cache versi lulus. Skema trial yang dibutuhkan tersedia dari pemeriksaan baca-saja. Status baseline tetap 79/90 (87,8%) keseluruhan dan 79/86 (91,9%) aktif. [Cakupan, keputusan, dan bukti sesi](sessions/20261220T093104Z-b8282163-project-summary.md).

## Persetujuan Saya · 20 Desember 2026 · `2026.12.20-my-approvals1`

- Sesi `20261220T052035Z-bd4a6573`. Antrean workspace menunjukkan tindakan akun, pengajuan terkait yang menunggu pihak lain, dan pengembalian beserta alasan. Cakupan stage core meliputi OPE, Project, Budget, isi SPP eksternal, rilis BAST Project dan penutupan. Tautan membuka keputusan dan histori pada modul sumber. Client hanya mengakses OPE miliknya.
- Build aktif, TypeScript, lint/format, SSR, Pint dan kontrak 236 operasi lulus. Regresi MariaDB privat 39/41 tes, 1.397 assertion. Dua kegagalan WorkspaceUx cocok dengan baseline F13 pada filter Project/Request dan scope WBS legacy.
- Enam skenario Playwright MCP lulus di desktop dan ponsel. Skenario mencakup keputusan OPE, tautan SPP dan Budget, tindakan Analyst, keyboard Client, isolasi Client lain dan penolakan Administrator tanpa akses bisnis.
- Persetujuan Saya tercatat sebagai penguatan F9 dari adaptasi E-SPPB. Status baseline tetap 79/90 (87,8%) keseluruhan dan 79/86 (91,9%) aktif. [Cakupan dan bukti sesi](sessions/20261220T052035Z-bd4a6573-my-approvals.md).

## Master Satuan Material · 20 Desember 2026 · `2026.12.20-material-units1`

- Sesi `20261220T051054Z-fc01cc96`. Konfigurasi Administrator menyediakan tambah, ubah, urutkan, aktif/nonaktif, dan hapus jika satuan belum dipakai. RAB memakai daftar aktif dan mempertahankan satuan tersimpan. Histori dan audit dijaga. Menggunakan tabel pengaturan existing tanpa migrasi.
- PASS 37 tes API (1.316 assertion) dengan MariaDB privat. Build aktif, TypeScript, lint/format 92 file, 79 cek SSR/helper, Pint, kontrak API 235 operasi/1.724 referensi dan cache versi lulus.
- PASS 4 skenario Playwright: pengelolaan master desktop, pemilihan di RAB ponsel, penolakan hapus satuan yang terpakai, serta pilihan baru dan histori setelah satuan dinonaktifkan.
- Baseline tetap 79/90 (87,8%) keseluruhan dan 79/86 (91,9%) scope aktif. Tidak ada mutasi trial. [Bukti sesi](sessions/20261220T051054Z-fc01cc96-material-units.md).

## Rekomendasi adaptasi E-SPPB · 20 Desember 2026

- Sesi `20261220T050035Z-7a83e58c`. Hasil peninjauan source E-SPPB dicatat sebagai [usulan desain](design/ESPPB_ADAPTATION.md), dengan urutan Master Satuan Material, PDF ringkasan Project, Persetujuan Saya, lalu impor/ekspor master. Tautan ditambahkan ke dokumen modul dan roadmap.
- Perhitungan ulang 90 task menghasilkan 79 Completed (87,8% keseluruhan; 91,9% dari 86 task aktif), 6 Testing, 1 Blocked, dan 4 Deferred. Usulan belum masuk denominator baseline v2. Pembaruan bersifat dokumentasi. Tidak ada perubahan source aplikasi, data, atau tes runtime baru.

## Rehearsal enam task Testing · 20 Desember 2026

- Sesi `20261220T044246Z-63bbfa6f`, source `2026.12.20-admin-access1`. Regresi terarah privat lulus 45 tes (1.488 assertion) dan 9 skenario Playwright pada PHP-FPM melalui TLS loopback. Backup SQL dan file privat fixture dipulihkan ke lokasi terpisah dengan metadata/hash cocok. Kontrak 235 operasi, persyaratan platform dan validasi Composer lulus.
- PDF fixture lolos ClamAV CLI. FPM menonaktifkan `proc_open` dan fixture tidak memiliki ClamD nyata. Unggah mengembalikan 503 tanpa menyimpan metadata; penerimaan unggah FPM target masih terbuka. Audit Composer menemukan 33 advisori pada 8 paket.
- Suite penuh MariaDB privat: 172/243 lulus, 71 gagal (3.225 assertion). Perbandingan identitas tes dengan baseline 19 Desember menemukan 71 kegagalan yang sama dan nol kegagalan baru. Gate regresi penuh tetap terbuka.
- Status roadmap tetap 79/90 (87,8%) keseluruhan dan 79/86 (91,9%) aktif. Enam Testing, satu Blocked, empat Deferred. Gate actual PO dan kontrak enabled mengikuti F12. Verifikasi pembaca layar, operasional target, dan pengesahan UAT pemilik proses masih terbuka. Database/storage trial dan lockfile dipertahankan. [Bukti per task](sessions/20261220T044246Z-63bbfa6f-roadmap-testing.md).

## Implementasi D44 · 20 Desember 2026 · `2026.12.20-admin-access1`

- Sesi `20261220T043727Z-ac8c416d`. Workspace dan API Konfigurasi memakai role Administrator dan izin pengaturan yang sama. Master organisasi dapat dibaca dengan izin akun atau pengaturan administrator. Menetapkan role saat membuat akun dan mengelola kapabilitas Project memerlukan izin akun dan peran. UI menyembunyikan tindakan yang bergantung pada izin peran.
- Hak bisnis, cakupan record, dokumen privat dan D15 tetap mengikuti kebijakan modul. Akses baca tambahan untuk dukungan atau audit belum diberikan karena cakupan tambahan per modul belum ditetapkan. Tidak ada perubahan grant pada akun trial, migrasi, atau perubahan lockfile.
- PASS 15 tes (339 assertion) pada MariaDB socket privat. Cakupan AccountGovernance, CurrentScopeSecurity, OrganizationIdentity dan DocumentNumbering. Regresi awal menemukan ekspektasi lama Manager dapat membaca sebagian pengaturan; diperbarui menjadi 403 sesuai D44 dan tes lulus saat diulang. Uji SSR awal juga memuat fixture autentikasi tanpa struktur `roles`; perbaikan fixture lulus saat diulang.
- Playwright Chromium pada data terisolasi lulus 2 skenario: Administrator membuka organisasi/akun pada desktop 1280×800 dan melihat footer rilis; Manager dengan izin pengaturan langsung ditolak dari menu, route dan API pada 390×844. Build aktif, TypeScript, lint/format 91 file, 79 cek SSR, Pint, kontrak 235 operasi/1.721 referensi dan cache versi lulus. Suite penuh/UAT target belum dijalankan. Snapshot Share asli belum tersedia.
- Hitung ulang roadmap dari baris task: Completed 79/90 (87,8%) overall dan 79/86 (91,9%) aktif. Enam Testing (F1.4, F13.6–F13.8, F14.5–F14.6), satu Blocked (F14.4), empat Deferred (F12.1–F12.4).

## Cakupan Administrator sistem · 20 Desember 2026

- Sesi `20261220T043533Z-c933d8ba`. Persetujuan pengguna direkam sebagai D44 dan dimasukkan ke desain izin. Administrasi sistem mencakup akun, peran, master organisasi dan konfigurasi. Hak baca bisnis terkait dukungan atau audit memakai cakupan modul, dan dokumen privat memerlukan izin tersendiri. Peran bisnis tetap menentukan kewenangan keputusan dan perubahan anggaran.
- Peninjauan source mendapati `administrator` sudah memiliki grant pengelolaan pengguna, peran, pengaturan dan audit sistem. `engineering_administrator` adalah peran operasional terpisah. Cakupan baca khusus dukungan per modul belum ditetapkan. Pembaruan ini hanya pada dokumentasi. Tidak ada perubahan hak akun, build, atau tes runtime.

## Project Area tujuan client · 20 Desember 2026 · `2026.12.20-project-area1`

- Sesi `20261220T041127Z-9fc015e6`. D43 membetulkan F5.2. Form buat/edit memakai Plant → Divisi → Departemen tujuan yang aktif. Lokasi pelaksanaan tetap terpisah. API memeriksa hierarki ketika dibuat, dikoreksi, atau revisi disetujui. Proyek lama mempertahankan snapshot hingga koreksi. Perubahan area setelah approval memerlukan Manager independen dan nomor resmi tetap tersimpan. Hak akses Client tidak diperluas.
- PASS 12 tes API pada MariaDB privat (309 assertion), termasuk area lintas plant, induk nonaktif, snapshot lama, revisi mayor dan akses Client. Build aktif `public/build`, TypeScript, lint/format 91 file, 78 cek SSR, Pint untuk berkas PHP yang disentuh, kontrak 235 operasi/1.721 referensi, serta versi di config cache lulus.
- Playwright Chromium loopback dengan data terisolasi lulus tiga skenario: Leader membuat proyek lintas plant pada 390×844 dan membaca area/lokasi serta footer rilis; editor pada 1280×800 memulihkan area tersimpan dan mengosongkan pilihan turunan saat Plant berubah; Client tidak menerima pilihan area dan ditolak membuka halaman Project. Percobaan browser awal mendapat 503 karena port tidak sesuai guard fixture. Ulangan Playwright lokal menggunakan port fixture yang benar.
- Pemeriksaan master trial hanya baca. Dua departemen dengan hierarki aktif lengkap tersedia di SJA-I. Plant lain baru muncul setelah master Divisi dan Departemen tujuannya tersedia dan aktif. Tidak ada migrasi, perubahan data trial, atau perubahan lockfile. Suite penuh dan UAT target belum dijalankan dalam sesi ini. Share asli belum tersedia.

## Acceptance 66 task · 19 Desember 2026 · `2026.12.19-effort1`

- Sesi `20261219T155415Z-c41ca817`. Seluruh 66 task Implemented awal menjadi Completed. Progres 79/90 (87,8%) overall dan 79/86 (91,9%) aktif. Tersisa 6 Testing, 1 Blocked dan 4 Deferred.
- Implementasi effort pada form planning memberikan saran proporsional dari poin relatif. Poin dan bobot final tersimpan di snapshot tanpa migrasi. Regresi akhir WorkManagement lulus 27/27 (1.034 assertion), dua tes file final 2/2 (28 assertion). Regresi scope aktif sebelum perubahan effort lulus 64/64 (1.627 assertion). Browser menguji effort dan bobot manual, peran master/approval, Budget hingga SPP, laporan, lampiran serta BAST.
- Suite penuh sebelum perubahan effort mencatat 168/239 lulus, 71 gagal, 0 error/skip. Penerapan target dan UAT formal tetap terbuka. Inventaris trial baca-saja menemukan nol Client Request legacy. Pengujian yang melakukan mutasi berlangsung hanya pada fixture privat. Build aktif, kontrak, config cache, CLI dan footer rilis diverifikasi. Snapshot Share belum tersedia. [Catatan sesi](sessions/20261219T155415Z-c41ca817-acceptance.md).

## Lima task roadmap · 19 Desember 2026 · `2026.12.19-roadmap1`

- Sesi `20261219T154247Z-6b5bd97e`. F5.2 dan F12.5 Completed, F14.3 Implemented, F14.4 Blocked menunggu keputusan rilis target, F14.6 Testing menunggu UAT formal. Roadmap 13/90 (14,4%) overall dan 13/86 (15,1%) aktif. Needs Revision dan Not Started menjadi 0.
- PASS MariaDB privat 35/35 dan 1.170 assertion, Playwright loopback 7/7, backup/restore fixture serta upgrade 36→45 migrasi. Grant Client lama direkonsiliasi. Build aktif, TypeScript, lint/format 91 file, 78 SSR/helper, kontrak 235 operasi/1.721 referensi, config cache dan versi footer/CLI lulus.
- Pengujian memakai fixture sintetis. Rekonsiliasi data aktual, deployment target dan UAT formal belum dijalankan. Gate suite penuh dan dependency dari F13 masih terbuka. Trial dan lockfile dipertahankan. Snapshot Share asli belum tersedia. [Rincian sesi](sessions/20261219T154247Z-6b5bd97e-roadmap1.md).

## F10 Attachment Management · 19 Desember 2026 · `2026.12.19-attachments1`

- Sesi `20261219T134718Z-e272a9ee`, owner `codex-f10-f11`; scope pada permintaan ini F10. Kebijakan Admin attachment sudah ada pada `/work/configuration?section=attachments`: MIME PDF/PNG/JPEG yang diizinkan (0 berarti diblokir), batas per MIME, jumlah file, agregat dan retensi. Backend kini menolak policy MIME duplikat. F10.2 Implemented.
- Form `/work/{ope|project}/{id}` mengunggah berkas terurut dengan version fence, menampilkan progres status per file, mempertahankan form setelah hasil parsial, dan retry hanya item gagal. Versi retry mengikuti versi record terbaru. Histori menampilkan purpose, kategori OPE, nomor BAST, relasi penggantian, pelaku, waktu, alasan dan retensi. F10.3–F10.4 Implemented; F10.1/F10.5 tetap pada status baseline. Scope Client/Project/BAST tidak diperluas dan tidak ada skema baru.
- PASS MariaDB 10.11.10 privat: `test_ope_bast_is_visible_only_to_scoped_engineering`, 1 tes/30 assertion. MIME policy duplikat ditolak, lalu upload/download BAST terlingkup dan metadata retensi lolos. Database trial manual tidak disentuh.
- PASS build aktif `public/build`, TypeScript, Vite+ lint/format 88 file, 69 cek workspace SSR/helper. PASS kontrak 234 operasi/1.716 referensi. Versi CLI `2026.12.19-attachments1`; config cache tidak ada. Build memberi peringatan fontaine opsional dan npm config legacy, tanpa error.
- Browser acceptance upload/retry, keyboard/mobile, ClamD socket live, PHP-FPM dan trial NOT RUN. F10.2–F10.5 Implemented, belum Completed sampai acceptance dilakukan. PO/Receipt tetap Deferred/Disabled. Snapshot Share asli belum tersedia, menunggu lampiran.

## F9 Approval, Notification dan Audit Trail · 19 Desember 2026 · `2026.12.19-approval-audit1`

- Sesi `20261219T072252Z-e5982173`, alias `codex-f9`. Workflow approval OPE dan Project core yang telah dikembangkan F4/F5 ditinjau kembali. Event audit baru mencatat versi, perubahan status approval/kerja terpisah, assignment PIC berikut nama saat keputusan dan perubahan anggota. Manager pembuat/pengaju tetap ditolak ketika merangkap Leader, Manager lain yang independen dapat memutuskan. Approval resmi memerlukan PIC; return/reject membutuhkan alasan. DoA RAB existing tetap terbatas ADR-033, core memakai otoritas Manager langsung. Tidak menambah grant atau role.
- Menu `/work/audit` memakai `GET /api/v1/audit/system` (Administrator; default caller lama tetap akun, `subject_type=all`/master/penomoran/settings) dan `GET /api/v1/audit/business` (Manager/Analyst sesuai permission serta scope terkini; `subject_type=ope|project|client_request`, `category=workflow|bast`). Audit sistem memperlihatkan master sebelum/sesudah, versi, alasan, format/lingkup/effective date penomoran. Audit bisnis meredaksi payload/alasan internal pada daftar, menampilkan status/aktor/PIC dan memisahkan riwayat BAST. Core BAST upload/download membawa purpose, data historis tanpa metadata tidak direkonstruksi. Client ditolak, Administrator tidak mendapat akses bisnis melalui role Administrator saja.
- `GET /api/v1/core/notices` mendukung filter status baca, pagination dan unread_count scoped, waktu UTC ISO untuk tampilan Jakarta, penanda read tetap idempotent dan scope diperiksa ulang. Notifikasi internal OPE bagi Client disaring baik saat distribusi maupun baca/mark-read, termasuk record lama. PIC lama yang sudah kehilangan akses menerima notifikasi generik tanpa subject_id/tautan record. Anggota baru mendapat notifikasi assignment. Event material baru menyimpan tipe subjek untuk navigasi Budget/material dan label yang sesuai.
- Persetujuan alokasi Budget resmi menyimpan hash snapshot JSON berisi proposal, kode, basis plafon, total setelah approval, Manager, waktu dan alasan. Endpoint membaca verified/historical/mismatch termasuk deteksi hash hilang pada format baru, perubahan isi/identitas/versi. Snapshot lengkap agregat tahunan dibatasi Manager. Approval lama tanpa hash tetap historis. Cap dan review Analyst existing tetap berlaku.
- PASS MariaDB 10.11.10 privat, 45 migrasi, suite final `WorkManagementTest`, `BudgetApprovalTest`, `AuthorityDelegationTest`, `test_business_audit_paginates`, `AccountGovernanceTest`: 47 tes/1.193 assertion, 0 error/failure, JUnit privat f9-confirmed-junit.xml. Termasuk replay, pengajuan multi-role/self-approval, Manager independen, PIC wajib, return reason, scope Analyst/Client, audit master sebelum/sesudah, BAST upload/download terpisah, timestamp UTC, pagination 25/27, snapshot alokasi mismatch/hash hilang dan legacy, serta DoA/cap. Run luas awal 50 tes menemukan tiga test dokumen legacy (PrivateDocumentsAuditTest) mengharapkan Client mengakses Client Request/Project lama tetapi boundary aktif menolak 403, dicatat untuk F10. Fixture mock schema DoA diperbaiki memakai builder aktual, fixture event inbox versi unik diselaraskan. Run selanjutnya 46/47 saat assertion legacy hash masih memakai format lama; test akhir pada source final lulus 47/47.
- PASS Playwright MCP final pada HTTP loopback dan MariaDB privat. Manager mobile 390×844 filter belum/sudah dibaca, mark-read dan jumlah, waktu ISO, tautan ke OPE, approve dengan PIC independen. Manager desktop 1280×800 melihat audit status Diajukan→Disetujui dan nama PIC, keyboard Tab dan kedua viewport bebas overflow. Administrator memfilter Penomoran, membuka rincian format/effective date. Client login, melihat notifikasi OPE miliknya dan menerima 403 audit bisnis. Screenshot final diperiksa privat f9-notification-mobile.png, f9-business-audit.png, f9-system-audit.png; run sebelum final menemukan selisih waktu dan detail konfigurasi masih JSON, diperbaiki serta tes ulang PASS. Marker hasil privat f9-browser-final-result.txt. Console menyeluruh, konkurensi beberapa proses dan PHP-FPM authenticated/UAT NOT RUN.
- PASS build aktif `public/build`, TypeScript, lint/format 88 file, 69 cek SSR/helper. Manifest 43 entri/43 aset dapat dibaca, bundle `assets/work-DweY0ylh.js`, login publik dan bundle HTTP 200, versi CLI `2026.12.19-approval-audit1` tanpa config cache. Peringatan fontaine opsional. Pint PASS, kontrak 234 operasi/1.716 referensi PASS.
- Pemeriksaan baca-saja `engineering_test`, APP_ENV local, skema audit, work notices dan approval_snapshot tersedia. Tidak memerlukan migrasi F9. Database trial tidak dimutasi/reset/seed. Migrasi milestone F6 tetap menunggu izin. PO/Receipt Deferred/Disabled, dependency/lockfile dipertahankan.
- F9.1 Completed existing dan F9.2–F9.7 Implemented. Completed tetap 8/90 overall dan 8/86 aktif, 58 Implemented, 4 Needs Revision, 13 Not Started, 3 Testing, 4 Deferred. Acceptance menyeluruh masih terbuka, berikutnya F10 Attachment Management, audit endpoint core serta kebijakan file. F5.2 masih terbuka. Snapshot Share asli belum tersedia.

## F8 SPP Recording dan Revision Control · 19 Desember 2026 · `2026.12.19-spp-recording1`

- Sesi `20261219T070532Z-bcdd1674`, alias `codex-f8`. Layanan `ExternalSpp` dan tab Material Project mendukung pencatatan nomor/tanggal aktual dokumen eksternal, satu RAB/tahun dengan beberapa item dan versi kebutuhan historis, kuantitas/satuan aktual, vendor, lokasi, catatan, Project/PIC, aktor, referensi dan bukti opsional. Endpoint core GET/PATCH `/api/v1/core/materials/{project}/spp/{spp}` menambah detail dan koreksi terlingkup. POST pencatatan dan aksi existing tetap tersedia; versi serta idempotency dipakai dalam mutasi.
- Koreksi dengan alasan/referensi merekam before/after dan menonaktifkan baris lama yang dikeluarkan dari dokumen aktif. Approval Manager atas isi dengan larangan approval oleh pencatat/korektor sendiri, approve/return/reject, snapshot dan hash isi yang diverifikasi saat detail dibaca. Koreksi mengembalikan isi ke status menunggu keputusan; persetujuan dan handoff lama tersedia di histori. Record lama tanpa hash tetap historis tanpa snapshot rekonstruksi. Handoff faktual independen dari approval, tanggal aktual tervalidasi, referensi wajib dan bukti privat opsional terlingkup Project dengan pemeriksaan integritas. Analyst terkait menerima notifikasi handoff dan Manager menerima notifikasi pencatatan/koreksi. Pembatalan menyimpan histori dan melepas kuantitas, return/reject turut diperhitungkan pada blocker closeout serta dampak pembatalan Project.
- Cakupan material berdasarkan kuantitas aktif non-cancelled dan perbandingan satuan historis, status coverage tampil pada UI. RAB menyimpan keterkaitan historis dan versi item diperbarui pada aksi/koreksi SPP. Dokumen kontrak API, modul SPP, ADR-009, approval workflow, decisions, roadmap, changelog dan source scope diselaraskan.
- PASS MariaDB 10.11.10 privat dengan 45 migrasi, `WorkManagementTest` final 21 tes/790 assertion. Termasuk pencatatan beberapa item, replay, koreksi, handoff sebelum approval, evidence fixture, scope Analyst/Client, tanggal, hash dan deteksi perubahan snapshot, no-self-correction approval, coverage, return/cancel, histori dan record legacy. Pint PASS, kontrak 234 operasi/1.715 referensi PASS.
- PASS build aktif `public/build`, TypeScript, lint/format 87 file, 69 cek SSR/helper, manifest 43 entri lengkap dan dapat dibaca, bundle `assets/work-Cy_WYnFE.js`, login publik dan bundle HTTP 200, config CLI `2026.12.19-spp-recording1`, config tidak tercache. Peringatan fontaine opsional.
- PASS Playwright MCP pada HTTP loopback dengan MariaDB privat. EA mobile 390×844 mulai proses dan mencatat SPP beberapa item, vendor/lokasi, handoff terpisah; Manager desktop 1280×800 mengesahkan isi dan hash, keyboard Tab; kedua viewport tanpa overflow. EA mengoreksi qty 4→5 dan menghapus item aktif sambil mempertahankan histori; UI menunjukkan handoff isi lama. Manager menyetujui versi koreksi dan EA mencatat pembatalan eksternal sehingga kuantitas kembali nol. Login Client teramati; hasil akhir request detail Client melalui browser tidak tercatat secara lengkap, sedangkan penolakan 403 terbukti dalam feature test. Bukti screenshot privat f8-spp-handoff-mobile.png, f8-spp-approval-desktop.png dan f8-spp-correction-desktop.png diperiksa. Run awal terputus saat transport browser dan run berikutnya menemukan remount detail sesudah koreksi; perbaikan source serta build diikuti validasi terbagi. Console menyeluruh, scanner aktual, konkurensi beberapa proses, PHP-FPM authenticated dan UAT NOT RUN.
- Pemeriksaan baca-saja `engineering_test`, APP_ENV local, skema SPP/material tersedia. Tidak diperlukan migrasi F8 dan database trial tidak dimutasi/reset/seed. Migrasi milestone F6 masih menunggu izin. PO/Receipt Deferred/Disabled, Actual Cost tetap null dan dependency/lockfile dipertahankan.
- F8.1–F8.7 Implemented, Completed tetap 8/90 overall dan 8/86 aktif, 54 Implemented, 5 Needs Revision, 16 Not Started, 3 Testing, 4 Deferred. Acceptance menyeluruh masih terbuka; berikutnya F9 Approval, Notification dan Audit Trail dengan audit endpoint/scope aktual. F5.2 masih terbuka. Snapshot Share asli belum tersedia.

## F7 Budget Allocation, RAB dan Material Planning · 19 Desember 2026 · `2026.12.19-budget-material1`

- Sesi `20261219T012751Z-27678cc5`, alias `codex-f7`. Source core telah memiliki tabel Alokasi Budget resmi dan RAB material terpisah. Rilis membuka menu `/work/budget` dengan Tahun Budget terdaftar, Plant snapshot dan Project sesuai scope melalui `GET /api/v1/core/budget/projects` terpaginasikan. Tab Project Alokasi Budget berupa daftar baca yang menautkan menu Budget. Pengajuan, preview Budget Code, revisi existing, rekomendasi Analyst, keputusan Manager dan pengaturan plafon dilakukan di menu Budget. Aksi budget resource memakai kondisi/otoritas server; annual rollup menggunakan mutex BudgetApproval, memisahkan proposal berjalan dan alokasi approved. Analyst membaca rollup scope dan sisa cap global null; Manager membaca semua. Guard skema persetujuan dipertahankan.
- Tab RAB untuk kebutuhan per Project/tahun, kode tetap, harga/subtotal null, subtotal estimasi diketahui dan total lengkap hanya jika semua harga diisi. Tab Material untuk proses/pencatatan SPP terpisah. SPP baru wajib satu RAB/tahun, memakai versi kebutuhan yang pernah berlaku, fakta eksternal tetap dapat dicatat selama review dampak. Kuantitas non-cancelled dikelompokkan menurut satuan versi historis; sisa/used null bila tidak sebanding. Revisi pending menahan proses baru, memperlihatkan before/after dan SPP terkait kepada pemeriksa yang ditunjuk, versi lama tetap aktif sampai keputusan. Perubahan status SPP memperbarui versi item dan snapshot dampak aktual pada keputusan, versi lama superseded tetap dapat ditelusuri. Actual null, integrasi Deferred/Disabled.
- PASS MariaDB 10.11.10 privat, 45 migrasi. Suite WorkManagementTest, BudgetApprovalTest, BudgetDraftTest final 32 tes/972 assertion. Uji mencakup katalog scoped dan larangan Client, cap, proposal dan rollup, perbedaan scope Analyst, rollback SPP lintas tahun, harga nullable, kode tetap, status version invalid, agregasi satuan, stale review setelah fakta eksternal, cancel dan histori. Tes legacy missing-migration awal gagal karena partial mock Schema kehilangan koneksi pada pemeriksaan unrelated; guard annual data diselaraskan dan fixture mock memakai schema builder aktual, run akhir lulus. Pint dan kontrak 232 operasi/1.715 referensi PASS.
- PASS build aktif `public/build`, TypeScript, lint/format 86 file, 69 cek SSR/helper, manifest 43 entri lengkap dan file dapat dibaca, bundle `assets/work-h4bvRUSg.js` dan login publik HTTP 200, versi CLI `2026.12.19-budget-material1`, config tidak tercache. Peringatan fontaine opsional.
- PASS Playwright MCP final pada aplikasi asli HTTP loopback dan MariaDB privat, lima peran. Leader mobile 390×844 memilih tahun/Plant/Project, preview dan mengajukan alokasi, membuka tab baca Budget dan membuat kebutuhan tanpa harga. Analyst rekomendasi, Manager desktop 1280×800 review/approve dan melihat nilai alokasi 50, sisa cap 50 dari 100 pada UI/API setelah refresh; keyboard Tab dan kedua viewport tanpa overflow. EA mulai proses SPP, Leader mengusulkan qty 10→12 dengan aktif 10 dipertahankan, EA yang ditunjuk membandingkan before/after dan menyelesaikan dampak, qty aktif 12 dan versi lama historis. Client ditolak 403 pada menu dan katalog Budget. Dua run awal membuktikan alur namun screenshot menemukan artefak angka 0 dan pagu belum refresh; keduanya dikoreksi dan seluruh run final lulus. Screenshot diperiksa, bukti privat f7-budget-mobile.png, f7-budget-desktop.png dan f7-rab-impact-desktop.png; harness f7-runner.php/f7-seed.php/f7-qa.py. Console menyeluruh, konkurensi dua proses, PHP-FPM setelah autentikasi dan UAT NOT RUN.
- Pemeriksaan baca-saja engineering_test APP_ENV local memastikan skema Budget/material/cap tersedia. Rilis tidak memerlukan migrasi baru. Database trial tidak dimutasi/reset/seed. Migrasi milestone F6 masih menunggu izin; dependency/lockfile, PO/Receipt Deferred/Disabled dipertahankan.
- F7.1–F7.8 Implemented; Completed 8/90 overall dan 8/86 aktif, 48 Implemented, 9 Needs Revision dan 18 Not Started. Berikutnya F8 SPP Recording dan Revision Control, audit endpoint core aktual, koreksi SPP, approval isi Manager dan handoff faktual sesuai D12/D38. Acceptance menyeluruh tetap terbuka. F5.2 masih terbuka. Snapshot Share asli belum tersedia.

## F6 Milestone, kurva jadwal dan histori · 19 Desember 2026 · `2026.12.19-planning2`

- Sesi `20261219T010229Z-f930ee61`, alias `codex-f6`. Editor dan endpoint `GET/PUT /api/v1/core/{kind}/{id}/plan` menambah `node_key` opsional milestone, relasi nullable ke WBS pada batch yang sama, kurva eksplisit opsional 0–100%, interpolasi `ScheduleBaseline` per tanggal Jakarta, deviasi progres pada poin persentase serta selisih hari realisasi milestone. Record lama dan caller yang tidak mengirim field baru tetap mempertahankan kurva/kaitan existing. Array kurva kosong atau relasi null menghapus secara eksplisit. Snapshot menyimpan kurva/progres/deviasi saat revisi; histori lama tetap terbaca.
- Endpoint baru GET `.../plan/history` (daftar paginasi) dan GET `.../plan/history/{version}` (snapshot tersimpan), membatasi scope Engineering pada object yang sama. Workspace menampilkan histori versi, aktor, alasan, bobot, tanggal, milestone dan kurva jadwal. Scope Client tetap ringkasan OPE. GET rencana memakai transaksi baca konsisten; komponen remount saat object berubah.
- PASS MariaDB 10.11.10 privat, 45 migrasi, WorkManagementTest 19 tes/615 assertion pada source final. Uji meliputi rollback referensi WBS/kurva invalid, relasi tersimpan, rencana 50%, deviasi -50 lalu +25, realisasi +2 hari, kompatibilitas caller lama, pengosongan field, snapshot lama dan larangan akses lintas scope/Client. Pint, kontrak 231 operasi/1.715 referensi PASS.
- PASS build aktif public/build, TypeScript, lint/format 85 file, 69 cek SSR/helper. Manifest 43 entri lengkap, bundle `assets/work-DNKf2-7c.js`, seluruh file dapat dibaca Nginx, login dan bundle publik HTTP 200, versi CLI `2026.12.19-planning2`, config tidak tercache. Peringatan fontaine opsional.
- PASS Playwright MCP dengan HTTP loopback/MariaDB privat: Leader pada 390×844 menautkan milestone W1, menyimpan kurva 50% dan deviasi -50, mencatat realisasi, menelusuri versi sebelum/sesudah; Manager pada 1280×800 menelusuri histori baca-saja dan keyboard Tab, Client mendapat 403 dari API Project history. Kedua viewport bebas overflow. Screenshot diperiksa, bukti privat planning2-history-mobile.png dan planning2-history-desktop.png. Run pertama locator label WBS terlalu ketat; harness diperbaiki dan run final lulus. PASS tambahan fixture MariaDB privat dengan kolom node_id milestone dilepas: kesiapan false, field relasi tersembunyi, milestone tanpa link, kurva dan histori tetap dapat disimpan/dibaca. Harness planning2-runner.php, planning2-seed.php, planning2-qa.py dan planning2-legacy-* disimpan privat.
- Pengecekan baca-saja trial: APP_ENV local, engineering_test pada MariaDB 10.11.10, migrasi `2026_12_19_010000_add_wbs_to_plan_milestones` belum tercatat dan kolom node_id belum tersedia. Permintaan otorisasi penerapan migrasi tunggal setelah backup diajukan, belum dijawab sampai checkpoint. Tidak menjalankan migrasi, reset/seed, perubahan environment, dependency atau lockfile. Kurva/histori tidak memerlukan perubahan skema; fitur link baru menunggu penerapan migrasi trial. Console menyeluruh, konkurensi dua proses, PHP-FPM authenticated dan UAT NOT RUN.
- F6.3 Implemented, F6.7 tetap Implemented dengan kurva/riwayat tersedia; Completed 8/90 overall dan 8/86 aktif, 40 Implemented, 12 Needs Revision, 23 Not Started. Berikutnya F7: audit `OfficialBudget`, `MaterialPlanning`, endpoint `/api/v1/core/materials/{project}` dan UI aktual sebelum menentukan gap. F5.2 area berjenjang masih terbuka. PO/Receipt Deferred/Disabled. Snapshot Share asli belum tersedia.

## F6 Perencanaan terpadu · 19 Desember 2026 · `2026.12.19-planning1`

- Sesi `20261219T005311Z-88314698`, alias `codex-f6`. Endpoint aktif `GET/PUT /api/v1/core/{kind}/{id}/plan` sudah memiliki batch OPE/Project dan hierarki. Perbaikan validasi kode ganda case-insensitive, ejaan kode existing, bentuk list, proteksi tugas menunggu verifikasi dari penghapusan/penonaktifan, serta pembulatan progres satu kali pada akar. UI memakai kemampuan laporan/verifikasi dari server, menyaring keanggotaan aktif, menampilkan PIC, dan menghasilkan kode unik di antara baris aktif editor.
- Bobot manual, saran merata/jumlah tugas/durasi hari kalender tersedia; dasar usulan disimpan pada snapshot revisi dengan bobot final yang dapat diedit. Snapshot lama tanpa mode dibaca sebagai manual. Tidak memerlukan migrasi. Kontrak API diperbarui.
- PASS MariaDB 10.11.10 privat, 44 migrasi, WorkManagementTest 18 tes/558 assertion. Termasuk rollback batch ambigu, mode snapshot, proteksi review, scope Leader lain/Member dan pencabutan keanggotaan, no-self-verification, kontribusi efektif 25% serta regresi pembulatan di level bertingkat. Pint PASS dan kontrak 229 operasi/1.715 referensi PASS.
- PASS build aktif public/build, TypeScript, lint/format 84 file dan 69 cek SSR/helper. Manifest 43 entri lengkap, bundle assets/work-DKMkmJ3C.js, semua aset berhak baca, login dan bundle publik HTTP 200, versi CLI tanpa cache sesuai. Peringatan fontaine opsional.
- PASS Playwright MCP dengan HTTP loopback dan MariaDB privat: Leader pada 390×844 menerapkan usulan jumlah tugas/durasi, menyimpan 25/75 dan mode duration, melaporkan tugas sendiri tanpa aksi verifikasi diri; Manager pada 1280×800 memilih hasil Terima, mengisi catatan, memakai Tab dan memverifikasi, API menunjukkan 25.00%; footer sesuai, kedua viewport bebas overflow. Client ditolak 403 pada Project. Run pertama tertahan karena harness belum memilih hasil review wajib; diperbaiki dan run kedua lulus. Screenshot ditinjau, bukti privat planning-mobile.png dan planning-manager-desktop.png; harness planning-runner.php, planning-seed.php, planning-qa.py. Console menyeluruh, konkurensi dua proses, PHP-FPM authenticated dan trial/UAT NOT RUN.
- F6.4–F6.6, F6.8–F6.9 Implemented, F6.3 Needs Revision karena milestone belum memiliki kaitan WBS, F6.7 histori/variance jadwal core masih perlu tampilan/acceptance. Completed 8/90 overall dan 8/86 aktif. 39 Implemented, 13 Needs Revision, 23 Not Started. Berikutnya gap F6 lalu F7; F5.2 pemilih area juga tetap terbuka. Database trial engineering_test, APP_ENV local, dependency/lockfile dan integrasi Deferred/Disabled dipertahankan. Snapshot Share asli belum tersedia.

## Gangguan blank putih · 19 Desember 2026

- Sesi `20261218T181439Z-7a0ce44d`: blank pada halaman login disebabkan Nginx tidak dapat membaca bundle JavaScript berizin 0600. Semua file `public/build` diberi bit baca; reload browser menunjukkan form login, request bundle 200 dan tanpa console error/warning. Isi bundle dan versi aplikasi `2026.12.19-project-cancel1` tidak berubah.
- Tidak menguji autentikasi maupun route workspace setelah login. Database trial tidak disentuh. Bukti dan keterbatasan ada pada [catatan sesi](sessions/20261218T181439Z-7a0ce44d.md).

## F5 Project Management · 19 Desember 2026 · `2026.12.19-project-cancel1`

- Sesi `20261218T175504Z-b45a6f55`, alias `akun-b`. Manager meninjau pekerjaan, RAB, Budget dan SPP sebelum membatalkan Project. Versi dan hash tinjauan divalidasi, revisi tertunda menahan pembatalan, dan histori menyimpan tinjauan yang digunakan.
- PASS MariaDB privat 23 tes/666 assertion, Playwright tiga peran, build aktif, lint, typecheck, Pint dan kontrak 229 operasi. [Catatan F5](sessions/20261218T175504Z-b45a6f55.md).
- F5.1 dan F5.3–F5.9 Implemented. F5.2 Needs Revision untuk pemilih area berjenjang. Completed 8/90 overall dan 8/86 aktif. Trial dipertahankan. Berikutnya F6.

## F4 OPE dan D42 · 19 Desember 2026 · `2026.12.19-ope-lifecycle1`

- Audit F4 terhadap source existing membuktikan OPE independen, snapshot organisasi, tahapan persetujuan dan penugasan, penomoran, planning, penyelesaian dan BAST terlingkup. Gap yang ditutup meliputi hak Manager yang ditunjuk sebagai PIC, satu permintaan pengembalian per siklus, notifikasi alih tugas untuk Leader sebelumnya dan peringatan target terlewati di daftar internal.
- Target awal ditetapkan PIC melalui tindakan khusus. Perubahan target memakai revisi Manager lalu Client. Keputusan oleh Manager PIC atas usulannya sendiri ditolak. Status pengembalian terpisah dari approval. Permintaan berikutnya tersedia setelah Manager mengembalikan OPE dan Client mengajukannya kembali.
- PASS MariaDB privat 23 tes/635 assertion, termasuk keputusan independen, penghentian duplikasi permintaan, pembatalan tanpa penggunaan ulang nomor, target pada batas tanggal Jakarta, progres sampai selesai tanpa Project baru, kategori lampiran dan BAST privat. PASS Playwright tiga peran pada HTTP loopback, build aktif `public/build`, TypeScript, lint/format 83 file, 69 cek SSR/helper, Pint, kontrak 229 operasi/1.715 referensi dan versi CLI. [Bukti dan batas](sessions/20261218T174319Z-d16e8428.md).
- F4.1–F4.9 Implemented. Completed 8/90 overall dan 8/86 aktif. Acceptance menyeluruh dan trial/PHP-FPM tetap terbuka. Sesi selanjutnya F5 Project Management setelah F5.6.

## F3 Document Numbering dan Budget Code · 19 Desember 2026 · `2026.12.19-numbering1`

- Administrator dapat mensimulasikan definisi yang belum disimpan dan format efektif. Versi disimpan dengan waktu efektif UTC, aktor dan alasan. Seri bulanan mengikuti kalender Jakarta. Panjang digit divalidasi, dan konflik nomor/kapasitas mengembalikan 409 tanpa mengambil urutan.
- Budget Code tersedia pada form Alokasi Budget Project sesuai scope dan izin. Plant berasal dari snapshot Project. D29 memakai kategori dasar, unit dan tahun penuh sebagai identitas seri. Approval membaca register lama untuk melanjutkan nomor, dan revisi mempertahankan kode existing.
- PASS 22 tes/553 assertion MariaDB privat, termasuk dua proses approval Project yang menghasilkan nomor unik dan perubahan status/PIC. Playwright Administrator/Project Leader/Client lulus. Build aktif, TypeScript, lint/format dan SSR/helper, Pint, kontrak 229 operasi/1.715 referensi serta versi CLI lulus. Batas verifikasi dan kendala rollback migration lama pada harness awal tercatat pada [catatan sesi F3](sessions/20261218T172603Z-46147a1a.md).
- F3.1–F3.4 Implemented, F13.4 Testing. Completed 8/90 overall dan 8/86 aktif. Database trial dipertahankan. Sesi berikutnya F4 OPE dan D42.

## F2 Master Data, User dan Permission · 19 Desember 2026 · `2026.12.19-identity1`

- Seed existing memuat empat Plant beserta prefix SJA 1/2/3/5. Default SJA-I (Sepanjang) → OPS—Operational → ENG—Engineering direferensikan pada setting berversi. Perubahan default dan status hierarki memakai lock setting yang sama. Validasi parent menelusuri Plant hingga Departemen dan menahan penonaktifan bagian default.
- API akun dan UI Administrator menampilkan hierarki, memvalidasi create/pindah penempatan Client, dan membersihkan izin langsung lama saat role Client disimpan. Pilihan organisasi nonaktif memblokir draf baru. API opsi tetap bisa dimuat sehingga Client dapat melihat OPE existing miliknya. Project existing yang mempertahankan Departemen pemilik tetap dapat mengubah header dengan snapshot yang tersimpan.
- PASS MariaDB privat 28 tes/633 assertion (OrganizationIdentity, Identity, AccountGovernance, DepartmentMfa dan WorkManagement), build aktif 2.353 modul, TypeScript, lint/format 83 file, 69 cek SSR/helper, Pint, versi CLI dan kontrak 228 operasi/1.715 referensi. Fixture lama kini menggunakan route aktif dan tanggal BAST yang tidak melewati batas hari saat tes. Bukti browser dan batas scope tercatat pada [ringkasan sesi F2](sessions/20261218T170938Z-41066e52.md).
- F2.1–F2.5 Implemented. Completed 8/90 overall dan 8/86 aktif. Database trial, lingkungan local dan lockfile dipertahankan. Langkah berikutnya F3 sesuai prompt handoff.

## Persiapan pergantian akun tim · 19 Desember 2026

- Sesi `20261218T170045Z-6e983bed`, owner codex-handoff. Pengguna meminta tim lain melanjutkan via akun berbeda pada workspace aktif yang sama dan fokus pada implementasi vibe coding terlebih dahulu. [Prompt dan prioritas sesi](SESSION_START_PROMPT.md) diperbarui dengan estimasi 10–12 sesi implementasi serta 4–6 sesi QA/deployment/UAT. Ini estimasi, bukan target waktu baku.
- Sesi coding berikutnya memprioritaskan F2 Master Data, User, Permission; cocokkan source, tes dan dokumen aktif, audit fitur existing sebelum menentukan gap. Setelah itu F3 numbering, F4 OPE, F5 Project, F6 planning, F7 Budget/RAB, F8 SPP, F9 approval, F11 reporting serta gap lintas modul/F1/F10. D39 PO/Receipt tetap Deferred/Disabled.
- Rilis aktif terakhir `2026.12.18-project-revision1`; bukti historis sesi sebelumnya di [catatan revisi Project](sessions/20261218T162354Z-8d5a10d3.md). F5.6 Implemented; roadmap 8/90 Completed overall, 8/86 aktif. Tidak ada perubahan source aplikasi, business decision, data trial, dependency atau versi aplikasi pada sesi persiapan. Tes aplikasi/build/browser NOT RUN untuk perubahan dokumentasi ini.
- Ringkasan terkurasi disimpan dalam checkpoint dan dokumen sesi. Snapshot asli Share/ekspor belum tersedia.

## Revisi mayor Project · 18 Desember 2026 · `2026.12.18-project-revision1`

- Sesi `20261218T162354Z-8d5a10d3`, owner codex-project-revision. F5.6/D34 dan AC33: panel revisi mayor Project membandingkan field sebelum/usulan, menandai konflik nilai aktif, menampilkan pengaju, peninjau, waktu dan alasan. Ringkasan menautkan ke usulan pending. Editor header mengikuti kondisi/izin server dan versi Project; perubahan mayor diajukan untuk keputusan Manager lain.
- Server menyimpan delta header yang berubah dan membaca proposal lama yang menyimpan header lengkap melalui perbandingan dengan snapshot sebelum. Persetujuan memeriksa dua versi dan basis field; koreksi independen tidak tertimpa. Konflik hanya menahan persetujuan, sedangkan pengembalian beralasan tetap tersedia. Notifikasi revision_proposed mencapai Manager peninjau, keputusan mencapai pengaju. API detail menambah ProjectRevision.changes, identitas dan waktu; kontrak diperbarui. Tidak memerlukan migrasi baru.
- PASS runner MariaDB 10.11.10 privat, 44 migrasi, `WorkManagementTest` 15 tes/389 assertion (run akhir). Regresi mencakup usulan legacy, scope/target/tahun budget, koreksi independen, stale version, pengembalian konflik, no-self/role dan scope lintas akun, notifikasi, replay idempoten dan nomor resmi tetap. Pint dan PHP lint PASS.
- PASS gate UI aktif di root: 2.353 modul, lint/format 83 file, TypeScript dan 69 cek SSR/helper; manifest `public/build` 43 entri tersedia, bundle `assets/work-BvSUwwU0.js`, versi CLI dan footer fixture sesuai, konfigurasi tidak tercache. Kontrak aktual 228 operasi/1.715 referensi PASS. Peringatan fontaine opsional.
- PASS Playwright MCP dengan aplikasi asli HTTP loopback, MariaDB privat, empat peran sintetis pada run akhir: Manager mengajukan lewat form aktual di 390×844, melihat before/after dan self-decision tersembunyi; Manager reviewer menerima notifikasi, review desktop 1280×800, keyboard Tab ke alasan, approve dan target/scope aktif melalui GET, mengembalikan fixture konflik di mobile dengan header lama dipertahankan. Leader melihat histori tanpa aksi edit/keputusan dan Client ditolak 403. Kedua viewport bebas overflow; console Manager 0 error/warning, screenshot ditinjau. Percobaan awal locator exact text tidak cocok dengan label gabungan; harness dikoreksi dan seluruh alur berhasil diulang pada build final. Bukti privat `storage/app/private/playwright-mcp/project-revision-proposer-mobile.png`, `project-revision-review-desktop.png`, `project-revision-conflict-mobile.png`; harness `project-revision-runner.php` dan `project-revision-qa.py` di storage privat.
- NOT RUN konkurensi bisnis dua proses, seluruh acceptance F5/F9, trial/PHP-FPM dan seluruh role/keyboard. Database trial tidak diubah atau di-reset, APP_ENV local dipertahankan. F5.6 naik Not Started → Implemented; keseluruhan 8/90 (8,9%) dan scope aktif 8/86 (9,3%) Completed, 9 Implemented dan 49 Not Started. Snapshot Share asli belum tersedia.

## Filter pelaksanaan dan acceptance OPE · 18 Desember 2026 · `2026.12.18-work-filters1`

- Sesi `20261218T155953Z-ebb8ff6a`. Daftar OPE dan Project kini memiliki filter status pelaksanaan independen, dapat digabungkan dengan status persetujuan dan pencarian. Perubahan filter kembali ke halaman pertama, Reset filter mengosongkan seluruh kriteria, dan placeholder sesuai field pencarian server. Memakai query `work_status` pada API existing serta komponen native sesuai design system. Permission dan kontrak bisnis tidak berubah.
- PASS MariaDB 10.11.10 privat: 44 migrasi, `WorkManagementTest` 14 tes/316 assertion. PASS gate UI standar: build aktif `public/build` (2.352 modul), TypeScript, lint/format 82 file, 69 cek SSR/helper. Manifest aktif 43 entri tanpa referensi hilang, bundle `assets/work-BuVLdsXV.js`, PHP lint konfigurasi, versi CLI dan footer fixture sesuai. Kontrak route aktual 228 operasi/1.714 referensi PASS.
- PASS Playwright MCP pada aplikasi asli (HTTP loopback, MariaDB privat, akun sintetis). Client membuat draf pada viewport 390×844, berpindah tab lampiran/informasi, mengajukan; Client lain membuka detail mendapat 404. Manager review/return, Client melihat alasan resmi tanpa catatan internal, resubmit, Manager approve dengan Leader, Leader menetapkan target dan mengajukan revisi. Transport MCP terputus sebelum konfirmasi hasil keputusan Manager dalam run tersebut. Run kedua dengan fixture Manager-approved melalui service existing membuktikan Client menyetujui revisi dengan dialog dan target baru 1 April 2027 aktif melalui GET API.
- PASS Playwright filter pada build source terbaru: Client OPE 390×844, Manager Project 1280×800; filter pelaksanaan tunggal, kombinasi filter menghasilkan empty state, reset, data terlingkup serta response API sesuai; keyboard Tab di OPE, bebas overflow kedua viewport, footer versi dan screenshot diperiksa. Console pada Project 0 error/warning. Percobaan awal locator implicit label tidak cocok; diperbaiki menggunakan role combobox dan tool select MCP. Bukti privat: `storage/app/private/playwright-mcp/ope-filters-mobile.png` dan `project-filters-desktop.png`, harness `ope-qa-runner.php` / `work-filters-runner.php` di storage privat.
- NOT RUN acceptance seluruh workflow dalam satu run, konkurensi bisnis, upload/pemindaian ClamAV nyata, seluruh keyboard/peran dan trial/PHP-FPM. Database trial tidak diubah atau di-reset. F11.3 sebagian tervalidasi; status baseline tetap 8/90 overall dan 8/86 aktif. Snapshot Share asli belum tersedia.

## Browser MCP Playwright dan Chrome DevTools · 18 Desember 2026

- Sesi `20261218T153430Z-60797a63`. Instal kedua paket resmi, Playwright MCP 0.0.88 dan Chrome DevTools MCP 1.17.0, dengan Chrome for Testing 160.0.8195.19 dan cache npm pengguna. Registrasi global Codex 0.179.0 melalui mekanisme resmi, frontend-inspo dan shadcn tersedia. Koneksi nyata via app-server Codex (25 dan 38 tools).
- PASS smoke Engiboard asli dengan MariaDB 10.11.10 terisolasi, server HTTP loopback, fixture Administrator/Client. Login, form, sesi, AX/DOM, route Administrator dan penolakan Client 403, viewport, screenshot, console kosong dan API 200, trace LCP 2.632 dan 3.019 ms (dua run). Retest PASS body response me, keyboard Tab, navigation performance entry dan insight LCPBreakdown; render delay 2.730 ms, satu GET dashboard dibatalkan saat navigasi berikutnya. Ini bukti smoke, bukan full acceptance. Browser test build terisolasi karena bundle aktif memakai origin publik. Rincian/artefak di [Browser Automation](BROWSER-AUTOMATION.md).
- Workflow browser dan dokumen terkait diperbarui. Source bisnis, dependency aplikasi, database trial dan versi 2026.12.18-reviewers1 tetap; tidak ada rilis source aplikasi. Full E2E, keyboard menyeluruh, CRUD bisnis, trial/FPM dan memory leak NOT RUN. Share asli belum tersedia.


## Pemuatan akun Pemeriksa SPP · 18 Desember 2026 · `2026.12.18-reviewers1`

- Sesi `20261218T092708Z-38352550` dilanjutkan atas konfirmasi pemilik. Di /work/configuration, daftar akun hanya diminta saat submenu Pemeriksa SPP dibuka dengan settings.manage dan users.manage. Kesalahan halaman akun dapat dicoba ulang di panel tersebut. Form menunggu seluruh halaman dan mempertahankan pilihan saat panel disembunyikan. API, izin, dependency dan data trial tidak berubah.
- PASS scripts/check-ui.sh setelah koreksi format dua berkas dengan vp fmt. Build aktif public/build, 43 entri manifest tersedia, TypeScript, lint/format 82 file, 69 cek SSR/helper dan uji penolakan halaman kedua. PHP lint serta config:show engineering.application_version sesuai versi rilis, tanpa cache config.
- Chromium 151 lokal, fixture React ReviewerPanel dengan API simulasi, 390 dan 1280 px PASS. Panel nonaktif tanpa request, kegagalan halaman kedua memunculkan alert tanpa aksi edit, coba lagi, pilihan tersimpan, perubahan pilihan saat pindah panel dan kembali, tanpa overflow horizontal. Referensi UI UX Pro Max, Frontend Inspo dan shadcn Alert diperiksa. Memakai komponen feedback lokal.
- NOT RUN login/peran nyata, keyboard, PHP-FPM, simpan trial dan MariaDB. Berikutnya verifikasi alur Administrator setelah login. Share/ekspor asli belum tersedia.

## Tabel master dan penelusuran aset · 18 Desember 2026

- Sesi `20261218T064528Z-04c7c8d3`; versi `2026.12.18-master-table1`. User mengklarifikasi halaman `/work/configuration` sebagai Administrator. Daftar organisasi, jenis OPE dan histori penomoran memakai `StructuredList` dengan tabel desktop, daftar berlabel mobile dan aksi existing; daftar pengguna memakai kolom yang lebih jelas. Tidak mengubah API, hak akses, aturan bisnis atau data trial.
- PASS lint/format, TypeScript, 66 cek React SSR/helper, build aktif 2.352 modul, manifest 43 entri dan konfigurasi versi CLI. HTML login publik memuat entry JS/CSS terbaru; bundle workspace yang diambil lewat Cloudflare identik SHA-256 dengan file lokal. Ini tidak memverifikasi halaman setelah login atau konfigurasi PHP-FPM.
- Baca saja engineering_test: 4 Plant, 1 Divisi, 2 Departemen, 1 konfigurasi nomor, 0 jenis OPE; karena itu daftar jenis OPE tetap empty state. Browser, keyboard, viewport, role aktual dan penyimpanan NOT RUN; tidak mengubah database. Status roadmap tetap.

## Penyajian menu dan validasi bersama · 18 Desember 2026

- Sesi `20261218T063501Z-c69eebdb`; versi `2026.12.18-menu-presentation1`. Referensi daftar e-SPPB diadaptasi untuk menu pengguna: pencarian server, filter status, hasil kosong/loading/error, tambah pengguna eksplisit dan peran checkbox. Konfigurasi memiliki pencarian jenis OPE/nomor serta filter master organisasi; notifikasi menampilkan waktu dan status baca.
- ActionForm/Field bersama memakai `ValidatedForm`/`FormField` agar validasi server dapat ditampilkan pada field dan ringkasan; kode otorisasi, alur, endpoint serta database tidak diubah. OPE/Project telah memiliki daftar responsif; modul detail lain belum diklaim selesai diaudit secara visual.
- PASS lint/format lima file, TypeScript, 60 cek React SSR/helper, build aktif 2.351 modul, versi, manifest dan origin `/up`. Pemeriksaan baca saja `engineering_test` berhasil; database tidak dimutasi.
- `WorkspaceUxTest` dijalankan pada SQLite in-memory tetapi 4 tes ditolak sebelum assertion oleh `EngineeringRefreshDatabase` yang mensyaratkan database khusus. Tidak menjalankan reset pada database trial. Browser, keyboard, akses role dan visual seluruh modul NOT RUN. Status roadmap tidak berubah.

## Submenu dan daftar konfigurasi · 18 Desember 2026

- Sesi `20261218T062612Z-831728eb`, versi `2026.12.18-config-crud1`: submenu konfigurasi pada navigasi workspace, horizontal pada layar kecil; section sesuai permission dan dipulihkan melalui query URL. Jenis OPE dan master organisasi menampilkan daftar dengan aksi tambah/ubah, penomoran menampilkan histori lebih dahulu, serta form hanya tampil saat diminta. Kebijakan lampiran dan pemeriksa menampilkan status/nilai saat ini; Integrasi tetap read-only Deferred/Disabled.
- Form pembatalan dan feedback simpan tersedia, nilai dan pilihan tersimpan dipertahankan. Tidak menambahkan penghapusan yang belum didukung server, endpoint, permission, business logic atau mutasi database.
- PASS lint/format, TypeScript, 52 pemeriksaan SSR/helper termasuk submenu dan izin, build aktif 2.351 modul, konfigurasi versi dan pemeriksaan manifest. Referensi UI UX Pro Max, Frontend Inspo dan shadcn digunakan tanpa dependency baru. Browser, keyboard/viewport/peran aktual dan penyimpanan trial NOT RUN; status roadmap tidak berubah.

## UI/UX konfigurasi · 18 Desember 2026

- Sesi `20261218T061602Z-218744b6`, versi `2026.12.18-config-ux1`: navigasi query `section`, ringkasan kesiapan lampiran/jenis OPE/integrasi, master dengan induk dan kondisi kosong, serta retry pemuatan. Section organisasi dan pemeriksa hanya ditampilkan dengan `users.manage`; pengeditan jenis OPE hanya Administrator tanpa role Client, sesuai pemeriksaan server. Tidak mengubah endpoint, permission atau business logic.
- Form kebijakan diisi dari konfigurasi tersimpan, tanpa nilai awal ketika belum ada kebijakan. Daftar user memuat semua halaman; pilihan pemeriksa lama termasuk akun nonaktif/tidak ditemukan dipertahankan secara eksplisit agar tidak hilang tanpa keputusan operator. Server tetap memeriksa izin `spp.impact.review`, status akun dan versi saat menyimpan.
- PASS lint/format, TypeScript, 47 cek React SSR/helper termasuk nilai form, pagination dan pilihan reviewer, build aktif 2.350 modul, konfigurasi versi dan manifest; origin `/up` diuji. Peringatan build fontaine opsional.
- Browser, keyboard/viewport/peran aktual dan penyimpanan pengaturan trial NOT RUN; tidak ada perubahan database atau kebijakan Admin. Status roadmap tidak diubah.

## Tab lampiran pembuatan OPE · 18 Desember 2026

- Sesi `20261218T060716Z-440ff0d5`, versi `2026.12.18-ope-attachments1`: tab informasi/lampiran, pilihan berkas dan kategori, alasan unggah, preview lokal PDF/gambar dengan dialog, zoom/rotasi gambar. Setelah draf dibuat, file dikirim berurutan memakai versi respons server; proses berhenti pada kegagalan dan menautkan detail agar histori diperiksa sebelum pengulangan. Draf tidak otomatis diajukan.
- Pola dialog dipelajari dari `e-sppb-enterprise/resources/views/attachments/attachment-list.blade.php`; skill UI UX Pro Max, hasil pencarian Frontend Inspo dan contoh shadcn dijadikan referensi. Tidak menambah dependency atau endpoint.
- PASS lint/format, TypeScript, 33 pemeriksaan SSR/helper (termasuk versi berurutan dan berhenti saat gagal), tes backend lampiran/jenis OPE 1 tes/11 assertion SQLite in-memory, build `public/build`, konfigurasi versi dan origin `/up` HTTP 200. Browser, preview PDF/gambar nyata, keyboard dan unggahan trial belum diuji.
- Pemeriksaan baca saja ke `engineering_test`: jenis OPE aktif 0, kebijakan lampiran belum tersedia sehingga server menolak unggahan sampai Admin menetapkan kebijakan. Tidak ada mutasi/reset database, konfigurasi production atau perubahan status roadmap.

## Form pembuatan OPE dan versi footer · 18 Desember 2026

- Sesi `20261218T055513Z-e509384c`: versi aplikasi `2026.12.18-ope-create1`. Form baru menata pekerjaan, waktu/prioritas, kondisi dan langkah berikutnya; memilih jenis aktif menampilkan kategori wajib yang disediakan server. Tanpa jenis aktif draf tetap tersedia; konfigurasi yang belum siap dijelaskan. UI dibatasi pada Client dengan permission `ope.create`; otorisasi dan validasi server tetap berlaku.
- Footer `/work` dan pengaturan memakai `engineering.application_version`; aturan pembaruan versi dicatat di AGENTS. Tidak mengubah kontrak API, logika bisnis, permission, konfigurasi lampiran, atau data trial.
- PASS TypeScript, lint/format 4 file, 21 pemeriksaan SSR (fixture, bukan browser), 14 tes / 316 assertion `WorkManagementTest` SQLite in-memory, build `public/build` (2.348 modul; fontaine opsional), 41 entri manifest tanpa aset hilang, konfigurasi versi CLI, dan origin `/up` HTTP 200. Tidak ada reset/migrasi/seed pada `engineering_test`.
- NOT RUN: browser, keyboard/peran/viewport aktual, submit pada trial dan tes MariaDB. Jenis OPE aktif dan kebijakan lampiran sebelumnya belum dikonfigurasi; Admin perlu mengaturnya sesuai kebijakan organisasi. Progres roadmap tidak diubah.

## Akses langsung dan skema OPE trial · 18 Desember 2026

- Sesi `20261218T054952Z-7ba0732c`: dengan izin sesi baru, koneksi baca saja ke `engineering_test` pada MariaDB 10.11.10 berhasil. Grant langsung mencantumkan `ALL PRIVILEGES` untuk database atau secara global; tidak menampilkan kredensial.
- Migrasi `2026_12_18_100000_add_ope_revision_fields` sudah tercatat; keenam kolom OPE dan kolom kategori dokumen tersedia. Migrasi tidak dijalankan oleh sesi ini; waktu/pelaku penerapan tidak diasumsikan. Origin `/up` HTTP 200.
- Jenis OPE aktif: 0; kebijakan lampiran belum tersimpan. Tidak mengonfigurasi nilai tanpa kebijakan pengguna. Pemeriksaan ini bukan acceptance browser atau pengujian workflow/konkurensi MariaDB; tidak mereset atau mengubah database.

## OPE D42 dan UX detail · 18 Desember 2026

- Sesi `20261218T041908Z-6f9a33eb`: ringkasan status/tanggal/tahap, form Manager sesuai tindakan, histori transisi dari snapshot, loading detail/dokumen, dan hasil unggah per berkas. Pembatalan langsung OPE approved melalui status kerja ditolak server.
- Source mendukung pembatalan Client draft/rejected, permintaan return saat approval, permintaan pembatalan Leader dan keputusan Manager, carry over manual, serta pembaruan ringkas untuk Client. Revisi berurutan Manager–Client menggunakan snapshot event dan pemeriksaan versi; target awal Leader, jenis OPE dan kategori lampiran Admin membutuhkan migrasi `2026_12_18_100000_add_ope_revision_fields` yang belum diterapkan pada trial.
- Klarifikasi pengguna dicatat pada D42/ADR-042. Scope Client dibatasi dan snapshot internal tidak dikirim dalam histori. Tidak mengubah permission seed atau status roadmap.
- PASS 8 tes terarah / 123 assertion dan seluruh `WorkManagementTest` 14 tes / 316 assertion pada SQLite in-memory; lint/format 8 file frontend, TypeScript, Pint, build ke `public/build` (2.347 modul), sintaks migrasi, dan kontrak 228 operasi/1.714 referensi. CSS/JS manifest diperiksa tanpa referensi hilang. Warning `fontaine` bersifat opsional.
- BLOCKED: MariaDB terisolasi gagal startup karena bind Unix socket `Operation not permitted`; tes konkurensi/engine tidak dibuktikan. Migrasi trial, browser, keyboard dan validasi per role NOT RUN. Fitur yang memerlukan migrasi tetap menunjukkan belum tersedia; tidak menjalankan migrate/reset/seed pada trial.

## Shell pengaturan akun · 18 Desember 2026

- `settings/*` menggunakan `SettingsLayout` yang membungkus `WorkShell` sama seperti `/work`. Izin dibaca dari API `me`, diperbarui saat URL pengaturan berubah, dan tautan terbatas tetap tersembunyi sampai izin tersedia. Kegagalan memuat izin memiliki retry; konten pengaturan tetap dapat diakses.
- PASS lint/format 6 file, TypeScript, `npm run build` ke `public/build`, dan pemeriksaan 41 entri manifest tanpa referensi hilang. Warning opsional `fontaine`. Browser/trial, visual lintas peran dan keyboard aktual belum diuji.

## Penyempurnaan UI lintas aplikasi · 18 Desember 2026

- Shell `/work` memiliki identitas, judul dan deskripsi modul; panel bersama dan daftar pekerjaan lebih terstruktur, tab detail bisa digulir pada layar sempit, dan foreground menu aktif tema gelap diperbaiki. Halaman autentikasi serta navigasi pengaturan akun diselaraskan; positive tabindex login dihapus.
- Referensi Frontend Inspo dan contoh sidebar shadcn berhasil dibaca; desain diadaptasi ke komponen dan token lokal. Tidak menambah dependency, mengubah permission atau menjalankan migrasi database.
- PASS pemeriksaan format/lint terarah 8 file, TypeScript, build ke `public/build` (2.346 modul), dan manifest 42 entri tanpa referensi hilang. Build memberi warning opsional `fontaine`.
- Browser/trial, visual lintas peran dan ukuran layar, keyboard nyata dan pembaca layar belum diuji. Perubahan mencakup shell dan komponen bersama; bukan bukti bahwa setiap interaksi di seluruh modul telah diaudit.

## Build ulang aset aktif · 18 Desember 2026

- `npm run build` berhasil langsung ke `public/build`; pemeriksaan manifest menemukan 42 entri tanpa referensi aset/import yang hilang. Hash CSS dan bundle workspace tetap sama dengan build sebelumnya. Warning fallback font `fontaine` bersifat opsional.
- Build menggunakan source yang tersedia; Markdown sebagai pedoman tidak otomatis menghasilkan redesign. Verifikasi browser dan akun trial tidak dilakukan.

## Aturan perubahan langsung di project · 18 Desember 2026

- Atas arahan pengguna, source dan build yang ditujukan untuk aplikasi harus dikerjakan langsung di `/www/wwwroot/project-management`; output Vite aktif berada di `public/build`. Build ke `/tmp` hanya untuk validasi terisolasi yang diminta pengguna atau diwajibkan alat, dan tidak dihitung sebagai penerapan.
- Build Vite aktif sudah dijalankan untuk perubahan UI pada `2026-12-18`; manifest aktif menunjuk bundle baru. HTTP lokal tidak tersedia pada runtime Codex untuk verifikasi server; akun trial tidak dibuka.

## Konsistensi UI workspace dan hasil MCP · 18 Desember 2026

- Sesi `20261218T015211Z-55d45de6` menyelaraskan primitive UI, fokus, ukuran target sentuh, dialog/menu, tabel `.workspace-content`, serta state error/loading/empty pada workspace `/work`, OPE, Project, lampiran, akun dan konfigurasi. Notifikasi tidak lagi menampilkan empty state selama permintaan masih memuat.
- Mengukur pasangan token fokus/destructive terang dan gelap, lalu memperbarui `--ring` dan foreground destructive gelap. Tidak mengubah alur OPE/Project, API, permission, database, dependency, konfigurasi production, atau status roadmap.
- Skill UI UX Pro Max terpasang dan terbaca di path global pengguna. Frontend Inspo `list_sources` berhasil (27 sources); query referensi spesifik tidak mengembalikan snippet. Shadcn memberikan contoh composition; contoh data table butuh TanStack yang tidak ditambahkan. Tool MCP callable pada runtime sesi ini; Codex CLI tetap `enabled / Unsupported` untuk Auth.
- PASS `npm run check` pada 31 file terpilih dan `npm run types:check`. Build validasi awal di `/tmp` tidak memperbarui aset yang disajikan aplikasi; tindak lanjut menemukan manifest aktif lama, lalu `npm run build` berhasil memperbarui `public/build/manifest.json`, CSS, dan bundle workspace. Aset ber-hash lama tetap dipertahankan. Build memberi peringatan non-blocking bahwa optimasi fallback font memerlukan paket opsional `fontaine`.
- Pemeriksaan tautan lokal pada enam Markdown PASS; `SOURCE_MANIFEST.sha256` dibuat ulang oleh helper proyek (699 file source tercakup).
- Tes aplikasi, browser/trial, lintas role, responsive visual, keyboard dan screen reader NOT RUN. Acceptance WCAG 2.2 AA penuh tetap terbuka. Roadmap tetap 8/90 overall dan 8/86 aktif.

## Aktivasi awal UI UX Pro Max dan MCP · 18 Desember 2026 (riwayat sebelum setup operator)

- Pengguna mengotorisasi aktivasi UI UX Pro Max Skill, Frontend Inspo MCP, dan shadcn MCP. Upstream/version/lisensi diverifikasi dan langkah konfigurasi pin disiapkan di [setup Codex](CODEX_MCP_SETUP.md).
- Percobaan sebelum operator menyelesaikan setup: `codex mcp list` masih kosong dan metadata npm gagal DNS. Catatan itu bersejarah dan telah digantikan oleh status terbaru pada entry di atas serta [setup Codex](CODEX_MCP_SETUP.md).

## Audit keseragaman UI · 17 Desember 2026

- Selaraskan warna workspace, ringkasan, welcome, auth, settings, feedback error/status, dan kontrol destruktif dengan token semantic tema terang/gelap. Hilangkan palet status/error lokal dari UI; latar putih QR dan scrim modal tetap dipakai sesuai fungsi.
- Lokalkan label autentikasi, passkey, autentikasi dua faktor, pengaturan keamanan dan kata sandi ke Bahasa Indonesia. Tambahkan panduan konsisten untuk token status dan pemisah `Panel`/`PanelSection` ke `docs/DESIGN_SYSTEM.md`.
- Tidak mengubah pemeriksaan permission menu, API, workflow bisnis, schema/database, dependency, konfigurasi production atau roadmap. PASS `npm run types:check`, `npm run check` pada 29 file UI, dan `npm run build -- --outDir /tmp/engiboard-ui-audit-20261217 --emptyOutDir`; build tidak menulis `public/build`. Ada warning opsional fontaine untuk optimasi fallback font, tetapi build berhasil.
- Tes aplikasi, browser/trial, visual lintas viewport, kontras penuh, dan screen reader tidak dijalankan. Status acceptance aksesibilitas tetap NOT VERIFIED.
- Tindak lanjut view Blade: background pre-paint merujuk token `--background` dengan fallback terang/gelap sebelum CSS siap; locale runtime lokal `id` cocok dengan label UI.

## Pemeriksaan navigasi berbasis permission · 17 Desember 2026

- Shell `/work` yang aktif sudah menyaring tautan OPE, Project, Pengguna, dan Konfigurasi dari permission API, bukan pengecualian role Administrator. Ringkasan dan Notifikasi tersedia bagi semua akun workspace; data tetap terlingkup.
- Manifest aktif menunjuk bundle `assets/work-nvik5ge1.js` dan berkas tersebut memuat pemeriksaan permission yang sama. Tidak ada perubahan aplikasi/rebuild yang diperlukan. Akses URL langsung tanpa permission tetap ditolak server.
- Tidak menjalankan tes/browser atau mengakses database. API, role/permission, roadmap dan source aplikasi tidak berubah.

## Keputusan lifecycle OPE D42 · 17 Desember 2026

- Catat aturan pembatalan Client (Draft/Rejected), permintaan return selama approval, pembatalan pasca-delegasi oleh Leader dengan keputusan Manager, evaluasi akhir tahun/carry over manual, revisi setelah approval oleh Leader dengan persetujuan Manager dan Client, histori/progres terlingkup untuk Client, lampiran wajib yang dikonfigurasi Admin, serta target tanpa SLA prioritas. Rujukan aktif: [D42](DECISIONS.md) dan [ADR-042](decisions/ADR-042-ope-lifecycle-controls.md).
- Implementasi parsial: histori Client menyembunyikan alasan review internal (termasuk `decision_reason` di data ringkasan); API/UI progres Client menampilkan status, progres verifikasi dan milestone tanpa task/kriteria. Dua tes terarah PASS (2 tes/39 assertion); frontend format/lint, TypeScript, build, PHP lint, dan kontrak API 228 operasi/1.714 referensi PASS. Pembatalan, revisi, target dan lampiran wajib masih belum diimplementasikan.
- Urutan approval revisi, daftar/administrasi jenis OPE, serta penetap dan visibilitas target Engineering masih menunggu klarifikasi; lihat ADR-042. Tidak ada migrasi database trial/production atau perubahan status roadmap.

## Label editor OPE · 17 Desember 2026

- Ubah label aksi editor dari “Ubah header” menjadi “Ubah permintaan”. Aksi tetap tersedia bagi Client pemilik saat status Draft/Perlu Perbaikan; alur approval dan API tidak berubah.
- Pembatalan yang dapat diminta Client belum diimplementasikan; aturan aktor dan status menunggu keputusan pengguna.

## Penyempurnaan menu OPE · 17 Desember 2026

- Perjelas daftar, form, detail dan navigasi OPE; panel kini memiliki header/pemisah yang konsisten dan isi detail terbagi menjadi identitas, organisasi, uraian kebutuhan, tindakan, tim, serta histori.
- Histori status menampilkan label peristiwa, versi, waktu Jakarta, pelaku dan alasan. Histori dokumen menampilkan pengunggah/waktu/alasan, kategori, versi terkini atau digantikan, relasi penggantian, retensi, ukuran/MIME, versi kebijakan dan SHA-256. API hanya menambahkan metadata pelaku/alasan yang berasal dari data/audit existing; permission, workflow, database dan roadmap tidak berubah.
- Validasi lokal: format/lint frontend terarah, TypeScript, sintaks PHP dan build Vite PASS. Tidak menjalankan tes aplikasi atau browser/trial; tampilan dan interaksi browser lintas peran masih memerlukan pemeriksaan pengguna.

## Penyempurnaan UX workspace · 17 Desember 2026

- Rapikan navigasi `/work` untuk layar sempit dan desktop dengan penanda aktif yang memakai token sidebar; lengkapi metadata kartu OPE/Project agar konsisten dengan tabel desktop; lokalkan tanggal daftar dan tugas ke format Indonesia; tombol pagination memakai status disabled native.
- Tidak mengubah API, permission, workflow bisnis, database, dependency, atau status roadmap. Validasi lokal: format/lint pada 4 file UI dan TypeScript PASS; build produksi Vite PASS. Uji browser, visual, aksesibilitas menyeluruh, dan trial tidak dijalankan sesuai batas validasi yang dipilih pengguna.
- Pemeriksaan repo-wide `vp check` menemukan baseline format pada 159 file di luar cakupan; tidak menjalankan formatter massal. Pemeriksaan terarah untuk 4 file UI lulus.

## Audit dokumentasi UI/UX · 17 Desember 2026

- Perbarui `docs/DESIGN_SYSTEM.md` sebagai sumber kebenaran UI/UX: stack aktual, token yang diterapkan vs rekomendasi, shell `/work`, pola UX operasional, WCAG 2.2 AA sebagai target, kompatibilitas tiga referensi, dan workflow agent.
- Arahkan AGENTS.md, root SKILL.md, README, dan skill React ke pedoman aktif. Tandai dokumen ux1/ADR lama sebagai historis serta koreksi route aktif yang sudah dihapus.
- Verifikasi read-only: source/manifest/lockfile, CSS, route, komponen dan package versions; `codex mcp list` menunjukkan no MCP configured. Tidak ada instalasi atau aktivasi.
- Dokumentasi saja. Tidak mengubah source aplikasi, dependency/lockfile, konfigurasi MCP, DB, permission, roadmap atau status implementasi. Tes aplikasi NOT RUN. Pemeriksaan link lokal/diff terdokumentasi saat sesi ditutup; acceptance browser dan WCAG tetap terbuka.
- Pemeriksaan akhir: 14 Markdown yang disentuh, semua link lokal resolve; route lama hanya disebut sebagai sejarah. `.git` tidak tersedia, maka `git diff` tidak dapat dijalankan. Referensi upstream diperiksa tanpa menginstal paket atau mengaktifkan MCP.

## Cleanup repositori · 17 Desember 2026

- Hapus 18 berkas obsolete dan enam entri paket npm. Pisahkan modul Ringkasan dan Notifikasi dari halaman `/work` dan gunakan satu daftar label histori. Konsolidasikan filter dokumen OPE/Project. Route API identik dengan baseline. [Audit dan hasil verifikasi](REPOSITORY_CLEANUP.md).
- PASS build browser/SSR, TypeScript, pemeriksaan frontend terarah, 14 fixture SSR, 71 tes/525 assertion SQLite in-memory, 15 tes Python, sintaks PHP, Pint controller dan kontrak API. Full SQLite dan repo-wide Pint masih menyisakan hasil baseline. PHPStan turun tiga diagnostik.
- MariaDB privat, Chromium, audit registry dan instalasi npm bersih belum dapat dituntaskan dari sandbox. Penerapan trial dan acceptance bisnis masih terbuka.

## Penghapusan workspace web lama · 17 Desember 2026

- `/engineering` dan subroute sekarang merespons 404. `/dashboard` tetap mengantar pengguna ke `/work`. Controller, tautan navigasi, alias halaman dan komponen frontend khusus workspace lama dihapus. Build aktif hanya mendaftarkan `engineering/work` sebagai halaman workspace.
- PASS build produksi, TypeScript, lint/format, 14 pemeriksaan SSR fixture, 9 tes/203 assertion SQLite in-memory, dan kontrak 227 operasi/1.711 referensi. Pengujian awal yang memilih suite MariaDB legacy dibatasi oleh guard fixture. Tidak ada perubahan data trial, skema, endpoint API, atau otorisasi API. Browser publik belum diperiksa.

## Daftar pekerjaan responsif · 17 Desember 2026

- Daftar OPE/Project memakai kartu di layar sempit dan tabel lima kolom dengan informasi terkelompok di desktop. Pencarian memberi jeda sebelum request dan mengabaikan respons yang sudah kedaluwarsa. API, filter server, izin dan skema tetap sama.
- PASS build produksi, TypeScript, lint/format dan 37 pemeriksaan URL/SSR fixture, termasuk struktur kartu/tabel, tautan detail, empty state, dan aksi buat draf. Chromium gagal pada startup sandbox. Acceptance browser trial per peran belum dijalankan.

## Tampilan workspace OPE dan Project · 17 Desember 2026

- `/work` menggunakan satu layout dengan navigasi sesuai peran, menu akun, dan akses keyboard. Ringkasan menautkan daftar dan tugas. Daftar, header detail, dan form bersama memakai hierarki visual yang konsisten.
- PASS build produksi Vite, TypeScript, lint/format, dan 28 pemeriksaan URL/React SSR fixture yang sudah ada. Browser acceptance masih terbuka karena Chromium gagal mulai dalam sandbox dan trial publik tidak terjangkau dari sesi Codex. Tidak ada perubahan API, otorisasi, migrasi atau data trial.

## Origin trial port 20283 · 17 Desember 2026

- Setelah Cloudflare menampilkan 502, pengguna menetapkan port origin 20283. Launcher trial dari root dan panduan Cloudflare/SSH memakai `127.0.0.1:20283`. Sintaks Bash lulus. Percobaan bind loopback dari Codex ditolak. Startup origin dan perubahan tujuan tunnel dilakukan di lingkungan aaPanel/Cloudflare. [Panduan trial](DEV_TRIAL_SETUP.md)

## Instalasi awal trial · 17 Desember 2026

- Operator melaporkan database utama `engineering_test` pada MariaDB 10.11.10 dengan 0 tabel dan tanpa akun sebelum instalasi. Operator menjalankan installer aaPanel dan melaporkan keluaran “Inisialisasi selesai”. Installer menyelesaikan migrasi, seed organisasi/peran, dan pembuatan Administrator awal sesuai prosedur.
- Bukti ini berasal dari terminal operator. Login pada domain trial, konfigurasi Admin, QA per peran, dan ClamAV melalui origin belum diperiksa. PO/Receipt tetap Deferred/Disabled. Tidak menyimpan kredensial. [Panduan](INITIAL_INSTALL.md)

## Pemeriksaan database trial · 17 Desember 2026

- Laporan operator terbaru untuk WorkManagementTest menunjukkan PASS 6 tes/188 assertion pada MariaDB privat. Seluruh migration fresh hingga retensi dan pemeriksaan kolom wajib juga lulus. Rollback suite penuh dan konkurensi belum dibuktikan oleh run terarah.
- Pengguna meminta melanjutkan dengan MariaDB utama `engineering_test`. Koneksi baca saja dari Codex gagal dengan kode 2002. Ditambahkan opsi installer `--check` untuk membaca identitas target, jumlah tabel dan keberadaan akun dari terminal aaPanel. Pemeriksaan di Codex tidak mencapai database. Migration, seed dan pembersihan utama belum dilakukan.
- Runner TXT membuka keluaran dalam mode append agar proses migrasi, tes dan ringkasan tidak saling menimpa. Sintaks PHP kedua perubahan lulus. Langkah operator dijelaskan dalam [panduan instalasi](INITIAL_INSTALL.md).

## Diagnosis acceptance MariaDB dari aaPanel

- Laporan operator berikutnya masih mencakup 209 tes (30 error, 73 failure). Perbaiki rollback migration 120000 dengan memisahkan indeks review dari indeks foreign key closeout_id. Runner `--report` tanpa opsi kini memilih WorkManagementTest. Sintaks PHP dan pembuatan laporan pada gagal startup lulus. Pengujian ulang rollback MariaDB masih terbuka.
- Runner menerima `--report` sebagai argumen pertama, menyimpan stdout/stderr pada TXT di direktori sementara privat, dan menampilkan lokasi beserta kode keluar. Sintaks dan jalur gagal awal terverifikasi dengan lokasi binary yang sengaja tidak tersedia.
- [Laporan hasil dalam TXT](qa/2026-12-16-work-management-mariadb.txt).
- Perintah operator terpecah setelah `tests/Feature/`. PHPUnit pada MariaDB privat menyelesaikan run 201 tes/1.550 assertion dengan 24 error dan 77 failure. Keluaran yang diterima menunjukkan kolom `attachment_policy_version` hilang pada fixture WorkManagement dan perbedaan ekspektasi akses pada tes legacy. Hasil suite belum memenuhi acceptance target.
- Migration retensi tersedia di source. Runner menampilkan migrasi database privat sebagai tahap terpisah dan memeriksa kolom retensi, tanda tangan, dan review tindak lanjut sebelum suite. Fixture WorkManagement juga memeriksa kolom seusai refresh. Penyebab kolom hilang pada run operator belum terkonfirmasi. Tes terarah berikutnya tercatat di [panduan MariaDB](MARIADB_ACCEPTANCE.md).
- PASS sintaks PHP pada runner dan fixture serta 6 tes/188 assertion SQLite setelah penambahan pemeriksaan schema. Runner MariaDB terbaru dari Codex kembali BLOCKED pada bind socket. Tidak menjalankan migrasi atau perubahan terhadap database trial utama.

## Kelanjutan langkah 1 · Tanda tangan Project BAST dan retensi

- Project BAST mendukung unggah PDF bertanda tangan kedua pihak dan tanda tangan elektronik internal Manager atas PDF yang sudah ditandatangani Client eksternal. Metode terikat pada versi BAST. Bukti internal menyimpan persetujuan, identitas, waktu dan hash. EA tetap memeriksa tanda tangan Client sebelum arsip. OPE mengikuti scope D40.
- Upload menyimpan versi kebijakan dan tanggal retensi minimum. Perubahan kebijakan berlaku untuk unggahan berikutnya. Arsip Project BAST minimal sepuluh tahun sejak pengarsipan. Tidak ada penghapusan otomatis.
- PASS 6 tes API/188 assertion SQLite in-memory, Pint, lint/format frontend, TypeScript, build dan OpenAPI 227 operasi/1.711 referensi. Konkurensi MariaDB, browser aaPanel, PHP-FPM dan ClamAV asli belum diverifikasi. Trial tetap di luar eksekusi. [Status saat ini](VIBE_IMPLEMENTATION.md).

## Kelanjutan langkah 1 · Tindak lanjut D24

- Project closed menerima unggahan bukti dari PIC pengecualian atau Manager berwenang. Perbaikan minor yang disetujui dapat diajukan PIC dan diverifikasi Leader berbeda. Kewajiban administratif mempunyai pengajuan penyelesaian, keputusan terpisah, versi dan audit.
- Keputusan penutupan memerlukan kata sandi Manager. Rilis dan arsip BAST menggunakan hash PDF yang ditinjau. Penutupan memeriksa ulang integritas arsip, basis teknis dan temuan yang dicakup BAST.
- PASS 6 tes/171 assertion SQLite in-memory, termasuk penolakan hash yang berbeda serta verifikasi tindak lanjut oleh aktor lain. PASS Pint pada tujuh berkas PHP dan pemeriksaan 227 operasi OpenAPI/1.711 referensi. Hasil frontend dan batas pemeriksaan pada [catatan implementasi](VIBE_IMPLEMENTATION.md).
- Bind socket privat tetap BLOCKED pada pemeriksaan ulang. Browser aaPanel, FPM dan ClamAV asli belum diuji. Tidak menjalankan migrasi atau mengubah `engineering_test`. Roadmap Completed tetap 8/90 overall dan 8/86 aktif. Sesi tetap aktif untuk langkah 1 dan snapshot asli belum tersedia.

## Implementasi langkah 1 · 16 Desember 2026

- Sesi `20261216T065300Z-e63e7db4`, pemilik `codex-vibe`. Source `2026.12.16-work` mencakup workspace dan API core, pemisahan OPE dan Project, organisasi, akses, penomoran, rencana hierarkis, Budget/RAB/SPP, dokumen privat, UAT eksternal, BAST PDF dan closeout. Kontrak dan panduan aaPanel tersedia. [Status dan batas implementasi](VIBE_IMPLEMENTATION.md) · [Instalasi awal](INITIAL_INSTALL.md).
- PASS 6 tes API/151 assertion pada fixture SQLite `:memory:`. PASS lint/format frontend 10 berkas, TypeScript, build, sintaks 42 PHP dan perbandingan kontrak 226 operasi/1.711 referensi lokal. MariaDB privat BLOCKED pada bind socket. Browser/FPM/ClamAV asli, konkurensi, full suite legacy dan eksekusi installer pada trial NOT RUN.
- Data `engineering_test`, environment, lockfile, referensi `specification/` dan private storage dipertahankan. Roadmap Completed tetap 8/90 overall dan 8/86 aktif. Langkah 2 pembersihan oleh pengguna dan langkah 3 instalasi setelahnya tetap terpisah. Status penerimaan runtime masih terbuka.
- Sesi masih aktif untuk kelanjutan. Snapshot asli Share/ekspor belum tersedia dari terminal. Ringkasan checkpoint tidak memuat transkrip lengkap.

## Pelaksanaan perbaikan audit Markdown · 16 Desember 2026

- Sesi `20261216T060020Z-7b4e96b7`, owner `codex-doc-audit`. Seluruh 32 ID audit/mitigasi telah diverifikasi terhadap berkas aktual dan D31–D41/ADR-041: 21 selesai dokumentasi, 5 tidak memerlukan koreksi, 6 terbuka dengan mitigasi selesai. [Register](MARKDOWN_AUDIT_REGISTER.md), [QA](MARKDOWN_AUDIT_QA.md), [overlay baseline](SPECIFICATION_OVERLAY.md), [detail usulan A1–A5](design/AUDIT_DESIGN_BACKLOG.md).
- Memisahkan schema target/legacy; memperjelas Project draft/submit/approve/assign/header/numbering, Actual PO vs ketersediaan integrasi; inventaris API 110 baris asal +14 proposed dengan lifecycle terpisah. Sinkronkan entrypoint AI, modul, acceptance/manual, source gap, label roadmap v1/rilis/validasi historis. Satu anchor AC30 lama diperbaiki. Tidak menulis ulang specification atau kontrak implemented.
- H1 runtime ditunda: spec/permissions.json ternyata dikonsumsi EngineeringRolesSeeder dan AccountRoles, sehingga JSON/grant dipertahankan dan overlay target terpisah disusun. Masih perlu tugas implementasi berizin untuk menghapus akses Client Project/UAT/BAST legacy. A1 istilah Budget Code dan A2 default lampiran masih perlu jawaban; A3 revisi RAB/SPP, A4 gate integrasi, A5 history numbering sudah mempunyai usulan detail, tetapi mapping/PIC/SLA/default/bukti memerlukan review. Tidak meminta pengesahan ulang prinsip final.
- PASS cakupan 32 ID, parse CSV 124/8 kolom serta JSON seed yang tidak berubah, scope/precedence review, integritas 615 berkas terlindungi, hitungan roadmap dan tautan lokal (cakupan/hasil final pada QA). Roadmap tetap Completed 8/90 overall (8,9%), 8/86 aktif (9,3%). Manifest melalui helper proyek; bukan tes acceptance aplikasi.
- Backend/frontend/build/browser/database/integrasi NOT RUN; tidak mengakses/reset engineering_test atau mengubah aplikasi, authorization runtime, migration/seed, akun, environment, dependency/lockfile. Snapshot Share/ekspor asli tidak tersedia dari terminal; checkpoint hanya ringkasan terkurasi. Finish memakai snapshot-unavailable secara jujur, bukan mengklaim transkrip penuh.

> Current scope/progress is governed by the 16 Dec 2026 [roadmap v2](ROADMAP_BASELINE.md), not the dated historical progress entries below.


## Rencana mitigasi audit Markdown · 16 Desember 2026

- Sesi `20261216T050114Z-4e69c77a`, owner `codex-review-mitigation`. Pengguna meminta file TXT mitigasi/instruksi seluruh temuan laporan Claude.
- Membuat [rencana tindakan](markdown-review-mitigation-plan.txt), mencakup C1–C4, H1–H8, M1–M8, L1–L5 dan A1–A7: prioritas, tindakan, kriteria penutupan, verifikasi, backlog keputusan dan batas implementasi. Temuan harus divalidasi terhadap berkas aktual; rencana bukan bukti perbaikan telah diterapkan.
- Specification asli tetap dipertahankan; mitigasi baseline melalui overlay/entrypoint aktif. Katalog API ditinjau per baris, angka progres lama tetap historis, dan perubahan permission desain tidak diklaim mengubah runtime.
- PASS pemeriksaan UTF-8 dan cakupan 32 ID dengan instruksi/disposisi. Tes backend/frontend/browser/database NOT RUN karena hanya menyusun rencana. Tidak ada perubahan aplikasi/API/UI/schema/data/environment/dependency/lockfile atau koreksi temuan audit yang dijalankan. Roadmap tetap 8/90 overall dan 8/86 aktif.
- Berikutnya: verifikasi dan jalankan rencana per tahap sesuai lingkup tugas lanjutan. Snapshot Share/ekspor asli tidak tersedia dari terminal; catatan ini ringkasan terkurasi, bukan transkrip penuh.

## Klarifikasi organisasi dan BAST OPE · 16 Desember 2026

- Pengguna mengonfirmasi Sepanjang adalah SJA-I; default Engineering menggunakan SJA-I → Operational → Engineering dan tidak membuat Plant duplikat. Konfigurasi sumber/master tetap perlu implementasi.
- Untuk BAST OPE, user Engineering yang berwenang dapat melihat dan mengunggah dokumen. Tanda tangan, penerimaan, persetujuan dan akses Client dikesampingkan dari scope saat ini.
- F2.5 berubah dari Blocked menjadi Not Started karena keputusan mapping telah tersedia, sementara implementasi konfigurasi belum ada. Jumlah total/progres roadmap tidak berubah; status kini 8 Completed, 8 Implemented, 2 Testing, 18 Needs Revision, 50 Not Started, 0 Blocked, 4 Deferred.
- Dokumentasi saja; tidak ada source, data atau database diubah dan tes tidak dijalankan.

## Baseline roadmap v2 — scope final 16 Desember 2026

- Jawaban final D31–D41/ADR-041 telah direkonsiliasi dengan source aktif, bukti test terdahulu, dan roadmap v2. Baseline lama 27/44 dipertahankan sebagai sejarah saja dan tidak dipakai sebagai progres sekarang.
- Baseline memuat 90 task: Completed 8 (8,9%) overall; scope aktif 8/86 (9,3%). Status lain: Implemented 8, Testing 2, Needs Revision 18, Not Started 50, Blocked 0, Deferred 4, Cancelled 0. PO/Receipt Deferred ikut denominator overall dan dikeluarkan dari scope aktif.
- Source read-only: legacy Request/Project masih memiliki hubungan dan akses yang tidak sesuai OPE/Project baru; Plant/Divisi/Departemen hierarki, numbering, approval target, hierarki bobot, RAB material terpisah, SPP eksternal dan disabled gate PO/Receipt belum sepenuhnya tersedia. Lihat bukti dan item pada [baseline](ROADMAP_BASELINE.md).
- Tidak ada source runtime, API, UI, schema, database, environment, dependency atau lockfile yang diubah. Tidak ada test yang dijalankan pada sesi ini. Laporan terdahulu mencatat 203 test/3.210 assertion PASS, tetapi hasil itu historis, tidak dijalankan ulang dan bukan bukti acceptance scope baru.
- Hal yang dikesampingkan/masih perlu keputusan: aturan tanda tangan, penerimaan dan persetujuan BAST OPE. Akses lihat/unggah Engineering sudah ditetapkan. Rekomendasi ukuran lampiran bukan batas resmi; NB/ENG/B1ENG masih mengikuti catatan D29.


## Batas riwayat roadmap v1 (44 kelompok)

Entri implementasi bertanggal di bawah mempertahankan angka progres dan tes pada rilisnya. Angka 18/44 sampai 30/44 bukan progres scope D41; hasil PASS lama bukan acceptance sesi dokumentasi ini. Progres terkini mengikuti [roadmap v2](ROADMAP_BASELINE.md).

## OPE Client dan Project internal Engineering · 15 Desember 2026

- D30–D32/ADR-039/ADR-040: Project dimiliki Departemen Engineering, default PT Santos Jaya Abadi Sepanjang Plant → Operational → Engineering. Client dapat memiliki akun terbatas untuk OPE miliknya; OPE berbeda dari Project dan Manager mendelegasikan langsung ke Project Leader tanpa approval EA.
- Dokumen desain telah dipisah: master organisasi Plant → Divisi → Departemen; OPE dengan lampiran dan snapshot profil; Project dengan header dan enam tab, alokasi budget melalui Budget Generator, WBS/tugas/milestone dalam rencana terpadu, RAB sebagai estimasi, serta SPP/PO/receipt terhubung. Status akses Project untuk Client tetap deny.
- Pemetaan OPE ke Project, status return/reject, format nomor final OPE/Project, formula pembobotan proporsional, serta sebagian aturan generator masih terbuka. Plant Sepanjang belum memiliki kode/prefix/alamat dan tidak disamakan dengan SJA-SPJ.
- Source masih memakai Client Request dan belum menyediakan OPE/master hirarki/tab Project target; permission, API/UI/schema/migrasi dan acceptance belum diubah. Dokumentasi saja; tes otomatis NOT RUN. Roadmap 27/44 adalah hitungan sebelum revisi scope dan harus direbaselined.

## Konvensi Budget Code anggaran · 15 Desember 2026

- D29/ADR-038 mencatat mapping kategori Budget Code untuk SJA 1/2/5 (digit unit 1/2/4), format dan sequence; modul SPP membedakan kode kelompok anggaran dari kode RAB item.
- Validasi istilah NB/ENG/B1ENG dengan pihak Finance tetap terbuka. Tidak ada role/posting Finance; master/validator kode belum diimplementasikan.
- Dokumentasi saja, tanpa perubahan source, API, UI, schema, database, environment, dependency atau lockfile. Tes otomatis NOT RUN; roadmap count tetap.

## Catatan historis D28 · organisasi dan Client Request · 15 Desember 2026 (digantikan D31 untuk alur permintaan)

- D28 direvisi: data master Plant mencakup Kode Plant, Budget prefix, Nama Plant dan Alamat. Pemetaan prefix: SJA-SPJ / SJA 1, SJA-KRW / SJA 2, SJA-SKD / SJA 3, SJA-SMG / SJA 5. Admin mengelola master berjenjang; OPS/ENG hanya ditetapkan pada SJA-SPJ. Request menampilkan organisasi dari profil/snapshot.
- Form/list/view/edit Request menghapus Ruang Lingkup; scope survei/proyek tetap. Nomor Request menjadi kode sementara otomatis, tanggal otomatis/read-only pada edit. Snapshot organisasi menjaga asal historis saat profil berubah.
- Pemeriksaan source: saat ini master hanya Departemen, akun dan request menyimpan department datar, scope Request wajib pada validator, dan UI belum memenuhi daftar kolom baru. Ini belum diimplementasikan.
- Dokumentasi/keputusan saja. Source, schema, API/UI, database trial, environment, dependency dan lockfile tidak diubah. Tes otomatis NOT RUN; roadmap progress tidak naik.

## Penanggung jawab tugas Leader/Member · 15 Desember 2026

- D27 mencatat pilihan penanggung jawab tugas: Project Leader proyek (termasuk diri sendiri), Leader lain dengan akses proyek, atau Member proyek. Assignment tetap terlingkup pada proyek (D22); Leader tidak dapat memverifikasi progres sendiri.
- Source UI/API saat ini hanya menyediakan/menerima Member aktif proyek. Perluasan pilihan perlu menyelaraskan otorisasi, pencatatan progres, antrean tugas, reviewer independen dan acceptance; belum diimplementasikan.
- MD modul M03, manual Perencanaan/Leader, roadmap P3 dan changelog diperbarui. Tidak mengubah source/API/UI/database/environment/dependency/lockfile; tes otomatis NOT RUN. Progress roadmap count tidak naik.

## Analisis pemangkasan birokrasi approval · 15 Desember 2026

- MD menyatakan target alur satu review bersama: buang jeda/putaran pemeriksaan yang mengulang, bukan akuntabilitas. Analyst tetap merekomendasikan RAB/menyiapkan PO dan Manager tetap memberi keputusan formal pada versi yang sama; approval/handoff SPP tetap dua catatan.
- Hilangkan tahap tunggu wajib Analyst/EA/FA pada closing sesuai D24; perbaikan workflow tidak menghapus blocker fisik, SPP/PO/retur, ledger, aset atau tanda tangan BAST. Request Client, kontrol no-self-approval, cap/snapshot, bukti/audit dan verifikasi independen juga tetap.
- Source RAB saat ini masih mewajibkan transisi rekomendasi Analyst kemudian keputusan Manager. Penyelesaian pada rapat yang sama adalah penyederhanaan cara kerja; UI/state/API belum diubah. Source aplikasi/database/environment/dependency/lockfile tidak diubah.
- Dokumen workflow, modul budget/BAST, manual alur dan strategi E2E diperbarui. Tes otomatis NOT RUN (dokumentasi saja); teks/tautan diperiksa. Tidak mengubah hitungan progress roadmap.

## Klarifikasi form rencana terpadu · 15 Desember 2026

- Pengguna mengklarifikasi bahwa WBS, Tugas, dan Milestone perlu dimasukkan tanpa mengulangi pengisian form/konteks proyek. D26 mencatat satu form, dukungan banyak baris dan referensi WBS dalam pengiriman yang sama, dengan penyimpanan atomik.
- Source saat ini hanya satu area/tab, tetapi editor dan endpoint create masih terpisah; belum memenuhi kebutuhan form terpadu. Roadmap P3 menandai pekerjaan UI/API/otorisasi lintas izin/atomic batch dan acceptance sebagai belum selesai. Record WBS/Tugas/Milestone tetap berbeda.
- Dokumentasi/keputusan saja; source UI/API/schema/database/environment/dependency/lockfile tidak diubah. Tes otomatis NOT RUN. Roadmap progress count tidak dinaikkan.

## Penyatuan area Perencanaan proyek · 15 Desember 2026

- WBS, Tugas, Milestone, dan baseline jadwal dijelaskan sebagai satu area Perencanaan pada detail proyek dengan urutan kerja WBS → Tugas → Milestone → baseline. Tinjauan source mengonfirmasi UI saat ini sudah menempatkan ketiganya dalam komponen/bagian yang sama dengan navigasi tab internal.
- Record tetap terpisah untuk mempertahankan fungsi struktur lingkup, progres/dependensi, dan kriteria penerimaan. Dokumentasi modul M03, K09/K12, dan manual Leader diperbarui.
- Dokumentasi saja. Source UI/API/schema/database/environment/dependency/lockfile tidak berubah. Tes otomatis NOT RUN; pemeriksaan source dan tautan dokumen terkait dilakukan. Progres roadmap tidak berubah.

## Penyederhanaan panduan approval Engineering · 15 Desember 2026

- Dokumentasi approval diselaraskan dan diringkas untuk cara kerja rapat bersama Engineering. Business Workflow kini konsisten dengan kebijakan aktif Manager approval RAB/SPP/PO; modul dan manual peran/alur menjelaskan persiapan satu kali, rekomendasi Analyst, keputusan Manager pada versi yang sama, serta koreksi dengan PIC/tenggat.
- Tidak mengubah D12/D15, self-approval guard, bukti/hash/history, atau pemisahan approval isi SPP dengan handoff Procurement. Tidak menambah approval formal dan tidak menulis ulang specification. Notulen/rapat dalam dokumen adalah prosedur kerja, bukan fitur aplikasi yang telah tersedia.
- Source/API/UI/schema/database/environment/dependency/lockfile tidak diubah. Tes otomatis backend/frontend/browser NOT RUN karena dokumentasi saja. Pemeriksaan konsistensi teks dan tautan lokal dilakukan; roadmap/implementasi fitur tidak berubah.

## Konvensi Kode Budget pada SPP · 15 Desember 2026

- Sesi `20261215T031116Z-fc5e149e`, owner codex-spp-docs. Pengguna menetapkan kode RAB internal (RAB-001 dst.) dipakai sebagai Kode Budget per item SPP.
- Kebijakan didokumentasikan pada DECISIONS D25, modul SPP, ADR-009/010/034, BUSINESS_WORKFLOW dan rencana Packing ICA: kode item SPP merujuk item RAB serta kelompok pagu agregat approved; item tanpa harga tidak menambah pagu/rollup; tanggal simulasi dipisah dari tanggal dokumen aktual. Tiga kode agregat dan 33 kode item Packing ICA dijelaskan tanpa menulis ulang specification asli.
- Status implementasi ditandai terbuka dan tidak diklaim tersedia. Source SPP saat ini masih budget_line_id dan membutuhkan pemetaan API/UI/schema serta acceptance. Tidak ada source runtime, API, schema, database, environment, dependency atau lockfile yang diubah. Roadmap tetap 30/44.
- Pemeriksaan manual konsistensi teks/tautan lokal akan dicatat setelah edit; tes backend/frontend/browser NOT RUN karena dokumentasi saja. Manifest diperbarui checkpoint/finish. Snapshot Share/ekspor asli belum tersedia; ringkasan bukan transkrip penuh.

## Migrasi approval RAB trial · 15 Desember 2026

- Sesi `20261215T025546Z-3502032f`, owner codex-rab-migrate. Pengguna secara eksplisit meminta menerapkan migrasi approval RAB ke trial engineering_test. Baca runbook DEV_TRIAL_SETUP dan ADR-031; backup didahulukan.
- PASS guard koneksi baca-saja: DB engineering_test, MariaDB 10.11.10, migrasi 2026_12_14_180000_add_engineering_budget_approval belum ada. Backup konsisten dibuat sebelum perubahan di storage/app/private/trial-db-backups, file mode 0600, 155711 byte, SHA-256 dicatat di private checkpoint. Kredensial tidak dicetak.
- Migrasi tunggal `2026_12_14_180000_add_engineering_budget_approval.php` diterapkan dengan `php artisan migrate --force --path=...`, output DONE (321,13 ms). Tidak menjalankan provision, seeding, reset atau migration lain.
- PASS verifikasi baca-saja sesudah: approval_ready=true; tabel allocations, kolom created_by/approval_hash dan cap_amount/version tersedia; tahun 2027 tersedia. Tiga baris draf revision 1 dan total Rp18.601.929.000 tetap, tidak ada approval/alokasi otomatis. Akun Manager aktif punya budget.approve.
- Status RAB tetap pending_approval. Dua blocker lanjutan: cap 2027 null, dan revision dibuat sebelum migrasi sehingga created_by null; ADR-031 mensyaratkan pembuat terdokumentasi dan cap tidak null untuk approval. Perbaikan via workflow: Manager set cap dengan nilai/otorisasi sesuai; kembalikan draf legacy agar Leader membuat revision baru dengan created_by terisi, lalu Analyst rekomendasikan ulang. Tidak mengambil keputusan approval atau menebak cap.
- Backup dan metadata sensitif disimpan privat, bukan docs/manifes. Tidak ada perubahan source/dependency/environment atau approval/cap/role. Tes aplikasi NOT RUN; hanya migrasi single file serta pemeriksaan DB aktual. Snapshot Share/ekspor asli terminal tidak tersedia; checkpoint adalah ringkasan.

## Draf RAB agregat Packing ICA · 15 Desember 2026

- Sesi `20261215T023736Z-70087cee`, owner codex-rab. Pengguna mengonfirmasi tahun pendanaan 2027, memilih tiga baris agregat saja, dan menyetujui normalisasi kode untuk format aplikasi dengan kode asli tetap dicatat.
- Koneksi `.env.testing` menuju engineering_test MariaDB existing; APP_ENV local. Proyek #3 Penambahan 1 Unit Mesin Packing ICA, Engineering, SJA Semarang, status planning, Leader #21 dan hak budget.draft diverifikasi. Tahun 2027 sudah ada (ID #1). Sebelum insert tidak ada revision/baris RAB proyek.
- COMMIT melalui BudgetDraftController existing: draf revision #2 (number 1) berisi 3 baris agregat: INS4-26-04 (asli INS4 26-04) Rp1.250.000.000, ME4-26-01 (asli ME4 26-01) Rp17.255.929.000, NC4ENG-26-01 (asli NC4ENG 26-01) Rp96.000.000. Total draf Rp18.601.929.000. Semua IDR, CAPEX, kuantitas 1 LOT; WBS 4, 2, 2. Tiap notes menyatakan agregat pagu/tanpa rincian. Tidak memasukkan 33 detail yang harga belum tersedia, tidak submit/review/approve, dan tidak mengisi cap tahunan.
- PASS PHP lint skrip, validasi aplikasi serta hak Leader, cek WBS/tahun, baca ulang tiga nilai dan subtotal via koneksi baru. Tiga audit create_budget_item ada. Percobaan pertama kode ber-spasi ditolak validasi dan transaksi rollback; setelah persetujuan pengguna, kode dinormalisasi/asal disimpan di notes. Replay guard mendeteksi existing budget dan menolak sebelum insert; draf tetap tiga baris tanpa duplikasi.
- Tidak reset/migrasi/seed, perubahan source aplikasi/API/UI/schema/permission/environment/dependency/lockfile atau keputusan finansial baru. Tes otomatis backend/frontend/browser NOT RUN; hanya verifikasi data. Roadmap tetap 30/44. Draf dapat ditinjau sesuai workflow Analyst lalu Manager; belum disetujui dan belum menjadi pagu proyek resmi.
- Snapshot Share/ekspor asli tidak tersedia dari terminal dan belum dilampirkan. Catatan/checkpoint adalah ringkasan terkurasi, bukan transkrip penuh.

## Revisi daftar tugas Packing ICA · 15 Desember 2026

- Sesi `20261215T023411Z-0f527fa5`, owner codex-packing. Instruksi terbaru menggantikan rincian tugas lama; CSV diperbarui. Pemetaan seluruh tugas ke Member (#24) mengikuti persetujuan pengguna sebelumnya; fungsi PIC tetap tercatat di CSV. Koneksi `.env.testing`, APP_ENV local, tanpa perubahan environment.
- COMMIT atomik melalui ProjectTaskController existing dengan Leader #21: 12 tugas existing diperbarui (T02/T03/T05/T06/T08/T09/T10/T12/T14/T15/T16/T18) ke versi 2; 9 tugas identik dipertahankan versi 1. ID #1–#21 tetap. T15 menjadi HSE/safety check pada WBS 5.2, 26 Januari, bobot 2%; T16 menjadi Engineering/function test pada WBS 5.1, 27 Januari, bobot 3%. Rantai T14→T15→T16→T17 tetap.
- WBS 5.2–5.5, 6, 6.1–6.2 sudah tersedia dengan induk yang benar. Tidak menambahkan/merename WBS existing. Total tetap 27 WBS, 21 tugas/100%, subtotal 10/40/15/15/15/5%, 24 dependensi. Sepuluh milestone dan seluruh history baseline (terakhir versi 2) dipertahankan persis.
- PASS validasi tiap kolom dan pemetaan, tanggal/dependensi tanpa siklus, bobot/subtotal, status todo/progres kosong, active member dan hak Leader, transaksi/version fence, PHP lint, baca ulang melalui koneksi baru dan pengulangan idempoten (0 update). Audit batch 12 update_task, notifikasi assignment tetap 21. Percobaan awal menolak progres null sebelum insert/update, rollback; guard skrip sementara dikoreksi agar menerima null/0 existing.
- Gantt rencana Markdown/Mermaid dibuat dari CSV, 21 batang dengan tanggal inklusif dan rekap bobot, periode 15 Desember 2026–31 Januari 2027 = 48 hari kalender. Gantt ini artefak dokumentasi; tidak menambah fitur UI. Render/browser belum diuji.
- Tidak reset/migrasi/seed atau mengubah kode aplikasi/API/UI/schema/permission/dependency/lockfile. Tes otomatis backend/frontend/browser NOT RUN, hanya verifikasi data aktual. Roadmap tetap 30/44. Input revisi selesai; acceptance browser terpisah. Snapshot Share/ekspor asli belum tersedia; catatan/checkpoint bukan transkrip penuh.

## Milestone dan baseline Packing ICA · 15 Desember 2026

- Sesi `20261215T023140Z-c4f70f23`, owner codex-packing. Input pengguna M01–M10 disimpan dalam `docs/project-plans/packing-ica-bnska-sja-semarang-milestones.csv` sebagai referensi data, bukan fitur impor baru.
- Koneksi `.env.testing`, engineering_test MariaDB existing; APP_ENV tetap local. Proyek #3/SJA Semarang/Leader #21/planning diperiksa. Awalnya 0 milestone dan baseline versi 1 dengan 9 titik; versi 1 belum mencakup 30 Januari 2027 sebesar 95%.
- COMMIT atomik melalui ProjectPlanController existing: 10 milestone ID #1–#10, judul berprefiks M01–M10, WBS dan tanggal serta kriteria penerimaan persis input. Semua tanggal aktual kosong/status planned/versi 1. Baseline versi 2 dengan 10 titik kumulatif 0–100% tersimpan bersama audit dan alasan, versi 1 dipertahankan. Tidak menyatakan milestone tercapai, mengesahkan anggaran, atau menerbitkan BAST.
- PASS PHP lint skrip sementara, verifikasi tiap kolom/mapping WBS, kecocokan 10 titik kurva melalui ScheduleBaseline::planned, baca ulang koneksi baru dan pengulangan idempoten (0 milestone/0 baseline baru). Audit batch: 10 create_milestone + 1 record_schedule_baseline; history baseline [1,2]. Tetap 21 tugas/bobot 100%, struktur dan penugasan existing dipertahankan.
- Tidak ada reset/migrasi/seed atau perubahan kode aplikasi/API/UI/schema/permission/environment/dependency/lockfile. Tes otomatis backend/frontend/browser NOT RUN, hanya verifikasi data aktual. Roadmap tetap 30/44. Input milestone selesai; acceptance browser tetap terpisah.
- Snapshot Share/ekspor asli belum tersedia dari terminal/belum dilampirkan; checkpoint adalah ringkasan terkurasi, bukan transkrip penuh.

## Penyimpanan tugas Packing ICA · 15 Desember 2026

- Sesi `20261215T022503Z-55c1ef69`, owner codex-packing. Koneksi dibaca dari `.env.testing` tanpa mengubah file; APP_ENV tetap local, target engineering_test pada MariaDB 10.11.10.
- Proyek #3 Penambahan 1 Unit Mesin Packing ICA terverifikasi planning, Leader #21, versi 4. Seluruh 27 WBS existing dipertahankan (6 induk + 21 leaf); T01 existing ID #1 cocok CSV dan tetap versi 1.
- Pengguna secara eksplisit menyetujui T02–T21 ditugaskan ke Member (#24). Akun aktif, role project_member dan keanggotaan proyek diperiksa sebelum penyimpanan. Leader #21 bukan assignee. Fungsi PIC asli dipertahankan di CSV/rencana; seluruh assignee_id CSV kini 24.
- COMMIT atomik 20 tugas T02–T21 melalui ProjectTaskController existing dengan aktor Leader proyek dan pemeriksaan akses/leaf/bobot/tanggal/dependensi; ID tugas #2–#21. Total akhir 21 tugas, 100,00%, 24 dependensi. WBS/proyek/status/keanggotaan tidak diubah; seluruh tugas todo versi 1.
- PASS verifikasi tiap kolom CSV dan dependensi sebelum commit, baca ulang melalui koneksi baru, serta pengulangan idempoten yang membuat 0 tugas dan mempertahankan 21. Query baca-saja membuktikan 20 audit create_task untuk batch ini dan 21 notifikasi penugasan total (termasuk T01). Percobaan awal gagal resolver request sebelum insert dan transaksi rollback; resolver diperbaiki pada skrip sementara, lalu commit sukses.
- Tidak ada reset/migrasi/seed, perubahan kode aplikasi/API/UI/schema/permission/environment/dependency/lockfile atau fitur finansial/BAST. Tes otomatis backend/frontend/browser NOT RUN; verifikasi data aktual saja. Roadmap tetap 30/44. Tidak ada tugas Packing ICA tersisa untuk input; acceptance browser aplikasi tetap terpisah.
- Snapshot Share/ekspor asli tidak tersedia dari terminal dan belum diterima; checkpoint/catatan terkurasi bukan transkrip penuh.

## Manual pengguna per peran dan kasus · 15 Desember 2026

[Manual pengguna](manual/README.md) tersedia dalam 20 berkas: panduan memulai, delapan peran, enam bab alur berisi 52 kasus, katalog bertaut langsung, 12 panduan kendala, glosarium dan rujukan source. Setiap kasus memiliki pelaksana, prasyarat, langkah, hasil/handoff dan batas. Panduan mencakup jalur normal, return/reject/hold, revisi/batal, receipt parsial/retur, DoA RAB, nilai aset berubah, UAT gagal/uji ulang, dua jalur BAST, penutupan D24 dan tindak lanjut setelah closed.

- Dasar: keputusan aktif dan guard/controller/UI handover1. Manager membatalkan sisa PO, Analyst menyiapkan rekonsiliasi/bukti; handoff SPP terpisah dari approval isi; pembukaan ulang proyek closed/Non-PO dan fitur belum selesai diberi batas eksplisit. Tidak membuat keputusan baru.
- PASS validasi 20 berkas/185 tautan lokal, 52 IDkasus unik K01–K52 beserta lima unsur wajib,8 peran sesuai role source dan12 kendala E01–E12. Fragment katalog kasus diperiksa terhadap anchor tujuan.
- Dokumentasi saja: aplikasi/API/schema/permission/UI/environment/lockfile/database tidak diubah. Tes Laravel/MariaDB/frontend/browser tidak diulang karena tidak ada perubahan runtime; bukti 203 tes sesi handover1 sebelumnya bukan tes baru sesi manual. Roadmap bisnis tetap **30/44 (68,2%)**; tidak menutup acceptance runtime.
- Snapshot asli Share/ekspor belum tersedia dari terminal; checkpoint ringkasan/inventaris dan finish dengan status snapshot pending tetap digunakan.

## Progres 28–30 selesai pada source · 15 Desember 2026

Rilis **2026.12.15-handover1** menutup tiga kelompok source: final BAST dua jalur, arsip/penutupan D24, serta dashboard/KPI finansial per peran. [Laporan/checklist](HANDOVER_IMPLEMENTATION.md), [inventaris](HANDOVER_CHANGED_FILES.md), [ADR-036](decisions/ADR-036-final-bast-and-closeout.md), [ADR-037](decisions/ADR-037-role-financial-dashboard.md).

- BAST proyek penuh, Manager+Client menandatangani dan FA mengetahui bila relevan; Leader meninjau teknis. PDF kanonis/hash/consent/password dan bukti audit akun/waktu/IP/perangkat. Jalur unggah memerlukan EA bukan pengunggah, penerimaan Client dan acknowledgment FA. Arsip minimal 10 tahun, koreksi formal mempertahankan arsip lama.
- Leader mengajukan, Manager bukan pengaju memutuskan. Review Analyst/EA/FA tidak wajib. SPP/pengiriman/retur dan ledger/aset tidak boleh dikecualikan; minor sesuai batas14 hari, administrasi Procurement/dokumen/nilai aset dapat ditunda dengan alasan/PIC/tenggat/bukti dan tindak lanjut setelah closed. Tidak ada posting Finance/actual kedua.
- Suite penuh **203 tes / 3.210 assertion PASS**, MariaDB privat10.11.10, **260,087 detik**; termasuk konkurensi dua Manager, hash/PDF nyata/Unicode, scope/no-self, minor pascapenutupan, ledger/over-allocation dan notifikasi rilis ulang. Suite awal gagal dan diperbaiki; hanya hasil terbaru ini menjadi gate source.
- Build **3,35 detik**, TypeScript, format/lint **106 berkas**, **28 URL/ReactSSR checks** PASS. Kontrak **179 operasi/1.711 referensi** PASS. PHP lint/Pint39 berkas terkait dan sintaks provision/verify PASS. Helper sesi **15 tes PASS**. Tes BAST terarah terakhir setelah pengetatan flag UI/API: **12 tes / 263 assertion PASS**, 29,379 detik.
- Trial baca-saja: **6 akun,1 proyek,1 permintaan,30 migrasi**, readiness BAST/penutupan false. Tidak melakukan migration/reset/seed trial, perubahan environment/dependency/lockfile atau specification asli. Binary wkhtmltopdf existing dicatat sebagai kebutuhan runtime baru; belum diuji sebagai pengguna FPM.
- Browser nyata desktop/ponsel/keyboard, ClamD nyata, PHP-FPM, dependency audit dan full verify.sh **NOT RUN**. Tidak ada executable browser atau MCP aktif pada sesi ini. Snapshot asli belum tersedia dari terminal; checkpoint adalah ringkasan berlabel.

Rilis source handover1 mencapai 30/44 (68,2%) sebelum perubahan scope. Setelah D30 membuka kembali intake/registrasi internal, capture UAT eksternal, dan penerimaan/tanda tangan BAST tanpa akun Client, cakupan roadmap saat ini 27/44 (61,4%); 17 kelompok tersisa. P8/P9 acceptance menyeluruh, trial schema, as-of historis, Non-PO, DoA PO, grant departemen dan konfigurasi operasional masih terbuka.

## Penyiapan MCP untuk Codex CLI · 15 Desember 2026

[Runbook SSH](CODEX_MCP_SETUP.md) dan [template TOML proyek](codex/engiboard-mcp.toml) tersedia untuk Context7 OAuth, Playwright MCP 0.0.87 headless/isolated dan Boost kandidat 2.11.1 disabled sampai dependency gate selesai. Entry point AI dan register/matrix/checklist/changelog diperbarui.

- Status **belum aktif**: daftar MCP aktual kosong, .codex hanya baca pada agen dan konfigurasi home di luar izin tulis. Composer metadata gagal DNS Packagist (curl 6), tanpa perubahan composer.json/lock. Tidak ada perubahan package.json/lock, environment atau trial.
- **PASS** validasi TOML dan parser Codex 0.177.4 menggunakan override sekali pemanggilan, mengenali tiga server dengan Boost disabled; **57 tautan lokal PASS**, empat manifest/lockfile dependency dipastikan tetap. Override bukan registrasi permanen atau tes koneksi.
- Instalasi/resolver/audit, autentikasi/handshake/pencarian MCP dan smoke browser **NOT RUN**, menunggu SSH dengan akses konfigurasi/jaringan serta login pengguna. Tes Laravel/MariaDB/frontend tidak diulang untuk dokumentasi/template. Kandidat versi belum mendapat bukti integrasi/transitive compatibility.
- Manifest diperbarui melalui checkpoint/finish dan diverifikasi setelahnya. Snapshot asli tetap pending, ringkasan lokal bukan transkrip penuh. Progres bisnis tetap **27/44 (61,4%)**; tidak mengaktifkan fitur atau memberi izin migrasi trial.

## Skill teknis AI dan discovery · 15 Desember 2026

Atas instruksi pengguna, empat skill ditambahkan di docs/skills/ untuk Laravel–Inertia, React–TypeScript, MariaDB dan acceptance browser. [Indeks skill](../SKILL.md), AGENTS.md, README serta prompt/panduan kolaborasi mengarahkan AI membaca skill relevan sebelum mengedit. Specification asli dipertahankan; docs/skills/ memakai discovery manual melalui entry point, karena .agents/ hanya baca pada sesi ini.

- Empat skill **PASS quick_validate.py**; **61 tautan lokal** dan routing keempat skill pada AGENTS.md/SKILL.md/prompt sesi **PASS**.
- SOURCE_MANIFEST.sha256 diperbarui melalui checkpoint/finish; checksum diverifikasi setelah penyelesaian sesi. Tidak ada MCP/dependency/lockfile, runtime, API, UI, schema, environment atau data trial yang diubah.
- Tes aplikasi Laravel/MariaDB, gate frontend dan browser **NOT RUN** pada sesi dokumentasi ini. Hasil asset2 di bawah adalah bukti sesi sebelumnya, bukan tes ulang.
- Progres bisnis tetap **27/44 (61,4%)**; acceptance browser/FPM, penerapan schema trial dan pekerjaan bisnis lain tetap terbuka. Snapshot asli chat belum tersedia dari terminal; status pending dicatat saat finish.

## Progres 26–27 selesai pada source · 14 Desember 2026

Rilis **2026.12.14-asset2** menutup dua kelompok P7: alokasi nilai aset dari sumber actual PO yang memenuhi syarat, lalu verifikasi nilai dan rekonsiliasi. Batas lintas seluruh aset per sumber, scope proyek, versi/source event, snapshot/hash/history, verifikasi independen, audit dan notifikasi tersedia. Revisi/cancel PO memberi flag tanpa mengubah nilai/verifikasi lama diam-diam. Alokasi bukan actual atau kapitalisasi/Finance tambahan. [Laporan/checklist](ASSET_COST_IMPLEMENTATION.md), [inventaris](ASSET_COST_CHANGED_FILES.md), [ADR-035](decisions/ADR-035-asset-po-value-allocation.md).

- Suite penuh **186 tes / 2.913 assertion PASS**, MariaDB 10.11.10 privat, **203,158 detik**, bootstrap/guard asli. Sebelas tes baru (sepuluh fitur, satu race dua proses) mencakup source 120 diperebutkan dua alokasi 80, replay/rollback, batas/scope negatif, sumber stale, independensi dan rekonsiliasi revisi/cancel/ledger hilang.
- Build **3,63 detik**, TypeScript, format/lint **101 berkas**, **22 URL/React SSR checks** PASS. Kontrak **156 operasi / 1.478 referensi** PASS. PHP lint **15 berkas** / Pint **13 berkas terkait** dan sintaks provision/verify PASS. **15 tes helper sesi** terisolasi PASS.
- Trial baca-saja tetap **6 akun, 1 proyek, 1 permintaan, 30 migration**, readiness nilai aset false. Tidak menjalankan migration/reset/seed trial, mengganti environment/dependency/lockfile/private storage existing atau mengubah specification asli. Schema/permission baru menunggu penerapan yang diizinkan.
- Browser desktop/ponsel/keyboard dan PHP-FPM **NOT RUN**. Full verify.sh/dependency audit tidak diulang. Snapshot chat asli masih menunggu Share/ekspor manual; checkpoint merupakan ringkasan berlabel.

Roadmap source kini **27/44 (61,4%)**, bukan klaim kesiapan produksi. Verifikasi teknis, lampiran dan draf handover lama tetap; tidak mengaktifkan BAST final/penutupan atau kebijakan kapitalisasi melalui asumsi. Acceptance P7 menyeluruh, P8 BAST/penutupan, laporan historis as-of, Non-PO, DoA PO, dashboard finansial tahunan dan konfigurasi operasional tetap terbuka.

## Progres 24–25 selesai pada source · 14 Desember 2026

Rilis **2026.12.14-cost1** menyelesaikan dua kelompok P6: ledger delta PO beserta revisi nilai/kurs dan pembatalan sisa, lalu rekap realisasi/sisa biaya yang terhubung dengan penerimaan/retur. Persetujuan isi SPP dan biaya PO oleh Manager, guard no-self, bukti privat, snapshot/hash, overbudget audit/notifikasi dan blokir NCR kritis proyek turut tersedia. Tanpa role/posting Finance; receipt/return tidak mengakui actual tambahan. [Laporan/checklist](PO_COST_IMPLEMENTATION.md), [inventaris](PO_COST_CHANGED_FILES.md), [ADR-034](decisions/ADR-034-po-cost-ledger-and-reconciliation.md).

- Suite penuh akhir **175 tes / 2.663 assertion PASS**, MariaDB 10.11.10 privat, 169,840 detik; bootstrap/guard asli. Race dua proses mencakup guard akun, overbudget/notifikasi dan korban deadlock yang rollback + 409, dengan satu delta/replay sukses. Kegagalan awal dan perbaikannya dicatat pada laporan.
- Build **3,34 detik**, TypeScript, format/lint **100 berkas**, **20 URL/React SSR checks** PASS. Kontrak **150 operasi / 1.419 referensi** PASS. PHP lint 20/Pint 18 berkas terkait dan sintaks provision/verify PASS; 15 tes helper sesi terisolasi PASS.
- Pemeriksaan baca-saja trial tetap **6 akun, 1 proyek, 1 permintaan, 30 migration**; schema ledger belum tersedia. Tidak ada migration/reset/seed trial, perubahan environment/dependency/lockfile atau aktivasi produksi.
- Browser desktop/ponsel/keyboard dan PHP-FPM **NOT RUN** pada sesi ini. Full verify.sh/audit dependency tidak diulang. Snapshot asli chat masih menunggu Share/ekspor manual; checkpoint merupakan ringkasan berlabel.

Progres roadmap **25/44 (56,8%)** mengukur source, bukan kesiapan produksi. Revisi komposisi/kuantitas menggunakan pembatalan sisa dan dokumen pengganti; laporan historis as-of, DoA PO, Non-PO, alokasi/verifikasi biaya aset, BAST final/retensi dan dashboard finansial tahunan masih terbuka. Kelompok acceptance P6 menyeluruh tetap terbuka. Keputusan Finance/actual PO sudah final dan tidak ditanyakan ulang.

## DoA RAB selesai pada source · 14 Desember 2026

Rilis **2026.12.14-doa1** menambahkan DoA RAB antar Manager yang sudah berwenang, dibatasi proyek/periode UTC, konfirmasi password, pencabutan berversi, snapshot penggunaan, audit dan notifikasi. Pengaju/pembuat serta pemberi DoA tidak boleh menyetujui proposal sendiri. Tidak menambah role atau permission; delegasi SPP/PO/BAST belum termasuk. [Laporan/checklist](DOA_RAB_IMPLEMENTATION.md), [ADR-033](decisions/ADR-033-rab-authority-delegation.md).

- Suite penuh **162 tes / 2.455 assertion PASS**, MariaDB 10.11.10 privat, 149,969 detik. Termasuk 13 tes fitur DoA dan race dua proses pencabutan melawan keputusan RAB; inversi kunci pada pengujian awal diperbaiki dengan urutan kunci akun peserta sebelum mutex aktor.
- Build **2,92 detik**, TypeScript, format/lint **98 berkas**, **16 URL/React SSR checks** PASS. Kontrak **143 operasi / 1.351 referensi** PASS; 15 tes helper sesi terisolasi PASS.
- Database trial tetap 6 akun, 1 proyek, 1 permintaan, 30 migration pada pemeriksaan baca-saja. Schema RAB/DoA belum diterapkan; aksi baru ditahan sampai tersedia. Tidak ada reset/seed/migration trial, perubahan environment/dependency/lockfile atau aktivasi produksi.
- Browser desktop/ponsel/keyboard dan PHP-FPM **belum dijalankan** untuk rilis ini. Snapshot percakapan asli masih perlu Share/ekspor manual; checkpoint berisi ringkasan berlabel.

Progres roadmap tetap **23/44 (52,3%)**: DoA RAB melengkapi kelompok persetujuan yang sudah dihitung. Berikutnya persetujuan SPP/PO serta rekonsiliasi actual berbasis PO sesuai keputusan final; tidak ada role/posting Finance. Rincian teknis yang belum diimplementasikan tetap terbuka pada checklist, bukan pengesahan ulang keputusan pengguna.

## Koordinasi workspace lintas akun · 14 Desember 2026

Atas permintaan pengguna, workspace kini menyediakan start/status/checkpoint/attach-snapshot/finish/recover dengan penanda satu penulis aktif dan handoff terkurasi. [Panduan](WORKSPACE_COLLABORATION.md), [prompt akun berikutnya](SESSION_START_PROMPT.md), [handoff](SESSION_HANDOFF.md), [laporan](WORKSPACE_HANDOFF_IMPLEMENTATION.md), [ADR-032](decisions/ADR-032-shared-workspace-handoff.md).

- **15 tes helper PASS** pada fixture filesystem terisolasi, termasuk dua proses berebut start, checksum/data privat, snapshot pending/ekspor rusak, recovery, serta checkpoint gagal yang tetap mempertahankan pemilik.
- Smoke start/checkpoint/finish pada workspace dicatat di jurnal. State/transkrip/link berada pada private storage, bukan paket source. Snapshot asli masih menunggu Share/ekspor manual; ringkasan lokal berlabel bukan transkrip penuh.
- Sintaks shell verify.sh dan manifest diperiksa. Python cache kini dikecualikan dari paket. Guard tidak membaca environment/database atau melakukan build/tes aplikasi.
- Tidak mengubah source runtime Laravel/React, API/DB/UI, environment, private storage existing atau dependency/lockfile. Laravel/MariaDB/frontend tidak diuji ulang pada perubahan ini; bukti rab1 sebelumnya tetap 148 tes/2.337 assertion dan gate frontend.

Progres bisnis tetap **23/44 (52,3%)**. Catatan sesi tidak menggantikan register keputusan atau memperluas izin migration trial. Tool membantu akun bergantian, bukan berbagi satu thread/terminal aktif atau mengunci editor yang mengabaikan protokol.

## Persetujuan final RAB dan cap rollup · 14 Desember 2026

Source **2026.12.14-rab1** melanjutkan D11/D15/D12 yang tidak bertentangan: keputusan Manager setelah rekomendasi Analyst, larangan self-approval pembuat/pengaju termasuk multi-role, Manager pengganti/setara, snapshot SHA-256, revisi dari approved/rejected/returned serta proyeksi latest approved per proyek/tahun. Cap memiliki versi/alasan/history dan memakai mutex funding year yang sama dengan approval. [Laporan](RAB_APPROVAL_IMPLEMENTATION.md), [ADR-031](decisions/ADR-031-rab-approval-and-annual-cap.md), [artefak tes](bootstrap/rab-approval-acceptance.json).

- Suite penuh **148 tes / 2.337 assertion PASS**, MariaDB privat **10.11.10**, 132,921 detik; bootstrap/guard source asli.
- Delapan tes fitur baru mencakup workflow, multi-year rollback, role/self/creator/IDOR, integritas snapshot, legacy tracked revision, revisi/preservasi allocation dan fallback sebelum migration. Dua tes tambahan membuktikan migration backfill tanpa metadata approval palsu serta race dua proses: 600+600 melawan cap 1.000 menghasilkan satu approval dan satu 422, total 600.
- UI gate PASS: build **3,39 detik**, TypeScript, format/lint **97 berkas**, **16 URL/React SSR checks**. PHP lint/Pint berkas relevan dan sintaks provision PASS. Kontrak **138 operasi / 1.303 referensi PASS**.
- Migration baru hanya dieksekusi di instance tes privat. Trial tetap 6 akun, 1 proyek, 1 permintaan dan 30 migration, berdasarkan query baca-saja; tidak mengubah environment, dependency/lockfile atau melakukan seed/migration trial. Readiness false menyediakan legacy read dan pesan migration untuk fitur baru.

P4 kelompok persetujuan/snapshot/revisi ditandai selesai pada source; progres menjadi **23/44 (sekitar 52,3%)**. Cap dan race sudah memiliki bukti, tetapi kelompok acceptance/rekap finansial AC08–AC09 tidak otomatis selesai: actual-cost policy yang dikirim ulang masih bertentangan, browser/PHP-FPM belum diuji. DoA, persetujuan SPP/PO dan ledger produksi belum diaktifkan. Tugas ini tidak memilih sepihak antara Finance/accrual dan PO langsung.

## Pengesahan kebijakan final · 14 Desember 2026

Pengguna mengesahkan D09–D20, D21.1, D21.2 dan D22. [Register](DECISIONS.md), [ADR-030](decisions/ADR-030-final-financial-and-operational-policy.md), [checklist penerapan](FINAL_DECISIONS_IMPLEMENTATION.md) dan rumus biaya diperbarui. D03 tanpa approval SPP direvisi menjadi Manager approval SPP/PO. Klarifikasi berikutnya menegaskan Actual Cost berbasis PO, tanpa role/posting Finance; Cost Control = Engineering Analyst. Model sementara C-to-A Finance dibatalkan; nilai PO tidak boleh dihitung dua kali. Rollup+cap, Non-PO bersyarat dan partial/conditional BAST dengan NCR tetap disahkan.

Baseline lama diarsipkan sebagai riwayat dokumen; specification tidak diubah. Register arsitektur mencatat versi lockfile yang disahkan D19. Klarifikasi Finance/Cost Control dan basis actual sudah dijawab. D21.1 mengatur SPP–proyek; pembahasan kardinalitas Client Request tidak menjadi syarat penerapannya.

Pekerjaan ini hanya dokumentasi, bukan aktivasi fitur. Tidak ada source runtime, dependency, API, UI, migrasi, data trial, konfigurasi atau hak akses yang diubah. Tes runtime tidak diulang; hasil MariaDB 138 tes/2.187 assertion tetap bukti baseline sebelum penerapan kebijakan baru. Validasi dokumen/tautan dan checksum dijalankan. Progres tetap **22/44 (50%)** sampai implementasi dan acceptance selesai.

## Acceptance suite MariaDB terisolasi · 14 Desember 2026

Pengguna memilih mempertahankan data trial dan menjalankan database/user engineering_test pada instance terpisah memakai password .env.testing. Runner native baru membuat datadir/socket privat, menonaktifkan jaringan dan membersihkan runtime setelah selesai. .env/.env.testing, layanan utama dan data trial tidak diubah. [Runbook dan hasil](MARIADB_ACCEPTANCE.md), [artefak terukur](bootstrap/mariadb-acceptance.json), [ADR-029](decisions/ADR-029-isolated-mariadb-acceptance.md).

- **PASS 138 tes / 2.187 assertion**, suite penuh pada MariaDB **10.11.10**, 110,632 detik. Bootstrap/guard source asli; tidak ada adaptor SQLite.
- Empat tes guard baru membuktikan penolakan alias server yang sama, penerimaan instance terpisah, fail-closed saat identitas tidak dapat dibaca/tidak lengkap. Preflight baca-saja server trial nyata ditolak sebelum reset.
- Tiga tes engine baru membuktikan DECIMAL, rollback, UNIQUE/CHECK serta row lock pada dua koneksi independen (timeout 1205 dan sukses setelah lock dilepas).
- Pint dan PHP lint berkas berubah serta sintaks shell verify.sh PASS; kontrak tidak berubah, **133 operasi / 1.256 referensi PASS**. Frontend tidak diubah dan build tidak diulang pada pekerjaan database ini.
- Pemeriksaan baca-saja trial sebelum/sesudah: 63 tabel, 6 akun, 1 proyek, 1 permintaan, 30 migrasi tetap. Tidak ada migrasi/reset/seed pada instance utama. Server sementara berhenti dan runtime dihapus.

Suite fitur MariaDB kini memiliki bukti lulus. Race bisnis khusus (registrasi serentak/alokasi), browser/ponsel/keyboard, PHP-FPM dan SOP finansial/BAST tetap terbuka. Tes engine bukan bukti seluruh skenario bisnis tersebut. scripts/verify.sh menggunakan runner privat untuk tahap database; keseluruhan gate dependency/audit/build tidak dijalankan ulang. Roadmap tetap **22/44 (50%)**; D11/D15/D16/D17 tidak berubah.

## Redesign UI/UX menyeluruh · 14 Desember 2026

Rilis **2026.12.14-ux1** diimplementasikan setelah persetujuan pengguna: sidebar berkelompok, URL terpulihkan, pemisahan daftar/detail/create, header dan bagian proyek, hierarki WBS, dialog RAB/pengguna, form error bersama, konsistensi modul operasional dan inbox. Patch Pekerjaan Saya ditinjau lalu diintegrasikan dengan scope assignment/keanggotaan/Leader yang ketat, termasuk akun multi-role. [Laporan/checklist](UI_UX_IMPLEMENTATION_REPORT.md), [inventaris berkas](UI_UX_CHANGED_FILES.md), [ADR-028](decisions/ADR-028-workspace-ux-structure.md).

- Suite penuh **131 tes / 2.167 assertion PASS**, SQLite in-memory dengan adaptor trait sementara; guard MariaDB source tetap.
- UI gate PASS: build 2,77 detik, TypeScript, format/lint 97 berkas, 16 pemeriksaan URL/React SSR berlabel fixture.
- PHP lint 220 berkas dan Pint PHP terkait PASS. Kontrak **133 operasi / 1.256 referensi PASS**.
- Tidak ada migrasi, reset, seeding atau perubahan data engineering_test; dependensi/lockfile/kredensial dipertahankan.
- MariaDB/PHP-FPM NOT RUN. Probe Chromium BLOCKED oleh sandbox (`setsockopt: Operation not permitted`); acceptance desktop/ponsel/keyboard serta tugas pengguna tetap terbuka. SSR tidak dihitung sebagai E2E.

Progres roadmap tetap **22/44 (50%)**. D11/D15/D16/D17 dan keputusan lain yang masih terbuka tidak diaktifkan. Source dan build siap untuk trial pengguna, dengan batas acceptance tersebut; bukan klaim siap produksi.

## Prasyarat WBS untuk Leader · 14 Desember 2026

Pengguna mengonfirmasi proyek masih berstatus survey. Sesuai ADR-006 dan guard yang sudah ada, WBS/tugas/milestone baru dapat diubah pada planning/ready_to_execute/in_progress oleh Leader yang ditugaskan. Pada survey, Client pemilik proyek harus mengonfirmasi scope; role Leader tidak menggantikan konfirmasi Client.

Rilis **2026.12.14-ui8** memberi petunjuk pada panel perencanaan untuk status initiated/survey, status akses baca lain, dan Leader yang tidak ditugaskan. Client mendapat penjelasan di tindakan Konfirmasi ruang lingkup. Empty state mempertahankan penulisan WBS. Tidak ada perubahan permission, API bisnis, alur status, data proyek, atau skema database.

- Tes baru 1 tes / 13 assertion membuktikan WBS ditolak pada initiated dan survey, Leader tidak dapat mengonfirmasi sendiri, Client lain ditolak, Client pemilik dapat mengonfirmasi menjadi planning, dan Leader kemudian dapat membuat/membaca WBS.
- Regresi terkait perencanaan dan permintaan: **13 tes / 260 assertion lulus** pada SQLite in-memory dengan adaptor trait sementara. Guard MariaDB source tidak berubah.
- TypeScript, format/lint 84 berkas frontend, build produksi, PHP lint versi, Pint tes baru, dan kontrak 132 operasi / 1.246 referensi lulus. Pemeriksaan bundle memastikan petunjuk sudah masuk; aset ber-hash lama dipertahankan.
- Suite penuh tidak diulang karena perubahan menyangkut petunjuk visual dan identifier rilis, dengan alur backend tetap. Bukti suite penuh terakhir ui7: 125 tes / 2.104 assertion.

Tidak ada migrasi atau operasi tulis pada database trial manual. Browser publik/MariaDB belum diacceptance pada tugas ini. Langkah pengguna: Client pemilik membuka proyek dan mengonfirmasi ruang lingkup, lalu Leader memuat ulang proyek dan menambah WBS. [Panduan](DEV_TRIAL_SETUP.md). Progres tetap 22/44 (50%); keputusan finansial terbuka tidak berubah.

## Persetujuan akses email akun lama · 14 Desember 2026

Menindaklanjuti kebutuhan pengguna untuk akun yang telanjur dibuat, D23 diperluas melalui [ADR-027](decisions/ADR-027-existing-account-email-approval.md). Rilis **2026.12.14-ui7** menambahkan status akses email pada daftar Pengguna dan tindakan Setujui akses email untuk akun aktif lain yang belum terverifikasi. Administrator memeriksa alamat email, mengisi alasan dan password, lalu pengguna login ulang setelah persetujuan.

PATCH /users/{id}/email-approval memerlukan users.manage, versi dan alamat email yang sama dengan data terkunci, password saat ini, dan alasan. Akun sendiri/aktor tidak berwenang ditolak; akun nonaktif atau versi/alamat usang ditolak. Timestamp email_verified_at ditetapkan server, versi target dinaikkan, remember token dan token API dicabut, serta audit approve_email merekam aktor/alasan/versi. Sesi lama ditolak melalui guard versi. Replay tidak menggandakan audit; akun yang sudah terverifikasi pada versi/alamat terkini menjadi no-op. Peran dan status aktif tetap, sementara penggantian email melalui profil tetap meminta verifikasi kembali.

- Empat tes fitur baru / 56 assertion lulus pada SQLite fixture: persetujuan/login, audit dan idempotensi, izin negatif/self, password/alasan/version/email/active guards, pencabutan sesi/token, serta perubahan email berikutnya.
- Suite penuh **125 tes / 2.104 assertion lulus** pada SQLite in-memory menggunakan adaptor trait sementara; guard MariaDB source tidak diubah.
- TypeScript, format/lint 84 berkas frontend, PHP lint berkas berubah, Pint Form Request/tes/controller audit, dan build produksi lulus. Aset ber-hash lama dipertahankan.
- Kontrak API lulus: **132 operasi / 1.246 referensi**. Penambahan mencakup endpoint approval, email_verified pada daftar users, action approve_email dan reason terfilter pada audit.

Tidak perlu migrasi dan tidak ada akun/data pada database trial manual yang diubah saat pengerjaan. Persetujuan berlangsung individual melalui UI Administrator; tidak ada perubahan massal otomatis. Browser publik dan acceptance MariaDB belum dijalankan. [Langkah trial](DEV_TRIAL_SETUP.md). Progres tetap **22/44 (50%)**; D11/D15/D16/D17 tetap terbuka.

## 429 palsu pada konfirmasi password · 14 Desember 2026

Endpoint POST /user/confirm-password dilaporkan terkena 429. Regresi direproduksi sebelum perbaikan: delapan request GET /api/v1/me sukses, kemudian konfirmasi password benar ditolak 429. Middleware throttle numerik memakai penghitung default akun yang sama pada API 60/menit dan alur sensitif 6/menit. [ADR-026](decisions/ADR-026-rate-limit-isolation.md)

Rilis **2026.12.14-ui6** memisahkan prefix penghitung API, konfirmasi password, verifikasi email, dan perubahan password. Semua batas tetap: API bisnis 60/menit; masing-masing alur sensitif 6/menit. Kuota khusus upload/token, login, MFA, passkey, otorisasi, dan konfirmasi password tetap berlaku. Vendor, database, cache bersama, dan environment tidak diubah. Tidak ada migrasi atau penghapusan cache.

- Tes sebelum perbaikan gagal sesuai keluhan: 1 tes / 9 assertion, konfirmasi menerima 429 setelah request API biasa.
- Sesudah perbaikan: 7 tes / 114 assertion terarah lulus. Skenario mencakup API sebelum konfirmasi, batas enam percobaan salah, pengguna berbeda, kirim ulang email, perubahan password, dan batas API 60 request. 429 yang sah tetap memiliki Retry-After.
- Suite penuh **121 tes / 2.048 assertion lulus** pada SQLite in-memory dengan adaptor trait sementara; guard MariaDB source tidak berubah.
- PHP lint konfigurasi/rute, Pint tes baru, serta kontrak 131 operasi / 1.236 referensi lulus. route:list membuktikan prefix konfirmasi khusus dan bootstrap CLI menunjukkan rilis ui6 tanpa cache konfigurasi/rute.
- Frontend tidak berubah sehingga build, TypeScript, dan lint frontend tidak diulang. Build sebelumnya tetap digunakan.

Browser publik dan acceptance MariaDB belum dijalankan. Pengguna dapat memuat ulang dan mencoba konfirmasi kembali; jika kuota konfirmasi sendiri benar-benar terpakai enam kali, tunggu menurut Retry-After. [Panduan trial](DEV_TRIAL_SETUP.md). Progres tetap 22/44 (50%); keputusan bisnis terbuka tetap berlaku.

## Pilihan verifikasi email pada pembuatan akun · 14 Desember 2026

Pengguna mengonfirmasi D23: Administrator menentukan apakah akun baru wajib membuka tautan verifikasi email. [ADR-025](decisions/ADR-025-administrator-email-verification-choice.md). Rilis **2026.12.14-ui5** menambahkan checkbox Wajib verifikasi email sebelum tombol Buat pengguna, default dicentang. API POST /users menerima require_email_verification boolean opsional, default true. False merupakan persetujuan Administrator untuk akses email dan mengisi timestamp Laravel email_verified_at pada akun baru; pilihan serta aktor dicatat pada audit create. Audit akun menampilkan pilihan melalui field boolean terfilter, null untuk event lain/historis.

Grant users.manage tetap diperlukan. Tidak ada perubahan role, MFA, scope, larangan review sendiri, registrasi publik, ataupun status akun lama. Email diganti melalui profil tetap mengosongkan timestamp; payload profil tidak dapat menyetujui email sendiri. Tidak perlu migrasi karena kolom Laravel yang sudah ada mencukupi, dan tidak ada operasi tulis pada database trial manual selama pengerjaan.

- Lima tes fitur baru lulus dengan 50 assertion pada SQLite fixture: login/dashboard tanpa tautan, default/checked meminta verifikasi, non-Administrator ditolak, input invalid ditolak, idempotensi dan audit, serta perubahan email meminta verifikasi ulang.
- Suite penuh lulus **116 tes / 1.944 assertion** pada SQLite in-memory menggunakan adaptor trait sementara. Guard MariaDB source tetap utuh.
- TypeScript, format/lint 84 berkas frontend, PHP lint berkas berubah, Pint tes baru serta controller audit, dan build produksi lulus. Pemeriksaan bundle memastikan checkbox tersedia; aset ber-hash sebelumnya dipertahankan.
- Kontrak lulus: 131 operasi / 1.236 referensi. Parameter create dan metadata audit didokumentasikan tanpa endpoint baru.

Keterbatasan: browser publik dan acceptance MariaDB belum dijalankan pada tugas ini. Browser pengguna perlu Ctrl+Shift+R dan memilih Pengguna → Buat akun. Akun lama yang menunggu verifikasi tidak otomatis disetujui. URL dengan amp%3Bsignature tetap invalid; untuk akun yang masih memerlukan tautan gunakan helper trial-verification-link, bukan salinan URL HTML. [Panduan trial](DEV_TRIAL_SETUP.md). Progres tetap **22/44 (50%)**, dan D11/D15/D16/D17 tetap terbuka.

## Debug trial dan penolakan review sendiri · 14 Desember 2026

Pengguna mengonfirmasi bahwa permintaan nomor 4 dibuat dan diverifikasi oleh akun yang sama dengan beberapa peran. Guard server memang menolak review/keputusan oleh pemohon. Koneksi database trial tidak dapat dijangkau dari sandbox sehingga status/baris akun tidak dibaca; tidak ada perubahan role, akun, request, atau skema pada database.

Atas instruksi pengguna, hanya APP_DEBUG pada .env local manual trial diubah menjadi true; konfigurasi lain dipertahankan dan mode berkas tetap 0600. Pemeriksaan bootstrap CLI mengonfirmasi debug aktif pada local trial. Server asli memakai artisan serve --no-reload, yang mewarisi environment saat proses dimulai; proses lama perlu dijalankan ulang dari SSH agar membaca konfigurasi baru. Tugas ini tidak mengklaim restart server asli.

Rilis **2026.12.14-ui4** menyembunyikan aksi verifikasi/keputusan dan penetapan Leader pada permintaan milik sendiri sesuai guard yang sudah ada. Detail memberi petunjuk memakai akun petugas lain. Exception RequestSelfReviewDenied mempertahankan 403/FORBIDDEN dengan pesan bisnis tetap yang aman. Bentuk error v1 tidak berubah. Metadata penolakan 403 (request_id, actor_id, nama route, reason terbatas) dicatat privat hanya untuk debug local manual trial; tidak ada trace, header, kredensial, pesan exception mentah, atau body pada response/catatan diagnostik. Kontrak menjelaskan kondisi self-review, tanpa endpoint baru.

- Uji terarah: 10 tes / 122 assertion lulus pada SQLite fixture, termasuk pemohon multi-peran ditolak tanpa perubahan status, EA lain memverifikasi, dan Manager lain memutuskan.
- Suite penuh: **111 tes / 1.894 assertion lulus** pada SQLite in-memory menggunakan adaptor trait sementara. Guard MariaDB source tidak diubah.
- TypeScript, format/lint 84 berkas frontend, PHP lint berkas berubah, Pint tiga berkas baru, build produksi, dan kontrak 131 operasi / 1.236 referensi lulus. Aset ber-hash lama dipertahankan.
- Pengujian metadata log membuktikan payload/internal detail tidak dibocorkan dan pencatatan tidak aktif di production.

Tidak ada migrasi atau reset database. Browser publik, restart origin, dan acceptance MariaDB masih memerlukan eksekusi pada lingkungan target. [Panduan debug dan alur trial](DEV_TRIAL_SETUP.md). Progres tetap 22/44 (50%); D11/D15/D16/D17 dan keputusan terbuka lain tidak diaktifkan untuk produksi.

## Ekstraksi tautan verifikasi bertanda tangan · 14 Desember 2026

Keluhan 403 Invalid signature ditelusuri tanpa menampilkan URL/penerima. URL HTML pada log mengandung &amp;; versi Markdown juga memiliki tanda kurung pembungkus. HMAC URL mentah gagal, sedangkan versi yang didekode/dibersihkan valid dan belum kedaluwarsa. Instruksi mengambil baris terakhir dengan rg/grep tidak cukup untuk menyalin URL email yang dirender.

Helper App/Engineering/LoggedVerificationLink dan perintah lokal scripts/trial-verification-link.php kini mengambil URL log, mendekode entity HTML, mengabaikan pembungkus Markdown, membatasi origin sesuai APP_URL, serta memvalidasi signature dan expiry. Perintah hanya tersedia untuk environment local, flag manual trial aktif, dan mailer log. URL hanya dicetak pada terminal operator; tidak ada endpoint HTTP, pembuatan signature baru, bypass verified, pengiriman email, atau perubahan akun/database.

**33 tes / 118 assertion** lulus pada fixture SQLite in-memory: 28 tes autentikasi sebelumnya dan lima tes ekstraksi HTML/Markdown, expiry/tampering, origin, pemilihan terbaru, serta log kosong. Pint berkas berubah lulus. Eksekusi helper pada log trial nyata berhasil menghasilkan URL HTTPS valid tanpa entity/pembungkus; output ditahan dari percakapan karena memuat signature. Frontend tidak berubah sehingga build/type/lint frontend tidak diulang. Acceptance klik tautan publik dan MariaDB tetap terbuka; roadmap tetap 22/44 (50%). [Panduan trial](DEV_TRIAL_SETUP.md)

## Verifikasi email trial · 14 Desember 2026

Pemeriksaan konfigurasi hanya-baca memastikan mailer trial adalah log. Email tidak dikirim ke inbox. Halaman verifikasi kini memakai Bahasa Indonesia, memberi petunjuk khusus lingkungan trial manual dengan mailer log, dan membedakan pesan status pengiriman normal dengan pencatatan trial. Tombol Keluar menggunakan POST. Tautan verifikasi, lokasi server, dan konfigurasi mail privat tidak diberikan melalui props halaman. Verifikasi tetap wajib sebelum dashboard; tidak ada akun yang ditandai terverifikasi lewat perubahan ini.

Versi server menjadi **2026.12.14-ui3**. Tidak ada migrasi, perubahan otorisasi/API bisnis, SMTP, atau kredensial. Seluruh **28 tes autentikasi / 110 assertion** lulus pada SQLite in-memory, termasuk metadata trial, pesan non-trial/SMTP, blok dashboard sebelum verifikasi, dan alur kirim ulang → URL HTTPS melalui proxy loopback → verifikasi akun yang sedang login. Notifikasi tes menggunakan fake sehingga tidak ada email eksternal dikirim. TypeScript, format/lint 84 berkas frontend, Pint berkas PHP berubah, dan build produksi lulus setelah koreksi formatter.

Tautan HTTPS telah terdeteksi pada log trial tanpa memaparkan URL atau alamat penerima ke percakapan. Pengguna perlu meminta kirim ulang, membuka URL lengkap dari log privat melalui SSH pada browser dengan akun yang sama, lalu masuk ke dashboard. [Langkah trial](DEV_TRIAL_SETUP.md). Acceptance browser publik/MariaDB tetap terbuka; roadmap tetap 22/44 (50%).

## Mixed content HTTPS dan dashboard starter · 14 Desember 2026

Keluhan browser menunjukkan font, CSS, script, serta navigasi dashboard memakai HTTP pada origin HTTPS. Log startup menunjukkan mode lokal dan pemeriksaan konfigurasi hanya-baca membuktikan APP_URL masih http://localhost:8000. Pengakuan proxy sebelumnya mensyaratkan flag proses yang tidak aktif. [ADR-024](decisions/ADR-024-loopback-tunnel-https.md)

Source kini mempercayai X-Forwarded-Proto hanya dari loopback tanpa flag startup. Konfigurator menyimpan APP_URL/ASSET_URL HTTPS, host Sanctum, serta cookie secure host-only khusus environment local; kredensial, database, dan key tetap sama. Launcher mengikuti APP_URL HTTPS yang tersimpan dan tidak memodifikasi bootstrap source. Entry dashboard legacy juga mengarah ke workspace Engiboard. Versi server **2026.12.14-ui2**, entry aset **app-CkgKykdM.js**. Aset ber-hash sebelumnya dipertahankan.

- Lulus **98 tes / 1.818 assertion** dari source root pada SQLite in-memory dengan adaptor trait sementara dan konfigurasi fixture localhost. Trait MariaDB source tetap utuh.
- Tes baru membuktikan aset HTTPS dari loopback, redirect HTTPS dari loopback IPv6, penolakan spoof scheme dari remote lain, pengabaian forwarded host, dan HTTP lokal. Tes dashboard menegaskan komponen Inertia engineering-dashboard.
- Percobaan filter awal juga memilih RoleDashboardTest; guard MariaDB menolaknya sebelum reset. Pengulangan penuh memakai adaptor fixture aman dan lulus.
- Konfigurator lulus fixture HTTPS, idempotensi, preservasi key/database, mode 0600, dan penolakan URL HTTP serta environment production. Launcher diuji memakai pengganti proses serve: origin/aset/Sanctum/cookie sesuai, tanpa membuka port.
- TypeScript, format/lint 84 berkas frontend, build produksi, PHP lint berkas berubah, dan sintaks shell lulus. Kontrak tetap 131 operasi / 1.236 referensi.

Tidak ada migrasi/reset database. Restart server asli, login publik, browser, dan acceptance MariaDB belum dijalankan dari sandbox yang membatasi jaringan dan visibilitas proses server. Pengguna perlu Ctrl+C pada terminal origin lama, lalu menjalankan kembali serve-dev.sh dari root dan memuat ulang halaman. [Langkah trial](DEV_TRIAL_SETUP.md). Roadmap tetap **22/44 (50%)** dan keputusan bisnis terbuka tetap berlaku.

## Penyatuan workspace · 14 Desember 2026

Verifikasi akhir source root: **94 tes / 1.801 assertion lulus** pada fixture SQLite in-memory dengan host/sesi localhost. Composer strict/platform, PHP lint 206 berkas, sintaks empat skrip shell, TypeScript, format/lint 84 berkas frontend, build, dan kontrak 131 operasi / 1.236 referensi lulus. Percobaan awal suite 91/94 akibat domain trial telah diulang dengan konfigurasi fixture yang sesuai; seluruh suite kemudian lulus. Trait guard MariaDB source tidak diubah. Hasil ini tidak menggantikan acceptance MariaDB/browser.

Source aktif Laravel/React kini langsung berada di `/www/wwwroot/project-management`: `app/`, `resources/`, `routes/`, `database/`, dan `tests/`. Dependensi, lockfile, `.env`, key aplikasi, serta private storage dipertahankan. `dev` hanya symlink ke root; source overlay dan runtime sebelumnya dicadangkan secara privat di `.archive/consolidation-20261214-083819`. Direktori home lama tidak menjadi target pengembangan. Log eksekusi lama juga dipindah ke cadangan tersebut.

Bootstrap memasang dependensi langsung di root tanpa checkout atau penyalinan source. Serve/provision menggunakan root sebagai default. Proses server lama perlu dihentikan dari terminal SSH dan dijalankan ulang dari root agar menggunakan source aktif; tugas ini tidak mengklaim restart server atau acceptance URL publik. Lihat [panduan trial](DEV_TRIAL_SETUP.md).

Pekerjaan “Pekerjaan Saya” yang belum selesai dipertahankan sebagai [patch](wip/PEKERJAAN_SAYA.patch), dan dry-run patch lulus. Patch belum diterapkan pada baseline trial. Database manual tetap `engineering_test` dengan APP_ENV local. Tidak ada migrasi, reset database, atau posting produksi saat penyatuan.

Progres roadmap tetap **22/44 (50%)**. Penyatuan workspace tidak menambah kelompok fitur selesai. Acceptance MariaDB/browser dan keputusan D11, D15, D16, D17 tetap terbuka.

Read [SOURCE_SCOPE.md](SOURCE_SCOPE.md) and [README-SOURCE.md](../README-SOURCE.md) first. Original spec v1.0 remains in distribution `specification/`.

| Phase  | State                                                          | Evidence                                                                                                                                                                                                                                                                                                                      |
| ------ | -------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| P0     | CLI and MariaDB preflight passed                               | PHP 8.3.37 with required extensions, Composer 2.10.1, Node 24.14.0, npm 11.9.0, and MariaDB server 10.11.10. FPM smoke test is pending.                                                                                                                                                                                       |
| P1     | Bootstrap, scripted gate, and dev provisioning passed over SSH | Official starter 528c23be248f19a316048a1f8fbe3f74d6c73807. Laravel 13.46.0, Sanctum 4.5.0, and Spatie Permission 7.4.2. Lockfile checksums and live coverage of 19 route/method operations passed.                                                                                                                            |
| P2     | Partial source; account lifecycle deployed to dev              | Role editing, account audit, private request and project attachments, and business audit are implemented in the source package. The new source still needs the development environment acceptance gate.                                                                                                                       |
| P3     | Partial source                                                 | Client Request through scope confirmation, plus WBS, task dependencies and review, milestone tracking, and published physical progress. Dev acceptance, schedule baselines, and project reassignment remain pending.                                                                                                          |
| P4     | Partial source                                                 | Funding years, budget drafts, submission, the Analyst review queue, and draft revisions from returned versions. Approval and annual ceiling rules remain pending.                                                                                                                                                             |
| P5     | Partial source                                                 | SPP registration, approved budget-code selection, private evidence, an Analyst queue and follow-up log, and post-handoff corrections with evidence and version history. Cancellation with private evidence and quantity-based fulfillment are implemented in source. Development acceptance remains pending.                  |
| P6     | Partial source                                                 | Analyst records official PO evidence and reconciled allocations across SPP items and projects. Project members record receipts and returns, Leaders verify, and the project panel shows ETA history, overdue delivery, and outstanding quantities. Posting, PO revisions and cancellation, and cost reporting remain pending. |
| P7     | Partial source                                                 | Project asset impact, technical inventory, linked improvements, private proof, correction history, and independent technical verification. Eligible PO cost allocation and reconciliation remain pending.                                                                                                                     |
| P8     | Partial source                                                 | Technical test verification, scoped Client UAT, punch assignment and repair review, and UAT and asset readiness checks. Handover requests, versioned BAST drafts, and Leader review are implemented in source. Release, signing, archival, and closing remain pending.                                                        |
| P9–P10 | Partial source; release and notification acceptance pending    | Role-scoped dashboard, procurement aging and CSV export, and an initial deduplicated SPP follow-up reminder slice. See P9 evidence below.                                                                                                                                                                                     |

On 2026-12-11, `scripts/verify.sh` exited 0 from the development checkout. Five API feature tests and 63 assertions passed on the dedicated `engineering_test` database. Composer validation, platform checks, dependency audits, npm clean install, frontend build, TypeScript, Vite+ checks for 65 frontend files, and route coverage also passed. Recorded in `quality-gate-20261211-150204-XS2lDL.txt` in the source package directory.

Development provisioning exited 0 on 2026-12-11. The `engineering_dev` schema was already current, the role seeder completed, and the first Administrator was created. The source package directory contains `provision-dev-20261211-150907-i4AWDG.txt`.

The local development server started on 2026-12-11. The runtime log `serve-dev-20261211-153939-kR1IyH.txt` records browser requests for `/login` and its frontend assets. Authenticated access to `/engineering` is still pending.

The development launcher supports an HTTPS origin for Cloudflare Tunnel. Local Laravel checks verified the public app URL, the stateful Sanctum domain, a secure host-only session cookie, and `X-Forwarded-Proto` trust limited to loopback. Public HTTPS login and Cloudflare Access are pending browser verification.

The later runtime log `serve-dev-20261211-154639-KcFMHM.txt` records requests for `/dashboard` and `/api/v1/me`. That server launch used local mode. The API response status and the Cloudflare Tunnel session remain unverified.

The subsequent run `serve-dev-20261211-154844-m7hCME.txt` applied the loopback HTTPS proxy configuration and started for `https://test.engiboard.web.id`. Laravel logged requests for `/engineering`, `/dashboard`, and `/api/v1/me`. The user confirmed that the Administrator name and Users page appeared in the browser.

The account lifecycle change adds a forward migration for `users.engineering_account_version` and `PATCH /api/v1/users/{id}`. Its isolated SQLite smoke run and dedicated MariaDB gate each passed 7 tests and 94 assertions. Composer/security checks, frontend format/lint/type checks and build passed; route coverage passed for 20 operations. The logged deployment applied the additive migration to `engineering_dev` and exited 0. The following tunnel server log confirms the updated assets were served while the user browsed the app. Logs: `account-lifecycle-20261211-162212-btprPA.txt` and `serve-dev-20261211-162252-Q8qcwe.txt` in the source package directory.

On 2026-12-11, a disposable copy of the development checkout with PHP CGI 8.3.37 and SQLite passed HTTP checks for AC01, AC02, AC04, AC05, AC24, and AC25. Six fixture accounts logged in and verified their email using signed links captured by the log mailer. The checks exercised request return and resubmission, verification, approval, Leader assignment, project registration, survey, and scope confirmation. They also checked cross-account visibility, survey field filtering, web CSRF, idempotent replay, stale versions, device token issue and revocation, and account session revocation.

Regular API calls reproduced an unexpected HTTP 429 on device-token issuance. The source now gives token management a separate rate-limit counter. The regression test failed on the original route configuration and passed after the fix. All 8 Engineering feature tests passed with 109 assertions using an in-memory SQLite adaptation of the test harness in the disposable copy. The packaged test guard still requires dedicated MariaDB. Route coverage passed for 20 operations. Sampled success responses for all 20 operations and the exercised error responses matched the OpenAPI draft (partial AC26).

Browser E2E, live email delivery, and the PHP-FPM smoke test on aaPanel remain pending. The current sandbox blocked Chromium startup and connections to MariaDB and PHP-FPM. The token fix has been verified in the disposable copy and still needs the dedicated MariaDB gate in the development checkout. D15–D18 and D20 remain open.

P2 account governance advances AC01, AC02, AC03, and AC24–26. `PATCH /api/v1/users/{id}/roles` replaces the assigned roles using `roles.manage`, current-password confirmation, an account version, and an idempotency key. It rejects self-edits. A changed role set increments the existing account version, invalidates sessions and remembered logins, revokes tokens, and records the role diff in the same transaction. Reordering the same roles retains the current version and credentials. `GET /api/v1/audit/system` uses `audit.system.view` and exposes paginated account activity with explicit response fields. This slice uses the existing account and audit schema.

The disposable PHP 8.3.37 checkout passed 10 Engineering feature tests with 158 assertions on in-memory SQLite. `AccountGovernanceTest` covers authorization, password confirmation, stale versions, retries, credential revocation, audit redaction, and pagination. PHP CGI tests exercised both new endpoints with real fixture bearer tokens, checked revocation, and validated sampled responses against the draft. Route coverage passed for 22 operations. Composer manifest and platform checks, the frontend build, TypeScript, and Vite+ format and lint checks passed with the installed locks. Packagist and npm advisory refreshes failed on DNS in this session. The dedicated MariaDB gate and browser acceptance are pending, and the change remains in the source package.

The next P2 slice advances AC02, AC03, and AC24–26 with private request and project files and scoped business audit. Migration `2026_12_11_170000_create_engineering_documents.php` adds attachment metadata and parent foreign keys. Upload checks authorization, the parent version, MIME and extension, and a ClamAV verdict before storing a file. File bytes, the submitted name, and parent inputs determine the idempotency fingerprint. Downloads apply the caller's current scope. Audit scope applies before pagination. The response excludes raw audit JSON, decision reasons, and storage keys. [Attachment decisions](decisions/ADR-005-private-attachments.md)

Four new operations are documented, bringing route coverage to 26. The disposable checkout passed 14 Engineering tests with 221 assertions using the in-memory SQLite adaptation. Tests checked multipart replay, a conflicting retry, download scope, scanner rejection and failure, rollback cleanup, and business audit filtering. A PHP CGI run with the CLI configuration used real ClamAV on a PNG fixture and verified multipart replay with a new boundary, binary download, audit scope, and sampled OpenAPI responses. Frontend build, TypeScript, and Vite+ format and lint checks passed. The ClamD request framing and verdict handling passed memory-stream checks. The aaPanel PHP-FPM configuration disables `proc_open`, so it requires a configured ClamD Unix socket. Live ClamD/FPM, MariaDB, browser acceptance, and installation of this update on dev are pending.

Project planning advances AC02, AC03, AC06, and AC24–26. `2026_12_11_180000_create_engineering_plan.php` adds WBS, tasks, dependencies, append-only progress history, milestones, and progress publications. Task evidence uses the existing private attachment flow and checks task assignment. Project locks and current reads serialize graph edits and progress publication. Leaders verify or return assigned members' reports. Clients read the last published percentage and time. Planned progress and schedule variance require an approved baseline. [Project planning decisions](decisions/ADR-006-project-planning.md)

The disposable PHP 8.3.37 checkout passed 17 Engineering feature tests with 303 assertions on SQLite. The tests cover cross-project and cyclic relations, task ownership, evidence, idempotent creation, stale versions, weighted verified progress, publication snapshots, and milestone dates. The migration applied, rolled back, and reapplied on an empty SQLite fixture. Authenticated PHP CGI samples matched the contract for all 15 planning operations. Route coverage passed for 41 operations. Frontend build, TypeScript, Vite+ format and lint, and Composer platform checks passed with the installed locks. MariaDB concurrency and integration, browser acceptance, and application of the migration in dev remain pending.

The first P4 slice adds funding years, versioned project budget drafts, and an annual summary of scoped draft totals. Migration `2026_12_11_190000_create_engineering_budget_drafts.php` separates stable line identities from versioned amounts. Server-side Brick Math computes IDR subtotals with the development rounding rule. This covers part of AC07 and the draft prerequisites for AC08–AC09. Submission and review remain pending, and D11 and D15 remain open for the related annual and approval rules. [Budget draft decisions](decisions/ADR-007-budget-drafts.md) · [Roadmap checklist](ROADMAP_CHECKLIST.md)

The disposable PHP 8.3.37 checkout passed 19 Engineering feature tests with 360 assertions on SQLite. The tests exercise decimal rounding, overflow, idempotency, funding-year grouping, scoped access, foreign WBS rejection, stale versions, and protection of non-draft records. The new migration applied, rolled back, and reapplied on an empty SQLite fixture. Authenticated PHP CGI samples matched the contract for all six new operations. Route coverage passed for 47 operations. Frontend build, TypeScript, Vite+ format and lint, and Composer platform checks passed with the installed locks. The current session could not connect to MariaDB. Browser acceptance and applying the update to the live dev checkout remain pending.

P4 now has version-checked submission, Analyst review, and cloning the latest returned version into a new draft. Migration `2026_12_11_200000_add_engineering_budget_review.php` adds revision versions, submitter metadata, predecessor links, and append-only review history. The queue omits the Analyst's own submissions. Recommended budgets enter `pending_approval`. AC07 remains partial until final approval and revisions of approved budgets are implemented. D11 and D15 are open. [Budget review decisions](decisions/ADR-008-budget-review.md)

The disposable PHP 8.3.37 checkout passed 21 Engineering feature tests with 423 assertions on SQLite. Tests cover stale submissions, idempotent retries, locked submitted lines, cross-project history, self-review denial, required return notes, and preserved earlier amounts after a new draft is edited. The migration applied and rolled back on an isolated schema, then reapplied over a pre-existing draft. Authenticated PHP CGI samples validated six new operations. Route coverage passed for 53 operations. Frontend build, TypeScript, format, lint, and Composer platform checks passed. Applying the update to the dev checkout and testing MariaDB and browser acceptance remain pending.

P5 advances AC10 with scoped SPP registration, versioned edits before handoff, private evidence, and an idempotent handoff that enters the Analyst queue once. Migration `2026_12_11_210000_create_engineering_spp.php` adds headers, items, and one handoff record per SPP. Only budget codes in the latest approved project RAB are selectable. Tests use an approved RAB fixture while D11 and D15 are open. [SPP decisions](decisions/ADR-009-spp-registration.md)

The disposable PHP 8.3.37 checkout passed 23 Engineering feature tests with 497 assertions on SQLite. The migration applied, rolled back, and reapplied on an empty fixture. Tests covered invalid and foreign budget codes, rollback of partial item writes, wrong-document rejection, scope and status checks, and repeated handoffs. Authenticated PHP CGI samples matched the contract for all seven new operations and exercised a real ClamAV scan, binary download, and handoff replay. Route coverage passed for 60 operations. Frontend build, TypeScript, format, lint, and Composer platform checks passed. Installation in dev, MariaDB, browser acceptance, and the live ClamD/FPM path remain pending.

## P5 SPP corrections and follow-up

Migration `2026_12_11_220000_create_engineering_spp_history.php` adds append-only records for corrections and Analyst follow-ups. Engineering Administrator corrections require a reason and private proof. Each entry retains the original and changed data, the actor, and the resulting version. The handoff date and proof remain available. Analyst follow-ups can target the entire SPP or an active item. Logged item names remain readable after correction. AC11 still requires split-PO allocation, fulfillment status, and quantity checks against active allocations. Cancellation of an entire SPP remains pending. [SPP decisions](decisions/ADR-009-spp-registration.md)

The disposable PHP 8.3.37 checkout passed 25 Engineering feature tests with 605 assertions on SQLite. Migration rollback and upgrade preserved the existing SPP, item, and handoff in a populated fixture. Authenticated PHP CGI requests verified all four new operations against the draft contract, including a real ClamAV scan, binary download, idempotent replay, and role checks. The route contract covers 64 operations. Composer validation and platform checks, PHP lint, npm dependency tree, frontend build, TypeScript, format, and lint passed with the existing dependency locks.

MariaDB and browser acceptance were unavailable in this session. The environment denied the MariaDB socket and loopback connections and blocked headless Chromium at startup. The development checkout and live ClamD/PHP-FPM path were left pending.

## P5 cancellation and fulfillment with P6 official PO recording

Migration `2026_12_11_230000_create_engineering_spp_fulfillment.php` adds versioned cancellation evidence, official PO headers, lines, and allocations. Engineering Administrator can record cancellation when an SPP has no PO allocations. Analyst can record official PO evidence and allocate quantities and document amounts across SPPs and projects. Each allocation retains its budget-line reference. The SPP detail derives waiting, partial, or full per item, and the queue shows SPPs with outstanding demand. Corrections protect allocated quantities, units, and budget codes. This advances AC10–AC12 in the source package. [SPP workflow](decisions/ADR-009-spp-registration.md) · [PO recording](decisions/ADR-010-po-recording.md)

The disposable PHP 8.3.37 checkout passed `php artisan test tests/Feature/Engineering` with 29 tests and 747 assertions using the in-memory SQLite test adaptation. Cases cover authorization, split and shared POs, quantity and document amount reconciliation, stale versions, idempotent replay, cancellation evidence and history, and transaction rollback with private file cleanup. On a separate SQLite fixture, the migration applied, rolled back, and reapplied with a pre-existing SPP item intact. Authenticated PHP CGI requests matched the draft contract for the four new operations and sampled SPP and audit responses. That run used real ClamAV, multipart replay, and download authorization. Route and method coverage passed for 68 operations. PHP lint for 75 overlay files, Pint for the new PHP files, shell syntax, Composer validation and platform checks, the installed npm dependency tree, Vite+ format and lint checks, TypeScript, and the frontend build passed.

The sandbox denied an isolated MariaDB 10.11.10 instance permission to bind its Unix socket and blocked headless Chromium startup. Dedicated MariaDB integration and concurrency, browser acceptance, and live ClamD/PHP-FPM remain pending. Composer and npm advisory refreshes failed on registry DNS. The development checkout and shared databases were untouched. D11 and D15 still gate RAB approval and annual ceiling rules. D16 still gates financial posting and PO revision and cancellation. The roadmap estimates 18 of 44 groups complete, about 41%. The P5 acceptance group stays open until AC10–AC11 are accepted in dev. [Roadmap checklist](ROADMAP_CHECKLIST.md)

## P6 material receipts and returns

Migration `2026_12_12_000000_create_engineering_material_receipts.php` adds receipt and return documents, line items tied to PO allocations, and private evidence. Project Members submit receipts or returns, assigned Leaders verify or reject, and Engineering Administrators can add archive attachments after verification. This implements the quantity workflow in AC15 under the proposed D12 development roles. Project delivery shows waiting, partial, and full quantities by allocation. A verified return restores outstanding quantity against the same PO and references the original verified receipt. The project panel shows technical fields for that project's allocations. [Receiving decisions](decisions/ADR-011-material-receipts.md)

In the disposable PHP 8.3.37 checkout, the Engineering suite passed 31 tests with 852 assertions using the in-memory SQLite adaptation. The tests covered shared PO scope, private document access, idempotent replay, over-receipt at verification, return limits, rejection, self-verification denial, and archive versioning. The migration applied, rolled back, and reapplied in a populated SQLite fixture while retaining the existing PO and allocation. Authenticated PHP CGI exercised the five new operations, sampled response schemas, real ClamAV scanning, retained proof and archives, and verified quantities after a return. Route and method coverage passed for 73 operations. PHP lint for 83 overlay files, Pint on new PHP files, script syntax, Composer manifest and platform checks, the npm dependency tree, Vite+ checks for 71 frontend files, TypeScript, and the frontend build passed.

MariaDB and browser acceptance remain pending because the sandbox denied the disposable MariaDB Unix socket and blocked Chromium startup. Composer and npm advisory refreshes failed on registry DNS. Live ClamD/PHP-FPM acceptance remains pending. Changes were verified in temporary fixtures with no development deployment or shared database migration. Estimate remains 18 of 44 groups, about 41%, because the P6 group also includes Actual Cost and remaining budget, which depend on D16. D11 and D15 remain pending for annual ceilings and RAB approval. [Roadmap checklist](ROADMAP_CHECKLIST.md)

## P6 purchase order delivery estimates

Migration `2026_12_12_010000_create_engineering_delivery_updates.php` stores versioned ETA changes per PO allocation. Engineering Analyst records, revises, or clears an ETA. Project delivery shows the latest ETA, scoped history, and overdue status based on Asia/Jakarta dates and remaining verified quantities. Verified receipts close outstanding delivery, and verified returns can reopen it. This completes the ETA follow-up data for the AC15 development workflow. [Delivery estimate decisions](decisions/ADR-012-delivery-estimates.md)

The disposable PHP 8.3.37 Engineering suite passed 33 tests with 941 assertions using the in-memory SQLite adaptation. Tests checked shared PO project scope, actor permissions, version conflicts, idempotent replay, cleared estimates, and the overdue status across receipt and return verification. The migration applied, rolled back, and reapplied on a populated SQLite fixture. PHP CGI validated sampled responses from the two new operations and verified that an existing receipt and return still contribute to delivery quantity. Route and method coverage passed for 75 operations. PHP lint for 87 overlay files, Pint on affected PHP files, shell syntax, Composer manifest and platform checks, npm dependency tree, Vite+ checks for 72 frontend files, TypeScript, and the frontend build passed.

The sandbox denied the disposable MariaDB Unix socket and blocked headless Chromium startup. MariaDB integration and concurrency, browser acceptance, and live PHP-FPM remain pending. Composer and npm advisory refreshes failed on registry DNS. The work stayed in the source package and disposable copies. The roadmap estimate remains 18 of 44 groups, around 41%. D16 still gates financial posting, PO revision and cancellation, Actual Cost, and remaining budget. D11 and D15 still gate annual ceilings and RAB approval. [Roadmap checklist](ROADMAP_CHECKLIST.md)

## P7 technical project asset register

Migration `2026_12_12_020000_create_engineering_asset_register.php` adds project asset impact, technical asset records and improvements, correction history, and scoped private evidence. The assigned Project Leader records impact in the development workflow. Fixed Asset officers can register against those projects, choose WBS from the same project, and verify records made and edited by other officers. An improvement can refer to a verified asset from another eligible project. The source identity is visible only within the reader's source project scope. This advances the project-link and access portions of AC17. PO cost eligibility, allocation limits, and reconciliation remain pending D16. [Asset register decisions](decisions/ADR-013-project-asset-register.md)

The disposable PHP 8.3.37 Engineering suite passed 36 tests with 1052 assertions using the in-memory SQLite adaptation. New tests cover impact designation and scope, duplicate asset codes, foreign WBS rejection, immutable verification and evidence, idempotent replay, revision history, and masking the source of a cross-project improvement. The migration applied, rolled back, and reapplied on a populated SQLite fixture. Authenticated PHP CGI exercised the ten new operations against sampled response schemas, checked real ClamAV scanning and private downloads, and confirmed the fixture's delivery data remained available. Route and method coverage passed for 85 operations. PHP lint for 97 overlay files, Pint on affected PHP files, shell syntax, Composer manifest and platform checks, the npm dependency tree, Vite+ checks for 73 frontend files, TypeScript, and the frontend build passed.

MariaDB integration and concurrency and browser acceptance remain pending because the sandbox denied the isolated MariaDB socket and blocked Chromium startup. Live PHP-FPM and ClamD acceptance remains pending. Composer and npm advisory refreshes failed on registry DNS. Changes were verified in disposable copies. The roadmap estimate is 19 of 44 groups, approximately 43%. D11 and D15 remain open for annual ceilings and RAB approval. [Roadmap checklist](ROADMAP_CHECKLIST.md)

## P8 technical testing, UAT, and punch list

Migration `2026_12_12_030000_create_engineering_testing_and_uat.php` adds technical results with a confirmed criteria snapshot, Client UAT publications and decisions, and punch findings with versioned proof and repair history. Leaders verify independently recorded tests and publish accepted results for the project's Client. Failed UAT atomically records findings. An unsuccessful repair review reopens the item, and verified repair closes it. UAT resubmission requires a test recorded after the failed decision and closure of critical findings. The scoped readiness endpoint checks the latest UAT, open critical findings, and technical asset requirements. This advances AC18. BAST and project status transitions remain pending. [Testing and UAT decisions](decisions/ADR-014-project-testing-and-uat.md)

The disposable PHP 8.3.37 Engineering suite passed 38 tests with 1162 assertions using the in-memory SQLite adaptation. Tests covered independent verification, scope and proof checks, UAT failure and replay, punch assignment, repair rejection and proof replacement, retest validation, and readiness. The migration applied, rolled back, and reapplied on a populated SQLite fixture. Authenticated PHP CGI exercised the 15 new operations against sampled response schemas, including private ClamAV evidence, UAT replay, and preservation of the existing verified asset. Route and method coverage passed for 100 operations. PHP lint for 110 overlay files, Pint on affected PHP files, shell syntax, Composer validation and platform checks, installed npm dependencies, Vite+ checks for 74 frontend files, TypeScript, and the frontend build passed.

MariaDB integration and concurrency and browser acceptance were blocked by the sandbox socket and Chromium restrictions. Live PHP-FPM acceptance remains pending. Composer and npm advisory refreshes failed on registry DNS. The work used disposable copies and fixtures. The roadmap estimate is 20 of 44 groups, approximately 45%. D11 and D15 remain pending for annual ceilings and RAB approval, D16 for PO posting and cost allocation, and D15 and D17 for BAST signers and the signing SOP. [Roadmap checklist](ROADMAP_CHECKLIST.md)

## P8 handover requests and technical BAST drafts

Migration `2026_12_12_040000_create_engineering_bast_drafts.php` adds versioned handover requests, draft versions, review decisions, and per-version private attachments. The assigned Leader can submit a handover after passed UAT, resolved critical findings, and a complete asset determination. The request captures the confirmed project scope, Client UAT summary, and technical assets. EA prepares or revises the draft. The Leader verifies or returns the version prepared by another account. Draft preparation and technical verification recheck the current prerequisites and snapshot. Changes to the source basis require a new handover request with a reason. This advances AC18. Release, PDF finalization, signatures, archival, and project lifecycle changes remain pending. [BAST draft decisions](decisions/ADR-015-bast-draft-preparation.md)

The disposable PHP 8.3.37 Engineering suite passed 41 tests with 1266 assertions using the in-memory SQLite adaptation. Tests covered missing readiness prerequisites, scope, project and document version conflicts, draft numbering, idempotent replay, return and revision, private files scoped to each version, and independence of the reviewer. The migration applied, rolled back, and reapplied on a populated SQLite fixture. Authenticated PHP CGI exercised eight new operations and checked sampled response schemas, private ClamAV evidence, retained history, and preservation of project status. Route and method coverage passed for 108 operations. PHP lint for 119 overlay files, Pint on affected PHP files, shell syntax, Composer validation and platform checks, installed npm dependencies, Vite+ checks for 75 frontend files, TypeScript, and the frontend build passed.

MariaDB integration and concurrency and browser acceptance remain pending because the sandbox denied the isolated MariaDB socket and blocked Chromium startup. Live PHP-FPM and ClamD acceptance remain pending. Composer and npm advisory refreshes failed on registry DNS. The work used disposable copies and fixtures. The roadmap estimate remains 20 of 44 groups, approximately 45%, because the BAST group includes release and signing. D15 and D17 remain pending for release and signing, alongside D11 and D15 for RAB and D16 for finance. [Roadmap checklist](ROADMAP_CHECKLIST.md)

## P9 operational dashboard and procurement aging report

The source package now exposes a role-scoped operational dashboard and a Procurement aging report with authenticated CSV export. Dashboard counts use the same scoped queries as their corresponding queues. The report is a current snapshot dated in Asia/Jakarta, filtered by project, handoff date, and follow-up status. It counts only currently outstanding SPP items, derives the next action from the latest applicable follow-up log, excludes fully allocated items, and protects spreadsheet text from formula execution. It does not reconstruct historical quantities. Financial indicators remain gated by D16. See [ADR-016](decisions/ADR-016-operational-reporting.md).

The disposable PHP 8.3.37 Engineering suite passed 44 tests with 1422 assertions using the in-memory SQLite adaptation. Coverage includes dashboard role scoping and date rollover, report filters and item-level follow-ups, current outstanding demand, CSV cache headers and formula escaping, reminder deduplication, recipient separation, read-state replay, current access scope, and stale reminder removal. The focused SPP suite passed 14 tests with 628 assertions. Route/method coverage passed for all 114 operations. PHP lint passed for 128 overlay files. Targeted Vite+ checks for the five changed UI/API files, TypeScript, and the frontend production build passed. The full Vite+ repository check reports formatting issues across source specifications and untouched files; changed UI/API files and updated package documents pass targeted formatting.

MariaDB integration/concurrency, browser acceptance, PHP-FPM and live ClamD remain unverified in this environment. Previous isolated MariaDB socket and Chromium startup attempts were blocked by sandbox restrictions. Composer/npm advisory refreshes require registry DNS that is unavailable here. No deployment to dev or migration on a shared database was performed. The estimate is 21 of 44 groups, approximately 48%, with the report/export group complete and dashboard KPI work still partial. D11/D15 remain open for RAB rules and approval, D16 for financial posting/cost allocation, and D15/D17 for BAST release and signatures.

### P9 incremental due follow-up reminders

A daily scheduler entry at 08:00 Asia/Jakarta runs the `engineering:notifications:procurement-follow-ups` command. It finds each active Analyst's currently due SPP follow-ups through the same project-scoped aging query as the report. It writes only private in-app reminders, uses a unique recipient/event key for retry safety, and exposes unread notifications plus an idempotent read command. Reminder rows stop appearing when a newer follow-up moves the next date or the SPP no longer has outstanding items. No message or action is sent to external Procurement. The command and service return without writing unless the app is in local/testing and the development workflow is enabled. Other lifecycle notifications, queue worker deployment, and notification SLA approval remain open.

The new notification migration applied, rolled back, and reapplied on an isolated populated SQLite fixture. The scheduler command is covered by the focused suite and remains guarded to local/testing with the development workflow enabled. Roadmap completion remains 21 of 44 groups until the wider notification acceptance is complete.

## P3 / P9 · Pemeriksaan kesiapan trial

Manager dapat mengganti Leader proyek terdaftar dengan versi proyek dan alasan. Akses proyek dan permintaan asal mengikuti penugasan baru. Leader dapat menyimpan versi kurva jadwal eksplisit setelah scope dikonfirmasi. Ringkasan internal menghitung rencana per tanggal Jakarta dan deviasi, termasuk selisih negatif di bawah satu poin. Versi sebelumnya tetap tersimpan. Form kandidat dan daftar notifikasi mendukung pagination. Kontrak laporan SPP telah diselaraskan. Updater mengambil migrasi notifikasi dan baseline dari inventaris berkasnya. [Perencanaan dan asumsi interpolasi](decisions/ADR-006-project-planning.md) · [Checklist trial](TRIAL_READINESS.md)

Pada checkout sementara dengan PHP 8.3.37, `artisan test tests/Feature/Engineering` lulus **47 tes dengan 1.498 assertion** pada SQLite in-memory. Hanya checkout sementara menggunakan adaptasi trait SQLite. Trait dalam paket memerlukan MariaDB khusus testing. Tes fokus kurva lulus dengan 32 assertion. Migrasi diterapkan, di-rollback satu langkah, dan diterapkan kembali pada berkas SQLite baru. Daftar runtime dan kontrak cocok pada **118 operasi**. PHP lint lulus pada 135 berkas aplikasi dan skrip paket. Sintaks skrip shell, validasi Composer, persyaratan platform, pohon dependensi npm, format dan lint pada 82 berkas frontend, TypeScript, serta build Vite lulus.

Larastan level 1 pada direktori app, database, dan routes menyisakan dua saran terkait penghitungan collection pada HandoverReadiness dan WorkPlan. Kedua query memilih dan mengunci baris saat memvalidasi transaksi. Perilaku penguncian di MariaDB masih perlu dibuktikan. Audit dependensi Composer/npm gagal menghubungi registry karena DNS. Sandbox menolak socket MariaDB sementara dan startup Chromium. Uji browser, MariaDB serentak, FPM dan jalur ClamD live masih terbuka. Pemeriksaan ini memakai paket sumber dan salinan sementara. Roadmap tetap 21 dari 44 kelompok karena acceptance P3 di lingkungan target masih terbuka.

Daftar anggota dan pencabutan berversi tersedia bagi Leader. Pengujian menghentikan akses proyek dan pengiriman progres oleh mantan anggota sambil mempertahankan tugas dan audit. Pemeriksaan awal seluruh starter dan Engineering menemukan 22 kegagalan sesi pada objek akun yang baru dibuat. Provider kini menetapkan nilai awal aktif dan versi saat membuat objek sesuai default skema, dengan mempertahankan nilai yang diberikan pemanggil. Uji ulang autentikasi, profil, keamanan, dan dashboard lulus 38 tes dengan 141 assertion. Quality gate memeriksa nama database aktif dan versi MariaDB sebelum menjalankan seluruh suite.

Suite akhir gabungan starter dan Engineering lulus **87 tes dengan 1.641 assertion**. Dari jumlah itu, 47 tes dengan 1.498 assertion berasal dari suite Engineering, yang juga dijalankan tersendiri. Tes penghapusan profil membuktikan bahwa akun yang sudah dirujuk riwayat tetap login dengan peran dan token utuh. Jalur penghapusan akun tanpa referensi masih lulus uji starter. Pengujian PHP CGI terautentikasi pada salinan fixture terisi memeriksa empat operasi baru, contoh respons terhadap kontrak, deviasi progres, pemisahan snapshot Client, serta akses sesudah pencabutan Member dan penggantian Leader.

Pemeriksa kontrak memvalidasi 118 operasi, keunikan ID operasi, parameter path yang wajib, serta 1.130 referensi lokal. Pengujian negatif memodifikasi salinan kontrak dan mendeteksi ID ganda, parameter path hilang, dan referensi yang putus. Simulasi baca-saja daftar updater pada checkout dev memverifikasi 146 jalur berkas, termasuk 16 migrasi pembaruan, dan mempertahankan empat dokumen lokal. Skrip penerapan tidak dijalankan.

## 13 Desember 2026 · Identitas, perbandingan RAB, dan notifikasi tugas

Master departemen kini memiliki status dan versi. Migrasi menghubungkan nama departemen pengguna lama dan form akun memilih departemen aktif. Konfigurasi ENGINEERING_MFA_ROLES dapat mewajibkan tantangan Fortify untuk role yang ditetapkan pada development. Tes meliputi login dengan recovery code, penolakan token lama, penerbitan token setelah tantangan, dan pembatalan bukti setelah secret MFA dihapus. Default daftar role kosong sampai kebijakan ditetapkan.

Ringkasan RAB menyertakan nilai versi asal dan delta desimal dengan filter tahun yang sama. Notifikasi tugas mencakup penugasan, pengajuan laporan, verifikasi, serta pengembalian. Inbox memeriksa scope saat dibaca dan menyembunyikan data setelah pencabutan anggota. Panel notifikasi tugas mendukung pagination, retry, dan tandai dibaca. Lihat ADR-018.

Pada checkout sementara /tmp/engiboard-stage-checkout, suite starter dan Engineering lulus 90 tes dengan 1.691 assertion pada SQLite in-memory. Trait paket tetap mensyaratkan MariaDB khusus testing. Migrasi departemen dan notifikasi diterapkan, di-rollback dua langkah, lalu diterapkan kembali pada SQLite baru. Pemeriksaan kontrak lulus 123 operasi dan 1.172 referensi lokal. PHP lint lulus 142 berkas. Sintaks shell lulus. Format dan lint pada 84 berkas frontend, TypeScript, serta build lulus. Build melaporkan peringatan font fallback opsional dari starter.

Checkout sementara sebelumnya hilang sehingga dibuat ulang dari dependensi checkout dev tanpa menyalin .env. Pengujian awal memerlukan kunci enkripsi fixture, lalu suite lengkap diulang dan lulus. Dev, database bersama, dan domain trial belum menerima perubahan ini. MariaDB, konkurensi, browser, FPM, ClamD live, dan audit dependency registry terkini belum diuji pada revisi ini. Estimasi roadmap tetap 21/44 karena kelompok acceptance belum ditutup. D11/D15/D16/D17 dan daftar role MFA produksi masih menunggu keputusan. Pengembangan notifikasi alur lain dan kontrak runtime masih terbuka.

## 13 Desember 2026 · Notifikasi alur permintaan Client

Inbox permintaan Client mencakup pengajuan untuk verifikasi, keputusan Manager, pengembalian, penundaan, pelanjutan review, penugasan Leader, dan registrasi proyek. Penerima dipilih berdasarkan izin dan cakupan permintaan. Pemohon menerima keputusan serta konfirmasi registrasi, dan aktor aksi dikecualikan. Daftar serta tandai dibaca memeriksa akses terkini. Mutasi permintaan dan notifikasi tersimpan dalam transaksi yang sama. UI memakai kembali panel notifikasi dengan pagination dan retry. [ADR-019](decisions/ADR-019-request-notifications.md)

Tes fokus lulus satu tes dengan 18 assertion. Migrasi diterapkan, di-rollback satu langkah, lalu diterapkan kembali pada SQLite baru. Kontrak cocok dengan 125 operasi dan 1.188 referensi lokal. PHP lint mencakup 145 berkas. TypeScript, format/lint 84 berkas frontend, dan build lulus. Suite pertama sempat memulai pemeriksaan halaman sebelum build menghasilkan manifest Vite, sehingga tujuh tes halaman gagal. Suite lengkap dijalankan ulang sesudah build.

Pengujian berlangsung pada checkout sementara dengan adaptasi SQLite in-memory. Trait paket tetap mensyaratkan MariaDB khusus testing. MariaDB, konkurensi, browser, FPM, dan jalur ClamD live belum diuji pada revisi ini. Perubahan tetap di paket sumber. Notifikasi modul finansial, aset, UAT, dan BAST serta kontrak runtime dan uji klien lama masih terbuka. D11/D15/D16/D17 tetap menunggu keputusan. Estimasi roadmap tetap 21 dari 44 kelompok, sekitar 48%.

Suite akhir setelah build lulus 91 tes dengan 1.709 assertion. Composer validate --strict dan check-platform-reqs juga lulus. Pembaruan installer memasukkan migrasi dan riwayat hash berkas sebelumnya. Refresh audit kerentanan dependency belum dijalankan pada revisi ini.

## 13 Desember 2026 · Notifikasi pengajuan dan hasil review RAB

Pengajuan RAB memberi notifikasi kepada Analyst aktif yang berhak mereview proyek. Pengembalian dan rekomendasi memberi notifikasi kepada Leader yang sedang ditugaskan. Pencatatan berada dalam transaksi perubahan RAB dan review. Inbox serta status dibaca memeriksa kembali izin, scope proyek, dan penugasan terkini. Peran Analyst yang dicabut atau pergantian Leader menyembunyikan notifikasi sebelumnya dari pengguna terkait. UI memakai kembali komponen notifikasi. [ADR-020](decisions/ADR-020-budget-notifications.md)

Suite fokus BudgetDraftTest lulus empat tes dengan 141 assertion, mencakup pengajuan dan review, replay, read state, akses pengguna lain, pencabutan role, dan pergantian Leader. Migrasi notifikasi RAB diterapkan, di-rollback satu langkah, dan diterapkan kembali pada SQLite sementara. Kontrak cocok dengan 127 operasi serta 1.204 referensi lokal. PHP lint lulus 148 berkas. Sintaks shell, TypeScript, format/lint 84 berkas frontend, dan build lulus. Build memiliki peringatan font fallback opsional starter.

Pengujian menggunakan checkout sementara dan adaptasi SQLite in-memory. Trait paket tetap memerlukan MariaDB engineering_test. MariaDB, konkurensi, browser, FPM, ClamD live, dan refresh audit dependency belum dijalankan pada revisi ini. Penerapan ke dev dan database bersama tetap terbuka. D11/D15/D16/D17 belum berubah. Notifikasi PO, aset, UAT, BAST, kontrak runtime, dan uji klien lama masih terbuka. Estimasi roadmap tetap 21/44, sekitar 48%, karena kelompok acceptance belum ditutup.

Suite gabungan starter dan Engineering pada revisi ini lulus 91 tes dengan 1.728 assertion. Semua perubahan disimpan dalam source package, termasuk migrasi, kontrak, tes, dokumen keputusan, updater, dan checksum.

## 13 Desember 2026 · Notifikasi penerimaan dan retur material

Pencatatan dokumen penerimaan atau retur kini memberi notifikasi kepada Leader aktif proyek. Hasil verifikasi atau penolakan memberi notifikasi kepada Member pencatat yang masih memiliki akses. Penulisan berada dalam transaksi workflow. Inbox dan tandai dibaca mengulang pemeriksaan penerima, role, permission, scope dokumen, keanggotaan, serta Leader aktif. UI menggunakan kembali panel notifikasi dengan label dan nomor dokumen penerimaan atau retur. [ADR-021](decisions/ADR-021-receipt-notifications.md)

Tes fokus penerimaan dan retur lulus satu tes dengan 91 assertion. Pengujian memeriksa replay, pembacaan idempoten, status belum dibaca, akses pengguna lain, pencabutan keanggotaan, serta pergantian Leader. Migrasi notifikasi penerimaan diterapkan, di-rollback satu langkah, dan diterapkan kembali pada SQLite sementara. Kontrak cocok dengan 129 operasi dan 1.220 referensi lokal. Parameter per_page yang didukung inbox tugas, permintaan, RAB, dan penerimaan juga telah didokumentasikan.

PHP lint lulus 151 berkas. Sintaks shell, TypeScript, format/lint 84 berkas frontend, dan build lulus. Build masih memiliki peringatan font fallback opsional starter. Pengujian memakai checkout sementara dan adaptasi SQLite in-memory. Trait paket tetap mensyaratkan MariaDB khusus engineering_test. MariaDB, konkurensi, browser, FPM, ClamD live, dan audit dependency terkini belum dijalankan pada revisi ini. Penerapan ke dev dan database bersama masih terbuka.

Notifikasi PO, aset, UAT, dan BAST serta kontrak runtime dan uji klien lama masih terbuka. D11/D15/D16/D17 belum berubah. Progres roadmap tetap 21/44, sekitar 48%, karena kelompok acceptance belum ditutup.

Suite akhir gabungan starter dan Engineering lulus 91 tes dengan 1.748 assertion. Updater memuat migrasi notifikasi penerimaan dan riwayat hash berkas sebelumnya. Integritas paket diperbarui setelah dokumentasi dan kontrak selesai.

## Target 23–24 · Notifikasi lintas modul dan pengingat pengiriman

Inbox proyek kini mencakup 24 peristiwa PO proyek, handoff SPP, rekomendasi RAB, aset, pengujian teknis, UAT, temuan, serta draf BAST. Peristiwa yang memerlukan tindakan mengikuti role, permission, pemisahan tugas, dan hubungan proyek/dokumen terkini. Manager mendapat informasi rekomendasi RAB dan kesiapan teknis draf BAST. Notifikasi tidak mengaktifkan persetujuan final.

Pengingat pengiriman terlambat mengikuti ETA terbaru dan kuantitas penerimaan/retur yang sudah diverifikasi. Jadwal pukul 08.00 Asia/Jakarta hanya berjalan pada workflow local/testing. Kunci penerima/peristiwa mencegah duplikasi, dan pengingat disembunyikan sesudah pemenuhan atau perubahan ETA. Badge menjumlahkan seluruh inbox. [ADR-022](decisions/ADR-022-workflow-notifications.md)

Tes fokus modul terkait lulus 26 tes dengan 1.142 assertion. Suite lengkap starter dan Engineering lulus 91 tes dengan 1.776 assertion pada SQLite in-memory di checkout sementara. Tes memeriksa penerima UAT, punch list, aset, BAST, PO, replay, pembacaan privat, serta deduplikasi dan penyembunyian pengingat pengiriman setelah terpenuhi. Migrasi workflow inbox diterapkan, di-rollback satu langkah, dan diterapkan kembali pada SQLite baru. Kontrak cocok dengan 131 operasi dan 1.236 referensi lokal. PHP lint lulus 154 berkas. Sintaks shell, TypeScript, format/lint 84 berkas frontend, dan build lulus. Peringatan font fallback opsional starter tetap muncul.

Percobaan MariaDB mandiri menggunakan datadir baru di /tmp gagal pada bind Unix socket dengan Operation not permitted. Chromium headless juga gagal pada sandbox_host_linux.cc dengan Operation not permitted. Percobaan tidak menggunakan database bersama. MariaDB/konkurensi, browser, FPM dan ClamD live, audit dependency terkini, serta acceptance dev masih terbuka. Trait paket tetap memerlukan MariaDB engineering_test. Generator kontrak runtime dan uji klien lama juga masih terbuka.

Kelompok implementasi notifikasi P9 selesai untuk seluruh alur yang sudah tersedia dan mengangkat progres ke 22/44, 50%. Acceptance runtime tetap berada dalam kelompok P9 berikutnya dan P10. Target 23–24 belum tercapai. Kelompok P3 dan P5 yang dapat menambah dua kelompok berikutnya memerlukan pengujian target yang terhalang sandbox dan instruksi penerapan dev. D11/D15/D16/D17 masih terbuka untuk RAB resmi, posting PO, rekonsiliasi aset, KPI finansial, dan BAST final. Perubahan tersimpan pada source package tanpa penerapan dev atau migrasi database bersama.

## Penguatan acceptance P3/P5 · Sesi web, CSRF, dan token API

Quality gate kini menjalankan build frontend sebelum suite starter dan Engineering. Urutan sebelumnya dapat membuat tes halaman pada checkout bersih gagal karena manifest Vite belum tersedia. Preflight konfigurasi dan identitas database MariaDB engineering_test tetap dilakukan sebelum tes.

Tiga tes regresi tambahan memakai kernel HTTP Laravel. Jalur sesi web Client Request dan SPP menjalankan middleware pencegahan pemalsuan request dengan pemeriksaan token aktif dalam tes. Mutasi tanpa token atau dengan token salah ditolak. Mutasi valid tetap memeriksa versi, replay, dan scope. Jalur SPP dengan token Sanctum sebenarnya memeriksa pencatatan, replay, pembacaan oleh Leader, penolakan pengguna lain, serta revokasi token sebelum replay. RAB disetujui yang digunakan tetap berlabel fixture sesuai D11/D15. Penggantian aktor dalam satu proses tes mereset guard autentikasi agar setiap request mengevaluasi identitas yang sesuai.

Tes fokus lulus tiga tes dengan 24 assertion. PHP lint lulus 155 berkas. Sintaks seluruh skrip shell lulus, dan pemeriksaan urutan memastikan build dilakukan sekali sebelum artisan test serta guard database khusus tetap mendahului suite. Updater menyertakan helper CSRF dan riwayat hash quality gate sebelumnya.

Tes menggunakan checkout sementara dengan SQLite in-memory. Trait paket tetap memerlukan MariaDB khusus testing. Skrip verify.sh lengkap belum dijalankan karena memerlukan database MariaDB dan audit registry pada lingkungan target. Frontend tidak memiliki perubahan fungsional pada revisi ini. Tes ini melengkapi pemeriksaan request HTTP, sementara browser nyata, dua sesi browser, serta konkurensi MariaDB tetap terbuka. Roadmap tetap 22/44, 50%. Target 23–24 masih menunggu acceptance P3 dan P5 pada runtime target.

Suite akhir gabungan starter dan Engineering lulus 94 tes dengan 1.800 assertion pada SQLite sementara. Kontrak tetap 131 operasi. Source package, updater, dan manifest telah diperbarui.

## Penyiapan checkout dev untuk trial langsung

Atas instruksi pengguna, checkout lengkap terbaru disiapkan pada /www/wwwroot/project-management/dev. Lokasi dev lama di /home/indosoftpedia/engineering-dev hanya dapat dibaca oleh sesi ini. Source dan dependensi lama menjadi dasar checkout baru, lalu seluruh overlay terbaru disalin. Lingkungan privat disalin dengan mode 600, kunci aplikasi dipertahankan, workflow local diaktifkan, APP_DEBUG=false, dan cookie sesi diberi nama khusus. Private storage ikut disalin. Cache konfigurasi, view/sesi file hasil runtime, public hot marker, dan build lama dikecualikan.

Seluruh 198 berkas overlay sebelum penambahan runbook cocok pada pembandingan checksum. Composer dump-autoload, validate --strict, check-platform-reqs, TypeScript, format/lint 84 berkas frontend, serta build baru lulus pada checkout ini. Kontrak runtime tersedia untuk 131 operasi. Build menampilkan peringatan font fallback opsional starter.

Percobaan menjalankan serve-dev.sh pada 127.0.0.1:8000 gagal membuka port dari sandbox. Konfigurasi tunnel pada bootstrap checkout baru telah disiapkan dengan URL proses https://project.engiboard.web.id. Migrasi engineering_dev, backup database, seeding pada database bersama, serta pengujian langsung belum dijalankan. Persetujuan migrasi telah ditanyakan terpisah. Pengguna perlu menjalankan proses melalui SSH biasa karena pembatasan transport sesi ini. [Panduan trial Ubuntu Server](DEV_TRIAL_SETUP.md)

Pemindahan source ini tidak menutup acceptance MariaDB/browser. Roadmap tetap 22/44, 50%. Fixture approved RAB untuk tes otomatis tidak ditanam pada engineering_dev. Trial fungsi hilir SPP memerlukan penyiapan fixture berlabel atau keputusan persetujuan RAB yang masih terbuka.

## Trial manual menggunakan database testing

Instruksi terbaru pengguna mempertahankan workspace /www/wwwroot/project-management untuk pengembangan dan menetapkan database testing untuk trial langsung. Checkout aplikasi tetap berada di subdirektori dev. Konfigurasi DB dan kunci aplikasi disalin dari .env.testing yang sudah disiapkan, dengan validasi round-trip tanpa mencetak kredensial. Konfigurasi sebelumnya disimpan secara privat. Konfigurasi yang dimuat Laravel adalah APP_ENV=local, DB_CONNECTION=mysql, DB_DATABASE=engineering_test, host lokal, workflow aktif, debug false, dan cookie/cache namespace khusus trial.

Flag ENGINEERING_TRIAL_DATABASE=true memilih engineering_test pada skrip serve/provision. Default checkout development sebelumnya tetap mengikuti flag konfigurasinya. Provider aplikasi kini memeriksa konfigurasi live sebelum boot suite MySQL dan menolak reset terhadap database yang ditandai untuk trial manual. Pemeriksaan negatif boot membuktikan penolakan terjadi sebelum koneksi atau reset. Pengujian otomatis dilakukan pada salinan terisolasi agar data trial pengguna terjaga.

Suite gabungan starter dan Engineering lulus 94 tes dengan 1.800 assertion pada SQLite sementara. PHP lint lulus 156 berkas. Sintaks skrip serve/provision lulus. Kontrak pada checkout trial tetap mencakup 131 operasi. Environment privat memakai mode 600.

Percobaan menjalankan provision-dev.sh sudah memakai target engineering_test, tetapi koneksi MariaDB gagal dengan kode 2002 sebelum migrasi dan seeding. Database bersama belum berubah. Akses server sebelumnya juga gagal membuka port pada sandbox. Pengguna perlu menjalankan provision dan serve melalui SSH yang memiliki akses transport lokal. [Panduan trial yang diperbarui](DEV_TRIAL_SETUP.md)

Keputusan ini menggantikan rencana penggunaan engineering_dev untuk trial manual. D11/D15/D16/D17 tetap terbuka. Penggunaan database testing belum membuktikan acceptance MariaDB, browser, atau pengujian kinerja. Roadmap tetap 22/44, 50%.

## 14 Desember 2026 · Pengalaman aplikasi yang terlihat

Pemeriksaan keluhan pengguna menemukan halaman / masih memakai welcome Laravel dan halaman workspace dibungkus AppLayout starter sekaligus memiliki navigasi internal. Rilis UI 2026.12.14-ui1 mengganti halaman pembuka dan login, mengecualikan workspace dari shell starter, serta menyediakan sidebar peran dan drawer seluler melalui Sheet. Formulir dan modul yang sudah tersedia memakai alur API yang sama. Administrator mendapat akses pengelolaan pengguna beserta penjelasan cakupan role. Footer menampilkan versi dari API /me.

Bootstrap diurutkan agar patch starter berjalan sebelum overlay UI. Pengujian pada arsip commit starter 528c23be248f19a316048a1f8fbe3f74d6c73807 membuktikan patch, penonaktifan registration, dan overlay UI berhasil. Default skrip serve/provision kini memilih project/dev jika tersedia dan mencetak checkout yang dipakai.

Suite gabungan lulus 94 tes dengan 1.801 assertion pada SQLite sementara. TypeScript, format/lint 84 berkas frontend, dan build lulus. PHP lint lulus 156 berkas serta sintaks skrip shell lulus. Sampel PHP CGI untuk / dan /login menghasilkan HTTP 200 dengan judul Engiboard dan entry JS hasil build. Jumlah operasi API tetap 131. Browser nyata belum dijalankan. Alat pembuka URL publik tidak dapat mengakses domain trial, sehingga tampilan yang diterima browser pengguna belum dapat dikonfirmasi dari sesi ini.

Source dan manifest aset baru dipasang di /www/wwwroot/project-management/dev. Source serta manifest sebelumnya disimpan di private storage; aset ber-hash lama dipertahankan bagi tab yang masih terbuka. Entry app berubah dari app-0f40bgv0.js menjadi app-BMO75V_S.js dan welcome berubah menjadi welcome-ChAtkUeX.js. Pemeriksaan CLI pada checkout trial memuat application_version=2026.12.14-ui1, DB engineering_test, dan flag manual trial aktif. Perubahan ini tidak menjalankan migrasi atau reset database. Progres roadmap tetap 22/44 karena acceptance runtime masih terbuka.


### Riwayat checkpoint WIP 15 Desember 2026 · target 28–30

Sesi `20261214T235247Z-741a988e`: backend final BAST/arsip, penutupan D24 dan dashboard finansial dikerjakan. Tes target aktual 8/155 PASS di MariaDB privat; UI/kontrak/full QA belum selesai. Progres resmi tetap 27/44 sampai acceptance source lengkap. Trial tidak dimigrasikan/reset.

WIP checkpoint lanjutan: UI/kontrak tersedia; target17/329, build/TypeScript/lint 106/28SSR, kontrak 179/1711, PHP lint 39/Pint dan helper15 PASS. Suite penuh terakhir sedang berjalan; progres resmi belum dinaikkan. Browser/FPM dan schema trial belum diterapkan.


## Sesi penyiapan tugas Packing ICA · 15 Desember 2026

- Sesi `20261215T021605Z-f0afb19b`, owner codex-wbs. Pengguna meminta memasukkan 21 tugas ke proyek Penambahan 1 Unit Mesin Packing ICA – Line BNSKA R&G, SJA Semarang.
- Disiapkan `docs/project-plans/packing-ica-bnska-sja-semarang-tasks.csv` dan penjelasan pendamping. Ini bahan data; **belum masuk database** dan bukan fitur impor CSV.
- PASS validasi baca ulang 21 baris, kode unik, bobot 100%, subtotal 10/40/15/15/15/5%, 24 dependensi tanpa siklus dan tanggal valid 2026-12-15–2027-01-31. PIC fungsi dipertahankan; assignee_id kosong.
- BLOCKED akses DB local engineering_test 127.0.0.1:3306 SQLSTATE HY000/2002. Proyek/WBS/member/duplikasi belum terverifikasi; aplikasi wajib akun member aktif, bukan fungsi/divisi. Berikutnya pulihkan akses dan minta pemetaan fungsi ke anggota sah sebelum penyimpanan melalui workflow existing.
- Tidak ada perubahan kode aplikasi/API/UI/schema/permission/environment/dependency atau mutasi/reset database. Backend/frontend/browser NOT RUN; hanya validasi data CSV. Roadmap tetap 30/44. Snapshot Share/ekspor asli tidak tersedia dari terminal; catatan ini bukan transkrip lengkap.



## F11 Reporting, Dashboard dan Monitoring · 19 Desember 2026

Rilis `2026.12.19-reporting1`: dashboard finansial current view dan ekspor proyek CSV menggunakan query/filter/scope yang sama; navigasi `/work/reports` berisi laporan finansial dan aging SPP. Dashboard OPE/Project merangkum status approval/pelaksanaan secara independen, menghitung progres fisik dari baseline aktif dengan tugas terverifikasi, serta memisahkan indikator pencatatan SPP/material. Actual Cost PO tetap satu-satunya sumber actual dan tidak dicampur commitment; PO/Receipt Deferred/Disabled.

PASS MariaDB privat: `FinancialDashboardTest` 2/2 (49 assertion), `WorkManagementTest` dua target 2/2 (62+67 assertion). PASS build aktif `public/build`, TypeScript, lint/format 89 file dan 69 SSR/helper. PASS route contract 235 operasi/1.721 `$ref`. Versi config `2026.12.19-reporting1` terbaca setelah clear/cache. Browser, PHP-FPM, trial dan UAT NOT RUN; posisi laporan tidak historical as-of.


## Audit ulang F10/F11 · 19 Desember 2026

Sesi `20261219T142439Z-c8ead1fa`. Suite privat existing 25/30 PASS, 5 gagal (3 attachment legacy dan 1 dashboard legacy mengharapkan akses Client yang ditolak 403; 1 aging memakai PO manual yang ditolak 503), 974 assertion. Fixture audit F10 core 1/1 18 assertion dan F11 1/1 8 assertion: alokasi resmi 700.00 tidak muncul pada laporan (budget 0.00, cap sisa 1000.00). F11.2 dan F10.3 kembali Needs Revision (data legacy/readiness PO, retry create/detail); F11.1 Implemented karena evidence lintas peran belum lengkap. F10.1 Completed dengan bukti scanner hook dan scope core. Gate UI aktif, kontrak 235 operasi/1721 referensi PASS. Browser, ClamD nyata, FPM, trial dan UAT NOT RUN. Versi aplikasi tetap `2026.12.19-reporting1`, trial tidak dimutasi. Completed 7/90 (7,8%) overall dan 7/86 (8,1%) aktif. [Laporan audit](sessions/20261219T142439Z-c8ead1fa-f10-f11-audit.md).


## Revisi F11.2/F10.3 · 19 Desember 2026 · `2026.12.19-report-upload2`

Sesi `20261219T144010Z-9c5bfde3`: alokasi Budget resmi aktif dan estimasi SPP eksternal versi historis, scope Manager/Analyst/PIC, sisa cap global hanya Manager, PO belum sync ditampilkan null, aging handoff eksternal, filter/CSV terikat query. Antrean upload create/detail memakai key dan payload versi awal saat hasil ambigu, replay versi historis tidak menurunkan versi terkini, retry independen dan discard penolakan terkonfirmasi. PASS MariaDB privat 8 tes/343 assertion; Pint, kontrak 235 operasi/1721 referensi, build aktif serta TypeScript/lint 90 file dan 78 SSR/helper PASS. F11.2/F10.3 kembali Implemented, Completed 7/90 overall dan 7/86 scope aktif. Browser report Manager/Analyst lulus; browser upload Client create OPE mobile dan Leader detail Project desktop final lulus dengan simulasi ClamD privat karena scanner aktual lewat fixture HTTP 503, CLI langsung PDF benign OK. Lost response setelah commit, retry tanpa duplikasi dan form reset terbukti. Trial/PHP-FPM/UAT belum dijalankan. [Catatan sesi](sessions/20261219T144010Z-9c5bfde3-report-upload2.md).


## F13 · QA `2026.12.19-qa1`

Sesi `20261219T150224Z-0931ff3c`. Scope Project core konsisten pada API lama, lampiran core memakai validasi dan audit, alasan unggahan internal diredaksi, dan endpoint PO terkait melaporkan Disabled. Rollback melepas foreign key sebelum indeks. MariaDB privat terarah final 69/69 (1.537 assertion) dan ulang security 6/6 (119 assertion). Suite penuh ulang 164/236 (72 gagal, 0 error) sebelum penyesuaian fixture DoA/CSRF terakhir. Playwright lokal lima skenario lulus, kontrak 235 operasi, build aktif dan 78 pemeriksaan UI/helper lulus. Composer audit locked 33 advisory (13 high), sembilan pembaruan lolos dry-run, kedua lockfile dipertahankan. F13.2–F13.5 Completed, F13.6–F13.8 Testing. Completed 11/90 dan 11/86 aktif. Trial tidak diubah. [Rincian hasil](sessions/20261219T150224Z-0931ff3c-f13.md).
