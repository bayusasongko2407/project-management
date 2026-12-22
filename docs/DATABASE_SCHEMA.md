# Logical database schema (design, not SQL migration)

## Target D31–D40 / ADR-041 (desain, belum migration)

OPE dan Project mempunyai agregat, approval, nomor, planning, BAST dan histori independen. Tidak ada `projects.request_id`, unique request_id, FK OPE–Project, konversi atau parent-child pada target. Komponen teknis dapat digunakan bersama; data bisnis dan scope tidak digabung.

| Agregat/tabel usulan | Field/invariant target | Acuan |
|---|---|---|
| plants → divisions → departments | parent aktif; default SJA-I → Operational → Engineering; snapshot organisasi tidak ditulis ulang | D37; [Identity](modules/identity.md) |
| ope_headers / ope_items | requester, snapshot organisasi, nomor sementara/resmi, approval_state, work_state, PIC, versi; tanpa ruang lingkup form request | D31/D33; [OPE](modules/ope.md) |
| projects | organisasi Engineering, Budget Year, Leader, Area, Location, approval_state, work_state, versi; nomor sementara/resmi unik independen | D32/D34; [Project](modules/client-request-project.md) |
| ope_histories / project_histories | keputusan dan assignment terpisah; alasan/aktor/versi; no-self-approval termasuk multi-role | D15/D33/D34 |
| ope_plans / project_plans | record WBS/task/milestone terpisah scope; batch atomik; akar 100%, child lokal 100%, bobot efektif perkalian jalur; draft incomplete, baseline tervalidasi | D26/D36; [WBS](modules/wbs-tasks.md) |
| budget_allocations / allocation_versions | pagu resmi Project/Tahun, snapshot approved, cap/rollup; tidak berasal dari jumlah estimasi material | D32/D38; [Budget](modules/budget.md) |
| material_rabs / rab_versions / rab_items | satu RAB per Project/Tahun; harga nullable (kosong bukan nol); versi aktif dan usulan terpisah | D38 |
| spp_records / spp_item_links / process_snapshots | nomor/tanggal/qty fakta eksternal; item RAB multi-SPP parsial; revisi tidak menimpa SPP lama | D12/D38; [SPP](modules/spp.md) |
| ope_bast / ope_bast_files / ope_bast_history | nomor/history OPE sendiri; hanya lihat/unggah Engineering berwenang, tanpa aksi sign/accept/approve atau akses Client | D40 |
| project_bast / project_bast_history | pihak Client eksternal sesuai D24; ditangani Engineering, tanpa akun/grant Client Project; bukan record BAST OPE | D24/D31/D40 |
| numbering_config_versions / number_issues | versi konfigurasi dan snapshot saat terbit; sequence unik konkuren; nomor batal tidak dipakai ulang | D35; [rancangan detail](design/AUDIT_DESIGN_BACKLOG.md) |
| integration_history / PO / receipt / cost ledger | integrasi Deferred/Disabled, tanpa manual fallback; actual dari PO berwenang sesuai approval/versi, data belum sync bukan nol | D09/D39 |

Nama tabel di atas adalah usulan logis, bukan kontrak schema/API final. Detail revisi dan gate ada di [backlog desain](design/AUDIT_DESIGN_BACKLOG.md). Client hanya OPE miliknya; `project_clients`, `client_confirmed_at/by`, `bast_acceptances.client_id` di inventaris lama di bawah bukan grant/struktur target. Tanggapan UAT/BAST pihak eksternal dicatat Engineering; mekanisme finalnya perlu desain tersendiri tanpa membuka akses Client.

## Inventaris desain/source legacy (dipertahankan untuk keterlacakan)

Tabel berikut mencampur desain baseline awal dengan catatan implementasi bertanggal; bukan hasil introspeksi database dan bukan target terbaru. Nama logis dapat berbeda dari migration source (`engineering_*`). Coupling Request–Project, sharing Client, scope confirmation, priced RAB sebagai Budget dan manual PO/Receipt di sini harus direvisi sesuai tabel target, bukan diterapkan sebagai migration baru.
MariaDB 10.11 + InnoDB; bigint unsigned PK internal, API string ID; FK type identical, timestamps UTC, date-only DATE, utf8mb4. `created_by`, `created_at`, `updated_at` on mutable records; `version` optimistic lock on aggregate; audit actor and reason for state changes. Money DECIMAL(20,2); qty/price DECIMAL(20,4); rates DECIMAL(20,8). No cascade deletion of approved/posted/signed history. Soft delete only allowed drafts or master records where history preserved.

