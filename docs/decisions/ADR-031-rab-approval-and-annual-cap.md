# ADR-031 · Persetujuan RAB dan cap rollup tahunan

14 Desember 2026. Status: diimplementasikan pada source development `2026.12.14-rab1`, berdasarkan D11/D15 serta otoritas Manager pada D12. Keputusan basis Actual Cost yang kembali bertentangan tidak ditentukan oleh pekerjaan ini.

## Alur

Leader membuat/mengajukan draf, Analyst merekomendasikan, Manager memutuskan versi terakhir yang berstatus pending_approval: approve, return atau reject. Return/reject memerlukan alasan. Manager pengaju atau pembuat draf tidak boleh mengambil keputusan atas RAB sendiri walaupun multi-role; Manager lain/setara dapat memutuskan. Administrator tidak mendapat bypass. DoA belum diimplementasikan.

Approve menyimpan pelaku/waktu, seluruh isi baris dan alokasi tahun, cap beserta versi yang digunakan, serta SHA-256 JSON snapshot. Isi versi approved tidak dapat diubah melalui endpoint draf. Snapshot dapat dibaca dalam scope anggaran proyek dan integritasnya diperiksa server. Snapshot tidak dibuat retroaktif untuk approval lama yang tidak memiliki bukti. Pending approval lama tanpa created_by harus dikembalikan dan dibuatkan draf revisi yang mencatat pembuat sebelum dapat disetujui.

Leader dapat membuat satu draf baru dari versi terakhir approved, rejected atau revision_required. ID budget line tetap, isi item disalin ke record baru dan hubungan based_on_revision_id mempertahankan riwayat. Alokasi approved sebelumnya tetap aktif sampai draf pengganti disetujui. Penolakan/pengembalian draf tidak menghilangkan alokasi lama.

## Cap dan concurrency

Tahun kalender memiliki cap nullable, versi dan riwayat konfigurasi dengan pelaku/alasan/nilai sebelum-sesudah. Manager mengelola cap sebagai konfigurasi, bukan menyetujui pengajuan RAB dirinya sendiri. Cap belum diisi menolak approval. Cap baru tidak boleh kurang dari approved rollup yang ada.

Rollup adalah total proyeksi alokasi **versi approved aktif terakhir per proyek/tahun**. Versi approved historis tidak dijumlahkan ulang. Cap tidak ditambahkan ke rollup. Nilai draf, approved, cap dan sisa cap belum dialokasikan ditampilkan terpisah; sisa cap bukan available setelah actual.

Mutasi RAB mengunci proyek/revisi, kemudian funding year menurut ID menaik dan proyeksi alokasi dengan locking read. Perubahan cap mengunci funding year yang sama. Dengan demikian approval proyek berbeda dan perubahan cap memakai titik serialisasi yang sama; pembacaan SUM biasa dari snapshot transaksi lama tidak dipakai untuk memutuskan cap. Satu kegagalan tahun membatalkan seluruh approval lintas tahun. Middleware tetap memberikan transaksi dan idempotensi per aktor.

## Migration dan kompatibilitas trial

Migration menambah kolom cap/version, metadata approval serta tabel proyeksi alokasi dan riwayat cap. Latest approved lama di-backfill ke proyeksi berdasarkan nilai sumber tanpa mengarang approver, tanggal atau hash. Cap tetap null; tidak ada approval/financial posting otomatis. Tidak mengubah nilai baris draf dan presisi dua desimal yang sudah tersedia. Kebijakan pembulatan PO D16 tidak diaktifkan melalui modul RAB ini.

Migration hanya dijalankan pada instance tes privat pada pekerjaan ini. Runtime trial dengan skema lama tetap dapat membaca endpoint lama; metadata approval_available=false dan petunjuk migrasi muncul. Endpoint baru menolak dengan 503 sampai operator menerapkan migration. Tidak ada perubahan environment, data trial, role seed, lockfile, persetujuan SPP/PO, ledger biaya atau workflow produksi.

## Kontrak dan acceptance

Lima endpoint baru dan metadata opsional kompatibel didokumentasikan pada OpenAPI source (138 operasi). Tes mencakup immutable snapshot, versi/replay, scope/otorisasi negatif, revisi, rollback multi-year, preservasi migrasi legacy dan dua proses yang memperebutkan cap. Bukti aktual dan batas browser/DoA/finansial pada [laporan](../RAB_APPROVAL_IMPLEMENTATION.md).

## Core Budget Allocation · 19 Desember 2026

D32/D38 mengungguli semantik RAB budget legacy. Rilis budget-material1 memisahkan menu Budget resmi dari tab RAB kebutuhan. OfficialBudget menggunakan annual mutex BudgetApproval, snapshot pengesahan dan kode existing ketika merevisi. Annual rollup menghitung alokasi aktif resmi serta alokasi legacy yang sah; proses revisi legacy hanya mengecualikan alokasi legacy yang diganti. Manager melihat sisa cap keseluruhan; Analyst melihat total pada Project dalam scope, sehingga sisa cap keseluruhan tidak ditampilkan. Budget Approval legacy tetap dapat dibaca ketika skema persetujuan belum tersedia.

## Revisi keputusan Alokasi Budget resmi · 22 Desember 2026

D32 mengarahkan pengajuan Project Leader langsung ke Engineering Manager. Draf dan status Direkomendasikan historis dapat diputuskan tanpa membuat versi baru sebelum keputusan. Rekomendasi lama tetap tersedia di histori. Otorisasi Manager, larangan persetujuan sendiri, plafon tahunan, penomoran, snapshot dan audit tetap berlaku. RAB legacy dan review dampak SPP berada pada alurnya masing-masing.

Pada `2026.12.22-budget-bulk1`, Manager dapat menyetujui pilihan alokasi dalam satu Project dan Tahun Budget secara atomik. Tiap alokasi memeriksa versi, otorisasi dan plafon, lalu mencatat aktor dan snapshot. Catatan persetujuan opsional; alasan pengembalian tetap wajib.
