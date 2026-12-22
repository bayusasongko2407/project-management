# ADR-038 · Konvensi Budget Code anggaran

15 Desember 2026. Status: pemetaan bisnis dipakai pada source penomoran. Validasi istilah tertentu masih terbuka.

## Pemetaan

| Jenis | Kode dasar | SJA 1 / unit 1 | SJA 2 / unit 2 | SJA 5 / unit 4 |
|---|---|---|---|---|
| Biaya | B | B1ENG | – | – |
| Investasi Bangunan | BP | BP1 | BP2 | BP4 |
| Investasi Instalasi | INS | INS1 | INS2 | INS4 |
| Investasi Mesin | ME | ME1 | ME2 | ME4 |
| Investasi Non-Computer | NC | NC1ENG | NC2ENG | NC4ENG |
| Non-Budget Bangunan | NBBP | NBBP1 | NBBP2 | NBBP4 |
| Non-Budget Instalasi | NBINS | NBINS1 | NBINS2 | NBINS4 |
| Non-Budget Mesin | NBME | NBME1 | NBME2 | NBME4 |
| Non-Budget Non-Computer | NBNC | NBNC1ENG | NBNC2ENG | NBNC4ENG |

Label Budget prefix Plant tidak sama dengan digit unit: SJA 1 memakai 1, SJA 2 memakai 2, dan SJA 5 memakai 4. Kode dasar kategori adalah B (Biaya), BP (Bangunan), INS (Instalasi), ME (Mesin), dan NC (Non-Computer). Tambahkan ENG pada Biaya dan Non-Computer sebagaimana tabel. Reguler tidak memakai awalan status; Non-Budget memakai NB.

## Format dan urutan

Format umum: `[Status][Kategori][Unit][Departemen] [YY]-[NN]`. YY adalah dua digit terakhir tahun anggaran. NN adalah nomor dua digit menurut kategori dan unit. Kode Non-Budget meneruskan urutan anggaran reguler terakhir yang cocok menurut kategori/unit dan data yang tersedia. Periksa register sebelum menetapkan kode baru; jangan menebak sequence. Contoh: `B1ENG 26-03`, `ME4 26-01`, `NC4ENG 26-01`, `NBME4 26-16`, `NBNC4ENG 26-06`.

## Batas keputusan

Pemetaan di atas mengikuti tabel yang diberikan pengguna. Arti `NB` sebagai Non-Budget, `ENG` sebagai Engineering, dan pola `B1ENG` masih perlu dikonfirmasi kepada pihak Finance. Ini validasi terminologi/kode, bukan penciptaan role Finance atau kebutuhan posting Finance; kebijakan D04/D12 tetap berlaku. Kode kelompok anggaran tidak menggantikan kode item RAB internal (misalnya RAB-001) yang menjadi referensi item SPP berdasarkan D25.

Source `2026.12.19-numbering1` membaca Budget prefix dari master atau snapshot Project. Register mengelompokkan urutan menurut kategori dasar, digit unit, dan tahun penuh, serta memeriksa nomor terbit lama untuk melanjutkan urutan. Lihat [roadmap F3](../ROADMAP_BASELINE.md#fase-3--document-numbering-dan-budget-code-generator) untuk status implementasi dan acceptance.

Pada rilis `2026.12.21-budget-numbering-ui1`, form konfigurasi menetapkan lingkup kategori dan unit per tahun secara otomatis saat jenis Budget Code dipilih. Format awal yang ditawarkan adalah `{category} {year}-{sequence}`.

Rilis `2026.12.22-budget-bulk1` mewajibkan komponen `{category}`, `{year}` dan `{sequence}` untuk konfigurasi Budget Code baru. Format lama yang hanya memuat prefix Plant bisa memberi keluaran sama untuk kategori dengan urutan terpisah. Trial memakai versi konfigurasi baru `{category} {year}-{sequence}`; kode terbit dan seri existing tetap tercatat.
