# Riwayat kebijakan sebelum pengesahan pengguna

Snapshot sebelum keputusan final 14 Desember 2026. Hanya riwayat; bukan instruksi aktif. Keputusan terbaru mengikuti DECISIONS.md dan ADR-030.

## docs/DECISIONS.md

# Decision register
CONFIRMED = dari pengguna; USULAN = baseline desain untuk ditinjau; TERBUKA = perlu keputusan sebelum fitur terdampak diaktifkan produksi. Semua keputusan baru dicatat di sini/ADR, bukan tersembunyi dalam kode.

| ID | Status | Keputusan |
|---|---|---|
| D01 | CONFIRMED | Greenfield, Bahasa Indonesia, single company, aaPanel + MariaDB, akses LAN dan internet. |
| D02 | CONFIRMED | Delapan role sesuai matrix; Procurement tidak memiliki akun, role atau token. |
| D03 | CONFIRMED | Engineering Administrator mencatat SPP (tidak ada approval SPP dalam aplikasi); Analyst follow-up ke Procurement dan input PO. |
| D04 | CONFIRMED | Actual Cost berdasarkan PO. Bukan pengakuan akuntansi GL, invoice, penerimaan atau pembayaran. |
| D05 | CONFIRMED | Anggaran tahunan Engineering dan per proyek; annual dapat merupakan kumpulan project budget. |
| D06 | CONFIRMED | BAST mendukung pilihan tanda tangan dalam aplikasi atau upload dokumen bertanda tangan. |
| D07 | CONFIRMED | Fixed asset hanya aset yang berkaitan dengan proyek. |
| D08 | CONFIRMED | WorkDo referensi visual saja, compatibility-first dan API-first; output sesi ini dokumentasi saja. |
| D09 | USULAN | Actual Cost = PO resmi aktif yang sudah divalidasi dan diposting ke sistem Engineering. Draft tidak dihitung. Commitment resmi berbasis PO merupakan metrik overlap, bukan pengurang tambahan. |
| D10 | USULAN | SPP tanpa reservation resmi; estimasi outstanding SPP hanya exposure/forecast, tidak mengurangi available resmi. |
| D11 | USULAN | Annual mode rollup atau capped; hanya salah satu per tahun. Fiscal year kalender, IDR, annual allocation berbasis tahun pendanaan eksplisit per budget line. |
| D12 | USULAN | EA verifikasi request; Manager approval dan assignment; Leader RAB; Analyst review; Manager approve; Member receiving, Leader verifikasi; EA draft BAST, Leader review, Manager release, Client acceptance. |
| D13 | USULAN | PO yang sudah terbit tetap dapat dicatat saat overbudget (fakta eksternal), dengan alert & exception reconciliation, bukan otomatis menambah anggaran. |
| D14 | USULAN | In-app signature sebagai bukti penerimaan elektronik internal, bukan klaim tanda tangan elektronik tersertifikasi; pilih penyedia PSrE jika dibutuhkan. |
| D15 | TERBUKA | Limit approval, otorisasi di atas Manager, SOP self-approval, pejabat penandatangan dan delegasi. Jangan aktifkan approval produksi sampai dikonfirmasi. |
| D16 | TERBUKA | Basis PO yang membebani budget (net/gross pajak, diskon, biaya tambahan, kurs, rounding), kebijakan PO revision/cancellation dan cross-year. Dev gunakan contoh eksplisit; produksi wajib disetujui. |
| D17 | TERBUKA | Legal/SOP penerimaan elektronik, masa simpan, jenis tanda tangan, BAST parsial/bersyarat. Default usulan: hanya full handover tanpa defect kritis. |
| D18 | TERBUKA | OS, web server aktual, PHP extensions, domain, SMTP, backup offsite, RPO/RTO, volume pengguna, SLA Procurement, otorisasi perusahaan untuk data di Home Server. |
| D19 | USULAN | Laravel 13 candidate dengan PHP existing; exact dependency set ditentukan lewat resolver dan test, bukan versi terbaru otomatis. |
| D20 | TERBUKA | Direct expense non-PO: catat referensi bila diperlukan, jangan masuk Actual Cost tanpa keputusan kebijakan baru. |
| D21 | USULAN | Hanya satu project aktif per request untuk v1; multi-project dan request internal di luar scope awal. Project Leader tunggal aktif, bisa menangani banyak proyek. |
| D22 | USULAN | Internal client per request/project assignment; shared department access eksplisit, bukan otomatis semua pengguna departemen. |
| D23 | CONFIRMED | Administrator memilih kewajiban verifikasi email saat membuat akun. Default wajib; jika dilepas, Administrator menyetujui akses email agar akun baru langsung dapat digunakan sesuai role/MFA, dan pilihan dicatat dalam audit. Akun lama dapat disetujui secara individual oleh Administrator dengan konfirmasi password dan alasan. Tidak ada persetujuan massal otomatis. Lihat [ADR-025](../ADR-025-administrator-email-verification-choice.md) dan [ADR-027](../ADR-027-existing-account-email-approval.md). |

Jika D15–D18/D20 belum tuntas, development dapat menggunakan fixture berlabel dan konfigurasi non-production; jangan menganggap usulan sebagai SOP final.

