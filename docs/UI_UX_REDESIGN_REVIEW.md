# Review dan arah perbaikan UI/UX Engiboard

> **Arsip historis:** review ini menilai source sebelum ux1 pada 14 Desember 2026, dengan route/komponen `/engineering` yang kini telah dihapus. Daftar temuan dan rekomendasi bukan gambaran UI aktif. Untuk stack, pola, kebutuhan dan workflow terkini gunakan [pedoman UI/UX aktif](DESIGN_SYSTEM.md); [laporan ux1](UI_UX_IMPLEMENTATION_REPORT.md) hanya merekam pekerjaan saat itu.

Tanggal: 14 Desember 2026. Status awal: hasil tinjauan source dan riset referensi sebelum implementasi. Laporan awal ini tidak mengubah aplikasi/database. Setelah persetujuan pengguna, cakupan source diterapkan pada ux1; lihat [laporan implementasi](UI_UX_IMPLEMENTATION_REPORT.md). Pemeriksaan ini belum mencakup observasi browser publik, ukuran elemen aktual, atau pengujian pengguna.

## Temuan pada implementasi

| Temuan yang dapat ditelusuri | Dampak pada pengguna | Perbaikan yang disarankan |
| --- | --- | --- |
| Detail proyek merender perencanaan, RAB, SPP, penerimaan, aset, pengujian, dan serah terima secara berurutan sesuai akses di resources/js/pages/engineering/index.tsx. | Halaman panjang dan aktivitas utama sulit ditemukan, terutama akun multi-peran. | Halaman detail proyek dengan bagian bertab sesuai tujuan kerja; hanya bagian aktif dimuat. |
| Sidebar berisi daftar datar hingga 16 tujuan, difilter permission. | Hubungan antara proyek, RAB dan pengadaan kurang terlihat. | Kelompok menu berdasarkan pekerjaan; RAB proyek berada dalam konteks proyek, anggaran tahunan tetap pada lingkup portofolio. |
| Navigasi modul dan proyek disimpan pada state tab/selectedProject, tanpa URL khusus tiap tujuan. | Posisi kerja sulit dibuka ulang, dibagikan, atau dipulihkan dengan tombol Back/refresh. | URL untuk daftar, detail proyek, tab, filter dan halaman; izin tetap diperiksa server. |
| mutate() mengosongkan selected dan selectedProject setelah penyimpanan. | Pengguna kehilangan konteks dan perlu memilih proyek lagi. | Tetap di detail/tab yang sama; perbarui data dan versi dari server, tampilkan umpan balik tindakan yang spesifik. |
| Daftar akun, pengaturan departemen, formulir akun baru dan formulir perubahan memakai halaman yang sama. | Aktivitas membaca dan mengedit bercampur, halaman memanjang. | Daftar dengan pencarian/filter dan satu tombol tambah; form panjang pada halaman khusus, aksi singkat pada dialog/panel samping. |
| Helper API meratakan seluruh errors menjadi satu pesan Error. | Pengguna sulit mengetahui kolom mana yang harus diperbaiki. | Error per kolom dan ringkasan error; pertahankan input yang valid dan fokuskan kolom terkait. |
| Prasyarat WBS sebelumnya tersembunyi bersama tombol; ui8 baru menambah petunjuk teks. | Pengguna dapat menganggap fitur hilang saat sebenarnya menunggu aktor lain. | Kartu status/tindakan berikutnya yang menampilkan prasyarat, siapa yang bertindak, dan cara melanjutkan. |

Sumber historis: `resources/js/pages/engineering/index.tsx` dan `resources/js/components/engineering/project-planning.tsx` telah dihapus. Helper REST yang masih aktif adalah `resources/js/api/engineering.ts`. Gunakan [design system aktif](DESIGN_SYSTEM.md) dan periksa source saat ini sebelum mengulang audit.

Jumlah baris bukan ukuran kualitas UX; temuan di atas didasarkan pada perilaku komponen dan navigasi. Klaim kontras, ukuran font, dan tampilan perangkat harus diverifikasi di browser.

## Referensi yang dipilih

