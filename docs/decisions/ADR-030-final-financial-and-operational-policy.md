# ADR-030 · Kebijakan final dan klarifikasi basis PO

14 Desember 2026. Status: disahkan pengguna; implementasi fitur yang belum tersedia tetap harus dikerjakan dan diuji. Jawaban klarifikasi terbaru mengungguli tabel awal pada bagian yang bertentangan.

> D21.1 direvisi pada 22 Desember 2026 untuk mengizinkan SPP lintas Project dengan satu keputusan dokumen. Lihat [register aktif](../DECISIONS.md) dan [modul SPP](../modules/spp.md).

## Klarifikasi yang berlaku

1. Finance tidak mendapatkan role; tidak ada posting Finance yang diperlukan aplikasi.
2. Cost Control menggunakan role Engineering Analyst yang sudah tersedia.
3. Actual Cost berdasarkan PO. GR/SA, invoice dan pembayaran tidak menambah actual atas nilai PO yang sama. Nilai PO tidak boleh sekaligus dikurangkan lagi sebagai commitment tambahan.
4. D21.1 mengatur satu SPP untuk satu proyek dan satu PO dapat menggabungkan banyak SPP. Client Request adalah entitas permintaan awal proyek yang berbeda; kardinalitas Client Request tidak menjadi prasyarat D21.1.

## Register final

| ID | Status | Keputusan |
| --- | --- | --- |
| D09 | CONFIRMED · klarifikasi 2026-12-14 | Actual Cost berdasarkan PO resmi sesuai approval/versi aktif. Tidak ada role atau posting Finance. GR/SA/invoice tidak menjadi pemicu actual tambahan. Nilai PO yang sama tidak boleh dihitung lagi sebagai tambahan commitment yang mengurangi saldo dua kali. |
| D10 | CONFIRMED · diselaraskan D04/D09 | SPP tetap exposure informatif, tidak mengurangi available resmi. Penggunaan anggaran menghitung nilai PO sekali sebagai actual; commitment yang mewakili PO yang sama tidak dikurangkan lagi. Rumus lama B−A−C tidak diterapkan dengan A dan C yang tumpang tindih. Peringatan exposure tidak menghitung nilai PO yang sama dua kali. |
| D11 | CONFIRMED · 2026-12-14 | Kombinasi rollup + capped: anggaran tahunan adalah penjumlahan RAB proyek disetujui, dibatasi plafon maksimal yang dapat diatur. Tahun fiskal kalender 1 Januari–31 Desember, mata uang dasar IDR. RAB proyek lintas tahun wajib dipecah per tahun fiskal. |
| D12 | CONFIRMED · klarifikasi 2026-12-14 | Cost Control menggunakan Engineering Analyst. Review teknis/RAB oleh Engineering/Analyst; Manager menyetujui RAB, SPP dan PO; penerimaan oleh Engineering/penerima lapangan; BAST oleh Manager/Project Leader dan pelaksana, diketahui Bagian Aset Tetap jika relevan. Finance tidak mendapat role; posting Finance tidak diperlukan dalam aplikasi. |
| D13 | CONFIRMED · 2026-12-14 | PO overbudget diperbolehkan dengan soft warning tanpa blokir transaksi. Tandai overbudget, catat audit dan kirim notifikasi ke Manager serta Cost Control; tidak otomatis menambah anggaran. |
| D14 | CONFIRMED · 2026-12-14 | Tanda tangan elektronik internal dengan audit trail diterima sebagai kebijakan operasional aplikasi. PSrE tidak wajib untuk harian; digunakan bila kontrak eksternal mensyaratkan. Ini kebijakan internal, bukan penetapan keabsahan hukum kontrak. |
| D15 | CONFIRMED · 2026-12-14 | Otoritas persetujuan operasional tunggal Manager, tanpa jenjang di atas Manager. Larangan self-approval tetap berlaku pada akun multi-role. Alihkan ke Manager pengganti/setara atau Delegasi Otoritas (DoA) berbatas waktu dan tercatat audit. Penandatangan operasional mengikuti pemegang otoritas Manager. |
| D16 | CONFIRMED · diselaraskan D04/D09 | Nilai net setelah diskon dan biaya tambahan sebelum PPN (DPP); PPN tidak dapat dikreditkan masuk biaya. Kurs dikunci saat PO disetujui. Half-Up: 0 desimal IDR, 2 desimal valas. Revisi naik wajib re-approval; revisi/pembatalan direkonsiliasi atomik dengan riwayat. PO lintas tahun membebani tahun terbit PO. Bagian accrual GR/SA/invoice pada tabel awal digantikan klarifikasi Actual Cost berbasis PO, tanpa posting Finance. |
| D17 | CONFIRMED · 2026-12-14 | Tanda tangan elektronik internal menggunakan akun terautentikasi, timestamp, IP/device log dan hash SHA-256; retensi minimal 10 tahun. Mendukung Partial Receipt dan Conditional Acceptance dengan punch list minor maksimum 14 hari. Temuan kritis memblokir penerbitan BAST dan posting Actual Cost hingga NCR selesai diperbaiki. |
| D18 | CONFIRMED · 2026-12-14 | Parameter SMTP, jadwal backup offsite, target pemulihan, kapasitas pengguna, SLA Procurement dan kebijakan penyimpanan dikelola melalui konfigurasi sistem yang dapat disesuaikan bertahap. Pengesahan pendekatan ini bukan bukti parameter telah diisi atau infrastruktur telah diacceptance. |
| D19 | CONFIRMED · 2026-12-14 | Laravel 13 dan dependensi teruji yang tersedia disahkan. Setiap penambahan kebutuhan/dependensi baru wajib dicatat dan diperbarui dalam register arsitektur proyek; aturan kompatibilitas dan lockfile tetap berlaku. |
| D20 | CONFIRMED · diselaraskan klarifikasi Finance | Non-PO diizinkan dengan batas configurable, pengajuan, bukti sah dan persetujuan Manager. Tidak menambah role/posting Finance atau ketergantungan Finance dalam aplikasi. Jalur Non-PO terpisah dari perhitungan PO agar tidak dihitung ganda. |
| D21.1 | CONFIRMED · 2026-12-14 | Satu SPP terikat pada satu proyek aktif. Satu PO dapat menggabungkan banyak SPP, dengan rincian per item SPP/WBS tetap terlacak. Tidak mengatur jumlah proyek yang berasal dari Client Request. |
| D21.2 | CONFIRMED · 2026-12-14 | Setiap proyek memiliki tepat satu Project Leader aktif sebagai penanggung jawab utama; anggota lain terdaftar sebagai Project Member. |
| D22 | CONFIRMED · 2026-12-14 | Akses transaksi/input berdasarkan project assignment. Akses monitoring read-only dapat dibagikan pada tingkat departemen bagi peran struktural yang berwenang secara eksplisit; tidak otomatis untuk seluruh anggota departemen. |

