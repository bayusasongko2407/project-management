---
name: engineering-laravel-inertia
description: Implement or debug Engiboard Laravel backend and Inertia page integration, including validation, authorization and shared REST business actions.
---
# Laravel dan Inertia Engiboard

## Sebelum bekerja
Baca [panduan aktif](../../../AGENTS.md), [indeks skill](../../../SKILL.md), [standar API](../../API_STANDARDS.md) dan [ADR-003](../../decisions/ADR-003-api-contract.md). Path relatif dihitung dari direktori skill ini. Ikuti protokol satu penulis dan keputusan terbaru; skill ini tidak menggantikan aturan bisnis.

## Cara kerja
- Periksa composer.json/composer.lock dan package.json/package-lock.json untuk versi aktual. Gunakan dokumentasi sesuai versi Laravel/Inertia terkunci; jangan menyalin pola Inertia versi lama tanpa memeriksa API.
- Inertia menyediakan shell halaman; operasi bisnis memakai REST /api/v1 yang sama dengan klien mobile. Telusuri route, controller, Form Request, Resource dan action/service existing sebelum menambah jalur baru.
- Tempatkan aturan bisnis pada action/service bersama, validasi pada Form Request, dan otorisasi pada Policy serta query scope server. Props Inertia, daftar, relasi, download dan export hanya memuat data yang boleh dilihat aktor; tombol tersembunyi bukan otorisasi.
- Pertahankan Fortify/Sanctum dan Spatie Permission existing, CSRF sesi web dan kontrak token API. Jangan membuat auth baru atau bypass bisnis Administrator.
- Untuk workflow berversi, pertahankan transaction, idempotensi, version fence dan urutan lock existing. Jalankan efek eksternal sesuai pola commit existing; jangan mengirim efek ganda pada replay/retry.
- Gunakan eager loading dan pagination terlingkup; evaluasi query tambahan bila props atau relasi diperluas. Pertahankan fallback readiness ketika schema trial belum tersedia.
- Perubahan kontrak bisnis memperbarui request/resource, dokumen kontrak implementasi dan tes. Kontrak perencanaan bukan bukti endpoint telah tersedia.

## Dokumentasi dan alat
Jika tersedia, gunakan Laravel Boost untuk dokumentasi sesuai paket, log dan inspeksi schema. Alternatifnya baca source vendor/dokumentasi resmi melalui alat yang tersedia. Ketiadaan MCP bukan alasan menghentikan pekerjaan yang dapat dilakukan lokal. Memasang Boost atau menjalankan Tinker/query mutasi bukan bagian otomatis penggunaan skill; ikuti scope tugas dan dependency policy.

## Verifikasi
Pilih tes fitur yang membuktikan akses positif/negatif, scope lintas proyek dan perilaku transaksi yang berubah. Gunakan PHP binary proyek /www/server/php/83/bin/php. Untuk perubahan API jalankan scripts/check-contract.php; untuk pengujian reset database gunakan runner MariaDB privat sesuai ADR-029. Jalankan Pint/Larastan dan gate frontend sesuai dampak, memakai perintah existing. Catat hasil aktual, NOT RUN beserta sebab, dan perubahan kontrak pada catatan/progres.

Perubahan autentikasi, permission, navigasi, form dan workflow juga mengikuti [Browser Automation](../../BROWSER-AUTOMATION.md) untuk verifikasi browser.
