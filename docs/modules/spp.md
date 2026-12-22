# M05 — Pencatatan SPP

D22 revisi 22 Desember 2026: EA/Analyst memiliki akses fungsional Project/OPE lintas tim berdasarkan role/izin, Fixed Asset pada Project applicable, dan role internal membaca Project/OPE sesuai izin modul. Penugasan tim diperlukan untuk tanggung jawab Leader/Member. Cakupan Client tetap OPE sendiri. [Keputusan aktif](../DECISIONS.md).

Akses modul **Operasional → SPP** melalui `/work/spp`. Pilih Project pencatatan dan Tahun Budget. Setelah membuka form, pilih item dan versi RAB Project tersebut untuk setiap baris. Project pencatatan memuat minimal satu item dan menjadi konteks berkas bukti serta histori. Manager meninjau Project sumber pada tiap baris dan mengambil satu keputusan untuk seluruh dokumen. PO tiap Project hanya dapat menggunakan item milik Project tersebut setelah SPP disetujui.

D45 tahap 2 menerapkan satu header dokumen dan tabel item SPP, versi dan sisa RAB aktif, vendor, lokasi serta keterangan. Pilihan SPP tersimpan dalam URL. Validasi duplikat, campuran Tahun Budget dan kuantitas memakai indeks baris. [Tabel item SPP dan penyimpanan dokumen](../design/DESKTOP_WORKSPACE.md#4-pemetaan-penyimpanan-ke-api).

SPP resmi diterbitkan melalui sistem eksternal perusahaan. Engiboard mencatat dokumen aktual, bukan menerbitkan SPP. Form header: nomor SPP manual, tanggal pembuatan aktual, Tahun Budget/Project/PIC dari RAB/Project, pencatat dan waktu input. Detail memilih item RAB, jumlah aktual SPP, satuan, vendor bila ada, kebutuhan lokasi dan keterangan. Rencana SPP tidak diberi kesan sebagai dokumen resmi.

Satu RAB item dapat dipakai di banyak SPP parsial; satu SPP berisi beberapa item. Tampilkan kebutuhan aktif, total kuantitas pada SPP non-cancelled, sisa dan history per item. Tidak menjumlahkan kuantitas beda satuan. Koreksi/pembatalan SPP mempertahankan histori dan bukti.

### Mulai Proses SPP dan revisi RAB

Admin SPP memilih RAB item dan menandai **Mulai Proses SPP** sebelum membuat dokumen di sistem eksternal. Sistem menyimpan snapshot, menandai item Dalam Pembuatan SPP dan mencegah perubahan mayor. Admin mencatat nomor/tanggal/qty aktual setelah dokumen terbit, atau mengakhiri proses dengan alasan.

RAB/item yang belum pernah dipakai SPP dan tidak sedang diproses dapat dikoreksi langsung dengan history. Item yang sudah dipakai tetap mengikuti pemeriksaan dampak untuk revisi mayor meskipun proses pembuatan SPP sedang tidak berjalan. Revisi mayor pada item yang memiliki/dalam proses SPP menjadi usulan berversi: alasan, before/after dan SPP terdampak dikirim ke Admin SPP. Admin memeriksa sistem eksternal dan koordinasi Purchasing bila perlu; versi aktif tetap dipakai sampai dampak administratif diselesaikan/ditandai. Revisi kuantitas tidak menulis ulang SPP lama. Proses tidak boleh menahan pencatatan fakta dokumen eksternal yang sudah dibuat.

Persetujuan isi oleh Manager tetap mengikuti D12 dan no-self-approval; approval isi, tanggal dokumen eksternal dan handoff faktual tidak dicampur sebagai tanggal yang sama. Aktor/hak final mengikuti role matrix.

## Status source

Endpoint core `materials/{project}` mencatat RAB per tahun, proses SPP eksternal dan relasi item berversi. D21.1 membatasi pencatatan dan koreksi ke satu RAB Project dan Tahun Budget. Versi sumber harus pernah aktif. SPP historis tetap dapat dicatat saat usulan revisi menunggu dampak. Daftar SPP difilter berdasarkan hubungan RAB tahun terpilih. Kuantitas non-cancelled dikelompokkan menurut satuan pada versi item yang benar-benar dipakai; used/sisa null ketika satuan tidak sebanding. Versi superseded tetap dipertahankan. Keputusan SPP memperbarui versi item terkait sehingga pemeriksa revisi tidak dapat menyimpan review dari data lama. Snapshot dampak saat pengajuan dan saat review tersimpan, versi aktif tetap berlaku sampai pemeriksa yang ditunjuk menyelesaikan usulan. Tab RAB menangani kebutuhan/revisi; tab Material menangani proses dan pencatatan SPP.

Rilis `2026.12.19-spp-recording1` menyediakan rincian `GET /api/v1/core/materials/{project}/spp/{spp}`, koreksi melalui PATCH, dan `POST .../action` untuk keputusan isi, handoff serta pembatalan. Pencatatan menyimpan Project/PIC saat itu, metadata vendor/lokasi/keterangan dan sumber versi kebutuhan. Nomor serta tanggal dokumen aktual wajib diisi. Cakupan SPP menunjukkan belum/parsial/tercakup/lebih dari kebutuhan atau satuan berbeda, berdasarkan dokumen faktual non-cancelled dan baris aktif.

Manager independen dari pencatat/pengoreksi memutuskan isi versi aktif dengan alasan. Approve menyimpan snapshot dan SHA-256; hash dibandingkan dengan isi tersimpan dan isi aktif. Return/reject tetap mempertahankan fakta eksternal dan masuk antrean tindak lanjut. Koreksi header atau item memakai versi terkini, alasan dan referensi eksternal; approval lama tercatat di histori dan isi koreksi kembali menunggu keputusan. ID baris existing tetap, baris dikeluarkan berstatus historis pada metadata snapshot dan tidak ikut cakupan. Handoff mencatat tanggal faktual, referensi, aktor/waktu dan hash isi yang terkait, terpisah dari status keputusan isi; fakta lama tetap terlihat ketika isi dikoreksi. Referensi bukti operasi privat opsional dipilih dari Dokumen Project yang sama dan integritas hash diperiksa. Tidak ada pengiriman dokumen ke Procurement. Notifikasi handoff kepada Analyst terlingkup tersedia.

Event histori sebelum/sesudah menggunakan `engineering_material_events` yang tersedia; metadata item pada snapshot yang sudah tersedia. Record lama tanpa metadata dianggap baris aktif, approval historis tanpa hash tidak diberi snapshot retroaktif. Tidak memerlukan perubahan skema. Acceptance AC10–AC11/AC36–AC37 tetap mengikuti roadmap.

## Detail desain yang belum final

Lihat [backlog audit A1–A5](../design/AUDIT_DESIGN_BACKLOG.md) untuk pertanyaan, usulan mekanisme, PIC fungsi dan bukti sebelum implementasi. Prinsip keputusan aktif tetap berlaku; usulan bukan kontrak runtime atau izin aktivasi.
