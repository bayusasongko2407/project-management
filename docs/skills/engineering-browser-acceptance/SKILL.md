---
name: engineering-browser-acceptance
description: Verify Engiboard browser workflows by role with Playwright or available browser tools, covering navigation, forms, responsive layout and keyboard interaction.
---
# Acceptance browser Engiboard

Baca [panduan aktif](../../../AGENTS.md), [kesiapan trial](../../TRIAL_READINESS.md), [panduan trial](../../DEV_TRIAL_SETUP.md), [ADR-028](../../decisions/ADR-028-workspace-ux-structure.md) dan acceptance modul. Gunakan untuk membuktikan perilaku browser, bukan sebagai pengganti tes API/otorisasi/MariaDB.

## Siapkan cakupan
- Tentukan alur yang berubah, peran, assignment proyek, status awal, hasil yang diharapkan dan prasyarat schema/permission. Jangan menyatakan fitur baru siap trial hanya karena source/build lulus.
- Gunakan Playwright MCP sebagai alat utama. Bila koneksi MCP terblokir, gunakan Playwright CLI atau alat browser yang benar-benar tersedia dan catat keterbatasannya. Memasang alat/dependency atau menyalakan layanan mengikuti scope tugas dan dependency policy; skill ini tidak memasangnya otomatis.
- Gunakan fixture/akun tes pada lingkungan terisolasi untuk alur mutasi. Pada trial manual, pemeriksaan baca-saja dapat dilakukan sesuai tugas; jangan membuat approval/transaksi, menghapus data atau mengganti password akun nyata di luar otorisasi. Jika akses atau prasyarat kurang, laporkan bagian terblokir dan lanjutkan pemeriksaan independen.

## Pemeriksaan
- Verifikasi login/session dan peran yang tepat; gunakan context browser terpisah untuk aktor berbeda agar identitas/cookie tidak tercampur. Jangan mencetak token, cookie, password atau tautan verifikasi privat.
- Gunakan locator berbasis role/label/nama yang dapat diakses serta tunggu kondisi UI/network nyata. Hindari sleep tetap dan selector rapuh bila locator semantik tersedia.
- Periksa navigasi URL langsung, refresh/back, daftar/detail, validasi form, loading/error/empty, submit ganda dan data/versi setelah simpan pada alur yang berubah.
- Verifikasi peran/proyek lain tidak dapat membaca atau menjalankan aksi terkait. Uji negatif otorisasi mendalam tetap melalui tes backend; jangan mengubah transaksi trial untuk membuktikan larangan tanpa scope yang sesuai.
- Periksa desktop dan viewport ponsel, keyboard/tab/fokus/dialog, keterbacaan tabel serta aksi utama. Tinjau console error dan respons jaringan gagal; screenshot saja tidak membuktikan workflow.

## Bukti dan pelaporan
Catat origin/lingkungan tanpa rahasia, skenario/peran, viewport/browser, langkah yang dijalankan dan hasil PASS/FAIL/BLOCKED/NOT RUN beserta sebab. Screenshot/trace yang berisi data sensitif disimpan privat sesuai aturan proyek, bukan docs atau manifest. Jangan melaporkan mock/SSR/build sebagai E2E browser atau browser sebagai bukti PHP-FPM jika server yang dipakai berbeda. Perbarui catatan sesi, progres dan checklist acceptance sesuai hasil sebenarnya.

## Workflow MCP aktif

Ikuti [Browser Automation](../../BROWSER-AUTOMATION.md). Gunakan Playwright MCP sebagai alat utama pengujian alur pengguna. Gunakan Chrome DevTools MCP untuk diagnosis dan performa sesuai kebutuhan. Tes ulang setelah perbaikan dan simpan bukti privat.
