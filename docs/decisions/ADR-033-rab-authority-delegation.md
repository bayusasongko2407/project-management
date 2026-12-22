# ADR-033 · Delegasi otoritas persetujuan RAB

14 Desember 2026. Status: diimplementasikan pada source `2026.12.14-doa1`, sebagai kelanjutan D15 dan ADR-031. Cakupan tahap ini adalah DoA RAB antar Manager yang **sudah** memiliki budget.approve, budget.view dan projects.view. Tidak memberi role/permission baru atau mendelegasikan SPP, PO, cap tahunan maupun tanda tangan BAST.

## Otoritas dan cakupan

Pemberi mencatat penerima lain, satu proyek, scope tetap budget.decision, waktu mulai/selesai dengan zona waktu eksplisit dan alasan. Password saat ini dikonfirmasi dari hash akun yang dikunci, bukan salinan model autentikasi yang mungkin usang. Interval pasangan/proyek/cakupan yang sama tidak boleh tumpang tindih selama belum dicabut. Periode disimpan sebagai DATETIME UTC agar tidak dibatasi epoch TIMESTAMP 2038. Periode awal boleh sudah dimulai, tetapi hanya keputusan baru setelah pencatatan yang dapat memakai delegasi; tidak ada pengesahan retroaktif.

Kedua pihak harus tetap aktif, ber-role Manager dan memiliki izin yang dibutuhkan. Versi keamanan akun saat penerbitan harus tetap sama. Mulai berlaku inklusif, selesai eksklusif. Perubahan akun, pencabutan atau kedaluwarsa menggagalkan penggunaan berikutnya. Hanya pemberi dapat mencabut, dengan password, alasan dan versi. Periode/pihak tidak diedit; pembaruan dilakukan dengan pencabutan dan catatan baru. Riwayat dipertahankan.

DoA tidak memindahkan identitas atau mengubah akses mandiri penerima. Manager penerima dapat memilih otoritas mandiri atau DoA secara eksplisit pada keputusan RAB. Pilihan ID yang tidak valid tidak otomatis dialihkan ke mandiri. Pengaju/pembuat RAB tidak dapat mengambil keputusan sendiri; otoritas pemberi yang merupakan pengaju/pembuat juga tidak dapat dipakai untuk keputusan tersebut. Manager lain masih boleh menilai dengan otoritasnya sendiri bila bukan pengaju/pembuat. Tidak ada rantai kewenangan dari DoA atau bypass Administrator.

## Konsistensi transaksi dan audit

Penerbitan, pencabutan dan penggunaan mengunci akun pemberi/penerima berdasarkan ID menaik **sebelum** kunci proyek, delegasi dan pendanaan. EngineeringApiGuard menyelesaikan daftar peserta sebelum transaction/read view untuk tiga jenis request terkait; request lain mempertahankan mutex satu aktor. Service juga memakai urutan yang sama untuk pemanggilan internal.

Urutan ini diperlukan karena foreign key audit/notifikasi/penggunaan juga menyentuh akun. Uji awal menemukan QueryException pada urutan yang terbalik; sesudah perbaikan, proses persetujuan menunggu mutex peserta yang dikuasai transaksi pencabutan lalu ditolak 409 setelah pencabutan commit. Tidak ada approval, alokasi atau penggunaan parsial. Lookup scope dilakukan sebelum mengunci record delegasi secara langsung, sehingga tidak membawa kunci proyek dari subquery yang tidak diperlukan.

Keputusan RAB tetap memeriksa versi, status, pengusul, rekomendasi Analyst dan cap tahunan. Penggunaan DoA disimpan atomik bersama event keputusan: identitas aktor sebenarnya, pemberi, scope, periode, versi delegasi/RAB dan waktu pemeriksaan. Snapshot approved memasukkan konteks otoritas ke JSON yang di-hash SHA-256. Return/reject tetap memiliki riwayat otoritas walaupun tidak menghasilkan snapshot approved. Pencabutan tidak mengubah keputusan historis.

Notifikasi create/revoke hanya ke penerima dan use hanya ke pemberi, dengan pemeriksaan akses terkini. Pemakaian pada beberapa revisi menggunakan ID penggunaan unik sebagai versi notifikasi, sehingga event tidak hilang karena nomor versi RAB yang sama. Daftar/detail DoA dan alasannya hanya untuk kedua pihak yang masih berwenang; pembaca RAB dapat melihat atribusi otoritas keputusan tanpa password/alasan delegasi.

## Kompatibilitas

Lima endpoint baru, delegation_id opsional pada decision RAB, metadata readiness dan atribusi history/snapshot. Request lama tanpa DoA tetap menggunakan otoritas Manager langsung. Sebelum migration DoA, endpoint baru 503 dan kontrol DoA disembunyikan; fitur RAB yang skemanya sudah tersedia tetap dapat berjalan langsung. Tidak ada migration shared, seed akun/role, perubahan environment/lockfile atau workflow produksi pada pekerjaan ini.

Laporan dan hasil aktual: [DOA_RAB_IMPLEMENTATION](../DOA_RAB_IMPLEMENTATION.md).
