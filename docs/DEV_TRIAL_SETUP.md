# Trial manual memakai database testing

## ClamD trial persisten · 22 Desember 2026

Trial memakai ClamAV daemon 1.5.5 dari paket Ubuntu yang hash-nya diverifikasi terhadap metadata APT. Daemon berjalan sebagai unit systemd pengguna `engiboard-clamd.service` dengan linger aktif. Binary versi tersebut berada di `~/.local/lib/engiboard-clamd/1.5.5/clamd`, konfigurasinya di `~/.config/engiboard-clamd/clamd.conf`. Service freshclam sistem yang sudah tersedia memperbarui signature di `/var/lib/clamav`; daemon melakukan pemeriksaan signature tiap 600 detik. Pemeliharaan binary memerlukan verifikasi paket versi baru dan uji ulang.

Socket `storage/clamd/clamd.sock` dimiliki akun aplikasi dan grup www, mode 0660, direktori mode 2750. `ENGINEERING_CLAMD_SOCKET` menunjuk socket absolut. Tidak ada port ClamD TCP. Periksa `systemctl --user is-enabled engiboard-clamd.service`, `systemctl --user is-active engiboard-clamd.service` dan PING socket. Setelah restart, tunggu PONG sebelum memeriksa unggahan. Jalankan pembaruan cache konfigurasi jika path socket berubah.

Kebijakan lampiran v1: PDF 20 MB, PNG/JPEG 10 MB, maksimal 20 file, agregat 50 MB, retensi minimum 30 hari. Target HTTPS valid; upload bersih, EICAR dan akses anonim teruji melalui akun fixture. Backup SQL dan lampiran aktual dipulihkan terpisah. RPO/RTO, enkripsi/offsite dan jadwal backup produksi mengikuti D18 serta rilis target yang disetujui. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md).

> Trial 21 Desember 2026 memakai delapan akun yang disetujui pengguna, termasuk satu akun Client dengan akses terbatas pada OPE miliknya. Rujukan Client Request dan konversi ke Project pada riwayat dokumen ini mendeskripsikan alur lama.

Pengembangan source tetap berada di /www/wwwroot/project-management. Source dan checkout aplikasi berada langsung pada root workspace yang sama. Instruksi terbaru pengguna menetapkan engineering_test sebagai database untuk pengujian langsung.

## Konfigurasi yang berlaku

- APP_ENV=local agar workflow development dan perintah Administrator tersedia.
- DB_CONNECTION=mysql dan DB_DATABASE=engineering_test pada MariaDB lokal.
- Kredensial database serta kunci aplikasi diambil dari konfigurasi testing yang sudah disiapkan, tanpa dicetak ke log.
- ENGINEERING_TRIAL_DATABASE=true menandai penggunaan database untuk trial manual.
- ENGINEERING_WORKFLOW_ENABLED=true dan APP_DEBUG=false.
- Cookie sesi khusus engiboard_testing_trial_session dan cache prefix khusus trial.
- .env dan .env.testing memakai mode 600. Konfigurasi sebelumnya disimpan secara privat di storage/app/private/trial-config-backups.

## Akun trial setelah reset 21 Desember 2026

Atas konfirmasi pengguna, 115 tabel lama pada `engineering_test` dihapus tanpa membuat backup baru. Semua migrasi aktif dijalankan kembali. Seeder organisasi dan role membangun master dasar. `EngineeringTrialAccountsSeeder` mengisi delapan akun pada database trial kosong dengan kata sandi yang diberikan melalui input privat. Nama role EA adalah **Engineering Administration** (`engineering_administration`).

| Role | Email trial |
| --- | --- |
| Administrator | `trial.administrator@engiboard.test` |
| Engineering Manager | `trial.engineering-manager@engiboard.test` |
| Project Leader | `trial.project-leader@engiboard.test` |
| Project Member | `trial.project-member@engiboard.test` |
| Engineering Administration | `trial.engineering-administration@engiboard.test` |
| Engineering Fixed Asset | `trial.engineering-fixed-asset@engiboard.test` |
| Engineering Analyst | `trial.engineering-analyst@engiboard.test` |
| Client | `trial.client@engiboard.test` |

