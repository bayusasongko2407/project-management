# M04 — Alokasi Budget dan RAB

### Mata uang dasar dan simbol

Budget, RAB, SPP estimasi dan Actual Cost dalam laporan memakai IDR sesuai D11/D16. Konfigurasi → Mata Uang mengelola kode tiga huruf, nama, simbol, urutan dan status, dengan versi dan alasan perubahan. IDR wajib aktif. Nominal disimpan dan dihitung menggunakan representasi desimal existing; tampilan angka memakai pemisah Indonesia dan simbol master. Nilai kosong tetap menunjukkan belum tersedia. PO valas memakai mata uang aktif dan kurs yang diisi sesuai bukti.

D45 tahap 2 menampilkan daftar alokasi resmi dan detail record terpilih, serta plafon tahunan dengan aksi Ubah, Simpan, dan Batal per tahun. Filter Tahun Budget, Plant, kata kunci dan halaman pada menu Budget tersimpan pada URL. Nilai resmi dan pratinjau kode berasal dari API yang sama.

Pada tab **RAB kebutuhan**, pilih tahun lalu tambahkan baris atau ubah item dari tabel. Satu alasan dicatat pada setiap perubahan dalam batch. Tombol **Simpan perubahan RAB** mengirim 1–100 baris melalui `POST /api/v1/core/materials/{project}/items/batch`. Kesalahan satu baris membatalkan seluruh batch dan isian dapat diperbaiki. [Kerangka desktop](../design/DESKTOP_WORKSPACE.md#3-peta-menu-dan-form).

Pilih **Kode Budget** dari alokasi resmi aktif pada Project dan Tahun Budget yang sama. Kode yang sama dapat dipilih pada beberapa baris. Biarkan kosong saat alokasi belum tersedia. Vendor diisi pada kolom tersendiri.

Bedakan dua data: **Alokasi Budget** adalah nilai budget resmi untuk Project/Tahun Budget; **RAB kebutuhan** adalah daftar estimasi material/jasa. RAB kebutuhan tidak menambah pagu, tidak mengurangi available, bukan commitment dan tidak menghitung actual. Budget allocation berasal dari menu Budget dan tab Project hanya menampilkan daftar alokasi.

Tahun fiskal kalender dan IDR tetap berlaku (D11); Project Leader mengajukan alokasi resmi langsung kepada Engineering Manager. Draf menunggu keputusan Manager untuk disetujui atau dikembalikan. Pengajuan lama berstatus Direkomendasikan masuk antrean yang sama; riwayat rekomendasinya tetap tersedia. Persetujuan membutuhkan Manager independen, versi terkini dan plafon tahunan yang mencukupi. Catatan persetujuan opsional dan alasan pengembalian wajib. Manager dapat mencentang semua atau memilih sebagian alokasi yang memenuhi syarat dalam satu Project dan tahun. Seluruh pilihan disetujui dalam satu transaksi. Annual rollup berasal dari alokasi Project approved. Actual tetap berbasis PO berwenang sesuai approval/versi (D09). D39 memprioritaskan PO mandiri berbasis bukti yang disetujui; integrasi eksternal Deferred/Disabled. Actual yang belum tersedia ditampilkan sebagai belum tersedia.

Budget Generator memakai Tahun Budget dan kategori dari form serta Plant dari snapshot organisasi Project. Pemetaan pada [ADR-038](../decisions/ADR-038-budget-code-convention.md) memakai digit unit 4 untuk label SJA 5. Modul Document Numbering mengelola format dan seri. Gunakan `{category} {year}-{sequence}` agar unit/kategori dan tahun muncul dalam kode. Nomor resmi yang sudah terbit tetap tercatat saat versi konfigurasi berubah. Project Leader yang berwenang dapat melihat pratinjau pada Alokasi Budget sebelum mengajukan. Preview tidak mereservasi kode. Kode baru terbit saat approval, dan revisi mempertahankan kode alokasi sebelumnya.

Project dapat memiliki alokasi Budget versi sesuai approval Manager. RAB estimate punya model/cycle terpisah: satu per Project/Tahun Budget, beberapa user Engineering dengan permission boleh mengelola. Detail field, harga kosong (bukan nol), revision terkait SPP dan sejarah tercatat pada [SPP](spp.md).

## Source status

Workspace `/work/budget` memilih Tahun Budget terdaftar, Plant dari snapshot Project terlingkup dan Project terpaginasikan melalui `GET /api/v1/core/budget/projects`. Tab Alokasi Budget pada Project menampilkan daftar baca dengan tautan ke menu Budget. Endpoint `core/materials/{project}/budgets` menyediakan daftar (filter tahun opsional), pengajuan, preview dan keputusan. `POST core/materials/{project}/budgets/approve` menerima tahun, ID dan versi setiap alokasi pilihan, serta catatan opsional. Core allocation memakai annual mutex/cap BudgetApproval dan snapshot versi; alokasi legacy yang sah tetap ikut rollup. Manager melihat sisa cap keseluruhan; Analyst melihat total dalam scope dengan sisa cap keseluruhan null. Proposal Budget resmi berjalan ditampilkan terpisah.

RAB kebutuhan material memakai model terpisah; subtotal estimasi per item dan subtotal diketahui dihitung desimal. Total estimasi tersedia jika semua item aktif memiliki harga. Harga kosong tetap null, actual masih null ketika integrasi nonaktif. Status acceptance mengikuti [roadmap](../ROADMAP_BASELINE.md) serta AC07–AC09/AC35/AC36.

### Master Satuan

Administrator mengelola satuan di `/work/configuration?section=material-units`. Pengaturan awal tersedia tanpa migrasi, dengan PCS, SET, UNIT, M, KG, dan L. Daftar menyimpan kode stabil, nama, kelompok opsional, urutan, dan status aktif. Perubahan memerlukan versi terbaru, alasan, dan dicatat di audit.

RAB baru atau perubahan satuan menggunakan pilihan aktif. Item lama dapat mempertahankan satuan tersimpan saat field lain direvisi. Penyimpanan versi RAB/SPP dan perbandingan kuantitas tetap memakai kode satuan historis. Penggantian label master tidak menulis ulang versi lama. Penghapusan satuan yang pernah dipakai pada RAB, SPP, PO atau histori PO ditolak; Administrator dapat menonaktifkannya. Form PO juga mengambil pilihan dari master yang sama. [Rencana adaptasi](../design/ESPPB_ADAPTATION.md).
