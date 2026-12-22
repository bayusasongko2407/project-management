# Pedoman UI/UX Engiboard

Status: sumber kebenaran UI/UX untuk source aktif. Diperbarui 21 Desember 2026.

Dokumen ini mencatat teknologi dan pola yang ditemukan di source, target desain yang wajib diikuti, serta rekomendasi yang belum dibuktikan. Gunakan bersama [AGENTS.md](../AGENTS.md), [register keputusan](DECISIONS.md), [peta supersession](SPECIFICATION_OVERLAY.md), [peta scope source](SOURCE_SCOPE.md), dan ADR modul terkait. Keputusan bisnis/otorisasi selalu mengungguli contoh visual atau rekomendasi eksternal.

## 1. Ringkasan aktual dan entrypoint

| Area | Kondisi pada source aktif |
| --- | --- |
| Backend dan template | PHP 8.3.37, Laravel 13.46.0, Blade untuk app shell dan halaman non-Inertia. Composer mengelola paket PHP. |
| Frontend | React 19.3.1, TypeScript 5.9.3, Inertia React 3.11.0. Routing halaman web ditangani Laravel/Inertia; tidak ada React Router. |
| CSS dan build | Tailwind CSS 4.3.5, CSS global `resources/css/app.css`, Vite Plus/Vite, npm dengan `package.json` dan `package-lock.json`. Versi patch merujuk lockfile/runtime saat audit, bukan range manifest. |
| Komponen | Primitive lokal `resources/js/components/ui/` dibangun dengan pola shadcn/Radix. `components.json` mengonfigurasi style New York, alias `@/components/ui`, `resources/css/app.css`, CSS variables, dan Lucide. Tidak ada dependensi npm `shadcn` pada manifest, sehingga config/registry tidak berarti CLI/MCP shadcn terpasang atau aktif. |
| Ikon dan tipografi | `lucide-react`; Instrument Sans dimuat melalui konfigurasi Vite/font. Gunakan ikon dekoratif sebagai `aria-hidden` dan beri label pada tombol ikon. |
| State dan data | State tampilan lokal memakai React hooks. Data OPE/Project diambil lewat `resources/js/api/engineering.ts` ke REST API Laravel. API adalah otoritas data, akses, validasi, status dan angka biaya. Jangan menambah global state library tanpa kebutuhan yang disetujui. |
| Route workspace | `/work`, `/work/{module}`, `/work/{module}/{record}`, dan `?tab=...`; `/dashboard` mengarah ke `/work`. `/engineering` dan subroute web lamanya telah dihapus. Rute API tetap `/api/v1/core` dan tidak identik dengan URL halaman. |
| Struktur aktual | `resources/js/pages/engineering/work.tsx`; shell dan modul pada `resources/js/components/engineering/core/`; primitive di `resources/js/components/ui/`; layout/auth/settings pada `resources/js/layouts/` dan `resources/js/pages/`; Blade shell `resources/views/app.blade.php`. Nama folder `engineering` adalah namespace source, bukan URL web. |
| Tema | Token CSS semantic di `resources/css/app.css`, format OKLCH, tema terang pada `:root` dan gelap pada `.dark`; pilihan appearance starter tersedia. Radius dasar `0.625rem` dengan turunan lg/md/sm. Spacing/grid memakai utility Tailwind; tidak ditemukan skala elevation/shadow semantic terpusat selain utility komponen. |
| Breakpoint | Tailwind CSS 4 dengan breakpoint bawaan `sm` 640px, `md` 768px, `lg` 1024px, `xl` 1280px, `2xl` 1536px. Tidak ditemukan override `--breakpoint-*`; CSS workspace punya aturan khusus sempit sampai 640px. Layout utilities Tailwind mobile-first ([referensi resmi](https://tailwindcss.com/docs/responsive-design)). Arah desain baru memprioritaskan workspace desktop, dengan adaptasi pada layar sempit. |
| Konfigurasi AI/MCP | Skill teknis project berada di `docs/skills/`, domain pada `specification/.agents/skills/`; template MCP project di `docs/codex/engiboard-mcp.toml`. UI UX Pro Max tersedia di skill pengguna `~/.agents/skills/ui-ux-pro-max/`. Frontend Inspo dan shadcn tools tersedia di runtime sesi ini; status Codex CLI tetap `enabled / Unsupported` pada kolom Auth. `components.json` mengonfigurasi shadcn-style lokal tetapi bukan bukti MCP aktif. |

Gunakan bukti dari manifest/lockfile, komponen aktual dan keputusan aktif. Jangan menyimpulkan semua browser/peran telah lulus acceptance hanya dari keberadaan komponen, SSR, atau build.

## 2. Produk, pengguna, dan batas bisnis

Engiboard mendukung operasional Engineering dan pengelolaan proyek teknik. Pengguna aktif mencakup Administrator, Engineering Manager, Project Leader, Project Member, Engineering Administration, Engineering Fixed Asset, Engineering Analyst, dan Client. Menu, record, pilihan, KPI, pencarian, ekspor, file, count, dan route harus dibatasi oleh permission serta scope server untuk peran dan penugasan terkait.

- OPE dan Project adalah record/workflow terpisah. Client hanya mengakses OPE miliknya; tidak menampilkan atau membuka Project internal.
- Budget allocation adalah pagu resmi, terpisah dari estimasi RAB. Angka dan status authoritative berasal dari server.
- BAST OPE untuk Engineering yang berwenang hanya melihat/mengunggah. Client tidak memperoleh aksi tanda tangan, penerimaan, persetujuan, atau Project melalui pola ini.
- D39 memprioritaskan pencatatan mandiri PO, penerimaan dan retur berdasarkan bukti operasi serta kewenangan. Sinkronisasi eksternal berstatus Deferred/Disabled. Actual Cost mengikuti PO yang disetujui dan data yang belum tersedia ditampilkan sebagai belum tersedia.
- Tidak ada role/posting Finance. Cost Control adalah Engineering Analyst dan actual cost bersumber dari PO sesuai keputusan aktif.
- Status implementasi dan batas modul ada pada `docs/DECISIONS.md`, `docs/SOURCE_SCOPE.md`, `docs/ROADMAP_BASELINE.md`, dan dokumentasi modul. Persetujuan desain tidak membuktikan fitur sudah diterapkan atau diterima.

Aturan ini merujuk ke keputusan aktif, bukan membangun ulang katalog navigasi atau role-dashboard statis. Tentukan navigasi dari kemampuan source dan API, bukan menyalin daftar historis.

## 3. Sumber kebenaran dan resolusi konflik

Urutan otoritas:

1. Instruksi pengguna terbaru dan keputusan aktif `docs/DECISIONS.md` serta ADR aktif.
2. `docs/SPECIFICATION_OVERLAY.md` untuk konflik baseline, batas scope aktif pada `docs/SOURCE_SCOPE.md`, dan kontrak runtime yang benar-benar ada.
3. Pedoman ini untuk pola visual/interaksi bersama.
4. Skills teknis/domain untuk prosedur implementasi, setelah overlay dibaca.
5. UI UX Pro Max, Frontend Inspo, shadcn/ui, serta referensi lain hanya sebagai saran pola.

Jika konflik belum selesai, pertahankan perilaku yang lebih sempit/aman dan tandai sebagai gap. Jangan mengarang business rule atau mengubah status roadmap. Specification asli tetap dipertahankan.

`docs/DESIGN_SYSTEM.md` adalah single source of truth visual dan interaksi. Gunakan [`docs/ROLE_PERMISSION_MATRIX.md`](ROLE_PERMISSION_MATRIX.md) untuk membaca target permission dengan catatan source-vs-target-nya; jangan menafsirkan candidate permission sebagai grant runtime. ADR mencatat keputusan bertanggal, bukan katalog komponen terkini. Review dan laporan UX lama adalah bukti historis; bagian yang bentrok dengan `/work` mengikuti pedoman ini dan source terkini.

## 4. Identitas visual dan design tokens

Token yang telah diimplementasikan berada di `resources/css/app.css`; jangan membuat palet kedua, mengganti nilai tanpa alasan, atau menulis nilai literal berulang jika token semantic tersedia.

| Peran token | Implementasi sekarang | Aturan penggunaan |
| --- | --- | --- |
| Surface/text | `background`, `foreground`, `card`, `popover`, `muted`, `accent` | Pakai nama semantic. Bedakan elevasi hanya bila membantu hubungan konten atau overlay. |
| Aksi utama | `primary`, `primary-foreground`, `ring` | Untuk aksi utama dan fokus. Warna primer juga boleh menjadi aksen kecil pada wordmark/mark brand; jangan menjadikannya surface dekoratif besar atau warna semua status. |
| Error/destructive | `destructive`, `destructive-foreground` | Error dan aksi berbahaya. Sertakan teks dan konteks tindakan. |
| Batas/kontrol | `border`, `input`, `ring` | Batas tipis dan fokus yang terlihat. Fokus bukan sekadar perubahan warna samar. |
| Status | `.status-good`, `.status-wait`, `.status-muted`; token `status-good*` dan `status-wait*` | Warna status memakai custom property untuk tema terang/gelap dan komponen memakai kelas status bersama. Periksa kontras aktual dan beri label teks; warna tidak boleh menjadi satu-satunya pembawa arti. Tambah status baru hanya bila ada makna domain yang nyata. |
| Grafik | `chart-1` sampai `chart-5` | Warna telah tersedia, bukan bukti grafik atau palet data sudah diterapkan. Gunakan label/legenda dan ringkasan data alternatif. |
| Sidebar | `sidebar-*` | Untuk surface navigasi saja. Jangan hardcode warna nav lain yang menyaingi token. |
| Radius | `--radius: 0.625rem`; turunan `--radius-lg/md/sm` | Ikuti skala existing. Gunakan radius lebih kecil pada kontrol dan hindari membungkus setiap baris/section menjadi kartu. |
| Typeface | Instrument Sans; fallback system sans | Gunakan hirarki dan ukuran Tailwind yang sudah dipakai. Jangan menambah font eksternal atau mengubah font tanpa kebutuhan terbukti dan persetujuan dependency bila perlu. |

Spacing menggunakan skala Tailwind yang dipakai komponen; grid memakai utility layout Tailwind. Tidak ditemukan skala elevation/shadow semantic terpusat; ikuti utility lokal yang sudah ada dan hindari menambahkan shadow dekoratif sebagai default.

Komponen workspace, autentikasi dan pengaturan memakai token warna semantic yang sama. Surface autentikasi memakai panel berjudul dan identitas Engiboard; pengaturan akun memakai navigasi bagian yang menandai halaman aktif. Header workspace menampilkan judul dan deskripsi modul, sementara panel bersama menggunakan pemisah yang jelas. Foreground navigasi aktif mengikuti kontras surface `sidebar-primary` pada masing-masing tema. Pengecualian literal dibatasi pada kebutuhan fungsi seperti latar putih QR agar dapat dipindai, scrim overlay dialog, dan fallback pre-paint HTML di `resources/views/app.blade.php`; fallback merujuk `--background` setelah CSS dimuat. Teks antarmuka ditulis dalam Bahasa Indonesia; pertahankan istilah produk/teknis yang sudah dikenal (misalnya OPE, Project, passkey, TOTP) secara konsisten.

Implementasi belum memiliki token khusus untuk setiap kebutuhan desain. Jika token baru diperlukan, jelaskan kebutuhan, cari padanan semantic, periksa light/dark, lalu ubah token dan dokumentasikan bersama implementasinya. Nilai spacing Tailwind mengikuti skala bawaan yang telah dipakai; grid/layout ditentukan konten dan breakpoint, bukan angka arbitrer.

Footer `WorkShell` pada workspace dan pengaturan menampilkan `engineering.application_version` dari API `me`. Setiap rilis perubahan aplikasi harus menaikkan kode unik di `config/engineering.php` dan memastikan konfigurasi cache serta build aktif menyajikan versi baru, sesuai [AGENTS](../AGENTS.md). Kode aplikasi berbeda dari versi bisnis OPE/Project.

Halaman `/work/configuration` memakai submenu workspace melalui `?section=` dan ringkasan status. Bagian konfigurasi membuka daftar atau nilai tersimpan terlebih dahulu; form tambah/ubah dibuka melalui aksi eksplisit. Aksi hapus hanya tersedia bila didukung business rule dan server. Form yang memperbarui konfigurasi harus memuat nilai dan versi server, memperlihatkan pilihan lama yang tidak lagi tersedia, serta tidak mengosongkannya secara tersembunyi. UI menyembunyikan section dan aksi sesuai izin; server tetap menegakkan otorisasi.

Untuk menu daftar, tampilkan data dan status lebih dahulu; sediakan pencarian/filter bila sesuai volume dan akses, lalu tampilkan form melalui tindakan yang jelas. Modul ringkasan, progres dan integrasi tetap menggunakan penyajian sesuai tugasnya, bukan dipaksa menjadi CRUD. `ActionForm` dan `Field` memakai validasi bersama agar kesalahan server terhubung ke field serta tersedia dalam ringkasan.

Pada source saat ini, daftar master pada Konfigurasi memakai `StructuredList`: tabel semantik dengan caption di desktop dan daftar berlabel pada layar kecil. State kosong dan filter tetap spesifik terhadap data; tombol dan kolom mengikuti akses server. Gunakan pola ini saat kolom membantu perbandingan, bukan sebagai kewajiban untuk ringkasan atau workflow.

### Hirarki informasi

- Satu judul halaman yang menjelaskan tugas atau objek aktif. Subjudul menjelaskan konteks, cakupan, status atau periode bila relevan.
- Urutkan informasi: orientasi/konteks → status dan tindakan yang tersedia → data utama → metadata/audit.
- Gunakan angka tabular untuk kolom kuantitas/nilai bila perlu dibandingkan. Rata-kanan angka, pertahankan satuan/mata uang, gunakan simbol Master Mata Uang dan format Indonesia untuk nilai terbaca, serta jangan menghitung ulang nilai resmi pada browser. Form angka memakai nilai desimal asli; form PO menampilkan kode dan simbol di dropdown dan kurs IDR tetap 1.
- Tabel dan form boleh padat untuk pekerjaan operasional, namun label, keterbacaan dan pemisahan kolom tidak boleh dikorbankan.

### Layout

- `/work` dan seluruh halaman `settings/*` memakai `WorkShell` yang sama dengan navigasi sesuai izin dari API `me`. Untuk halaman pengaturan baru, gunakan `SettingsLayout` tanpa membungkusnya lagi dengan `AppLayout`; gunakan state loading/error dan retry saat identitas gagal dimuat, serta jangan menampilkan tautan yang memerlukan izin sebelum izin tersedia. Backend tetap menegakkan akses. Pertahankan URL saat berpindah record/module, refresh, back/forward; tab yang didukung berada di query URL.
- Ringkasan menautkan ke pekerjaan nyata dan data terlingkup. Jangan menambahkan KPI dummy atau dashboard cards yang tidak membantu keputusan/tugas.
- Detail OPE dan Project mengikuti agregat yang benar. Jangan mencampur histori, header, status atau route lintas agregat.
- Rancang layar pengisian untuk desktop 1366 × 768 terlebih dahulu dan gunakan ruang tambahan pada 1920 × 1080. Pada layar sempit, reflow panel secara berurutan dan sediakan scroll di dalam tabel bila perlu.
- Shell/account/navigation menggunakan komponen aktual. Jangan mengasumsikan perilaku sidebar collapsible atau drawer tertentu tanpa memeriksa versi komponen yang sedang digunakan.

### Pola desktop A+B+D

D45 memakai tiga pola workspace. [Kerangka menu, form dan API](design/DESKTOP_WORKSPACE.md).

- **A · Header dan tabel isian.** Konteks dokumen diisi sekali. Kolom input berulang memakai satu header, editor yang sesuai tipe data, dan satu area tindakan simpan. Pertahankan header saat tabel panjang, beri label aksesibel pada sel seperti “Kuantitas, baris 4”, dan arahkan fokus ke baris baru atau sel yang gagal. Kuantitas dan harga rata kanan. Saat tanggal, unit, atau PIC hanya menawarkan pilihan sah, gunakan kontrol yang sesuai dengan data master terlingkup.
- **B · Edit satu baris.** Mulai dari data dan aksi **Ubah**. Tampilkan **Simpan** dan **Batal** untuk baris tersebut saat edit. Saat server menolak, pertahankan nilai yang sedang diketik dan beri pesan pada field terkait.
- **D · Daftar dan detail berdampingan.** Pertahankan filter, halaman, dan pilihan record pada refresh dan navigasi kembali. Pindah pilihan menampilkan detail sesuai ID yang dipilih. Tindakan beralasan, versi, lampiran dan histori mengikuti modul. Pada layar sempit, detail dapat membuka halaman tersendiri dengan jalur kembali ke daftar.

Form rutin menggunakan satu halaman kerja dengan bagian yang dapat dibaca langsung. Tahap bisnis yang memang punya keputusan terpisah seperti validasi impor, persetujuan dan penerbitan menggunakan aksi masing-masing. Gunakan tabel semantik dengan urutan Tab yang jelas. Sediakan pintasan grid hanya jika navigasi, edit, dropdown dan keluar dari sel sudah bisa dijalankan dengan keyboard. Tempatkan error pada sel atau baris serta ringkasan yang bisa difokuskan. Header atau footer yang tetap terlihat perlu memberi ruang pada fokus keyboard.

## 5. Component architecture

1. Cari padanan di `resources/js/components/ui/` dan area `engineering/core/` sebelum menambah komponen. Reuse primitive lokal dan API mereka; hindari salinan dengan style/keyboard behavior berbeda.
2. Komponen UI mengatur presentasi. Validasi final, permission, status, angka, versioning, audit dan scope selalu dikerjakan server/API.
3. Komposisi mengutamakan struktur semantik. Gunakan Card/Panel hanya untuk kelompok informasi yang memiliki hubungan/aksi bersama. Jangan menumpuk panel dekoratif atau membuat badge tanpa informasi baru.
4. Variants/state gunakan `class-variance-authority`, utilitas kelas, token, dan pola yang sudah tersedia bila cocok. Jangan menambah dependency agar dapat meniru contoh referensi.
5. Form field punya label nyata, petunjuk yang perlu, required/optional yang jelas, error per field yang terhubung ke kontrol, serta ringkasan error bila banyak. Pertahankan input valid saat submit gagal.
6. Dialog hanya untuk aksi singkat/terfokus. Form panjang atau beberapa tahap berada di halaman/konteks yang sesuai. Konfirmasi destruktif menjelaskan record dan konsekuensi serta menerima alasan jika workflow mengharuskan alasan.
7. Tombol/ikon memiliki nama aksesibel, disabled state dan pending state. Jangan membuat elemen tampak aktif yang tidak punya aksi.
8. Status, badge dan warna mengikuti bahasa bisnis yang konsisten, teks eksplisit dan riwayat/aktor bila dibutuhkan. Jangan menyamakan status UI dengan transisi server.

Untuk workspace `/work`, `WorkShell` menambahkan `.workspace-content` pada landmark `main` agar ritme tabel, field native, dan fokus tautan dari `resources/css/app.css` berlaku konsisten. Gunakan `Panel` untuk kelompok informasi yang punya konteks/aksi bersama dan `PanelSection` untuk subbagian; header panel menggunakan surface muted dan divider, sedangkan antarbagian dipisahkan border. Pertahankan pola ini lintas OPE, Project, konfigurasi, daftar, histori dan progres. Jangan membuat kartu tersarang untuk sekadar menambah pemisah.

Inventory komponen starter dapat berubah karena cleanup. Selalu periksa file saat ini, jangan menyalin daftar implementasi ux1 atau menganggap file yang disebut di laporan lama masih ada.

## 6. UX operasional

### Informasi dan navigasi

- Beri nama menu dengan istilah kerja yang dikenal peran; kelompokkan sesuai alur yang benar-benar tersedia. Tampilkan hanya tujuan yang diizinkan, namun tetap lindungi deep link di backend.
- Jaga lokasi pengguna: breadcrumb, judul record, nomor/status, tab/section aktif, filter dan halaman yang relevan. Simpan/refresh tidak seharusnya membuang konteks tanpa alasan.
- Gunakan navigasi browser normal dan URL yang dapat dibagikan/dipulihkan untuk state yang memang didukung. State transient seperti menu terbuka tidak perlu masuk URL.
- Jelaskan prasyarat yang belum terpenuhi, siapa aktor berikutnya bila diketahui, dan tindakan lanjutan yang sah. Jangan menyembunyikan proses disabled seolah-olah hilang atau memberi aksi palsu.
- Sediakan pencarian/filter yang mempertahankan kata kunci literal dan scope API. Beri label filter, jumlah hasil, reset yang jelas, dan empty state spesifik untuk “belum ada data” versus “tidak ada hasil”.

### Daftar dan data padat

- Pertahankan header kolom, keterkaitan label-nilai, sorting/filter state yang jelas, pagination server dan fokus setelah perpindahan halaman.
- Di ponsel, kartu menampilkan identifier/judul, status, data pembeda yang paling berguna, dan aksi utama. Urutkan label sebelum nilai dan jangan menyembunyikan field yang menentukan keputusan.
- Tautan record gunakan nama yang jelas, bukan hanya ikon. Aksi sekunder masuk menu berlabel. Hindari menu aksi per baris yang tidak bisa dioperasikan keyboard.
- Bila tabel benar-benar perlu di-scroll, sediakan indikator konteks kolom dan pastikan pengguna keyboard dapat mencapai area tabel tanpa kehilangan fokus.
- Empty, loading, failed, stale, dan no-access merupakan kondisi berbeda. Retry hanya untuk kegagalan yang dapat dicoba ulang.

### Form dan transaksi

- Kelompokkan field sesuai tugas. Urutkan dari konteks/identitas ke detail, lampiran, lalu konfirmasi. Gunakan default hanya bila aman dan dapat dijelaskan.
- Kurangi input ulang dengan prefill data tepercaya yang terlingkup, tanpa menyamarkan snapshot, sumber, atau nilai yang read-only. Tampilkan field wajib, format, batas dan dampak dengan dekat.
- Submit sekali: tombol pending, cegah klik ganda, cegah respons lama mengubah record lain, dan pertahankan input saat validasi/server gagal.
- Sukses menyebut hasil nyata dan menyediakan jalur berikutnya. Konflik/versi usang meminta reload/review; jangan menghapus input pengguna diam-diam.
- Tindakan destruktif atau sulit dibalik perlu nama objek, konsekuensi, alasan bila diwajibkan, dan konfirmasi eksplisit. Jangan meminta konfirmasi tambahan untuk tindakan rutin yang mudah dipulihkan.
- Lampiran menunjukkan format/ukuran yang memang didukung endpoint, progress dan error per berkas. Jangan mengklaim berkas aman sebelum server menyatakan pemindaian selesai.

### Feedback dan status

- Loading: pakai indikator/status yang tenang, set `aria-busy` pada area yang berubah, hindari skeleton palsu yang menggeser kontrol penting.
- Empty: jelaskan mengapa kosong dan aksi yang sah untuk mulai/mengubah filter, tanpa CTA yang tidak tersedia.
- Error: bahasa yang dapat ditindaklanjuti; hubungkan error validasi ke field dan tampilkan error umum untuk kegagalan lain. Jangan membocorkan stack trace atau data privat.
- Pada UI aktif, gunakan `LoadingNotice`, `ErrorNotice`, dan `EmptyNotice` dari `resources/js/components/ui/feedback.tsx` untuk state tingkat halaman/section. Jangan mengganti pesan validasi per field atau status domain dengan error global.
- Success: konfirmasi perubahan/aksi spesifik dan pertahankan konteks. Jangan menyatakan “tersimpan” sebelum respons sukses server.
- Disabled: jelaskan prasyarat bila alasan diketahui, atau hindari menampilkan kontrol bila capability memang tidak tersedia.

## 7. Responsive, keyboard, dan accessibility

Target desain adalah **WCAG 2.2 AA**. Status pemenuhan belum dibuktikan menyeluruh. Laporan UI sebelumnya secara eksplisit menyisakan acceptance browser, kontras, pembaca layar, mobile dan pengujian lintas peran; jangan klaim pass tanpa evidence baru.

Checklist untuk setiap perubahan frontend:

- Semua fungsi dapat dioperasikan dengan keyboard, urutan Tab mengikuti struktur, indikator fokus terlihat, dialog menjaga fokus/menutup dengan Escape bila sesuai, dan fokus kembali ke pemicu setelah tutup.
- Gunakan `button`, `a`, `label`, heading, landmark, tabel dan form native/semantik yang benar. Jangan membuat elemen klik non-semantic tanpa keyboard equivalent.
- Set label/nama kontrol yang bermakna. Ikon dekoratif tersembunyi dari assistive tech; ikon-only action punya accessible name. Error pakai teks dan relasi `aria-describedby`/`aria-invalid` yang benar. Status async diumumkan melalui live region/status role seperlunya.
- Kontras teks normal minimal 4.5:1, teks besar minimal 3:1, dan komponen grafis/focus yang diperlukan minimal 3:1 terhadap warna yang berdekatan. Verifikasi pasangan warna aktual dalam mode terang dan gelap, bukan berdasar nama token.
- Token `--ring` memakai warna primer semantic pada kedua tema. Audit lokal 18 Desember menghitung rasio fokus sekitar 7:1 pada surface terang dan lebih dari 17:1 pada surface gelap; destructive foreground pada tema gelap dihitung 4.88:1. Ini pengukuran pasangan token, bukan hasil browser/WCAG acceptance penuh.
- Jangan menyampaikan arti hanya dengan warna, hover, posisi, atau animasi. Hormati `prefers-reduced-motion` dan jangan bergantung pada animasi untuk menyampaikan status.
- Uji lebar layar sempit dan desktop, zoom/reflow, teks panjang, tabel/card, dialog, menu, form dan feedback. Pastikan tidak ada aksi terpotong/bertumpuk atau scroll horizontal halaman yang tidak sengaja.
- Ukuran target interaktif ikuti WCAG 2.2 AA (minimum target 24×24 CSS px dengan pengecualian kriteria). Tombol, input, item menu, dan tombol tutup dialog/sheet bersama memakai tinggi/target sekurangnya 44 CSS px di layar sempit, lalu kembali ke ukuran kompak pada breakpoint `sm`; kontrol lokal lain tetap perlu ditinjau per halaman.
- Grafik memiliki judul, legenda, satuan dan ringkasan/tabel data yang setara. Angka warna saja tidak cukup.

Validasi sumber/API, SSR, lint atau screenshot individual bukan pengganti keyboard dan screen-reader acceptance. Bila tooling tidak tersedia, catat yang tidak diuji.

## 8. Motion dan anti-generic AI design

Gunakan transisi singkat hanya untuk menjelaskan perubahan state, buka/tutup, atau feedback. Hindari animasi dekoratif berulang, parallax, autoplay dan gerak yang menunda tugas. Hormati reduced motion.

Jangan memulai dari template SaaS generik. Sebelum menyusun halaman, tentukan pengguna/peran, tugas yang ingin selesai, data yang membedakan, keputusan yang harus dibuat, kepadatan informasi, dan viewport sasaran.

Hindari gradient tanpa fungsi, glassmorphism berlebihan, radius berlebihan, kartu untuk setiap kontrol/row, nested cards tanpa relasi, badge/ikon dekoratif, whitespace yang membuat data operasional sulit dipindai, heading tak proporsional, animasi yang mengganggu, KPI tidak relevan, warna tanpa arti semantic, layout yang mengabaikan kepadatan, serta variasi komponen lintas halaman tanpa sebab. Pola tersebut boleh dipakai jika memberikan fungsi yang dapat dijelaskan dan bisa diakses.

Setiap keputusan visual khusus harus dapat dijelaskan dengan satu alasan berbasis tugas, hierarchy, konteks domain, status atau keterbacaan. Jika alasan hanya “lebih modern”, pilih pola sederhana yang telah ada.

## 9. Panduan workflow peran dan modul

- Administrator: kelola akun/konfigurasi yang tersedia. UI harus menegaskan cakupan global dan konsekuensi perubahan akses.
- Engineering Manager: keputusan dan overview sesuai permission aktif, dengan alasan/status/version yang jelas.
- Project Leader: konteks proyek yang dipimpin, rencana, pekerjaan tim dan blocker. Aksi mengikuti status/assignment server.
- Project Member: tugas yang ditugaskan, pelaporan progres, penerimaan/retur bila memang enabled. Jangan tampilkan keputusan yang bukan kewenangannya.
- Engineering Administration: administrasi OPE/dokumen dan tindakan yang benar-benar tersedia. Jangan membawa ulang peran legacy EA dari seluruh workflow.
- Engineering Fixed Asset: aktivitas aset yang enabled dan scope proyek terkait.
- Engineering Analyst: data biaya/estimasi, SPP, dan actual sesuai sumber PO dan capability yang diterapkan. Jangan memperkenalkan Finance.
- Client: area OPE miliknya saja. Jangan tampilkan Project, Budget Project, WBS/tugas proyek, UAT, SPP/PO, atau BAST Project.

Pada detail OPE, tampilkan status persetujuan dan pelaksanaan terpisah, tanggal kebutuhan, pihak yang menindaklanjuti dan langkah berikutnya sesuai status. Pilihan keputusan Manager menampilkan field yang relevan; histori menyajikan transisi status bila ada snapshot. Ringkasan Client hanya memakai pembaruan yang memang dipublikasikan untuk Client. Form pembatalan/revisi/target mengikuti hak dan kesiapan server; jangan menyamakan fitur source dengan migrasi yang telah diterapkan.

Daftar ini adalah batas perhatian UX, bukan jaminan menu/fitur sudah aktif. Periksa role, assignment, route dan API terkini sebelum implementasi.

## 10. Referensi eksternal dan kompatibilitas

Status diverifikasi ulang 18 Desember 2026. Skill UI UX Pro Max terpasang pada skill pengguna dan telah dibaca. Frontend Inspo serta shadcn MCP tools callable pada runtime sesi ini. Pada Codex CLI host, `codex mcp list` menampilkan kedua server sebagai `enabled`, dengan kolom Auth `Unsupported`; keluaran CLI tersebut tidak membuktikan atau membatalkan ketersediaan tools runtime sesi ini. Status per konteks, hasil pencarian, dan batasnya dirinci di [setup Codex](CODEX_MCP_SETUP.md).

| Sumber | Kompatibilitas dengan stack ini | Cara pakai |
| --- | --- | --- |
| [UI UX Pro Max Skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) | **Compatible with adaptation** sebagai referensi desain; terpasang dan dapat dibaca dari `~/.agents/skills/ui-ux-pro-max/SKILL.md`. | Skill memberi rekomendasi kontekstual, bukan pengganti token dan kebutuhan Engiboard. Pada pekerjaan ini dipakai untuk kepadatan dashboard operasional, fokus keyboard yang jelas, pengurangan motion, target sentuh mobile, dan breakpoint; rekomendasi warna/font generator tidak mengganti identitas yang sudah ada. |
| [Frontend Inspo MCP](https://github.com/notsointresting/frontend-inspo-mcp) | Tool callable pada runtime sesi ini; **Reference only** untuk komponen spesifik karena pencarian dashboard/table React/Tailwind tidak mengembalikan snippet. Sumber/tag yang terdaftar dapat **Compatible with adaptation**; upstream 0.3.0 menyatakan tool baca-saja. | `list_sources` berhasil dan mengembalikan 27 sumber; daftar kategori tersedia. Hasil pencarian kosong tidak ditafsirkan sebagai tidak adanya pola pada keseluruhan registry. Jangan mengklaim snippet telah digunakan atau menyalin source yang tidak dikembalikan. |
| [shadcn/ui](https://ui.shadcn.com/docs) dan [MCP](https://ui.shadcn.com/docs/mcp) | Pola komposisi React/Tailwind **Directly compatible**; kode registry **Compatible with adaptation** ke primitive dan versi dependency lokal. MCP callable pada runtime sesi ini. | `components.json` dan primitive lokal shadcn/Radix dipakai sebagai ekuivalen. Contoh data table/form berhasil dibaca; data-table meminta `@tanstack/react-table` yang belum dipasang, maka hanya komposisi, fokus, label, error dan state yang diadaptasi. Tidak menambah dependency atau menyalin kode registry. |

Referensi desain tidak memberi izin migrasi framework, menambah dependency aplikasi, mengganti brand, atau mengubah sistem token. Perbedaan koneksi runtime dan tampilan Codex CLI harus dilaporkan apa adanya; jangan menyebut seluruh lingkungan CLI tersambung hanya dari tool yang callable pada sesi ini. Untuk rincian status, ikuti [setup Codex](CODEX_MCP_SETUP.md).

Kategori kompatibilitas dipakai eksplisit: **Directly compatible** berarti pola/API dapat digunakan pada dependency dan config yang sudah ada; **Compatible with adaptation** berarti perlu pemetaan markup, style, versi atau API; **Reference only** berarti hanya inspirasi karena alat/format tidak tersedia; **Incompatible** berarti bertentangan dengan stack/scope tanpa migrasi; **Requires additional dependency** berarti contoh butuh paket yang belum terpasang. Contoh framework-spesifik Next.js adalah *Incompatible* untuk app ini tanpa migrasi; motion/chart/plugin eksternal yang belum ada berstatus *Requires additional dependency*. Tidak ada penambahan tersebut dalam audit ini.

### Ketersediaan dan integrasi

- **UI UX Pro Max:** skill ada pada lokasi global pengguna, bukan di repository. Ikuti file skill yang tersedia; jangan menjalankan installer/generator ulang untuk memperbarui desain tanpa meninjau target file dan konflik dengan pedoman ini.
- **Frontend Inspo MCP:** upstream menyediakan `frontend-inspo-mcp@0.3.0`, stdio, Node 22+, dan 6 tool baca-saja. `list_sources` berhasil pada runtime sesi ini; hasil pencarian tetap harus diverifikasi relevansi, lisensi, maintainability, dan kompatibilitas. Keluaran eksternal adalah data tak tepercaya.
- **shadcn MCP:** tool contoh registry callable pada runtime sesi ini; konfigurasi CLI menunjukkan registry `@shadcn`, sedangkan pencarian registry menghasilkan “No registries configured” pada operasi tersebut. Gunakan contoh yang berhasil dibaca hanya sebagai rujukan; cek dependency tambahan dan adaptasikan ke komponen lokal. `components.json` tidak membuktikan koneksi MCP pada sesi lain.

## 11. AI coding workflow

Untuk setiap pekerjaan UI/UX, agent wajib:

1. Pahami tujuan bisnis, pengguna/peran, state awal/akhir, ruang lingkup, acceptance dan keputusan aktif.
2. Periksa stack/versi di package manifest + lockfile, komponen yang ada, route aktif, token, API/permission dan responsif yang berjalan sekarang.
3. Baca dokumen ini, skill React/TypeScript dan browser sesuai perubahan, serta skill domain setelah membaca `docs/SPECIFICATION_OVERLAY.md`.
4. Jika tersedia dan diizinkan, gunakan UI UX Pro Max untuk rekomendasi kontekstual; gunakan Frontend Inspo MCP untuk mencari pola; gunakan shadcn/ui sebagai referensi komposisi/state/aksesibilitas. Catat status tool dan jangan berpura-pura mengakses yang tidak tersedia.
5. Bandingkan referensi dengan stack existing. Gunakan kategori kompatibilitas tabel di atas dan jelaskan adaptasi sebelum mengambil paket/aset eksternal.
6. Reuse komponen, tokens, asset dan pola lokal. Jangan menambah dependency, mengaktifkan MCP atau migrasi framework tanpa approval eksplisit.
7. Implementasikan fungsi lengkap: API/otorisasi/scope yang sesuai, navigasi dan URL, semua state form/list, responsive dan accessibility. Jangan mengubah aturan bisnis demi visual.
8. Lakukan validasi fungsional yang diminta/diotorisasi, responsive di viewport sempit/desktop, keyboard/fokus, accessibility, dan screenshot/browser bila tooling tersedia. Jangan menjalankan transaksi/akun trial untuk demo tanpa otorisasi.
9. Perbaiki temuan; laporkan hasil PASS/FAIL/BLOCKED/NOT RUN dan environment. Build/SSR bukan browser acceptance.
10. Audit diff untuk memastikan perubahan hanya pada scope yang diminta, termasuk semua izin, dependency, asset, dokumentasi, progress dan session handoff yang relevan.

## 12. Dokumentasi pendamping dan status bukti

- [Review redesign](UI_UX_REDESIGN_REVIEW.md), [laporan implementasi ux1](UI_UX_IMPLEMENTATION_REPORT.md), dan [daftar file ux1](UI_UX_CHANGED_FILES.md) merekam pekerjaan historis. Daftar lama bukan inventory source aktif dan checklist lama tidak boleh dianggap bukti acceptance hari ini.
- [ADR-028](decisions/ADR-028-workspace-ux-structure.md) mencatat keputusan workspace lama; route web `/engineering` yang dicatat di dalamnya telah dihapus. Scope dan source aktif yang lebih baru mengungguli detail implementasi historis.
- [ADR-041 dan overlay](decisions/ADR-041-final-engineering-scope-and-roadmap.md) menentukan prioritas bisnis, bukan kebebasan mengaktifkan target yang belum ada.
- Dokumen ini tidak mengubah source, status roadmap, permission, API, database, atau dependency. Setiap status implementasi harus diverifikasi pada source dan laporan acceptance terbaru.

## Browser automation

Gate UI mengikuti [Browser Automation](BROWSER-AUTOMATION.md), termasuk Playwright untuk alur pengguna, screenshot, responsif dan aksesibilitas serta Chrome DevTools untuk investigasi tampilan, console, network dan performa.

## Pengisian form dan koreksi per baris

Pada /work, identitas dokumen diisi sekali di atas tabel. Kolom berulang memakai header bersama. Baris yang sedang diisi mendapat penanda fokus sepanjang baris. Sel angka memakai digit selebar sama dan rata kanan untuk membandingkan kuantitas, harga dan persentase. Jarak antarsel lebih rapat pada desktop, sedangkan tinggi kontrol pada layar sentuh mengikuti primitive form.

Ringkasan validasi untuk field bernama menampilkan label field, termasuk nomor baris bila tersedia. Memilih kesalahan membuka bagian terlipat yang membungkus kontrol lalu memindahkan fokus ke isian. Pesan tingkat dokumen tetap terbaca saat server mengembalikan kesalahan tanpa kontrol tujuan.

### Tugas Project, WBS dan RAB kebutuhan

Tugas induk mengelompokkan subtugas dengan garis cabang dan indentasi. WBS dapat membuka atau menutup rincian per induk. Bobot lokal subtugas dan kontribusinya terhadap Project ditampilkan bersama. Tabel RAB mengurutkan Kode Budget, Vendor, Barang/Jasa, Kuantitas, Satuan, Estimasi Harga, Tanggal Dibutuhkan, Prioritas, dan Aksi. Kode Budget mengacu ke alokasi resmi Project dan tahun RAB. Banyak item boleh menggunakan kode yang sama. Item dapat direncanakan sebelum alokasi tersedia. Kode item tetap menjadi identitas internal untuk histori dan SPP.

## Ruang kerja Project Engineering

Project, RAB Kebutuhan, SPP, PO, Penerimaan, dan Aset memiliki menu sendiri. Ringkasan Project menampilkan status dan jumlah yang tersedia serta tautan terfilter. Daftar dan formulir memakai data serta izin modul. Kolom tanpa sumber yang tersedia menampilkan tanda kosong. Project Leader membaca SPP dan keputusan yang tercatat, sedangkan Engineering Manager berwenang memutuskan dokumen. SPP baru dan koreksi menggunakan item dari satu Project dan satu Tahun Budget. SPP historis yang melibatkan beberapa Project tetap dapat ditinjau.
