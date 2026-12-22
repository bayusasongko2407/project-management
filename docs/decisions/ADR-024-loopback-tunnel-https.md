# ADR-024 · HTTPS pada origin Cloudflare Tunnel lokal

Status: keputusan implementasi pengembangan, 14 Desember 2026. Tidak mengubah keputusan bisnis atau kesiapan produksi.

Browser pengguna melaporkan mixed content untuk font, CSS, script, dan navigasi dari HTTPS ke HTTP. Log server menunjukkan mode lokal. APP_URL tersimpan masih localhost dan trusted proxy sebelumnya bergantung pada flag proses ENGINEERING_TUNNEL_HTTPS yang hanya diberikan saat argumen tunnel digunakan.

bootstrap/app.php kini selalu menerima X-Forwarded-Proto dari 127.0.0.1 dan ::1. Header host, port, dan alamat dari proxy tidak ditambahkan sebagai tepercaya. Header scheme dari alamat remote lain diabaikan. HTTP langsung tanpa header tetap tersedia. Ini mengikuti [konfigurasi trusted proxies Laravel](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies) dan API framework yang terpasang.

scripts/configure-dev-tunnel.php mengatur lima nilai nonrahasia pada environment local: APP_URL, ASSET_URL, SANCTUM_STATEFUL_DOMAINS, SESSION_SECURE_COOKIE, SESSION_DOMAIN. Penulisan atomik memakai mode 0600. Skrip menolak URL non-HTTPS, environment selain local, dan berkas symlink. Kredensial dan konfigurasi database tidak diubah. Bootstrap source tidak lagi ditulis ulang ketika server dijalankan.

Launcher memakai argumen origin eksplisit atau DEV_TUNNEL_URL terlebih dahulu, kemudian APP_URL HTTPS yang tersimpan. Proses server lama perlu dijalankan ulang agar memakai environment baru. Database dan origin tunnel tidak dipindahkan atau dimigrasikan.

Entry dashboard legacy kini mengekspor workspace engineering/index dan dikecualikan dari wrapper starter, sama seperti engineering-dashboard. Rute aktif dashboard tetap mengembalikan komponen engineering-dashboard; tes Inertia memverifikasinya. Versi server menjadi 2026.12.14-ui2.

Tes regresi mencakup aset HTTPS melalui proxy loopback, redirect login HTTPS pada IPv6 loopback, penolakan spoof scheme dari remote lain, pengabaian forwarded host, dan HTTP lokal. Acceptance browser publik tetap memerlukan browser pengguna serta proses origin yang dapat diakses.
