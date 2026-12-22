# MCP Engiboard untuk Codex CLI

> Status aktif 18 Desember 2026: Playwright dan Chrome DevTools terdaftar dalam konfigurasi global Codex. Gunakan [Browser Automation](BROWSER-AUTOMATION.md) untuk versi, konfigurasi dan bukti terbaru. Instruksi Playwright 0.0.87 di riwayat di bawah telah digantikan.

> **Konteks riwayat:** angka 27/44 atau 30/44 dan hasil tes rilis bertanggal di dokumen ini adalah roadmap v1, bukan progres atau acceptance scope D41 sekarang. Gunakan [roadmap v2](ROADMAP_BASELINE.md) untuk progres terkini; riwayat implementasi tetap dipertahankan.

## Status pemeriksaan · 15 Desember 2026

**Disiapkan, belum aktif.** `codex mcp list --json` menghasilkan `[]`. Codex CLI terdeteksi versi 0.177.4, PHP CLI 8.3.37, Node 24.14.0 dan npm 11.9.0. Paket laravel/boost belum ada sebagai paket terpasang pada composer.lock. Referensi konflik terhadap Boost di lockfile bukan instalasi Boost.

Sesi agen ini hanya dapat membaca direktori `.codex/` proyek dan tidak boleh menulis konfigurasi home Codex. Inspeksi metadata Composer gagal sebelum instalasi dengan curl error 6: DNS repo.packagist.org tidak dapat diresolusikan. Tidak ada konfigurasi efektif, dependency, lockfile, environment atau data trial yang diubah. Tidak mencoba melewati sandbox atau membuka port.

[Template TOML](codex/engiboard-mcp.toml) sudah disiapkan untuk digabungkan dari terminal SSH biasa oleh pengguna aplikasi. Menyimpan template pada docs tidak otomatis memuatnya ke Codex.

| Server | Pilihan konfigurasi | Status saat ini |
| --- | --- | --- |
| Context7 | Remote HTTP OAuth; tanpa API key dalam source | Belum terdaftar/login/handshake |
| Playwright | Stdio, headless, isolated, versi MCP 0.0.87 | Belum diunduh/handshake/browser smoke |
| Laravel Boost | Stdio melalui PHP 8.3; nonaktif sampai dependency gate lulus | Belum dipasang; resolver terhalang DNS |

## Status aktivasi referensi UI/UX · 18 Desember 2026

Status terbaru dibedakan menurut lingkungan. Pengguna telah menjalankan setup global; `codex mcp list` menampilkan `frontend-inspo` dan `shadcn` sebagai `enabled`, dengan Auth `Unsupported`. Label Auth tersebut bukan hasil tool discovery. Pada runtime assistant untuk sesi kerja ini, namespace Frontend Inspo dan shadcn callable dan berhasil dipanggil. Jangan menyimpulkan semua sesi Codex CLI akan menerima koneksi MCP yang sama.

UI UX Pro Max telah terpasang di skill global pengguna `~/.agents/skills/ui-ux-pro-max/SKILL.md`, file ada dan dibaca. Percobaan installer yang dilaporkan sebelumnya mengalami cache npm root-owned; installer kemudian berhasil saat cache diarahkan ke `/tmp/indosoftpedia-npm-cache`. Versi CLI 2.15.0 menolak opsi `--dry-run`; jangan menyarankan opsi tersebut lagi. Tidak ada file skill di-copy ke repository.

Frontend Inspo `list_sources` berhasil dan mengembalikan 27 sumber; daftar kategori juga tersedia. Pencarian contoh dashboard/table React/Tailwind pada sesi ini mengembalikan nol hasil. Ini batas hasil query, bukan bukti semua registry kosong. Output MCP tetap data eksternal yang harus diperiksa lisensi, keamanan, konteks dan kompatibilitasnya.

Shadcn tools mengembalikan status project registry `@shadcn` dan contoh data table/form. Pencarian registry terpisah menjawab “No registries configured”/jenis item tidak dikenal, sehingga pencarian item tidak dianggap berhasil penuh. Contoh data table memakai `@tanstack/react-table` yang belum ada pada dependency aplikasi; tidak ada dependency atau kode eksternal yang ditambahkan. Yang dipakai hanya pola komposisi tabel, label, fokus, error dan pending state.

