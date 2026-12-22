# Baseline Roadmap Engineering v2

22 Desember 2026 · Penguatan F3/F7/F9 pada `2026.12.22-budget-bulk1`. Validasi format D29 dan persetujuan massal Alokasi Budget resmi per Project/Tahun Budget tersedia. Status roadmap tetap. [Bukti sesi](sessions/20261222T020051Z-7ffd4e22-budget-bulk1.md).

22 Desember 2026 · `2026.12.22-budget-direct1` menyelaraskan alur Alokasi Budget resmi F7/F9 dengan revisi D32. Manager menerima antrean dan notifikasi langsung setelah pengajuan. Status task tetap. [Bukti sesi](sessions/20261222T013425Z-c3454daf-budget-direct1.md).

22 Desember 2026 · `2026.12.22-currency1` menambah Master Mata Uang, dropdown PO dan format nominal web melalui pengaturan berversi. IDR tetap dasar D11/D16. Denominator dan status task tidak berubah. [Bukti sesi](sessions/20261222T005149Z-fc5c9784-currency1.md).

22 Desember 2026 · Revisi `2026.12.22-regression1` menangani 33 kegagalan baseline pengadaan/ledger/aset dan sembilan Client Request. Tes aktif mengikuti D31/D39, dengan regresi ledger historis memakai service nyata dan penugasan historis yang sah. Dua proses persetujuan PO mandiri memverifikasi perbaikan pembacaan terkunci; penutupan memeriksa selisih pengadaan mandiri sesuai D24. Status task tetap. [Bukti sesi](sessions/20261222T002706Z-880f80b7-regression1.md). Suite penuh 231/261 lulus, 30 kegagalan baseline lama, 42 terselesaikan dan 0 baru.

22 Desember 2026 · Rilis `2026.12.22-jakarta-date1` merevisi tujuh validasi batas tanggal bisnis pada core WBS/progres, milestone, pengadaan mandiri, pengujian, BAST, dan penutupan. Status task tetap. Lima skenario API pada batas UTC/Jakarta lulus, termasuk penolakan tanggal aktual esok dan tenggat kemarin. Suite penuh 188/260 lulus, tiga kegagalan baseline tanggal selesai tanpa regresi baru. [Catatan sesi](sessions/20261222T000405Z-11f10507-jakarta-date1.md).

22 Desember 2026 · Rilis `2026.12.22-clamd1` menyelesaikan F1.4 dan F14.5 untuk target trial. Service ClamD persisten, unggah/unduh dan penolakan EICAR teruji, backup aktual dipulihkan terisolasi. Total 86/93 Completed (92,5%) dan 86/89 aktif (96,6%). F13.8 dan F14.6 masih Testing. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md) · [Lembar UAT](UAT_TRIAL_20261222.md).

21 Desember 2026 · Acceptance scope aktif rilis `2026.12.21-acceptance1` menutup 16 dari 20 task Testing berdasarkan bukti fungsional D41. F1.4, F13.8, F14.5 dan F14.6 masih Testing. Uji opsi sinkronisasi aktif D39 mengikuti F12.1–F12.4 Deferred. [Laporan acceptance](sessions/20261221T132542Z-47844bce-acceptance.md).

21 Desember 2026 · D45 tahap 4 pada rilis `2026.12.21-desktop4` memperbarui UI F1, F2, F3, F9 dan F11. Keempat tahap D45 masuk Testing. [Bukti rilis](sessions/20261221T122634Z-2cba4909-desktop4.md).

21 Desember 2026 · D45 tahap 3 pada rilis `2026.12.21-desktop3` memperbarui UI F4, F5, F9, F10 dan alur penyelesaian memakai API bisnis existing. Status baseline mengikuti acceptance masing-masing task. [Bukti rilis](sessions/20261221T094439Z-5b43d1a9-desktop3.md).


21 Desember 2026 · D45 tahap 2 pada rilis `2026.12.21-desktop2` memperbarui UI F7, F8 dan F12.6–F12.8, memakai kontrak bisnis yang sudah tersedia dengan kesalahan validasi terindeks. Baseline status mengikuti acceptance masing-masing task. [Bukti rilis](sessions/20261221T082838Z-7db81103-desktop2.md).


**Konvensi istilah audit.** Riwayat source legacy tetap menjadi bukti historis. Scope aktif PO/Receipt mengikuti revisi D39 tanggal 21 Desember 2026.

**Tanggal baseline: 16 Desember 2026; diperbarui dengan klarifikasi pengguna pada tanggal yang sama.** Ini baseline terhadap keputusan final OPE/Project (D31–D41 dan klarifikasi Sepanjang/BAST OPE, serta pemeriksaan source aktif). Scope mencakup keseluruhan 14 fase, termasuk integrasi PO/Receipt yang berstatus Deferred. Angka `27/44` adalah baseline lama dan tidak dipakai lagi.

## Ringkasan progres