Seeder akun trial terpisah dari seeder default. Project, OPE dan konfigurasi penomoran dimulai dari kosong. Catatan teknis ada pada [sesi penerapan](sessions/20261221T063018Z-ca2aa480-trial-roles1.md).

## Menyiapkan database dan membuka aplikasi

Buat backup engineering_test dan private storage sebelum menjalankan migrasi tambahan pada data yang ingin dipertahankan. Kemudian jalankan dari SSH biasa sebagai pengguna aplikasi:

```bash
cd /www/wwwroot/project-management
PHP_BIN=/www/server/php/83/bin/php bash scripts/provision-dev.sh /www/wwwroot/project-management
```

Skrip memilih engineering_test saat flag trial aktif, memeriksa database dan versi MariaDB, menjalankan migrasi tambahan, lalu menyinkronkan role. Jika belum ada Administrator, data akun dan password diminta melalui terminal.

Untuk Cloudflare Tunnel:

```bash
PHP_BIN=/www/server/php/83/bin/php bash scripts/serve-dev.sh /www/wwwroot/project-management https://project.engiboard.web.id
```

Biarkan proses server berjalan pada terminal atau tmux. Arahkan hostname project.engiboard.web.id pada Cloudflare Tunnel ke http://127.0.0.1:20283. Buka https://project.engiboard.web.id dari browser laptop atau ponsel.

Sesi agen telah mencoba penyiapan database tetapi koneksi ditolak dengan kode 2002. Percobaan server sebelumnya juga gagal membuka port dari sandbox. Eksekusi runtime harus dilakukan melalui SSH atau runner yang memiliki akses MariaDB dan port lokal.

## Alternatif SSH tunnel

Jalankan mode lokal pada server:

```bash
PHP_BIN=/www/server/php/83/bin/php bash scripts/serve-dev.sh /www/wwwroot/project-management
```

Dari laptop:

```bash
ssh -L 20283:127.0.0.1:20283 indosoftpedia@ALAMAT_SERVER
```

Buka http://localhost:20283 pada browser laptop. Gunakan mode server lokal atau mode Cloudflare sesuai jalur browser, agar konfigurasi URL dan cookie cocok.

## Perlindungan data trial dan pengujian otomatis

Tes otomatis Laravel dapat mereset tabel melalui RefreshDatabase. Karena engineering_test kini dipakai untuk trial manual, provider aplikasi memeriksa konfigurasi .env sebelum boot suite berbasis MySQL. Bila flag trial aktif dan nama database suite sama dengan database trial, eksekusi ditolak sebelum reset dapat berjalan. Pemeriksaan telah diuji pada checkout ini.

Jalankan pengujian otomatis dari source root dengan fixture terisolasi atau instance database khusus yang terpisah dari trial manual. Simpan hasilnya dalam DEVELOPMENT_PROGRESS.md. Konfigurasi .env.testing tetap tersedia, tetapi menjalankan verify.sh atau PHPUnit terhadap database trial akan dihentikan oleh pemeriksaan ini.

## Alur yang bisa diperiksa

Masuk dengan akun Administrator pada engineering_test, lalu siapkan akun peran untuk trial. Data akun dari database lain tidak ikut dipindahkan. Email menggunakan MAIL_MAILER=log, sehingga tautan verifikasi berada di storage/logs/laravel.log. Perlakukan log yang mengandung tautan verifikasi atau reset sebagai data privat.

Periksa permintaan Client, registrasi proyek, penugasan, WBS, tugas, progres, baseline jadwal, draf dan review RAB, serta notifikasi. SPP membutuhkan RAB berstatus disetujui. Fixture RAB tes otomatis belum ditanam pada database trial. Persetujuan RAB, posting finansial, dan BAST final tetap mengikuti keputusan bisnis yang belum disahkan. Lihat TRIAL_READINESS.md.

Catat halaman, role, langkah, hasil yang diharapkan, serta pesan error saat menemukan kekurangan. Pengujian kinerja terukur, browser otomatis, dan konkurensi MariaDB masih perlu dijalankan pada runtime yang dapat diakses.

## Memastikan tampilan terbaru

Rilis tampilan 2026.12.14-ui1 menampilkan halaman pembuka Engiboard, login Bahasa Indonesia, satu sidebar workspace pada desktop, dan drawer pada ponsel. Setelah masuk, footer menampilkan versi server. Nilai server terbaru yang diharapkan adalah 2026.12.14-cost1. Status belum terverifikasi menunjukkan API yang diakses belum menyediakan field versi.

