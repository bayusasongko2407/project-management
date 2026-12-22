# Role & permission matrix

EA adalah **Engineering Administration** (`engineering_administration`). Peran ini menangani administrasi operasional Engineering. ADM adalah **Administrator** (`administrator`) yang mengikuti D44.

## Cakupan role aktif sesuai D22 revisi

| Role | Baca Project/OPE | Operasional |
| --- | --- | --- |
| Administrator | Seluruhnya sesuai D44 | Pengelolaan sistem; tindakan bisnis mengikuti role bisnis yang sah |
| Engineering Manager | Seluruhnya | Portofolio dan keputusan berwenang |
| Engineering Administration | Seluruhnya | Administrasi, RAB/SPP dan dokumen sesuai izin/status |
| Engineering Analyst | Seluruhnya | RAB, PO, monitoring biaya dan review sesuai izin/status |
| Engineering Fixed Asset | Seluruhnya | Project dengan dampak aset applicable dan penugasan sah, sesuai izin aset |
| Project Leader | Seluruhnya | Project/OPE yang dipimpin atau diikuti sesuai kewenangan |
| Project Member | Seluruhnya | Penugasan aktif dan tugas yang diberikan |
| Client | OPE sendiri | Pengajuan dan tindakan pemilik sesuai status |

Akses fungsional EA/Analyst tidak memerlukan daftar anggota. Role Fixed Asset dapat mengelola aset applicable tanpa membership. Dokumen privat dan nilai biaya khusus tetap tunduk pada izin, scope data, serta guard modul. Daftar anggota tetap dapat mencatat kontribusi tim yang benar-benar ditugaskan. Histori keanggotaan dipertahankan.

Pada OPE approved, Manager yang ditetapkan sebagai PIC dapat menjalankan tindakan Leader. Manager lain memutuskan revisi dan pembatalan yang diajukannya. Leader yang diganti tetap dapat membaca notifikasi alih tugas miliknya. Akses OPE mengikuti D22 revisi dan izin tindakan; penugasan tetap menentukan tanggung jawab PIC dan tugas.

Pada source `2026.12.19-identity1`, perubahan profil dan akses akun, master organisasi, dan default Engineering memerlukan role Administrator bersama permission terkait. Client memakai role tunggal. Penyimpanan role Client membersihkan izin langsung lama, dan boundary OPE tetap memeriksa kepemilikan.

**D34 revisi.** Target membatasi pembuatan Draft Project kepada Engineering Manager. Project Leader yang ditugaskan dapat melengkapi Draft, menandainya siap ditinjau dan mengusulkan revisi setelah Disetujui. Manager pembuat dapat menyetujui draf awal sesuai D15/D34. Manager memutuskan revisi dari Leader dan perubahan status utama. Administrator membaca sesuai D44.

`projects.register` adalah registrasi Request legacy oleh EA, bukan kapabilitas create draft target. `requests.*`, `projects.scope_confirm`, publikasi Client, `uat.accept`, serta grant manual `po.*`/`receipts.*` di bawah adalah referensi legacy; D39 tetap Deferred/Disabled tanpa fallback. Rancangan penggantinya ada pada [overlay permission](design/PERMISSIONS_TARGET.md). `ope_bast.*` hanya kandidat Engineering dengan kewenangan OPE spesifik, bukan grant otomatis semua Engineering.

D31/D33/D40 membatasi Client hanya pada OPE miliknya. Untuk BAST OPE, user Engineering dengan kewenangan terhadap OPE dapat melihat dan mengunggah dokumen; aksi tanda tangan/penerimaan/persetujuan serta akses Client dikesampingkan. Permission `requests.*` adalah workflow lama, bukan grant OPE; kolom Client pada permission tersebut harus ditolak. Baris `ope.*` di bawah adalah rancangan target yang belum menjadi grant source. Client tidak mendapat Project, Project Budget, SPP/PO, UAT atau Project BAST. Akses BAST OPE milik Client tidak diberikan dalam scope aktif; BAST OPE hanya dapat dilihat/diunggah oleh Engineering berwenang pada OPE terkait. Procurement tidak memiliki role.
✓ = candidate permission, bukan akses semua record. Semua action juga memerlukan policy, scope, state, and field-level visibility. Deny by default; role union tidak bypass separation of duties. No super-admin blanket Gate::before.

