---
name: engineering-api-development
description: Develop versioned REST APIs and synchronize contracts for web and mobile.
---
# engineering-api-development
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Implement FormRequest/policy/action/resource, JSON decimals/date/IDs, consistent errors, idempotency/version, scopes. Update endpoint inventory and generate actual OpenAPI after implementation; diff previous release, test old client. Draft not generated. AC24–26.

## Required references (relative to repository root)
- `docs/API_STANDARDS.md`
- `docs/API_VERSIONING.md`
- `docs/API_SECURITY.md`
- `docs/api/README.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
