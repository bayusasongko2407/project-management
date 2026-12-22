# M11 — REST API & Integration

PIC: Administrator + developer.

Versioned API from foundation; endpoints per catalog, web uses same business API as mobile; no separate business implementation. Sanctum stateful session/CSRF and device token. Versioned resources, typed contracts, stable errors, authorization and pagination. Scramble export, oasdiff, runtime contract and semantic tests, generated client optional. No endpoint drift and no fake docs. API docs protected, token metadata/revoke. Dependency audit and backward-compat gate. Dependencies: M01 foundation, every domain adds endpoints.

## Acceptance
AC24, AC25, AC26. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
