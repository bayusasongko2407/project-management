---
name: engineering-cost-control
description: Implement precise PO-based Actual Cost, annual budget rollups and forecasts.
---
# engineering-cost-control
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Do not treat PO as actual plus additional commitment; available=current−actual. SPP estimate exposure only pending policy. Use decimals, transactions, delta ledger, idempotency and reconciliation. Direct expenses excluded until D20. Confirm tax/FX/cancel rules before production. AC08,13,16.

## Required references (relative to repository root)
- `docs/FINANCIAL_CALCULATIONS.md`
- `docs/modules/cost-control.md`
- `docs/DECISIONS.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
