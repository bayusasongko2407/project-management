# Browser automation Engiboard

Panduan aktif untuk Codex pada workspace /www/wwwroot/project-management. Ikuti [AGENTS](../AGENTS.md), [design system](DESIGN_SYSTEM.md), [test strategy](TEST_STRATEGY.md), [acceptance criteria](ACCEPTANCE_CRITERIA.md) dan keputusan D31–D41. Scope trial dan protokol satu penulis tetap berlaku.

## Perangkat dan instalasi

| Komponen | Versi / konfigurasi host |
| --- | --- |
| OS | Ubuntu Server 22.04.5 LTS x86_64, headless |
| Runtime | Node 24.14.0, npm 11.9.0, Codex CLI 0.179.0 |
| Microsoft Playwright MCP | @playwright/mcp 0.0.88, Node >=20, Playwright 1.67.0-alpha-2026-12-17 |
| Google Chrome DevTools MCP | chrome-devtools-mcp 1.17.0, Node ^20.19 / ^22.12 / >=23 |
| Browser bersama | Chrome for Testing 160.0.8195.19 (Chromium revision 1259), termasuk headless shell dari installer Playwright |
| Aplikasi | PHP 8.3.37, Laravel 13.46.0, Inertia React 3.11.0, React 19.3.1, TypeScript 5.9.3, Tailwind 4.3.5, Vite Plus 1.8.0, MariaDB 10.11.10 |

Struktur source aktif menggunakan app/, database/, routes/, resources/js/, tests/, config/ dan docs/. Build rilis ada di public/build, sedangkan artefak browser dan fixture HTTP khusus berada di storage/app/private. Workspace saat ini berada langsung pada root proyek; tidak ada repository Git aktif.

