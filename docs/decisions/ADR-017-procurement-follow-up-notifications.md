# ADR-017 — Pengingat tindak lanjut Procurement

- Status: diterima untuk slice operasional source package
- Tanggal: 2026-12-12

## Konteks

AC23 meminta pengingat tindak lanjut yang mengikuti tanggal jatuh tempo, deduplikasi pada retry, dan tidak membuat tindakan otomatis kepada Procurement eksternal. Siklus notifikasi seluruh alur M10 belum dapat diselesaikan sekaligus dan SOP SLA produksi belum disetujui.

## Keputusan

- Slice ini hanya mengingatkan Analyst tentang SPP yang sudah diserahkan, masih memiliki item dengan kebutuhan tersisa, dan tanggal tindak lanjut terkini sudah jatuh tempo menurut zona waktu Asia/Jakarta. Query yang sama dengan laporan umur SPP menentukan jadwal dan scope.
- Penerima adalah setiap akun Analyst aktif dengan permission notifikasi pribadi dan tindak lanjut Procurement yang masih memiliki akses proyek/SPP terkait. API daftar dan tandai dibaca memeriksa penerima, permission, scope terkini, dan status due terkini.
- Jadwal source default berjalan setiap hari pukul 08.00 WIB. Kunci unik penerima/peristiwa mencegah duplikasi ketika command diulang. Jadwal default ini untuk development; persetujuan cadence/SLA produksi masih diperlukan.
- Notifikasi disimpan sebagai in-app reminder. Tidak ada email atau perubahan terhadap Procurement eksternal. Notifikasi lama tidak ditampilkan setelah log terbaru memindahkan jadwal atau item telah terpenuhi.
- Command hanya menulis di environment local/testing saat workflow development aktif. Production tetap diblokir sesuai guardrail source.
- Read status adalah satu-satunya perubahan pada baris notifikasi. Catatan peristiwa dan dedupe key tidak dihapus.

## Konsekuensi

Pengingat hanya mencakup peristiwa jatuh tempo tindak lanjut Procurement. Pemberitahuan request, RAB, PO, delivery, UAT, aset, dan BAST belum termasuk. Penerapan produksi memerlukan antrean, scheduler, observability, retention/privacy review, uji MariaDB, dan persetujuan cadence serta SLA.