| Table | Important fields / FK | Keys, constraints |
|---|---|---|
| users | id, name, email, department_id, active, password_hash (Laravel password), verified_at | unique email; no shared account |
| departments | code, name, active | unique code |
| roles, permissions, model_has_roles, model_has_permissions, role_has_permissions | Spatie standard | follow package migrations; web guard unified |
| personal_access_tokens | Sanctum standard | hashed token, abilities, expiry |
| client_requests | requester_id, department_id, code, title, background, current_condition, expected_condition, scope, location, priority, required_date, status, version | unique code; index requester/status/date |
| projects | request_id, code, name, department_id, leader_id, category, capex_class, location, planned_start, target_end, status, version | unique request_id (D21), code; index leader/status |
| project_members | project_id, user_id, assignment_type, active_from, active_to | index project/user; one active assignment per type enforced service |
| project_clients | project_id, user_id, scope | unique project/user; explicit sharing |
| survey_records | project_id, version, observations, feasibility, scope, acceptance_criteria, client_confirmed_at/by | unique project/version |
| wbs_nodes | project_id, parent_id, code, title, weight, status | unique project/code; parent same project, no cycle |
| tasks | project_id, wbs_id, assignee_id, title, start_date, due_date, weight, progress, status, version | index assignee/status/due; progress 0..100 |
| task_dependencies | predecessor_id, successor_id, type | unique pair; no cycles, same project |
| task_progress_logs | task_id, actor_id, progress, notes, work_date | append-only |
| milestones | project_id, wbs_id, title, planned_date, actual_date, status | index project/date |
| fiscal_periods | fiscal_year, start_date, end_date, mode, status, version | unique year, no overlap; mode immutable after posting |
| annual_budget_versions | fiscal_period_id, version, amount, status, approved_at/by | unique period/version; capped only |
| project_budget_versions | project_id, version, status, submitted_at, approved_at | unique project/version |
| budget_lines | project_id, fiscal_period_id, wbs_id, code, category_id, active | unique project/period/code, stable ID |
| budget_version_lines | budget_version_id, budget_line_id, qty, unit_price, total, description | unique version/line; immutable approved snapshot |
| budget_revision_lines | revision_id/version_id, budget_line_id, previous_amount, delta, new_amount, reason | reconcile to version snapshot; no double sum |
| spp_headers | project_id, spp_number, spp_date, procurement_received_date nullable, status, version | unique normalized number within issuer scope D16; index received/status |
| spp_items | spp_id, budget_line_id, wbs_id nullable, line_no, item_name, description, requested_qty, cancelled_qty, unit_id, onsite_required_date, estimate_unit_price nullable | unique spp/line; qty>0; budget same project |
| spp_revisions | spp_id, version, reason, snapshot, evidence_file_id | unique spp/version |
| procurement_follow_ups | spp_id, spp_item_id nullable, analyst_id, contact_name, method, follow_up_at, external_status, result, issue, expected_po_date, next_follow_up_date | append-only; index next date/spp |
| vendors, units, cost_categories, asset_categories | code, name, active | unique code |
| po_headers | external_po_number, vendor_id, issued_date, currency, status, current_version, version | unique normalized external identity (issuer/number policy); index date/status |
| po_versions | po_id, version, official_date, source_file_id, reason, posted_at, actor_id | unique po/version, immutable |
| po_items | po_version_id, external_line_key, item_name, unit_id, qty, unit_price, discount, tax, extra_cost, currency_amount, fx_rate, base_amount | unique version/external_line_key |
| spp_po_allocations | po_item_id, spp_item_id, budget_line_id, qty, allocated_base_amount | unique po_item/spp_item/budget_line; sums match PO amount/qty; only current active version for fulfillment |
| cost_ledger | budget_line_id, po_id, po_version_id, allocation_key, delta_amount, event_type, effective_date, posted_at, event_key, actor_id | unique event_key; immutable; index budget/effective_date |
| material_receipts | po_id, receipt_no, received_date, receiver_id, verified_by, status, version | unique receipt identity; index po/date |
| receipt_items | receipt_id, stable PO line reference, allocation ref, qty, condition, accepted_qty, returned_qty | qty constraints, preserve revision links |
| expense_references | project_id, budget_line_id nullable, po_id nullable, reference_no, amount, category, notes | non-PO excluded from actual until policy D20 |
| assets | source_project_id, asset_code, name, category_id, location, serial, model, ready_for_use_date, status, department_id | unique asset_code; index project/status |
| asset_cost_allocations | asset_id, budget_line_id, stable PO allocation reference, eligible_amount, reason, version | no over-allocation vs eligible cost; correction versioned |
| testing_records | project_id, type, version, criteria, results, status, verified_by | unique project/type/version as appropriate |
| punch_lists | project_id, testing_record_id, severity, description, assignee_id, due_date, status, verified_by | index project/status |
| bast_documents | project_id, number, current_version, status, method | unique number; one active full handover (D17) |
| bast_versions | bast_id, version, snapshot, unsigned_file_id, canonical_hash, released_by, released_at | unique bast/version; immutable after release |
| bast_acceptances | bast_version_id, client_id, decision, reason, timestamp | version-bound append-only |
| bast_signatures | bast_version_id, signer_id, signer_role, consent_version, signed_at, document_hash, evidence_ref | unique version/signer/designation; never store plaintext password |
| bast_signed_files | bast_version_id, file_id, sha256, mode, verified_by, verified_at | exact signed file hash; immutable |
| approvals | subject_type, subject_id, subject_version, workflow_version, status, assigned_approver_id | index subject/version/status; controlled polymorphic type |
| approval_histories | approval_id, actor_id, action, reason, timestamp | append-only |
| files | storage_key, original_name, mime, size, sha256, scan_status, owner_id | unique storage key; private |
| file_links | file_id, subject_type, subject_id, visibility | validate allowed polymorphic domain and scope |
| audit_logs | actor_id, action, subject_type/id/version, redacted before/after, request_id, created_at | append-only; index subject/date, actor/date |
| idempotency_keys | actor_id, operation, key, request_hash, response_ref, expires_at | unique actor/operation/key; atomic |
| notifications | Laravel standard + domain dedupe key | unique recipient/event; user scope |
| jobs, failed_jobs, sessions, cache | Laravel standard | cleanup retention per policy |

