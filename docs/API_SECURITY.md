# API authentication and authorization
- Fortify web session; same origin Sanctum stateful middleware, CSRF for cookie requests, secure HttpOnly session cookie, SameSite policy and trusted hosts/proxies. Disable public registration; admin invite/reset, rate limit, MFA required for admin/manager and signer step-up (usulan). Browser never stores bearer token in localStorage.
- Mobile login route verifies credentials, account active, MFA challenge if required, device label; issue expiring Sanctum token scoped to permitted abilities. Proposed expiry 30 days; reauth instead of custom refresh token initially; confirm company policy. Store token in OS keychain/keystore, show only once. Logout/revoke per device, revoke all on compromise/password reset/deactivation. Token ability intersects user role/policy/assignment; cookie tokenCan alone never authorization. No Procurement credentials.
- API tokens admin can list metadata/revoke, cannot view raw secret or impersonate. Integration account only after explicit decision; no shared admin token. HTTPS required LAN and WAN. Deny anonymous business endpoints.
- Apply row and field policies on lists, direct IDs, nested IDs, export, attachments, audit, dashboards. Check parent-child relationships; avoid IDOR/BOLA. For PO shared across projects, redact other allocations and totals. Query scope before paginate/count.
- Mass-assignment allowlist. Approval/state guards server-side; idempotency and optimistic version for mobile retries; DB transaction lock for finance. No password/token/signature secrets or sensitive payloads in logs. Rate limit, request size, upload MIME+magic check and antivirus/quarantine where available. Restrict docs/Swagger try-it and CORS. Tests for 401,403,404,409,422,429 plus role change and revoked token.

D22 revisi 22 Desember 2026: EA/Analyst memiliki akses fungsional Project/OPE lintas tim berdasarkan role/izin, Fixed Asset pada Project applicable, dan role internal membaca Project/OPE sesuai izin modul. Penugasan tim diperlukan untuk tanggung jawab Leader/Member. Cakupan Client tetap OPE sendiri. [Keputusan aktif](DECISIONS.md).

## Diagnosis penolakan pada trial lokal

Review/keputusan permintaan sendiri tetap ditolak dengan 403/FORBIDDEN untuk akun multi-peran. Exception bertipe RequestSelfReviewDenied memberikan pesan bisnis tetap tanpa field debug tambahan. Penolakan lain, 404, dan 500 tetap memakai pesan generik. Hanya saat APP_DEBUG aktif, environment local, dan flag manual trial aktif, metadata 403 terbatas dicatat pada log privat (request_id, actor_id, route name, reason). Tidak ada payload, header autentikasi, pesan exception mentah, atau trace yang dicatat atau diberikan melalui API.

## Persetujuan akses email saat pembuatan akun (D23)

POST /api/v1/users tetap dilindungi users.manage. Parameter opsional require_email_verification default true; nilai false berarti Administrator menyetujui akses email dan server menetapkan email_verified_at saat pembuatan. Audit create merekam boolean pilihan dan aktor. GET /api/v1/audit/system mengekspos hanya boolean yang disaring, null untuk event lain/historis. Respons create tetap ID saja; permission dan scope tidak berubah. ProfileUpdateRequest tetap tidak menerima pilihan ini maupun email_verified_at. Penggantian email mengosongkan timestamp dan mengharuskan verifikasi kembali. Ini persetujuan Administrator, bukan klaim bukti kepemilikan inbox atau email telah dikirim. [ADR-025](decisions/ADR-025-administrator-email-verification-choice.md)

## Isolasi penghitung rate limit

API bisnis memiliki kuota 60 request/menit per akun pada prefix engineering-api. Konfirmasi password, verifikasi email, dan perubahan password masing-masing memiliki kuota enam request/menit per akun dengan prefix terpisah. Verifikasi email dan kirim ulang tetap berbagi kuota khusus email. Upload dan token perangkat memakai prefix sebelumnya. Request API biasa tidak mengurangi jatah konfirmasi password; 429 yang sah tetap memiliki Retry-After. [ADR-026](decisions/ADR-026-rate-limit-isolation.md).

## Persetujuan email akun lama

PATCH /api/v1/users/{id}/email-approval membutuhkan users.manage, target berbeda dari aktor dan aktif, password Administrator, alasan, versi dan alamat email yang sama dengan data terkunci. Persetujuan menaikkan versi target dan mencabut sesi/token lama; role/aktif tidak diubah. Audit approve_email menyimpan aktor/alasan/versi dan metadata terfilter. Replay idempotensi tidak menggandakan perubahan, dan alamat email yang berubah sejak daftar dimuat ditolak meskipun versi profil tidak berubah. Akun tidak dapat menyetujui emailnya sendiri; perubahan email melalui profil tetap mengosongkan timestamp. [ADR-027](decisions/ADR-027-existing-account-email-approval.md).

## Workspace ux1 dan antrean tugas

