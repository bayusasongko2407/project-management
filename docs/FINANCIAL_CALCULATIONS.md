# Perhitungan biaya — Actual Cost berbasis PO

Kebijakan final dan klarifikasi pengguna 14 Desember 2026: **Actual Cost berdasarkan PO; Finance tidak mendapat role dan posting Finance tidak diperlukan. Cost Control = Engineering Analyst.** [ADR-030](decisions/ADR-030-final-financial-and-operational-policy.md). Rancangan sebelumnya yang memindahkan commitment menjadi actual lewat posting GR/SA/invoice Finance dibatalkan.

## Perhitungan target

- B = RAB proyek disetujui untuk scope/tahun yang relevan; draf revisi tidak mengubah saldo resmi.
- A = nilai PO resmi yang memenuhi persetujuan dan versi aktif sesuai kebijakan aplikasi. Penerimaan, GR/SA, invoice dan pembayaran tidak menambah actual lagi atas nilai PO yang sama.
- Commitment yang hanya merepresentasikan PO yang sudah masuk A merupakan informasi yang overlap, bukan pengurang tambahan. **Available untuk cakupan PO = B − A**, tanpa mengurangi lagi nilai PO yang sama sebagai C. Ini menyelaraskan D10 dengan klarifikasi D04/D09 agar tidak double deduction.
- P = exposure kebutuhan SPP yang belum tercakup PO aktif atau dibatalkan. SPP tidak mengurangi available resmi. Peringatan dini dihitung dari A+P terhadap B tanpa menambahkan ulang nilai PO. Estimasi tidak lengkap ditandai unknown.
- D20 Non-PO tetap jalur khusus yang disahkan: batas configurable, pengajuan, bukti dan persetujuan Manager, tanpa role/posting Finance. Rincian pengakuan/rekonsiliasinya harus terpisah dan tidak menggandakan biaya yang sudah termasuk PO.
- Temuan kritis memblokir BAST dan posting actual yang relevan sampai NCR selesai sesuai D17. Scope blokir serta perlakuan nilai historis harus dirinci sebelum implementasi; jangan otomatis menghapus riwayat.

## Anggaran tahunan

Rollup RAB proyek disetujui dibatasi cap maksimal yang dapat diatur. Kalender 1 Januari–31 Desember, mata uang dasar IDR. Proyek lintas tahun wajib memecah alokasi RAB per tahun fiskal. Pisahkan cap dari total alokasi proyek; jangan menjumlahkan keduanya sebagai anggaran tambahan.

PO lintas tahun membebani tahun terbit PO. Klarifikasi actual berbasis PO menggantikan bagian accrual GR/SA/invoice pada tabel awal. Jangan membuat kalender posting Finance baru. Soft warning PO overbudget tidak otomatis menambah cap/RAB atau menghapus kebutuhan approval Manager.

## Nilai PO, pajak, kurs dan revisi

Beban net setelah diskon dan biaya tambahan sebelum PPN (DPP); PPN tidak dapat dikreditkan menjadi beban biaya. Simpan komponen pajak dan status kreditnya secara eksplisit. Kurs dikunci saat persetujuan PO. Half-Up: 0 desimal IDR, 2 desimal valas; presisi internal kuantitas/harga/kurs dan distribusi residu perlu desain serta pengujian desimal. Master Mata Uang mengatur pilihan dan simbol tampilan. Perubahan simbol tidak memengaruhi perhitungan, kurs yang terkunci, atau nilai historis. CSV keuangan tetap memakai kode mata uang dan angka desimal yang dapat diproses mesin.

Revisi naik wajib re-approval. Revisi/pembatalan membutuhkan histori, rekonsiliasi atomik dan perhitungan dari versi yang sah; perubahan nilai tidak boleh menggandakan nilai versi lama. Rincian delta untuk pembatalan sebagian harus diselaraskan dengan model PO-based, bukan memakai rancangan C-to-A Finance yang sudah dibatalkan.

## Contoh target cakupan PO (juta IDR)

| Kejadian | B | A berbasis PO | P | Available B−A |
| --- | ---: | ---: | ---: | ---: |
| RAB disetujui | 500 | 0 | 0 | 500 |
| SPP kebutuhan 200 | 500 | 0 | 200 | 500 |
| PO resmi 120 untuk bagian estimasi SPP 100 | 500 | 120 | 100 | 380 |
| Penerimaan sebagian atas PO tersebut | 500 | 120 | 100 | 380 |
| Invoice diterima atas PO yang sama | 500 | 120 | 100 | 380 |

Contoh menjelaskan model target, bukan klaim ledger baru sudah tersedia. GR/SA/invoice tidak menjadi sumber pengakuan kedua. PO dan kebutuhan SPP yang sama tidak dihitung dua kali.

## Integritas dan acceptance

Gunakan transaksi, row lock berurutan, versi sumber, idempotensi, ledger/history append-only, audit dan notifikasi setelah commit. Uji nilai PO satu kali, revisi/replay/rollback, overbudget, net/PPN/FX/Half-Up, cap serentak, pembatalan dan tahun PO. Tidak perlu membangun role Finance, posting Finance atau matching GR-invoice sebagai prasyarat actual. [Checklist penerapan](FINAL_DECISIONS_IMPLEMENTATION.md).

## Implementasi source cost1

Perhitungan target PO di atas tersedia melalui persetujuan biaya Manager dan ledger delta. Net dibulatkan per alokasi (IDR 0/valas 2 Half-Up), lalu dikonversi kurs versi approved ke IDR 0 Half-Up; jumlah resmi adalah penjumlahan alokasi setelah pembulatan. Fiscal year mengikuti tanggal terbit PO. Pembatalan sisa mempertahankan actual proporsional net received saat batal dan mereversal sisanya. Receipt/return tidak menjadi sumber actual tambahan. Rekap current mencantumkan P known/unknown, B−A dan rekonsiliasi snapshot; laporan historis as-of belum termasuk. [Rumus dan batas implementasi](decisions/ADR-034-po-cost-ledger-and-reconciliation.md).

## Atribusi nilai aset · asset2

Alokasi aset menggunakan nilai IDR ledger PO yang direkonsiliasi; jumlah lintas seluruh aset per sumber dibatasi nilai sumber itu. Alokasi/release/verifikasi tidak menghasilkan entri actual baru dan tidak mengubah B−A. Revisi/cancel PO dapat membuat alokasi lama melampaui actual; nilai aset dipertahankan dengan flag sampai dikoreksi dan diverifikasi ulang. Tidak otomatis menjumlahkan nilai aset asal ke modifikasi. [Rincian](decisions/ADR-035-asset-po-value-allocation.md).
