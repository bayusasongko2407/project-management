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
