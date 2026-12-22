# Laporan DoA persetujuan RAB

Rilis source **2026.12.14-doa1**, 14 Desember 2026. Skill proyek yang digunakan: engineering-approval, engineering-rbac-security, engineering-api-development, engineering-ui-design dan engineering-testing. Ketentuan final pengguna/register mengungguli bagian skill lama yang belum diperbarui. [ADR-033](decisions/ADR-033-rab-authority-delegation.md).

[Inventaris berkas](DOA_RAB_CHANGED_FILES.md) · [Artefak hasil](bootstrap/doa-rab-acceptance.json)

## Checklist source

- [x] Manager memberi DoA RAB kepada Manager aktif lain yang sudah berwenang, pada satu proyek dan periode UTC eksplisit.
- [x] Password saat ini, alasan, validasi pihak/periode dan penolakan periode bertumpang tindih. DATETIME mendukung periode setelah 2038 tanpa membuat batas durasi bisnis baru.
- [x] Pencabutan oleh pemberi dengan password/alasan/versi; kondisi scheduled, active, expired, revoked dan invalid_account.
- [x] Pemilihan otoritas mandiri/DoA saat keputusan RAB, tanpa fallback diam-diam dari ID delegasi yang invalid.
- [x] Guard self-approval penerima/pemberi, akun/peran/versi keamanan berubah, proyek/penerima salah dan bypass Administrator.
- [x] Snapshot approved/hash, atribusi history RAB, riwayat create/revoke/use serta audit bisnis dan notifikasi kepada pihak terkait.
- [x] Urutan mutex akun konsisten dan uji dua proses pencabutan-versus-persetujuan.
- [x] UI pengelolaan/pemilihan/riwayat dalam konteks RAB proyek; status/loading/empty/error, form per kolom dan password tidak disimpan pada state React.
- [x] API, Form Requests, Resource, migration, tes, kontrak, provision readiness, changelog, dokumentasi dan checksum.
- [ ] DoA SPP/PO/BAST atau penerima non-Manager. Tidak termasuk scope tahap ini dan tidak diberi izin secara otomatis.
- [ ] Penerapan migration trial/shared oleh operator setelah instruksi; tidak dilakukan pada sesi ini.
- [ ] Browser desktop/ponsel/keyboard dan PHP-FPM; tidak dijalankan pada pekerjaan ini.

## API dan lokasi UI

| Endpoint | Perilaku |
| --- | --- |
| GET /api/v1/projects/{id}/authority-delegates | Kandidat Manager aktif/berizin, pencarian nama literal, tanpa email |
| GET /api/v1/projects/{id}/authority-delegations | Daftar milik pemberi/penerima dengan direction, active_only dan pagination |
| POST /api/v1/projects/{id}/authority-delegations | Buat DoA dengan delegate_id, starts_at, ends_at, reason dan password |
| POST /api/v1/authority-delegations/{id}/revoke | Pemberi mencabut dengan version, reason dan password |
| GET /api/v1/authority-delegations/{id}/history | Event create/revoke dan penggunaan keputusan; identitas entri memakai kind + id |

POST budgets/{id}/decision menerima delegation_id opsional. Body lama tetap berlaku. Metadata delegation_available memberi tahu kesiapan schema; history/snapshot memuat atribusi otoritas opsional. Kontrak kini **143 operasi / 1.351 referensi**.

UI: Proyek → RAB → **Kelola DoA RAB** (Manager). Penerima memilih **Bertindak sebagai** pada form keputusan. Pihak pemberi yang merupakan pengusul/pembuat RAB tidak ditawarkan pada selector, dan server tetap menolak walaupun request dibuat di luar UI. Perubahan pilihan yang tidak valid tidak menyimpan keputusan lewat otoritas lain. Notifikasi muncul pada inbox proyek.

## Berkas utama

