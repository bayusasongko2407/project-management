# Kesiapan trial Engiboard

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

Catatan di bawah merekam pemeriksaan sebelumnya; keterangan lokasi overlay/dev pada catatan historis tidak lagi menjadi struktur aktif.

**Belum siap untuk trial seluruh aplikasi.** Jalur permintaan sampai konfirmasi scope, perencanaan, dan draf serta review RAB sudah bisa diuji pada checkout pengembangan terisolasi. Pada proyek baru, alur menuju SPP berhenti sebelum persetujuan RAB. Tes hilir memakai RAB berstatus disetujui yang diberi label fixture. Belum tersedia alur resmi dari draf RAB hingga penutupan proyek. Paket sumber belum dipindah ke direktori aplikasi atau diterapkan pada URL trial.

## Cakupan pemeriksaan

Inventaris mencakup seluruh paket overlay, sembilan skrip paket, dan 72 berkas spesifikasi. PHP lint mencakup 131 berkas PHP overlay dan empat skrip PHP. Analisis Laravel mencakup direktori aplikasi, basis data, dan rute pada checkout lengkap. Pemeriksaan format, lint, tipe, dan build mencakup frontend starter beserta overlay. Pemeriksaan manual menelusuri alur yang diubah dari migrasi atau query, otorisasi, kontrak, UI, hingga tes. Inventaris dan analisis statis seluruh sumber belum membuktikan perilaku setiap baris, kombinasi peran, atau respons HTTP. [Cakupan modul](SOURCE_SCOPE.md) · [Kriteria AC01–AC29](../specification/docs/ACCEPTANCE_CRITERIA.md)

## Hasil eksekusi terakhir

| Pemeriksaan | Hasil |
| --- | --- |
| Suite starter dan Engineering pada SQLite terisolasi | 87 tes lulus, 1.641 assertion. Suite Engineering dijalankan juga secara terpisah dengan 47 tes dan 1.498 assertion. |
| Laravel, kontrak dan migrasi | 118 operasi cocok, 1.130 referensi lokal terhubung. Empat operasi baru diuji dengan PHP CGI. Migrasi baseline lulus pemasangan, rollback, dan pemasangan ulang. |
| Frontend dan berkas paket | Format dan lint 82 berkas frontend lulus, begitu pula TypeScript, build, lint 135 berkas PHP, dan sintaks skrip shell. |
| Larastan | Dua saran penghitungan collection tersisa pada query yang mengunci baris di WorkPlan dan HandoverReadiness. Konkurensi menunggu MariaDB. |
| Runtime target | Sandbox menolak socket MariaDB dan startup Chromium. PHP-FPM dan ClamD live masih perlu diuji. Audit Composer/npm terhenti karena registry tidak dapat dijangkau melalui DNS. |

## Temuan yang sudah ditangani

- [x] **Pembaruan skema melewatkan tabel notifikasi.** Updater kini mengambil seluruh migrasi dari daftar berkas pembaruan yang telah diperiksa. Dokumentasi lokal yang berbeda dipertahankan dan dilaporkan.
- [x] **Penghapusan profil yang dirujuk riwayat menghasilkan kegagalan.** Controller menghapus akun di dalam transaksi. Jika database mempertahankan akun karena referensi, pengguna tetap login dan menerima alasan. Token serta peran tetap utuh.
- [x] **Tes sesi web pada akun baru gagal.** Objek akun kini memuat nilai awal status dan versi yang sama dengan skema. Pemeriksaan paket menjalankan suite starter dan Engineering setelah memeriksa koneksi MariaDB testing.
- [x] **Pencabutan anggota proyek belum tersedia.** Leader dapat melihat keanggotaan, termasuk akun nonaktif, dan mencabutnya dengan alasan. Tugas dan riwayat tetap tersedia bagi Leader. Tes memeriksa penolakan akses maupun pengiriman progres oleh mantan anggota.
- [x] **Penggantian Leader setelah registrasi belum tersedia.** Manager dapat memilih Leader aktif dan mencatat alasan. Proyek, permintaan asal, versi, dan audit berubah dalam satu transaksi. Tes memeriksa pengulangan dan akses kedua Leader.
- [x] **Baseline jadwal selalu kosong.** Leader dapat menyimpan kurva kumulatif berversi. Ringkasan internal menghitung rencana pada tanggal Jakarta dan deviasi terhadap progres terverifikasi. Revisi menyimpan kurva terdahulu. Client membaca snapshot publikasi.
- [x] **Daftar hanya bisa diakses sampai halaman pertama.** Form penugasan Leader dan Member serta tab Notifikasi kini bisa berpindah halaman dan mengulang pemuatan setelah gagal.
- [x] **Nama kolom laporan SPP berbeda dari kontrak.** Kontrak mendokumentasikan keluaran `follow_up_status`. Filter masukan tetap memakai `follow_up`.
- [x] **Tipe resource Laravel belum mencerminkan hasil query.** Deklarasi model dan kolom hasil join diperjelas untuk resource aset, dokumen, permintaan, dan proyek.

