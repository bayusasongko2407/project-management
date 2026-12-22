---
name: engineering-react-typescript
description: Implement or debug Engiboard React TypeScript pages, forms and Inertia navigation using existing starter UI components and scoped REST data.
---
# React dan TypeScript Engiboard

Baca [panduan aktif](../../../AGENTS.md), [indeks skill](../../../SKILL.md), [pedoman UI/UX aktif](../../DESIGN_SYSTEM.md), [ADR-028](../../decisions/ADR-028-workspace-ux-structure.md) dan skill domain/UI yang relevan pada specification/.agents/skills/. ADR-028 adalah sejarah desain dan mencatat route lama; source aktif saat ini memakai `/work`. Aturan bisnis mengikuti keputusan aktif.

## Cara kerja
- Periksa package.json dan package-lock.json sebelum memakai API React/Inertia/Tailwind. Ikuti struktur resources/js, alias import, komponen starter, primitives Radix dan utilitas styling existing; jangan menambah design system kedua.
- Untuk UI, cocokkan kebutuhan dengan DESIGN_SYSTEM.md, token CSS dan komponen lokal yang masih ada. Jangan menganggap inventory lama pada laporan ux1 masih aktif. Referensi eksternal adalah inspirasi yang perlu diperiksa kompatibilitas, lisensi, dependency, aksesibilitas, dan business scope-nya.
- Telusuri tipe request/response dan pemanggil API existing. Gunakan tipe eksplisit pada batas data; tangani field nullable, validation error dan respons konflik tanpa menyembunyikannya lewat any atau cast paksa.
- Operasi bisnis memakai API existing. Nilai biaya, permission dan transisi status berasal dari server; jangan menduplikasi perhitungan resmi atau menganggap state browser sebagai otoritas.
- Pertahankan URL untuk detail/bagian/filter yang sudah dapat dipulihkan, pemisahan daftar/detail/create dan posisi setelah simpan. Ikuti strategi refresh/reload data existing setelah mutasi agar versi dan status tidak stale.
- Form memuat loading/pending, error field/server, pencegahan submit ganda, empty state dan pemulihan input. Pembatalan request atau respons terlambat tidak boleh menimpa pilihan record terbaru.
- Gunakan label Bahasa Indonesia, kontrol keyboard, fokus dialog yang benar dan pengumuman error yang dapat diakses. Periksa layar sempit untuk tabel, drawer dan aksi utama.
- Pertahankan perilaku semantik/keyboard dan light/dark untuk komponen yang tersentuh. WCAG 2.2 AA adalah target desain, bukan klaim lulus tanpa pengujian browser yang sesuai.
- Jangan memperluas props/data demi menyembunyikannya di UI. Akses endpoint dan schema readiness tetap diperiksa server; tampilkan prasyarat yang benar ketika aksi belum tersedia.

## Dokumentasi dan verifikasi
Gunakan Context7 bila tersedia atau dokumentasi resmi sesuai versi; jangan memasang paket hanya untuk mengikuti contoh. Lihat scripts/check-ui.sh dan package.json untuk gate aktual (npm run check, npm run types:check dan build melalui tooling existing). Pertahankan aset ber-hash lama sesuai skrip proyek. Pemeriksaan SSR/source tidak membuktikan browser acceptance: gunakan skill engineering-browser-acceptance ketika interaksi browser perlu dibuktikan. Laporkan gate yang benar-benar dijalankan serta keterbatasannya.

Untuk perubahan UI yang berdampak pada interaksi, ikuti [Browser Automation](../../BROWSER-AUTOMATION.md) dan skill acceptance browser.
