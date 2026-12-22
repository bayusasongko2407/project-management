---
name: engineering-rbac-security
description: Implement role permissions, policy scopes, security and private documents.
---
# engineering-rbac-security
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Seed exactly eight roles; default deny; check assignment and field scope before query count/export. No admin business bypass or self-approval. Test negative roles, token revoke, IDOR, signed document download and audit redaction. AC01–03,24.

## Required references (relative to repository root)
- `docs/ROLE_PERMISSION_MATRIX.md`
- `spec/permissions.json`
- `docs/SECURITY.md`
- `docs/API_SECURITY.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
