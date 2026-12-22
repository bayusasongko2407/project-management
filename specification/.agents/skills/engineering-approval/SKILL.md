---
name: engineering-approval
description: Implement explicit state transitions, approvals and audit.
---
# engineering-approval
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Use commands instead of generic status patch; validate actor, scope, version, prerequisites, limits and no self-approval. Record history and reason, lock approved snapshots. No approval for SPP/official PO; manager exception acknowledgment distinct. D15 pending for production.

## Required references (relative to repository root)
- `docs/APPROVAL_WORKFLOW.md`
- `docs/BUSINESS_RULES.md`
- `docs/DECISIONS.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
