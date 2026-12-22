---
name: engineering-dependency-management
description: Select, add, update and verify compatible dependencies on PHP 8.3 and MariaDB.
---
# engineering-dependency-management
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Inspect actual starter SHA, manifests, runtime and lockfiles; resolve one change in isolated dev; check peer and PHP platform constraints; run lint/type/build/MariaDB tests. Never force install, ignore platform, delete locks or upgrade global server. Record version evidence and rollback own change if failure.

## Required references (relative to repository root)
- `docs/DEPENDENCY_POLICY.md`
- `docs/DEPENDENCY_MATRIX.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