| Permission | ADM | EM | PL | PM | EA | FA | AN | CL |
|---|---|---|---|---|---|---|---|---|
| users.manage | ✓ | — | — | — | — | — | — | — |
| roles.manage | ✓ | — | — | — | — | — | — | — |
| settings.manage | ✓ | — | — | — | — | — | — | — |
| api_tokens.admin | ✓ | — | — | — | — | — | — | — |
| audit.system.view | ✓ | — | — | — | — | — | — | — |
| requests.create | — | — | — | — | — | — | — | — |
| requests.view | — | ✓ | ✓ | — | ✓ | — | ✓ | — |
| requests.submit | — | — | — | — | — | — | — | — |
| requests.verify | — | — | — | — | ✓ | — | — | — |
| requests.decide | — | ✓ | — | — | — | — | — | — |
| ope.create | — | — | — | — | — | — | — | ✓ |
| ope.view_own | — | — | — | — | — | — | — | ✓ |
| ope.update_own | — | — | — | — | — | — | — | ✓ |
| ope.submit | — | — | — | — | — | — | — | ✓ |
| ope.view_assigned | — | — | ✓ | — | — | — | — | — |
| ope.review | — | ✓ | — | — | — | — | — | — |
| ope.delegate | — | ✓ | — | — | — | — | — | — |
| projects.view | — | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — |
| projects.create_draft (target D34) | — | ✓ | — | — | — | — | — | — |
| Siapkan detail Draft dan tandai siap ditinjau | — | — | ✓ (ditugaskan) | — | — | — | — | — |
| projects.approve (usulan) | — | ✓ | — | — | — | — | — | — |
| Ajukan perubahan detail Project Disetujui | — | — | ✓ (ditugaskan) | — | — | — | — | — |
| projects.assign | — | ✓ | — | — | — | — | — | — |
| projects.plan | — | — | ✓ | — | — | — | — | — |
| projects.scope_confirm | — | — | — | — | — | — | — | — |
| projects.progress.publish | — | — | ✓ | — | — | — | — | — |
| projects.close.submit | — | — | ✓ | — | — | — | — | — |
| projects.close.approve | — | ✓ | — | — | — | — | — | — |
| wbs.manage | — | — | ✓ | — | — | — | — | — |
| tasks.manage | — | — | ✓ | — | — | — | — | — |
| tasks.update_own | — | — | — | ✓ | — | — | — | — |
| tasks.verify | — | — | ✓ | — | — | — | — | — |
| budget.view | — | ✓ | ✓ | — | ✓ | ✓ | ✓ | — |
| budget.draft | — | — | ✓ | — | — | — | — | — |
| budget.submit | — | — | ✓ | — | — | — | — | — |
| budget.review | — | — | — | — | — | — | ✓ | — |
| budget.approve | — | ✓ | — | — | — | — | — | — |
| annual_budget.manage | — | ✓ | — | — | — | — | — | — |
| annual_budget.review | — | — | — | — | — | — | ✓ | — |
| spp.view | — | ✓ | ✓ | — | ✓ | — | ✓ | — |
| spp.record | — | — | — | — | ✓ | — | — | — |
| spp.revise | — | — | — | — | ✓ | — | — | — |
| spp.submit_external | — | — | — | — | ✓ | — | — | — |
| procurement.follow_up | — | — | — | — | — | — | ✓ | — |
| po.view | — | ✓ | ✓ | — | ✓ | ✓ | ✓ | — |
| po.record | — | — | — | — | — | — | ✓ | — |
| po.revise | — | — | — | — | — | — | ✓ | — |
| delivery.track | — | — | — | — | — | — | ✓ | — |
| receipts.record | — | — | — | ✓ | — | — | — | — |
| receipts.verify | — | — | ✓ | — | — | — | — | — |
| receipts.documents | — | — | — | — | ✓ | — | — | — |
| cost.view | — | ✓ | ✓ | — | — | — | ✓ | — |
| cost.analyze | — | — | — | — | — | — | ✓ | — |
| cost.exception_ack | — | ✓ | — | — | — | — | — | — |
| assets.view | — | ✓ | ✓ | — | ✓ | ✓ | ✓ | — |
| assets.manage | — | — | — | — | — | ✓ | — | — |
| assets.verify | — | — | — | — | — | ✓ | — | — |
| testing.record | — | — | ✓ | ✓ | — | — | — | — |
| testing.verify | — | — | ✓ | — | — | — | — | — |
| uat.accept | — | — | — | — | — | — | — | — |
| punch_list.manage | — | — | ✓ | — | — | — | — | — |
| punch_list.resolve | — | — | — | ✓ | — | — | — | — |
| ope_bast.view | — | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — |
| ope_bast.upload | — | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — |
| bast.view | — | ✓ | ✓ | — | ✓ | ✓ | — | — |
| bast.submit | — | — | ✓ | — | — | — | — | — |
| bast.prepare | — | — | — | — | ✓ | — | — | — |
| bast.verify | — | — | ✓ | — | — | — | — | — |
| bast.release | — | ✓ | — | — | — | — | — | — |
| bast.accept | — | — | — | — | — | — | — | — |
| bast.sign | — | ✓ | ✓ | — | — | — | — | — |
| bast.upload | — | — | — | — | ✓ | — | — | — |
| bast.archive | — | — | — | — | ✓ | — | — | — |
| reports.view | — | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — |
| documents.manage | — | — | ✓ | — | ✓ | ✓ | — | — |
| audit.business.view | — | ✓ | — | — | — | — | ✓ | — |
| notifications.own | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — |

