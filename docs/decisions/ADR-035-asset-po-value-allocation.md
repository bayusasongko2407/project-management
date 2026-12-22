# ADR-035 · Alokasi nilai aset dari actual PO dan verifikasi independen

14 Desember 2026. Status: diterapkan pada source development **2026.12.14-asset2**. Melanjutkan [ADR-013](ADR-013-project-asset-register.md), [keputusan final ADR-030](ADR-030-final-financial-and-operational-policy.md) dan [ledger PO ADR-034](ADR-034-po-cost-ledger-and-reconciliation.md). Tidak mengubah kebijakan bisnis, mengaktifkan produksi atau memberi izin migrasi trial.

## Scope dan sumber yang memenuhi syarat

Nilai aset merupakan atribusi teknis atas actual PO, bukan actual tambahan, depresiasi, disposal, jurnal kapitalisasi atau posting Finance. Sumber adalah alokasi PO pada **proyek aset yang sama**, mempunyai event approved/cancel dan saldo ledger positif yang cocok dengan snapshot/hash event tersebut. PO belum approved, sumber nol, sumber dengan selisih ledger/hash atau proyek lain tidak memenuhi syarat. PO yang dibatalkan parsial tetap dapat menjadi sumber sebatas actual bagian diterima yang dipertahankan.

Tidak membuat aturan kapitalisasi CAPEX/OPEX atau menganggap kategori teks aset sebagai keputusan akuntansi. WBS aset dan kode sumber tetap dapat ditelusuri; tidak menebak kewajiban satu WBS aset sama persis dengan seluruh WBS sumber. Tidak menduplikasi nilai aset asal pada catatan modifikasi. Aset tanpa nilai PO tetap dapat dicatat/diverifikasi teknis; tidak diberi alokasi atau verifikasi nilai nol palsu.

## Otorisasi dan batas nilai

- `assets.allocate` hanya Engineering Fixed Asset, dengan `assets.costs.view`, assets.view/projects.view serta cakupan proyek aset applicable yang sama dengan register teknis.
- `assets.costs.view` untuk Fixed Asset, Manager, Analyst, dan Leader proyek dalam scope. EA, Client, Member dan Administrator sistem tidak memperoleh akses nilai baru.
- Fixed Asset memperoleh **proyeksi sumber proyek**: ID alokasi/PO, nomor PO, tanggal, kode anggaran, actual IDR, total teralokasi, sisa, status integritas dan referensi event/hash. Tidak mengungkap bukti PO bersama, vendor, nominal dokumen valas atau data proyek lain.
- Total alokasi seluruh aset per sumber tidak boleh melebihi saldo actual eligible. IDR disimpan sebagai string desimal utuh, dihitung Brick Math; tidak memakai float.
- Edit mengirim asset_version, cost_version, alasan serta setiap source_event_id terkini. Duplikat sumber, sumber yang berubah, kuantitas uang invalid, versi lama dan perubahan tanpa perbedaan ditolak. Alokasi kosong berarti melepas seluruh alokasi, dengan riwayat tetap utuh.

Mutasi mengunci proyek, aset dan sumber dalam urutan stabil. Mutex proyek sama dengan ledger PO, sehingga perubahan PO serta alokasi aset terserialisasi. Konflik guard akun/FK notifikasi memakai rollback penuh + 409 yang sudah disediakan cost1; transaksi dengan sisa tidak cukup mendapat 422. Uji dua proses menggunakan guard sebenarnya dan dua aset berbeda yang memperebutkan sumber 120 dengan usulan masing-masing 80.

## Riwayat dan verifikasi nilai

Migration 2026_12_14_210000 menambah cost_version pada aset dan empat tabel: alokasi current, event alokasi, verifikasi nilai, serta event perubahan sumber. Tidak melakukan backfill biaya/approval/verifikasi lama. Current alokasi dapat diganti secara atomik; setiap perubahan menyimpan before/after, alasan, aktor, cost_version, timestamp dan SHA-256 snapshot after. Riwayat bersifat append-only melalui API.

Verifikasi teknis tetap mengikuti endpoint/status lama. Verifikasi nilai terpisah memerlukan teknis verified, alokasi positif yang direkonsiliasi, bukti privat milik aset dan petugas yang tidak pernah mencatat/mengoreksi teknis atau mengalokasikan nilainya. Petugas verifikasi teknis boleh memverifikasi nilai bila memenuhi independensi tersebut; tidak membutuhkan role baru. Versi teknis, versi nilai dan hash dasar sumber harus cocok. Snapshot verifikasi mencakup aset/proyek, versi, alokasi IDR dan event/hash/nilai actual sumber. Bukti dan metadata lama tidak ditimpa.

Status nilai: unallocated, pending_verification, verified, source_changed, overallocated, invalid_source. Satu aset mempunyai status teknis dan status nilai tersendiri. Perubahan alokasi menaikkan cost_version tanpa membuka ulang data teknis yang sudah terkunci; verifikasi nilai versi lama tetap riwayat.

## Perubahan PO dan rekonsiliasi

Proposal/reject PO tidak mengubah dasar actual aktif sehingga tidak membatalkan verifikasi nilai. Approved revision atau cancellation membuat referensi event sumber berubah. Status dihitung ulang dari sumber current; verifikasi ulang wajib walaupun kenaikan PO masih mencukupi. Jika actual berkurang di bawah total nilai aset, alokasi lama dipertahankan dan diberi flag overallocated. Sumber nol atau tidak cocok ledger/hash menjadi invalid_source. Tidak menurunkan nilai aset atau mengubah verifikasi terdahulu secara diam-diam dan tidak memblokir approval PO yang diizinkan D13.

Hook ledger mencatat event perubahan sumber per aset/PO event secara idempoten, snapshot/hash, audit dan notifikasi ke Fixed Asset. Selesai koreksi, petugas independen memverifikasi kembali. Rekonsiliasi tetap menampilkan alokasi lama bila ledger hilang, sehingga jumlah yang harus diperbaiki tidak menghilang dari rekap.

Rekap proyek menjumlahkan eligible source, allocated, available dan jumlah aset per status. Ini atribusi seluruh sumber PO proyek yang direkonsiliasi, bukan klaim seluruh PO harus menjadi aset atau sudah dikapitalisasi. History gabungan paginated memakai kind+id sebagai identitas, agar ID antar tabel tidak berbenturan.

## Kompatibilitas dan batas

Field detail aset can_read_costs/costs_available bersifat tambahan. Tidak mengubah respons mutation teknis, status identified/verified, izin bukti teknis, draf BAST atau prasyarat teknis handover lama. BAST final/penutupan dan aturan kapitalisasi tetap tahap terpisah. Gate API local/testing tetap; schema/readiness dan seeder permission perlu diterapkan operator hanya setelah instruksi.

Tidak menambah dependency atau mengubah lockfile. Specification asli dipertahankan. [Laporan/checklist](../ASSET_COST_IMPLEMENTATION.md).
