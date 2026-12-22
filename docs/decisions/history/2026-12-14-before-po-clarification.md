# Riwayat tabel keputusan sebelum klarifikasi basis PO

Digantikan jawaban terbaru pengguna: tanpa role/posting Finance, Cost Control = Engineering Analyst, Actual Cost berbasis PO, D21.1 khusus SPP. Bukan instruksi aktif.

## docs/DECISIONS.md

```markdown
# Decision register
CONFIRMED = dari pengguna; USULAN = baseline desain untuk ditinjau; TERBUKA = perlu keputusan sebelum fitur terdampak diaktifkan produksi. Semua keputusan baru dicatat di sini/ADR, bukan tersembunyi dalam kode.

| ID | Status | Keputusan |
|---|---|---|
| D01 | CONFIRMED | Greenfield, Bahasa Indonesia, single company, aaPanel + MariaDB, akses LAN dan internet. |
| D02 | CONFIRMED | Delapan role sesuai matrix; Procurement tidak memiliki akun, role atau token. |
| D03 | CONFIRMED — DIREVISI | EA tetap mencatat SPP dan Analyst tetap follow-up Procurement/input PO. Ketentuan lama tanpa approval SPP digantikan D12: persetujuan SPP oleh Manager. Procurement tetap eksternal tanpa akun. |
| D04 | CONFIRMED — DIGANTIKAN | Basis lama PO langsung menjadi Actual Cost digantikan D09/D16/D20: PO menjadi commitment; Actual Cost diakui lewat posting Finance atas GR/SA/invoice atau Non-PO yang memenuhi syarat. Pembayaran tetap proses terpisah. |
| D05 | CONFIRMED | Anggaran tahunan Engineering dan per proyek; annual dapat merupakan kumpulan project budget. |
| D06 | CONFIRMED | BAST mendukung pilihan tanda tangan dalam aplikasi atau upload dokumen bertanda tangan. |
| D07 | CONFIRMED | Fixed asset hanya aset yang berkaitan dengan proyek. |
| D08 | CONFIRMED | WorkDo referensi visual saja, compatibility-first dan API-first; output sesi ini dokumentasi saja. |
| D09 | CONFIRMED · 2026-12-14 | PO Approved/Issued menjadi Outstanding Commitment (C). Nilai proporsional berpindah ke Actual Cost (A) saat GR/SA dan/atau invoice terverifikasi diposting Finance. Pengurangan C dan penambahan A atomik agar tidak double counting. |
| D10 | CONFIRMED · 2026-12-14 | SPP merupakan Pending Exposure (P), informatif tanpa mengurangi Available Budget (B−A−C). Soft warning ketika A+C+P>B. |
| D11 | CONFIRMED · 2026-12-14 | Kombinasi rollup + capped: anggaran tahunan adalah penjumlahan RAB proyek disetujui, dibatasi plafon maksimal yang dapat diatur. Tahun fiskal kalender 1 Januari–31 Desember, mata uang dasar IDR. RAB proyek lintas tahun wajib dipecah per tahun fiskal. |
| D12 | CONFIRMED · 2026-12-14 | Review teknis/RAB oleh Engineering/Cost Control; persetujuan RAB, SPP dan PO oleh Manager; GR/SA oleh Engineering/penerima lapangan; penerbitan/pengesahan BAST oleh Manager/Project Leader dan pelaksana, diketahui Bagian Aset Tetap jika menghasilkan aset tetap; posting biaya dan pembayaran oleh Finance. |
| D13 | CONFIRMED · 2026-12-14 | PO overbudget diperbolehkan dengan soft warning tanpa blokir transaksi. Tandai overbudget, catat audit dan kirim notifikasi ke Manager serta Cost Control; tidak otomatis menambah anggaran. |
| D14 | CONFIRMED · 2026-12-14 | Tanda tangan elektronik internal dengan audit trail diterima sebagai kebijakan operasional aplikasi. PSrE tidak wajib untuk harian; digunakan bila kontrak eksternal mensyaratkan. Ini kebijakan internal, bukan penetapan keabsahan hukum kontrak. |
| D15 | CONFIRMED · 2026-12-14 | Otoritas persetujuan operasional tunggal Manager, tanpa jenjang di atas Manager. Larangan self-approval tetap berlaku pada akun multi-role. Alihkan ke Manager pengganti/setara atau Delegasi Otoritas (DoA) berbatas waktu dan tercatat audit. Penandatangan operasional mengikuti pemegang otoritas Manager. |
| D16 | CONFIRMED · 2026-12-14 | Beban anggaran berdasarkan total net setelah diskon dan biaya tambahan sebelum PPN (DPP); PPN tidak dapat dikreditkan masuk beban biaya. Kurs dikunci saat PO disetujui. Half-Up: 0 desimal IDR, 2 desimal valas. Revisi naik wajib re-approval; pembatalan melepas sisa commitment secara atomik. PO lintas tahun membebani tahun terbit PO; realisasi mengikuti periode pengakuan barang/jasa (accrual). |
| D17 | CONFIRMED · 2026-12-14 | Tanda tangan elektronik internal menggunakan akun terautentikasi, timestamp, IP/device log dan hash SHA-256; retensi minimal 10 tahun. Mendukung Partial Receipt dan Conditional Acceptance dengan punch list minor maksimum 14 hari. Temuan kritis memblokir penerbitan BAST dan posting Actual Cost hingga NCR selesai diperbaiki. |
| D18 | CONFIRMED · 2026-12-14 | Parameter SMTP, jadwal backup offsite, target pemulihan, kapasitas pengguna, SLA Procurement dan kebijakan penyimpanan dikelola melalui konfigurasi sistem yang dapat disesuaikan bertahap. Pengesahan pendekatan ini bukan bukti parameter telah diisi atau infrastruktur telah diacceptance. |
| D19 | CONFIRMED · 2026-12-14 | Laravel 13 dan dependensi teruji yang tersedia disahkan. Setiap penambahan kebutuhan/dependensi baru wajib dicatat dan diperbarui dalam register arsitektur proyek; aturan kompatibilitas dan lockfile tetap berlaku. |
| D20 | CONFIRMED · 2026-12-14 | Biaya langsung Non-PO diizinkan dengan batas yang diatur pengelola melalui aplikasi. Wajib pengajuan, bukti sah, persetujuan Manager dan verifikasi Finance sebelum masuk Actual Cost. |
| D21 | USULAN — DIPISAH | Aturan lama satu Client Request hanya menghasilkan satu proyek aktif belum dikonfirmasi oleh D21.1 (yang mengatur SPP). Ketentuan Leader disahkan melalui D21.2. Klarifikasi kardinalitas Client Request masih diperlukan. |
| D21.1 | CONFIRMED · 2026-12-14 | Satu SPP terikat pada satu proyek aktif. Satu PO dapat menggabungkan banyak SPP, dengan rincian per item SPP/WBS tetap terlacak. Ini tidak otomatis mengesahkan kardinalitas Client Request ke proyek. |
| D21.2 | CONFIRMED · 2026-12-14 | Setiap proyek memiliki tepat satu Project Leader aktif sebagai penanggung jawab utama; anggota lain terdaftar sebagai Project Member. |
| D22 | CONFIRMED · 2026-12-14 | Akses transaksi/input berdasarkan project assignment. Akses monitoring read-only dapat dibagikan pada tingkat departemen bagi peran struktural yang berwenang secara eksplisit; tidak otomatis untuk seluruh anggota departemen. |
| D23 | CONFIRMED | Administrator memilih kewajiban verifikasi email saat membuat akun. Default wajib; jika dilepas, Administrator menyetujui akses email agar akun baru langsung dapat digunakan sesuai role/MFA, dan pilihan dicatat dalam audit. Akun lama dapat disetujui secara individual oleh Administrator dengan konfirmasi password dan alasan. Tidak ada persetujuan massal otomatis. Lihat [ADR-025](../ADR-025-administrator-email-verification-choice.md) dan [ADR-027](../ADR-027-existing-account-email-approval.md). |

## Pengesahan 14 Desember 2026

Keputusan final pengguna terbaru mengesahkan D09–D20, D21.1, D21.2 dan D22; ringkasan implementasi dan konsekuensi ada pada [ADR-030](../ADR-030-final-financial-and-operational-policy.md). D03/D04 direvisi oleh keputusan terbaru. Snapshot aturan lama disimpan sebagai [riwayat](2026-12-14-financial-policy-before-ratification.md). Dokumen specification tetap referensi asli dan tidak ditulis ulang; keputusan aktif terbaru ini mengungguli aturan lama yang bertentangan, termasuk panduan skill lama.

**Disahkan tidak berarti sudah diimplementasikan.** Workflow biaya/approval produksi tetap belum diaktifkan sampai perubahan schema, scope, API, UI, audit, tes dan acceptance selesai. Tidak ada migrasi shared database atau konversi transaksi lama otomatis berdasarkan pengesahan ini.

Rincian yang masih perlu ditetapkan: akses Finance (role baru atau integrasi), pemetaan Cost Control, sumber posting tunggal saat GR/SA dan invoice sama-sama tersedia, serta kardinalitas Client Request. Rincian lintas tahun C/A, cakupan blokir NCR, aktor/tahap tanda tangan BAST dan parameter operasional perlu dituangkan dalam desain implementasi tanpa menebak. Lihat [checklist penerapan](../../FINAL_DECISIONS_IMPLEMENTATION.md).

Struktur workspace UI/UX mengikuti [ADR-028](../ADR-028-workspace-ux-structure.md). Isolasi acceptance MariaDB mengikuti [ADR-029](../ADR-029-isolated-mariadb-acceptance.md). Keduanya tidak mengubah keputusan finansial secara implisit.

```

