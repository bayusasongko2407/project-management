# M03 — WBS, Tasks & Milestones

PIC: Leader, Member.

WBS parent/child hierarchy with stable code; no cycle or cross-project parent. Task title, assignee, WBS, start/due, weight, predecessor, progress, work notes, evidence; Member updates own, Leader verifies. Milestones planned/actual date, acceptance criteria. Progress project = sum verified leaf task weight × progress / total weight; 0 weights → N/A, avoid summing parent and child. Planned progress time-phased from approved schedule or explicit baseline curve; if no curve, N/A. Schedule variance actual minus planned in percentage points. No cost as progress proxy. Changes after baseline audited. Dashboard Gantt basic first, complex library only after compatibility gate. Dependencies: M02.

## Acceptance
AC06. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