OPE BAST permissions are role candidates for Engineering users only; every access additionally requires authorization to the specific OPE. Client has no OPE BAST grant in the current scope. Signing, acceptance, and approval permissions are intentionally absent.

## Scope/field rules
- ADM pada source aktif memiliki hak kelola akun, peran, pengaturan dan audit sistem. Pengelolaan token administratif mencakup metadata dan pencabutan.
- Target D44 revisi memberi role `administrator` hak baca lintas hierarki pada semua modul aktif tanpa penugasan atau izin per akun. Tanda `—` untuk izin baca ADM pada tabel lama bukan acuan desain D44 revisi. Penerapan grant dan policy baru dilacak di [overlay permission](design/PERMISSIONS_TARGET.md). Dokumen privat memerlukan izin sesuai jenis dan tindakan bisnis mengikuti peran yang berwenang.
- EM: portfolio engineering single company sesuai assignment authority; approval limit D15; no editing posted PO.
- PL: department-wide Project/OPE reading under D22; assigned project for task assignment and WBS; no budget final approval; may see PO cost on assigned project.
- PM: member of project and assigned tasks, technical/receipt data only; no budget/PO price, no approval.
- EA: department-wide engineering administrative scope under D22; view budget code and relevant values needed for SPP, PO references, no PO edit. Scope documents by purpose.
- FA: asset-related project only; only eligible asset-related PO lines/cost allocations, no unrelated cost.
- AN: engineering portfolio for Cost Control dan follow-up Procurement; source legacy dapat mencatat PO eksternal, namun target D39 melarang fallback manual dan menonaktifkan integrasi sampai gate terpenuhi. Tidak menyetujui Budget atau menandatangani atas nama orang lain.
- CL: target access is own OPE only; no Project, budget, WBS, RAB, SPP/PO, UAT or Project BAST. OPE permissions above are target only and not yet deployed. No Client OPE BAST access; Engineering users with OPE authorization may view/upload OPE BAST documents. Signing/acceptance/approval is outside current scope.
- User deactivation, assignment removal, role change revoke/invalidate access immediately. Report/export use same scope as API. Privileged permission changes logged and require step-up; no grant to self without independent authorization.

Machine-readable **runtime seed input**: `spec/permissions.json` dibaca EngineeringRolesSeeder; daftar role juga dibaca AccountRoles. Label proposed di JSON tidak mencegah pemakaian runtime. Grant legacy Client belum direkonsiliasi pada sesi dokumentasi ini. Jangan menjalankan seed dari rancangan target; lihat [consumer dan gap](design/PERMISSIONS_TARGET.md). Policy scope wajib di luar grant.

Annual budget creation and approval must be by distinct authorized actors; if only one Manager exists, D15 blocks capped annual approval until routing agreed. `projects.view` grants only project overview; nested tasks/WBS/testing/receipts require additional domain policy and field filtering (Client has no Project access; OPE-only policy is separate from legacy requests permissions).

