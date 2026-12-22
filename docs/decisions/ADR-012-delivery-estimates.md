# ADR-012 Estimasi tiba per alokasi PO

Engineering Analyst dengan izin `delivery.track` mencatat tanggal estimasi tiba untuk satu alokasi PO. Jika PO digunakan beberapa proyek, setiap alokasi dapat memiliki estimasi sendiri. Member, Leader, EA, dan Analyst membaca estimasi serta riwayat sesuai cakupan akses pengiriman proyek yang sama dengan penerimaan barang.

Setiap perubahan menyimpan versi, tanggal estimasi, catatan opsional, pelaku, dan waktu. Versi awal adalah 0. Estimasi dapat ditarik dengan mengosongkan tanggal pada versi terkini. Tanggal yang diisi setidaknya tanggal terbit PO. Catatan eksternal bisa dicatat setelah tanggal estimasi berlalu. Riwayat dan audit dipertahankan. Kunci idempotensi dan kunci baris proyek melindungi perubahan bersamaan.

Alokasi ditandai terlambat jika tanggal estimasi lebih awal daripada tanggal saat ini di Asia/Jakarta dan masih ada sisa setelah penerimaan serta retur terverifikasi. Ketika penerimaan terverifikasi menutup sisa, tanda terlambat hilang. Retur dapat membuka kembali sisa dan tanda terlambat. Estimasi yang ditarik tetap muncul dalam riwayat. Kuantitas penerimaan, nilai PO, dan status posting mengikuti alur masing-masing.
