# Engineering Project Management & Budget Control System

> **SALINAN HISTORIS paket v1.0, 10 Desember 2026.** Narasi documentation-only/bootstrap di bawah menggambarkan paket lama, bukan workspace aplikasi sekarang. Tautan pada isi historis diarahkan ke baseline specification agar konteksnya jelas; path teks/code di bawah tetap relatif terhadap paket historis. Untuk pekerjaan aktif gunakan [README](README.md), [AGENTS](AGENTS.md), [keputusan root](docs/DECISIONS.md) dan [overlay](docs/SPECIFICATION_OVERLAY.md). Asli specification/README.md tidak diubah.
**Paket spesifikasi v1.0 | 10 Desember 2026 | Documentation-only | Bahasa Indonesia**

Paket ini merupakan baseline pembangunan greenfield di Home Server aaPanel/MariaDB. Tidak berisi instalasi Laravel, dependency manifest/lockfile palsu, migration, endpoint hidup, maupun akun. Tidak siap dijalankan sebagai website. Tahap berikutnya: bootstrap official starter di lingkungan dev terisolasi lalu merge dokumen ini tanpa menimpa file yang ada.

## Mulai di sini
1. Baca [AGENTS.md](specification/AGENTS.md), [SKILL.md](specification/SKILL.md) dan [keputusan bisnis](specification/docs/DECISIONS.md).
2. Baca [PRD](specification/docs/PRODUCT_REQUIREMENTS.md), [workflow](specification/docs/BUSINESS_WORKFLOW.md) dan [roadmap](specification/docs/IMPLEMENTATION_PLAN.md).
3. Jalankan audit lingkungan (opsional, read-only): `bash scripts/check-environment.sh`. Jangan menyalin output yang mengandung rahasia ke repository.
4. Gunakan [kebijakan dependency](specification/docs/DEPENDENCY_POLICY.md), [matrix](specification/docs/DEPENDENCY_MATRIX.md) dan [arsitektur](specification/docs/ARCHITECTURE.md) untuk memilih snapshot starter yang kompatibel.
5. Ikuti phase gate dan update [progress](specification/docs/DEVELOPMENT_PROGRESS.md). Baca skill domain di `specification/.agents/skills/` sesuai tugas.

## Peta spesifikasi
- Bisnis: `docs/PRODUCT_REQUIREMENTS.md`, `BUSINESS_WORKFLOW.md`, `BUSINESS_RULES.md`, `ROLE_PERMISSION_MATRIX.md`, `FINANCIAL_CALCULATIONS.md`, `APPROVAL_WORKFLOW.md` dan `docs/modules/`.
- Teknis: `docs/ARCHITECTURE.md`, `DATABASE_SCHEMA.md`, `DESIGN_SYSTEM.md`, `SECURITY.md`, `DEPLOYMENT.md`.
- API: `docs/API_STANDARDS.md`, `API_VERSIONING.md`, `API_SECURITY.md`, `docs/api/` (kontrak rencana, belum dihasilkan dari runtime).
- Quality: `docs/ACCEPTANCE_CRITERIA.md`, `TEST_STRATEGY.md`, `IMPLEMENTATION_PLAN.md`, `DEVELOPMENT_PROGRESS.md`.
- AI: `AGENTS.md` (canonical), adapter minimal, `SKILL.md` (indeks manual), `.agents/skills/*/SKILL.md` (skills). Tidak semua agent mendukung auto-discovery; baca manual bila perlu.

Lihat [target repository](specification/docs/REPOSITORY_STRUCTURE.md) untuk struktur aplikasi tahap berikutnya, dan [sumber resmi](specification/docs/REFERENCES.md) untuk verifikasi. Semua rekomendasi yang belum disetujui diberi status USULAN atau TERBUKA. Tidak ada klaim lulus tes runtime.