## Checklist pekerjaan yang tersisa

| Status | Fase dan acceptance | Pekerjaan dan bukti penutupan |
| --- | --- | --- |
| [ ] | P0–P2 · AC01–AC03 | Lengkapi master data dan kebijakan MFA. Uji akun dinonaktifkan, pemisahan peran, akses dokumen privat, serta penolakan berkas oleh ClamD pada runtime target. |
| [ ] | P3 · AC04–AC06 | Uji konversi permintaan serentak di MariaDB. Periksa perpindahan akses Leader dan pencabutan anggota dengan tugas aktif melalui dua sesi browser. |
| [ ] | P4 · AC07–AC09 | Tetapkan D11 dan D15, lalu implementasikan persetujuan, revisi baseline RAB resmi, batas tahunan, dan pengujian perebutan plafon. |
| [ ] | P5 · AC10–AC11 | Alur SPP, koreksi, pembatalan, dan alokasi PO sudah ada. Buktikan split PO, bukti privat, dan konsistensi kuantitas pada MariaDB dan UI. |
| [ ] | P6 · AC12–AC16 | Selesaikan posting, pembalikan, revisi PO, pengecualian anggaran, dan perhitungan saldo berdasarkan keputusan D16. Rekonsiliasi dokumen, ledger, dan sisa per kode. |
| [ ] | P7 · AC17 | Alokasi biaya aset masih terbuka. Uji nilai melebihi PO yang memenuhi syarat serta selisih sesudah revisi. |
| [ ] | P8 · AC18–AC21 | Draf BAST dan verifikasi teknis tersedia. Rilis, kedua jalur tanda tangan, arsip final, dan penutupan perlu otorisasi serta SOP D15/D17. |
| [ ] | P9 · AC22–AC23 | Lengkapi notifikasi siklus proyek dan KPI finansial. Verifikasi penerima, deduplikasi, ekspor, serta SLA yang disepakati. |
| [ ] | P9 · AC24–AC26 | Uji kesetaraan sesi browser dan token, CSRF, replay dan konflik serentak. Pemeriksa paket mendeteksi rute, ID operasi, parameter path, dan referensi lokal yang rusak. Tambahkan artefak kontrak dari runtime, pemeriksaan perubahan yang memutus kompatibilitas, dan uji klien sebelumnya. |
| [ ] | P10 · AC27–AC29 | Jalankan instalasi dari lockfile di target, audit dependensi terkini, FPM, staging, uji beban, backup, restore, dan rollback. Konfirmasi SOP operasi dan penggunaan data D18. |

D11 berstatus usulan. D15, D16, dan D17 tercatat terbuka. Basis biaya PO sudah dikonfirmasi pada D04, sementara komponen penilaian, pembulatan, revisi, dan lintas tahun masih memerlukan D16. D20 tentang pengeluaran non-PO juga masih terbuka. [Register keputusan](../specification/docs/DECISIONS.md) · [Checklist 44 kelompok](ROADMAP_CHECKLIST.md)

## Skenario trial manual setelah checkout tersedia

