---
name: engineering-wbs-rab
description: Implement WBS, task dependencies, annual and project RAB and budget approval.
---
# engineering-wbs-rab
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Validate WBS cycles, weighted verified leaves and separate financial progress. RAB code stable by project and period, baseline lock, approved revision. Check annual cap under lock if capped; rollup not double count. AC06–09.

## Required references (relative to repository root)
- `docs/modules/wbs-tasks.md`
- `docs/modules/budget.md`
- `docs/FINANCIAL_CALCULATIONS.md`
- `docs/APPROVAL_WORKFLOW.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
