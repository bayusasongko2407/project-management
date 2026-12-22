# Manual pengguna Engiboard

**Workspace aktif:** gunakan `/work`. Rujukan layar `/engineering` di panduan historis berlaku untuk rilis sebelum penghapusan workspace lama pada 17 Desember 2026.

Baca [overlay keputusan aktif](../SPECIFICATION_OVERLAY.md) untuk batas baseline yang digantikan dan [gap source](../SOURCE_SCOPE.md) sebelum memakai prosedur historis. Input PO/Receipt manual, Client Project/UAT/BAST dan registrasi Request menjadi Project pada riwayat bukan prosedur target. [Backlog desain](../design/AUDIT_DESIGN_BACKLOG.md) tidak memberi hak atau fitur baru.

Panduan ini merangkum perilaku source historis **2026.12.15-handover1** dan bukan prosedur operasional untuk seluruh scope final 16 Desember 2026. D30 menetapkan Project sebagai workspace internal Engineering; D31 memberi Client akun terbatas hanya untuk OPE. Project tetap tidak dapat diakses Client. OPE/Project manual di bawah menjelaskan target yang belum seluruhnya tersedia di source.

**Status penerapan:** BAST final, penutupan, ledger PO dan fitur terkait tersedia pada source. Catatan trial terakhir menunjukkan schema baru belum diterapkan. Panduan ini tidak menyatakan seluruh fitur sudah bisa dipakai pada URL trial. Bila aplikasi menampilkan “migrasi belum diterapkan”, laporkan kepada operator; jangan mengubah data untuk melewati prasyarat.

## Mulai dari sini

