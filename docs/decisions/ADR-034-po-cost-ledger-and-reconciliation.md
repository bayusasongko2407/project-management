# ADR-034 · Ledger actual PO dan rekonsiliasi pemenuhan

14 Desember 2026. Status: diterapkan pada source development `2026.12.14-cost1`; mengikuti D04/D09–D17 dan [ADR-030](ADR-030-final-financial-and-operational-policy.md). Tidak mengubah kebijakan bisnis atau memberi izin migrasi trial/produksi.

## Otoritas dan kompatibilitas

Klarifikasi pengguna 15 Desember 2026 untuk SPP: kode RAB internal menjadi Kode Budget yang dipakai per item, sedangkan nilai pagu tetap bersumber dari kelompok RAB agregat yang disetujui. Relasi item → kelompok pagu harus dipertahankan pada SPP/PO/ledger agar drill-down spesifik tanpa menggandakan alokasi agregat. Baris detail tanpa harga tidak menghasilkan amount atau menambah rollup. Source yang ada masih menyimpan budget_line_id dan belum mendukung pemetaan/tampilan ini; implementasi dan acceptance masih terbuka.

Analyst tetap mencatat dokumen PO operasional, kemudian mengajukan versi biaya dengan bukti privat. Manager berbeda dari pembuat PO/pengaju memutuskan approve/reject; semua perubahan nilai, termasuk penurunan, melewati keputusan baru. Tidak ada role/posting Finance. Tambahan permission `po.approve` hanya Manager, `costs.view` hanya Manager/Analyst/Leader. Tidak ada bypass Administrator atau delegasi PO implisit dari DoA RAB.

Persetujuan isi SPP terpisah dari status operasional registered/submitted_to_procurement. Manager berbeda dari pembuat/pengoreksi menyetujui snapshot isi. Perubahan isi membuat hash berbeda dan memerlukan persetujuan ulang sebelum biaya PO disetujui. Nomor versi operasional yang bertambah karena unggahan/pencatatan PO tidak mengubah hash isi. Dokumen/handoff lama tetap dibaca tanpa diubah menjadi approved. Persetujuan biaya PO memerlukan seluruh SPP terkait aktif, sudah diserahkan dan disetujui untuk isi terkini. Ini memungkinkan pencatatan fakta eksternal lama tanpa mengakui biaya sebelum persetujuan.

Migrasi baru menambah state finansial, tabel persetujuan SPP, versi biaya PO, event dan delta ledger. Tidak ada backfill approval/actual palsu. Schema availability menahan endpoint biaya dengan 503 dan menyembunyikan aksi terkait pada source tanpa schema. Permission baru memerlukan seeder oleh operator saat penerapan yang diizinkan; skrip provision hanya diperbarui pesan readiness-nya pada sesi ini.

## Perhitungan dan versi

Setiap usulan menyebut tepat seluruh ID alokasi PO, masing-masing sekali, dengan bruto, diskon, tambahan, nominal PPN serta flag PPN tidak dapat dikreditkan. Nilai memakai mata uang dokumen PO. Net = bruto − diskon + tambahan + PPN bila tidak dapat dikreditkan. Diskon tidak melebihi bruto. Round Half-Up per alokasi: 0 digit IDR, 2 digit valas, kemudian kalikan kurs dan round Half-Up ke IDR 0 digit. Total merupakan jumlah alokasi yang sudah dibulatkan; tidak ada residu tersembunyi atau penjumlahan float. Kurs IDR wajib 1; kurs valas positif, disimpan di usulan dan dikunci dalam bukti persetujuan.

Posting approved menulis delta nilai baru dikurangi saldo ledger sebelumnya per alokasi, dalam transaksi yang sama dengan status, versi, audit, snapshot SHA-256 dan notifikasi. Rejected/pending tidak mengubah actual aktif. Fiscal year mengikuti tanggal terbit PO, sekalipun kode RAB sumber berasal dari tahun berbeda; tidak ada pemindahan tahun diam-diam. Tahun tanpa alokasi RAB berarti B=0, bukan blocker: overbudget tetap soft warning, audit dan notifikasi Manager/Analyst. Anggaran/cap tidak dinaikkan otomatis.

Scope revisi ini **komponen nilai/kurs** pada rincian alokasi yang sama. Nomor/penerbit/mata uang/tanggal/kuantitas/baris dokumen awal tetap riwayat operasional. Perubahan komposisi barang/kuantitas membutuhkan pembatalan sisa dan pencatatan dokumen PO pengganti; tidak menimpa dokumen awal atau penerimaan terdahulu.

