# Workflow Client Request → BAST → closing
Setiap row menunjukkan handoff; keputusan approval/rejection mengikuti state machine, bukan edit status bebas. Semua tahap dapat paralel sesuai dependensi; pengadaan/fixed asset dapat N/A.

| Tahap | Pelaksana | Hasil dan handoff |
|---|---|---|
| 1 | Client | Buat request, kondisi saat ini/harapan, lokasi, target, lampiran → submit ke EA |
| 2 | Engineering Administrator (EA) | Verifikasi kelengkapan; return ke Client atau forward ke Manager |
| 3 | Manager | Approve/reject/hold atau survey awal; assign Leader setelah approve; bukan approval budget |
| 4 | EA + Manager | Registrasi project dari request, code unik dan assignment; tidak input ulang |
| 5 | Leader + Member | Survey, risiko, feasibility; Client konfirmasi scope dan acceptance criteria; Manager putuskan alternatif jika infeasible |
| 6 | Leader | WBS, schedule, milestones, RAB per kode/tahun, target, kebutuhan material; submit |
| 7 | Analyst → Manager | Review cost & annual availability; approve baseline/revision atau return; budget lock |
| 8 | Leader → EA | Kebutuhan barang/jasa; EA catat SPP resmi, tanggal masuk Procurement; TANPA SPP approval |
| 9 | Analyst ↔ Procurement eksternal | Follow-up log, estimasi PO, kendala; input PO resmi dan alokasi item SPP; sistem post actual & alerts |
| 10 | Analyst + Member + Leader + EA | Delivery follow-up; Member catat receipt, Leader verifikasi, EA dokumen; tidak menambah actual |
| 11 | Leader + Member | Eksekusi, task progress, milestone, issue; Analyst cost monitoring; Manager eskalasi; revision scope/budget jika perlu |
| 12 | Leader + Member + Client | Testing/commissioning, UAT, punch list; defect kritis kembali diperbaiki; lulus → handover |
| 13 | Fixed Asset | Jika relevan verifikasi aset baru/modifikasi, tag, lokasi, ready-for-use, cost allocation; N/A jika tidak |
| 14 | Leader → EA | Ajukan handover; EA draft BAST dan dokumen, Leader verifikasi versi, Manager approve release |
| 15 | Client + perwakilan Engineering | Review, accept/return/reject; pilih in-app sign atau upload signed PDF; EA archive → Handed Over |
| 16 | Leader + EA + Analyst + FA → Manager | Rekonsiliasi PO/SPP, dokumen, asset; Manager approve closing → Closed. BAST tidak otomatis Closed. |

## Alur per role
- Administrator: konfigurasi master, akun, role, permission, API devices, SLA, penomoran, audit; tidak terlibat approval bisnis.
- Manager: review request → assign → budget approval → monitor/escalate → change approval → approve release BAST → closing.
- Leader: assignment → survey/scope → WBS/RAB → kebutuhan SPP → task & progress → receipt verification → testing → handover → verify BAST → closing request.
- Member: assignment → survey/desain → material needs → receipt & task progress → testing/punch list → bukti penyelesaian.
- EA: verifikasi request → registrasi project → SPP + tanggal masuk → dokumen receiving → draft BAST → archive signed → administrasi closing.
- FA: asset impact → monitor proyek terkait → identifikasi/tag/spec → alokasi biaya → verifikasi BAST jika terkait → asset register.
- Analyst: RAB review → antrean SPP → follow-up Procurement → record/validate PO → delivery follow-up → actual/forecast → final reconciliation.
- Client: request → revisi bila perlu → scope confirmation → monitor progress terpublikasi → UAT → acceptance/revision → sign/receive BAST.

## Exception
Reject/return selalu alasan; versi baru untuk perubahan material. SPP tanpa PO bisa cancelled resmi; PO issued yang overbudget dicatat sebagai fakta dengan flag, bukan izin pembelian. Partial PO/receiving dipertahankan per item. Reopen proyek Closed membutuhkan keputusan khusus, audit dan rekonsiliasi. BAST signed immutable; amend via versi/supersession resmi. Tidak ada approval internal Procurement.
