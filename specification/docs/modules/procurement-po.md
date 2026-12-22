# M06 — Follow-up, PO & Delivery

PIC: Engineering Analyst; receipt Member/Leader.

Queue from SPP received date and outstanding demand. Follow-up log: SPP/item, date, contact, method, external status, result, issue, expected PO date, next follow-up, evidence, analyst. Procurement external status optional; no forced RFQ steps. PO data: external number/date, vendor, currency, official evidence, lines quantity/unit/price/discount/tax/charge, FX/base amounts, SPP allocations and budget line. Analyst records official PO (draft→posted); multiple SPP per PO and split PO per SPP; unique number within issuer scope, duplicate prevention, explicit quantities/amounts; all allocation totals reconcile. Post ledger in same DB transaction; overbudget external fact accepted with alert/reason and manager reconciliation. Revision/cancel official evidence, version and delta. Delivery ETA follow-up, receipt number/date/qty/condition/evidence; partial/return; Member records, Leader verifies, EA archive. Receipt does not add actual. Scope shared PO allocation amounts; do not expose other project totals. Dependencies: M05/M04.

## Acceptance
AC12, AC13, AC14, AC15. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