| Peran dan tindakan | Hasil yang diperiksa |
| --- | --- |
| Client mengirim permintaan, EA mengembalikan, Client revisi, Manager menyetujui dan memilih Leader, EA meregistrasi | Satu proyek terhubung ke permintaan. Riwayat pengembalian dan versi tersedia. |
| Manager mengganti Leader saat kedua Leader sedang login | Setelah halaman dimuat ulang, Leader lama yang hanya punya penugasan tersebut kehilangan akses proyek dan permintaan. Leader baru bisa melanjutkan survei. |
| Client mengonfirmasi scope, Leader mengisi target kumulatif, Member melaporkan progres, Leader memverifikasi | Ringkasan internal menunjukkan progres rencana, aktual, dan deviasi dalam poin persentase. Client hanya melihat snapshot sesudah publikasi. |
| EA mencatat SPP menggunakan fixture RAB yang sudah disetujui, menyerahkan bukti, lalu Analyst mencatat PO sebagian | Kuantitas belum terpenuhi tetap di antrean. Koreksi tidak boleh mengurangi permintaan di bawah kuantitas teralokasi. |
| Analyst membuka laporan umur dan CSV dengan filter sama, lalu menandai pengingat dibaca | Nilai dan cakupan sama, jumlah belum dibaca turun. Pengulangan proses pengingat tidak membuat duplikat. |
| Client menggagalkan UAT, kemudian tim menutup temuan kritis dan menguji ulang | Serah terima tertahan sampai prasyarat terpenuhi. Setelah terpenuhi EA dapat menyiapkan draf dan Leader lain dari penyusun dapat memverifikasi. |

Hasil eksekusi, batas lingkungan, dan hasil analisis statis tersedia di [catatan pengembangan](DEVELOPMENT_PROGRESS.md).

## Berkas yang berubah dalam pemeriksaan ini

- **Dokumentasi** · [README-SOURCE.md](../README-SOURCE.md) · [VALIDATION.md](../VALIDATION.md) · [CHANGELOG.md](../CHANGELOG.md) · [DEVELOPMENT_PROGRESS.md](DEVELOPMENT_PROGRESS.md) · [ROADMAP_CHECKLIST.md](ROADMAP_CHECKLIST.md) · [SOURCE_SCOPE.md](SOURCE_SCOPE.md) · [TRIAL_READINESS.md](TRIAL_READINESS.md) · [ADR-006-project-planning.md](decisions/ADR-006-project-planning.md)
- **Kontrak API** · [changelog.md](api/changelog.md) · [openapi-implemented-draft.json](api/openapi-implemented-draft.json)
- **Laravel** · [PhysicalProgress.php](../app/Engineering/PhysicalProgress.php) · [ScheduleBaseline.php](../app/Engineering/ScheduleBaseline.php) · [BusinessAuditController.php](../app/Http/Controllers/Api/V1/BusinessAuditController.php) · [ProjectController.php](../app/Http/Controllers/Api/V1/ProjectController.php) · [ProjectPlanController.php](../app/Http/Controllers/Api/V1/ProjectPlanController.php) · [EngineeringProfileController.php](../app/Http/Controllers/Settings/EngineeringProfileController.php) · [EngineeringIdentityServiceProvider.php](../app/Providers/EngineeringIdentityServiceProvider.php)
- **React** · [assignment-candidate.tsx](../resources/js/components/engineering/assignment-candidate.tsx) · [leader-replacement.tsx](../resources/js/components/engineering/leader-replacement.tsx) · [notifications-center.tsx](../resources/js/components/engineering/notifications-center.tsx) · [project-members.tsx](../resources/js/components/engineering/project-members.tsx) · [project-planning.tsx](../resources/js/components/engineering/project-planning.tsx) · [schedule-baseline.tsx](../resources/js/components/engineering/schedule-baseline.tsx) · [index.tsx](../resources/js/pages/engineering/index.tsx)
- **Resource API** · [AssetResource.php](../app/Http/Resources/Engineering/AssetResource.php) · [ClientRequestResource.php](../app/Http/Resources/Engineering/ClientRequestResource.php) · [DocumentResource.php](../app/Http/Resources/Engineering/DocumentResource.php) · [ProjectResource.php](../app/Http/Resources/Engineering/ProjectResource.php)
- **Rute dan skema** · [2026_12_12_070000_create_engineering_schedule_baselines.php](../database/migrations/2026_12_12_070000_create_engineering_schedule_baselines.php) · [engineering-api.php](../routes/engineering-api.php)
- **Skrip** · [check-contract.php](../scripts/check-contract.php) · skrip update-account-lifecycle.sh (tidak tersedia pada checkout ini) · [verify.sh](../scripts/verify.sh)
- **Tes** · [AccountGovernanceTest.php](../tests/Feature/Engineering/AccountGovernanceTest.php) · [ClientRequestWorkflowTest.php](../tests/Feature/Engineering/ClientRequestWorkflowTest.php) · [ProjectPlanningTest.php](../tests/Feature/Engineering/ProjectPlanningTest.php)
- **Integritas paket** · [SOURCE_MANIFEST.sha256](../SOURCE_MANIFEST.sha256)