Rujukan resmi: [Microsoft](https://github.com/microsoft/playwright-mcp), [Google](https://github.com/ChromeDevTools/chrome-devtools-mcp), [Codex](https://developers.openai.com/codex/mcp). Pin versi sesuai metadata registry dan opsi CLI paket yang terpasang. Versi dependency Playwright adalah alpha bawaan paket upstream. Uji ulang handshake dan browser saat menaikkan pin.

Instalasi dilakukan sebagai pengguna Unix aplikasi, di luar dependency Composer/npm aplikasi. Cache npm sistem host tidak writable oleh pengguna ini. Gunakan cache privat pengguna.

```bash
mkdir -p "$HOME/.cache/engiboard-browser-npm"
export npm_config_cache="$HOME/.cache/engiboard-browser-npm"
npx -y @playwright/mcp@0.0.88 --help
npx -y chrome-devtools-mcp@1.17.0 --help
npx --yes --package=@playwright/mcp@0.0.88 playwright install chromium
install -d -m 700 storage/app/private/playwright-mcp storage/app/private/chrome-devtools-mcp
```

Browser diunduh ke ~/.cache/ms-playwright. Periksa executable Chrome, `ldd` dan startup nyata sebelum memasang paket OS tambahan. Host ini sudah memiliki library browser yang diperlukan untuk uji awal. Bila library kurang, gunakan panduan dependencies upstream sesuai distro dan minta operator berwenang memasang paket yang diperlukan. Jangan mematikan sandbox/TLS untuk mengatasi kegagalan.

## Konfigurasi dan koneksi Codex

Kedua nama server terdaftar global pada ~/.codex/config.toml melalui `codex mcp add` dan efektif saat membuka workspace ini. [Template proyek](codex/engiboard-mcp.toml) memuat tabel yang setara untuk operator lain. Gunakan satu registrasi per nama. Pertahankan konfigurasi MCP existing, termasuk frontend-inspo dan shadcn. Lokasi executable/cache dalam template sesuai host ini.

Jika registrasi belum tersedia pada host lain, periksa `codex mcp list` lebih dahulu lalu jalankan registrasi resmi berikut untuk nama yang belum ada. Gunakan path Node/npx dan browser yang sesuai host.

```bash
browser_mcp_chrome="$HOME/.cache/ms-playwright/chromium-1259/chrome-linux64/chrome"
browser_mcp_cache="$HOME/.cache/engiboard-browser-npm"
browser_mcp_npx="/www/server/nodejs/v24.14.0/bin/npx"
codex mcp add playwright --env npm_config_cache="$browser_mcp_cache" -- "$browser_mcp_npx" -y @playwright/mcp@0.0.88 --executable-path "$browser_mcp_chrome" --headless --isolated --sandbox --no-webmcp --output-dir "$PWD/storage/app/private/playwright-mcp"
codex mcp add chrome-devtools --env npm_config_cache="$browser_mcp_cache" -- "$browser_mcp_npx" -y chrome-devtools-mcp@1.17.0 --headless --isolated --executablePath "$browser_mcp_chrome" --no-usage-statistics --no-performance-crux --redact-network-headers --no-file-navigations --workspace "$PWD/storage/app/private/chrome-devtools-mcp"
```

Sesuaikan `cwd`, `startup_timeout_sec` dan `tool_timeout_sec` di tabel TOML sesuai template. Jalankan dari root workspace aktif. `ldd` kedua executable (Chrome dan headless shell) pada host ini tidak menemukan library yang hilang.

Playwright memakai headless, isolated, sandbox, no-webmcp dan output privat. Chrome DevTools memakai headless, isolated dan executable Chrome dari instalasi Playwright, dengan statistik dan CrUX dimatikan, header network disunting, akses file URL dimatikan, output eksplisit ke direktori privat. Gunakan stdio lokal, tanpa membuka port MCP/CDP publik. Kedua browser menggunakan konteks terpisah.

Periksa `codex mcp list` dan buka sesi CLI baru atau reload konfigurasi melalui client yang mendukungnya. Periksa /mcp untuk koneksi dan katalog alat. Startup pada CLI dan tools yang tersedia dalam percakapan ChatGPT dapat berbeda. Verifikasi programatik dapat memakai protokol app-server Codex (initialize, thread/start ephemeral, mcpServerStatus/list dan mcpServer/tool/call). Daftar registrasi saja belum membuktikan koneksi.

## Pembagian tugas

| Kebutuhan | Alat utama |
| --- | --- |
| Login, logout, sesi, navigasi, CRUD, form, validasi, workflow, RBAC/negative access, keyboard dan viewport mobile/desktop | Playwright |
| Snapshot accessibility, screenshot baseline dan visual regression dengan data/viewport yang sama | Playwright |
| Console/stacks, network request dan response, API, DOM/CSS, rendering, trace, LCP/CLS dan analisis performa | Chrome DevTools |
| Investigasi sesi, memory/heap bila ada indikasi kebocoran | Chrome DevTools |

Gunakan Playwright untuk perubahan yang berdampak pada frontend, autentikasi, navigasi, permission, formulir dan alur bisnis apabila lingkungan uji memungkinkan. Gunakan Chrome DevTools saat ada error, masalah request, tampilan/rendering, sesi atau kebutuhan pengukuran performa. Gunakan keduanya dalam satu siklus jika masalah memerlukan reproduksi perilaku dan diagnosis teknis. Hindari pengulangan alur utuh melalui dua alat jika diagnosis sudah cukup.

## Siklus pengembangan dan acceptance

1. Identifikasi acceptance ID, role, scope, fixture, status awal dan expected result. Cocokkan API dan permission server dengan keputusan aktif.
2. Implementasikan vertikal slice melalui source aplikasi aktif dan build sesuai AGENTS.
3. Buka origin pengujian yang benar melalui browser. Uji happy path, validasi/error, empty/loading, data setelah simpan, reload/back dan akses langsung. Uji role yang diizinkan dan ditolak, termasuk lintas pemilik/proyek, sesuai scope. Gunakan snapshot/locator role dan label, tunggu kondisi UI nyata, periksa keyboard/fokus.
4. Periksa mobile dan desktop serta overflow, kontras, label dan aksesibilitas. Ambil screenshot baseline dan hasil perubahan dengan data, viewport dan tema yang sama. Review perbedaan visual.
5. Jika ada masalah, inspeksi console dan network (status, timing, response aman), DOM/CSS dan trace sesuai kebutuhan. Gunakan tool performance Chrome DevTools untuk rekam/reload/stop trace dan analisis insight. Bandingkan pengukuran di kondisi yang sama. Buat heap snapshot hanya ketika investigasi memory diperlukan.
6. Perbaiki source dan jalankan tes ulang serta gate backend, lint, typecheck, build dan kontrak yang relevan.
7. Catat PASS/FAIL/BLOCKED/NOT RUN, environment/origin, role, viewport, assertion, console/network temuan dan lokasi bukti privat. Screenshot dan trace bukan bukti full E2E.

## Akun, database, dan sesi

Untuk mutasi gunakan fixture atau instance MariaDB privat sebagaimana [runner acceptance](MARIADB_ACCEPTANCE.md). Aplikasi HTTP untuk fixture harus bind loopback dan menerima environment/database socket privat; verifikasi identitas instance sebelum migration/seed. Trial manual engineering_test pada server utama dipertahankan. Gunakan akun tes dengan email terverifikasi dan role yang ditetapkan normal, CSRF dan kebijakan MFA aplikasi tetap berlaku. Login melalui form asli dan verifikasi redirect serta identitas/permission, refresh/navigasi berikutnya, logout dan penolakan akses. Gunakan konteks baru untuk aktor berbeda. Sesi isolated bertahan selama konteks browser aktif. Jika perlu lintas startup, gunakan storage state atau profil khusus tes dengan izin privat, di luar source/manifest, dan hapus setelah selesai; jangan menggunakan profil pengguna sehari-hari.

Password, token, cookie dan profile tidak masuk Git, docs, source manifest atau output laporan. Simpan screenshot, trace, log dan state sensitif di storage/app/private atau lokasi privat pengguna dengan akses minimum. Jangan merekam header/cookie/body sensitif atau mengunggah artefak tanpa izin. Batasi pengujian ke origin dan akun yang diotorisasi. Hindari mutasi trial/production dan jangan mengubah guard aplikasi untuk meloloskan tes.

## Troubleshooting

- Cache npm EACCES: pakai cache pengguna di atas, tanpa chown cache sistem.
- Browser default mencari /opt/google/chrome/chrome: gunakan executable Chrome for Testing yang dipasang, sesuai template (opsi Playwright --executable-path dan Chrome DevTools --executablePath).
- Browser tidak terbuka: periksa versi, path, library via ldd, user namespace dan log privat. Pertahankan sandbox.
- MCP disabled/tidak muncul: periksa nama/registrasi global, konfigurasi trusted project dan sesi baru. Bedakan status connected dari tool invocation.
- Login gagal: periksa origin, CSRF, email verified, status akun, MFA, konfigurasi cookie dan API melalui console/network yang sudah disunting. Jangan mengubah password trial atau mengatasi masalah dengan bypass.
- Timeout / RAM: tutup browser/tab yang selesai, jalankan satu skenario aktif, periksa log dan kondisi UI. Jika perlu gunakan host testing yang cukup resource.
- Ketika browser atau fixture tidak tersedia, catat blocker, selesaikan pemeriksaan independen, pertahankan gate acceptance terbuka.

## Kriteria lulus

Koneksi MCP berhasil dan tool browser benar-benar digunakan; alur yang diuji mencapai expected state, kontrol akses server sesuai scope, tidak ada console error atau request gagal tak terjelaskan, form dan responsif/keyboard sesuai desain, performa diukur bila relevan, gate lain lulus. Untuk instalasi, gunakan bukti nyata kedua alat terhadap origin tes. Lulus smoke instalasi belum mencakup seluruh acceptance bisnis Engiboard.

## Bukti instalasi 18 Desember 2026

Sesi workspace `20261218T153430Z-60797a63`. Smoke lengkap lulus dua kali; pengulangan menambah pemeriksaan body response, keyboard, navigation timing dan insight performance. Kedua paket resmi diunduh melalui npm dengan cache pengguna. `codex mcp list` menampilkan empat server, termasuk frontend-inspo/shadcn sebelumnya. Codex app-server menjalankan thread ephemeral dengan cwd workspace. `mcpServerStatus/list` mengembalikan connected untuk playwright (25 alat) dan chrome-devtools (38 alat). Seluruh panggilan browser berikut melalui `mcpServer/tool/call` Codex. Playwright melaporkan versi engine 1.67.0-alpha-2026-12-17 pada handshake; paket MCP dipin 0.0.88.

Lingkungan buktinya aplikasi Laravel asli, origin HTTP loopback 127.0.0.1:18872, instance MariaDB 10.11.10 privat tanpa jaringan database, 44 migration dan seeder role/organisasi pada fixture. Dua akun synthetic Administrator/Client berpassword acak dibuat melalui User factory. Browser login memakai Fortify dan permission asli. Guard membatasi socket, APP_ENV testing dan origin. Aplikasi trial tidak dijadikan sasaran.

| Pemeriksaan | Hasil |
| --- | --- |
| Playwright navigation, AX snapshot login, isi form dan submit Administrator serta Client | PASS |
| Sesi Administrator bertahan saat navigasi ke Konfigurasi; submenu Pemeriksa SPP dimuat dan form terbuka | PASS |
| Client membuka route Konfigurasi Administrator | PASS (403) |
| Playwright mobile 390×844 bebas overflow halaman, screenshot desktop 1280×800 dan mobile; screenshot diperiksa | PASS |
| Playwright network API dan console pada Administrator | PASS (GET me, options, organizations, settings dan users; body me cocok akun fixture; 0 error/warning. Satu GET dashboard dari navigasi sebelumnya dibatalkan ketika berpindah halaman (ERR_ABORTED); request submenu berhasil) |
| Playwright keyboard (satu Tab mengarah ke kontrol fokus) dan navigation performance entry | PASS |
| Chrome navigation, AX tree, isi form dan klik Masuk; sesi bertahan ke Konfigurasi | PASS |
| Chrome DOM, viewport 390×844 bebas overflow halaman dan screenshot | PASS |
| Chrome network dan console | PASS (5 GET API HTTP 200, detail request/response diperiksa, console error kosong) |
| Chrome trace reload, insight dan file gzip | PASS (LCP 2.632 ms pada smoke pertama dan 3.019 ms pada pengulangan, TTFB 289 ms dan render delay 2.730 ms (90,4%) pada pengulangan; insight LCPBreakdown berhasil, lab localhost tanpa throttling) |
| Login trial HTTP/FPM, full E2E seluruh role, CRUD bisnis, keyboard menyeluruh di semua modul, pembandingan visual baseline lintas versi, memory leak | NOT RUN (scope smoke instalasi, tidak ada indikasi memory leak) |

Kendala yang ditemukan dan diperbaiki pada harness: default Playwright mencari Chrome sistem; kedua server kini menggunakan executable Chrome for Testing yang sama. Aset build aktif memiliki origin publik sehingga fixture localhost mengalami CORS. Buat build Vite khusus fixture di private storage dan bootstrap HTTP dengan environment testing serta public path fixture. Build aktif public/build dan versi aplikasi 2026.12.18-reviewers1 tetap dipertahankan karena perubahan menyangkut tooling development. Manifest build aktif berisi 43 entri dengan file tersedia. Sandbox, CSRF, permission dan guard database tidak dilemahkan. Pada Chrome, locator tombol Masuk disesuaikan dengan nama AX persis agar tidak memilih tombol passkey.

### Reproduksi bukti lokal

Harness khusus sesi ini disimpan privat di storage/app/private/browser-isolated.php, browser-seed.php, browser-smoke.py, browser_rpc.py dan browser-test-public/router.php. Harness mengikuti pola runner MariaDB yang ada, membuat instance database sementara, server lokal dan thread Codex ephemeral, lalu menutupnya. Sebelum menjalankan ulang, pastikan port 18872 bebas, konfigurasi Laravel tidak di-cache dan [protokol sesi](WORKSPACE_COLLABORATION.md) dipenuhi. Gunakan build privat agar URL aset localhost konsisten.

```bash
ASSET_URL=http://127.0.0.1:18872 PATH=/www/server/php/83/bin:$PATH npm run build -- --outDir storage/app/private/browser-test-public/build
/www/server/php/83/bin/php storage/app/private/browser-isolated.php
```

Harness lokal tidak masuk paket source. Untuk host lain, ikuti pola runner MariaDB privat, fixture dan siklus browser di atas; sesuaikan port, origin dan path executable. Build aplikasi aktif tetap menggunakan gate standar project bila source aplikasi berubah. Bukti lokal dari smoke terakhir (jangan disalin ke source/manifest):

- storage/app/private/browser-smoke-output.log (exit 0, ringkasan assertion dan hasil tool).
- storage/app/private/playwright-mcp/admin-mobile.png dan admin-desktop.png.
- storage/app/private/chrome-devtools-mcp/admin-mobile.png dan admin-trace.json.gz (gzip diverifikasi).
- Katalog MCP tersimpan sebagai catalog.json di direktori privat masing-masing.
