# Rehearsal penerapan dan UAT Engiboard

Cakupan F14.3, F14.4, dan F14.6 pada rilis `2026.12.19-roadmap1`. Keputusan bisnis mengikuti [ADR-041](decisions/ADR-041-final-engineering-scope-and-roadmap.md) dan [register aktif](DECISIONS.md).

## Inventaris Client Request lama

Jalankan pada snapshot stabil yang terisolasi dengan akses baca database. Perintah memakai SELECT dan menampilkan ringkasan secara default. Mode detail menghasilkan JSON Lines berisi ID internal dan harus disimpan pada lokasi privat.

```sh
php artisan engineering:legacy-requests:inventory
umask 077
php artisan engineering:legacy-requests:inventory --details > storage/app/private/legacy-request-inventory.jsonl
```

| Data lama | Pemetaan untuk rekonsiliasi |
|---|---|
| `engineering_requests.id`, nomor, status, versi dan isi | Record historis tetap pada tabel lama. ID dan status tersedia pada laporan detail. |
| `requester_id` dan `leader_id` | Identitas historis memakai foreign key asli. Engineering pemilik proses meninjau status pemohon aktif, nonaktif atau hilang. |
| `engineering_projects.request_id` | Relasi historis dilaporkan sebagai `legacy_project_id`. Project baru memakai alur mandiri. |
| `engineering_documents.request_id` dan `engineering_request_notices.request_id` | Pertahankan relasi dan referensi storage. Laporan menyertakan jumlah per request. |
| `engineering_audit` | Simpan histori bersama backup. Pengujian inventaris mencakup request, pemohon, Project, metadata lampiran dan notifikasi. |

Engineering dan pemilik data mengesahkan keputusan per record yang membutuhkan tindak lanjut, khususnya requester nonaktif/hilang atau dokumen yang perlu ditelusuri ke storage privat. Pertahankan pemilik historis walaupun akun berganti organisasi. Bila pekerjaan masih dibutuhkan, Client aktif yang disahkan mengajukan OPE baru melalui workflow biasa. Rekonsiliasi dilakukan di catatan operator privat, tanpa memindahkan lampiran, menyambungkan OPE ke Project, atau memberi Client akses historis.

## Rencana penerapan schema dan permission

1. Operator mencatat target terisolasi, versi source, versi MariaDB, migrasi sebelum perubahan, scope akun dan persetujuan penerapan. Target mempunyai database, storage dan origin tersendiri. Terapkan gate suite regresi dan dependency dari [laporan F13](sessions/20261219T150224Z-0931ff3c-f13.md) sebelum keputusan rilis.
2. Bekukan write pada target dan hentikan worker/scheduler target selama jendela penerapan. Cadangkan database, private storage, konfigurasi dan versi artefak ke media privat. Pulihkan backup ke instance/schema terpisah dan cocokkan register migrasi, pemilik historis, Project lama, lampiran, file privat dan grant akun.
3. Tinjau `php artisan migrate:status`, `php artisan migrate --pretend` dan file migrasi yang tertunda. Gunakan akun deployment pada target yang sudah diverifikasi. Setelah persetujuan rilis target, jalankan `php artisan migrate --force`, `php artisan db:seed --class=EngineeringRolesSeeder --force`, dan `php artisan db:seed --class=EngineeringOrganizationSeeder --force`. Seeder role menyelaraskan grant role dengan kontrak aktif dan dapat mencabut grant lama. Bandingkan snapshot sebelum/sesudah untuk role dan grant langsung individu.
4. Aktifkan versi source dan config cache target, lalu jalankan smoke web/API dengan akun per peran. Konfirmasi versi footer, status Disabled PO/Receipt, penolakan Client pada Project, dan inventaris legacy. Verifikasi storage dan pemindai target sebelum mengizinkan upload. Untuk FPM yang menonaktifkan fungsi eksekusi proses, konfigurasikan socket Unix dari ClamD nyata di lingkungan target. Pastikan user pool FPM dapat mengakses socket sesuai izin minimum, lalu uji dari aplikasi melalui unggahan PDF bersih dan verifikasi penolakan saat pemindai tidak tersedia.
5. Jika migrasi, skema, grant, akses atau rekonsiliasi gagal, pertahankan isolasi target dan pulihkan pasangan source, database, storage serta konfigurasi dari backup yang telah diuji. Catat selisih dan hasil verifikasi sebelum mengaktifkan kembali traffic.

