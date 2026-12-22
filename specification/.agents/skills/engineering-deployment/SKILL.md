---
name: engineering-deployment
description: Prepare safe aaPanel deployment, backup and recovery with constrained server resources.
---
# engineering-deployment
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Audit PHP CLI/FPM and server DB, isolate dev/prod, public docroot and HTTPS, no AI on production. Build off-peak, one queue worker, cron, encrypted offsite backup and restore. Release only after tests and explicit authorization; no global changes or production migration without backup.

## Required references (relative to repository root)
- `docs/DEPLOYMENT.md`
- `docs/DEPENDENCY_POLICY.md`
- `docs/SECURITY.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