## Cardinality / invariants legacy (superseded pada target)
Request 1→1 project v1; project 1→N WBS/budget lines/SPP/tasks/assets/BAST versions. Fiscal period 1→N budget lines. SPP item N↔N PO item via allocations; allocation points to one budget line. A PO can span multiple projects; derive scope per allocation, never assume entire PO is visible to all project users. Parent PO header shared fields only if policy permits; total values may leak other projects, return scoped totals. Stable external line identity required across PO revisions for receiving/assets. Ledger is signed delta per allocation, not another full PO snapshot sum.

## Index and constraints baseline (validasi ulang saat implementasi target)
Add composite indexes `(project_id,status)`, `(fiscal_period_id,project_id)`, `(budget_line_id,effective_date)`, `(spp_id,line_no)`, `(spp_item_id,po_item_id)`, `(next_follow_up_date,spp_id)`, `(assignee_id,status,due_date)`; verify EXPLAIN on staging. Cross-row constraints (annual cap, allocation, cycle) require transaction/service locks; use CHECK constraints supported by actual MariaDB and feature tests. No polymorphic unvalidated writes. Avoid storing computed balance as authority; projections can rebuild from source.

## Tambahan implementasi asset2

Migration `2026_12_14_210000_create_engineering_asset_cost_allocations` menambah:

- engineering_assets.cost_version: versi alokasi terpisah dari version/status teknis.
- engineering_asset_cost_allocations: current amount_idr DECIMAL(24,0), FK aset dan alokasi PO, UNIQUE pasangan aset/sumber; batas lintas aset dijaga transaksi proyek.
- engineering_asset_cost_events: cost_version unik per aset, aktor/alasan, before/after snapshot serta hash after/timestamp.
- engineering_asset_cost_verifications: versi teknis/nilai, aktor/proof aset, basis snapshot/hash dan timestamp; UNIQUE aset/cost_version/basis_hash.
- engineering_asset_cost_source_events: FK aset/PO cost event, aktor, cost_version/status, snapshot/hash/timestamp; UNIQUE aset/PO event untuk hook idempoten.

Semua FK restrict-on-delete; tidak mengubah ledger actual atau menanam nilai/verifikasi lama. Current rows alokasi dapat diganti atomik, sedangkan riwayat append-only melalui API. Tabel baru belum diterapkan pada trial. [ADR-035](decisions/ADR-035-asset-po-value-allocation.md).

## handover1 · 15 Desember 2026

Dua migration source menambah delapan tabel: engineering_bast_releases, engineering_bast_signatures, engineering_bast_final_events, engineering_bast_archives, engineering_project_closeouts, engineering_closeout_obligations, engineering_closeout_events dan engineering_closeout_followups. Foreign key restrict, unique release/draft/party/versi dan index scope/antrean mempertahankan bukti historis. Tidak ada backfill persetujuan/arsip palsu.

Lock proyek menyerialkan rilis, arsip, penutupan serta mutasi biaya/aset/temuan yang terkait. Guard idempotensi existing mencakup fingerprint file dan field upload baru. Manager≠Leader pengaju dan pemeriksaan basis/hash berlangsung dalam transaksi. Shared trial tidak dimigrasikan; runner acceptance memakai instance MariaDB privat. [ADR-036](decisions/ADR-036-final-bast-and-closeout.md).
