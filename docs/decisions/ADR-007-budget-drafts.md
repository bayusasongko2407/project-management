# ADR-007 Tahun pendanaan dan draf RAB

Pembaruan rab1: persetujuan Manager, snapshot/revisi dan cap+rollup telah diterapkan pada source menurut [ADR-031](ADR-031-rab-approval-and-annual-cap.md). Teks baseline di bawah tidak lagi menjadi alasan menunggu pengesahan D11/D15; migration trial dan acceptance lain tetap terpisah.

Pembaruan kebijakan 14 Desember 2026: [ADR-030](ADR-030-final-financial-and-operational-policy.md) menggantikan baseline yang bertentangan: RAB rollup+cap; Manager menyetujui SPP/PO; Actual Cost berbasis PO tanpa role/posting Finance; Cost Control = Engineering Analyst; Non-PO diizinkan dengan guard. Teks lama di bawah merekam baseline/rancangan sebelumnya, bukan pengesahan alur baru. Implementasi fitur yang belum tersedia masih perlu diselesaikan; tidak perlu membuat role Finance.

Engineering Manager mendaftarkan tahun pendanaan. Engineering Manager dan Engineering Analyst melihat rekap draf proyek yang berada dalam cakupan aksesnya. Project Leader memilih tahun pendanaan dan WBS dari proyek yang ditugaskan. Rekap menghitung baris draf menurut tahun pendanaan masing-masing, sehingga satu proyek dapat memiliki draf yang tersebar di beberapa tahun.

Kode baris bersifat unik per proyek dan tahun pendanaan. Baris memiliki identitas stabil yang terpisah dari isinya pada suatu versi RAB. Versi awal berstatus draf. Baris draf dapat direvisi dengan pemeriksaan versi dan idempotency key. Perubahan mencatat aktivitas dalam audit proyek. Versi yang sudah memasuki status lain dilindungi dari perubahan pada endpoint draf.

Kuantitas memakai empat desimal dan harga satuan IDR memakai dua desimal. Server mengalikan keduanya dengan Brick Math dari dependency Laravel yang sudah dikunci. Subtotal tiap baris dibulatkan `HALF_UP` ke dua desimal sebagai asumsi development. Rekap menjumlahkan subtotal yang tersimpan. Uraian, satuan, dan kategori masih berupa entri teks selama master data disiapkan.

Rekap ini berisi rencana yang masih draf. Kebijakan rollup atau plafon, penetapan anggaran aktif, dan otorisasi persetujuan menunggu keputusan D11 dan D15. Pengadaan, ledger PO, dan realisasi biaya berada pada fase berikutnya.
