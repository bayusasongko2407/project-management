# Audit dan pembersihan codebase Engiboard

22 Desember 2026 · Rilis `2026.12.22-cleanup1` · Sesi `20261221T180319Z-b40ba2d0`

## Ringkasan eksekutif

Audit memeriksa source aktif Laravel dan React, registrasi runtime, skema dan relasi, kontrak REST, asset build, dependency, konfigurasi, script QA serta dokumentasi. Pembersihan menghapus 26 primitive UI yang tidak terpakai (25 fungsi dan satu modul Skeleton), mempersempit 21 export internal, mengonsolidasikan tiga kelompok duplikasi PHP dan satu kelompok pembaruan filter URL, serta membersihkan enam paket instalasi npm yatim. Seluruh perubahan mengikuti keputusan aktif, pola desktop D45, dan batas kompatibilitas historis.

Sebanyak 39 file source dimodifikasi dan satu file dihapus. Total berkurang 568 baris fisik source terukur. Manifest dependency dan lockfile Composer/npm tetap identik berdasarkan SHA-256. Seluruh registry route dan command tetap identik. Build Vite aktif dibuat ulang pada workspace ini. Tidak ada deployment otomatis, migrasi trial, mutasi database trial, perubahan workflow, perubahan markup komponen yang digunakan, atau perubahan izin. Status roadmap tetap 86 Completed, 2 Testing, 1 Blocked dan 4 Deferred dari 93 task.

## Cakupan, arsitektur dan metode

- PHP 8.3.37, Laravel 13.46.0, Inertia 3, React 19, TypeScript, Vite Plus, Tailwind 4, Radix, MariaDB. Fortify, Sanctum, Passkeys dan Spatie Permission melayani autentikasi dan akses. Sumber aktual berada di root workspace. `dev` adalah symlink kompatibilitas.
- Membaca AGENTS root/specification, SKILL root, overlay D31–D41, keputusan aktif, ADR modul, handoff, catatan sesi, roadmap, scope, desain, skill Laravel/Inertia, React/TypeScript, MariaDB dan browser, serta baseline domain arsitektur, dependency dan QA. Baseline asli dan arsip dipertahankan.
- Project dan OPE independen. Manager membuat draft Project dan Leader melengkapi, merencanakan dan mengusulkan revisi. Member melaksanakan tugas sesuai scope. Budget tahunan dan RAB terpisah. SPP, PO mandiri, Receipt dan retur mengikuti hubungan item dan bukti, diikuti pengujian, aset, BAST dan penutupan. Client dibatasi OPE miliknya. Konfigurasi, persetujuan, laporan, audit dan dokumen melintasi modul. Integrasi eksternal Disabled/Deferred mengikuti D39.
- Baseline lint, TS ketat, build, PHPStan, Pint, PHPUnit lengkap pada instance MariaDB privat dan inventaris route/command/scheduler direkam sebelum edit. Tidak tersedia metadata Git di direktori ini. Integritas baseline diperiksa dari `SOURCE_MANIFEST.sha256`, salinan privat file sebelum edit, dan `git diff --no-index` per file. Perubahan pengguna tidak direset.
- AST TypeScript dan TypeScript LanguageService menelusuri static import, re-export, dynamic import dan glob Inertia. Konfigurasi Vite, CSS, Wayfinder generated, alias, fixture SSR dan skrip Chisel diperiksa sebagai entrypoint/dependency tambahan. AST PHP memakai parser yang sudah terinstal, pemeriksaan metode privat, statement setelah terminator, body duplikat, referensi kelas, registrasi Laravel, DI, policy convention, command dan event. Inventaris package mencakup import langsung, peer/optional, composer hooks, CLI development, build, dan lockfile.
- Semua pengujian otomatis berbasis DB memakai MariaDB terisolasi. Tidak ada dependency audit permanen baru. Bukti mentah, snapshot file yang diubah dan diff disimpan di private storage `storage/app/private/cleanup-audit-20261222/`. Dokumen ini memuat hasil terukur dan batas verifikasi tanpa kredensial.

## Ukuran sebelum dan sesudah

