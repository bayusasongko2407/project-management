# Implementation roadmap
Vertical slices; next session starts P0/P1 only, unless user authorizes broader work. Build API + UI + tests per module, do not create all placeholders.

| Phase | Deliverables | Gate |
|---|---|---|
| P0 | Audit runtime and security, D15–D18 blockers, pin starter snapshot | inventory + compatibility plan |
| P1 | Bootstrap official starter in isolated dev, MariaDB, build, auth baseline, lockfile, Boost dev | clean install/FPM smoke, AC27 baseline |
| P2 | RBAC, master, private storage, audit, API v1/auth/error/OpenAPI | AC01–03,24–26 foundation |
| P3 | Client Request, Project, scope, WBS/task/milestones | AC04–06 |
| P4 | Annual/project budget, RAB approval/revision, decimal | AC07–09 |
| P5 | SPP registration/handoff + Analyst queue | AC10–11 |
| P6 | PO follow-up, allocations, posting ledger, receiving, cost monitoring | AC12–16 |
| P7 | Fixed asset project-linked | AC17 |
| P8 | Testing/UAT/punch list, dual BAST, closing | AC18–21 |
| P9 | Role dashboards, reporting, notifications, API contract coverage | AC22–26 full |
| P10 | Release, security, restore/load and SOP acceptance | AC27–29, production approvals |

Dependencies: M01→M02→M03→M04→M05→M06/M07→M08→M09. M11 API and M10 alerts integrate each phase, not deferred. M12 deployment gates throughout. Security/testing every phase. If blocker on policy, implement independent slices only and record. No automatic approval for unresolved production details.
