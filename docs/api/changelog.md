# API changelog — source contract

## 2026-12-20 · Impor dan Ekspor Master `master-transfer1`

- `GET /core/master/{type}/{kind}` mengunduh CSV `template` atau `export`. Jenis master yang tersedia adalah `material_units`, `plants`, `divisions`, dan `departments`.
- `POST /core/master/{type}/preview` menerima isi CSV UTF-8 dan mengembalikan perubahan, kesalahan, jumlah per status, serta basis bila perubahan valid. `POST /core/master/{type}/import` menerima CSV yang sama, basis dan alasan. Basis usang menghasilkan 409. Kedua operasi mengikuti autentikasi dan kunci idempotensi API.

## 2026-12-20 · PDF Ringkasan Project `project-summary1`

- `GET/POST /core/project-summary/templates` membaca riwayat dan menerbitkan versi template oleh Administrator dengan `settings.manage`.
- `GET/POST /core/project/{id}/summary` menampilkan dan membuat generasi PDF. `GET /core/project/{id}/summary/preview` mengembalikan PDF serta header `X-Project-Summary-Basis`. Penyimpanan memakai basis pratinjau dan idempotency key. `GET /core/project/{id}/summary/{file}` mengunduh versi historis setelah memeriksa cakupan dan integritas. Endpoint generasi dengan akhiran `/snapshot` menampilkan data sumber yang tersimpan pada saat PDF dibuat.

## 2026-12-20 · Persetujuan Saya `my-approvals1`

- `GET /core/approvals` membaca antrean terlingkup. Filter `section` menerima `mine`, `waiting` dan `returned`. Respons memuat jenis pengajuan, referensi, pihak yang perlu bertindak, status, alasan yang boleh dibaca, dan metadata halaman. Alur keputusan tetap memakai operasi modul sumber.

## 2026-12-19 · Saran bobot dari effort `effort1`

- Rencana core menerima basis `effort` dan `tasks[].effort_points` opsional. Nilai null mengosongkan poin. Payload lama mempertahankan poin sebelumnya. Detail rencana serta snapshot versi menampilkan poin tersimpan.

## 2026-12-19 · Project Area dan kontrol PO/Receipt `roadmap1`

- `POST/PATCH /core/project` memakai Departemen Engineering yang aktif saat membuat Project atau mengubah area. PATCH dengan area tersimpan mempertahankan snapshot. Persetujuan perubahan area menolak konfigurasi yang berubah sejak usulan.
- `GET /core/settings` menampilkan versi status integrasi. `PUT /core/settings/po_integration_enabled` hanya untuk Administrator dengan `settings.manage`. Payload `value: false` menyimpan versi dan alasan. `true` serta versi kedaluwarsa menghasilkan 409. Endpoint PO/Receipt melaporkan 503 selama Deferred/Disabled.

## 2026-12-19 · F13 QA `qa1`

- Scope Project core pada pembacaan legacy mengikuti assignment aktif. Endpoint file legacy mengecualikan lampiran berklasifikasi core. Alasan unggah Engineering dirahasiakan pada daftar lampiran Client.
- Delivery allocation dan histori merespons 503 saat integrasi Deferred/Disabled. Cost summary, entries dan asset cost sources legacy merespons 503 untuk Project core terlingkup.


## 2026-12-19 · Revisi laporan `report-upload2`

- GET `/dashboard/financial` dan `/dashboard/financial/projects`: `budget_idr` memakai Budget resmi aktif dalam scope Project core. Tambahkan `recorded_spp_known_idr`, `recorded_spp_unknown_items`, dan `integration`. `actual_idr`, `available_idr`, `pending_known_idr`, `pending_unknown_items`, forecast, utilization, overbudget, dan early warning nullable selama PO/Receipt Deferred/Disabled. `cap_allocated_idr` dan `unallocated_cap_idr` hanya Manager. CSV membiarkan nilai tidak tersedia kosong dan menyertakan status integrasi. Filter `overbudget_only=1` menghasilkan 422.
- GET `/reports/procurement-aging` dan ekspor memakai handoff terakhir SPP eksternal non-cancelled, menambah `spp_status` serta `integration`. Pemenuhan dan follow-up nullable, filter `follow_up` ditolak 422. `received_date` berarti tanggal serah terima tercatat. Katalog menambahkan `financial` untuk akun berwenang.
- Retry upload core mengirim Idempotency-Key dan payload multipart versi semula pada hasil ambigu. Tidak menambah route atau mengubah guard idempotensi.

## 2026-12-19 · Tinjauan pembatalan Project

- Detail Project untuk Manager berizin menambahkan `project_cancellation_review`. Histori pembatalan memuat `impact_review` dan `cancellation_impact` jika tersedia.
- Aksi existing `work-status` dengan `cancelled` memerlukan `impact_hash` dari `project_cancellation_review.review_hash` selain versi, alasan, dan tinjauan. Tinjauan kedaluwarsa atau revisi mayor tertunda menghasilkan 409.

## 2026-12-19 · Lifecycle OPE dan hak PIC

- Detail OPE memberi `return_request` kepada Client pemilik atau Manager berizin selama permintaan pengembalian tertunda. Pengiriman ulang dengan kunci baru menghasilkan 409. Replay dengan kunci sama tetap idempoten.
- `target_overdue` tersedia pada daftar dan detail OPE untuk Engineering berwenang. Perhitungan memakai tanggal Asia/Jakarta dan mengecualikan pekerjaan selesai atau batal.
- Notifikasi alih tugas OPE tetap dapat dibaca Leader sebelumnya. `can_open: false` menandai notifikasi tanpa akses ke record.
- Manager yang ditetapkan sebagai PIC dapat menjalankan tindakan Leader OPE. Keputusan revisi atau pembatalan memerlukan Manager selain pengaju.