## Pembaruan 13 Desember 2026

- [x] Master departemen dengan pemetaan pengguna lama, status aktif, dan pemilihan saat membuat akun.
- [x] Dukungan kewajiban MFA per role yang memakai Fortify dan bukti tantangan untuk sesi maupun token baru.
- [x] Perbandingan nilai versi RAB dengan versi asal.
- [x] Inbox notifikasi penugasan serta review progres tugas.
- [ ] Sepakati role yang diwajibkan MFA, D11/D15/D16/D17, dan selesaikan alur finansial serta BAST yang terdampak.
- [ ] Lengkapi notifikasi modul lain dan acceptance target.

Hasil sebelumnya merupakan hasil pada revisi terdahulu. Hasil revisi ini dicatat di DEVELOPMENT_PROGRESS.md.

Revisi identitas dan notifikasi telah lulus 90 tes gabungan dengan 1.691 assertion, TypeScript, format/lint 84 berkas frontend, build, lint 142 berkas PHP, dan pemeriksaan kontrak 123 operasi. Kedua migrasi baru telah diuji pada SQLite sementara. Hasil runtime target masih terbuka. Semua delapan kelompok belum dapat dicentang selesai karena SOP terkait dan beberapa implementasi lintas modul masih tertunda.

## Notifikasi permintaan Client

- [x] Penerima verifikasi dan keputusan mengikuti permission serta scope permintaan.
- [x] Pemohon menerima pengembalian, keputusan, dan konfirmasi registrasi proyek.
- [x] Leader menerima penugasan. Pergantian akses atau peran memengaruhi visibilitas inbox.
- [x] Inbox permintaan mendukung pagination, retry, dan status dibaca.
- [ ] Lengkapi notifikasi RAB, PO, aset, UAT, dan BAST serta acceptance pada runtime target.

Rincian desain terdapat pada [ADR-019](decisions/ADR-019-request-notifications.md). Status pengujian terbaru tercatat di DEVELOPMENT_PROGRESS.md.

Revisi notifikasi permintaan lulus 91 tes gabungan dengan 1.709 assertion pada SQLite sementara. Pemeriksaan kontrak mencakup 125 operasi. Hasil sebelumnya tetap menjadi catatan historis revisi terkait.

## Notifikasi pengajuan dan review RAB

- [x] Analyst berizin mendapat notifikasi RAB yang diajukan pengguna lain.
- [x] Leader aktif proyek mendapat pengembalian dan rekomendasi Analyst.
- [x] Pagination, retry, status dibaca, dan akses setelah pencabutan role atau pergantian Leader tersedia.
- [ ] Notifikasi PO, aset, UAT, dan BAST serta acceptance runtime masih terbuka.

Rincian penerima serta batas workflow tercatat pada [ADR-020](decisions/ADR-020-budget-notifications.md).

Revisi notifikasi RAB lulus 91 tes gabungan dengan 1.728 assertion pada SQLite sementara. Kontrak mencakup 127 operasi. Pengujian runtime target dan notifikasi modul lain masih terbuka.

## Notifikasi penerimaan dan retur material

- [x] Leader aktif menerima dokumen yang menunggu verifikasi.
- [x] Member pencatat menerima hasil verifikasi atau penolakan.
- [x] Inbox mendukung pagination, retry, dan status dibaca dengan akses dokumen terkini.
- [x] Pencabutan anggota atau pergantian Leader mengubah visibilitas.
- [ ] Lengkapi notifikasi PO, aset, UAT, BAST, dan acceptance runtime target.

Lihat [ADR-021](decisions/ADR-021-receipt-notifications.md) dan hasil pengujian dalam DEVELOPMENT_PROGRESS.md.

Revisi notifikasi penerimaan dan retur lulus 91 tes gabungan dengan 1.748 assertion pada SQLite sementara. Kontrak mencakup 129 operasi. Pengujian runtime target masih terbuka.

## Target progres 23–24 kelompok

