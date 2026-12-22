# M03 — Document Numbering and Budget Code Generator

Pada D45 tahap 4, daftar versi penomoran membuka detail format, ruang reset dan masa berlaku. Administrator dapat menggunakan konfigurasi terpilih sebagai dasar versi baru. Template PDF Ringkasan Project menyediakan tabel pilihan dan urutan field serta detail versi terbit.

## Tujuan

Nomor dokumen diatur melalui menu Admin agar perubahan aturan tidak memerlukan perubahan source. Konfigurasi per jenis dokumen: OPE sementara/resmi, Project sementara/resmi, Budget Code, BAST OPE dan BAST Project.

## Konfigurasi

Admin memilih komponen dan urutannya: kode Plant, Budget prefix Plant, kode Divisi/Departemen, kategori, tahun kalender/tahun Budget, bulan, nomor urut, prefix/suffix tetap, separator dan panjang digit. Komponen opsional per jenis. Admin dapat menentukan nomor awal, scope sequence (global/plant/category/year) dan reset period. Budget Code memakai master Budget prefix dan mapping category/unit; `SJA 5` tidak otomatis berarti digit unit 5 (mapping saat ini memakai unit 4).

Di `/work/configuration?section=numbering`, Administrator dapat melihat contoh sebelum menyimpan definisi, mengatur tanggal efektif UTC, lalu melihat histori versi, aktor dan alasan. Reset bulanan memakai kalender Jakarta. Token `{year}` mempertahankan arti existing per jenis, sementara `{calendar_year}` dan `{budget_year}` menyatakan periode secara eksplisit. Kategori tersedia dari klasifikasi Project atau jenis OPE yang terpilih. Nomor awal berlaku untuk seri baru. Seri yang mencapai batas digit memerlukan versi format dengan digit lebih panjang.

## Penerbitan

Nomor sementara dipakai pada Draft/permintaan sebelum persetujuan. Setelah Manager memutuskan setuju dan PIC Leader ditentukan, aplikasi menerbitkan nomor resmi dengan transaksi/lock/unique constraint. Nomor yang diterbitkan dan kemudian batal tidak dipakai ulang. Revisi/assignment ulang tidak mengubah nomor resmi. Perubahan format hanya berlaku untuk nomor yang diterbitkan setelah konfigurasi baru aktif. Konfigurasi dan nomor menyimpan histori versi.

Sediakan preview sebelum konfigurasi dipakai. Konflik dua penerbit harus menghasilkan nomor berbeda tanpa race; kegagalan approval/assignment tidak boleh meninggalkan nomor resmi tanpa keputusan. Format default nomor masih ditentukan Admin melalui konfigurasi, bukan ditetapkan dalam dokumen ini.

## Status implementasi

Source `2026.12.19-numbering1` menyediakan konfigurasi, pratinjau dan register terbit. Jenis sementara yang belum dikonfigurasi tetap memakai UUID yang sudah didukung aplikasi. Persetujuan OPE/Project memerlukan format resmi yang efektif. Budget Code memakai seri berdasarkan kategori dasar, unit dan tahun penuh serta meneruskan urutan tertinggi dari register yang sesuai. Lihat [AC30](../ACCEPTANCE_CRITERIA.md#ac30--document-numbering) dan [roadmap Fase 3](../ROADMAP_BASELINE.md#fase-3--document-numbering-dan-budget-code-generator).

## Detail desain yang belum final

Lihat [backlog audit A1–A5](../design/AUDIT_DESIGN_BACKLOG.md) untuk pertanyaan, usulan mekanisme, PIC fungsi dan bukti sebelum implementasi. Prinsip keputusan aktif tetap berlaku; usulan bukan kontrak runtime atau izin aktivasi.

PDF Ringkasan Project internal membaca nomor Project dari register penomoran yang sudah ada. Sebelum nomor resmi terbit, pratinjau dan arsip diberi label Draf dengan nomor sementara. Pratinjau, penyimpanan, dan regenerasi tidak memakai seri nomor. Versi template tersedia pada **Konfigurasi → Template PDF Project**. [Cakupan dan bukti](../sessions/20261220T093104Z-b8282163-project-summary.md).
