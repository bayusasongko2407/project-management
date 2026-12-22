# M12 — Operations

PIC: Administrator / deploy operator.

Home Server aaPanel, PHP 8.3.37, MariaDB existing, 4 cores shared RAM. Audit actual OS/web server/extensions/DB, separate dev/stage/prod. No SSR or Redis required; queue/scheduler database; build off-peak. TLS LAN/WAN, restrict admin and DB, production no MCP or debug; backup consistent DB/files, encrypted offsite and restore drill. Release gate and rollback compatibility; no root app process. Dependency locks generated and tests documented. See DEPLOYMENT.md. Dependencies: all phases, foundation preflight first.

## Acceptance
AC27, AC28, AC29. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
