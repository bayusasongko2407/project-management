# Kerangka workspace desktop Engiboard

**Status 21 Desember 2026** · Desain A+B+D disetujui pada D45. Tahap 1–4 tersedia pada rilis `2026.12.21-acceptance1` dengan status Testing untuk AC41. Pengujian teknis tambahan meliputi delapan role, keyboard, tema, layar 1366/1920, viewport efektif zoom dan kapasitas RAB 100 baris. [Bukti acceptance](../sessions/20261221T132542Z-47844bce-acceptance.md). Pedoman komponen dan interaksi ada pada [Design System](../DESIGN_SYSTEM.md#pola-desktop-abd). Kriteria pengujian ada pada [AC41](../ACCEPTANCE_CRITERIA.md#ac41--workspace-desktop-abd).

## 1. Kerangka halaman desktop

| Area | Isi dan perilaku |
|---|---|
| Sidebar | Kelompok kerja Operasional, Pemantauan dan Administrasi. Sidebar dapat diciutkan untuk memperlebar area tabel. Menu dan tautan langsung mengikuti akses server. |
| Header halaman | Breadcrumb, judul, nomor/versi, status dan aksi utama. Project serta OPE mempertahankan tab dan konteks yang dapat dipulihkan melalui URL. |
| Area kerja | Lebar halaman diutamakan untuk tabel dan detail. Pada 1366 × 768, identitas dokumen, aksi utama dan kolom kerja inti terlihat sesuai tugas. Pada 1920 × 1080, ruang tambahan dipakai untuk data atau panel detail. |
| Footer aksi | Gunakan posisi tetap terlihat untuk form panjang. Label mengikuti akibat tindakan seperti **Simpan Draf**, **Simpan Perubahan**, **Ajukan**, atau **Terbitkan** sesuai kontrak modul. |
| Layar sempit | Daftar dan detail ditampilkan berurutan jika ruang berdampingan kurang. Tabel yang perlu tetap utuh boleh bergulir di areanya. Kontrol, status dan akses mengikuti cakupan yang sama. |

Kelompok yang diusulkan menggunakan tujuan yang sudah ada. **Operasional** berisi OPE, Project, SPP dan Budget. **Pemantauan** berisi Ringkasan, Persetujuan Saya, Notifikasi, Laporan dan Jejak Audit. **Administrasi** berisi Pengguna dan Konfigurasi. Pengaturan profil, keamanan dan tampilan tetap di menu akun. Nama kelompok adalah susunan navigasi, sedangkan D31 dan D44 menentukan visibilitasnya.

## 2. Pola yang dipilih

| Pola | Bentuk | Kapan digunakan |
|---|---|---|
| **A · Header dan tabel isian** | Konteks umum diisi sekali. Di bawahnya, satu header kolom menaungi semua baris. **Tambah baris** menaruh fokus pada field pertama yang bisa diedit. Kesalahan muncul pada sel atau baris terkait. | RAB, tugas/subtugas, SPP, item PO, penerimaan, retur, dan antrean unggah. Form satu record seperti OPE dapat memakai header dan beberapa bagian terbuka dalam satu layar kerja. |
| **B · Edit satu baris** | Tabel pencarian dengan aksi **Ubah**, lalu **Simpan** dan **Batal** untuk record itu. Perubahan ringan bisa diedit di baris. Aksi akun atau perubahan berisiko membawa konteks record ke detail. | Master Organisasi, Jenis OPE, Satuan Material, Mata Uang, anggota tim, akun, dan plafon Budget. |
| **D · Daftar dan detail berdampingan** | Daftar menyimpan pilihan, filter, dan posisi. Panel kanan menunjukkan detail, histori, lampiran atau keputusan milik item terpilih. Aksi tampil berdasarkan capability record. | Persetujuan Saya, review OPE/Project, revisi RAB, dokumen, notifikasi, audit dan rincian laporan. |

## 3. Peta menu dan form

| Menu atau area | Pola | Bentuk target dan batas tindakan |
|---|---|---|
| Ringkasan | D untuk item yang dibuka | Tugas, progres, keputusan, dan tindak lanjut sesuai peran. Pilihan membuka item terpilih dalam konteks yang tepat. Indikator progres kerja dan material terpisah. |
| OPE | A + D | Identitas, kebutuhan, lokasi, tanggal, prioritas, kondisi, dan lampiran dalam satu halaman. Daftar menampilkan status dan pihak yang perlu bertindak. Detail membedakan alasan resmi yang boleh dibaca Client dan catatan internal Engineering. |
| OPE · Perencanaan | A | Tabel WBS, tugas, milestone dan jadwal pada konteks OPE yang sama. Mode bobot, baseline dan validasi mengikuti alur OPE existing. |
| OPE · Dokumen | A + D | Antrean file, klasifikasi, hasil unggah, retry per berkas, versi dan pratinjau. BAST OPE tersedia untuk lihat dan unggah bagi Engineering berwenang sesuai D31/D40. |
| Project · Ringkasan | A + B + D | Draf awal Manager berisi identitas dasar dan pilihan Leader sesuai D34. Leader melengkapi detail serta Project Area tujuan. Review revisi menunjukkan versi aktif dan usulan berdampingan. |
| Project · Perencanaan dan Tugas | A + D | Daftar anggota dengan kategori KPI dan status aktif dikelola per orang di tab ini. Nama tugas, keterangan, PIC, tanggal mulai dan selesai diisi dalam tabel. Subtugas menjorok di bawah induk. Tugas memakai satu Leader/Member terlingkup dan subtugas bisa memakai beberapa Member aktif. Bobot WBS dan progres hasil verifikasi tampil sebagai nilai baca. Panel detail memuat laporan dan verifikasi task terpilih sesuai izin. |
| Budget dan Alokasi Budget | B + A + D | Daftar tahun dan plafon memakai edit per record. Pilih Tahun Budget, Plant dan Project sekali sebelum pengajuan alokasi. Preview Budget Code mengikuti D29. Tab Project menampilkan daftar alokasi resmi dan riwayatnya. |
| Project · RAB kebutuhan | A + D | Satu konteks Project/Tahun dengan tabel Kode Budget, Vendor, Barang/Jasa, Kuantitas, Satuan, Estimasi Harga, Tanggal Dibutuhkan, Prioritas dan Aksi. Nilai kosong tampil sebagai belum diisi. Baris detail menampilkan jumlah dipakai di SPP, sisa, usulan perubahan, dampak dan histori. |
| Modul SPP dan Project · Material | A + D | Header nomor/tanggal SPP dari sumber aktual. Tabel dapat memilih item dari satu Project dalam satu Tahun Budget. Satu keputusan mencakup seluruh isi dokumen. Bukti, persetujuan isi, handoff, koreksi dan pembatalan tetap mengikuti keadaan dokumen dan izin server. |
| Project · Material, PO/penerimaan/retur | A + D | Header dan bukti PO, tabel item, dan tabel alokasi per item ke SPP. Penerimaan/retur menampilkan jumlah dipesan, diterima, diretur dan sisa. Panel detail menyajikan bukti, keputusan dan rekonsiliasi. Jenis input ini mengikuti opsi pencatatan mandiri D39. Sinkronisasi eksternal tetap Deferred/Disabled. |
| Project · Dokumen dan Penyelesaian | A + B + D | Dalam tab Dokumen, pisahkan navigasi lokal **Dokumen** dan **Penyelesaian**. Dokumen mencakup antrean unggahan, versi, PDF Ringkasan dan pratinjau. Penyelesaian mengelompokkan pengujian/UAT, temuan, aset, BAST Project, penutupan dan tindak lanjut. Aksi hanya muncul jika role, scope dan status mengizinkan. |
| Persetujuan Saya | D | Pertahankan Menunggu tindakan saya, Menunggu pihak lain, Dikembalikan, dan Pantau antrean sesuai akses. Klik item untuk melihat dasar keputusan dan aksi. Tampilan baca Administrator mengikuti D44. |
| Laporan, Jejak Audit, Notifikasi | D bila ada detail | Laporan mempertahankan filter dan ekspor lingkup aktif. Audit menampilkan aktor, waktu, alasan dan perubahan yang boleh dibaca. Notifikasi mengarah ke record atau tindakan yang sah. |
| Pengguna | B + D | Pembuatan akun memakai satu halaman ringkas. Tabel memilih akun untuk profil, organisasi, role, status dan verifikasi. Perubahan sensitif memakai konfirmasi dan pemeriksaan server yang sudah berlaku. |
| Konfigurasi | A + B + D | Rincian ada pada tabel di bawah. |
| Profil, Keamanan, Tampilan dan Autentikasi | Form tunggal | Field mengikuti tujuan halaman seperti profil, password, MFA, passkey atau tampilan. Gunakan panel ringkas dan aksi eksplisit. |

### Submenu Konfigurasi

| Submenu | Pola dan perilaku |
|---|---|
| Ringkasan | Indeks status dan tautan ke pengaturan yang membutuhkan perhatian. |
| Jenis OPE | B untuk master jenis. Detail menampilkan daftar kategori lampiran wajib dan status aktif. |
| Organisasi | B untuk Plant, Divisi dan Departemen dengan filter parent. Default Engineering memakai form tunggal. Project Area tujuan dan profil akun tetap mengikuti master dan snapshot masing-masing. |
| Satuan Material | B untuk kode, nama, kelompok, urutan dan status. Perubahan pilihan mengikuti aturan penggunaan historis. |
| Mata Uang | B untuk kode, nama, simbol, urutan dan status. IDR aktif permanen; pilihan PO menampilkan kode dan simbol. Koreksi mempertahankan mata uang historis. |
| Impor dan Ekspor Master | A untuk pratinjau baris baru, perubahan dan kesalahan. Pilihan master, template, unduh dan penerapan versi berada di header. |
| Penomoran | D untuk daftar versi aktif dan riwayat. Satu form versi baru dan pratinjau. Budget Code memakai aturan D29. |
| Template PDF Project | A untuk pilihan dan urutan field yang diizinkan. D untuk versi template dan pratinjau. Penerbitan versi memakai aksi yang jelas. |
| Lampiran | A untuk batas per jenis dan satu bagian pengaturan jumlah, ukuran agregat, dan retensi. Penyimpanan kebijakan memakai versi konfigurasi. |
| Pemeriksa SPP | B untuk daftar penugasan pemeriksa sesuai izin. |
| Integrasi | Halaman status dan diagnostik sesuai kesiapan sumber. Mode sinkronisasi mengikuti D39. |

## 4. Pemetaan penyimpanan ke API

| Area | Kontrak yang ada | Kebutuhan penerapan |
|---|---|---|
| Baris RAB | `POST /api/v1/core/materials/{project}/items/batch` menerima 1–100 baris per Project dan Tahun. Endpoint item tunggal tetap tersedia. | Batch memakai transaksi atomik dan layanan domain item tunggal. Respons mencantumkan versi dan status tiap item. Perubahan terkait SPP mengikuti pemeriksaan dampak. Batas awal 100 baris menunggu uji kapasitas. |
| Tugas dan subtugas Project | `PUT /api/v1/core/project/{id}/task-plan` menyimpan satu induk dengan beberapa subtugas | Tahap pertama memakai kontrak yang ada dengan **Simpan Tugas** untuk satu kelompok. Batch beberapa tugas induk menjadi kontrak tersendiri bila diperlukan. Server menerbitkan WBS dan bobot dari data yang berhasil disimpan. |
| Perencanaan OPE | `PUT /api/v1/core/ope/{id}/plan` menerima struktur dan tugas sebagai batch | Tabel menggantikan presentasi form. Validasi struktur dan histori memakai jalur yang sama. |
| SPP dan PO | Endpoint dokumen sudah menerima koleksi item. PO juga menerima alokasi per baris. | Pakai payload dan validasi domain existing. Tampilkan kesalahan pada baris dan item alokasi yang tepat. Versi aktif, usulan revisi, kuantitas aktual, dan bukti mengikuti proses modul. |
| Penerimaan, retur, dan file | Penerimaan/retur merupakan mutasi domain. Unggahan file dikirim dan diproses per berkas. | Tampilkan hasil penerimaan sesuai batas dokumen dan versi server. Antrean file tetap menyajikan hasil tiap berkas secara independen dan dapat mencoba ulang berkas yang gagal. |
| Master dan konfigurasi | Organisasi menyimpan satu record. Beberapa pengaturan menyimpan satu koleksi berversi. Impor memakai pratinjau dan penerapan. | Pola B memilih satu record di UI. Penyimpanan koleksi tetap mengirim versi yang sesuai. Hasil impor harus memakai basis pratinjau yang sah. |
| Panel detail dan persetujuan | Daftar terlingkup dan endpoint detail/keputusan per jenis dokumen | Ambil detail setelah pemilihan dan abaikan respons lama jika pengguna memilih item lain. Kirim keputusan dengan versi yang dibaca serta alasan sesuai kontrak. |

Simpan draf di server hanya untuk modul yang memang mendukung draf. Label **Perubahan belum disimpan** membedakan data editor lokal dari hasil simpan yang dikonfirmasi server. Untuk batch RAB, satu baris gagal berarti seluruh perubahan terkait batal. Respons validasi harus memetakan error ke ID stabil yang digunakan editor atau ke indeks payload yang dapat dilacak. Permintaan yang sama mengikuti idempotensi. Konflik versi mempertahankan input agar pengguna dapat membandingkannya dengan data terbaru. Daftar, editor, panel detail, ekspor, dan keputusan memakai scope server masing-masing.

[Standar REST](../API_STANDARDS.md) · [Rute core saat ini](../../routes/engineering-core.php) · [Regulasi peran](../ROLE_PERMISSION_MATRIX.md).

## 5. Tahapan pelaksanaan

| Urutan | Cakupan | Hasil yang harus dibuktikan |
|---|---|---|
| 1 | Shell desktop, RAB, Perencanaan Project | Uji keyboard pada 1366 × 768, input sepuluh item RAB, kesalahan di tengah batch, satu tugas dengan lima subtugas, dan bobot hasil perhitungan server. |
| 2 | SPP, PO/penerimaan/retur, Budget | Uji item parsial dan batas kuantitas. Periksa sumber bukti, harga kosong, versi usang dan perbedaan antara estimasi dan alokasi resmi. |
| 3 | Persetujuan Saya, OPE, dokumen dan penyelesaian | Uji detail yang berubah cepat, link langsung, pemilihan kembali setelah simpan, keputusan beralasan, akses per role dan retry unggah. |
| 4 | Master, Pengguna, Konfigurasi, Laporan, Audit, Notifikasi | Uji edit satu baris, parent organisasi, deaktivasi tanpa mengubah histori, versi konfigurasi, filter, ekspor dan izin lintas organisasi. |

Bukti [tahap 1](../sessions/20261221T080104Z-d662e220-desktop1.md), [tahap 2](../sessions/20261221T082838Z-7db81103-desktop2.md) dan [tahap 3](../sessions/20261221T094439Z-5b43d1a9-desktop3.md) dicatat per rilis. Tahap 2 memakai transaksi dokumen SPP dan PO existing. Penerimaan/retur menyimpan satu item per transaksi dengan tabel saldo dan histori. Plafon tahunan diedit per record. Tahap 3 menampilkan daftar-detail OPE dan antrean persetujuan dengan pilihan URL. Dasar keputusan dibaca dari API sumber dan tombol membuka aksi pada modul sumber. Form OPE memuat lampiran di halaman yang sama. Dokumen dan riwayat PDF memakai tabel pilihan versi. Penyelesaian memiliki navigasi Pengujian/UAT, Temuan, Aset, BAST Project dan Penutupan, dengan form dan aksi per record.

Tahap 4 menerapkan editor master dari baris terpilih, filter organisasi berjenjang, panel pengguna dengan satu tindakan sensitif pada satu waktu, daftar versi konfigurasi dan urutan field PDF. Laporan, audit dan notifikasi memakai pilihan record serta filter URL. Editor koleksi menyimpan versi saat dibuka dan menampilkan konflik agar input dapat ditinjau kembali. [Bukti tahap 4](../sessions/20261221T122634Z-2cba4909-desktop4.md).

Saat menerapkan satu tahap, cari pemanggil komponen serta route lama sebelum menghapusnya. Hapus cabang UI yang sudah diganti dan kehilangan pemanggil dalam tahap yang sama. Endpoint yang masih dipakai workflow aktif atau klien lain mengikuti kontrak kompatibilitasnya.

## Referensi

- E-SPPB Enterprise menampilkan satu header kolom desktop untuk bagian barang, lalu mengulang field dengan posisi yang selaras. Referensi lokal ada pada `/www/wwwroot/e-sppb-enterprise/app/Filament/Resources/SppbHeaders/Schemas/SppbHeaderForm.php` baris 396 dan 437.
- Pola dokumen dengan tabel isian. [Editable Grid ERPNext](https://docs.frappe.io/erpnext/customizing-data-visibility-in-child-table) · [Filament Table Repeater](https://filamentphp.com/docs/5.x/forms/repeater#table-repeaters)
- Pola edit satu record dari baris dan tabel berfilter. [Row Editing MUI](https://mui.com/x/react-data-grid/editing/#row-editing) · [Data Table shadcn/ui](https://ui.shadcn.com/docs/components/data-table)
- Pola daftar dan detail berdampingan. [Flexible Column Layout SAP Fiori](https://learning.sap.com/courses/ui-development-with-sap-fiori/working-with-sap-fiori-design-guidelines_ab11c169-54de-4f51-87b9-f61c8a5198be)

### Penerapan pada tabel isian

Gunakan aturan fokus baris, perataan angka dan ringkasan validasi di [pedoman UI](../DESIGN_SYSTEM.md#pengisian-form-dan-koreksi-per-baris) pada pola A dan B. Di panel detail pola D, terapkan aturan tersebut pada editor yang ada di dalam panel.