Struktur workspace UI/UX yang disetujui pengguna diterapkan secara teknis melalui [ADR-028](../ADR-028-workspace-ux-structure.md). Ini tidak mengubah status D09–D22 atau memberikan persetujuan finansial/BAST produksi.

Pengguna memilih mempertahankan database trial dan memakai instance terpisah bernama engineering_test untuk acceptance otomatis; lihat [ADR-029](../ADR-029-isolated-mariadb-acceptance.md). Ini keputusan isolasi pengujian, bukan perubahan SOP bisnis.


## docs/FINANCIAL_CALCULATIONS.md

# Financial calculations — PO basis
Status: basis PO dikonfirmasi; detail kebijakan D09–D16 masih usulan/terbuka. Ini cost control engineering, bukan accrual accounting. UI tampilkan label **Realisasi Biaya (berdasarkan PO)** dengan tooltip.

## Definisi dan formula
- Original budget = baseline approved pertama; current = original + sum approved net revisions. Draft revisions tidak mengubah saldo. Budget transfers net zero pada scope yang sama.
- PO amount = qty × unit_price − discount + eligible tax + allocated charges (basis pajak/kurs D16). Simpan currency, FX snapshot, tax/discount komponen, base_amount IDR; jangan hitung dari nilai format UI. Alokasikan charge secara deterministik, residu rounding ke baris terakhir berdasarkan urutan stabil.
- Actual = sum ledger posted PO deltas untuk scope budget line/tahun. New PO +value; revision delta = new − old; cancellation = −eligible remaining value sesuai dokumen resmi. Tidak menghapus nilai historis. Cutoff berdasarkan effective date dan histori posting; laporan as-of harus bisa direproduksi.
- Formal commitment = nilai PO aktif yang sama dengan actual dalam model ini. Outstanding fulfillment = nilai/qty barang/jasa PO belum diterima (operational metric, bukan pengurang available). Jangan menjumlahkan actual + commitment untuk budget utilization. Modul Budget Commitment adalah view/rekonsiliasi PO, bukan ledger kedua.
- Available = current budget − actual. Utilization = actual/current ×100; current=0 → null/N/A, flag jika actual>0. Negative available tetap terlihat.
- Outstanding SPP estimate = sum(max(0, requested_qty − cancelled_qty − allocated_active_PO_qty) × estimate_unit_cost) per item jika estimasi tersedia. Missing estimate → unknown flag (jangan default 0 sebagai lengkap). Tidak mengurangi available (D10).
- Exposure = actual + outstanding SPP estimate (jika lengkap), forecast available = current − exposure. EAC = actual + ETC incremental yang belum termasuk PO; ETC dapat mencakup SPP outstanding, bukan menambahkan keduanya lagi. Variance = current − EAC; price variance = PO comparable amount − baseline unit price × qty setara (basis pajak dan kurs konsisten).
- PO actual tidak berubah oleh receipt, invoice, payment, asset allocation, BAST atau export. Direct expenses hanya referensi non-PO (D20); jangan diam-diam masuk ledger.

## Annual vs project budget
D11: satu fiscal period (usulan 1 Jan–31 Des) memiliki satu mode immutable setelah posting: `rollup` atau `capped`. Fiscal year ditentukan dari sumber pendanaan budget line, bukan otomatis tanggal PO. Project dapat multi-year dengan line terpisah per tahun. Revision lintas tahun butuh approved transfer/rollover; jangan otomatis pindah.
- Rollup: annual current = sum approved current project budget lines dalam tahun. Annual actual = sum unique PO ledger lines tahun itu; available = current − actual. Tidak ada plafon independen.
- Capped: annual ceiling = approved annual baseline + approved net revision; project allocated = sum approved project budget lines tahun itu; unallocated = ceiling − allocated. Project approval/revision tidak boleh melebihi ceiling kecuali approved ceiling revision. Annual actual = sum unique ledger; annual available = ceiling − actual; project remaining aggregate = allocated − actual. Identity: annual available = unallocated + project remaining. Jangan menggabungkan ceiling dan project allocation sebagai satu total.
- Kode budget display bukan PK; unique per project/fiscal period/code, ID immutable. Budget line tidak dihapus saat histori ada. Capped mode lock fiscal period sebelum budget/project lines; sorted IDs untuk lock berikutnya.

## Contoh uji (juta IDR, asumsi net tanpa pajak)
| Case | Current | Actual | Available | SPP outstanding estimate |
|---|---:|---:|---:|---:|
| Baseline | 500 | 0 | 500 | 0 |
| SPP 200 | 500 | 0 | 500 | 200 |
| PO 120 untuk item estimasi 100 | 500 | 120 | 380 | 100 |
| Receipt separuh | 500 | 120 | 380 | 100 |
| PO revision menjadi 130 | 500 | 130 | 370 | 100 |
| Cancel seluruh PO (belum diterima) | 500 | 0 | 500 | 200 (jika demand tetap aktif) |
| PO 550 resmi | 500 | 550 | -50 | sesuai alokasi |
Annual capped 1000, project allocation 700+200, actual 300+50 → unallocated 100; annual available 650; project remaining 550. Rollup annual budget 900, available 550. Tidak menjumlahkan 1000+900.