- [x] Implementasi notifikasi pada semua alur operasional yang sudah tersedia dan pengingat idempoten P9.
- [x] Badge menghitung seluruh inbox dan pengingat pengiriman mengikuti ETA terkini.
- [ ] P3 acceptance registrasi serentak dan perpindahan akses di lingkungan target.
- [ ] P5 acceptance pencatatan, koreksi, pembatalan, handoff, dan pemenuhan SPP di lingkungan target.

Target 23–24 belum tercapai. Progres source mencapai 22/44 setelah kelompok implementasi notifikasi P9 selesai. Penutupan P3 dan P5 dapat membawa roadmap ke 23/44 lalu 24/44. Percobaan MariaDB sementara kembali gagal saat bind socket dengan Operation not permitted. Chromium sementara gagal pada sandbox_host_linux.cc dengan Operation not permitted. Pengujian lingkungan dev tetap memerlukan instruksi penerapan sesuai batas sesi. D11/D15/D16/D17 juga masih terbuka untuk kelompok finansial dan BAST final.

Revisi ini lulus 91 tes gabungan dengan 1.776 assertion pada SQLite terisolasi. Kontrak mencakup 131 operasi. Migrasi, TypeScript, lint, dan build lulus. Bukti serta keterbatasan uji MariaDB dan Chromium tercatat dalam DEVELOPMENT_PROGRESS.md.

## Penguatan acceptance P3 dan P5

- [x] Tes request berbasis sesi web menjalankan middleware CSRF dengan pemeriksaan unit-test bypass dinonaktifkan pada salinan middleware khusus tes.
- [x] Tanpa token CSRF atau dengan token salah, mutasi request ditolak. Token valid tetap mengikuti aturan versi dan replay.
- [x] Jalur web SPP memeriksa CSRF, replay, dan scope pengguna.
- [x] Token Sanctum sebenarnya diuji untuk pencatatan SPP, pembacaan Leader, penolakan pengguna lain, dan revokasi sebelum replay.
- [x] Quality gate membangun frontend sebelum tes halaman starter.
- [ ] Jalankan suite yang sama pada MariaDB engineering_test dengan preflight yang sudah tersedia.
- [ ] Uji browser nyata dengan dua sesi serta pengujian mutasi serentak pada runtime target.

Tes request HTTP melalui kernel Laravel ini melengkapi bukti source. Acceptance browser dan konkurensi MariaDB masih terbuka. Hasil eksekusi terbaru tercatat dalam DEVELOPMENT_PROGRESS.md.

Suite setelah penguatan sesi web dan token lulus 94 tes dengan 1.800 assertion pada SQLite sementara. Kontrak tetap 131 operasi dan roadmap tetap 22/44.

## Checkout untuk pengujian langsung

Checkout terbaru tersedia di /www/wwwroot/project-management/dev. Source, dependensi, konfigurasi privat, storage, dan build sudah disiapkan. Proses server tidak dapat membuka port dari sandbox. Migrasi engineering_dev belum dilakukan. [Panduan menjalankan trial dari SSH dan mengakses browser laptop/ponsel](DEV_TRIAL_SETUP.md)

## Database untuk trial manual

Instruksi terbaru menggunakan engineering_test untuk trial manual. Kredensial testing telah diterapkan pada checkout /www/wwwroot/project-management/dev dengan APP_ENV=local dan flag trial aktif. Pemeriksaan boot menghentikan tes reset terhadap database trial yang sama. Koneksi dari sandbox masih gagal dengan kode 2002, sehingga migrasi belum dilakukan. Ikuti DEV_TRIAL_SETUP.md dari SSH yang memiliki akses runtime.

## Perbaikan tampilan yang dibuka pengguna

- [x] Halaman pembuka Engiboard dan login berbahasa Indonesia.
- [x] Navigasi workspace tunggal, sidebar desktop, dan drawer seluler.
- [x] Pengelolaan akun dan penjelasan peran Administrator.
- [x] Versi server pada API profil serta footer workspace.
- [x] Build baru dipasang pada checkout project/dev dengan cadangan source sebelumnya.
- [ ] Acceptance visual pada browser nyata dan konfirmasi origin URL publik.

Versi server yang diharapkan adalah 2026.12.14-ui1. Lihat ADR-023 dan DEV_TRIAL_SETUP.md.

Baca [Browser Automation](BROWSER-AUTOMATION.md) untuk acceptance browser, setup MCP terisolasi, fixture dan bukti pengujian aktual.
