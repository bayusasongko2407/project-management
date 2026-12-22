# Test strategy and quality gate
Use official starter's PHPUnit/Pint/static analysis scripts as resolved; add Playwright only after compatible. Use separate MariaDB test schema and user (never production DB), fixtures/factories with 8 roles, two clients and two projects, multi-year annual capped/rollup, multi-item SPP, split/shared PO, partial receipt and BAST both paths. Avoid SQLite-only confidence; MariaDB concurrency/locking/DECIMAL tests required.

| Level | Examples |
|---|---|
| Unit | decimal formulas, rounding, progress, state transition, eligibility |
| Feature/API | FormRequest, policy, CRUD/command, errors, idempotency, API resource field scope |
| MariaDB integration | FK/unique/check, migrations, atomic rollback, concurrent cap/PO allocation, ledger reconciliation |
| Contract | OpenAPI validation, live response examples, auth, diff last release, old-client semantics |
| E2E | Client submits → EA verifies → Manager approves → Leader plans → Analyst review → Manager approve → EA SPP → Analyst PO → receipt → UAT → FA → BAST both methods |
| Security | negative role matrix, cross-project IDs, export/download, token revoke, CSRF, upload, rate limit, no self-approval |
| Deployment | real FPM smoke, cron/queue, backup restore, memory/load, rollback |

## Gate commands (after bootstrap)
`composer validate --strict`; `composer check-platform-reqs`; `composer audit`; `npm ci --strict-peer-deps`; `npm ls --all`; `npm audit`; actual manifest lint/type/build; `php artisan test` or official composer test; API generation + validator + breaking check; Playwright. Review exit status and advisory exceptions. For concurrent MariaDB tests use multiple connections/processes; transaction-wrapped fixtures can hide locking bugs. Run queue scheduler tests with fixed clock; test timezones and fiscal boundaries. No `migrate:fresh` outside verified isolated test DB.

Each acceptance ID linked to test path and result in progress. Module done only if migrations, backend, API, UI, permission, audit, tests and documentation completed; unresolved SOP may allow dev demo only, not production. Record NOT RUN when environment missing. No mock production feature.
