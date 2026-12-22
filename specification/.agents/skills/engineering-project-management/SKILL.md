---
name: engineering-project-management
description: Plan and implement engineering project lifecycle, client requests and module handoffs.
---
# engineering-project-management
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Verify request owner and EA screening; Manager decision and one project conversion; assigned leader and Client-confirmed scope. Separate request approval from budget approval. Build route/resource/policy/actions and tests AC04–05. Avoid procurement account or unrelated features.

## Required references (relative to repository root)
- `docs/BUSINESS_WORKFLOW.md`
- `docs/modules/client-request-project.md`
- `docs/APPROVAL_WORKFLOW.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
