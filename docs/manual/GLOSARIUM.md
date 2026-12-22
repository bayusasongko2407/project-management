# Glosarium dan status penting

[Indeks manual](README.md)

| Istilah | Arti dalam Engiboard |
| --- | --- |
| EA | Engineering Administration, mengurus transaksi/dokumen proyek; berbeda dari Administrator sistem |
| Analyst / Cost Control | Engineering Analyst; bukan role Finance |
| FA | Engineering Fixed Asset, petugas aset proyek |
| OPE (Order Permintaan Engineering) | Record permintaan Client kepada Engineering; terpisah dari Project dan tidak otomatis membuat Project |
| Client Request | Nama workflow lama pada source; bukan OPE target tanpa pemetaan/migrasi yang disetujui |
| Scope / kriteria penerimaan | Ruang lingkup dan ukuran hasil yang dikonfirmasi Client sebelum perencanaan |
| WBS | Struktur rincian pekerjaan; tugas berada pada bagian paling bawah |
| RAB / B | Rencana anggaran proyek; B pada KPI adalah alokasi RAB approved menurut tahun |
| Cap / rollup | Batas tahunan perusahaan / jumlah RAB proyek approved; bukan dua anggaran yang dijumlahkan |
| SPP / P | Dokumen kebutuhan barang/jasa / pending exposure informatif yang belum tercakup biaya PO |
| Pemenuhan SPP | Kuantitas kebutuhan yang sudah dialokasikan ke PO; tidak sama dengan barang diterima |
| PO / actual A | Dokumen pembelian resmi; actual mengikuti versi biaya PO yang disetujui |
| Available | B−A; PO yang sama tidak dikurangkan lagi sebagai commitment tambahan |
| Forecast | A+P; jika estimasi item belum lengkap, proyeksi penuh belum diketahui |
| Receipt / retur | Penerimaan / pengembalian yang harus diverifikasi; tidak menambah actual cost kedua |
| Penerimaan net | Penerimaan terverifikasi dikurangi retur terverifikasi |
| UAT | User Acceptance Test: Client menilai hasil terhadap kriteria penerimaan |
| Punch list / NCR | Daftar temuan/perbaikan; kritis memblokir alur yang terkait, minor mempunyai PIC/tenggat |
| BAST | Berita Acara Serah Terima seluruh proyek; bukan dokumen receipt parsial |
| PDF kanonis | PDF sumber yang dibekukan saat rilis dan menjadi dasar persetujuan/perbandingan |
| Consent / hash | Pernyataan persetujuan eksplisit / sidik isi file untuk memastikan dokumen tepat |
| DoA | Delegasi Otoritas; source saat ini hanya untuk keputusan RAB antar Manager yang sah |
| PIC | Penanggung jawab pekerjaan atau kewajiban yang ditetapkan |
| Pengecualian penutupan | Kewajiban terbatas yang boleh tersisa dengan persetujuan Manager dan bukti; bukan penghapusan kewajiban |
| Snapshot / versi | Rekaman data pada suatu kejadian / penanda perubahan untuk mencegah tindakan terhadap data lama |
| Audit | Catatan siapa melakukan apa dan kapan; akses menurut peran dan cakupan |

## Status yang sering ditemui

Status berlaku per jenis dokumen. Dua label yang sama pada modul berbeda tidak berarti mempunyai kewenangan/tindakan sama.

| Modul | Kode yang mungkin ditampilkan | Makna praktis |
| --- | --- | --- |
| Permintaan | draft, submitted, verified | Draf Client, dikirim, kelengkapan diverifikasi EA |
| Permintaan | revision_required, on_hold, approved, rejected | Perlu perbaikan, ditunda, disetujui, ditolak |
| Proyek | initiated, survey, planning | Baru terdaftar, survei/scope, dapat direncanakan setelah konfirmasi |
| Proyek | handed_over, closing, closed | BAST diarsipkan, pengajuan penutupan, penutupan disetujui |
| Laporan tugas | pending_review, verified/returned pada riwayat | Menunggu, diterima, atau perlu perbaikan; tugas selesai setelah progres 100% terverifikasi |
| RAB | under_review, pending_approval, approved | Review Analyst, keputusan Manager, budget disetujui |
| SPP | registered, submitted_to_procurement, cancelled | Tercatat, sudah diserahkan, dibatalkan; approval isi merupakan informasi terpisah |
| Pemenuhan SPP | waiting, partial, full | Belum, sebagian, seluruh kebutuhan dialokasikan |
| Penerimaan/retur | pending_review, verified, rejected | Hanya verified berpengaruh pada saldo fisik |
| Usulan biaya PO | pending, approved, rejected | Menunggu keputusan, berlaku setelah disetujui, ditolak |
| Aset teknis | identified, verified | Teridentifikasi dan telah diverifikasi teknis |
| Nilai aset | unallocated, pending_verification, verified | Belum dialokasikan, perlu pemeriksaan nilai, nilai terverifikasi |
| Rekonsiliasi aset | source_changed, overallocated, invalid_source | Basis berubah, melebihi sumber, sumber tidak sah/tidak cocok |
| UAT | submitted, passed, failed | Menunggu Client, lulus, belum lulus |
| Temuan | open, pending_review, resolved | Terbuka, perbaikan menunggu review, selesai terverifikasi |
| BAST draf | requested, draft, revision_required, leader_verified | Handover diajukan, draf, perlu revisi, teknis diverifikasi |
| Rilis BAST | released, abandoned, archived | Rilis aktif, dikembalikan/digantikan alurnya, diarsipkan |
| Penutupan | submitted, approved, returned | Pengajuan, disetujui, dikembalikan |
| Kewajiban | pending, pending_review, fulfilled | Terbuka, penyelesaian menunggu review, selesai terverifikasi |

Ini kamus status yang relevan, bukan instruksi untuk mengubah status secara manual. Tidak semua status rancangan historis telah mempunyai tombol transisi pada source. Gunakan tindakan resmi yang tersedia.
