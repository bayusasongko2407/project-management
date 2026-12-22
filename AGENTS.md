# Workspace aktif Engiboard

**Precedence D31–D41/ADR-041:** sebelum membaca skill domain baseline, baca [peta supersession aktif](docs/SPECIFICATION_OVERLAY.md). OPE dan Project independen; Client hanya OPE miliknya; BAST OPE hanya lihat/unggah Engineering berwenang; Budget allocation terpisah dari RAB; D39 memprioritaskan pencatatan mandiri PO/Receipt berbasis bukti. Sinkronisasi eksternal Deferred/Disabled. Register aktif adalah [docs/DECISIONS.md](docs/DECISIONS.md), bukan specification/docs/DECISIONS.md. D12/D15 telah disahkan, namun target belum otomatis implemented/accepted. Specification asli tetap dipertahankan.

Seluruh source aplikasi dikembangkan langsung pada /www/wwwroot/project-management. Gunakan app/, database/, routes/, resources/, tests/, config/, dan docs/ sebagai source aktif. File artisan, composer.json dan package.json berada pada root yang sama.

Untuk perubahan yang ditujukan ke aplikasi, edit source dan jalankan build standar langsung di project aktif ini; output build aplikasi harus masuk ke lokasi project yang dipakai aplikasi (Vite: public/build). Jangan mengganti penerapan aktif dengan hasil build/validasi di /tmp. Gunakan /tmp hanya jika pengguna meminta validasi terisolasi atau alat memang mewajibkannya; setelah itu tetap selesaikan build aktif sebelum menyatakan perubahan diterapkan.

Sebelum mengubah kode, baca docs/SESSION_HANDOFF.md, docs/SESSION_NOTES.md, docs/WORKSPACE_COLLABORATION.md, README.md, docs/DECISIONS.md, docs/ROADMAP_CHECKLIST.md, docs/DEVELOPMENT_PROGRESS.md, docs/SOURCE_SCOPE.md, dan ADR modul terkait. Sebelum mengedit, baca indeks SKILL.md di root dan pilih skill teknis aktif di docs/skills/ sesuai area perubahan, ditambah skill domain terkait di specification/.agents/skills/. Instruksi bisnis canonical tetap dapat dibaca pada specification/AGENTS.md dan specification/SKILL.md.

Untuk setiap perubahan frontend/UI/UX, baca [docs/DESIGN_SYSTEM.md](docs/DESIGN_SYSTEM.md) sebelum mengedit. Dokumen itu sumber kebenaran tunggal untuk pola visual dan interaksi. Pastikan route workspace aktif `/work`; riwayat `/engineering` pada ADR/laporan lama bukan route saat ini.

Setiap rilis perubahan aplikasi harus menaikkan `application_version` di `config/engineering.php` ke kode baru yang unik dan terlihat di footer workspace bersama (`/work` dan pengaturan akun). Gunakan tanggal dan urutan/nama perubahan, misalnya `2026.12.18-ope-create1`; jangan mengubah versi rekaman bisnis. Jalankan build aktif dan pastikan konfigurasi cache tidak menyajikan versi lama. Catat versi dan validasinya dalam catatan sesi.

## Aturan kerja

- Jangan mengembangkan kode di overlay, dev, direktori home lama, atau cadangan .archive. dev adalah symlink kompatibilitas menuju root, bukan salinan aplikasi.
- .archive berisi snapshot privat sebelum penyatuan. Pekerjaan Saya telah diintegrasikan pada redesign ux1 setelah peninjauan scope dan tes. docs/wip/PEKERJAAN_SAYA.patch dipertahankan sebagai riwayat; jangan menerapkannya ulang.
- Database trial manual adalah engineering_test. APP_ENV tetap local. Jangan mereset database trial untuk pengujian otomatis.
- Pengujian otomatis yang memerlukan reset dilakukan pada instance database terpisah atau fixture terisolasi. Laporkan hasil dan keterbatasan yang benar-benar dijalankan.
- Keputusan final pengguna 14 Desember 2026 (D09–D20, D21.1, D21.2, D22) mengikuti docs/DECISIONS.md dan ADR-030, mengungguli baseline specification/skill yang bertentangan. Disahkan tidak berarti sudah diimplementasikan. Klarifikasi terbaru: tanpa role/posting Finance, Cost Control = Engineering Analyst, Actual Cost berbasis PO. D21.1 khusus SPP–proyek, bukan Client Request. Jangan mengaktifkan fitur finansial/BAST yang belum diimplementasikan/diuji atau menebak scope yang belum ditetapkan.
- Pertahankan perubahan lokal, data, private storage, kredensial, dan lockfile. Rahasia tidak masuk laporan atau checksum paket.
- Perubahan fitur mencakup otorisasi/scope, API, UI, kontrak, tes relevan, changelog, progress, checklist, dan SOURCE_MANIFEST.sha256.
- Dokumentasi specification adalah referensi asli. Hindari penulisan ulang dokumen tersebut.

