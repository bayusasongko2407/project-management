# Security and audit
Threats: unauthorized project access, cost manipulation, duplicate PO, stale approval, malicious attachment, credential theft, public exposure of `.env`/aaPanel/database, AI touching company data. Apply defense in depth: TLS, least privilege, private network DB, application policies, transaction constraints, audit and tested recovery.

## Controls
| ID | Control |
|---|---|
| S01 | Named users, secure password hashing via framework, MFA for privileged users, session rotation, account lifecycle |
| S02 | No default public registration, no super-admin bypass; role assignment audited and reviewed |
| S03 | Query scope and record/field policies for every API and download, export, search, KPI |
| S04 | CSRF for cookies, XSS-safe React rendering, no unsafe HTML, parameterized SQL, validation, headers |
| S05 | Private storage, random keys, size limit (proposed 20MB/doc), allowlist PDF/image/XLSX by purpose, magic check, quarantine/scan and no executable upload |
| S06 | Append-only audit/approval/ledger; record actor, time, action, object version, diff redacted, correlation; restrict audit readers; backup integrity |
| S07 | Encryption in transit, backup encryption, restrict filesystem, secrets .env outside public; never git or prompt secrets |
| S08 | Rate limits, token expiry/revoke, lockout/alerts, monitor failed logins and abuse |
| S09 | Production APP_DEBUG=false, no Boost/MCP, no production data to AI; use anonymized fixture |
| S10 | Network firewall, aaPanel/SSH via VPN/trusted IP, MariaDB bind local, only intended 443 publicly, TLS renewal |

Audit integrity: immutable app-level records are not proof against privileged DB administrator; use restricted separate DB credentials/backup and tamper-evident export where needed. Retention and privacy approval D17/D18 before real data. Digital signatures: see BAST module; do not advertise certified/legal equivalence without approved provider/legal review.
