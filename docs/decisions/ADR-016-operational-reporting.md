# ADR-016 — Dashboard operasional dan laporan SPP Procurement

- Status: diterima untuk cakupan operasional pada source package
- Tanggal: 2026-12-12

## Konteks

P9 memerlukan ringkasan per peran dan laporan yang dapat ditelusuri. Keputusan D16 tentang posting finansial belum disetujui untuk produksi. Karena itu slice ini mengukur antrean dan kewajiban operasional yang sudah tercatat tanpa menyiratkan saldo, biaya aktual, atau rekonstruksi histori.

## Keputusan

- Endpoint dashboard menyajikan metrik yang dihitung dari query antrean dengan akses yang sama, sesuai permission akun aktif. Jumlah tugas dan tindak lanjut mengikuti cakupan proyek pengguna.
- Katalog laporan hanya menampilkan laporan yang diizinkan. Laporan umur SPP diberikan kepada pengguna yang mempunyai akses proyek, SPP, tindak lanjut Procurement, dan laporan.
- Laporan dan CSV adalah snapshot saat ini. Batas hari mengikuti Asia/Jakarta. Filter mencakup proyek, tanggal serah-terima, status tindak lanjut, serta pagination JSON. Ekspor menggunakan query dan filter identik tanpa pagination.
- Umur dihitung dari tanggal diterima Procurement. SPP masuk laporan jika ada item dengan kuantitas belum terpenuhi. Tindak lanjut berikutnya adalah tanggal paling awal dari log terbaru pada SPP atau item yang masih terbuka. Log item yang sudah terpenuhi tidak memengaruhi laporan.
- CSV menggunakan respons privat tanpa cache dan melindungi nilai teks berbahaya bagi formula spreadsheet.
- Dashboard belum menyatakan kelengkapan semua KPI roadmap. Indikator finansial ditunda sampai D16 disetujui dan dilaksanakan melalui alur terpisah.

## Konsekuensi

Laporan membantu Analyst memprioritaskan kewajiban yang masih terbuka. Data kuantitas historis tidak disimpulkan dari keadaan terkini. Diperlukan tabel snapshot append-only jika laporan historis kelak diwajibkan. Acceptance produksi tetap membutuhkan verifikasi MariaDB, PHP-FPM, dan browser.


## Addendum source F11 · 19 Desember 2026

Workspace report menambahkan tampilan posisi finansial terkini dan CSV proyek dengan scope, filter, pengurutan serta formula sanitization yang sama. CSV aging SPP existing tersedia melalui katalog laporan. Nilai bukan historical as-of dan tidak membangun snapshot. Uji terarah berjalan di MariaDB privat; acceptance browser/FPM/trial tetap terbuka.


## Revisi source aging F11 · report-upload2

`/reports/procurement-aging` dan CSV memakai event handoff terakhir SPP eksternal non-cancelled pada Project core dalam WorkScope. Tanggal tercatat bukan bukti pemenuhan PO; `outstanding_item_count`, `next_follow_up_date`, `follow_up_status` null. Filter status tindak lanjut ditolak 422 selama sumber data belum tersedia. Query legacy dipertahankan untuk riwayat/internal caller lama. Katalog juga menampilkan report finansial sesuai otorisasi.
