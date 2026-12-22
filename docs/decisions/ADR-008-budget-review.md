# ADR-008 Pengajuan dan review RAB proyek

Pembaruan rab1: persetujuan Manager, snapshot/revisi dan cap+rollup telah diterapkan pada source menurut [ADR-031](ADR-031-rab-approval-and-annual-cap.md). Teks baseline di bawah tidak lagi menjadi alasan menunggu pengesahan D11/D15; migration trial dan acceptance lain tetap terpisah.

Project Leader yang ditugaskan mengajukan draf berisi setidaknya satu baris. Pengajuan memindahkan versi ke `under_review` dan mengunci barisnya. Perubahan baris draf, pengajuan, dan review memeriksa versi. Mutasi per proyek mengambil kunci proyek sebelum mengubah versi dan baris.

Engineering Analyst memiliki antrean review. Analyst dapat merekomendasikan versi ke `pending_approval` atau mengembalikannya ke `revision_required` dengan alasan. Pengusul tidak dapat meninjau sendiri walaupun memiliki kedua peran. Riwayat menyimpan pelaku, waktu, keputusan, catatan, dan versi. Detail catatan tersedia pada riwayat RAB bagi pembaca dengan akses anggaran proyek.

Leader dapat membuat draf baru dari versi terakhir yang dikembalikan. Sistem menyalin isi dan nilai baris serta menghubungkan draf ke versi sebelumnya. ID baris anggaran yang stabil dipertahankan, sedangkan baris pada versi lama tetap terkunci. Rekap tahunan yang ada tetap menjumlahkan baris berstatus draf saja.

Rekomendasi Analyst menunggu keputusan persetujuan. Otorisasi, plafon tahunan, perubahan anggaran aktif, dan revisi setelah persetujuan masih memerlukan tahap lanjutan sesuai D11 dan D15.
