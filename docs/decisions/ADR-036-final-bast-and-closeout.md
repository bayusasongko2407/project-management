# ADR-036 · BAST final dan penutupan dengan pengecualian

Status: diterapkan pada source handover1, 15 Desember 2026. Dasar: D14, D17, D24 pada [register keputusan](../DECISIONS.md), klarifikasi pengguna sesi target 28–30; mengungguli baseline parsial/penandatangan yang bertentangan. [ADR-015](ADR-015-bast-draft-preparation.md) tetap berlaku untuk persiapan draf.

## Keputusan

BAST mencakup proyek penuh. Leader memverifikasi teknis; Manager yang bukan pengaju/penyusun/peninjau menerbitkan PDF. Manager dan Client eksternal adalah penandatangan wajib; sesuai D30, Client tidak memakai akun atau persetujuan in-app. Tanda tangan/penerimaan Client dilakukan di luar aplikasi dan dokumennya diunggah/dicatat Engineering. Fixed Asset yang ditunjuk mengetahui bila terkait aset. Penerimaan barang parsial tetap di modul penerimaan.

Rilis membekukan scope, UAT, aset, pihak, temuan minor dan tenggat. PDF kanonis dibuat dari HTML yang di-escape menggunakan wkhtmltopdf lokal. Tidak mengambil URL/gambar pengguna, JavaScript atau file lokal. SHA-256 PDF dan snapshot tersimpan; isi PDF tidak ditulis ulang setelah persetujuan.

Dua jalur terpisah sejak rilis:

- Dalam aplikasi: Manager memberi persetujuan internal eksplisit dengan kata sandi saat ini, versi dan hash PDF tepat. FA memberi acknowledgment jika berlaku. Client tidak memiliki akun; jalur persetujuan in-app Client tidak termasuk scope D30.
- Unggah: petugas Engineering yang berwenang mengunggah PDF bertanda tangan Manager+Client eksternal. EA lain dari pengunggah memeriksa kelengkapan tanda tangan dan kesamaan isi terhadap PDF kanonis. Engineering mencatat penerimaan Client dan FA mengetahui berdasarkan hash PDF unggahan. Pemeriksaan ini attestasi internal manusia; tidak membuktikan validitas sertifikat PSrE secara otomatis.

EA mengarsipkan PDF final dan bukti audit JSON setelah prasyarat diperiksa ulang. Retensi minimal sepuluh tahun; tidak ada API penghapusan arsip. Arsip lama tetap dapat dibaca ketika koreksi formal menghasilkan versi baru, dengan pointer supersedes. Manager dapat membuka revisi formal setelah arsip dan sebelum penutupan. Arsip bukan WORM/backup luar server; konfigurasi backup dan uji pemulihan tetap pekerjaan operasional.

BAST bersyarat hanya minor dengan PIC aktif dan tanggal jatuh tempo. Tenggat disepakati saat rilis paling lambat 14 hari dari rilis dan dibekukan; tidak diperpanjang oleh penerimaan yang lebih lambat. Ini tetap berada dalam maksimum 14 hari sejak penerimaan yang disahkan pengguna. Temuan kritis memblokir rilis/persetujuan/arsip/penutupan.

## Penutupan D24

Arsip mengubah proyek menjadi handed_over, bukan closed. Leader aktif mengajukan pemeriksaan dan seluruh pengecualian. Manager berbeda dari pengaju memutuskan dengan kata sandi/alasan; Analyst/EA/FA tidak wajib memeriksa. Versi proyek dan hash basis diperiksa ulang di dalam lock proyek.

Seluruh kebutuhan SPP, pengiriman/retur dan keputusan biaya PO harus selesai atau dibatalkan. Ledger tidak cocok, aset belum diverifikasi teknis, sumber aset tidak sah atau alokasi melebihi sumber tetap memblokir. Pengecualian hanya minor yang memenuhi tenggat, administrasi tindak lanjut Procurement, dokumen pelengkap non-BAST, serta finalisasi administrasi/nilai aset. Tidak ada pengecualian untuk hilangnya PDF/bukti arsip final.

Setiap pengecualian wajib alasan, PIC aktif terlingkup, tenggat dan bukti privat proyek yang sama. Bukti diperiksa integritasnya pada pengajuan/keputusan. Manager menyetujui daftar utuh; perubahan basis mengharuskan pengembalian/pengajuan ulang. Dokumen lengkap adalah pernyataan Leader karena katalog dokumen pelengkap wajib belum ditentukan; aplikasi tidak mengarang katalog tersebut.

Setelah closed, hanya kewajiban disetujui yang dapat ditindaklanjuti oleh PIC/Manager dengan catatan dan bukti baru. Manager memverifikasi penyelesaian orang lain. Minor terlebih dahulu diperbaiki Member dan diverifikasi Leader melalui modul temuan. Reassignment minor tidak memperpanjang tenggat; perubahan teknis aset atau transaksi SPP/PO/penerimaan baru tetap diblokir. Alokasi/verifikasi nilai aset diizinkan terbatas pada pengecualian aset terkait. Penyelesaian administrasi tidak otomatis memverifikasi nilai aset atau mem-posting actual.

## Implementasi dan batas

Delapan tabel baru untuk rilis/persetujuan/event/arsip dan pengajuan/kewajiban/event/tindak lanjut, foreign key restrict, unique versi dan lock proyek. Tidak mengubah data lama menjadi persetujuan/arsip palsu. API final Client hanya rilis proyek sendiri; akses draf internal tetap terpisah. Pure Member hanya melihat bukti/kewajiban miliknya. Semua mutasi memakai guard idempotensi existing dan upload dipindai privat.

Tanpa role/posting Finance; actual berbasis PO tetap mengikuti ADR-034. BAST tidak menambah atau membalik ledger biaya. Produksi tetap dibatasi middleware existing. Penerapan schema/permission pada trial memerlukan instruksi terpisah. Bukti QA dan batas browser/FPM: [laporan implementasi](../HANDOVER_IMPLEMENTATION.md).
