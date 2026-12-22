# Gantt rencana Packing ICA — SJA Semarang

Periode 15 Desember 2026–31 Januari 2027: **48 hari kalender**, menghitung kedua tanggal. Durasi batang mencakup tanggal mulai dan selesai, termasuk akhir pekan. Ini rencana, bukan pencapaian aktual. [CSV tugas](packing-ica-bnska-sja-semarang-tasks.csv) adalah referensi judul, WBS, PIC fungsi, akun dan dependensi.

```mermaid
gantt
    title Packing ICA — Line BNSKA R&G, SJA Semarang
    dateFormat YYYY-MM-DD
    axisFormat %d/%m
    todayMarker off
    section Engineering & Preparation
    T01 – Survei lokasi dan identifikasi kebutuhan :T01, 2026-12-15, 4d
    T02 – Finalisasi spesifikasi teknis mesin :T02, 2026-12-19, 5d
    T03 – Finalisasi layout dan kebutuhan utilitas :T03, 2026-12-19, 5d
    section Procurement
    T04 – Permintaan dan evaluasi penawaran supplier :T04, 2026-12-24, 5d
    T05 – Penerbitan Purchase Order (PO) :T05, 2026-12-29, 2d
    T06 – Monitoring persiapan mesin dan peralatan pendukung :T06, 2026-12-31, 14d
    T07 – Pemeriksaan kesiapan mesin sebelum pengiriman :T07, 2027-01-14, 2d
    section Delivery & Site Preparation
    T08 – Pengiriman dan penerimaan mesin :T08, 2027-01-16, 5d
    T09 – Persiapan area instalasi :T09, 2027-01-16, 5d
    T10 – Persiapan jaringan listrik / pneumatik dan utilitas :T10, 2027-01-16, 5d
    section Installation
    T11 – Positioning dan leveling mesin :T11, 2027-01-21, 1d
    T12 – Instalasi mekanikal mesin dan peralatan pendukung :T12, 2027-01-22, 1d
    T13 – Instalasi elektrikal dan utilitas :T13, 2027-01-23, 2d
    T14 – Integrasi mesin dengan Line BNSKA R&G :T14, 2027-01-25, 1d
    section Testing & Commissioning
    T15 – Pemeriksaan keselamatan sebelum pengujian :T15, 2027-01-26, 1d
    T16 – Function test mesin packing ICA :T16, 2027-01-27, 1d
    T17 – Trial produksi dan performance test :T17, 2027-01-28, 1d
    T18 – Penyelesaian punch list dan pengujian ulang :T18, 2027-01-29, 2d
    T19 – Training operator dan maintenance :T19, 2027-01-29, 2d
    section Project Handover
    T20 – Penyerahan dokumen teknis / manual dan garansi :T20, 2027-01-31, 1d
    T21 – Final acceptance dan penandatanganan BAST :T21, 2027-01-31, 1d
```

Dependensi dipertahankan sesuai CSV (24 hubungan). Safety check T15 pada 26 Januari mendahului function test T16 pada 27 Januari. T20 dan T21 tetap 31 Januari; urutan keduanya pada hari yang sama mengikuti dependensi tanpa menetapkan jam.

| WBS induk | Bobot | Tugas |
| --- | ---: | ---: |
| 1. Engineering & Preparation | 10% | 3 |
| 2. Procurement | 40% | 4 |
| 3. Delivery & Site Preparation | 15% | 3 |
| 4. Installation | 15% | 4 |
| 5. Testing & Commissioning | 15% | 5 |
| 6. Project Handover | 5% | 2 |