Skrip startup sekarang memakai root workspace sebagai default dan mencetak Checkout aplikasi. Jika URL masih memperlihatkan halaman awal Laravel, periksa proses yang menjadi origin tunnel. Bila perlu hentikan proses lama dari terminalnya dan jalankan kembali serve-dev.sh dengan argumen root workspace yang eksplisit. Muat ulang halaman untuk mengambil entry aset yang baru.

Peran Administrator menampilkan pengelolaan akun. Untuk pengujian alur proyek, gunakan akun peran terkait dan penugasan yang sesuai. Akses seluruh modul tidak diberikan otomatis kepada Administrator.

Setelah penyatuan folder, hentikan proses serve lama dan jalankan kembali dari root workspace. dev hanya symlink kompatibilitas. Semua perubahan berikutnya dilakukan langsung pada source root.

## Perbaikan mixed content · 14 Desember 2026

Browser melaporkan font, CSS, script, dan navigasi dashboard memakai HTTP di halaman HTTPS. Log startup menunjukkan mode lokal dan APP_URL masih localhost. Source kini mempercayai X-Forwarded-Proto hanya dari 127.0.0.1/::1 tanpa flag startup. Forwarded host dan skema dari alamat lain tidak dipercaya.

Konfigurasi URL trial telah disimpan menggunakan perintah berikut. Perintah dapat diulang saat origin berubah; hanya lima pengaturan URL/sesi berubah, tanpa kredensial atau akses database:

```bash
/www/server/php/83/bin/php scripts/configure-dev-tunnel.php https://project.engiboard.web.id
```

Hentikan proses serve lama dengan Ctrl+C pada terminal SSH yang menjalankannya. Lalu:

```bash
cd /www/wwwroot/project-management
PHP_BIN=/www/server/php/83/bin/php bash scripts/serve-dev.sh
```

Launcher akan menampilkan URL browser HTTPS. Origin Cloudflare tetap http://127.0.0.1:20283; HTTPS berasal dari proxy lokal yang dipercaya. Buka kembali /login, lakukan Ctrl+Shift+R, lalu masuk. Periksa footer versi 2026.12.14-doa1. Jika console masih berisi mixed content atau footer berbeda, catat URL dan versi yang muncul; jangan mengasumsikan cache sebagai penyebab.

Pengaturan trial saat ini memakai secure cookie; akses manual browser dilakukan melalui origin HTTPS. Untuk trial HTTP melalui SSH tunnel, konfigurasi APP_URL/ASSET_URL, Sanctum, dan secure cookie harus disesuaikan kembali ke origin localhost terlebih dahulu.

## Membuka akun yang menunggu verifikasi email

Mailer trial manual saat ini adalah log, sehingga pesan tidak dikirim ke inbox. Halaman verifikasi Bahasa Indonesia menjelaskan kondisi ini. Pengguna tetap harus membuka tautan bertanda tangan untuk akun yang sedang masuk.

1. Klik **Kirim ulang tautan verifikasi** pada browser.
2. Sebagai pengelola trial, dari SSH ekstrak tautan terbaru yang masih valid:

```bash
cd /www/wwwroot/project-management
/www/server/php/83/bin/php scripts/trial-verification-link.php
```

3. Perintah mencetak URL HTTPS yang sudah didekode dan diperiksa tanda tangan serta masa berlakunya. Salin URL tersebut persis seperti yang dicetak, lalu buka di browser yang sedang login dengan akun penerima. Gunakan tautan baru untuk menghindari tautan kedaluwarsa atau URL HTTP lama. Jangan membagikan isi log atau URL verifikasi ke percakapan publik.
4. Setelah verifikasi berhasil, aplikasi mengarahkan ke dashboard Engiboard. Versi server terbaru adalah 2026.12.14-cost1.

Untuk pengiriman inbox sesungguhnya, SMTP yang valid perlu disiapkan terlebih dahulu. Perubahan halaman ini tidak mengaktifkan SMTP atau melewati pemeriksaan verified.

### Jika muncul Invalid signature