21 Desember 2026 · D45 menetapkan desain desktop A+B+D. Urutan penerapan dan penerimaan tercatat pada [kerangka desktop](design/DESKTOP_WORKSPACE.md) dan [AC41](ACCEPTANCE_CRITERIA.md#ac41--workspace-desktop-abd). Desain ini dilacak sebagai pekerjaan penguatan UI lintas modul dengan status implementasi tersendiri pada checklist. Baseline v2 tetap menghitung 68/93 keseluruhan dan 68/89 aktif.

21 Desember 2026 · Rilis `2026.12.21-project-tasks1` mengganti editor Project dengan tugas dan subtugas serta WBS berbobot otomatis. Tujuh item F6 masuk Testing sambil menunggu acceptance pengguna. [Alur tugas dan WBS](modules/wbs-tasks.md).

21 Desember 2026 · Rilis `2026.12.21-project-draft2` menerapkan Draft langsung oleh Manager, persetujuan awal, status Project, dan revisi oleh Leader. F5.1, F5.3, F5.6 dan F5.8 berstatus Testing setelah migrasi trial diterapkan, menunggu acceptance pengguna. [Spesifikasi dan acceptance](modules/client-request-project.md).

21 Desember 2026 · D34 merevisi F5.1 menjadi inisiatif Manager dan draf Project Leader. Source tersedia. F5.1 kembali Testing untuk verifikasi di target.

21 Desember 2026 · Source pencatatan mandiri rilis `2026.12.21-manual-procurement1` tersedia. F12.6–F12.8 berstatus Testing untuk menuntaskan acceptance target. [Bukti sesi](sessions/20261221T031422Z-0700217f-manual-procurement.md).

21 Desember 2026 · D39 memprioritaskan pencatatan mandiri PO, penerimaan dan retur. F12.6–F12.8 ditambahkan sebagai tiga task aktif berstatus Not Started. Integrasi eksternal tetap Deferred. [Rancangan dua opsi](modules/procurement-po.md).
20 Desember 2026 · Impor dan Ekspor Master menutup tahap keempat [adaptasi E-SPPB](design/ESPPB_ADAPTATION.md) dengan pratinjau dan validasi per baris. Penguatan F2/F7 ini berada di luar denominator baseline v2.

20 Desember 2026 · PDF Ringkasan Project internal dan template berversi tersedia sebagai penguatan F3/F5/F10 dari [adaptasi E-SPPB](design/ESPPB_ADAPTATION.md) di luar denominator baseline v2.

20 Desember 2026 · Persetujuan Saya menyediakan antrean terlingkup dan tautan detail keputusan sebagai penguatan F9 dari [adaptasi E-SPPB](design/ESPPB_ADAPTATION.md) di luar denominator baseline v2.

20 Desember 2026 · Master Satuan Material mengisi dropdown RAB sebagai penguatan F2/F7. Pekerjaan ini berasal dari [adaptasi E-SPPB](design/ESPPB_ADAPTATION.md) di luar denominator baseline v2.

20 Desember 2026 · [Rekomendasi adaptasi E-SPPB](design/ESPPB_ADAPTATION.md) dicatat sebagai usulan, dimulai dari Master Satuan Material. Hitung ulang task menghasilkan 79/90 (87,8%) keseluruhan dan 79/86 (91,9%) aktif.

20 Desember 2026 · Rehearsal enam task Testing menambah bukti RAB/SPP, integrasi Disabled, backup dan PHP-FPM lokal. Status tetap sampai prasyarat tiap task terpenuhi. [Bukti dan gate](sessions/20261220T044246Z-63bbfa6f-roadmap-testing.md).

20 Desember 2026 · D44 menyelaraskan pengelolaan akun/peran/master/konfigurasi pada UI dan API. Perhitungan ulang 90 baris task mempertahankan status di bawah.

Pembaruan acceptance scope aktif: status ditutup per task menggunakan bukti MariaDB dan browser. [Hasil acceptance](sessions/20261219T155415Z-c41ca817-acceptance.md).
Pembaruan `2026.12.19-roadmap1`: revisi Project Area, kontrol status PO/Receipt, dan tiga task F14 dimulai serta diverifikasi pada fixture. [Catatan sesi](sessions/20261219T154247Z-6b5bd97e-roadmap1.md).

Pembaruan F13 pada rilis `2026.12.19-qa1`: pengujian scope OPE/Project, penomoran serentak, dan perencanaan hierarkis lulus pada MariaDB privat. Suite penuh dan audit dependency PHP masih terbuka sebagai gate rilis. [Catatan F13](sessions/20261219T150224Z-0931ff3c-f13.md).

Pembaruan 19 Desember 2026 (`2026.12.19-report-upload2`). Revisi F11.2 dan F10.3 dari audit ulang telah tersedia pada source. Laporan memakai Budget resmi aktif, SPP eksternal dan status PO belum sync; upload create/detail memakai antrean idempoten per berkas dan retry hasil ambigu. F11.1 tetap Implemented karena acceptance lintas peran penuh belum selesai. Completed mengikuti D41. Pada saat rilis tersebut F5.2 masih Needs Revision. PO/Receipt tetap Deferred/Disabled.

| Ukuran | Completed | Task dalam denominator | Progres |
|---|---:|---:|---:|
| Seluruh roadmap (Deferred ikut dihitung) | 86 | 93 | 92.5% |
| Scope aktif (Deferred dan Cancelled dikeluarkan) | 86 | 89 | 96.6% |

| Status | Jumlah |
|---|---:|
| Completed | 86 |
| Implemented | 0 |
| Testing | 2 |
| Needs Revision | 0 |
| Not Started | 0 |
| Blocked | 1 |
| Deferred | 4 |
| Cancelled | 0 |

`Completed` saja menjadi pembilang. `Implemented` berarti source functionality ada dan bukti implementasi tersedia, namun belum memenuhi semua syarat penutupan task. `Testing` berarti implementasi menunggu validasi yang direncanakan. `Needs Revision` berarti source lama perlu diselaraskan dengan scope terbaru. `Blocked` menunggu keputusan/data yang menjadi prasyarat. `Deferred` tetap dihitung pada progres seluruh roadmap, tetapi dikeluarkan dari progres scope aktif. `Cancelled` disimpan dalam riwayat dan dikeluarkan dari kedua denominator.

Task v2 dibuat sebagai unit hasil/acceptance yang eksplisit, bukan penjumlahan mekanis task baseline 44. Status dinilai dari source, test/evidence yang tercatat serta keputusan terbaru. Test lama tidak dianggap lulus otomatis untuk perubahan scope. Tidak ada tes dijalankan pada penyusunan baseline ini.

## Aturan status dan penyelesaian

Suatu task hanya berstatus `Completed` bila implementasi, business process, policy/scope, validasi, kondisi gagal, histori, integrasi terkait, dan pengujian fungsional yang relevan semuanya memenuhi acceptance task. Bukti browser, MariaDB, FPM, atau integrasi dicatat sesuai jenis acceptance. Keberadaan menu, migration, class, atau test file saja tidak cukup. Status diubah menjadi `Needs Revision` bila keputusan baru mengubah kontrak/task lama.

Status dikelola melalui daftar task di bawah. Setiap baris perlu pemilik, dependensi dan acceptance/artefak ketika fase pelaksanaan dimulai; status baseline tanpa bukti baru tidak berubah otomatis.

## Bukti source dan test yang diperiksa

- Legacy workflow ada di `ClientRequestController`, `ProjectController`, `RequestWorkflow`, model `EngineeringRequest/EngineeringProject` dan migration foundation. Request masih memiliki `scope` wajib; Project masih terikat satu Request; ini tidak memenuhi OPE/Project target.
- WBS/tugas/milestone tersedia lewat `ProjectPlanController`, `ProjectTaskController`, migration `2026_12_11_180000_create_engineering_plan.php` dan `ProjectPlanningTest`. Endpoint create tetap terpisah; weight saat ini berada pada task, bukan tree WBS dengan bobot lokal.
- Budget approval/cap ada pada `BudgetDraftController`, `BudgetApproval`, migrations `2026_12_14_180000...`, tests BudgetApproval/BudgetCapConcurrency. Model saat ini menyimpan approved RAB line untuk anggaran; perlu dipisahkan dari material estimate RAB.
- SPP/PO/receipt ada di API dan migrations saat ini, termasuk manual `purchase-orders`/`material-receipts`, PO cost ledger dan notifications. Runtime menutup endpoint legacy. Jalur mandiri D39 revisi memerlukan implementasi dan acceptance tersendiri.
- Source test evidence historical: [handover1](HANDOVER_IMPLEMENTATION.md) mencatat 203 tes/3.210 assertion PASS; [cost1](PO_COST_IMPLEMENTATION.md), [asset2](ASSET_COST_IMPLEMENTATION.md) dan [MariaDB acceptance](MARIADB_ACCEPTANCE.md) memuat suite terisolasi yang pernah dijalankan. Angka tersebut adalah evidence historis source, bukan hasil tes sesi 16 Desember. Browser/FPM dan trial acceptance tercatat belum lengkap.

## Daftar kerja 14 fase

### Fase 1 — Core System

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F1.1 | Fondasi Laravel/React, REST v1, kontrak API dan sesi autentikasi | Completed | Build aktif, kontrak 235 operasi, login browser dan regresi sesi web/API/CSRF CurrentScopeSecurityTest. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F1.2 | Pengelolaan akun, status, role dan verifikasi email Administrator | Completed | tests/Feature/Engineering/AccountGovernanceTest.php; AccountEmailApprovalTest.php |
| F1.3 | Penyimpanan privat, pemindaian berkas dan audit akses dasar | Completed | AC39. DocumentScanner lulus pemindaian PDF dengan ClamAV lokal. API menguji penolakan arsip menyamar, ekstensi makro/executable, batas jumlah dan rollback tanpa artefak. Browser menguji akses privat dan audit. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F1.4 | Penerapan runtime trial, PHP-FPM, ClamD nyata, backup dan pemulihan | Completed | Service ClamD 1.5.5 persisten melalui systemd user dengan linger, socket grup www, signature freshclam dan restart teruji. Unggah PDF bersih, penolakan EICAR, unduh hash, TLS publik dan restore target lulus. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |

### Fase 2 — User Management, Role, Permission dan Master Data

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F2.1 | CRUD master Plant → Divisi → Departemen dengan parent-child dan status aktif | Completed | AC31. OrganizationIdentityTest dan browser Administrator/Client pada org berjenjang, pemetaan seed, proteksi default, role/scope dan riwayat snapshot. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F2.2 | Seed empat Plant SJA-I/II/III/IV dan Budget prefix sesuai tabel terbaru | Completed | AC31. OrganizationIdentityTest dan browser Administrator/Client pada org berjenjang, pemetaan seed, proteksi default, role/scope dan riwayat snapshot. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F2.3 | Seed OPS—Operational dan ENG—Engineering di SJA-I; validasi kombinasi organisasi | Completed | AC31. OrganizationIdentityTest dan browser Administrator/Client pada org berjenjang, pemetaan seed, proteksi default, role/scope dan riwayat snapshot. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F2.4 | Pembuatan akun Client oleh Admin, penetapan organisasi dan OPE-only permission | Completed | AC31. OrganizationIdentityTest dan browser Administrator/Client pada org berjenjang, pemetaan seed, proteksi default, role/scope dan riwayat snapshot. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F2.5 | Konfigurasikan default Engineering Sepanjang → Operational → Engineering memakai Master SJA-I | Completed | AC31. OrganizationIdentityTest dan browser Administrator/Client pada org berjenjang, pemetaan seed, proteksi default, role/scope dan riwayat snapshot. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 3 — Document Numbering dan Budget Code Generator

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F3.1 | Menu konfigurasi format nomor per jenis dokumen tanpa format hardcode | Completed | AC30. DocumentNumberingTest, NumberingConcurrencyTest dan browser konfigurasi, pratinjau Budget Code serta penolakan Client. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F3.2 | Nomor sementara/resmi OPE dan Project, finalisasi saat approval plus assignment | Completed | AC30. DocumentNumberingTest, NumberingConcurrencyTest dan browser konfigurasi, pratinjau Budget Code serta penolakan Client. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F3.3 | Sequence independen per dokumen, reset period, plant/category/year dan panjang digit | Completed | AC30. DocumentNumberingTest, NumberingConcurrencyTest dan browser konfigurasi, pratinjau Budget Code serta penolakan Client. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F3.4 | Budget Code Generator memakai Budget prefix dan mapping kategori/unit dari master; preview, uniqueness dan concurrency | Completed | AC30. DocumentNumberingTest, NumberingConcurrencyTest dan browser konfigurasi, pratinjau Budget Code serta penolakan Client. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 4 — OPE Management

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F4.1 | Record OPE terpisah: form/list/detail/edit, field dan lampiran tanpa Ruang Lingkup | Completed | AC32/AC34/AC35. Browser Client membuat dan mengedit draf OPE mandiri tanpa field scope. API membuat baseline, verifikasi progres, pemisahan scope/histori dan penyelesaian OPE tanpa membuat Project. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.2 | Snapshot profil organisasi Client dan tampilan kolom daftar OPE | Completed | AC31/AC32. OrganizationIdentityTest dan WorkManagementTest mencakup snapshot, transisi, guard PIC/self-review, penomoran, pengajuan ulang dan riwayat notifikasi. Browser Client menguji filter, akses organisasi historis dan revisi. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.3 | OPE status persetujuan Draft, Diajukan, Dalam Pemeriksaan, Perlu Perbaikan, Diajukan Kembali, Disetujui, Ditolak, Dibatalkan | Completed | AC31/AC32. OrganizationIdentityTest dan WorkManagementTest mencakup snapshot, transisi, guard PIC/self-review, penomoran, pengajuan ulang dan riwayat notifikasi. Browser Client menguji filter, akses organisasi historis dan revisi. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.4 | Manager memeriksa OPE dan persetujuan akhir mensyaratkan satu PIC Project Leader | Completed | AC31/AC32. OrganizationIdentityTest dan WorkManagementTest mencakup snapshot, transisi, guard PIC/self-review, penomoran, pengajuan ulang dan riwayat notifikasi. Browser Client menguji filter, akses organisasi historis dan revisi. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.5 | Manager dapat menjadi Project Leader; tunjuk diri sendiri atau Leader lain dengan guard no-self-approval | Completed | AC31/AC32. OrganizationIdentityTest dan WorkManagementTest mencakup snapshot, transisi, guard PIC/self-review, penomoran, pengajuan ulang dan riwayat notifikasi. Browser Client menguji filter, akses organisasi historis dan revisi. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.6 | Return/reject dengan alasan, revisi, historis nomor sementara dan audit keputusan | Completed | AC31/AC32. OrganizationIdentityTest dan WorkManagementTest mencakup snapshot, transisi, guard PIC/self-review, penomoran, pengajuan ulang dan riwayat notifikasi. Browser Client menguji filter, akses organisasi historis dan revisi. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.7 | Nomor OPE resmi setelah approval + PIC; assignment ulang mempertahankan nomor dan mengirim notifikasi | Completed | AC31/AC32. OrganizationIdentityTest dan WorkManagementTest mencakup snapshot, transisi, guard PIC/self-review, penomoran, pengajuan ulang dan riwayat notifikasi. Browser Client menguji filter, akses organisasi historis dan revisi. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.8 | Planning, tugas, monitoring, penyelesaian dan histori OPE memakai komponen bersama tanpa menggabungkan datanya dengan Project | Completed | AC32/AC34/AC35. Browser Client membuat dan mengedit draf OPE mandiri tanpa field scope. API membuat baseline, verifikasi progres, pemisahan scope/histori dan penyelesaian OPE tanpa membuat Project. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F4.9 | BAST OPE terpisah; user Engineering berwenang dapat melihat dan mengunggah dokumen | Completed | AC39/AC40. Browser Administrator menetapkan kebijakan lampiran, Leader mengunggah dua versi BAST, Manager membaca audit dan Client tidak melihat BAST. API memverifikasi klasifikasi dan retensi versi lama. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 5 — Project Management

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F5.1 | Draft langsung oleh Manager dengan dropdown Project Leader | Completed | AC33. Manager membuat Draft dan menetapkan Leader melalui form browser. Idempotensi pembuatan dan endpoint inisiatif lama 410 teruji pada WorkManagementTest. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F5.2 | Header Project, Project Area berjenjang, Project Leader, Budget Year, Location dan enam tab | Completed | Form buat dan edit /work/project memakai Plant → Divisi → Departemen tujuan dari master aktif sesuai D43. Lokasi terpisah, enam tab tersedia, dan snapshot area lama dapat dipertahankan. |
| F5.3 | Persetujuan awal Project, penundaan, kelanjutan dan pembatalan | Completed | AC33. Manager pembuat menyetujui Rev.1, menunda dan melanjutkan melalui browser. WorkManagementTest memeriksa draft batal, approval awal, nomor resmi, konflik versi dan jejak audit. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F5.4 | Nomor Project sementara/resmi terhubung ke approval dan konfigurasi numbering | Completed | AC33. WorkManagementTest, NumberingConcurrencyTest dan CurrentScopeSecurityTest. Browser menguji keputusan Manager independen, konflik revisi, pembatalan berdampak, state/riwayat dan penolakan Client. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F5.5 | Pisahkan status approval dari status pelaksanaan; revisi status tidak menghapus state lainnya | Completed | AC33. WorkManagementTest, NumberingConcurrencyTest dan CurrentScopeSecurityTest. Browser menguji keputusan Manager independen, konflik revisi, pembatalan berdampak, state/riwayat dan penolakan Client. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F5.6 | Revisi detail Project oleh Leader dan keputusan Manager | Completed | AC33. Leader mengusulkan Rev.2 dan Rev.1 tetap aktif sampai keputusan Manager. Browser membuktikan Rev.2 terbit; regresi snapshot, penolakan revisi dan versi lulus. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F5.7 | Pembatalan Project dengan alasan, komitmen/material/SPP ditinjau dan histori dipertahankan | Completed | AC33. WorkManagementTest, NumberingConcurrencyTest dan CurrentScopeSecurityTest. Browser menguji keputusan Manager independen, konflik revisi, pembatalan berdampak, state/riwayat dan penolakan Client. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F5.8 | Hak edit Draft dan usulan perubahan detail oleh Leader terlingkup | Completed | AC33. Leader mengisi detail Draft dan mengusulkan revisi. API dan browser menguji akses lintas penugasan, Administrator membaca, serta Client ditolak. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F5.9 | Pisahkan Alokasi Budget, RAB estimasi dan Material (SPP/PO) pada tab Project | Completed | AC36/AC37. Browser membuka tab Budget/RAB/Material, mencatat SPP parsial sebagai EA, Manager menyetujui snapshot isi dan EA mencatat handoff. API memverifikasi multi-item, akumulasi, sisa dan cakupan. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 6 — WBS, Planning dan Progress Monitoring

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F6.1 | Struktur Project dari tugas dan subtugas, ditambah dukungan WBS historis dan OPE | Completed | AC34–35. Browser menyimpan dua tugas dan lima subtugas; tes menjaga identitas tugas, milestone, progres dan kompatibilitas rencana historis. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F6.2 | Penugasan Member dan pencatatan/verifikasi progres terlingkup | Completed | AC34. Member kedua melaporkan progres subtugas bersama; Leader memverifikasi dan rollup terverifikasi 10%. Tes scope dan verifikasi independen lulus. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F6.3 | Simpan tiap tugas Project beserta subtugas secara atomik | Completed | AC34. Simpan per kelompok tugas dan subtugas melalui browser. WorkManagementTest membuktikan rollback batch, konflik versi serta preservasi identitas/histori. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F6.4 | Bobot hierarkis otomatis pada Project | Completed | AC35. Browser menunjukkan dua akar masing-masing 50% serta lima subtugas masing-masing 20% lokal. Tes rollup/pembulatan hierarki lulus. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F6.5 | Bobot dinamis Project dan mode bobot OPE | Completed | AC35. Bobot Project berubah otomatis saat tugas ditambah. Regresi mode manual dan saran bobot OPE, histori dan pembulatan lulus. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F6.6 | Progres rollup bertingkat tanpa menghitung parent dan child dua kali; progres material terpisah | Completed | AC34/AC35. Tes batch pada OPE dan Project membuktikan scope, rollback, bobot lokal, rollup dan sejarah. Browser Leader/Manager/Client menguji link milestone, kurva, histori dan batas akses. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F6.7 | Baseline/revisi WBS dan jadwal menyimpan histori serta dampak terhadap progres | Completed | AC34/AC35. Tes batch pada OPE dan Project membuktikan scope, rollback, bobot lokal, rollup dan sejarah. Browser Leader/Manager/Client menguji link milestone, kurva, histori dan batas akses. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F6.8 | PIC tugas Project dari Leader atau Member dan PIC subtugas dari beberapa Member | Completed | AC34. Dropdown Leader/Member dan dua Member pada satu subtugas teruji; API menolak PIC luar cakupan dan verifikasi diri. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F6.9 | Alur planning Project dan OPE terpisah dengan komponen progres bersama | Completed | AC34. Rencana OPE disimpan melalui tabel WBS dan tugas dengan fokus keyboard. Project memakai editor tugas/subtugas; scope dan histori masing-masing teruji. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |

### Fase 7 — Project Budget, RAB Estimasi dan Material Planning

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F7.1 | Mesin annual cap/approval/revisi Budget yang sudah ada dipisahkan dari RAB kebutuhan material | Completed | AC36. WorkManagementTest, BudgetApprovalTest, BudgetCapConcurrencyTest dan DocumentNumberingTest. Browser menu Budget terlingkup, preview kode dan penyimpanan RAB estimasi dengan harga kosong. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F7.2 | Tab Alokasi Budget membaca alokasi dari menu Budget; Budget Generator pilih Tahun, Plant, Project | Completed | AC36. WorkManagementTest, BudgetApprovalTest, BudgetCapConcurrencyTest dan DocumentNumberingTest. Browser menu Budget terlingkup, preview kode dan penyimpanan RAB estimasi dengan harga kosong. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F7.3 | Satu RAB kebutuhan per Project per Tahun Budget; pilih existing, kolaboratif | Completed | AC36. WorkManagementTest, BudgetApprovalTest, BudgetCapConcurrencyTest dan DocumentNumberingTest. Browser menu Budget terlingkup, preview kode dan penyimpanan RAB estimasi dengan harga kosong. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F7.4 | RAB item: kode, vendor opsional, tanggal butuh, prioritas, deskripsi, qty, satuan, harga estimasi opsional | Completed | AC36. WorkManagementTest, BudgetApprovalTest, BudgetCapConcurrencyTest dan DocumentNumberingTest. Browser menu Budget terlingkup, preview kode dan penyimpanan RAB estimasi dengan harga kosong. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F7.5 | Harga kosong bukan Rp0; RAB tidak menambah/mengurangi alokasi Budget atau actual | Completed | AC36. WorkManagementTest, BudgetApprovalTest, BudgetCapConcurrencyTest dan DocumentNumberingTest. Browser menu Budget terlingkup, preview kode dan penyimpanan RAB estimasi dengan harga kosong. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F7.6 | SPP dapat memakai item RAB berulang/parsial; tampil total, sisa dan seluruh hubungan item | Completed | AC36/AC37. Browser membuka tab Budget/RAB/Material, mencatat SPP parsial sebagai EA, Manager menyetujui snapshot isi dan EA mencatat handoff. API memverifikasi multi-item, akumulasi, sisa dan cakupan. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F7.7 | Mulai Proses SPP mengunci perubahan mayor; pembatalan proses meminta alasan | Completed | AC37. WorkManagementTest dan dua kasus final membuktikan start/cancel beralasan, versi/snapshot, pemeriksaan dampak independen, fakta eksternal saat revisi pending, koreksi dan pembatalan SPP dengan histori. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F7.8 | Revisi mayor RAB menunggu pemeriksaan Admin SPP dan penyelesaian dampak; data lama tetap aktif sampai berlaku | Completed | AC37. WorkManagementTest dan dua kasus final membuktikan start/cancel beralasan, versi/snapshot, pemeriksaan dampak independen, fakta eksternal saat revisi pending, koreksi dan pembatalan SPP dengan histori. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 8 — SPP Recording dan Revision Control

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F8.1 | Pencatatan nomor/tanggal SPP aktual yang diterbitkan pada sistem eksternal | Completed | AC36/AC37. Browser membuka tab Budget/RAB/Material, mencatat SPP parsial sebagai EA, Manager menyetujui snapshot isi dan EA mencatat handoff. API memverifikasi multi-item, akumulasi, sisa dan cakupan. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F8.2 | Form header/item SPP mengambil data Project/RAB; sumber resmi SPP tetap eksternal | Completed | AC36/AC37. Browser membuka tab Budget/RAB/Material, mencatat SPP parsial sebagai EA, Manager menyetujui snapshot isi dan EA mencatat handoff. API memverifikasi multi-item, akumulasi, sisa dan cakupan. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F8.3 | Kuantitas parsial lintas beberapa SPP, satu SPP multi-item, sisa dan status dihitung benar | Completed | AC36/AC37. Browser membuka tab Budget/RAB/Material, mencatat SPP parsial sebagai EA, Manager menyetujui snapshot isi dan EA mencatat handoff. API memverifikasi multi-item, akumulasi, sisa dan cakupan. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F8.4 | Mulai/akhiri proses pencatatan SPP dengan snapshot informasi kebutuhan | Completed | AC37. WorkManagementTest dan dua kasus final membuktikan start/cancel beralasan, versi/snapshot, pemeriksaan dampak independen, fakta eksternal saat revisi pending, koreksi dan pembatalan SPP dengan histori. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F8.5 | Revisi mayor RAB menautkan SPP terdampak dan menahan SPP baru, tanpa menyembunyikan fakta eksternal | Completed | AC37. WorkManagementTest dan dua kasus final membuktikan start/cancel beralasan, versi/snapshot, pemeriksaan dampak independen, fakta eksternal saat revisi pending, koreksi dan pembatalan SPP dengan histori. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F8.6 | Approval isi SPP Manager dari D12 dan handoff eksternal tercatat sesuai dokumen aktual | Completed | AC36/AC37. Browser membuka tab Budget/RAB/Material, mencatat SPP parsial sebagai EA, Manager menyetujui snapshot isi dan EA mencatat handoff. API memverifikasi multi-item, akumulasi, sisa dan cakupan. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F8.7 | Pembatalan SPP dan koreksi mempertahankan histori kuantitas/status external | Completed | AC37. WorkManagementTest dan dua kasus final membuktikan start/cancel beralasan, versi/snapshot, pemeriksaan dampak independen, fakta eksternal saat revisi pending, koreksi dan pembatalan SPP dengan histori. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 9 — Notification, Approval dan Audit Trail

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F9.1 | Fondasi audit, versi, idempotency dan pemisahan self-approval | Completed | tests/Feature/Engineering/RequestSelfReviewTest.php; MariaDB historical suite |
| F9.2 | Approval Budget/DoA Manager existing dengan snapshot dan limit | Completed | AC32/AC33/AC36. Regresi keputusan, notifikasi terlingkup, replay, snapshot, annual cap dan DoA; browser Manager menerima notifikasi revisi dan memutuskan usulan independen. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F9.3 | Approval OPE, decision reason, mandatory assignment, return/reject dan notification | Completed | AC32/AC33/AC36. Regresi keputusan, notifikasi terlingkup, replay, snapshot, annual cap dan DoA; browser Manager menerima notifikasi revisi dan memutuskan usulan independen. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F9.4 | Approval Project, status terpisah, revision decision dan notification | Completed | AC32/AC33/AC36. Regresi keputusan, notifikasi terlingkup, replay, snapshot, annual cap dan DoA; browser Manager menerima notifikasi revisi dan memutuskan usulan independen. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F9.5 | Change log assignment, numbering config, Master Data and separate BAST history | Completed | Browser Administrator melihat audit penomoran, Manager meninjau BAST pada filter terpisah. API membuktikan jejak perubahan organisasi, konfigurasi serta assignment PIC lama/baru. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F9.6 | Notification engine untuk workflow lama/idempotent | Completed | AC32/AC33/AC36. Regresi keputusan, notifikasi terlingkup, replay, snapshot, annual cap dan DoA; browser Manager menerima notifikasi revisi dan memutuskan usulan independen. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F9.7 | No-self-approval ketika Manager merangkap Leader; routing Manager/DoA sesuai D15 | Completed | AC32/AC33/AC36. Regresi keputusan, notifikasi terlingkup, replay, snapshot, annual cap dan DoA; browser Manager menerima notifikasi revisi dan memutuskan usulan independen. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 10 — Attachment Management

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F10.1 | Upload privat, policy scope, audit dan scanner hook dasar | Completed | Audit core privat: penolakan ekstensi, scanner hook (fake), replay, count, cross-client 404; BAST audit existing lulus. ClamD live belum diuji. |
| F10.2 | Konfigurasi Admin allowed/blocked types, per-type max, count/aggregate size and retention | Completed | AC39/AC40. Browser Administrator menetapkan kebijakan lampiran, Leader mengunggah dua versi BAST, Manager membaca audit dan Client tidak melihat BAST. API memverifikasi klasifikasi dan retensi versi lama. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F10.3 | Multi-file upload progress and independent failure/retry without losing form | Completed | AC39. Playwright create OPE dan detail Project membuktikan penolakan file salah, response loss, retry tepat sekali, dua file tersimpan dan form stabil. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F10.4 | Version/classification/history for OPE submission, operation and BAST files | Completed | AC39/AC40. Browser Administrator menetapkan kebijakan lampiran, Leader mengunggah dua versi BAST, Manager membaca audit dan Client tidak melihat BAST. API memverifikasi klasifikasi dan retensi versi lama. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F10.5 | Server-side content/extension validation, archive/macro and executable restrictions | Completed | AC39. DocumentScanner lulus pemindaian PDF dengan ClamAV lokal. API menguji penolakan arsip menyamar, ekstensi makro/executable, batas jumlah dan rollback tanpa artefak. Browser menguji akses privat dan audit. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 11 — Reporting, Dashboard dan Monitoring

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F11.1 | Operational role-scoped dashboard and common notifications | Completed | Ringkasan dan notifikasi core lulus pada scope Manager, Leader dan Client melalui API/browser; indikator Client terbatas ke OPE sendiri. Ekspektasi dashboard legacy tetap tercatat pada suite penuh. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F11.2 | Financial dashboard/project cost current view and exports by scope | Completed | FinancialDashboardTest dan WorkManagementTest. Browser Manager dan Analyst memverifikasi Budget resmi, CSV, aging faktual, aktual PO null, progres kerja dan indikator SPP terpisah. Client ditolak pada laporan/ekspor. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F11.3 | OPE and Project approval/execution status dashboard and list filters | Completed | WorkManagementTest memisahkan approval/execution. Browser Client dan Manager memverifikasi filter gabungan, reset, scope, perubahan versi dan tampilan mobile/desktop. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F11.4 | Project/OPE work progress and material procurement indicators shown separately | Completed | FinancialDashboardTest dan WorkManagementTest. Browser Manager dan Analyst memverifikasi Budget resmi, CSV, aging faktual, aktual PO null, progres kerja dan indikator SPP terpisah. Client ditolak pada laporan/ekspor. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |

### Fase 12 — PO, penerimaan dan retur

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F12.1 | Security and operational evaluation of /www/wwwroot/trial-sync-po | Deferred | prior session inspected schema read-only; no operational security acceptance |
| F12.2 | PO Header/Lines sync contract and reconciliation to SPP | Deferred | integration contract/number mapping unconfirmed |
| F12.3 | Receipt/return sync per PO line; history and dedupe | Deferred | source trial has po_receipt_logs; no Engiboard integration |
| F12.4 | Comparison mismatch workflow; preserve external facts, hold Engineering completion only | Deferred | design in user final, integration not enabled |
| F12.5 | Kontrol default Disabled untuk sinkronisasi eksternal | Completed | Konfigurasi false berversi dan diaudit. Percobaan enable menerima 409 dan endpoint legacy menerima 503 pada acceptance sebelumnya. |
| F12.6 | Pencatatan PO resmi dan alokasi item PO ke item SPP | Completed | AC38/D39 opsi 1. Browser EA/Analyst/Manager mencatat SPP, alokasi PO parsial, validasi dan approval independen. CurrentScopeSecurityTest membuktikan bukti, scope, histori dan actual. Skema trial tersedia (baca saja). [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F12.7 | Pencatatan penerimaan parsial dan retur per item PO | Completed | AC38/D39 opsi 1. Browser Member mencatat penerimaan dan retur, Leader memverifikasi saldo neto. API menguji dua penerimaan parsial, replay, duplikasi dan batas kuantitas. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F12.8 | Rekonsiliasi dan pemantauan pengadaan mandiri | Completed | AC38/D39 opsi 1. Rekonsiliasi saldo penerimaan/retur dan actual PO disetujui lulus browser serta API; angka actual tahunan memakai tahun terbit PO. Scope eksternal menunggu opsi 2. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |

### Fase 13 — Testing, Security dan Quality Assurance

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F13.1 | Historical source package suite and MariaDB acceptance baseline | Completed | 203 tests/3,210 assertions recorded in HANDOVER_IMPLEMENTATION; not rerun here |
| F13.2 | OPE/Client role isolation, Manager/Leader access and cross-record denial tests | Completed | CurrentScopeSecurityTest dan WorkManagementTest: ownership, lintas OPE, daftar, file, mutasi dan notifikasi. |
| F13.3 | Project Manager/Leader/member scoping, Manager edits approved header, Client zero access | Completed | CurrentScopeSecurityTest dan WorkManagementTest: scope assignment dan pencabutan, Client ditolak, edit header hanya Manager. |
| F13.4 | Number-series uniqueness under concurrency, canceled number not reused, config version history | Completed | NumberingConcurrencyTest lima worker: approval lintas jenis dan konfigurasi serentak; DocumentNumberingTest membuktikan histori versi, bukti non-reuse tercatat pada F4. |
| F13.5 | Hierarchical weight validation, leaf/parent rollup, batch atomicity and revised baseline tests | Completed | WorkManagementTest: validasi bobot, atomisitas batch, kalkulasi progres dan histori baseline. |
| F13.6 | RAB/SPP, histori revisi dan uji penghitungan aktual tunggal | Completed | AC36–38, D39 opsi 1. CurrentScopeSecurityTest dan WorkManagementTest menguji revisi RAB/SPP, actual PO satu sumber, tahun terbit, penerimaan/retur dan replay. Rekonsiliasi lintas sumber mengikuti F12.1–F12.4 Deferred. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F13.7 | Uji mode mandiri dan kondisi sinkronisasi eksternal Deferred/Disabled | Completed | AC38, D39 opsi 1. CurrentScopeSecurityTest menguji pencatatan mandiri serta penolakan endpoint PO/Receipt legacy; WorkManagementTest menguji larangan aktivasi sinkronisasi. Readiness skema trial terkonfirmasi. Kontrak dan pengujian sinkronisasi aktif mengikuti F12.1–F12.4 Deferred. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F13.8 | Browser desktop/mobile/keyboard, screen roles and end-to-end acceptance for new scope | Testing | Role matrix delapan role dan dua Client, desktop 1366/1920, viewport efektif 200%, ponsel, tema, keyboard, semantik tabel serta 100 baris RAB teruji. Verifikasi dengan pembaca layar nyata pada target masih terbuka. |

### Fase 14 — Deployment, Documentation dan UAT

| ID | Task | Status | Source / bukti yang diperiksa |
|---|---|---|---|
| F14.1 | Update decision register, ADR, business process, module docs, roles and acceptance to final decisions | Completed | docs/DECISIONS.md; ADR-041; modules and acceptance |
| F14.2 | Replace stale 27/44 with reviewed v2 baseline and two progress denominators | Completed | this baseline; denominator includes Deferred overall |
| F14.3 | Map legacy Client Request data without destructive delete/automatic conversion | Completed | Inventaris baca-saja trial menemukan nol Client Request legacy. Fixture dengan pemilik nonaktif memverifikasi pemetaan referensi, histori dan tidak ada konversi/deletion saat upgrade. [Bukti sesi](sessions/20261219T155415Z-c41ca817-acceptance.md). |
| F14.4 | Deploy schema/permission to isolated target only after plan, backup and explicit release decision | Blocked | Backup SQL, restore terpisah, migrasi 36 → 45 dan seed role lulus pada fixture MariaDB socket privat. Penerapan ke target menunggu keputusan rilis, izin target, dan penyelesaian gate. |
| F14.5 | Backup/restore, TLS, FPM, storage retention and operational security acceptance | Completed | Acceptance target trial: backup aktual 117 tabel, 111 tabel stabil cocok hash, satu file privat dipulihkan cocok hash, upload dan EICAR melalui FPM, policy dan retensi v1 serta TLS publik/penolakan akses anonim lulus. Jadwal backup offsite produksi mengikuti D18/F14.4. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |
| F14.6 | User Acceptance Test with Engineering Manager/Leader/Admin/Client OPE roles | Testing | Rehearsal 47 skenario browser dan delapan role, target trial aktif. Lembar UAT 14 skenario disiapkan sesuai instruksi pengguna; pengesahan pemilik proses masih menunggu. [Lembar UAT](UAT_TRIAL_20261222.md). [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md). |

## Gate pembaruan angka

Setelah setiap rilis, perbarui status dan bukti per task, hitung ulang dua denominator, dan simpan perubahan baseline dengan tanggal/alasan. Jangan membagi fitur menjadi task setelah diketahui hasilnya hanya untuk menaikkan persentase. Perubahan scope, task merge/split dan pembatalan harus memiliki catatan/ADR serta mempertahankan versi sebelumnya.
