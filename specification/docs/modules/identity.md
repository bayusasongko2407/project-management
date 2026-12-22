# M01 — Identity & Governance

PIC: Administrator.

User management, department, eight roles, permission and scoped queries, private files, audit. Fortify web login, Sanctum token and revoke; public registration off. User create/invite, activate/deactivate, change assignment/role, password reset, MFA. Seed role keys/grants from spec/permissions.json after approval; no default admin password. Master data deactivate not delete if referenced. API tokens metadata and revoke only, no impersonation. Audit actor/action/version and diff redacted. File upload purpose and access validated; no signed BAST or PO served public. Test cross-role denial and inactive user, revoked token, direct URL, export and file. Dependencies: foundation.

## Acceptance
AC01, AC02, AC03. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