## Koordinasi antar akun/sesi GPT

- Sebelum mengubah source, jalankan `python3 scripts/workspace-session.py status`. Jika bebas, `start --owner ALIAS --task "TUJUAN"` dan catat ID. Gunakan alias sederhana, bukan email/kredensial. Jika sesi lain aktif, jangan mengedit; tunggu atau lanjutkan hanya sebagai pemilik sesi yang sama.
- Satu workspace hanya satu penulis aktif. Penanda bersifat kooperatif; jangan mengabaikannya atau menghapus state. Jangan membuat salinan source agar sesi lain dapat berjalan paralel.
- Sebelum akhir respons yang mengubah source dan sebelum berganti akun, perbarui docs/SESSION_NOTES.md serta docs/DEVELOPMENT_PROGRESS.md, lalu jalankan checkpoint dengan ID aktif. Catat tes yang benar-benar dijalankan, pekerjaan tersisa dan batas izin; jangan menganggap hasil tes lama berlaku otomatis.
- Lampirkan snapshot asli melalui attach-snapshot (Share/ekspor) bila tersedia. Ringkasan konteks lokal bukan transkrip penuh. Link/ekspor asli hanya di private storage; tidak dimasukkan ke docs/source manifest.
- Saat pekerjaan selesai atau berganti akun, finish agar sesi berikutnya boleh mulai. Jika Share/ekspor belum tersedia, gunakan --snapshot-unavailable dengan alasan jujur; status tetap pending sampai dilampirkan. Jangan mengklaim seluruh percakapan/sesi terminal tersimpan.
- Recover hanya setelah operator memastikan sesi/proses tulis lama berhenti, dengan alasan dan --previous-session-stopped. Tidak ada expiry otomatis atau izin menghapus perubahan/data.
- Catatan sesi membantu konteks; keputusan bisnis tetap mengikuti register dan instruksi pengguna terbaru. Panduan lengkap pada docs/WORKSPACE_COLLABORATION.md.

## Pemilihan skill teknis untuk AI

Baca [indeks skill aktif](SKILL.md), lalu muat panduan yang relevan; jangan mengandalkan discovery otomatis klien:

- Laravel, REST dan integrasi Inertia: [engineering-laravel-inertia](docs/skills/engineering-laravel-inertia/SKILL.md).
- React, TypeScript, form dan navigasi: [engineering-react-typescript](docs/skills/engineering-react-typescript/SKILL.md).
- Schema/query, uang desimal dan transaksi/locking: [engineering-mariadb](docs/skills/engineering-mariadb/SKILL.md).
- Verifikasi browser per peran, ponsel dan keyboard: [engineering-browser-acceptance](docs/skills/engineering-browser-acceptance/SKILL.md).

Perubahan lintas lapisan memakai beberapa skill yang sesuai, bersama skill domain existing. Skill tidak menggantikan keputusan aktif, protokol sesi, izin penerapan trial atau bukti tes. Rekomendasi MCP pada indeks bukan pemasangan otomatis.

## MCP untuk Codex CLI

Baca [panduan setup dan status MCP](docs/CODEX_MCP_SETUP.md) sebelum memasang/menggunakan Boost, Context7 atau browser MCP. [Template konfigurasi proyek](docs/codex/engiboard-mcp.toml) adalah referensi registrasi. Playwright dan Chrome DevTools telah diregistrasikan global pada host ini. Periksa `codex mcp list` dan `/mcp`; jangan menganggap rekomendasi/template sebagai koneksi berhasil. Scope trial dan dependency gate tetap berlaku.

## Browser automation dan QA

Ikuti [workflow browser automation](docs/BROWSER-AUTOMATION.md). Playwright MCP menjadi alat utama acceptance browser untuk perubahan frontend, autentikasi, navigasi, hak akses, formulir dan alur bisnis bila lingkungan testing memungkinkan. Chrome DevTools MCP digunakan untuk diagnosis console/network/DOM/CSS, sesi, rendering dan performa sesuai temuan. Gunakan akun dan database testing terisolasi; dokumentasikan hasil aktual dan ulangi tes setelah perbaikan.
