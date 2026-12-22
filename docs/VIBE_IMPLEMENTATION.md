# Implementasi menyeluruh Engiboard

Sesi `20261216T065300Z-e63e7db4` · penulis `codex-vibe` · source `2026.12.16-work`.

Pengguna mengizinkan langkah 1 untuk menyiapkan source dan pemeriksaan terisolasi. Langkah 2 adalah pembersihan database oleh pengguna. Langkah 3 adalah instalasi dan pembuatan Administrator pada target kosong. [Panduan aaPanel](INITIAL_INSTALL.md) mencatat urutan langkah 3.

## Source dan antarmuka

- Workspace `/work` dan API `/api/v1/core` menyediakan OPE dan Project independen, master organisasi, akun, konfigurasi penomoran, approval dan revisi header, rencana kerja hierarkis, pelaporan dan verifikasi progres, milestone, antrean tugas dan notifikasi.
- OPE memakai snapshot organisasi Client. Client hanya melihat atau mengelola OPE miliknya sesuai status. BAST OPE hanya lihat dan unggah oleh Engineering terlingkup. Riwayat Project/Client Request lama tetap tersimpan. Mutasi lama yang bertentangan dengan Project baru dibatasi di API.
- Histori Client menyembunyikan alasan review internal. Ringkasan progres OPE untuk Client pemilik hanya mengembalikan status kerja, persentase terverifikasi dan milestone—tanpa detail tugas/kriteria. Pembatalan, revisi, target Engineering dan kewajiban lampiran per jenis masih belum diimplementasikan sesuai D42.
- Budget allocation resmi memakai plafon tahunan serta review Analyst/keputusan Manager. Estimasi RAB dapat tanpa harga. SPP eksternal menyimpan nomor, tanggal, kuantitas parsial dan versi item. Revisi terdampak menunggu reviewer yang ditetapkan. PO/Receipt tetap Deferred dan Disabled.
- Project UAT mencatat pihak eksternal dan bukti privat. Project BAST mendukung PDF bertanda tangan Manager dan Client eksternal, atau tanda tangan internal Manager dengan persetujuan dan hash PDF yang sudah ditandatangani Client eksternal. Penutupan memeriksa basis teknis, bukti arsip, proses material dan kewajiban D24. Temuan minor yang disetujui dapat diselesaikan sesudah penutupan dengan bukti privat dan verifikasi Leader. Penyelesaian kewajiban administratif dapat diajukan untuk diperiksa Manager lain. Detail penerapan ada di [peta source](SOURCE_SCOPE.md) dan [kontrak source](api/openapi-implemented-draft.json).

## Batas penerapan dan keputusan terbuka

- Bentuk, batas, agregat dan retensi lampiran menunggu pengaturan Admin. Source mendukung PDF, PNG dan JPEG. Unggahan baru menyimpan versi kebijakan dan tanggal retensi minimum. Arsip Project BAST mendapat minimum sepuluh tahun sejak pengarsipan. Penghapusan otomatis dan format lain belum tersedia.
- Tanda tangan internal Manager mengikuti D14 dan tersimpan sebagai bukti audit di Engiboard. Tanda tangan Client tetap eksternal. OPE tetap mengikuti batas D40.
- OPE yang dikembalikan dapat diajukan kembali dengan nomor sementara yang sama. Pembatalan pekerjaan setelah approval tersimpan di status pelaksanaan. Aktor dan kondisi pembatalan OPE sebelum approval belum ditetapkan pada source ini.
- Pengaturan nomor sementara tersedia untuk OPE dan Project. UUID digunakan sementara apabila format sementara belum dikonfigurasi. Nomor resmi memerlukan konfigurasi aktif. Pemetaan Budget Code memakai kombinasi D29 yang sudah tercatat. Arti NB/ENG/B1ENG, mapping yang belum disahkan, SLA dan pengganti reviewer tetap mengikuti register desain.
- Penutupan MariaDB/konkurensi memerlukan instance yang dapat bind socket. Acceptance browser dan upload melalui PHP-FPM/ClamAV aaPanel memerlukan runtime yang sesuai. Instalasi awal `engineering_test` berhasil menurut keluaran installer yang dilaporkan operator. Login dan konfigurasi awal melalui domain trial belum dikonfirmasi. Hasil SQLite adalah bukti perilaku API dengan fixture dan pemindai tiruan pada skenario lampiran.
- Source lama dan kontraknya tetap dapat ditelusuri. Suite historis untuk workflow yang digantikan perlu disesuaikan sebelum dipakai sebagai gate penuh atas target v2.

