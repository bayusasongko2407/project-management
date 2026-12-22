---
name: engineering-bast
description: Implement testing, UAT, punch list and dual BAST signing/archival.
---
# engineering-bast
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Require UAT, no critical defects, asset verification or N/A. EA draft, Leader verify, Manager release, Client accept. Bind named signers and consent/reauth to exact PDF hash, or verified uploaded signed PDF; preserve history, never claim certified TTE. Handed Over != Closed. AC18–21.

## Required references (relative to repository root)
- `docs/modules/bast.md`
- `docs/APPROVAL_WORKFLOW.md`
- `docs/SECURITY.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
