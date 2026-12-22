# Role & permission matrix
Usulan granular grants v1, bukan SOP final. Seed exactly 8 role keys. ADM Administrator, EM Engineering Manager, PL Project Leader, PM Project Member, EA Engineering Administrator, FA Engineering Fixed Asset, AN Engineering Analyst, CL Client. Procurement tidak ada role.
✓ = candidate permission, bukan akses semua record. Semua action juga memerlukan policy, scope, state, and field-level visibility. Deny by default; role union tidak bypass separation of duties. No super-admin blanket Gate::before.

| Permission | ADM | EM | PL | PM | EA | FA | AN | CL |
|---|---|---|---|---|---|---|---|---|
| users.manage | ✓ | — | — | — | — | — | — | — |
| roles.manage | ✓ | — | — | — | — | — | — | — |
| settings.manage | ✓ | — | — | — | — | — | — | — |
| api_tokens.admin | ✓ | — | — | — | — | — | — | — |
| audit.system.view | ✓ | — | — | — | — | — | — | — |
| requests.create | — | — | — | — | — | — | — | ✓ |
| requests.view | — | ✓ | ✓ | — | ✓ | — | ✓ | ✓ |
| requests.submit | — | — | — | — | — | — | — | ✓ |
| requests.verify | — | — | — | — | ✓ | — | — | — |
| requests.decide | — | ✓ | — | — | — | — | — | — |
| projects.view | — | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| projects.register | — | — | — | — | ✓ | — | — | — |
| projects.assign | — | ✓ | — | — | — | — | — | — |
| projects.plan | — | — | ✓ | — | — | — | — | — |
| projects.scope_confirm | — | — | — | — | — | — | — | ✓ |
| projects.progress.publish | — | — | ✓ | — | — | — | — | — |
| projects.close.submit | — | — | ✓ | — | — | — | — | — |
| projects.close.approve | — | ✓ | — | — | — | — | — | — |
| wbs.manage | — | — | ✓ | — | — | — | — | — |
| tasks.manage | — | — | ✓ | — | — | — | — | — |
| tasks.update_own | — | — | — | ✓ | — | — | — | — |
| tasks.verify | — | — | ✓ | — | — | — | — | — |
| budget.view | — | ✓ | ✓ | — | ✓ | ✓ | ✓ | — |
| budget.draft | — | — | ✓ | — | — | — | — | — |
| budget.submit | — | — | ✓ | — | — | — | — | — |
| budget.review | — | — | — | — | — | — | ✓ | — |
| budget.approve | — | ✓ | — | — | — | — | — | — |
| annual_budget.manage | — | ✓ | — | — | — | — | — | — |
| annual_budget.review | — | — | — | — | — | — | ✓ | — |
| spp.view | — | ✓ | ✓ | — | ✓ | — | ✓ | — |
| spp.record | — | — | — | — | ✓ | — | — | — |
| spp.revise | — | — | — | — | ✓ | — | — | — |
| spp.submit_external | — | — | — | — | ✓ | — | — | — |
| procurement.follow_up | — | — | — | — | — | — | ✓ | — |
| po.view | — | ✓ | ✓ | — | ✓ | ✓ | ✓ | — |
| po.record | — | — | — | — | — | — | ✓ | — |
| po.revise | — | — | — | — | — | — | ✓ | — |
| delivery.track | — | — | — | — | — | — | ✓ | — |
| receipts.record | — | — | — | ✓ | — | — | — | — |
| receipts.verify | — | — | ✓ | — | — | — | — | — |
| receipts.documents | — | — | — | — | ✓ | — | — | — |
| cost.view | — | ✓ | ✓ | — | — | — | ✓ | — |
| cost.analyze | — | — | — | — | — | — | ✓ | — |
| cost.exception_ack | — | ✓ | — | — | — | — | — | — |
| assets.view | — | ✓ | ✓ | — | ✓ | ✓ | ✓ | — |
| assets.manage | — | — | — | — | — | ✓ | — | — |
| assets.verify | — | — | — | — | — | ✓ | — | — |
| testing.record | — | — | ✓ | ✓ | — | — | — | — |
| testing.verify | — | — | ✓ | — | — | — | — | — |
| uat.accept | — | — | — | — | — | — | — | ✓ |
| punch_list.manage | — | — | ✓ | — | — | — | — | — |
| punch_list.resolve | — | — | — | ✓ | — | — | — | — |
| bast.view | — | ✓ | ✓ | — | ✓ | ✓ | — | ✓ |
| bast.submit | — | — | ✓ | — | — | — | — | — |
| bast.prepare | — | — | — | — | ✓ | — | — | — |
| bast.verify | — | — | ✓ | — | — | — | — | — |
| bast.release | — | ✓ | — | — | — | — | — | — |
| bast.accept | — | — | — | — | — | — | — | ✓ |
| bast.sign | — | ✓ | ✓ | — | — | — | — | ✓ |
| bast.upload | — | — | — | — | ✓ | — | — | ✓ |
| bast.archive | — | — | — | — | ✓ | — | — | — |
| reports.view | — | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| documents.manage | — | — | ✓ | — | ✓ | ✓ | — | — |
| audit.business.view | — | ✓ | — | — | — | — | ✓ | — |
| notifications.own | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

## Scope/field rules
- ADM: system metadata only; audit system redact sensitive data; no business data by default. API token admin revoke/metadata, never impersonate or read secret.
- EM: portfolio engineering single company sesuai assignment authority; approval limit D15; no editing posted PO.
- PL: assigned project; task assignment and WBS; no budget final approval; may see PO cost on assigned project.
- PM: member of project and assigned tasks, technical/receipt data only; no budget/PO price, no approval.
- EA: engineering administrative scope; view budget code and relevant values needed for SPP, PO references, no PO edit. Scope documents by purpose.
- FA: asset-related project only; only eligible asset-related PO lines/cost allocations, no unrelated cost.
- AN: engineering portfolio for cost and procurement; can record PO external fact but not approve budget or sign BAST on behalf of others.
- CL: owned/explicitly assigned requests and projects, published progress/approved shared docs/BAST only. No vendor/PO/budget; never raw Eloquent serialization. `bast.sign` only designated signer for exact version; role alone insufficient.
- User deactivation, assignment removal, role change revoke/invalidate access immediately. Report/export use same scope as API. Privileged permission changes logged and require step-up; no grant to self without independent authorization.

Machine-readable grants: `spec/permissions.json` is candidate seed input. Policy scope is mandatory regardless of grant.

Annual budget creation and approval must be by distinct authorized actors; if only one Manager exists, D15 blocks capped annual approval until routing agreed. `projects.view` grants only project overview; nested tasks/WBS/testing/receipts require additional domain policy and field filtering (Client: published progress and UAT only, not internal WBS/tasks/receipts).
