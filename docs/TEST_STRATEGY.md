# Test strategy and quality gate

Batas verifikasi audit dokumentasi 16 Desember 2026 ada di [QA audit](MARKDOWN_AUDIT_QA.md). Tidak ada tes runtime/acceptance scope baru dijalankan oleh koreksi ini. Untuk implementasi target, uji Client OPE-only lintas pemilik, penolakan seluruh Project/UAT/BAST, no-self-approval multi-role, agregat OPE–Project independen, Budget–RAB terpisah dan PO/Receipt disabled tanpa fallback pada fixture/DB terisolasi. Detail usulan gate dan revisi pada [backlog desain](design/AUDIT_DESIGN_BACKLOG.md) memerlukan review sebelum menjadi acceptance final.
Use official starter's PHPUnit/Pint/static analysis scripts as resolved; use Playwright MCP and Chrome DevTools MCP as described in the active browser automation guide. Use separate MariaDB test schema and user (never production DB), fixtures/factories with 8 roles, two clients and two projects, multi-year annual capped/rollup, multi-item SPP, split/shared PO, partial receipt and BAST both paths. Avoid SQLite-only confidence; MariaDB concurrency/locking/DECIMAL tests required.

| Level | Examples |
|---|---|
| Unit | decimal formulas, rounding, progress, state transition, eligibility |
| Feature/API | FormRequest, policy, CRUD/command, errors, idempotency, API resource field scope |
| MariaDB integration | FK/unique/check, migrations, atomic rollback, concurrent cap/PO allocation, ledger reconciliation |
| Contract | OpenAPI validation, live response examples, auth, diff last release, old-client semantics |
| E2E | Client submits → EA verifies → Manager approves → Leader plans → Analyst recommendation + Manager RAB decision in one Engineering meeting → EA records SPP + Manager content decision → Analyst PO + Manager cost decision → receipt → UAT → FA → BAST both methods; closing is Leader → Manager without mandatory Analyst/EA/FA review (D24) |
| Security | negative role matrix, cross-project IDs, export/download, token revoke, CSRF, upload, rate limit, no self-approval |
| Deployment | real FPM smoke, cron/queue, backup restore, memory/load, rollback |

## Gate commands (after bootstrap)
`composer validate --strict`; `composer check-platform-reqs`; `composer audit`; `npm ci --strict-peer-deps`; `npm ls --all`; `npm audit`; actual manifest lint/type/build; `php artisan test` or official composer test; API generation + validator + breaking check; Playwright. Review exit status and advisory exceptions. For concurrent MariaDB tests use multiple connections/processes; transaction-wrapped fixtures can hide locking bugs. Run queue scheduler tests with fixed clock; test timezones and fiscal boundaries. No `migrate:fresh` outside verified isolated test DB.

Each acceptance ID linked to test path and result in progress. Module done only if migrations, backend, API, UI, permission, audit, tests and documentation completed; unresolved SOP may allow dev demo only, not production. Record NOT RUN when environment missing. No mock production feature.

## Runner MariaDB aktif

Trial manual memakai engineering_test pada server utama. Jangan menjalankan RefreshDatabase langsung terhadap koneksi tersebut. `/www/server/php/83/bin/php scripts/test-mariadb.php` menyiapkan instance native privat dengan nama database/user yang sama dan password dari .env.testing, lalu menjalankan suite melalui bootstrap asli. Guard memverifikasi identitas server aktual sebelum mengizinkan database bernama sama. [Runbook](MARIADB_ACCEPTANCE.md), [ADR-029](decisions/ADR-029-isolated-mariadb-acceptance.md).

MariaDbRuntimeTest memeriksa DECIMAL, rollback, UNIQUE/CHECK dan row lock dua koneksi pada fixture engine. Ini melengkapi suite fitur dan tidak menggantikan acceptance race bisnis/financial policy. Test dipisahkan dari trial; tidak perlu mengubah atau menonaktifkan ENGINEERING_TRIAL_DATABASE pada aplikasi.


## Tambahan cakupan scope final 16 Desember 2026

Rencana acceptance AC30–AC40 dalam `ACCEPTANCE_CRITERIA.md` menjadi cakupan wajib untuk numbering concurrency, organisasi dan Client OPE-only, approval/assignment OPE, approval/revisi Project, atomic batch planning, bobot bertingkat, pemisahan Budget/RAB, SPP eksternal/revisi, PO/Receipt disabled-by-default, aturan lampiran, dan BAST OPE/Project terpisah. Test PO/Receipt enabled hanya dijalankan setelah readiness gate disetujui; baseline sekarang tidak menguji koneksi trial. Alias Sepanjang–SJA-I telah dikonfirmasi pengguna; masih perlu implementasi konfigurasi Master Data. Akses lihat/unggah BAST OPE oleh Engineering masuk acceptance; alur tanda tangan/penerimaan/persetujuan BAST OPE dikesampingkan.

Roadmap mencatat hasil lama 203 test/3.210 assertions sebagai historical evidence saja. Tidak ada pengujian aplikasi dijalankan saat sesi dokumentasi 16 Desember 2026.

## Browser automation aktif

[Browser Automation](BROWSER-AUTOMATION.md) mengatur Playwright MCP untuk E2E dan Chrome DevTools MCP untuk diagnosis/performa. Gunakan keputusan D31–D41 saat menentukan fixture dan alur, uji peran positif/negatif, dan lakukan siklus implementasi, browser, diagnosis, perbaikan, retest dan dokumentasi.
