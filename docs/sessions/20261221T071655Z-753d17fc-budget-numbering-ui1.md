# Form Budget Code D29 · 21 Desember 2026

Rilis `2026.12.21-budget-numbering-ui1` menetapkan lingkup kategori dan unit Plant per tahun anggaran saat Administrator memilih Budget Code. Pratinjau format baru dan penyimpanan versi mengirim lingkup D29 yang sama. Form menawarkan format awal `{category} {year}-{sequence}`, panjang urutan dua digit dan nomor mulai 1. Konfigurasi dokumen lain tetap menggunakan pilihan lingkupnya.

Pemeriksaan trial menemukan format efektif v1 `{budget_prefix}{budget_year}-{sequence}`. Lingkupnya sesuai D29, sedangkan formatnya tidak menampilkan kode kategori/unit dan tahun dua digit. Pratinjau baca saja untuk SJA 1, ME, dan tahun 2027 menghasilkan `SJA 12027-01`. Evaluasi ini tidak membuat versi konfigurasi atau menerbitkan nomor pada trial.

Build aktif, TypeScript, format, lint, 79 pemeriksaan SSR, dan Pint lulus. MariaDB privat lulus 3 tes dan 81 assertion. Playwright MCP memeriksa pratinjau ponsel, simpan versi Budget Code pada fixture, pratinjau efektif `ME1 27-01`, dan pilihan lingkup serta pratinjau Project pada desktop. Cache trial memuat versi aplikasi baru. Tidak ada migrasi atau perubahan status roadmap.