1. Baca [cara masuk dan navigasi](MULAI.md).
2. Pilih panduan peran pada tabel berikut.
3. Gunakan [alur kerja dan katalog kasus](#alur-kerja) untuk pekerjaan lintas peran.
4. Jika terhenti, baca [penanganan kendala](KENDALA.md), lalu sertakan nomor dokumen dan pesan error saat meminta bantuan.

| Peran | Fokus | Manual |
| --- | --- | --- |
| Administrator sistem | Akun, departemen, akses email dan audit akun | [Administrator](peran/ADMINISTRATOR.md) |
| Engineering Manager | Keputusan, plafon, penugasan Leader, BAST dan penutupan | [Manager](peran/MANAGER.md) |
| Project Leader | Survei, WBS/RAB, tim, verifikasi pekerjaan, UAT dan pengajuan penutupan | [Leader](peran/LEADER.md) |
| Project Member | Tugas, penerimaan/retur, pengujian dan perbaikan temuan | [Member](peran/MEMBER.md) |
| Engineering Administration (EA) | SPP, dokumen dan arsip BAST; bukan approval OPE | [EA](peran/EA.md) |
| Engineering Analyst | Review RAB, Cost Control, Procurement eksternal, PO dan analisis biaya | [Analyst](peran/ANALYST.md) |
| Engineering Fixed Asset (FA) | Register teknis aset, alokasi/verifikasi nilai dan mengetahui BAST | [Fixed Asset](peran/FIXED_ASSET.md) |
| Client | Membuat, melihat dan mengelola OPE miliknya; tidak mengakses Project | [Client—OPE](peran/CLIENT.md) |

Procurement bekerja di luar aplikasi. Client hanya dapat mengakses OPE miliknya sesuai D31/D33/D40; Client tidak mengakses Project. Kebijakan BAST Project D24 dan alur UAT eksternal tidak boleh disimpulkan dari manual legacy. Untuk BAST OPE, Engineering berwenang dapat melihat dan mengunggah dokumen; tanda tangan/penerimaan/persetujuan serta akses Client dikesampingkan. Tidak ada role Procurement atau Finance. Satu akun yang memiliki beberapa peran tetap dilarang memeriksa atau menyetujui pengajuannya sendiri pada tindakan yang mensyaratkan pemisahan petugas.

## Alur kerja

[Katalog 52 kasus dengan tautan langsung](KATALOG_KASUS.md).

Diagram berikut adalah target kebijakan OPE/Project; beberapa layar dan alur OPE/Project baru belum tersedia pada source.

```mermaid
flowchart TD
    A[Client mengajukan OPE] --> B[Engineering Manager meninjau]
    B -->|Perlu perbaikan| A
    B -->|Setuju + menetapkan Project Leader| C[OPE mandiri: perencanaan dan pelaksanaan]
    B -->|Tolak| X[OPE ditolak dengan histori]
    D[Engineering membuat Project Draft terpisah] --> E[Manager meninjau Project]
    E -->|Setuju + menetapkan Project Leader| F[Project Planning dan eksekusi]
    E -->|Perbaikan atau penolakan| D
    C -. Komponen WBS/progres dapat digunakan ulang; data tidak digabung .- F
    F --> G[Budget allocation terpisah dari material RAB]
    G --> H[SPP dibuat eksternal lalu dicatat aktual]
    H -. PO/Receipt integration Deferred dan Disabled .-> I[Integrasi masa depan setelah readiness]
```

Diagram menunjukkan ketergantungan umum. Pekerjaan lapangan dan pengadaan dapat berjalan paralel sesuai prasyarat. Proyek tanpa pengadaan tidak perlu membuat transaksi SPP/PO fiktif; proyek tanpa aset memerlukan penetapan tidak terkait aset dengan alasan.

| Kasus | Cakupan | Panduan |
| --- | --- | --- |
| K01–K07 | Referensi alur lama Request/registrasi dan pergantian Leader; lihat OPE untuk target | [Permintaan dan proyek](alur/01-PERMINTAAN-PROYEK.md) |
| K08–K16 | Scope, WBS, tim, tugas, progres, baseline, RAB, cap dan DoA | [Perencanaan dan anggaran](alur/02-RENCANA-ANGGARAN.md) |
| K17–K26 | SPP, approval, handoff, koreksi/batal, follow-up, PO, revisi/batal biaya | [SPP dan PO](alur/03-SPP-PO.md) |
| K27–K33 | Penerimaan/retur, ETA, aset dan perubahan sumber nilai | [Penerimaan dan aset](alur/04-PENERIMAAN-ASET.md) |
| K34–K44 | Pengujian, temuan, UAT, dua jalur BAST dan koreksi | [Pengujian dan BAST](alur/05-UAT-BAST.md) |
| K45–K52 | Penutupan, pengecualian, tindak lanjut, KPI, laporan dan notifikasi | [Penutupan dan pemantauan](alur/06-PENUTUPAN-LAPORAN.md) |
| E01–E12 | Login/verifikasi, menu/izin, konflik versi, unggahan, error dan integritas | [Penanganan kendala](KENDALA.md) |

## Batas panduan

Katalog K01–K52 dan panduan role yang belum diperbarui adalah referensi perilaku source/keputusan historis, bukan langkah target terkini. Panduan prosedural dibatasi pada fitur UI dan aturan server yang benar-benar tersedia. OPE dan Project terbaru adalah target desain; jangan menganggapnya sudah diterapkan. Fitur Non-PO, DoA selain RAB, monitoring departemen melalui grant khusus, pembukaan kembali proyek closed, laporan historis as-of dan konfigurasi operasional lengkap belum menjadi prosedur aktif dalam manual ini. D21 historis tentang Client Request tidak disahkan ulang melalui aturan satu SPP–satu proyek.

[Glosarium dan status](GLOSARIUM.md) · [Sumber rujukan dan pemeliharaan](REFERENSI.md). Manual tidak berisi kredensial, data pribadi trial, atau contoh persetujuan yang dapat diterapkan ke transaksi nyata. Contoh angka bertanda **ILUSTRASI** hanya untuk memahami perhitungan.