## Pembatalan dan penerimaan

Manager berbeda dari pembuat/pengaju dapat membatalkan sisa PO dengan alasan, versi dan bukti resmi. Pending receipt/return wajib diselesaikan dahulu. Kuantitas efektif setiap alokasi menjadi net penerimaan terverifikasi saat pembatalan. Actual dipertahankan proporsional `actual × net diterima / kuantitas sebelum batal`, round Half-Up IDR; sisanya direversal atomik. Snapshot menyimpan kuantitas dan actual sebelum/sesudah. SPP terkait bertambah versi; sisa kebutuhan kembali tersedia berdasarkan alokasi efektif. Bila belum pernah approved, pembatalan tidak membuat ledger/approval baru. Usulan pending menjadi withdrawn; event cancel tetap menyimpan bukti/alasan.

PO batal tidak menerima penerimaan baru. Retur atas receipt asal yang sudah verified tetap mengikuti batas returnable lama; retur tersebut tidak mengubah actual PO atau menerbitkan posting baru. Tidak ada pencampuran satuan antar alokasi. Reaktivasi/perubahan PO terminal tidak tersedia; gunakan dokumen pengganti.

## NCR, transaksi dan konkurensi

NCR critical yang belum resolved pada salah satu proyek dalam PO menahan persetujuan biaya seluruh PO. Pemetaan temuan ke item PO belum tersedia, sehingga scope proyek dipilih secara konservatif dan ditampilkan kepada pengguna. Tidak menghapus actual historis jika temuan muncul setelah approval; pembatalan yang melepas saldo tetap dapat dilakukan. BAST final/retensi bukan scope ADR ini.

Kunci proyek diurutkan sebelum PO/alokasi/SPP, konsisten dengan perencanaan dan penerimaan. Guard idempotensi dan versi tetap berlaku. Uji race mencakup mutex akun guard, dua Manager dan notifikasi overbudget. MariaDB dapat membatalkan korban deadlock akibat FK penerima notifikasi yang akunnya sedang terkunci; guard me-rollback seluruh command dan mengembalikan 409 yang dapat dicoba ulang, termasuk Laravel nested DeadlockException maupun driver 1205/1213. Tidak membuat respons sukses atau replay record untuk korban. Uji menegaskan satu approval/delta/replay tersimpan, bukan dua.

## Rekap dan akses

Rekap per proyek/tahun menghitung B dari latest approved RAB, A dari jumlah delta, available=B−A. Tidak mengurangi commitment PO yang sama lagi. P memakai sisa kebutuhan SPP yang belum dicakup PO approved dan estimate_unit_price; yang tidak punya estimasi ditandai unknown, proyeksi lengkap null. EAC=A+P dan proyeksi sisa=B−A−P bila lengkap. Nilai belum diterima dihitung proporsional sebagai informasi bagian A, bukan posting atau pengurang tambahan.

Rekonsiliasi membandingkan ledger per alokasi dengan snapshot versi approved/cancel terbaru dan hash event; alokasi approved tetap diperiksa walau ledger hilang. Pembacaan summary memakai satu snapshot transaksi. Laporan ini **current**, bukan laporan historis as-of atau audit perubahan langsung database secara menyeluruh. Ledger/history paginated menyediakan sumber penelusuran.

Bukti bersama dan history PO lengkap hanya Manager/Analyst berizin lintas proyek. Leader hanya ringkasan/ledger proyek yang dipimpinnya, tanpa snapshot bersama atau file PO proyek lain. Client, Member, Administrator sistem dan EA tidak mendapat costs.view otomatis. Bukti biaya/cancel privat mengikuti scope PO dan pemindaian unggahan yang sudah ada.

[Laporan/checklist dan hasil](../PO_COST_IMPLEMENTATION.md).

Catatan kompatibilitas: PO operasional lama yang sudah memiliki net penerimaan tetapi belum disetujui biayanya wajib mendapat approval biaya sebelum pembatalan sisa. Guard ini mencegah PO menjadi terminal dengan nilai bagian diterima yang belum pernah diotorisasi. Kasus tersebut diuji dengan receipt → cancel ditolak → approve biaya → cancel parsial, tanpa mengubah data lama otomatis.
