# ADR-023 Workspace Engiboard dan identitas checkout

Halaman pembuka memakai identitas Engiboard dan mengarahkan pengguna ke login atau workspace. Login menggunakan label Bahasa Indonesia dan alur Fortify yang sudah tersedia.

Workspace engineering/index dan engineering-dashboard memakai satu shell khusus Engiboard. Pemilihan layout Inertia mengecualikan kedua halaman dari shell starter, karena shell starter sebelumnya membungkus navigasi internal aplikasi sehingga pengguna melihat dua navigasi. Halaman pengaturan tetap memakai shell starter dengan merek Engiboard dan tautan kembali ke workspace.

Sidebar desktop mengikuti permission yang sudah dipakai modul sebelumnya. Navigasi seluler memakai komponen Sheet starter untuk fokus keyboard, Escape, dan pembukaan menu. Menu menutup setelah modul dipilih. Administrator mendapat tindakan pengelolaan pengguna dan penjelasan peran akun. Akses bisnis tetap mengikuti permission dan penugasan pada API.

GET /me menambahkan application_version opsional. Footer membandingkan versi tampilan dengan versi server, agar checkout lama dapat dikenali. Versi UI ini adalah 2026.12.14-ui1. Field tidak menyertakan path server atau informasi konfigurasi privat.

Bootstrap memodifikasi starter asli terlebih dahulu, lalu menyalin overlay UI. Urutan ini menjaga pemeriksaan marker registration milik starter dan memungkinkan halaman welcome/login diganti melalui source package. Pengujian dengan git archive commit starter yang dipin membuktikan urutan patch dan overlay berhasil.

Skrip serve/provision memilih project/dev sebagai default bila checkout tersebut tersedia. Direktori lama tetap dapat dipilih dengan argumen eksplisit. Startup mencetak direktori yang dipakai. Perubahan ini membantu memastikan URL trial memakai source yang dimaksud.

Aset baru dipasang dengan mempertahankan berkas ber-hash sebelumnya dan mengganti manifest sesudah berkas baru tersedia. Source sebelumnya disimpan secara privat. Perubahan ini tidak memerlukan migrasi database. Pengujian browser nyata tetap diperlukan untuk acceptance visual.
