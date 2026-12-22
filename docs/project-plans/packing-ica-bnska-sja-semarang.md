# Rencana tugas Mesin Packing ICA — SJA Semarang

Proyek tujuan sesuai instruksi pengguna: **Penambahan 1 Unit Mesin Packing ICA – Line BNSKA R&G, SJA Semarang**.

[CSV 21 tugas](packing-ica-bnska-sja-semarang-tasks.csv) mempertahankan judul, WBS, fungsi penanggung jawab, tanggal, bobot dan pendahulu dari instruksi pengguna. Tanggal memakai ISO; `weight_percent` adalah persen (5.00 berarti 5%), bukan `weight_units` internal aplikasi. Kolom `assignee_id` berisi 24 sesuai persetujuan pengguna pada sesi kelanjutan; fungsi PIC asli tetap dipertahankan sebagai konteks rencana. File ini adalah bahan penyiapan data, bukan klaim tersedia fitur impor CSV pada aplikasi.

## Pemeriksaan 15 Desember 2026

PASS: baca ulang CSV 21 baris, kode tugas/WBS unik, total bobot 100%, subtotal enam kelompok 10/40/15/15/15/5%, 24 hubungan pendahulu valid tanpa siklus, tanggal mulai tidak melewati selesai dan tanggal pendahulu tidak melewati mulai penerus. Jadwal 15 Desember 2026–31 Januari 2027. T20–T21 tetap pada hari yang sama sesuai instruksi; urutan dalam hari belum ditetapkan.

## Status penerapan

**Selesai dimasukkan pada 15 Desember 2026 melalui koneksi `.env.testing`.** Proyek tujuan adalah #3 Penambahan 1 Unit Mesin Packing ICA, status planning, Leader #21. Seluruh 27 WBS sudah tersedia dan dipertahankan. T01 existing ID #1 cocok CSV; ditambahkan 20 tugas T02–T21 dengan ID #2–#21 dalam satu transaksi melalui controller existing, validasi akses dan audit. Total akhir 21 tugas, bobot 100%, 24 dependensi; pada input awal seluruhnya todo versi 1; versi terkini mengikuti revisi di bawah.

Pengguna menyetujui seluruh T02–T21 ditugaskan ke **Member (#24)**, anggota proyek aktif dengan role project_member yang sama dengan assignee T01. Fungsi PIC asli pada CSV adalah konteks rencana dan tidak menambah akun/role. Baca ulang dan pengulangan idempoten menghasilkan 0 tugas tambahan; 20 audit batch dan 21 notifikasi assigned total terverifikasi. Tidak melakukan reset/migrasi/seed atau perubahan environment. APP_ENV tetap local. Tes otomatis/backend/frontend/browser tidak dijalankan; yang diperiksa adalah data aktual melalui koneksi baru.

Source saat ini mewajibkan assignee_id akun Project Member aktif yang menjadi anggota proyek; fungsi/divisi belum dapat digunakan langsung sebagai assignee. Jangan membuat akun Supplier/Purchasing atau memetakan semua tugas ke satu orang tanpa instruksi. Supplier/Purchasing di daftar ini merupakan fungsi rencana, bukan pemberian role/akses baru.

## Penerapan berikutnya

Input rencana telah selesai. Saat koreksi selanjutnya, baca tugas existing dan versi terkini agar tidak terduplikasi. Pertahankan WBS, pemetaan fungsi/akun dan workflow akses existing; perubahan penugasan memerlukan pemetaan member yang sah. Catatan sesi `20261215T022503Z-55c1ef69` memuat bukti dan batas verifikasi.

T21 adalah tugas jadwal; pencatatan rencana tidak menerbitkan BAST, menyetujui dokumen, mengubah status proyek atau mengaktifkan schema handover pada trial.

## Milestone dan kurva rencana

[CSV M01–M10](packing-ica-bnska-sja-semarang-milestones.csv) memuat judul, WBS, tanggal, progres kumulatif dan kriteria penerimaan dari pengguna. Sepuluh milestone telah tersimpan pada proyek #3 (ID #1–#10), semua masih planned dengan tanggal aktual kosong. Persentase kumulatif disimpan sebagai kurva baseline jadwal versi 2 dengan 10 titik; versi 1 dengan 9 titik tetap tersimpan. Versi 2 menambahkan M09 pada 30 Januari 2027 sebesar 95%. Persentase ini adalah rencana; pencapaian aktual tetap mengikuti verifikasi tugas dan milestone.

Verifikasi data tiap milestone/WBS/kriteria dan kurva lulus, audit batch 10 create_milestone dan 1 record_schedule_baseline terkonfirmasi. Pengulangan melalui koneksi baru membuat 0 milestone dan 0 baseline tambahan. Tidak ada reset/migrasi/seed atau penerbitan BAST; 21 tugas dan bobot 100% tetap. Sesi `20261215T023140Z-c4f70f23`.

## Revisi tugas terbaru

Daftar terbaru pengguna diterapkan pada ID tugas existing, dengan 12 perubahan dan 9 tugas dipertahankan. CSV kini mengikuti judul terbaru, termasuk safety check T15 (WBS 5.2, 26 Januari, bobot 2%) sebelum function test T16 (WBS 5.1, 27 Januari, bobot 3%). Tugas yang berubah menjadi versi 2; tugas lainnya tetap versi 1. Seluruh assignee tetap Member (#24), PIC fungsi tetap disimpan pada CSV.

WBS yang diminta secara bersyarat sudah lengkap sampai 6.2: tidak ada WBS baru atau duplikasi. Tetap 21 tugas/100%, subtotal 10/40/15/15/15/5%, 24 dependensi, 10 milestone dan baseline terakhir versi 2. [Gantt rencana 48 hari kalender dan rekap bobot](packing-ica-bnska-sja-semarang-gantt.md) dibuat dari CSV terbaru; ini dokumen rencana, belum diuji render browser dan bukan penambahan UI aplikasi. Sesi `20261215T023411Z-0f527fa5`, verifikasi baca ulang dan pengulangan idempoten lulus, audit 12 update_task tercatat.

## Draf RAB agregat 2027

Tiga baris agregat telah disimpan sebagai **draf revision 1**, total Rp18.601.929.000: Investasi Instalasi Rp1.250.000.000, Investasi Mesin Rp17.255.929.000, dan Investasi Non Computer Rp96.000.000. Kode aplikasi memakai INS4-26-04, ME4-26-01, NC4ENG-26-01 karena validasi kode menolak spasi; kode asli tercatat pada notes tiap baris. Tidak ada rincian RAB-001–RAB-033 atau harga barang yang dimasukkan. Draf belum diajukan/review/approved dan bukan pagu resmi sampai proses persetujuan selesai.

## Konvensi Kode Budget SPP · 15 Desember 2026

Atas klarifikasi pengguna, kode RAB internal RAB-001–RAB-033 dipakai sebagai **Kode Budget pada item SPP**. Sumber pagu tetap tiga kelompok RAB agregat: kode asli INS4 26-04, ME4 26-01, dan NC4ENG 26-01 (di aplikasi tersimpan dengan tanda hubung). Hubungan setiap kode item ke kelompok approved harus terlihat dan tersimpan; detail tanpa harga tidak menambah total pagu. Tanggal dalam daftar SPP terdahulu adalah simulasi rencana, bukan tanggal dokumen aktual. Source SPP saat ini belum memiliki pemetaan/tampilan tersebut, jadi daftar itu belum didaftarkan sebagai SPP aktual.