| Referensi resmi | Bagian yang sesuai | Penerapan yang diusulkan |
| --- | --- | --- |
| [WorkDo Projects](https://workdo.io/documents/project-workdo-dash-saas-add-on-guide/) | Dashboard proyek dengan kartu ringkasan dan bagian tugas/proyek. | Arah visual utama sesuai keputusan proyek sebelumnya: ringkasan singkat, hierarki informasi, jarak dan pengelompokan. Tidak menyalin branding/aset atau modul pembayaran. |
| [OpenProject: hierarki pekerjaan](https://www.openproject.org/docs/user-guide/work-packages/work-package-relations-hierarchies/) | Hubungan induk-anak dan pengelolaan hierarki pekerjaan. | WBS berbentuk hierarki yang dapat dibuka/tutup, aksi tambah anak dekat node, serta hubungan tugas yang jelas. Aturan bisnis Engiboard tetap berlaku. |
| [IBM Carbon: data table](https://www.carbondesignsystem.com/building-blocks/core/components/data-table/guidelines) | Toolbar pencarian/filter/tindakan, pengurutan, pengungkapan detail dan pagination. | Pola tabel yang sama untuk permintaan, proyek, pengguna, SPP dan PO. Kontrol berukuran konsisten, menu aksi sekunder, angka rata kanan. |
| [GOV.UK: complete multiple tasks](https://design-system.service.gov.uk/patterns/complete-multiple-tasks/) | Pengelompokan tugas, urutan dan status penyelesaian transaksi yang panjang. | Jelaskan tahap aktif, prasyarat dan penanggung jawab; jangan memaksa tahapan paralel menjadi satu urutan palsu. |

Referensi menjadi panduan pola, bukan penggantian stack. Implementasi tetap memakai Laravel, Inertia, React dan primitive shadcn yang sudah ada. Tampilan disatukan melalui token yang sama, bukan menempelkan empat gaya berbeda. WorkDo tetap arah visual, sedangkan referensi lain membantu interaksi spesifik.

## Struktur halaman proyek yang diusulkan

Header tetap menampilkan breadcrumb, kode/nama proyek, status dan penanggung jawab. Di bawahnya terdapat kartu tindakan berikutnya, lalu bagian kerja yang terpisah:

```text
Proyek / PRJ-001
Instalasi mesin                    Status: Survei
Leader: [nama]                     Menunggu: Client

Langkah berikutnya
Client pemilik proyek mengonfirmasi ruang lingkup.

Ringkasan | Perencanaan | RAB | Material | Penyelesaian | Dokumen

Perencanaan
WBS | Tugas | Milestone
[Tambah WBS: belum tersedia]  Membutuhkan konfirmasi ruang lingkup.
```

Ini sketsa struktur, bukan tampilan aplikasi yang sudah dibuat. Label/tindakan harus mengikuti data dan scope server. Aksi tanpa permission tetap tidak ditawarkan. Untuk aksi milik pengguna yang sementara terkunci oleh prasyarat, tampilkan keadaan terkunci dan penjelasan yang terlihat, bukan tooltip saja.

Perencanaan berisi WBS/tugas/milestone. Material berisi SPP/PO/penerimaan sesuai izin. Penyelesaian berisi aset/pengujian/UAT/BAST sesuai cakupan peran. Jika rincian suatu bagian terlalu besar, gunakan halaman/subbagian terfokus. Anggaran tahunan dan antrean review lintas proyek tetap memiliki halaman portofolio tersendiri.

## Prioritas pelaksanaan

- [ ] P0: Tetapkan struktur navigasi dan URL; buat wireframe desktop/mobile untuk daftar proyek, detail proyek, WBS/RAB dan akun.
- [ ] P0: Uji prototipe alur Client konfirmasi scope → Leader menambah WBS → menyusun draf RAB. Periksa apakah pengguna memahami aktor dan prasyarat tanpa bantuan chat.
- [x] P1: Refaktor daftar/detail proyek, tab kerja, breadcrumb, dan persistensi konteks setelah simpan. Muat hanya data bagian yang sedang digunakan.
- [x] P1: Rapikan WBS menjadi hierarki; pisahkan form tambah/ubah dari daftar; pertahankan validasi siklus, kode dan scope.
- [x] P1: Rapikan administrasi pengguna: daftar terfokus, halaman pembuatan akun dan dialog aksi dengan konteks akun yang jelas.
- [x] P2: Terapkan pola tabel/form/error/status yang sama pada RAB, SPP, PO, aset, pengujian dan BAST.
- [x] P2: Tata dashboard per peran dengan pekerjaan yang perlu ditindaklanjuti dan tautan ke data terkait. Tinjau patch Pekerjaan Saya yang belum terintegrasi sebelum menggunakannya.
- [ ] P3: Uji browser, keyboard, ponsel dan tugas pengguna lintas peran; perbaiki berdasarkan temuan sebelum memperluas redesign.

Urutan awal yang disarankan: **daftar/detail proyek → WBS/RAB → pengguna → modul operasional lain**. Perubahan tampilan tidak mengubah D11/D15/D16/D17, scope API, atau mengaktifkan approval/posting produksi.

## Kriteria review hasil

- Pengguna mengetahui proyek aktif, status, tindakan berikutnya dan aktor yang bertanggung jawab.
- Leader dapat menemukan WBS serta memahami kondisi terkunci pada status Survei.
- Client dapat menemukan tindakan konfirmasi ruang lingkup.
- Menyimpan survei/WBS/RAB tidak menutup konteks proyek yang sedang dikerjakan.
- Back, refresh dan tautan langsung mempertahankan tujuan halaman; filter/page dapat dipulihkan.
- Form menempatkan error di kolom terkait, menjaga isian valid, dan membedakan batal/simpan/tindakan berisiko.
- Tampilan diuji pada desktop dan ponsel, termasuk navigasi keyboard dan penanda fokus.
- Uji tugas mencakup Client, Leader, EA/Analyst dan Administrator dengan akun terpisah. Draf/review RAB diuji tanpa mengasumsikan persetujuan finansial final.

Pada saat laporan riset awal dibuat belum ada perubahan kode/tes. Implementasi berikutnya beserta bukti aktual dicatat pada laporan ux1. Tidak ada dependency baru atau migrasi. Checklist desain ini tidak menambah capaian roadmap implementasi 22/44.

Status P0: struktur navigasi/URL telah diterapkan; sketsa tekstual di atas menjadi arah implementasi. Wireframe visual desktop/mobile dan uji prototipe pengguna terpisah belum dilakukan. P3 browser/keyboard/ponsel tetap terbuka, bukan dianggap lulus melalui SSR.
