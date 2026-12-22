> **Status:** Keputusan dalam ADR ini adalah rekaman desain historis. Bila berbeda, D31–D41 dan [ADR-041](ADR-041-final-engineering-scope-and-roadmap.md) yang berlaku, pemetaan Sepanjang↔SJA-I yang telah dikonfirmasi pengguna dan ruang lingkup BAST OPE terbaru.

# ADR-039 · Kepemilikan proyek Engineering dan batas pengguna Client

15 Desember 2026. Status: keputusan scope produk; belum diterapkan pada source.

## Keputusan

Project Management dikhususkan untuk pengguna internal Engineering. Setiap proyek yang masuk memiliki pemilik departemen Engineering. Organisasi default Engineering adalah Plant PT Santos Jaya Abadi Sepanjang Plant → Divisi Operational → Departemen Engineering.

Plant default di atas belum dapat dijadikan master lengkap: Kode Plant, Budget prefix dan alamat Sepanjang belum diberikan. Jangan menyamakan Sepanjang dengan SJA-SPJ (PT Santos Jaya Abadi Sidoarjo Plant) atau mengarang kode/alamat. Lokasi pekerjaan proyek merupakan data terpisah dan dapat berada di plant lain.

Client bukan anggota/pemilik Project dan tidak mendapat akses ke daftar, detail atau tab Project. Sesuai D31, Client dapat memiliki akun dengan cakupan terbatas pada OPE miliknya; hak itu tidak membuka Project. Engineering meminta tanggapan, UAT dan tanda tangan Client untuk Project di luar akses Project, lalu mencatat bukti melalui petugas Engineering. BAST tetap memerlukan tanda tangan Client eksternal; gunakan dokumen bertanda tangan yang diunggah/dicatat Engineering.

## Dampak dokumentasi dan implementasi

D30 membatasi Project pada tim internal Engineering, sedangkan D31 mengaktifkan akun Client hanya untuk mengajukan dan melihat OPE sendiri. OPE terpisah dari Project, dan Project Area mengikuti hirarki organisasi. Revisi UI/API/otorisasi, form Project, tab, migrasi relasi/akses, UAT/BAST dan acceptance diperlukan sebelum klaim tersedia. Lihat [ADR-040](ADR-040-ope-project-separation.md).