Tautan di email log dapat memakai `&amp;` dalam HTML atau tanda kurung pembungkus Markdown. Menyalin baris log langsung dapat menghasilkan URL berbeda dari URL yang ditandatangani. Gunakan `scripts/trial-verification-link.php` di atas: skrip mendekode entity HTML, mengabaikan pembungkus, memeriksa origin sesuai APP_URL, dan memilih tautan terbaru yang tanda tangannya valid serta belum kedaluwarsa. Jika tidak ditemukan, klik kirim ulang di browser lalu jalankan perintah lagi. Skrip hanya aktif pada trial manual local dengan mailer log; tidak mengirim email, tidak mengubah akun/database, dan tidak melewati validasi signed pada browser.

## Debug trial dan 403 ketika memverifikasi permintaan sendiri

Atas permintaan pengguna, APP_DEBUG=true diaktifkan pada .env local trial. Pengaturan lain dan database dipertahankan. Jalankan ulang proses serve dari SSH jika proses lama masih memakai environment sebelumnya.

Akun pembuat permintaan tidak dapat memverifikasi, mengembalikan, atau mengambil keputusan atas permintaan sendiri meskipun memiliki beberapa peran. Untuk trial gunakan akun Client, Engineering Administration, dan Engineering Manager terpisah. Verifikasi dilakukan EA lain; keputusan dilakukan Manager lain. Source tidak menambahkan bypass Administrator atau mengubah status/role akun pada database.

Versi 2026.12.14-ui4 menampilkan penjelasan di detail permintaan milik sendiri dan menyembunyikan aksi review/keputusan yang akan ditolak. Penetapan Leader untuk permintaan sendiri juga tidak ditampilkan sesuai guard server yang sudah ada. API tetap mengembalikan 403/FORBIDDEN; khusus penolakan review sendiri memakai pesan tetap yang aman.

Saat APP_DEBUG aktif pada local manual trial, penolakan API 403 dicatat sebagai engineering.api.forbidden dengan request_id, actor_id, nama route, dan reason terbatas. Tidak ada body, password, token, URL bertanda tangan, atau stack trace pada catatan tersebut. Untuk melihatnya dari SSH:

```bash
grep 'engineering.api.forbidden' storage/logs/laravel.log | tail -n 5
```

Untuk menonaktifkan debug setelah diagnosis, ubah APP_DEBUG=false pada .env local dan jalankan ulang proses serve. Pengaturan debug pada .env.example tetap false.

## Pilihan verifikasi email pada pembuatan akun · ui5

Pada menu **Pengguna → Buat akun**, Administrator kini mendapat checkbox **Wajib verifikasi email** yang dicentang secara default. Lepas centang sebelum menekan Buat pengguna jika Administrator menyetujui akun baru langsung digunakan tanpa tautan email. Pilihan terlihat pada **Audit akun** dan identitas pembuat tersimpan bersama audit create. Akun tetap mengikuti role, scope, MFA, status aktif, serta larangan review sendiri.

Pilihan hanya berlaku pada akun yang baru dibuat. Akun lama tidak diubah dan tidak memerlukan migrasi. Perubahan alamat email melalui profil tetap meminta verifikasi alamat baru. Untuk akun yang masih wajib verifikasi, gunakan helper trial-verification-link pada petunjuk di atas; URL yang memuat amp%3Bsignature bukan URL yang dapat divalidasi.

Muat ulang browser dengan Ctrl+Shift+R untuk mendapatkan form baru. Footer versi terbaru adalah 2026.12.14-cost1. Tidak ada perubahan environment atau kebutuhan migrasi database untuk fitur ini.

## 429 pada konfirmasi password · ui6

Perbaikan memisahkan kuota API dari konfirmasi password, verifikasi email, dan perubahan password. Sebelumnya request dashboard/API dapat menghabiskan jatah konfirmasi meskipun password belum pernah dicoba. Tidak ada peningkatan kuota atau penghapusan cache. Coba konfirmasi password kembali setelah memuat ulang halaman. Jika enam percobaan konfirmasi memang sudah terpakai dalam satu menit, tunggu sesuai header Retry-After sebelum mencoba lagi.

