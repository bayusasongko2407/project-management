# Dependency matrix — pre-bootstrap, not resolved
Inventaris pengguna 10 Des 2026 (belum diverifikasi langsung): AMD PRO A12-8800B, 4 CPU cores; RAM 7.2 GiB / available 3.9 GiB, swap 4 GiB; `/` available 57G, `/www` available 150G; PHP 8.3.37 CLI/aaPanel `/www/server/php/83/bin/php`; MariaDB 10.11.10 client; Composer 2.10.1; Node 24.14.0 system/aaPanel, npm 11.9.0. npm warning unknown user config `allow-scripts`; inspect user config safely, do not remove without checking intent. Server database version must be confirmed via SELECT VERSION(), not just client binary.

| Package / tool | Candidate constraint | Status / gate |
|---|---|---|
| PHP | 8.3.37 existing | Laravel 13 docs min 8.3; CLI + FPM extensions verify |
| MariaDB | 10.11.10 existing, InnoDB | verify actual server, patch/support/security, integration tests |
| Laravel | 13.x via official stable starter snapshot | docs compatible PHP 8.3; resolver/test pending |
| React / Inertia | 19 / 3 as matched starter | do not independently upgrade |
| TypeScript / Tailwind / shadcn | starter snapshot | preserve primitive, tokens, scripts |
| Build tool | whatever exact starter uses | official main currently uses vp/Vite+ alias; do not force plain Vite or ESLint if kit differs |
| Node / npm | 24.14.0 / 11.9.0 | check actual engines, npm config and peer deps; no bypass |
| Fortify | starter-provided | session auth, disable public registration |
| Sanctum | compatible stable with selected Laravel | add only after baseline tests; API token + SPA session |
| Spatie Permission | stable 7.x/8.x candidate | upstream supports Laravel 12/13 PHP 8.3+; resolve exact package |
| Dedoc Scramble | compatible stable candidate | inspect Packagist require and export command; verify schema coverage |
| Laravel Boost | dev only | install after baseline, no prod MCP; verify generated instructions |
| Brick Math / BCMath | existing compatible or native | select one decimal path; test precision |
| TanStack Table / Recharts | optional stable | peer React and chart/table needs |
| PHPUnit / Pint / Larastan | starter-provided if available | preserve actual scripts, no additional competing test stack |
| Playwright | dev only | browsers and OS deps, run off-server if memory insufficient |
| Excel/PDF | optional Laravel Excel / DomPDF candidate | defer until module, compare PHP extensions, resolver, security, font/layout tests |
| oasdiff / OpenAPI Generator | CI tools pinned by release/checksum | outside runtime if possible; generator SDK smoke tests, OpenAPI 3.1 support check |

No exact third-party versions approved. Official starter repo main is moving; capture tagged release or commit SHA, source manifest/lock, check actual install and record exact versions. Current official main manifest inspected lists PHP ^8.3, framework ^13.17, inertia-laravel ^3.0 and frontend Inertia ^3, React ^19.2, `vp` scripts. This is evidence of a candidate, not pin recommendation or tested resolution. If Laravel 13 cannot meet mandatory packages, evaluate maintained Laravel 12 official starter snapshot and document ADR; do not downgrade unsupported components blindly.

Fill after bootstrap: package exact version, source release/commit, runtime, lock hashes, resolution/build/test command + exit, date, accepted exceptions. Until then status NOT VERIFIED.

## MCP Codex CLI · pemeriksaan 15 Desember 2026

Codex 0.177.4, PHP CLI 8.3.37, Node 24.14.0 dan npm 11.9.0 terdeteksi langsung. Daftar MCP kosong; Boost belum terpasang. Metadata Composer gagal curl error 6/DNS Packagist, sehingga resolver/audit/instalasi belum berjalan. Konfigurasi .codex hanya baca pada sesi agen. [Panduan dan status](CODEX_MCP_SETUP.md), [template](codex/engiboard-mcp.toml).

Context7 memakai endpoint OAuth tanpa secret dalam source. Playwright MCP dipin sebagai kandidat 0.0.87 (Node >=20; dependency browser alpha upstream), belum diunduh/diuji. Boost 2.11.1 kandidat dev dependency, belum diselesaikan resolver. Tidak ada perubahan manifest/lockfile atau klaim kompatibilitas transitive. Semua handshake/pencarian/browser smoke NOT RUN; aktivasi menunggu terminal SSH dengan akses konfigurasi dan jaringan.

## Browser MCP · 18 Desember 2026

Playwright MCP 0.0.88 dan Chrome DevTools MCP 1.17.0 memakai Node 24.14.0 serta Chrome for Testing 160.0.8195.19, di luar manifest aplikasi. Lihat [konfigurasi dan bukti browser](BROWSER-AUTOMATION.md).
