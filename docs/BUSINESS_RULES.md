# Business rules

> Legacy rules below describe source v0.1/handover1 unless explicitly reconciled with current decisions. D31–D41/ADR-041 and the current modules supersede conflicting Client Request, manual PO/Receipt and RAB semantics. Do not apply BR07/BR18 as target without the corrections below. (normatif untuk implementasi setelah keputusan disetujui)

Pembaruan kebijakan 14 Desember 2026: [ADR-030](decisions/ADR-030-final-financial-and-operational-policy.md) menggantikan baseline yang bertentangan: RAB rollup+cap; Manager menyetujui SPP/PO; Actual Cost berbasis PO tanpa role/posting Finance; Cost Control = Engineering Analyst; Non-PO diizinkan dengan guard. Teks lama di bawah merekam baseline/rancangan sebelumnya, bukan pengesahan alur baru. Implementasi fitur yang belum tersedia masih perlu diselesaikan; tidak perlu membuat role Finance.
| ID | Aturan |
|---|---|
| BR01 | Scope akses user berdasarkan role + project assignment/client ownership. |
| BR02 | Request approved tidak otomatis budget approved. |
| BR03 | Project leader aktif tunggal; perubahan assignment berhistori. |
| BR04 | WBS tree acyclic, parent satu proyek; task dependency acyclic; progress fisik terpisah biaya. |
| BR05 | Approved baseline immutable; perubahan via revision/version dan approval. |
| BR06 | Budget code line stabil dan project/tahun konsisten; transaksi refer line ID. |
| BR07 | Target terbaru: Admin SPP mencatat SPP aktual yang dibuat eksternal; Manager approval isi tetap D12. Handoff faktual terpisah. |
| BR08 | Follow-up append-only; data Procurement adalah informasi eksternal, bukan tindakan Procurement di aplikasi. |
| BR09 | PO resmi diinput Analyst; satu atau lebih SPP per PO, split qty didukung; no duplicate external document. |
| BR10 | PO posted aktif merupakan Actual Cost operasional. Receipt/invoice tidak menambah actual. |
| BR11 | Commitment yang sama dengan actual adalah metrik overlap; tidak mengurangi available dua kali. |
| BR12 | SPP estimated value hanya exposure (usulan D10); tidak mengurangi available resmi. |
| BR13 | Koreksi/revisi/batal PO menggunakan version dan delta/reversal, bukan overwrite ledger. |
| BR14 | Overbudget PO eksternal tetap dicatat dan flag; budget increase hanya revision approved. |
| BR15 | Annual rollup tidak menambah project budget/actual kedua kali. |
| BR16 | Semua transaksi finansial atomic, locking dan idempotent. |
| BR17 | Approval no self-approval, scope, version check dan audit. |
| BR18 | Client hanya OPE miliknya; tanpa Project/Budget/material/PO/UAT/Project BAST. Engineering berwenang dapat melihat/mengunggah BAST OPE; tanda tangan/penerimaan/persetujuan dan akses Client dikesampingkan. |
| BR19 | Aset hanya terkait proyek, nilai teknis berdasarkan alokasi PO eligible, bukan kapitalisasi GL. |
| BR20 | BAST hanya jika UAT lulus dan no critical defect; asset verification jika relevan. |
| BR21 | Signature/attachment terikat versi BAST; signed immutable; archive private. |
| BR22 | Handed Over bukan Closed; closing requires outstanding resolution. |
| BR23 | Tidak hard-delete record resmi; correction dan audit append-only. |
| BR24 | API dan web memakai service/rules sama; perubahan kontrak kompatibel atau versioned. |
| BR25 | Decimal exact, currency dan rounding policy terpusat; date-only tidak dikonversi timezone. |
| BR26 | Pengiriman tidak boleh melebihi qty aktif kecuali exception recorded; unit conversion explicit. |
| BR27 | Notifikasi tidak mengubah status bisnis; retry tidak membuat duplikasi. |
| BR28 | Internal expense non-PO tidak masuk actual sampai D20 ditetapkan. |
