# System architecture
API-first modular monolith. Browser Inertia shell renders navigation and session pages; business read/write via same-origin `/api/v1` JSON. Mobile/desktop consume same REST API via token. Laravel FormRequests → thin controller → policy/action/service → Eloquent + MariaDB/InnoDB → resource. No duplicated web business actions. Auth web via Fortify, API via Sanctum; no direct database access by clients. Use official starter and its build tools intact; do not introduce separate frontend server unless justified. No SSR initially, database queues/sessions/cache, no Redis requirement.

```mermaid
flowchart TD
 Web[React Inertia web] --> API[REST API v1]
 Mobile[Mobile or integrations] --> API
 API --> Auth[Sanctum and Policies]
 Auth --> Domain[Domain Actions and Services]
 Domain --> DB[(MariaDB InnoDB)]
 Domain --> Files[Private Files]
 Domain --> Events[After commit events]
 Events --> Queue[Queue and notifications]
```

## Module boundaries
Identity owns users, roles, assignments; Projects owns request/project/WBS/task; Budget owns annual/project budgets, approved revisions; Procurement owns SPP, follow-up, PO/receipts; Cost owns ledger/projections (PO service writes via transaction); FixedAsset owns asset register/allocation; Handover owns testing/UAT/BAST; Governance owns audit/approval/files; Reports reads scoped queries only. No circular service dependency: orchestrate at action level, use domain events after commit for noncritical asynchronous work.

## Technical conventions
Use Laravel default paths. Form Request for format, policy and scope for rights, domain service for invariants. API Resources whitelist fields, version-specific serializers. Keep IDs opaque at client (numeric IDs represented as strings), code display separate. Foreign keys restrictive for historical records. DTO only when needed. Timestamp storage UTC; date-only calendar Asia/Jakarta; display IDR locale. All API errors mapped consistently. Never treat UI hidden menu as permission.

## Persistence
Migration forward-first with expand/contract rollout; do not use PostgreSQL RLS or JSONB. Explicit InnoDB, utf8mb4, strict SQL mode, indexes for filters, DECIMAL for money; actual MariaDB integration test mandatory. DB row locks via transactions; audit and ledger same transaction; no DDL inside financial transactions. Async event delivery retry idempotent; if reliability required transactional outbox. Signed documents immutable object keys and checksum.

## Operations
Same server may host dev/staging/prod with separate users/db/files, no public dev; build once off peak or external CI, deploy artifacts atomically, one queue worker initially, cron schedule. No AI/MCP in production. See DEPLOYMENT.md. API contract is source for clients; generated docs and SDK only after implementation.

## Register aktif

D19 mengesahkan Laravel 13 dan dependensi teruji saat ini. Setiap kebutuhan/dependensi baru dicatat pada [register arsitektur](ARCHITECTURE_REGISTER.md). Perubahan kebijakan biaya, Finance, DoA dan BAST mengikuti [ADR-030](decisions/ADR-030-final-financial-and-operational-policy.md), bukan otomatis perilaku runtime yang tersedia.
