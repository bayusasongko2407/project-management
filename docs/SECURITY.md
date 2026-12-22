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


## Cloudflare Turnstile login

Rilis `2026.12.22-turnstile1` menyediakan widget Managed untuk login email/password dan permintaan tautan lupa password. Passkey dan 2FA tetap mengikuti mekanisme existing. Laravel memvalidasi token melalui Siteverify, mencocokkan hostname dan action, memeriksa penggunaan ulang, dan menolak permintaan ketika verifikasi gagal. Rate limiter login existing tetap berjalan.

Operator memasang key asli secara privat pada `.env` aktif. Gunakan hostname browser yang spesifik.

```dotenv
TURNSTILE_ENABLED=true
TURNSTILE_SITE_KEY=<site-key-cloudflare>
TURNSTILE_SECRET_KEY=<secret-key-cloudflare>
TURNSTILE_HOSTNAME=project.engiboard.web.id
```

Setelah key terpasang, jalankan `/www/server/php/83/bin/php artisan config:cache` pada root aplikasi, lalu uji login dan lupa password melalui origin HTTPS sebenarnya. Secret tidak diperlukan pada frontend. Jika perlu memulihkan akses karena konfigurasi tidak siap, operator dapat mengatur TURNSTILE_ENABLED=false dan memperbarui config cache. Default disabled sampai key asli dipasang dan aktivasi dilakukan.

Referensi: [Cloudflare Siteverify](https://developers.cloudflare.com/turnstile/get-started/server-side-validation/) dan [hostname management](https://developers.cloudflare.com/turnstile/additional-configuration/hostname-management/).


## BAST dan penutupan handover1

Client hanya membaca rilis sendiri, bukan draf internal. Persetujuan wajib akun aktif/role pihak yang ditunjuk/password saat ini/hash/versi/consent, evidence audit disimpan privat. PDF unggahan dipindai dan diverifikasi petugas selain pengunggah; bukan validasi sertifikat otomatis. Arsip tidak mempunyai API delete, hash diperiksa sebelum persetujuan/arsip/download/penutupan. Pure Member hanya mendapat bukti/kewajiban sendiri. Penutupan memerlukan Manager bukan pengaju dan seluruh pengecualian terbukti; pascapenutupan hanya tindak lanjut yang disetujui. Retensi aplikasi belum menjamin WORM/offsite backup. [ADR-036](decisions/ADR-036-final-bast-and-closeout.md).