## Pemeriksaan

| Pemeriksaan | Hasil |
|---|---|
| Fixture API SQLite `:memory:`, schema dan seed target | PASS 6 tes, 188 assertion. Pemilikan, replay, penomoran dan resubmit OPE, BAST privat, larangan self approval, WBS dan verifikasi tugas, RAB/SPP parsial, plafon Budget, UAT, BAST Project, closeout, hash PDF, tindak lanjut D24, dua metode tanda tangan BAST, snapshot retensi dan minimum arsip. |
| Frontend workspace | PASS format/lint 2 komponen yang disunting pada revisi tanda tangan dan retensi, TypeScript `tsc --noEmit`, dan build. |
| Source PHP | PASS Pint pada tujuh berkas PHP yang diubah untuk tanda tangan dan retensi. Pemeriksaan sintaks 42 berkas pada checkpoint sebelumnya tetap tercatat sebagai histori. |
| OpenAPI aktif | Bukti historis sesi sebelumnya: 227 operasi/1.711 referensi. Sesi D42 memvalidasi kontrak terbaru: 228 operasi/1.714 referensi lokal, termasuk ringkasan progres Client OPE. Pemeriksaan struktural. |
| Role seed | PASS parse JSON dan pemeriksaan bahwa grant Client terbatas pada lima izin OPE/notifikasi. |
| Integritas dan navigasi | PASS 75 berkas terlindungi terhadap baseline pra-audit, mencakup `specification/`, kedua lockfile dan `.env.example`. Sembilan tautan lokal pada dua panduan baru menunjuk ke berkas yang tersedia. |
| MariaDB terisolasi | Percobaan dari terminal Codex terblokir pada bind Unix socket. Run operator berhasil membuka instance privat dan menjalankan suite fitur. Run tersebut gagal dan melaporkan kolom retensi yang belum tersedia. Runner kini memeriksa migrasi dan kolom wajib sebelum PHPUnit. Run terarah operator berikutnya PASS 6 tes dan 188 assertion pada MariaDB privat. Semua migrasi fresh dan pemeriksaan kolom wajib lulus. Koneksi baca saja ke MariaDB trial utama dari Codex gagal dengan kode 2002. |
| Browser aaPanel, PHP-FPM, ClamAV asli, race MariaDB dan full suite legacy | NOT RUN. Browser dan instance MariaDB yang siap tidak tersedia dalam sesi ini. |
| Installer | PASS menurut keluaran installer yang dilaporkan operator pada 17 Desember 2026. Target diperiksa sebelum instalasi dan berisi 0 tabel. Login dan konfigurasi awal menunggu verifikasi. |

## Kelanjutan

Baca [handoff](SESSION_HANDOFF.md), [catatan sesi](SESSION_NOTES.md), [keputusan](DECISIONS.md) dan jalankan `python3 scripts/workspace-session.py status`. Jika melanjutkan sebagai penulis yang sama pada sesi aktif, gunakan ID di atas. Akun lain mengikuti aturan satu penulis pada [panduan koordinasi](WORKSPACE_COLLABORATION.md). Checkpoint berisi ringkasan terkurasi. Ekspor atau tautan Share asli belum tersedia dari terminal.
