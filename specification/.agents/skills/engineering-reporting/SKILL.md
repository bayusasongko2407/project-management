---
name: engineering-reporting
description: Build role-scoped dashboards, procurement aging, export and notifications.
---
# engineering-reporting
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Use same scoped source as list, correct as-of and denominators, PO-based actual label, no mixed-unit qty sum. Queue exports private, dedupe after-commit notifications, test recipient and SLA cutoff. AC22–23.

## Required references (relative to repository root)
- `docs/modules/reports-notifications.md`
- `docs/FINANCIAL_CALCULATIONS.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
