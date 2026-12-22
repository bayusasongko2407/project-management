# M07 — Cost Control, Commitment & Expense

Pembaruan kebijakan 14 Desember 2026: [ADR-030](../decisions/ADR-030-final-financial-and-operational-policy.md) menggantikan baseline yang bertentangan: RAB rollup+cap; Manager menyetujui SPP/PO; Actual Cost berbasis PO tanpa role/posting Finance; Cost Control = Engineering Analyst; Non-PO diizinkan dengan guard. Teks lama di bawah merekam baseline/rancangan sebelumnya, bukan pengesahan alur baru. Implementasi fitur yang belum tersedia masih perlu diselesaikan; tidak perlu membuat role Finance.

PIC: Analyst, Manager, Leader.

Read ledger based on posted PO, current budget, available, formal commitment overlap, outstanding fulfillment, SPP estimate, EAC/ETC and variance per fiscal period/project/code. Follow FINANCIAL_CALCULATIONS.md exactly; no separate manual balance input. Non-PO expense reference only and clearly excluded; direct expense policy unresolved D20. Budget alerts threshold configurable (dev example 80/100%), actual vs forecast alerts separate. Overbudget acknowledgment by Manager not PO approval and does not increase budget; resolution via approved revision or official correction. Reconcile ledger vs active PO versions and annual sum. Reports cutoff/as-of with source drilldown. Dependencies: M04/M06.

## Acceptance
AC08, AC13, AC16. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
