---
name: engineering-procurement
description: Implement SPP registration, external Procurement follow-up, PO recording and receipts.
---
# engineering-procurement
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
EA records SPP without approval; handoff date queues Analyst. Analyst appends follow-up and records official PO, supports split/shared allocation. Post official PO ledger atomically, record overbudget external fact and alert. Receipts not cost. Test duplicates, quantities, shared PO visibility, corrections AC10–15.

## Required references (relative to repository root)
- `docs/modules/spp.md`
- `docs/modules/procurement-po.md`
- `docs/FINANCIAL_CALCULATIONS.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
