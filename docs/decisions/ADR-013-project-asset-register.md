# ADR-013 Register teknis aset proyek

Pembaruan 14 Desember 2026: D16 sudah disahkan. Alokasi nilai dari PO approved, verifikasi nilai dan rekonsiliasi tersedia pada source asset2 melalui [ADR-035](ADR-035-asset-po-value-allocation.md). Pernyataan menunggu D16 di bawah merupakan riwayat baseline teknis; bukan blocker pengesahan ulang.

D07 membatasi register pada aset terkait proyek. Di development, Project Leader yang ditugaskan mencatat apakah proyek terkait aset. Status tidak terkait aset memerlukan alasan. Penetapan memakai versi tersendiri dan menghasilkan jejak audit. Proyek dengan catatan aset mempertahankan status terkait aset.

Petugas Engineering Fixed Asset mengakses proyek yang ditetapkan terkait aset melalui menu Aset Proyek. Daftar proyek untuk pencatatan aset berisi ID, kode, dan nama proyek. WBS dipilih dari proyek yang sama. Role lain yang memiliki izin `assets.view` membaca data melalui cakupan proyek internal mereka. Lampiran, riwayat, pencarian, dan jumlah hasil mengikuti cakupan yang sama.

Register menyimpan kode aset, kategori, nama, lokasi, departemen pengguna, model, nomor seri, tanggal siap digunakan, garansi, dan bukti teknis privat. Kategori sementara dicatat sebagai teks selama master data belum tersedia. Kode unik setelah normalisasi kapitalisasi serta spasi. Modifikasi mempunyai kode pencatatan sendiri dan dapat merujuk aset proyek yang sudah terverifikasi. Identitas aset asal hanya tampil jika proyek asal juga dapat dibaca.

Koreksi pada status teridentifikasi memerlukan alasan dan versi mutakhir. Riwayat menyimpan data teknis sebelum dan sesudah, pelaku, serta waktu. Petugas Fixed Asset yang mencatat atau mengoreksi aset tidak dapat memverifikasi catatan tersebut. Verifikasi memerlukan tanggal siap digunakan yang sudah tercapai dan bukti privat pada aset. Verifikasi mencatat pelaku dan waktu, lalu mengunci catatan teknis beserta lampirannya.

Register teknis ini belum menggunakan nilai PO sebagai biaya aset. Penentuan nilai PO yang memenuhi syarat, batas alokasi biaya, dan rekonsiliasi selisih menunggu D16. Alur BAST dan penutupan proyek akan menggunakan verifikasi teknis aset saat modul terkait tersedia.
