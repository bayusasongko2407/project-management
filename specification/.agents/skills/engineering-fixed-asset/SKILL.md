---
name: engineering-fixed-asset
description: Implement project-linked asset register and eligible PO cost allocation.
---
# engineering-fixed-asset
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Restrict assets to project sources, asset-specific access, verify tag/spec/location/ready-for-use. Allocation not extra actual; no over-allocation, flag PO revision discrepancy. No accounting depreciation/disposal. AC17.

## Required references (relative to repository root)
- `docs/modules/fixed-assets.md`
- `docs/DATABASE_SCHEMA.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