## docs/FINANCIAL_CALCULATIONS.md

```markdown
# Perhitungan biaya — kebijakan final 14 Desember 2026

Status: D09/D10/D11/D13/D16/D20 disahkan pengguna. Ini model target; ledger dan workflow baru **belum diimplementasikan** oleh pembaruan dokumentasi. [ADR-030](../ADR-030-final-financial-and-operational-policy.md) menggantikan model PO langsung menjadi actual. [Model lama](2026-12-14-financial-policy-before-ratification.md) hanya riwayat.

## Saldo dan formula

- B = anggaran RAB proyek disetujui untuk scope/tahun yang relevan. Revisi draf tidak mengubah B.
- C = Outstanding Commitment dari PO Approved/Issued yang belum berpindah menjadi actual dan belum dilepas melalui pembatalan yang sah.
- A = Actual Cost yang diposting Finance berdasarkan GR/SA dan/atau invoice terverifikasi, ditambah Non-PO yang memenuhi pengajuan/bukti/approval Manager/verifikasi Finance.
- P = Pending Exposure SPP yang belum dicakup commitment/actual atau dibatalkan. Informasi estimasi yang tidak lengkap harus ditandai unknown, bukan otomatis nol.
- **Available Budget = B − A − C**. **Exposure = A + C + P**. Soft warning jika A+C+P>B. P tidak mengurangi available resmi.
- Ketika nilai proporsional x diposting Finance untuk item PO, C berkurang x dan A bertambah x dalam satu transaksi. Sumber GR/SA dan invoice harus dicocokkan agar nilai yang sama tidak diakui dua kali; sumber utama/matching masih perlu ditentukan.
- Pembayaran adalah tahap terpisah; pembayaran tidak kembali menambah A. Jangan mengubah actual karena ekspor, alokasi aset atau sekadar mengunggah dokumen.
- Temuan kritis menahan posting actual dan penerbitan BAST sampai NCR selesai. Cakupan blokir dan perlakuan posting historis memerlukan rincian; tidak otomatis menghapus/membalik ledger yang sudah diposting.

## Anggaran tahunan dan lintas tahun

Model gabungan: rollup RAB proyek disetujui dengan cap maksimal yang dapat diatur. Kalender 1 Januari–31 Desember dan mata uang dasar IDR. RAB lintas tahun memiliki alokasi eksplisit per tahun fiskal.

Pisahkan nilai rollup R_y, cap K_y, commitment C_y dan actual A_y. Jangan menjumlahkan R_y+K_y sebagai anggaran. Anggaran proyek disetujui tunduk pada cap; PO overbudget tetap dapat dicatat/diproses sesuai D13 dengan peringatan, audit dan notifikasi, tanpa otomatis menaikkan cap/RAB.

PO lintas tahun membebani tahun terbit PO, sementara actual mengikuti periode pengakuan barang/jasa. Jangan otomatis mengambil tahun dari satu kolom pendanaan lama untuk semua saldo. Jurnal pelepasan C tahun asal, pengakuan A tahun berikut dan rekonsiliasi terhadap alokasi RAB tahunan harus dirinci sebelum implementasi.

## Nilai PO, pajak dan kurs

Basis beban = total net setelah diskon dan biaya tambahan, sebelum PPN (DPP). PPN tidak dapat dikreditkan ditambahkan sebagai beban biaya. Simpan komponen dan status kredit pajak secara eksplisit.

Kurs valas dikunci saat PO disetujui. Pembulatan Half-Up: **0 desimal IDR**, **2 desimal valas**. Kuantitas, harga satuan dan kurs tetap membutuhkan presisi internal memadai; skala penyimpanan/fase rounding/alokasi residu dirinci dan diuji sebelum menetapkan migration. JSON memakai string desimal; browser tidak menghitung saldo bisnis dengan float.

Revisi naik wajib re-approval. Pembatalan melepas sisa commitment secara atomik dan mempertahankan actual yang sudah diakui. Reversal actual memerlukan dokumen dan otorisasi tersendiri yang belum boleh ditebak.

## Contoh target dalam satu tahun (juta IDR, tanpa pajak/valas)

| Kejadian | B | A | C | P | Available B−A−C | Exposure A+C+P |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| RAB disetujui | 500 | 0 | 0 | 0 | 500 | 0 |
| SPP kebutuhan 200 | 500 | 0 | 0 | 200 | 500 | 200 |
| PO approved 120 untuk bagian estimasi SPP 100 | 500 | 0 | 120 | 100 | 380 | 220 |
| Finance mengakui 60 dari PO | 500 | 60 | 60 | 100 | 380 | 220 |
| Sisa commitment 60 dibatalkan; kebutuhan tidak dibuka ulang dalam contoh | 500 | 60 | 0 | 100 | 440 | 160 |

Contoh hanya menjelaskan formula target, bukan transaksi runtime yang sudah didukung. Kebutuhan SPP yang dibuka kembali setelah pembatalan harus dihitung sesuai item aktif dan tidak dihitung ganda.

## Integritas dan acceptance

Posting memakai transaksi, row lock berurutan, versi sumber, idempotency key, referensi unik dokumen/item pengakuan, ledger append-only, audit serta notifikasi setelah commit. Uji debit-kredit perpindahan C/A, replay, rollback, konkurensi, net/PPN, FX, Half-Up, multi-year, pembatalan sebagian dan larangan self-approval.

D20 Non-PO membutuhkan batas configurable dan jalur approval/verifikasi tersendiri. Belum ada default nominal atau hak Finance yang boleh diasumsikan. [Checklist penerapan](../../FINAL_DECISIONS_IMPLEMENTATION.md).

```