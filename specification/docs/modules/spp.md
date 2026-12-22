# M05 — SPP Management

PIC: Engineering Administrator.

SPP header: project, No. SPP, Tgl. SPP, Tanggal SPP Masuk ke Procurement (nullable until submitted), document attachment. Items: Kode Budget, Nama Barang, Keterangan, Jumlah Kebutuhan, Satuan, Tgl. Kebutuhan (onsite), optional estimate and WBS. Project/budget dropdown relational; qty positive; same project; no invalid date chronology unless external correction reason. No SPP approval in app. EA register, record external handoff; system notifies Analyst once. Edits after handoff via revision/evidence; prevent lowering requested qty below allocated active PO without resolving source PO first. Cancellation recorded with reason; SPP remains visible historical. Derived fulfillment waiting/partial/full per item; no sum quantities with unlike units. SPP estimated exposure only (D10). Dependencies: M04.

## Acceptance
AC10, AC11. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
