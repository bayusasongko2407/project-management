# ADR-028 · Struktur workspace dan interaksi UI/UX

> **Catatan status 17 Desember 2026:** ADR ini merekam implementasi `/engineering` ux1. Route web tersebut dihapus saat cleanup dan digantikan workspace aktif `/work`; detail route, shell, komponen dan status implementasi pada ADR ini adalah sejarah, bukan instruksi runtime terkini. Gunakan [pedoman UI/UX aktif](../DESIGN_SYSTEM.md), [ADR-041](ADR-041-final-engineering-scope-and-roadmap.md), dan source saat ini. Keputusan bisnis aktif tetap mengikuti register terbaru.

D45 menetapkan [kerangka desktop A+B+D](../design/DESKTOP_WORKSPACE.md) sebagai arah desain berikutnya untuk workspace aktif. [Design System](../DESIGN_SYSTEM.md) memuat aturan interaksi.

Tanggal: 14 Desember 2026. Status: diterapkan pada source development 2026.12.14-ux1 setelah persetujuan pengguna atas cakupan redesign. Keputusan teknis ini tidak mengubah keputusan bisnis terbuka.

## Konteks

Workspace bertumpuk memadukan daftar, formulir dan seluruh modul proyek. Navigasi state lokal serta penutupan detail setelah simpan membuat pengguna kehilangan posisi. Lihat [review](../UI_UX_REDESIGN_REVIEW.md) dan [laporan implementasi](../UI_UX_IMPLEMENTATION_REPORT.md).

## Keputusan

- Gunakan URL `/engineering/{module}/{record?}/{section?}` dengan whitelist tujuan dan penjagaan server. `/dashboard` tetap kompatibel. Query memuat filter/page serta pilihan panel/record operasional.
- Sidebar dikelompokkan per pekerjaan dan permission. Proyek mempunyai header konteks, prasyarat/aktor berikutnya serta bagian yang dimuat ketika aktif. API tetap sumber data dan otorisasi final.
- Pisahkan daftar/detail/create. Gunakan primitive dialog untuk aksi singkat/editor dan komponen form bersama untuk error, fokus serta pelacakan perubahan form inti. Simpan tidak menutup detail proyek; data/versi dibaca kembali.
- WBS default API tetap flat. Mode tree opsional memaginasi akar bersama turunannya, dibatasi 1.000 node proyek agar pembacaan terukur. Proyek besar memakai flat.
- Pencarian daftar memakai teks literal terikat setelah scope; nama Leader/Client pada proyek merupakan atribut opsional yang boleh dibaca dalam scope yang sama.
- Integrasikan Pekerjaan Saya sebagai antrean baca tugas nyata. Assigned dibatasi Member, penugasan dan keanggotaan terkini; team/review dibatasi Leader aktif proyek. Review sendiri tidak disertakan. Role gabungan tidak memperluas scope antrean. Mutasi tetap memakai endpoint yang sudah ada.
- Pertahankan Laravel/Inertia/React, token dan primitive starter. Tidak menambah dependency atau skema. Aset Vite lama dipertahankan saat build trial untuk tab yang masih terbuka.

## Konsekuensi

URL dapat dipulihkan; form dan daftar lebih terfokus. Query scope, larangan self-review, prasyarat WBS dan perhitungan server tetap berlaku. Root workspace masih mengorkestrasi banyak modul, sehingga pemecahan lebih lanjut dapat dilakukan bila dibutuhkan.

SSR, tes API, build dan type/lint membuktikan struktur source; acceptance browser, aksesibilitas nyata dan MariaDB harus dilakukan tersendiri. Tidak ada persetujuan RAB/posting/BAST final produksi yang diaktifkan; D11/D15/D16/D17 tetap menurut register.