D23 (CONFIRMED): Administrator dengan users.manage menentukan kewajiban verifikasi email pada saat pembuatan akun. Default true; false menyetujui akses email dan diaudit. Grant role, scope bisnis, MFA, dan larangan self-review tetap sama. Lihat [ADR-025](decisions/ADR-025-administrator-email-verification-choice.md).

Perluasan D23: users.manage juga melindungi persetujuan email akun lama secara individual, dengan password, alasan, versi, dan pengikatan alamat email. Target harus akun aktif lain. Tidak ada perubahan grant bisnis atau self-review. [ADR-027](decisions/ADR-027-existing-account-email-approval.md).

## DoA RAB doa1

Kedua pihak wajib Manager aktif dengan budget.approve, budget.view dan projects.view yang sudah ada. DoA tidak memberikan role/permission baru dan tidak mengizinkan Administrator bypass. Daftar/history hanya untuk pemberi atau penerima dengan akses proyek saat ini; kandidat hanya mengeluarkan ID/nama Manager, tanpa email.

[Laporan dan bukti](DOA_RAB_IMPLEMENTATION.md).

## Tambahan cost1

- po.approve: hanya Engineering Manager; persetujuan SPP juga memerlukan spp.view; keputusan PO tetap po.view/projects.view dan larangan self-approval.
- costs.view: Manager, Engineering Analyst, Project Leader; Leader dibatasi proyek yang dipimpinnya.
- po.revise: Analyst mengajukan nilai/kurs dengan bukti privat; bukan langsung menimpa nilai approved.
- Detail/bukti bersama PO kini juga untuk Manager sesuai kebutuhan review/approval. Client, Member, Administrator sistem dan EA tidak memperoleh akses biaya baru.

Delapan role tetap; permission di spec/permissions.json diuji melalui seeder pada instance privat. Tidak menjalankan seeder pada trial. [Laporan](PO_COST_IMPLEMENTATION.md).

## Nilai aset asset2

- assets.allocate: Engineering Fixed Asset saja; tetap membutuhkan assets.costs.view/assets.view/projects.view dan proyek applicable.
- assets.costs.view: Fixed Asset, Manager, Analyst, Leader dalam scope proyek aset; EA/Client/Member/Administrator sistem tidak mendapat akses nilai baru.
- assets.verify: tetap Fixed Asset, sekarang juga untuk command verifikasi nilai yang terpisah; pencatat/pengoreksi teknis dan pengalokasi nilai dilarang memverifikasi nilai sendiri.

Tidak menambah role Finance, akses bukti PO bersama untuk Fixed Asset, atau bypass bisnis Administrator. [Laporan](ASSET_COST_IMPLEMENTATION.md).

## BAST/penutupan/KPI handover1

> Catatan handover1 berikut adalah riwayat grant source. Client Project/BAST tidak menjadi grant target D31/D40; lihat overlay permission. Tidak ada perubahan grant runtime pada sesi dokumentasi ini.

- bast.view diperluas kepada Client untuk rilis pada proyek miliknya; endpoint draf tetap internal. bast.sign bagi Manager, Client dan Fixed Asset yang ditunjuk. bast.release Manager bukan pengaju/penyusun/peninjau. EA menyiapkan/mengunggah/memverifikasi PDF serta mengarsipkan; verifikator unggah berbeda dari pengunggah.
- closeout.view/followup bagi Manager, Leader, Analyst, EA, FA dan Member dengan scope masing-masing. closeout.submit hanya Leader aktif proyek; closeout.decide hanya Manager bukan pengaju. Tidak ada review wajib Analyst/EA/FA. Member hanya kewajiban/bukti sendiri.
- KPI finansial memerlukan reports.view/costs.view/budget.view/projects.view dan role Manager/Analyst/Leader; Leader hanya proyek sendiri tanpa cap perusahaan. Tidak memperluas akses biaya Client/EA/Member/Administrator sistem.

Delapan role dipertahankan; seeder/permission baru hanya diuji pada instance privat, belum diterapkan ke trial. [ADR-036](decisions/ADR-036-final-bast-and-closeout.md).