## Perubahan baseline dan status implementasi

SPP kini memerlukan approval Manager sesuai D12, menggantikan bagian D03 tanpa approval. RAB tahunan memakai rollup dengan cap, bukan pilihan salah satu mode. PO tetap basis actual sesuai D04 dan klarifikasi D09; rancangan sementara pemindahan C ke A lewat Finance dibatalkan. Delapan role tetap; tidak ada penambahan Finance atau role Cost Control baru.

D16 net/PPN/FX/Half-Up/re-approval serta D17 partial/conditional BAST, retensi dan blokir NCR tetap disahkan. Bagian pengakuan accrual berbasis GR/SA/invoice pada tabel awal digantikan klarifikasi actual berbasis PO. Non-PO D20 tetap jalur khusus dengan bukti/persetujuan Manager dan batas configurable, tanpa ketergantungan role/posting Finance.

Source saat pencatatan masih baseline operasional (draf/review RAB, pencatatan SPP/PO, penerimaan, aset teknis dan draf BAST). Pencatatan keputusan tidak mengaktifkan approval final, ledger baru, DoA, retensi atau monitoring departemen. Tidak ada migrasi/data lama yang otomatis ditandai approved/posted.

## Rincian teknis berikutnya

Desain perlu merinci rekonsiliasi revisi/pembatalan PO, scope blokir NCR, urutan penandatangan BAST, SLA minor 14 hari, DoA dan nilai konfigurasi operasional/Non-PO. Hindari double deduction PO; model C-to-A Finance, matching GR/invoice dan role Finance bukan pekerjaan yang perlu dibuat.

API tetap 133 operasi source tersedia. Perubahan fitur berikutnya wajib memperbarui otorisasi, kontrak, UI, audit, tes dan dokumentasi; migration shared database tetap membutuhkan instruksi tersendiri. [Checklist penerapan](../FINAL_DECISIONS_IMPLEMENTATION.md).

## Riwayat

[Baseline sebelum tabel final](history/2026-12-14-financial-policy-before-ratification.md) dan [tabel sebelum klarifikasi PO](history/2026-12-14-before-po-clarification.md) disimpan sebagai riwayat, bukan instruksi aktif. Specification asli tidak diubah. Suite MariaDB 138 tes/2.187 assertion membuktikan baseline source sebelum implementasi fitur baru; tidak otomatis menguji seluruh kebijakan ini.