## Posting dan concurrency
Form Request validate format; service resolve source PO + authorization; DB transaction lock fiscal period (jika relevan), budget line(s) sorted, SPP item(s) sorted, PO aggregate; recheck source version and totals; write immutable revision, allocation, ledger delta, audit, idempotency record; commit; dispatch notification after commit. Deadlock retry terbatas dan idempotent. Unique external PO key dan event key; idempotency key per actor/operation dengan hash request, replay exact response, mismatch 409. Real PO overbudget harus bisa dicatat dengan alert, exception reason dan Manager acknowledgment (bukan approval pembelian). Revisi/cancel harus mencatat bukti, tidak membalik portion yang sudah diterima tanpa resolusi resmi; D16 menentukan kebijakan final.

## Precision
Usulan DB: money DECIMAL(20,2), unit_price/qty DECIMAL(20,4), FX DECIMAL(20,8), progress DECIMAL(7,4). PHP decimal via BCMath/Brick Math yang lolos dependency gate, JSON string decimal, browser display only. Rounding policy D16; fixture dev HALF_UP 2 digit IDR, no tax/currency assumptions in production. Validate overflow dan zero qty, negative hanya untuk delta/reversal. Reconcile ledger vs latest PO version, dan annual vs project aggregate setiap release dan scheduled check.


## docs/APPROVAL_WORKFLOW.md

# Approval dan state transition
State machines domain terpisah. Nama code Inggris stabil, label UI Indonesia. Setiap command server memeriksa state awal, role, scope, version, prerequisites dan reason; gagal 409/422/403 sesuai API. Approval history append-only dengan actor, decision, object version, timestamp, comment. D15 menentukan limit/final approver; jangan self-approve walau multiple role.

| Entity | Transition | Actor / guard |
|---|---|---|
| Request | draft → submitted | Client pemilik, fields lengkap |
| Request | submitted → verified / revision_required | EA; kelengkapan saja |
| Request | verified → approved / on_hold / rejected / revision_required | Manager; reason untuk non-approve; survey awal opsional |
| Request | revision_required → submitted | Client, versi baru |
| Request | on_hold → verified | Manager dengan alasan |
| Project | initiated → survey → planning | Leader assigned; survey/scope recorded |
| Project | planning → ready_to_execute | approved budget + confirmed scope/plan |
| Project | ready_to_execute → in_progress | Leader |
| Project | in_progress ↔ on_hold | Manager decision, Leader request |
| Project | in_progress → testing → ready_for_handover | Leader, physical completion + UAT passed + critical defects resolved |
| Project | ready_for_handover → handed_over | system setelah signed BAST archived/verified |
| Project | handed_over → closing → closed | Leader submit, support reviews, Manager approve; unresolved PO/SPP exceptions resolved/disposed |
| Project | closed → closing | Manager authorized reopen, reason and audit; no direct data overwrite |
| Budget | draft → under_review → pending_approval | Leader submit; Analyst review recommendation |
| Budget | under_review/pending_approval → revision_required | Analyst/Manager return reason; new version |
| Budget | pending_approval → approved/rejected | Manager, limit and scope; lock version; no self approve |
| SPP | draft → registered → submitted_to_procurement | EA, no internal approval; dates and document refs |
| SPP | registered/submitted → revised/cancelled | EA, external evidence and reconcile PO allocations; revised new version |
| SPP fulfillment | waiting → partial → full | system derived from active allocation; cancellation can reopen outstanding |
| PO | draft → posted → revised/cancelled | Analyst records official PO, validate and post atomic; versioned correction; no procurement approval |
| Delivery | waiting → partial_received → fully_received | derived from verified receipts; return revises balance |
| Task | todo → in_progress → pending_review → completed | Member submit; Leader verify; return to in_progress with reason |
| UAT | draft → submitted → passed/failed | Leader submit, Client authorized acceptance; failed creates punch list |
| Asset | identified → verified → registered/handed_over | FA, source project; N/A via reason |
| BAST | draft → leader_verified → release_approved → pending_client_acceptance | EA draft, Leader verify, Manager release; exact immutable document version |
| BAST | pending_client_acceptance → accepted / revision_required / rejected | Client; acceptance not signature |
| BAST | accepted → signing / upload_pending → signed → archived | selected method, required signer(s)/verified signed PDF; EA archive; system handover |
| BAST | revision_required → draft | EA creates new version; prior consent invalid, reapproval |

Cancel/reject terminal unless authorized explicit reopen/new version. Workflow status not overwritten via PATCH. BAST conditional/partial not enabled unless D17 approved. Approval routing config version snapshot and delegation time-bound, no silent routing changes. Project health (late/at risk/overbudget) derived independent of lifecycle.

Annual capped budget: draft → review → pending approval → approved, with distinct proposer and approver. If only one authorized Manager exists, production approval remains blocked until D15 defines an independent approver; no self-approval workaround. Project change/revision and approval use the same versioned workflow; change scope requires Client reconfirmation where deliverables change.
