# Engiboard repository structure

The repository root contains one Laravel application. `public/` is the web document root. The `dev` symlink supports older local paths.

| Path                                                | Responsibility                                                                                                                                  |
| --------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| `bootstrap/app.php`, `routes/`                      | Laravel entry points for the web, versioned API, and scheduler. `engineering-api.php` loads `engineering-core.php`.                             |
| `app/Engineering/`                                  | Engineering workflows, transaction logic, scoped queries, and audit or notification services.                                                   |
| `app/Http/`, `app/Policies/`, `app/Models/`         | HTTP validation and serialization, account and API boundaries, authorization, and persistence.                                                  |
| `database/`                                         | Migration history, seeders, and test factories.                                                                                                 |
| `resources/js/pages/`, `resources/js/layouts/`      | Inertia pages and shells for `/work`, authentication, and account settings.                                                                     |
| `resources/js/components/engineering/core/`         | Workspace lists, overview, notifications, and domain forms. `resources/js/api/engineering.ts` is the shared REST client.                        |
| `resources/css/`, `vite.config.ts`, `public/build/` | Tailwind source, build configuration, and generated browser assets. Wayfinder generates route imports under `resources/js/` during build.       |
| `scripts/`, `tests/`                                | Bootstrap, trial runbooks, contract checks, isolated MariaDB, PHPUnit, React SSR fixtures, and session coordination tests.                      |
| `docs/`, `spec/`, `specification/`                  | Active decisions and contracts, machine-readable seed and design inputs, and the original specification. [Precedence](SPECIFICATION_OVERLAY.md) |

Composer and npm lockfiles reproduce the declared dependency set. Runtime storage, environment files, and private archives are outside the source package.