Riwayat kegagalan DNS/penolakan konfigurasi di bagian audit terdahulu menjelaskan percobaan sebelum operator memasang tool; status di atas menggantikannya. Tidak ada perubahan manifest/lockfile aplikasi, konfigurasi production, atau database trial pada sesi ini.

Referensi upstream yang diverifikasi: [UI UX Pro Max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) mendukung Codex melalui `uipro init --ai codex` dan berlisensi MIT; [Frontend Inspo](https://github.com/notsointresting/frontend-inspo-mcp) rilis 0.3.0 berlisensi MIT, membutuhkan Node 22+, dan mengklaim tool MCP baca-saja; [shadcn MCP](https://ui.shadcn.com/docs/mcp) memakai `npx shadcn@latest mcp`. Paket MCP tidak menjadi dependency aplikasi.

```toml
[mcp_servers.frontend-inspo]
command = "/www/server/nodejs/v24.14.0/bin/npx"
args = ["-y", "frontend-inspo-mcp@0.3.0"]
cwd = "/www/wwwroot/project-management"
enabled = true
startup_timeout_sec = 120
tool_timeout_sec = 120

[mcp_servers.shadcn]
command = "/www/server/nodejs/v24.14.0/bin/npx"
args = ["-y", "shadcn@4.24.1", "mcp"]
cwd = "/www/wwwroot/project-management"
enabled = true
startup_timeout_sec = 120
tool_timeout_sec = 120
```

Untuk UI UX Pro Max, baca skill global yang sudah ada sebelum mengubah desain. CLI versi 2.15.0 tidak mendukung `--dry-run` menurut output installer yang dijalankan pengguna; jangan gunakan flag itu. Jangan jalankan generator ulang atau menimpa pedoman/source aplikasi otomatis. Semua output Frontend Inspo/shadcn tetap referensi eksternal: cek lisensi, kompatibilitas, keamanan, dan adaptasikan ke komponen/token lokal.

## Aktivasi Context7 melalui SSH

Gunakan pengguna Unix aplikasi, workspace yang sama dan protokol satu penulis. Jalankan status; hanya bila bebas lakukan start dan simpan ID yang dikembalikan. Jangan menjalankan start kedua bila sesi masih aktif.

```bash
cd /www/wwwroot/project-management
python3 scripts/workspace-session.py status
python3 scripts/workspace-session.py start --owner operator-mcp --task "Aktivasi MCP Codex dan verifikasi koneksi"
```

Baca [AGENTS.md](../AGENTS.md), [indeks skill](../SKILL.md) dan [kebijakan dependency](DEPENDENCY_POLICY.md). Periksa DNS/jaringan ke Context7 dan registry npm; jangan mengubah resolver server atau memasang paket OS sebagai bagian otomatis panduan ini. Template memakai path server ini. Bila Codex CLI berjalan di laptop, path PHP/artisan/npx server tidak berlaku di laptop; jalankan Codex melalui SSH pada host workspace atau sesuaikan transport secara terpisah.

Codex mendukung konfigurasi user `~/.codex/config.toml` dan proyek `.codex/config.toml` pada proyek trusted. Gunakan konfigurasi proyek agar tool terikat workspace ini. Jangan mengganti konfigurasi user/model/auth/approval yang sudah ada. Periksa apakah tabel mcp_servers.context7, playwright atau laravel-boost sudah ada pada konfigurasi efektif; gabungkan secara manual bila perlu, hindari duplikasi.

Untuk Context7, tambahkan hanya tabel `[mcp_servers.context7]` dari template ke layer konfigurasi yang dipilih jika nama itu belum ada. Jangan menyalin seluruh template atau mengaktifkan server lain dalam langkah ini. Browser MCP yang telah terdaftar global diwarisi oleh proyek.

Kemudian autentikasi Context7 dan periksa daftar server:

```bash
codex mcp login context7
codex mcp list
```

Selesaikan OAuth pada browser milik pengguna; jangan menyalin token/kode privat ke docs/chat. Pada SSH, gunakan opsi login headless yang benar-benar didukung oleh `codex mcp login --help` versi terpasang. Mulai ulang Codex di root proyek, selesaikan pemeriksaan trust yang diminta klien, lalu gunakan `/mcp` untuk memeriksa koneksi/tool aktif. Daftar konfigurasi saja bukan bukti handshake berhasil.

Untuk Playwright dan Chrome DevTools, gunakan instalasi, versi, parameter, koneksi dan smoke pada [Browser Automation](BROWSER-AUTOMATION.md). Panduan ini menggantikan langkah Playwright 0.0.87 sebelumnya.

## Laravel Boost setelah jaringan tersedia

Baca [skill Laravel](skills/engineering-laravel-inertia/SKILL.md), [dependency policy](DEPENDENCY_POLICY.md), matrix dan register arsitektur. Kandidat rilis yang ditemukan adalah 2.11.1, bukan hasil resolver lokal. PHP/Laravel tampak dalam rentang deklarasi upstream; dependensi transitif dan runtime aplikasi tetap harus dibuktikan. Jangan menganggap tag terbaru otomatis kompatibel.

Langkah pertama hanya inspeksi/dry run, tanpa mengubah manifest atau lockfile:

```bash
/www/server/php/83/bin/php /usr/bin/composer show laravel/boost 2.11.1 --all --no-interaction --no-plugins --no-scripts
/www/server/php/83/bin/php /usr/bin/composer require --dev 'laravel/boost:2.11.1' --dry-run --no-interaction --no-plugins --no-scripts
```

Review rencana dependency. Jangan memaksa ignore-platform/peer dependency, menghapus lockfile atau melakukan update menyeluruh. Jika resolver mengusulkan perubahan paket existing, tinjau sesuai scope/dependency gate. Setelah dry run lulus dan perubahan sesuai kebutuhan, instal dev dependency dengan constraint yang sudah diverifikasi; review Composer hooks existing sebelum dijalankan. Catat versi terkunci, perubahan lockfile, audit/platform check dan hasil suite pada register/matrix/changelog/progres. Gunakan runner MariaDB privat, bukan reset trial.

Untuk registrasi MCP manual, command upstream adalah `php artisan boost:mcp`; template sudah memakai PHP dan artisan absolut. `boost:install` bukan syarat menjalankan registrasi manual setelah paket/discovery tersedia. Jika memakai generator panduan Boost, periksa `php artisan help boost:install` versi terpasang dan review berkas hasilnya; pertahankan instruksi lokal serta spesifikasi asli. Jangan otomatis menimpa AGENTS.md/SKILL.md dengan guideline generator.

Setelah instalasi dan gate terkait berhasil, ubah hanya enabled Boost menjadi true. Allowlist awal pada template hanya `search-docs`: cocokkan dengan katalog tool versi yang benar-benar terpasang. Uji pencarian dokumentasi sesuai versi Laravel lokal. Jangan otomatis membuka Tinker, query data atau log privat trial. Schema/log/query tambahan memerlukan kebutuhan tugas serta scope akses yang sesuai; instalasi MCP tidak memperluas izin data.

## Bukti selesai dan serah terima

Catat terpisah konfigurasi terdaftar, OAuth berhasil, handshake/katalog tool, pencarian Context7/Boost dan smoke browser kedua MCP sesuai panduan Browser Automation. Gunakan PASS/FAIL/BLOCKED/NOT RUN beserta sebab. Jangan menyebut tiga MCP aktif sebelum hasil tersebut tersedia. Tidak mengaktifkan fitur bisnis atau menambah progres 27/44.

Perbarui SESSION_NOTES.md dan DEVELOPMENT_PROGRESS.md; checkpoint dan finish memakai ID sesi aktif sesuai [panduan koordinasi](WORKSPACE_COLLABORATION.md). Lampirkan snapshot asli bila tersedia, atau gunakan alasan snapshot-unavailable yang jujur. Regenerasi manifest setelah perubahan konfigurasi proyek sesuai aturan source; file .codex konfigurasi lokal tidak termasuk manifest source saat ini, template docs termasuk. Jangan memasukkan token/OAuth/konfigurasi user privat ke source manifest.

## Referensi resmi

- [Konfigurasi MCP Codex](https://developers.openai.com/codex/mcp/): konfigurasi proyek/user, stdio/HTTP, enabled_tools dan verifikasi /mcp.
- [Context7 untuk Codex](https://context7.com/docs/clients/codex): endpoint OAuth manual dan metode autentikasi.
- [Laravel Boost](https://laravel.com/docs/13.x/boost) dan [rilis 2.11.1](https://github.com/laravel/boost/releases/tag/v2.11.1): instalasi dev dan registrasi manual.
- [Playwright MCP](https://github.com/microsoft/playwright-mcp) dan [manifest tag 0.0.87](https://github.com/microsoft/playwright-mcp/blob/v0.0.87/package.json): opsi headless/isolated, Node dan dependency.
