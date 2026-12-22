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
