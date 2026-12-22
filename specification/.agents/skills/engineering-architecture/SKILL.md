---
name: engineering-architecture
description: Design module boundaries and database schema for Laravel modular monolith.
---
# engineering-architecture
Read repository root AGENTS.md and docs/DECISIONS.md before work.

## Procedure
Use Laravel standard paths, thin API controllers and domain actions. Define FK, indexes, scopes, immutable snapshots and ledger. Add forward migrations; test MariaDB, never destructive production migration. Avoid parallel UI business logic and duplicate abstractions.

## Required references (relative to repository root)
- `docs/ARCHITECTURE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/REPOSITORY_STRUCTURE.md`

## Completion
Review affected permissions and API contract, run relevant acceptance tests and dependency checks, document actual results in docs/DEVELOPMENT_PROGRESS.md. Stop the affected production path if required SOP is unresolved; continue independent safe work. Do not create mock final features.