## 2026-12-19 · Pratinjau penomoran dan Budget Code

- POST `/core/numbering/preview` dapat menerima `definition` sementara, dengan `config_id` dan `config_version` null. Jika `context.plant_id` diisi untuk Budget Code, server membaca master Plant, kategori dasar, tahun penuh, dan register. Konfigurasi serta histori penomoran memerlukan role Administrator.
- GET `/core/materials/{project}/budgets/preview` memakai konteks Project, tahun dan kategori untuk melihat calon kode atau kode revisi yang dipertahankan. Pratinjau tidak mengambil urutan.

## 2026-12-19 · Organisasi, default Engineering dan akun Client

- GET `/users` menyertakan `department_id` untuk menampilkan penempatan organisasi. GET `/core/organizations` mengirim status master sebagai boolean.
- GET `/core/options` mengirim `organization: null` ketika referensi kosong atau hierarki nonaktif. Validasi organisasi aktif tetap berlaku saat membuat draf.
- Perubahan organisasi, default dan akun memeriksa role Administrator serta permission. Penonaktifan bagian hierarki default menghasilkan 409. Tidak ada operasi baru.

## 2026-12-17 · Visibilitas histori dan ringkasan progres Client OPE

- GET `/core/{kind}/{id}` membatasi Client ke event status/resmi dan alasan return/reject; alasan review internal dihilangkan.
- Tambah GET `/core/{kind}/{id}/client-progress`, hanya untuk Client pemilik OPE approved. Respons berisi status kerja, progres agregat, dan milestone tanpa task/kriteria/catatan internal.

## 2026-12-17 · Metadata histori OPE

- GET `/core/{kind}/{id}` menambahkan `actor_name` pada setiap entri `history`; `actor_id`, filter Client, dan scope record tetap sama.
- GET `/core/{kind}/{id}/files` menambahkan `uploaded_by_name` dan `upload_reason` pada dokumen yang memang terlihat oleh pemanggil. Alasan diambil dari audit unggahan yang sudah tersimpan; daftar dokumen dan aturan akses tidak diperluas.
- Perubahan additive, tanpa operasi API baru atau perubahan database.

## 2026-12-14 · Identitas versi server

- GET /me menambahkan field application_version opsional untuk pemeriksaan versi checkout trial.
- Jumlah operasi tetap 131. Field tambahan mempertahankan format v1 yang sudah digunakan.



## 2026-12-13 · Inbox proyek lintas modul

- Tambahkan GET /notifications/workflows dan POST /notifications/workflows/{id}/read.
- Inbox memeriksa ulang role, permission, dan hubungan proyek/dokumen sebelum hitungan serta pagination.
- Kontrak mendokumentasikan 24 jenis peristiwa operasional dan mencakup 131 operasi API.



## 2026-12-13 · Notifikasi penerimaan dan retur

- Tambahkan GET /notifications/receipts dan POST /notifications/receipts/{id}/read.
- Leader menerima dokumen menunggu verifikasi. Member pencatat menerima hasil verifikasi atau penolakan.
- Kontrak mencakup 129 operasi dan tetap memeriksa akses dokumen terkini.



## 2026-12-13 · Notifikasi review RAB

- Tambahkan GET /notifications/budgets dan POST /notifications/budgets/{id}/read.
- Analyst menerima pengajuan sesuai izin review. Leader aktif menerima pengembalian atau rekomendasi.
- Pemeriksaan akses terkini berlaku pada daftar dan tandai dibaca. Kontrak mencakup 127 operasi.



## 2026-12-13 · Notifikasi permintaan

- Tambahkan GET /notifications/requests dan POST /notifications/requests/{id}/read.
- Penerima, izin aksi, dan cakupan permintaan diperiksa saat daftar serta tandai dibaca.
- Kontrak implementasi mencakup 125 operasi. Pemeriksaan kontrak dari generator runtime dan kompatibilitas klien lama masih terbuka.

- Add department master data with legacy user mapping and active department selection.
- Add configurable Fortify MFA enforcement for Engineering sessions and newly issued device tokens.
- Add decimal comparison against the preceding RAB version and scoped task lifecycle notifications.
- Add five API operations. The implementation contract now covers 123 operations.

## 2026-12-12 · Perencanaan dan trial

- Tambahkan `POST /projects/{id}/assign-leader` untuk penggantian Leader dengan alasan, versi proyek, dan pencatatan audit.
- Tambahkan `POST /projects/{id}/schedule-baselines` untuk versi kurva jadwal kumulatif. Ringkasan progres internal memuat kurva aktif, persentase rencana, serta deviasi desimal bertanda ketika data tersedia. Snapshot Client mempertahankan bentuk sebelumnya.
- Selaraskan nama kolom keluaran laporan SPP dan respons konflik pada notifikasi. Leader dapat menggunakan `GET /projects/{id}/members` dan `DELETE /projects/{id}/members/{userId}` untuk melihat dan mencabut keanggotaan proyek. Kontrak implementasi mencakup 118 operasi.

## 2026-12-12

- Add `GET /notifications` to read the authenticated user's current, scoped in-app reminders with pagination and an unread count.
- Add `POST /notifications/{id}/read` to mark the authenticated user's visible reminder as read. The operation follows the existing v1 idempotency header requirement.
- Add a daily development scheduler command for due Procurement follow-ups. The command writes only in-app notifications and creates no external Procurement action.
- These are additive v1 operations. The source contract now covers 114 route/method operations. Full generated-contract validation and MariaDB/browser acceptance remain pending.