Rilis server terbaru 2026.12.14-ui6. Tidak ada perubahan frontend atau migrasi untuk perbaikan ini. Jika origin masih menunjukkan rilis lama atau memakai cache konfigurasi/rute lama, jalankan ulang serve-dev.sh dari source root melalui SSH. Catat path endpoint dan nilai Retry-After jika 429 berulang; jangan membagikan password atau cookie.

## Menyetujui akses email akun lama · ui7

1. Masuk sebagai Administrator, lalu buka **Pengguna**. Daftar menampilkan status akses email tiap akun.
2. Pada akun aktif yang bertanda **Menunggu verifikasi email**, pilih **Setujui akses email**.
3. Periksa alamat email yang tampil, isi alasan dan password Administrator, lalu simpan persetujuan.
4. Pengguna akun tersebut perlu login ulang. Role dan data akunnya dipertahankan. Sesi/token lama dicabut dan persetujuan tercatat pada **Audit akun**.

Tindakan tidak tersedia untuk akun sendiri, akun nonaktif, atau akun yang sudah disetujui. Jika akun nonaktif memang boleh digunakan lagi, aktifkan terlebih dahulu melalui alur status. Bila muncul konflik versi/alamat email, muat ulang daftar sebelum menyetujui. Penggantian email setelah persetujuan tetap memerlukan verifikasi kembali.

Muat ulang browser dengan Ctrl+Shift+R untuk form terbaru. Versi server terbaru adalah 2026.12.14-cost1. Tidak perlu migrasi. Tidak ada akun lama yang otomatis diubah oleh pemasangan source; Administrator menentukan akun yang disetujui melalui UI.

## Tombol WBS belum muncul pada Leader · ui8

WBS, tugas, dan milestone dapat disusun oleh Leader yang ditugaskan setelah proyek masuk status Perencanaan. Pada status Survei, lakukan alur berikut:

1. Leader memastikan hasil survei, ruang lingkup, dan kriteria penerimaan sudah disimpan.
2. Masuk sebagai **Client pemilik proyek**, buka **Proyek**, pilih proyek tersebut, lalu tinjau dan klik **Konfirmasi ruang lingkup**.
3. Status berubah menjadi **Perencanaan**. Masuk kembali sebagai Leader yang ditugaskan, buka proyek lalu pilih **WBS → Tambah WBS**.
4. Setelah WBS tersedia, Leader dapat menyusun tugas/milestone dan draf RAB sesuai permission yang sudah ada.

Progres kosong berarti data/bobot terverifikasi atau baseline jadwal belum tersedia; bukan angka nol otomatis. Panel ui8 menjelaskan prasyarat saat aksi perencanaan belum tersedia. Tidak ada status atau role akun yang diubah melalui SQL. Muat ulang browser dengan Ctrl+Shift+R; versi server terbaru 2026.12.14-cost1.

## Trial redesign ux1

> Catatan 17 Desember 2026: instruksi pada paragraf arsip di bawah ini memakai route/version ux1 yang sudah usang. Workspace aktif kini `/work`; jangan gunakan path `/engineering` atau menganggap versi doa1 sebagai versi saat ini. Lihat [pedoman UI/UX](DESIGN_SYSTEM.md) dan status trial terbaru sebelum acceptance.

Source dan build ux1 pada root yang sama dahulu diperiksa tanpa migrasi. Instruksi historis tersebut menyebut `/engineering/projects`, versi **2026.12.14-doa1**, dan `/engineering/my-work`; semua detail tampilan/route itu bukan kondisi saat ini.

Ikuti [checklist dan laporan implementasi](UI_UX_IMPLEMENTATION_REPORT.md) untuk pengujian Client → Leader → RAB, pengguna, material dan lintas peran. Browser berjalan pada laptop/ponsel, bukan server Ubuntu. Jika source proses atau cache route masih lama, jalankan launcher root dari terminal operator yang berwenang; jangan menyalin aplikasi ke folder lain. Skrip `check-ui.sh` hanya memeriksa frontend tanpa perubahan database.

Debug pernah diaktifkan atas permintaan pengguna untuk trial lokal. Itu tidak berarti konfigurasi debug aman dipublikasikan untuk produksi; panduan konfigurasi awal di atas bukan klaim nilai runtime saat ini. Jangan menyertakan dump debug/kredensial dalam laporan bug.

## Database acceptance otomatis terpisah

