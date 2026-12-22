# M04 — Annual & Project Budget / RAB

PIC: Leader, Analyst, Manager.

Annual fiscal period mode rollup/capped (D11); ceiling and revisions if capped. Project RAB per WBS, code, year, qty, unit, unit price, total, cost category, CAPEX/OPEX classification, notes. Leader drafts/submits, Analyst review/recommend, Manager approve within authority. Lock version; revise via new snapshot/delta, transfers explicit. Annual cap checked atomically; if PO already exceeds budget, flag and allow documented reconciliation, never silently rewrite baseline. Display current/actual PO/available/exposure by code/project/year. No direct expense counted. Import/export optional: preview validation rows, no partial hidden write, dedupe, permission and decimal checks. Dependencies: M02/M03.

## Acceptance
AC07, AC08, AC09. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