| Ukuran | Baseline | Sesudah | Selisih |
| --- | ---: | ---: | ---: |
| File source terukur | 476 | 475 | -1 |
| Baris fisik source | 66.841 | 66.273 | -568 |
| Byte source | 3.291.890 | 3.274.298 | -17.592 |
| Baris `app/` | 18.048 | 17.987 | -61 |
| Baris `resources/` | 30.955 | 30.448 | -507 |
| File aset manifest Vite saat ini | 43 | 44 | +1 |
| Byte aset manifest Vite saat ini | 1.396.327 | 1.390.893 | -5.434 |
| Seluruh file build termasuk hash lama | 2.315 | 2.344 | +29 |
| Byte seluruh build | 83.171.934 | 84.041.508 | +869.574 |
| File TS/TSX tulisan tangan | 121 | 120 | -1 |

Penghitungan baris mencakup file `.php`, `.ts`, `.tsx`, `.js`, `.mjs`, `.py`, `.sh`, `.css` dalam `app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `scripts`, `tests` berdasarkan manifest source baseline. Dokumen, vendor, node_modules, Wayfinder generated dan data runtime dikecualikan. Ukuran build adalah byte aktual dari file yang dirujuk manifest dan seluruh `public/build`. Aset ber-hash versi sebelumnya dipertahankan sesuai konfigurasi Vite untuk tab yang masih terbuka. Enam residu direktori package npm yang di-prune berjumlah 953.719 byte berdasarkan ukuran file sebelum penghapusan.

## Klasifikasi dan tindakan

### SAFE TO REMOVE

Semua baris berikut berisiko rendah. Referensi AST dicek terhadap import dinamis, SSR, Chisel dan entrypoint Laravel/Inertia. Komponen yang masih aktif dari file yang sama dipertahankan.

| Lokasi (relatif `resources/js/components/ui/`) | Simbol yang dihapus | Bukti dan dependency |
| --- | --- | --- |
| `sidebar.tsx` | SidebarRail, SidebarInput, SidebarSeparator, SidebarGroupAction, SidebarGroupContent, SidebarMenuAction, SidebarMenuBadge, SidebarMenuSkeleton, SidebarMenuSub, SidebarMenuSubItem, SidebarMenuSubButton | 11 fungsi tanpa consumer. Import Input, Separator dan Skeleton yang hanya dipakai fungsi tersebut dibersihkan. Sidebar yang dirender, state, keyboard, mobile sheet tetap tersedia. |
| `sheet.tsx` | SheetTrigger, SheetClose, SheetFooter | Tidak ada consumer. Primitive Sheet yang digunakan sidebar dipertahankan. |
| `dropdown-menu.tsx` | DropdownMenuPortal, DropdownMenuCheckboxItem, DropdownMenuRadioGroup, DropdownMenuRadioItem, DropdownMenuShortcut, DropdownMenuSub, DropdownMenuSubTrigger, DropdownMenuSubContent | Delapan fungsi tanpa consumer. Import tiga ikon ikut dihapus. Trigger, label, portal internal, content, item dan separator aktif tetap tersedia. |
| `breadcrumb.tsx` | BreadcrumbEllipsis | Tanpa consumer, termasuk ikon MoreHorizontal yang hanya terpakai di sana. |
| `card.tsx` | CardFooter | Tanpa consumer. Card aktif tetap tersedia. |
| `input-otp.tsx` | InputOTPSeparator | Tanpa consumer, termasuk displayName dan Minus. Komponen OTP dan alur MFA tetap tersedia. |
| `skeleton.tsx` | Seluruh modul Skeleton | Menjadi yatim setelah penghapusan SidebarMenuSkeleton, tidak ditemukan consumer lain pada graph, fixture, atau dokumentasi. Satu file source dihapus. |
| `node_modules/@radix-ui/` | `react-collapsible`, `react-navigation-menu`, `react-select`, `react-toggle`, `react-toggle-group`, `react-use-previous` | Sudah dikeluarkan dari manifest pada audit 17 Desember. `npm ls` menunjukkan extraneous, lockfile tidak merujuk paket tersebut, dry-run prune offline melaporkan enam penghapusan dan nol penambahan/perubahan. Prune offline tanpa script dijalankan. SHA-256 empat manifest/lockfile cocok. |

### SAFE TO REFACTOR

| Lokasi | Bukti, dependency, risiko dan tindakan |
| --- | --- |
| `components/ui/{button,badge,dialog}.tsx`, `components/engineering/asset-costs.tsx` | Rendah. `buttonVariants`, `badgeVariants`, `DialogPortal`, `DialogOverlay`, `assetCostLabels` hanya diperlukan dalam file masing-masing. Export dihilangkan dengan deklarasi dan penggunaan internal dipertahankan. |
| `components/engineering/core/types.ts`, `components/engineering/workspace/form.tsx`, enam hook pada inventaris file berikut | Rendah. 16 tipe masih diperlukan dalam modul asal dan tidak mempunyai consumer eksternal. Export dijadikan lokal, definisi tipe tetap. |
| `app/Http/Controllers/Api/V1/*Controller.php` | Rendah–menengah. 11 `pagination()` privat identik dengan `ProjectPlanController::paginationRules()` yang sudah tersedia. Semua caller memakai implementasi yang sama. Aturan page/per_page, batas dan error validation identik. `BudgetReviewController` dan `ProjectPlanController` memakai satu implementasi `pageSize()` dengan default 25 dan cast identik. Route diregistrasi eksplisit. |
| `app/Engineering/MasterCsv.php`, `FinancialDashboardController.php`, `EngineeringReportsController.php` | Menengah. Dua sanitizer formula CSV identik, dipindahkan ke `MasterCsv::spreadsheetText()`. Regex, apostrof, tipe nilai, format dan stream response dipertahankan. Escape khusus round-trip master CSV tetap terpisah. |
| `components/engineering/core/{work-list,budget-workspace,approval-inbox,workspace-query}.tsx` | Menengah. Tiga fungsi penggantian query identik menggunakan helper yang sama dengan hook query yang tersedia. Nilai kosong/null, cast angka, scroll/state dan mekanisme hash lama dijaga eksplisit. `queryPage()` dipakai untuk validasi halaman yang sama. Playwright menguji filter, pemilihan record, scope dan ekspor. |

Hasil LanguageService turun dari 59 export tanpa consumer TS eksternal menjadi 13. Sebanyak 25 export fungsi dihapus dan 21 export internal dipersempit. Tiga cluster duplikasi method PHP dihilangkan. Cluster keempat di dua workflow yang berbeda dipertahankan. Cluster body fungsi TypeScript identik yang ditemukan telah dihilangkan.

### PROTECTED, INACTIVE INTENTIONAL dan NEED VERIFICATION

| Klasifikasi | Lokasi/area | Bukti, risiko dan tindakan |
| --- | --- | --- |
| PROTECTED | `routes/engineering-api.php`, `routes/engineering-core.php`, route autentikasi/pengaturan dan kontrak OpenAPI | Tinggi. Registrasi eksplisit termasuk legacy 410/503, scope dan konsumen di luar frontend. Registry JSON sebelum/sesudah identik dan 259 operasi/1.727 referensi kontrak lulus. Dipertahankan. |
| PROTECTED | `InstallEngineering`, `InventoryLegacyRequests`, `InstallFeaturesCommand`, `EngineeringProjectPolicy`, `EngineeringRequestPolicy` | Tinggi. Lima kelas dengan nama yang hanya terdeteksi pada deklarasi source tetap memiliki jalur Artisan auto-discovery atau Laravel policy discovery. Penghapusan berisiko menghilangkan command/otorisasi. |
| PROTECTED | `types/auth.ts`, `FormErrorsContext`, `configuration.tsx`, `accounts.tsx`, `WorkResults` | Menengah–tinggi. 13 export tersisa dari audit LanguageService. `TwoFactorSetupData` dan `TwoFactorSecretKey` bagian dari Chisel. Sebelas sisanya dipakai SSR/helper melalui dynamic import di `scripts/test-workspace-ui.mjs`. |
| PROTECTED | `app-layout.tsx`, Inertia page glob, Wayfinder generated, CSS token, Blade favicon/apple-touch icon, `robots.txt` | Menengah. Fallback layout, entrypoint dinamis, konvensi browser dan dependency build. Seluruh 120 file TS/TSX tersisa terjangkau dari graph entrypoint. Tidak ada orphan tambahan yang tervalidasi. |
| PROTECTED | `ProjectTestingController::store`, `PunchListController::store` | Menengah. Satu cluster body method yang tersisa identik secara sintaks, tetapi DI memanggil class workflow/validasi domain berbeda. Konsolidasi tidak mengurangi duplikasi bermakna dan berisiko mencampur proses. |
| PROTECTED | `database/migrations/`, model/relasi historis, ProjectInitiative, dokumen, aset dan biaya aset | Tinggi. Arsip revisi, audit, skema dan riwayat masih dipakai atau menjadi kontrak kompatibilitas. Komponen aset/dokumen terjangkau dari workspace penyelesaian. Tidak ada migration/model/tabel/kolom dihapus. |
| PROTECTED | Middleware, RBAC, event Login/MFA dan User creating, ClamD, kebijakan attachment, signed/authorized download, scheduler procurement follow-ups | Tinggi. Terdaftar runtime atau keamanan. Tidak ada perubahan deklarasi akses, auth, event, webhook atau logika keamanan. Registry schedule dan command sama. API logging local-only masih diperlukan untuk diagnosis. |
| INACTIVE INTENTIONAL | F12.1–F12.4, delivery reminders (`WorkflowNotifications::remindDeliveries()` dan `engineering:notifications:delivery-due`), external PO/Receipt | Tinggi. D39 menyatakan integrasi eksternal Disabled/Deferred. Pencatatan PO/Receipt internal aktif, jalur historis dan planned integration dipertahankan. F12 tidak diaktifkan atau dihapus. |
| PROTECTED | `composer.json`, `package.json`, lockfile, `vite.config.ts`, script run/build, konfigurasi deployment | Menengah. Import, autoload, hook dan dependency runtime/build diverifikasi. Concurrently fallback Laravel DevCommand, `@laravel/multiplex`, Oxc peer, native platform optional, Sail, Chisel, CSS animation dan dependency type tidak terbukti tidak digunakan. Tidak ada perubahan dependency deklaratif. |
| NEED VERIFICATION | `.status-muted` pada stylesheet | Rendah. Tidak ditemukan konsumen literal saat ini, tetapi kelas tercatat pada design system dan merupakan bagian dari pola yang tersedia. Pertahankan hingga kebijakan token/komponen dievaluasi. |
| NEED VERIFICATION | Varian filter/pagination di luar cluster identik, endpoint histori | Menengah–tinggi. Perbedaan konteks, cakupan, waktu update, status/error atau representasi data. Jangan konsolidasi/menghapus tanpa bukti kontrak dan consumer lengkap. |
| PROTECTED | `public/build` hash lama, `specification/`, `.archive`, `docs/wip/PEKERJAAN_SAYA.patch`, private logs/backup dan script QA/deployment | Tinggi. Tab aktif, histori, rollback, script CLI operator dan acceptance membutuhkan file yang mungkin tidak diimpor aplikasi. Artefak pengujian privat serta dokumen historis dipertahankan. |

Audit AST PHP tidak menemukan metode privat yang tanpa pemanggilan atau statement langsung setelah return/throw/abort yang tak dapat dijangkau, sebelum maupun sesudah. TypeScript dengan noUnusedLocals/noUnusedParameters dan pemeriksaan unreachable/label lulus. Pemeriksaan komentar TODO/FIXME, debug, placeholder dan mock tidak menghasilkan kandidat penghapusan yang dapat dibuktikan dari source aktif. Fixture pengujian, placeholder form yang berfungsi, log error yang disengaja dan script CLI dipertahankan. Coverage metode ini tidak membuktikan absennya setiap kemungkinan dead branch yang tergantung data atau konfigurasi eksternal.

## Inventaris file source

File dihapus `resources/js/components/ui/skeleton.tsx`.

39 file dimodifikasi (termasuk versi rilis wajib):

- `resources/js/hooks/` (6) — `use-appearance.tsx`, `use-clipboard.ts`, `use-current-url.ts`, `use-mobile-navigation.ts`, `use-initials.tsx`, `use-two-factor-auth.ts`.
- `resources/js/components/ui/` (9) — `badge.tsx`, `card.tsx`, `dropdown-menu.tsx`, `button.tsx`, `input-otp.tsx`, `sidebar.tsx`, `sheet.tsx`, `breadcrumb.tsx`, `dialog.tsx`.
- `resources/js/components/engineering/` (7) — `asset-costs.tsx`, `core/work-list.tsx`, `core/budget-workspace.tsx`, `core/approval-inbox.tsx`, `core/workspace-query.ts`, `core/types.ts`, `workspace/form.tsx`.
- `app/Http/Controllers/Api/V1/` (15) — `SppController.php`, `FinancialDashboardController.php`, `BastFinalController.php`, `ProjectTaskController.php`, `ProjectTestingController.php`, `BudgetReviewController.php`, `ProjectPlanController.php`, `BastDraftController.php`, `EngineeringReportsController.php`, `PunchListController.php`, `MaterialReceiptController.php`, `AuthorityDelegationController.php`, `AssetCostController.php`, `ProjectAssetController.php`, `BudgetDraftController.php`.
- `app/Engineering/MasterCsv.php`, `config/engineering.php`.

Inventaris dokumentasi diperbarui pada changelog, progress, checklist, scope, catatan sesi, handoff dan register checksum. Source lainnya diperiksa menggunakan hash baseline dan diff file yang diubah. Tidak ada perubahan test suite untuk memaksa hasil lulus.

## Baseline dan regresi

| Pemeriksaan | Sebelum | Sesudah |
| --- | --- | --- |
| Vite build aktif, TypeScript, `vp check`, 83 SSR/helper (`scripts/check-ui.sh`) | Lulus | Lulus, diulang setelah prune npm |
| TypeScript tambahan `--noUnusedLocals --noUnusedParameters --allowUnreachableCode false --allowUnusedLabels false` | Lulus | Lulus |
| Pint seluruh source PHP | 34 file gagal format | 34 file yang sama dengan aturan yang sama, 0 kegagalan pada file yang diubah |
| PHPStan level 7 | 1.599 diagnostik | 1.588 diagnostik, 30 detail pertama identik |
| PHPUnit unit/integration/feature MariaDB privat, suite penuh | 185/260 lulus, 75 gagal, 3.821 assertion | 185/260 lulus, 75 gagal, 3.821 assertion |
| Sintaks PHP (`php -l`, 342 file) | Diperiksa lewat baseline Pint/PHPStan/PHPUnit | Lulus 342 file |
| Registry route JSON | 303 route | Identik byte-for-byte |
| Kontrak REST | 259 operasi, 1.727 referensi | Lulus, angka identik |
| Registry Artisan dan schedule | Terekam | Identik |
| AST graph frontend, exports, private method PHP, unreachable statement, duplikasi | 121 file terjangkau, 59 export kandidat, 4 cluster duplikasi PHP, 3 fungsi query identik | 120 terjangkau, 13 export terlindungi, 1 cluster PHP terlindungi, tidak ada fungsi query identik tersisa |
| npm tree instalasi | Enam package extraneous | Tidak ada masalah pada `npm ls --depth=0`, manifest/lockfile cocok SHA-256 |
| Origin lokal dan bundle aktif | Baseline source tersedia | Login dan bundle HTTP 200, config cache menampilkan `2026.12.22-cleanup1` |

Suite MariaDB baseline berlangsung 448.386 ms dan sesudah cleanup 411.657 ms. Durasi adalah satu pengukuran masing-masing, tanpa klaim peningkatan performa. Perbandingan 75 identitas tes gagal dan seluruh pesan gagal setelah normalisasi UUID request_id menunjukkan **0 kegagalan baru, 0 kegagalan hilang dan 0 perubahan pesan**. Tes yang gagal sudah tercatat sebelum perubahan. PHPStan melaporkan aggregate diagnostik dan 30 detail pertama melalui wrapper host, sehingga pembandingan setiap diagnostik secara individual tidak tersedia. Contoh baseline meliputi tipe generik Eloquent, nilai tipe array, dan return type yang belum ditulis. Tidak ada aturan static analysis atau testing yang dinonaktifkan.

| Kelas tes baseline gagal | Jumlah |
| --- | ---: |
| PoCostLedgerTest | 12 |
| AssetCostsTest | 10 |
| BastFinalTest, SppTest | 9 masing-masing |
| ClientRequestWorkflowTest | 6 |
| PrivateDocumentsAuditTest | 4 |
| ProjectAssetTest, ProjectCloseoutTest, ProjectPlanningTest, WorkManagementTest | 3 masing-masing |
| CloseoutCostRulesTest, ProjectTestingTest, WorkspaceUxTest | 2 masing-masing |
| AssetCostConcurrencyTest, BastDraftTest, CloseoutConcurrencyTest, PlanningPrerequisiteTest, PoCostConcurrencyTest, RequestSelfReviewTest, RoleDashboardTest | 1 masing-masing |
| Total | 75 |

Sebanyak 72 kegagalan berkaitan dengan suite historis yang sebelumnya telah diketahui. Tiga kegagalan tambahan baseline `WorkManagementTest` terjadi pada tengah malam Asia/Jakarta saat tanggal UTC masih hari sebelumnya. Fixture memakai tanggal Asia/Jakarta, sementara validasi `before_or_equal:today` menolak `work_date` dengan HTTP 422. Kasus tersebut adalah `test_project_task_plan_generates_weights_and_supports_multiple_subtask_assignees`, `test_project_task_plan_preserves_existing_task_identity_milestone_and_progress`, dan `test_core_plan_milestone_links_schedule_and_revision_history_are_scoped`. Ketiga kegagalan muncul kembali dengan pesan yang sama sesudah pembersihan. Tes dan validasi tidak diubah.

### Runtime dan browser

Playwright MCP dijalankan menggunakan nginx/PHP-FPM HTTPS loopback dan database MariaDB privat dari fixture segar. Matriks mencakup delapan role dan dua akun Client untuk memeriksa scope record, navigasi, URL langsung yang tidak diizinkan, login Fortify, keyboard sidebar, ukuran layar dan error halaman. Pengujian filter approval/Budget dan ekspor CSV laporan terlingkup juga lulus. Pengujian tema dan RAB 100 baris mencakup validasi batas 101, replay idempotensi, fokus, dan render tabel. Pemeriksaan pengaturan akun pada run awal berhenti karena harness belum melakukan konfirmasi password yang memang diperlukan Fortify. Ulang khusus melalui prompt konfirmasi yang benar lulus, termasuk profil, keamanan, tema, keyboard, menu akun dan viewport sempit. Tidak ada perubahan source untuk koreksi harness tersebut.

Dua belas skenario pengadaan aktif lulus, mencakup SPP item dan validasi duplikat, persetujuan Manager, plafon tahunan, PO dengan alokasi SPP parsial, persetujuan dan actual resmi, penerimaan parsial oleh Member tanpa nilai moneter, verifikasi Leader, retur, saldo serta pengajuan, rekomendasi dan persetujuan Budget independen.

Empat skenario RAB/Project planning lulus pada pengulangan Playwright. Leader mengisi sepuluh baris RAB dan memeriksa fokus serta footer versi, membuat dua tugas dengan lima subtugas dan PIC jamak, Member mengajukan progres, Leader memverifikasi hasil dan rollup menjadi 10,00%. Run pertama lulus dua skenario awal tetapi berhenti pada timeout penantian status progres dengan tanggal default Jakarta. Pengulangan harness menangani respons 422 khusus `work_date` dengan memasukkan tanggal kalender UTC yang valid lewat form jika diperlukan, kemudian menguji seluruh alur hingga verifikasi. Ini adalah pengujian input yang diterima pada batas tanggal baseline, tanpa perubahan validasi aplikasi. Bukti pengulangan tercatat pada `browser-plan-retry.log`.

Bukti mentah tercatat pada `baseline-failures.json`, `final-failures.json`, `phpunit-comparison.json`, `baseline-phpstan.json`, `final-phpstan.json`, `baseline-pint.json`, `final-pint.json`, `final-ui-after-prune.log`, `browser.log`, `browser-settings.log`, `browser-procurement.log`, `browser-plan.log`, `routes-before.json`, `routes-final.json`, `source.diff`, dan metrics di direktori privat audit. Penerimaan penuh seluruh kondisi data produksi dan pembaca layar fisik berada di luar bukti pemeriksaan ini. Kontrol auth dan akses diuji dengan akun fixture. ClamD dan pengaturan upload tetap tersedia, tanpa pengujian ulang upload live trial atau perubahan runtime server dalam sesi ini.

## Risiko residual dan pemeliharaan

Kegagalan suite legacy dan PHPStan perlu backlog terpisah untuk menyelaraskan ekspektasi lama dengan keputusan bisnis yang sah. Tiga kasus WorkManagementTest juga memerlukan penanganan tanggal bisnis terhadap perbedaan UTC dan Asia/Jakarta sebagai pekerjaan terpisah karena memengaruhi validasi tanggal produksi. Gunakan hasil audit ini sebagai baseline untuk quality gate, tanpa melemahkan lint atau menghapus tes lama. Audit penggunaan export TS, private method PHP, package extraneous dan duplikasi atomik dapat diulang pada setiap perubahan modul. Retensi file build lama memerlukan kebijakan masa dukungan tab yang disetujui sebelum penghapusan. Penghapusan route lama membutuhkan inventaris client eksternal dan keputusan kompatibilitas tersendiri.

Roadmap tidak dinaikkan melalui cleanup. F13.8 masih menunggu pemeriksaan pembaca layar nyata dan F14.6 menunggu penerimaan UAT pemilik proses. F14.4 Blocked dan F12.1–F12.4 Deferred. [Roadmap](../ROADMAP_CHECKLIST.md) · [Keputusan](../DECISIONS.md) · [UAT trial](../UAT_TRIAL_20261222.md).
