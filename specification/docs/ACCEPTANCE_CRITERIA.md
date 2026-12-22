# Acceptance criteria
All IDs planned, NOT RUN. Each linked test must assert DB, API, UI or operation as relevant. Use fixtures and real MariaDB.

## AC01
Given inactive/revoked account, when any protected route called, then deny; public registration absent; eight roles seeded exactly.

## AC02
Given Client A or Member, when another project ID/list/export/attachment requested, then no row/field/count leak; ADM has no business approval bypass.

## AC03
Given invalid or executable file, reject/quarantine; valid private document only downloadable with policy; audit excludes secrets.

## AC04
Given Client request incomplete, return with reason; resubmit preserves history; approved request not equivalent to budget approval.

## AC05
Given concurrent project registration same request, only one project; reassigned Leader loses old scope immediately.

## AC06
Given cyclic WBS/task or cross-project relation, reject; verified progress weighted only leaf tasks; no cost dependency.

## AC07
Given approved RAB, direct edit rejected; approved revision produces new version/delta and previous snapshot persists; self-approval denied.

## AC08
Given annual capped ceiling 1000, allocations 900 and actual 350, unallocated 100, annual available 650, project remaining 550; rollup current 900, available 550.

## AC09
Given two simultaneous capped allocations exceeding ceiling together, one rejected or deferred; no over-allocation.

## AC10
Given EA SPP with required fields, register without approval; handoff date triggers Analyst queue once; missing dates/invalid code reject.

## AC11
Given one SPP with multiple items and split PO, derive waiting/partial/full by allocation; edits below allocated qty require correction; no mixed-unit quantity total.

## AC12
Given official PO across SPP/projects, allocation amounts and qty reconcile; duplicate number and inconsistent allocation blocked; scopes mask other projects.

## AC13
Given budget 500, PO 120 → actual 120, available 380; receipt does not change; revision 130 → actual 130; cancel valid → actual 0; no double count.

## AC14
Given official PO 550 and budget 500, record fact with available -50, alert & exception; no automatic budget increase; rollback all on simulated DB error.

## AC15
Given partial delivery then return, verified qty updates outstanding; excessive qty rejected or authorized exception; actual remains PO basis.

## AC16
Given SPP estimate 200, PO 120 for 100 estimate, exposure 220, actual 120, available 380, forecast available 280; missing estimate flagged; zero budget utilization null.

## AC17
Given FA allocate more than eligible PO, reject; revision creating mismatch flags reconciliation; non-project assets not accessible/created.

## AC18
Given UAT failed or critical punch list open, BAST release blocked; N/A asset has reason; successful UAT and fixes allow readiness.

## AC19
Given in-app path, wrong signer/hash or stale version denied; both designated signers with consent and step-up; immutable evidence; no certified claim.

## AC20
Given upload path, invalid or unsigned/unverified PDF cannot archive; verified correct version archives private; changed BAST invalidates pending signatures.

## AC21
Given archived BAST, project Handed Over not Closed; unresolved commitments/docs/assets block closing until reconciled/disposed; Manager approves.

## AC22
Given cross-role dashboard, export and list totals match scope; KPI aging uses cutoff and unit-safe denominator.

## AC23
Given repeated job/retry, one notification per recipient/event; correct next-follow-up due; no automatic external Procurement action.

## AC24
Given same business action web cookie and mobile token, same authorization and result; unauthorized 401/403/404; CSRF enforced for browser.

## AC25
Given retry same idempotency key/payload, one mutation and same response; key reused with different payload 409; stale version 409.

## AC26
Given breaking v1 response change or undocumented route, CI fails; generated spec matches live schema; old client tests pass; no fake contract.

## AC27
Given clean checkout and actual locks, composer/npm install, lint, type check, build, MariaDB integration pass without bypass flags; PHP FPM smoke pass.

## AC28
Given backup, restore isolated DB/files and verify ledger and signed file hash; no debug/MCP/public storage in prod; TLS and access checks.

## AC29
Given staging on target runtime, measure representative list and build resource usage; record failures/limits, no deployment if critical gate fails.