- [Domain otoritas](../app/Engineering/AuthorityDelegation.php), [controller](../app/Http/Controllers/Api/V1/AuthorityDelegationController.php), [Resource](../app/Http/Resources/Engineering/AuthorityDelegationResource.php), [Form Request create](../app/Http/Requests/Engineering/CreateAuthorityDelegation.php), [Form Request revoke](../app/Http/Requests/Engineering/RevokeAuthorityDelegation.php).
- [Migration](../database/migrations/2026_12_14_190000_create_engineering_authority_delegations.php), [API guard/mutex](../app/Http/Middleware/EngineeringApiGuard.php), [rute API](../routes/engineering-api.php), [kontrak](api/openapi-implemented-draft.json).
- [BudgetApproval](../app/Engineering/BudgetApproval.php), [BudgetReview](../app/Engineering/BudgetReview.php), controller draf/review/approval, DecideBudget request, [workflow notices](../app/Engineering/WorkflowNotifications.php) dan business audit.
- [UI DoA](../resources/js/components/engineering/authority-delegations.tsx), [panel RAB](../resources/js/components/engineering/project-budget.tsx), notifikasi UI, label audit workspace, config versi dan provision script.
- [Tes DoA](../tests/Feature/Engineering/AuthorityDelegationTest.php), [tes konkurensi](../tests/Feature/Engineering/BudgetCapConcurrencyTest.php), [worker privat](../tests/Support/authority-decision-worker.php).

## Hasil pemeriksaan aktual

- **Suite penuh akhir PASS 162 tes / 2.455 assertion**, MariaDB 10.11.10 terisolasi, 149,969 detik. Bootstrap dan guard asli, tanpa adaptor SQLite.
- **13 tes DoA baru** serta satu skenario konkurensi baru mencakup create/replay/privacy, approval/history/hash, revoke, awal inklusif/akhir eksklusif, perubahan akun/peran, larangan self-approval langsung/tidak langsung, proyek/aktor salah, password terkini, tanggal 2099, pencarian literal dan fallback sebelum schema.
- Target sebelum suite akhir: 14 tes / 120 assertion PASS (11 DoA + 3 concurrency). Suite penuh pertama sebelum dua tambahan password/rentang tahun: 160 tes / 2.446 assertion PASS.
- Uji race awal gagal: probe SQL terpotong diperbaiki dengan SHOW FULL PROCESSLIST; kemudian ditemukan QueryException dari inversi kunci. Mutex peserta diperbaiki dan skenario yang sama lulus: approval menunggu, revoke commit, approval 409, RAB tetap pending serta alokasi/use tetap kosong. Tidak menghilangkan tes gagal untuk menyatakan PASS.
- UI gate PASS: build **2,92 detik**, TypeScript, format/lint **98 berkas**, **16 URL/React SSR checks**. SSR bukan browser acceptance.
- **15 tes helper koordinasi sesi PASS** secara terpisah; bukan ditambahkan ke hitungan PHPUnit.
- PHP lint 20 berkas berubah dan Pint berkas terkait, sintaks provision/verify, kontrak dan manifest diperiksa pada penyelesaian paket. Full verify.sh/dependency audit/install tidak dijalankan ulang; tidak ada dependency baru.

Perintah aplikasi: `/www/server/php/83/bin/php scripts/test-mariadb.php`. Frontend: `PHP_BIN=/www/server/php/83/bin/php bash scripts/check-ui.sh`. Helper sesi: `python3 -m unittest discover -s tests/Scripts -p 'test_workspace_session.py'`.

## Dampak trial dan batasan

Query baca-saja menunjukkan trial masih **6 akun, 1 proyek, 1 permintaan dan 30 migration**; readiness RAB/DoA false. Tidak ada data, akun, role atau environment trial yang diubah. Migration hanya berjalan pada instance database tes sementara; runtime/worker fixture dibersihkan. Lockfile dan dependensi dipertahankan.

Source/build terbaru sudah berada pada root, tetapi penggunaan DoA pada trial memerlukan penerapan migration RAB dan DoA oleh operator setelah backup/instruksi yang sesuai. Script provision hanya diperbarui pesannya dan tidak dijalankan pada trial. Jangan mengatasi ketidaksiapan schema dengan reset atau menanam approval fixture.

Delegasi ini mencatat tindakan formal atas nama Manager lain; akses mandiri penerima yang sudah dimiliki tetap berlaku. DoA tidak menambah privilege, tidak menyetujui transaksi lama, tidak menandatangani BAST dan tidak mem-posting actual cost. Ketentuan latest tanpa Finance/actual berbasis PO tetap mengikuti AGENTS/register; pekerjaan ini tidak mengubah ledger.

Progres roadmap tetap **23/44 (52,3%)**: DoA melengkapi kelompok persetujuan RAB yang sudah dihitung, bukan menutup kelompok finansial/browser lain. Langkah berikutnya: persetujuan SPP/PO Manager, ledger PO dan acceptance runtime sesuai checklist.
