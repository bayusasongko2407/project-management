# Panduan skill Engiboard

**Precedence D31–D41/ADR-041:** sebelum membaca skill domain baseline, baca [peta supersession aktif](docs/SPECIFICATION_OVERLAY.md). OPE dan Project independen; Client hanya OPE miliknya; BAST OPE hanya lihat/unggah Engineering berwenang; Budget allocation terpisah dari RAB; D39 memprioritaskan pencatatan mandiri PO/Receipt berbasis bukti. Sinkronisasi eksternal Deferred/Disabled. Register aktif adalah [docs/DECISIONS.md](docs/DECISIONS.md), bukan specification/docs/DECISIONS.md. D12/D15 telah disahkan, namun target belum otomatis implemented/accepted. Specification asli tetap dipertahankan.

Workspace aplikasi aktif berada langsung pada direktori ini. Baca AGENTS.md dan README.md sebelum mengembangkan kode. Setelah membaca handoff dan status sesi, pilih dan baca SKILL.md yang sesuai area perubahan sebelum mengedit; jangan hanya membaca indeks ini.

## Skill teknis aktif

Skill tambahan dipelihara di docs/skills/ agar specification asli tetap utuh. Lokasi ini memakai discovery manual melalui AGENTS.md/indeks ini; jangan menganggap semua klien AI otomatis memindainya. Path referensi di dalam skill relatif terhadap direktori SKILL.md masing-masing.

| Area pekerjaan | Skill yang perlu dibaca |
| --- | --- |
| Backend Laravel, validasi, policy, REST dan shell Inertia | [engineering-laravel-inertia](docs/skills/engineering-laravel-inertia/SKILL.md) |
| Komponen/form React, TypeScript, navigasi dan styling | [engineering-react-typescript](docs/skills/engineering-react-typescript/SKILL.md) |
| Migration, query, DECIMAL, transaksi dan konkurensi MariaDB | [engineering-mariadb](docs/skills/engineering-mariadb/SKILL.md) |
| Acceptance browser, alur per peran, ponsel dan keyboard | [engineering-browser-acceptance](docs/skills/engineering-browser-acceptance/SKILL.md) |

Untuk setiap tugas frontend/UI/UX, baca [pedoman UI/UX aktif](docs/DESIGN_SYSTEM.md) sebelum edit. Dokumen ini merangkum stack yang terverifikasi, token, UX, aksesibilitas, kompatibilitas referensi dan workflow agent. Gunakan README/laporan lama sebagai sejarah, bukan spesifikasi route atau komponen aktif.

Perubahan lintas lapisan memakai semua skill yang relevan, ditambah skill domain; tidak perlu memuat skill yang tidak terkait tugas. Skill berisi cara kerja, bukan bukti tes telah dijalankan atau izin mengubah database trial.

## Skill domain dan panduan existing

Panduan modul asli tersedia pada [indeks specification](specification/SKILL.md) dan specification/.agents/skills/. Pilih sesuai tugas: engineering-project-management, engineering-architecture, engineering-dependency-management, engineering-rbac-security, engineering-api-development, engineering-ui-design, engineering-testing, engineering-deployment, serta WBS/RAB, procurement, cost-control, approval, fixed-asset, BAST dan reporting.

Baca referensi yang diwajibkan skill domain dari root aplikasi aktif bila dokumen tersebut tersedia di sana. specification adalah baseline asli. Instruksi pengguna terbaru dan docs/DECISIONS.md beserta ADR aktif mengungguli baseline yang bertentangan: tanpa role/posting Finance, Cost Control = Engineering Analyst, Actual Cost berbasis PO. Jangan mengaktifkan scope belum diimplementasikan/diuji berdasarkan isi skill lama.

## Alat pendukung yang direkomendasikan

Laravel Boost membantu konteks backend dan dokumentasi paket; Context7 membantu dokumentasi library sesuai versi; Playwright membantu acceptance browser. Gunakan bila tersedia, dengan fallback source/dokumentasi resmi dan alat lokal. Rekomendasi ini bukan klaim alat sudah terpasang dan bukan instruksi instalasi otomatis. Penambahan paket/MCP mengikuti tugas serta dependency policy, mempertahankan lockfile dan akses minimum. Filesystem/shell yang sudah tersedia cukup untuk pekerjaan lokal; database MCP terpisah tidak wajib.

## MCP untuk Codex CLI

Baca [panduan setup dan status MCP](docs/CODEX_MCP_SETUP.md) sebelum memasang/menggunakan Boost, Context7 atau browser MCP. [Template konfigurasi proyek](docs/codex/engiboard-mcp.toml) adalah referensi registrasi. Playwright dan Chrome DevTools telah diregistrasikan global pada host ini. Periksa `codex mcp list` dan `/mcp`; jangan menganggap rekomendasi/template sebagai koneksi berhasil. Scope trial dan dependency gate tetap berlaku.

Untuk acceptance browser ikuti [Browser Automation](docs/BROWSER-AUTOMATION.md) dan skill browser. Playwright MCP menjalankan skenario pengguna; Chrome DevTools MCP mendukung diagnosis dan performa.
