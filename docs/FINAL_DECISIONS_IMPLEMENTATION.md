# Checklist penerapan keputusan final

14 Desember 2026. Keputusan sudah disahkan pada [register](DECISIONS.md) dan [ADR-030](decisions/ADR-030-final-financial-and-operational-policy.md). Checklist ini mengukur penerapan kode; tidak menambah kelompok roadmap 44 yang sudah ada.

## Dokumentasi dan pemetaan

- [x] Catat keputusan final D09–D20, D21.1, D21.2 dan D22.
- [x] Tandai revisi D03 dan klarifikasi D04/D09: actual PO, tanpa role/posting Finance; bedakan Client Request dari SPP.
- [x] Selaraskan saldo/exposure tanpa menghitung PO dua kali, cap+rollup dan kebijakan pajak/kurs/pembulatan.
- [x] Simpan baseline lama sebagai riwayat tanpa mengubah specification.
- [x] Klarifikasi Finance tidak memiliki role/posting, Cost Control = Engineering Analyst, Actual Cost berbasis PO.
- [x] Tegaskan D21.1 khusus SPP–proyek; Client Request adalah relasi berbeda dan bukan syarat penerapannya.
- [ ] Rinci revisi/pembatalan dan tahun PO, scope NCR kritis, SLA 14 hari, aktor BAST dan nilai konfigurasi operasional/Non-PO.

## Urutan implementasi source

| Urutan | Cakupan | Bukti penerimaan yang diperlukan |
| --- | --- | --- |
| 1 | Engineering Analyst sebagai Cost Control; Manager pengganti dan DoA berbatas waktu | Matriks izin negatif, akun multi-role tetap dilarang self-approve, delegasi kedaluwarsa/dicabut ditolak, audit dan sesi |
| 2 | RAB final dan revisi; rollup+cap kalender IDR, alokasi lintas tahun | Snapshot approved immutable, cap terkunci saat transaksi serentak, tidak menghitung cap+rollup dua kali |
| 3 | Persetujuan SPP/PO Manager; overbudget flag/audit/notifikasi | Approval terpisah dari registrasi/handoff, revisi naik re-approval, PO overbudget soft warning sesuai otoritas |
| 4 | Actual berbasis PO dan exposure SPP; nilai net/pajak/FX | Nilai PO dihitung sekali, replay tidak menggandakan actual; GR/invoice tidak menambah actual lagi; rounding dan cap/available terrekonsiliasi |
| 5 | Revisi/batal PO dan periode lintas tahun | Riwayat delta/reversal yang dapat direkonsiliasi, versi PO aktif, tahun PO, laporan as-of dan race transaksi |
| 6 | Non-PO | Batas dapat diatur, bukti privat, Manager approval, tanpa role/posting Finance, actual tidak dihitung dua kali |
| 7 | BAST penuh/bersyarat D24, NCR, tanda tangan dan retensi | Versi proyek penuh (penerimaan barang parsial terpisah), temuan kritis menahan BAST/posting yang relevan, minor maksimum 14 hari, autentikasi/timestamp/IP-device/hash, retensi minimal 10 tahun |
| 8 | Monitoring departemen dan konfigurasi operasional | Read-only grant eksplisit, mutasi tetap assignment, tidak bocor biaya/dokumen, parameter tanpa membocorkan rahasia |

Pembaruan rab1: baris 2 telah diimplementasikan untuk persetujuan/snapshot/revisi dan cap rollup; uji dua proses tersedia. Baris 1 mendukung Manager pengganti/setara dan DoA RAB berbatas proyek/waktu dengan revoke/audit pada doa1; delegasi modul lain belum termasuk. [Laporan DoA](DOA_RAB_IMPLEMENTATION.md). Baris lainnya tetap belum selesai. Acceptance browser dan penerapan skema trial masih terpisah. [Laporan rab1](RAB_APPROVAL_IMPLEMENTATION.md).

## Gate setiap perubahan

- [ ] Migration dan rencana kompatibilitas transaksi lama; tidak menjalankan migrasi pada trial/shared database tanpa instruksi.
- [ ] Service/transaction, otorisasi/scope, API/resource/kontrak, UI dan audit.
- [ ] MariaDB terisolasi: positif/negatif, rollback, replay, konkurensi bisnis dan rekonsiliasi.
- [ ] Browser lintas peran, keyboard/ponsel, PHP-FPM serta pemeriksaan dokumen privat yang terdampak.
- [ ] Changelog, progres, checklist dan SOURCE_MANIFEST diperbarui.

Progres roadmap terbaru tetap **23/44 (52,3%)**. Tidak ada fitur finansial produksi atau BAST final yang diaktifkan melalui perubahan dokumen.

## Pembaruan cost1

Baris 3–5 telah diterapkan untuk approval isi SPP/biaya PO, net/PPN/FX, ledger delta, exposure, revisi nilai dan pembatalan sisa per tahun terbit PO. Tidak mengaktifkan DoA PO, Non-PO, BAST final, atau laporan historis as-of. Rincian kuantitas/komposisi dokumen baru memakai pembatalan sisa dan PO pengganti. Scope NCR konservatif per proyek; detail dan bukti [laporan progres 24–25](PO_COST_IMPLEMENTATION.md). Progres source **25/44 (56,8%)** setelah pemeriksaan akhir; browser/trial schema tetap terbuka.

## Pembaruan asset2

D07/D16 kini memiliki atribusi nilai aset dari actual PO yang direkonsiliasi, batas lintas aset dan verifikasi nilai independen. Perubahan sumber ditandai tanpa rescale atau menghapus riwayat. Bukan posting kapitalisasi atau aktivasi BAST/Finance. [Laporan progres 26–27](ASSET_COST_IMPLEMENTATION.md). Dua kelompok source P7 telah ditutup berdasarkan hasil akhir lulus, menjadi 27/44 (61,4%); acceptance menyeluruh tetap terbuka.

## Pembaruan handover1

D24 mengesahkan BAST proyek penuh, Manager+Client/FA mengetahui dan prosedur penutupan. Baris7 kini diterapkan pada source untuk dua jalur BAST/arsip/penutupan dan minor maksimum 14 hari, audit/hash/retensi. KPI finansial tahunan terlingkup juga tersedia. [Laporan progres 28–30](HANDOVER_IMPLEMENTATION.md). Browser/FPM, schema trial, backup/retensi operasional dan acceptance menyeluruh tetap terbuka. D21 usulan historis Client Request tidak disahkan oleh D21.1. Non-PO, grant departemen, DoA PO, as-of dan konfigurasi operasional belum dianggap selesai.
