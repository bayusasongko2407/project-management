# Prompt melanjutkan dari akun lain

## Prioritas kelanjutan · 19 Desember 2026

Pengguna meminta tim melanjutkan vibe coding pada workspace yang sama dan mengutamakan penyelesaian implementasi source sebelum acceptance menyeluruh, deployment dan UAT. Perkiraan koordinasi awal adalah 10–12 sesi coding, lalu 4–6 sesi QA/deployment/UAT; ini perkiraan yang diperbarui setelah pemeriksaan source dan bukti aktual.

Versi aplikasi terakhir `2026.12.19-roadmap1`. Sesi ini menangani F5.2, F12.5 dan rehearsal F14.3/F14.4/F14.6. Inventaris legacy, backup/restore fixture dan hasil browser dicatat pada catatan sesi. Penerapan ke target mengikuti keputusan rilis dan gate dependency/regresi. UAT formal mengikuti pemilik proses. [Roadmap aktif](ROADMAP_BASELINE.md) · [Rencana penerapan dan UAT](RELEASE_REHEARSAL.md).

| Urutan perkiraan | Fokus |
|---|---|
| 1 | F2 Master Data, User dan Permission. Source dan regresi terarah telah ditangani pada rilis identity1. |
| 2 | F3 Document Numbering dan Budget Code Generator. Pratinjau, seri budget, histori dan regresi terarah telah ditangani pada rilis numbering1. |
| 3 | F4 OPE dan penerapan D42. Hak PIC, pengembalian, notifikasi alih tugas dan peringatan target ditangani pada rilis ope-lifecycle1. |
| 4 | F5 Project Management dan tinjauan dampak pembatalan. |
| 5–6 | F6 WBS, Planning, assignment dan monitoring progres. Rilis planning1 menangani validasi, bobot dan review; planning2 menambah kaitan milestone–WBS serta histori/variance jadwal core. |
| 7 | F7 Budget allocation dan RAB material estimate sesuai D32/D38. Rilis budget-material1 merekonsiliasi menu Budget dan kontrol dampak RAB. |
| 8 | F8 Material/SPP eksternal dan kontrol revisi, sesuai D12/D38. Rilis spp-recording1 menambah koreksi, snapshot/hash keputusan isi dan handoff. |
| 9 | F9 Approval, Notification dan Audit Trail. Rilis approval-audit1 menambah audit, inbox dan snapshot alokasi resmi. |
| 10 | F10 Attachment Management dan F11 Dashboard/Reporting telah direkonsiliasi pada source; acceptance browser/FPM/trial tetap terbuka. |
| 11 | Lanjutkan acceptance lintas modul berdasarkan roadmap aktif. PO/Receipt tetap Deferred/Disabled.
| 11–12 | F1/F10 dan konsistensi lintas modul yang masih kurang, termasuk lampiran, API, permission dan gap implementasi aktif lain. |

Sesuaikan pembagian sesi berdasarkan temuan nyata, sediakan tes relevan setiap perubahan dan catat status berdasarkan D41. Target implementasi source scope aktif berbeda dari kriteria Completed yang memerlukan acceptance. PO/Receipt Deferred/Disabled berdasarkan D39. Penerapan skema pada trial, pengujian UAT menyeluruh serta aktivasi integrasi mengikuti otorisasi dan gate proyek.

## Prompt siap salin

Salin teks berikut ke sesi GPT/Codex yang memiliki akses workspace server yang sama, lalu ganti alias akun.

```text
Lanjutkan pengembangan Engiboard pada /www/wwwroot/project-management.

Baca AGENTS.md, README.md, docs/SESSION_HANDOFF.md, docs/SESSION_NOTES.md,
docs/WORKSPACE_COLLABORATION.md, docs/DEVELOPMENT_PROGRESS.md,
docs/ROADMAP_CHECKLIST.md, docs/ROADMAP_BASELINE.md, docs/DECISIONS.md dan docs/SOURCE_SCOPE.md.
Baca prioritas di docs/SESSION_START_PROMPT.md; fokus vibe coding source aktif.
Baca SKILL.md di root dan docs/SPECIFICATION_OVERLAY.md sebelum skill domain
baseline. D31–D41/ADR-041 dan register docs/DECISIONS.md root mengungguli
specification/docs/DECISIONS.md; D12/D15 sudah disahkan, bukan otomatis implemented.
Baca ADR dan skill domain modul yang akan dikerjakan.
Muat skill teknis yang relevan di docs/skills/: engineering-laravel-inertia,
engineering-react-typescript, engineering-mariadb, engineering-browser-acceptance.
Bila membutuhkan MCP Codex, baca docs/CODEX_MCP_SETUP.md dan periksa status
aktual; template bukan bukti koneksi atau izin instalasi otomatis.
Ikuti docs/BROWSER-AUTOMATION.md untuk browser acceptance dan diagnosis;
verifikasi perubahan interaksi/akses melalui Playwright bila memungkinkan.
Gunakan tabel pemilihan pada SKILL.md; jangan hanya membaca indeks atau
menganggap klien AI otomatis menemukan direktori skill ini.

Jalankan python3 scripts/workspace-session.py status sebelum mengubah source.
Jika sesi lain masih aktif, jangan mengedit; laporkan pemiliknya dan tunggu.
Jika bebas, start dengan alias akun-b dan tugas yang sesuai handoff, lalu catat ID.

Pertahankan satu source aktif, seluruh perubahan lokal, data trial engineering_test,
private storage, kredensial dan lockfile. Jangan reset trial, menerapkan migration
shared atau mengaktifkan workflow yang belum diuji tanpa instruksi yang sesuai.

Sebelum akhir respons yang mengubah source dan sebelum berganti akun, perbarui
SESSION_NOTES.md serta DEVELOPMENT_PROGRESS.md, lalu buat checkpoint memakai
skrip workspace-session.py. Catat hasil tes sebenarnya dan pekerjaan yang tertunda.
Lampirkan snapshot asli melalui attach-snapshot bila link Share/ekspor tersedia;
jangan menganggap ringkasan sebagai transkrip lengkap. Saat selesai, finish;
jika snapshot asli belum tersedia, catat alasannya dengan --snapshot-unavailable.
Jangan melepas sesi lain dengan recover kecuali operator sudah memastikan
pekerjaan tulis sesi lama berhenti.
Tugas berikutnya: selesaikan gate audit Composer, rekonsiliasi suite legacy, dan lanjutkan acceptance F13/F14 sesuai roadmap. F12 PO/Receipt Deferred/Disabled. F6 dan F7 menunggu acceptance menyeluruh. Status sumber dan bukti F5.2 tersedia pada roadmap aktif.
Cocokkan source/test existing dengan roadmap, tutup gap implementasi nyata,
lakukan tes terarah dan build aktif public/build, serta naikkan application_version
untuk rilis aplikasi. Perbarui roadmap hanya sesuai bukti dan dokumentasi.
```

Gunakan [Browser Automation](BROWSER-AUTOMATION.md) untuk workflow browser acceptance dan debugging MCP.
