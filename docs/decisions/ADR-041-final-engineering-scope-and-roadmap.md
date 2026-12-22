# ADR-041 — Finalisasi scope Engineering dan baseline roadmap

- Status: DITERIMA SEBAGAI ACUAN DESAIN
- Tanggal: 16 Desember 2026
- Keputusan bisnis: D31–D41 pada [register keputusan](../DECISIONS.md) dan jawaban final pengguna 16 Desember.
- Penerapan source: belum dilakukan untuk seluruh fitur yang berstatus Not Started/Needs Revision/Implemented.

## Konteks

Jawaban final pengguna mengonsolidasikan OPE, Project, master organisasi, nomor dokumen, WBS, Budget/RAB/SPP, integrasi PO/Receipt, lampiran dan roadmap. Source aktif masih memuat workflow Client Request/Project yang berbeda, approval dan budget legacy, serta pencatatan PO/Receipt manual. Keputusan desain tidak dengan sendirinya mengubah runtime atau database.

## Keputusan

1. OPE dan Project adalah record dan lifecycle terpisah. Tidak ada konversi, relasi parent-child, referensi wajib, atau pencampuran histori bisnis. Komponen teknis dapat dipakai ulang dengan scope data terpisah.
2. Manager menyetujui OPE dan menetapkan Leader sesuai aturan OPE. Persetujuan awal Project mengikuti pengecualian D15 dan revisi D34.
3. Admin mengelola organisasi Client dan master Plant → Divisi → Departemen, serta konfigurasi nomor dokumen. Plant SJA-I/II/III/IV mempunyai Budget prefix SJA 1/2/3/5; prefix tidak disimpulkan dari digit unit. Pengguna mengonfirmasi Sepanjang → Operational → Engineering memakai referensi Master Plant SJA-I; jangan membuat Plant duplikat.
4. Engineering Manager langsung membuat Draft Project dan memilih Project Leader. Leader yang ditugaskan melengkapi detail. Persetujuan awal oleh Manager pembuat menerbitkan nomor resmi dan Rev.1. Revisi detail oleh Leader memerlukan keputusan Manager. Status utama Draft, Disetujui, Ditunda dan Batal dipisahkan dari status pelaksanaan dan usulan revisi. [Alur dan acceptance Project](../modules/client-request-project.md).
5. Project memakai form tugas dan subtugas. Sistem menurunkan WBS dengan bobot otomatis saat simpan. OPE tetap memakai batch WBS, tugas, dan milestone dengan bobot manual atau saran. Bobot pada akar dan tiap kelompok lokal berjumlah 100%. Progres memakai rollup tanpa hitung ganda.
6. Budget allocation adalah pagu resmi. Material RAB adalah estimasi kebutuhan terpisah, boleh tanpa harga, dan tidak mengubah alokasi/actual. SPP dibuat eksternal lalu nomor, tanggal dan kuantitas aktual dicatat. Revisi mayor RAB yang terkait SPP menunggu pemeriksaan dampak Admin SPP; versi lama tetap aktif sampai revisi berlaku.
7. D39 direvisi pada 21 Desember 2026. Pencatatan mandiri PO, Receipt, dan retur berbasis bukti menjadi prioritas. Sinkronisasi eksternal tetap Deferred/Disabled hingga izin, kontrak, readiness, keamanan, dan acceptance terpenuhi. [Alur dan status source](../modules/procurement-po.md).
8. Lampiran OPE privat, tervalidasi dan berhistori. Rekomendasi ukuran/jumlah lampiran bukan kebijakan perusahaan. OPE BAST terpisah dari Project BAST. Engineering yang berwenang pada OPE dapat melihat dan mengunggah dokumennya; tanda tangan, penerimaan, persetujuan, dan akses Client dikesampingkan.
9. Roadmap dihitung dari unit hasil/acceptance v2 hasil pemeriksaan source dan evidence, dengan Completed/overall dan Completed/active; Deferred masuk denominator overall, keluar dari active, Cancelled keluar keduanya, Blocked tetap masuk active.

## Perubahan dan bukti

Roadmap v2 berada pada [ROADMAP_BASELINE.md](../ROADMAP_BASELINE.md). Specification asli tidak ditulis ulang. Pemeriksaan source dilakukan secara read-only; suite yang disebut dalam laporan terdahulu adalah bukti historis. Tidak ada test, migrasi atau perubahan database dijalankan dalam sesi finalisasi dokumentasi ini.

## Isu terbuka

- Konfigurasi default Master Data Sepanjang → SJA-I tersedia pada source. Status acceptance dicatat pada [roadmap F2](../ROADMAP_BASELINE.md#fase-2--user-management-role-permission-dan-master-data).
- Engineering OPE yang berwenang dapat melihat/mengunggah BAST; tanda tangan, penerimaan, persetujuan dan akses Client berada di luar scope saat ini.
- Arti NB/ENG/B1ENG tetap mengikuti catatan konfirmasi Budget Code D29; tidak dibuat role Finance.
- Roadmap Completed yang berbasis laporan historis bukan pengganti acceptance ulang atas scope terbaru.