Latihan sesi ini memakai fixture sintetis pra-migrasi Work Management dan pemulihan SQL ke schema kedua pada MariaDB privat. Rilis target dan pemulihan file privat asli membutuhkan operator target.

22 Desember 2026 · Target trial memiliki scanner persisten dan policy lampiran v1. Uji restore aktual 117 tabel, 111 tabel stabil dan satu dokumen lulus. [Bukti](sessions/20261221T132542Z-47844bce-acceptance.md).

## Skrip UAT untuk pemilik proses

[Lembar UAT trial 22 Desember 2026](UAT_TRIAL_20261222.md) menyediakan 14 skenario manual dan formulir keputusan.

Gunakan akun fixture terpisah dan catat versi, tanggal, peran, hasil aktual serta bukti privat. Engineering Manager, Project Leader, Administrator dan Client menyatakan hasil sesuai peran. Untuk hasil gagal, catat langkah, record fixture, perbedaan aktual dan pengujian ulang.

| Peran | Skenario dan hasil yang diharapkan |
|---|---|
| Administrator | Tinjau organisasi default dan PO/Receipt di Konfigurasi. Simpan status nonaktif dengan alasan. Status sinkronisasi eksternal tetap Disabled, versi bertambah dan perubahan tercatat. Pengadaan mandiri tersedia menurut D39. |
| Project Leader | Lengkapi Draft Project yang ditugaskan Manager, pilih area tujuan dari master aktif dan isi lokasi terpisah. Periksa hierarki, enam tab, penugasan, tugas/subtugas dan usulan Rev.2 setelah approval awal. |
| Engineering Manager | Buat Draft Project dengan Leader, setujui Rev.1 sesuai D15/D34, putuskan revisi Leader, dan uji tunda/lanjut. Putuskan Alokasi Budget resmi langsung dari antrean, putuskan OPE dengan PIC aktif dan periksa riwayat dan larangan self-approval pada tindakan selain pengecualian yang disahkan. |
| Project Member | Laporkan progres subtugas yang ditugaskan, catat penerimaan parsial atau retur sesuai izin, dan pastikan verifikasi independen serta pembatasan informasi harga. |
| Engineering Administration | Catat SPP eksternal per item, bukti dan tanggal serah terima. Siapkan BAST Project sesuai prasyarat dan arsipkan setelah rilis. |
| Engineering Analyst | Catat PO mandiri dengan alokasi item SPP dan bukti resmi. Periksa bahwa Alokasi Budget resmi tidak muncul sebagai tindakan Analyst. Tinjau aktual tahunan dan laporan sesuai scope. |
| Engineering Fixed Asset | Tinjau Project yang ditugaskan dengan dampak aset. Periksa akses daftar dokumen, tindakan aset yang diizinkan, dan penolakan akses sistem. |
| Client pemilik dan Client lain | Pemilik mengajukan OPE dan melihat hasil keputusan. Client lain ditolak pada detail OPE asing. Kedua akun tidak memiliki menu, hak baca atau ekspor Project. |

Bukti rehearsal otomatis dan cakupannya dirangkum pada [catatan sesi](sessions/20261219T154247Z-6b5bd97e-roadmap1.md). Persetujuan UAT dicatat terpisah oleh pemilik proses di lingkungan tujuan.


### Lembar pencatatan UAT target

Isi satu baris untuk setiap skenario pada versi dan lingkungan tujuan yang disetujui. Gunakan referensi bukti privat. Pemilik proses mengisi hasil dan pengesahan setelah menjalankan skenario.

| Skenario | Peran pemilik proses | Hasil aktual | Bukti privat / catatan |
|---|---|---|---|
| Organisasi aktif, penomoran, status integrasi dan audit | Administrator | Belum dinilai | |
| Draf Project yang ditugaskan, perubahan header, enam tab, tugas dan histori Rev.2 | Project Leader | Belum dinilai | |
| Draft dan approval awal Project, keputusan Rev.2 dan OPE | Engineering Manager | Belum dinilai | |
| Progres subtugas, penerimaan dan retur | Project Member | Belum dinilai | |
| SPP, bukti dan BAST Project | Engineering Administration | Belum dinilai | |
| PO mandiri, Budget dan laporan biaya | Engineering Analyst | Belum dinilai | |
| Scope Project dan aset | Engineering Fixed Asset | Belum dinilai | |
| OPE milik sendiri dan penolakan lintas akun serta Project | Client | Belum dinilai | |

Versi dan lingkungan: ______ · Tanggal: ______ · Referensi pengesahan pemilik proses: ______