Route web workspace aktif `/work/{module?}/{record?}` (termasuk tab yang didukung melalui query) memeriksa sesi terverifikasi, akun aktif, lingkungan local/testing, whitelist, permission dan scope sebelum merender shell. `/engineering` adalah route historis yang sudah dihapus. API tetap memeriksa scope secara independen. View departemen memerlukan settings.manage. Query pilihan record bukan bukti otorisasi.

`GET /my-tasks` memeriksa role serta permission: assigned hanya Member dengan assignment dan membership aktif; team/review hanya proyek yang sedang dipimpin Leader; review mengecualikan laporan sendiri. Union role Manager tidak memperluas query ini. Tidak ada biaya atau dokumen privat yang disisipkan melalui endpoint antrean.

Pencarian pengguna/proyek/permintaan memakai binding SQL dan escape wildcard literal, dikelompokkan setelah Access scope. Nama Leader/Client pada respons proyek hanya nama yang relevan dalam scope, tanpa email. WBS tree bersifat opt-in, maksimum 1.000 node proyek dan default API tetap flat. Semua operasi baru berupa pembacaan; tidak ada permission baru, migrasi atau pelemahan guard bisnis. [ADR-028](decisions/ADR-028-workspace-ux-structure.md).

## Persetujuan RAB dan plafon rab1

Manager harus aktif, memiliki role engineering_manager, budget.approve, budget.view dan projects.view untuk memutuskan RAB dalam scope. Permission yang diberikan pada Administrator tidak menjadi bypass role. Pengaju dan pembuat draf dilarang memutuskan RAB sendiri walaupun multi-role. Pending legacy tanpa creator terlacak tidak dapat diapprove; return/revise merekam creator sebelum pengajuan ulang. Hanya versi terakhir pending_approval, setelah rekomendasi Analyst, dapat diputuskan. DoA belum diaktifkan.

Snapshot dan riwayat memakai scope pembaca anggaran internal proyek; Client/Leader luar proyek ditolak. Hash diverifikasi dari JSON tersimpan; mismatch ditolak 503. Data lama tidak diberi approver/hash otomatis. Pengubahan cap hanya Manager annual_budget.manage, dengan versi/alasan dan audit append-only; history dibaca Manager/Analyst annual access.

Persetujuan/cap memakai funding-year mutex yang sama dan locking reads proyeksi alokasi, urutan ID tahun stabil serta transaksi/idempotensi existing. Readiness schema mencegah query fitur baru terhadap trial yang belum dimigrasikan; legacy reads tetap tersedia. Tidak mengaktifkan produksi atau menentukan basis actual yang masih bertentangan. [ADR-031](decisions/ADR-031-rab-approval-and-annual-cap.md).

## Mutex peserta DoA RAB

Preflight mutation mengidentifikasi pihak DoA sebelum transaksi guard, lalu mengunci akun peserta menurut ID terurut sebelum mutex aktor, proyek dan grant. Domain service memakai urutan yang sama; semua foreign key tetap dipertahankan. Password create/revoke diperiksa dari hash akun setelah lock. Keputusan memeriksa ulang identitas/proyek/role/security version, no-self dan periode saat akan ditulis; revoke-versus-decision diuji dua proses. Grant invalid tidak dialihkan diam-diam ke otoritas mandiri. Audit/history tetap party-scoped.

[Laporan dan bukti](DOA_RAB_IMPLEMENTATION.md).

## Ledger biaya PO cost1

Mutasi ledger memakai proyek terurut, versi finansial PO, guard idempotensi, aktor Manager/Analyst, scope bukti bersama dan no-self. Unggahan revisi/pembatalan mempunyai fingerprint multipart yang mencakup field semantik serta digest file; rollback memakai cleanup private-document existing. Ledger/status/snapshot/audit/notifikasi ditulis atomik. Deadlock Laravel nested atau driver 1205/1213 di-rollback oleh guard dan dikembalikan sebagai 409; tidak menyimpan replay sukses korban. Race dua akun dan FK notifikasi overbudget diuji. Costs summary/entries Leader difilter proyek sebelum agregasi; snapshot PO bersama tidak dikirim. [ADR-034](decisions/ADR-034-po-cost-ledger-and-reconciliation.md).

## Nilai aset asset2

assets.costs.view dibatasi role Manager/Analyst/Leader/Fixed Asset serta scope AssetAccess applicable. assets.allocate hanya Fixed Asset; verifikasi nilai memakai assets.verify dan pemeriksaan independensi seluruh penulis teknis/nilai. Scope proyek diterapkan sebelum count/search/history. Proyeksi sumber tidak mencakup bukti PO bersama, vendor atau proyek lain. Mutasi mengunci proyek/aset/sumber, memeriksa versi teknis/nilai/source_event_id dan basis_hash, serta memakai guard idempotensi/rollback 409 existing. Race dua proses dan negative IDOR diuji. [ADR-035](decisions/ADR-035-asset-po-value-allocation.md).
