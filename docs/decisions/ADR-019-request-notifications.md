# ADR-019 Notifikasi alur permintaan Client

Notifikasi dalam aplikasi mengikuti transisi permintaan yang sudah tersedia pada workflow development. Pengajuan memberi notifikasi kepada petugas berizin verifikasi. Verifikasi dan pelanjutan review memberi notifikasi kepada petugas berizin keputusan. Persetujuan memberi notifikasi kepada petugas registrasi proyek dan pemohon. Pengembalian, penolakan, penundaan, dan registrasi memberi notifikasi kepada pemohon. Penugasan Leader memberi notifikasi kepada Leader yang ditunjuk.

Penerima harus aktif, memiliki izin notifikasi dan akses permintaan saat transaksi berlangsung. Pelaku aksi dikecualikan. Penerima yang perlu mengambil tindakan tidak boleh menjadi pemohon sendiri. Pemeriksaan daftar dan tandai dibaca mengulang cakupan akses dan izin penerima terkini. Notifikasi tersimpan bersama transaksi perubahan permintaan. Kunci unik penerima, permintaan, versi, dan peristiwa melindungi dari duplikasi. Pengulangan API tetap memakai guard idempotensi.

Inbox menyajikan judul permintaan, peristiwa, versi, dan waktu. Riwayat yang masih berada dalam akses pengguna tetap tersedia setelah transisi berikutnya. Konten tambahan dan alasan keputusan dibaca melalui detail permintaan. Pemisahan inbox permintaan, tugas, dan Procurement mengikuti kontrak API yang sudah tersedia. Badge lama pada navigasi masih menghitung pengingat Procurement.

Pekerjaan ini memperluas AC23 dalam paket sumber development. Notifikasi RAB, PO, aset, UAT, dan BAST, SLA produksi, serta acceptance runtime masih terbuka.
