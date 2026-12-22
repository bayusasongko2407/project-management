# ADR-018 Departemen, MFA, perbandingan RAB, dan notifikasi tugas

Departemen memiliki kode tetap, nama, status aktif, dan versi. Administrator dapat membuat dan menonaktifkan departemen melalui izin yang sudah tersedia. Migrasi menghubungkan nama departemen pengguna lama ke master dengan normalisasi huruf. Nama pada permintaan dan proyek terdahulu tetap menjadi snapshot historis. Form akun baru memilih departemen aktif. Pemanggil API lama tetap dapat mengirim nama departemen, dengan penolakan jika nama itu cocok dengan master yang sudah nonaktif.

MFA mengikuti alur Fortify yang terpasang. Konfigurasi development ENGINEERING_MFA_ROLES berisi daftar role yang diwajibkan, dipisahkan koma. Default kosong sampai kebijakan peran disepakati. Contoh untuk fixture adalah administrator,engineering_manager. Sesi perlu bukti tantangan Fortify yang berhasil. Token untuk peran tersebut diterbitkan setelah tantangan dan memuat bukti yang terikat pada akun, versi akun, dan secret MFA. Token lama ditolak saat kewajiban diterapkan. Penghapusan atau penggantian secret membatalkan bukti. Konfigurasi role produksi masih perlu disepakati.

Ringkasan versi RAB menyertakan total versi asal dan selisih desimal dari snapshot yang sedang dibaca. Filter tahun diterapkan ke kedua total. Otorisasi persetujuan dan aturan plafon tetap menunggu D11/D15.

Notifikasi tugas tersimpan dalam transaksi mutasi tugas untuk penugasan, pengajuan laporan, verifikasi, dan pengembalian. Pengulangan memakai guard idempotensi yang sama. Inbox dan tandai dibaca selalu memeriksa penerima serta penugasan dan keanggotaan terkini. Pergantian Leader dan pencabutan anggota mengubah visibilitas. Notifikasi ditampilkan dalam panel tugas pada tab Notifikasi. Badge yang sudah tersedia menghitung pengingat Procurement. Notifikasi request, RAB, PO, aset, UAT, dan BAST masih perlu dikembangkan.

D16 dan D17 masih menghalangi finalisasi biaya PO, alokasi nilai aset, KPI finansial, serta SOP BAST. Perubahan ini berlaku pada paket development.
