---
name: engineering-testing
description: Validate compatibility, business workflows, API contracts and release gates.
---
# engineering-testing
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Map changes to AC IDs; real MariaDB tests and negative permission cases; concurrent transactions, idempotency, both BAST paths, old API client, actual build. Report PASS/FAIL/NOT RUN with command and reason, no invented evidence.

## Required references (relative to repository root)
- `docs/TEST_STRATEGY.md`
- `docs/ACCEPTANCE_CRITERIA.md`
- `docs/DEVELOPMENT_PROGRESS.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
