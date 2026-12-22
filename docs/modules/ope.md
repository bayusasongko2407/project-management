# M02A — Order Permintaan Engineering (OPE)

D22 revisi 22 Desember 2026: EA/Analyst memiliki akses fungsional Project/OPE lintas tim berdasarkan role/izin, Fixed Asset pada Project applicable, dan role internal membaca Project/OPE sesuai izin modul. Penugasan tim diperlukan untuk tanggung jawab Leader/Member. Cakupan Client tetap OPE sendiri. [Keputusan aktif](../DECISIONS.md).

D45 tahap 3 menerapkan daftar-detail OPE, form satu halaman, tabel WBS/tugas, milestone dan kurva, serta daftar-detail dokumen. [Form, perencanaan, dan dokumen OPE](../design/DESKTOP_WORKSPACE.md#3-peta-menu-dan-form).

Keputusan tambahan tentang pembatalan, carry over, revisi pasca-approval, visibilitas Client, lampiran dan target mengikuti [ADR-042](../decisions/ADR-042-ope-lifecycle-controls.md) serta register D42.

OPE adalah pekerjaan/record independen dari Project. Tidak ada parent-child link, Project reference wajib, konversi otomatis, atau sharing data bisnis; komponen teknis (planning, WBS, progres, notifikasi, audit) boleh digunakan bersama dengan OPE scope/history terpisah. OPE punya nomor dan BAST sendiri.

## Organisasi Client

Admin membuat akun Client dan menetapkan Plant → Divisi → Departemen. OPE mengambil snapshot organisasi saat dibuat; perubahan profil berikutnya tidak mengubah pengajuan lama. Master sesuai [Identity](identity.md).

## Form/list/detail/edit

Form: nomor sementara (otomatis/read-only), tanggal pengajuan (otomatis), judul, latar belakang, kondisi saat ini, kondisi yang diharapkan, lokasi, tanggal kebutuhan, prioritas dan lampiran. Tidak ada field Ruang Lingkup.

List: No., No. Permintaan, Tanggal Permintaan, Nama User, Plant, Divisi–Departemen, Judul Pekerjaan, Lokasi, Tanggal Kebutuhan, Prioritas, Status. View menampilkan seluruh detail pengajuan, lampiran dan snapshot organisasi tanpa ruang lingkup. Edit menampilkan nomor/tanggal pengajuan read-only dan isi yang sama; lampiran punya versi/histori.

Implementasi form pembuatan: Client dengan izin membuat OPE dapat memilih dan melihat pratinjau lampiran lokal pada bagian Lampiran dalam form yang sama. Saat disimpan, sistem membuat draf lebih dahulu lalu mengunggah berkas satu per satu sesuai kebijakan Admin; jika gagal, draf tetap ada dan pengguna memeriksa histori dokumen sebelum mengulang. Pilihan jenis serta kategori wajib mengikuti konfigurasi aktif; ketika belum ada jenis aktif, draf tetap dapat dibuat. Setelah memeriksa detail, Client mengajukan OPE secara terpisah. Pratinjau bukan bukti berkas lolos validasi atau pemindaian server.

Daftar OPE dapat dicari menurut judul atau nomor dan difilter secara independen menurut status permintaan dan status pelaksanaan. Reset filter mengosongkan seluruh kriteria. Filter, halaman, serta ID OPE yang dipilih berada pada URL. Detail dimuat dari API scope akun dan dapat membuka halaman sumber untuk tindakan yang berwenang.

## Approval dan PIC

Client submit langsung kepada Engineering Manager. Status approval: Draft, Diajukan, Dalam Pemeriksaan, Perlu Perbaikan, Diajukan Kembali, Disetujui, Ditolak, Dibatalkan. Manager dapat approve, return dengan alasan, atau reject dengan alasan. Persetujuan akhir tidak tersedia sebelum satu Leader aktif dipilih. Manager dapat menjadi PIC/Leader; no-self-approval D15 tetap berlaku. Bila Manager pembuat/pengaju, keputusan dialihkan ke Manager berwenang lain/DoA yang sah.

Draft, submit, review, return dan resubmit memakai nomor sementara yang sama. Nomor resmi dibuat atomik setelah approval + Leader. Nomor batal tidak digunakan kembali. Penggantian Leader mempertahankan nomor serta merekam Leader lama/baru, alasan, waktu dan notifikasi. Client dan kedua Leader mendapat pemberitahuan sesuai kewenangan.

### Pembatalan dan evaluasi akhir tahun

Client hanya dapat membatalkan OPE berstatus Draft atau Ditolak. Saat approval berlangsung, Client tidak membatalkan langsung; Client meminta Manager mengembalikan OPE dengan alasan. Setelah disetujui dan didelegasikan, hanya Project Leader terdelegasi yang dapat mengajukan pembatalan, disertai alasan; Manager Engineering wajib memutuskan. Client menerima notifikasi dan alasan resmi pembatalan. Seluruh pengajuan, keputusan, versi, dan histori dipertahankan.

Selama permintaan pengembalian menunggu, Client pemilik dan Manager berizin dapat melihat alasan serta waktu pengajuan. Keputusan Manager menutup permintaan tersebut. Setelah perbaikan dan pengajuan kembali, Client dapat meminta pengembalian pada siklus baru.

Project Leader mengevaluasi OPE yang belum dapat dipenuhi hingga akhir tahun. Evaluasi adalah tindakan manusia; sistem tidak membatalkan otomatis. Bila pekerjaan dilanjutkan tahun berikutnya, OPE tetap aktif sebagai carry over. Bila dibatalkan, Leader mengajukan pembatalan dan Manager memutuskan melalui alur di atas.

### Revisi setelah approval

Setelah approval dan delegasi, hanya Project Leader yang mengajukan revisi berversi untuk perubahan kebutuhan, ruang lingkup, target tanggal, atau spesifikasi. Manager Engineering menyetujui lebih dahulu, lalu Client; versi baru hanya aktif setelah kedua persetujuan, dan histori lama tetap tersimpan.

### Histori dan progres Client

Client hanya melihat perubahan status, alasan resmi return/reject, dan keputusan resmi terkait pengajuannya. Catatan pemeriksaan/internal Engineering tidak ditampilkan. Setelah approval, Client dapat melihat status, pembaruan ringkas, milestone, dan persentase progres; detail aktivitas, rincian tugas dan catatan internal Engineering tidak boleh bocor.

### Lampiran, target dan SLA

Lampiran pengajuan opsional secara umum. Admin dapat membuat dan mengubah jenis OPE serta mewajibkan kategori lampiran per jenis; server memvalidasi kategori pada saat pengajuan. Project Leader yang ditugaskan menetapkan target Engineering awal, dan perubahan berikutnya mengikuti alur revisi. SLA per prioritas belum ditetapkan; target yang terlewati memicu peringatan internal. Konfigurasi SLA menjadi kemampuan masa depan tanpa mengasumsikan nilai atau perhitungan SLA sekarang.

Pada source `2026.12.19-ope-lifecycle1`, Manager yang ditetapkan sebagai PIC menjalankan tindakan Leader. Manager lain diperlukan untuk memutuskan usulan revisi atau pembatalannya. Peringatan target terlewati tersedia di daftar dan detail Engineering berdasarkan tanggal Jakarta. Leader sebelumnya tetap menerima notifikasi alih tugas, sedangkan akses detail mengikuti penugasan dan keanggotaan terkini.

## Rencana, pelaksanaan dan BAST

Sesudah approval, OPE punya lifecycle kerja dan planning sendiri. OPE dan Project dapat memakai komponen form WBS/Tugas/Milestone, bobot dan monitoring yang sama, tetapi menyimpan plan/progress/history terpisah. Perubahan status pelaksanaan tidak menimpa status approval. OPE tidak memerlukan Project dan tidak menghasilkan Project.

BAST OPE adalah dokumen/workflow terpisah dari BAST Project, dengan nomor/config/history sendiri. Scope BAST OPE saat ini hanya akses lihat dan unggah untuk user Engineering yang memiliki kewenangan pada OPE terkait. Penandatanganan/penerimaan/persetujuan serta akses Client dikesampingkan dan tidak menjadi bagian implementasi aktif.

## Scope dan implementasi

**Status source 18 Desember 2026:** pembatalan, permintaan pengembalian, carry over dan pembaruan ringkas memakai event OPE existing. Migrasi `2026_12_18_100000_add_ope_revision_fields` sudah tercatat di database trial dan kolom target, revisi dan kategori lampiran tersedia berdasarkan inspeksi baca saja. Jenis OPE aktif dan kebijakan lampiran belum dikonfigurasi. Persyaratan lampiran disimpan sebagai snapshot saat submit; aturan baru berlaku pada pengajuan berikutnya. Tes SQLite lokal tidak membuktikan locking atau acceptance MariaDB/browser.

Client hanya mengakses OPE miliknya. Manager meninjau/menugaskan; Leader hanya OPE yang ditugaskan. Tidak ada akses ke Project, Project Budget, RAB/Material Project, PO, UAT atau BAST Project. OPE permissions terpisah dari legacy `requests.*`. Source 2026.12.16-work menyediakan model OPE dan workspace /work/ope. Client Request lama dipertahankan sebagai histori. Tidak ada konversi otomatis data historis. Lihat [status verifikasi](../VIBE_IMPLEMENTATION.md). Acceptance AC04/AC05/AC30–AC33; [baseline roadmap](../ROADMAP_BASELINE.md).
