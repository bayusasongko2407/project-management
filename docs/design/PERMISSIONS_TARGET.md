# Overlay permission target dan backlog runtime

D22 revisi 22 Desember 2026: EA/Analyst memiliki akses fungsional Project/OPE lintas tim berdasarkan role/izin, Fixed Asset pada Project applicable, dan role internal membaca Project/OPE sesuai izin modul. Penugasan tim diperlukan untuk tanggung jawab Leader/Member. Cakupan Client tetap OPE sendiri. [Keputusan aktif](../DECISIONS.md).

Status: desain 16 Desember 2026, bukan seed atau perubahan otorisasi. Acuan: [D02/D15/D31–D44](../DECISIONS.md), [ADR-041](../decisions/ADR-041-final-engineering-scope-and-roadmap.md), [matriks](../ROLE_PERMISSION_MATRIX.md).

## Consumer yang ditemukan

`spec/permissions.json` dibaca `database/seeders/EngineeringRolesSeeder.php::run`: roles dibuat dan grants diterapkan dengan syncPermissions. `app/Engineering/AccountRoles.php::keys` membaca roles untuk validasi akun. Pencarian literal nama/path di app, database, routes, resources, tests dan scripts menemukan dua consumer langsung itu. Tes dapat terpengaruh secara tidak langsung melalui seeder. Label JSON `proposed` tidak diperiksa oleh keduanya. Tidak menjalankan seeder atau tes yang memutasi database pada audit dokumentasi ini.

Karena itu JSON asli dipertahankan seluruhnya, termasuk grant Client legacy dan duplikasi. Koreksi runtime H1 masih terbuka: rekonsiliasi grants/policy/scope/API/UI dan uji negatif harus dikerjakan dalam tugas implementasi berizin. Jangan menganggap overlay menutup akses source lama.

## Aturan pengganti untuk desain

| Area | Target | Gap/backlog implementasi |
|---|---|---|
| Administrator sistem | D44 revisi memberi role `administrator` hak kelola sistem dan baca lintas hierarki seluruh modul bisnis aktif secara bawaan tanpa penugasan Project/OPE. Izin dokumen privat diperiksa terpisah. Mutasi operasional dan persetujuan mengikuti role bisnis, status dan D15. | Source `2026.12.20-admin-monitor1` menerapkan kebijakan baca pada consumer API aktif dan menampilkan kemampuan tersebut di UI lewat `data.business_monitor` dari `GET /api/v1/me`. `Persetujuan Saya → Pantau antrean` memisahkan antrean lintas organisasi dari antrean pribadi. Peran `engineering_administration` memiliki mandat operasional tersendiri. |
| Client | hanya create/view/edit/submit OPE milik sendiri sesuai state; list/count/search/export/file memakai scope pemilik | grants `requests.*` bukan OPE; perlu model/policy OPE dan uji lintas pemilik |
| Project, Budget, RAB, SPP/PO, UAT dan Project BAST | Client ditolak; hapus grant desain Client `projects.view`, `projects.scope_confirm`, `uat.accept`, `bast.view/accept/sign/upload` | ubah seeder dan seluruh consumer secara konsisten; jangan sekadar menghapus duplikasi |
| OPE BAST | hanya `ope_bast.view/upload` untuk Engineering dengan kewenangan OPE spesifik | mapping grant/policy spesifik masih desain; tanpa sign, accept, approve atau Client |
| Project draft | Manager membuat Draft dan memilih Leader aktif. Leader yang ditugaskan menyiapkan detail. | API, policy, daftar pilihan dan pewarisan cakupan Leader sejak Draft menunggu implementasi D34. |
| Project keputusan/header | Manager pembuat boleh menyetujui Draft awal sesuai D15/D34. Leader mengusulkan revisi detail. Manager memutuskan usulan sesuai D15. | Server memisahkan persetujuan awal dari keputusan revisi dan membatasi mutasi menurut role serta penugasan. |
| PO/Receipt | Pencatatan mandiri berbasis bukti untuk petugas berwenang sesuai Project, persetujuan D12/D15. Sinkronisasi eksternal Deferred/Disabled. | Pemetaan izin dan pengujian jalur mandiri menunggu F12.6–F12.8. |
| Admin SPP | fungsi berizin pada Engineering, bukan role baru otomatis | pemetaan hak start-process/review dampak belum final; lihat backlog A3 |

## Acceptance revisi D44

- Role `administrator` saja dapat membuka menu dan endpoint baca modul aktif, termasuk rekaman dari dua hierarki tanpa penugasan. Daftar, pencarian, jumlah, agregat, laporan, ekspor dan detail memberi cakupan yang konsisten.
- Akses baca mencakup status dan histori keputusan. Antrean **Menunggu tindakan saya** mengikuti kewenangan keputusan yang efektif pada akun. API mutasi menegakkan peran bisnis, penugasan dan larangan self-approval, termasuk pada akun multi-role.
- Metadata dokumen dapat mengikuti scope baca yang diizinkan. Byte, pratinjau dan unduhan dokumen privat memeriksa izin dokumen sesuai jenis. Data terlindungi dan redaksi audit mengikuti kebijakan modul.
- Client tetap hanya mengakses OPE miliknya sesuai D31/D40. Sinkronisasi eksternal PO/Receipt berstatus Deferred/Disabled. Jalur mandiri D39 menunggu implementasi.

Nama permission baru adalah usulan. Tidak ada grant blanket untuk seluruh Engineering; default deny dan pemeriksaan record/state/field wajib. Tidak ada role/posting Finance; Cost Control adalah Engineering Analyst. [Backlog desain](AUDIT_DESIGN_BACKLOG.md) mencatat detail yang masih memerlukan keputusan.

Kriteria penutupan H1 runtime: tugas berizin tersendiri menyelaraskan seed, Access/policy, route, UI, kontrak source, audit, scope OPE dan uji penolakan Client pada Project/UAT/BAST serta no-self-approval. Gunakan database terisolasi; jangan seed/reset trial engineering_test dari audit ini. Pemilik tindak lanjut: pelaksana implementasi F2.4/F5.8/F12.5 dan penanggung jawab QA; belum ditugaskan ke individu.
