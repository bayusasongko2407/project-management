# Instruksi canonical untuk seluruh coding agent
## Wajib sebelum mengubah kode
- Baca README, docs/DECISIONS.md, docs/DEVELOPMENT_PROGRESS.md dan skill yang relevan. Periksa git status, file existing, runtime serta lockfiles. Jangan menghapus perubahan pengguna.
- Dokumen ini paket spesifikasi, bukan aplikasi. Jangan menginstal atau deploy ke server tanpa tugas eksplisit. Pada sesi bootstrap gunakan checkout starter resmi yang dipin commit/tag; merge dokumentasi tanpa menimpa file starter.
- Hierarki: instruksi pengguna terbaru dan keputusan bisnis CONFIRMED > aturan keamanan/integritas (jangan lemahkan) > spesifikasi domain > pilihan teknis usulan. Konflik dicatat sebagai blocker pada bagian terkait, jangan menebak keputusan finansial kritis; lanjutkan bagian independen.
- Bahasa UI dan pesan bisnis Indonesia; kode, nama tabel, endpoint dan identifier stabil dalam Inggris. Single company; 8 role; Procurement eksternal tanpa akun. EA input SPP hanya pencatatan; Analyst follow-up dan input PO resmi. Actual Cost operasional berbasis PO (bukan invoice/pembayaran).

## Konvensi dan guardrail
- Laravel official React starter, Inertia sebagai shell, web dan mobile mengakses REST `/api/v1` untuk operasi bisnis. Gunakan Laravel Policies + query scope dan service/action bersama. Jangan duplikasi logika atau percaya perhitungan browser.
- Ikuti Laravel idiom: Form Request, controller tipis, API Resource, Eloquent, transaction, migration, enum, job/event. Buat abstraksi jika ada kebutuhan. Tidak membuat microservices, ORM ganda, custom auth, atau library UI ganda.
- Compatibility-first: runtime PHP 8.3.37, MariaDB 10.11.10, Node 24.14.0 dan npm 11.9.0 adalah inventaris pengguna, bukan hasil tes. Jangan upgrade server, memaksa peer dependency, menghapus lockfile, atau ignore platform reqs. Baca manifest resmi dan uji setiap dependency satu per satu. Commit lockfile aktual, jangan mengarang versi.
- Semua mutasi finansial atomik, idempotent, row lock dengan urutan konsisten, DECIMAL dan rounding terpusat. Tidak double-count PO sebagai actual dan commitment. Jangan hard delete transaksi, approval, dokumen bertanda tangan.
- Scope seluruh query termasuk export, download dan dashboard. Jangan beri role Administrator bypass bisnis. Deny by default, no self-approval, no mass assignment status. Jangan membaca production data via AI/MCP. Rahasia tidak masuk log/git.
- API: perubahan bisnis wajib update resource, request, docs, tests, kontrak dan changelog bila terdampak. Perubahan visual saja tidak harus mengubah kontrak. Pertahankan v1; breaking change melalui v2 dan masa transisi. Kontrak rancangan bukan endpoint aktif.
- UI: gunakan design system starter, komponen accessible, state loading/empty/error, pagination server, format IDR dan tanggal Indonesia. Jangan copy branding/aset WorkDo.
- Jangan gunakan mock API/placeholder sebagai hasil akhir; fixture hanya test/dev. Jangan menjalankan destructive migrations di production. Jangan menjalankan perintah dengan root jika tidak diperlukan.

## Siklus kerja
1. Pilih phase/module dari roadmap; tulis rencana kecil dan acceptance IDs.
2. Implementasi DB → domain → security → API → UI → tes, dalam vertical slice.
3. Jalankan validasi dependency, lint, type check, test MariaDB, API contract diff, build dan E2E sesuai perubahan. Gunakan script aktual dari manifest. Jika tidak dapat dijalankan, catat NOT RUN dan sebab.
4. Update dokumentasi, changelog, progress, dan ADR jika ada keputusan baru. Laporkan file, migration, test output, blocker, risiko, dan langkah berikutnya. Jangan klaim selesai jika gate belum lulus.

Indeks: [SKILL.md](SKILL.md), [roadmap](docs/IMPLEMENTATION_PLAN.md), [acceptance](docs/ACCEPTANCE_CRITERIA.md), [dependency](docs/DEPENDENCY_POLICY.md), [API](docs/API_STANDARDS.md).