Atas pilihan pengguna, database trial engineering_test pada server utama dipertahankan. Untuk acceptance MariaDB gunakan `/www/server/php/83/bin/php scripts/test-mariadb.php`; skrip membuat instance sementara melalui socket privat dengan database/user engineering_test dan password dari .env.testing, kemudian menghentikannya setelah tes. Tidak perlu mengubah .env/.env.testing atau layanan yang melayani trial. Jangan arahkan perintah reset/migrate:fresh langsung ke server trial. [Panduan acceptance](MARIADB_ACCEPTANCE.md).

## Persetujuan RAB · rab1

Versi source terbaru **2026.12.14-doa1**. Build telah disiapkan pada root workspace. Database trial belum dimigrasikan pada pekerjaan ini; 30 migration lama dipertahankan. Jika layar menampilkan kebutuhan migration, itu status skema sebenarnya. Jangan mengatasi dengan reset database atau menanam fixture approved.

Setelah backup dan instruksi penerapan migration secara eksplisit, operator dapat menggunakan scripts/provision-dev.sh root yang sudah ada. Skrip akan menampilkan readiness approval; Manager kemudian menetapkan cap tiap tahun sebelum menyetujui RAB. Jangan menjalankan skrip provision tanpa instruksi penerapan hanya untuk memeriksa kesiapan.

Alur uji setelah skema tersedia: Manager → Anggaran tahunan → Atur plafon; Leader → proyek → RAB → ajukan; Analyst → Review & persetujuan RAB → rekomendasikan; Manager yang bukan pengaju/pembuat → setujui/return/reject. Periksa bukti snapshot, riwayat dan rollup. Draf revisi approved tetap melewati review baru; alokasi lama tetap aktif sampai pengganti approved. DoA RAB tersedia pada source doa1 setelah schema terkait diterapkan; lihat bagian berikut. [Laporan](RAB_APPROVAL_IMPLEMENTATION.md).

## DoA RAB · doa1

Database trial belum dimigrasikan: schema RAB/DoA tidak tersedia pada pemeriksaan baca-saja. Jangan menjalankan provision/migration tanpa instruksi eksplisit dan persiapan backup. Build source tersedia; browser/PHP-FPM belum diacceptance pada sesi ini.

Setelah skema tersedia, Manager membuka proyek → RAB → Kelola DoA RAB, memilih Manager berwenang lain, periode, alasan dan password. Penerima memilih DoA pada dialog keputusan; history/bukti menyimpan atribusi pemberi. Uji pencabutan, kedaluwarsa dan self-approval dengan akun terpisah. Scope ini hanya RAB. [Laporan](DOA_RAB_IMPLEMENTATION.md).

## Trial biaya PO · cost1

Versi terbaru **2026.12.14-cost1**; build berada pada root workspace. Database trial masih 30 migration, belum memiliki schema ledger atau permission baru. Jangan menjalankan provision/reset/migration/seed tanpa instruksi eksplisit. Setelah penerapan yang diizinkan, ikuti alur Manager menyetujui isi SPP → Analyst mengajukan biaya PO dengan bukti → Manager lain menyetujui → proyek/RAB menampilkan rekap biaya. Uji revisi, pembatalan sisa, receipt/return dan batas akses lintas akun. [Laporan](PO_COST_IMPLEMENTATION.md).

## Trial alokasi nilai aset · asset2

Versi source terbaru **2026.12.14-asset2**. Schema dan permission trial untuk RAB/DoA/ledger/nilai aset belum diterapkan pada pekerjaan ini. Jangan menjalankan provision/migration/seed/reset tanpa instruksi eksplisit dan prosedur backup yang sesuai. Setelah penerapan diizinkan: tetapkan proyek terkait aset, siapkan PO biaya approved, buka Aset Proyek → aset → Nilai aset dan rekonsiliasi PO. Fixed Asset mengalokasikan; petugas independen menyelesaikan teknis dan verifikasi nilai dengan bukti aset. Revisi PO perlu ditinjau ulang. [Laporan](ASSET_COST_IMPLEMENTATION.md).

## Browser testing

Ikuti [Browser Automation](BROWSER-AUTOMATION.md) untuk fixture browser, sesi dan bukti privat. Uji mutasi pada instance terisolasi; acceptance trial manual tetap mengikuti izin penerapan dan kesiapan schema.
