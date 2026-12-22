# Laporan progres 26–27 · nilai aset proyek

> **Konteks riwayat:** angka 27/44 atau 30/44 dan hasil tes rilis bertanggal di dokumen ini adalah roadmap v1, bukan progres atau acceptance scope D41 sekarang. Gunakan [roadmap v2](ROADMAP_BASELINE.md) untuk progres terkini; riwayat implementasi tetap dipertahankan.

Source **2026.12.14-asset2**, 14 Desember 2026. Skill proyek yang digunakan: fixed-asset, cost-control, approval, RBAC/security, API-development, UI-design dan testing. Ketentuan final pengguna/ADR-030 mengungguli bagian skill lama yang belum diperbarui. [ADR-035](decisions/ADR-035-asset-po-value-allocation.md), [inventaris berkas](ASSET_COST_CHANGED_FILES.md).

## Progres 26 — alokasi nilai dari PO yang memenuhi syarat

- [x] Sumber actual PO approved/cancel positif, cocok ledger/snapshot/hash, dari proyek aset yang sama dan berdampak aset applicable.
- [x] Total seluruh aset per alokasi PO dibatasi saldo sumber; pembagian satu sumber ke banyak aset serta banyak sumber per aset.
- [x] Nilai IDR utuh dengan Brick Math, tanpa posting actual/Finance atau kapitalisasi tambahan.
- [x] Cost_version, asset_version dan source_event_id, alasan, penggantian/release atomik serta before/after/hash/history.
- [x] Permission eksplisit untuk Fixed Asset dan proyeksi sumber yang tidak mengungkap bukti PO bersama/proyek lain.
- [x] UI pencarian literal/pagination sumber, form alokasi, status/error/empty/loading dan riwayat.

## Progres 27 — verifikasi nilai dan rekonsiliasi

- [x] Verifikasi nilai terpisah dari status teknis; teknis verified dan bukti privat aset wajib.
- [x] Penolakan verifikator yang mencatat/mengoreksi teknis atau mengalokasikan nilai, tanpa bypass Administrator/multi-role.
- [x] Basis hash dan snapshot nilai dengan versi teknis/nilai serta referensi source PO yang aktual.
- [x] Pending/reject PO mempertahankan verifikasi aktif; approved revision/cancel menandai source_changed/overallocated/invalid_source.
- [x] Event perubahan sumber, audit/notifikasi idempoten dan history gabungan; nilai/verifikasi lama dipertahankan sampai dikoreksi, tanpa perubahan nilai otomatis.
- [x] Rekap proyek: sumber eligible, nilai teralokasi, sisa dan jumlah aset per status; alokasi dengan ledger hilang tetap terlihat.
- [x] Tes batas nominal, dua proses, scope negatif, self-verification, versi sumber, rollback dan rekonsiliasi.

## API dan lokasi UI

| Endpoint | Kegunaan |
| --- | --- |
| GET /api/v1/projects/{id}/asset-cost-sources | Kandidat/proyeksi sumber PO pada proyek aset, pencarian literal dan pagination |
| GET /api/v1/projects/{id}/asset-cost-summary | Rekap alokasi dan status nilai aset proyek |
| GET /api/v1/assets/{id}/costs | Nilai, basis/hash, sumber current dan tindakan yang berwenang |
| POST /api/v1/assets/{id}/costs | Ganti/lepas alokasi, versi dan alasan |
| POST /api/v1/assets/{id}/costs/verify | Verifikasi nilai independen dengan bukti privat aset |
| GET /api/v1/assets/{id}/costs/history | Riwayat alokasi, verifikasi dan perubahan sumber PO |

Fixed Asset membuka **Aset Proyek → aset → Nilai aset dan rekonsiliasi PO → Atur alokasi nilai**. Pilih sumber, isi nilai IDR, alasan dan simpan. Setelah teknis terverifikasi, petugas independen memilih bukti privat pada **Verifikasi nilai aset**. Riwayat dan rekap proyek tersedia pada panel yang sama. Manager/Analyst/Leader sesuai scope hanya membaca; EA/Client/Member/Administrator sistem tidak mendapat akses nilai baru.

[Kontrak sumber](api/openapi-implemented-draft.json): **156 operasi / 1.478 referensi lokal**. Detail aset mempunyai field opsional can_read_costs/costs_available; kontrak teknis lama tetap. Permission baru assets.allocate dan assets.costs.view dicatat pada spec/permissions.json; tidak ada role/dependency baru.

## Hasil validasi aktual

- Suite penuh **186 tes / 2.913 assertion PASS**, MariaDB **10.11.10** privat, **203,158 detik**; bootstrap/guard source asli. [Artefak hasil](bootstrap/asset-cost-acceptance.json).

- Tes terarah **11 tes / 244 assertion PASS**, MariaDB privat, 25,508 detik, sebelum tambahan assertion riwayat sumber/idempotensi. Sepuluh tes fitur dan satu race dua proses dengan guard akun; satu alokasi 80 berhasil dari sumber 120, usulan 80 lain ditolak 409/422, ledger actual tetap 120.
- Build **3,63 detik**, TypeScript, format/lint **101 berkas** tanpa warning/error dan **22 URL/React SSR checks PASS**.
- **15 tes helper sesi PASS**, fixture filesystem terisolasi, **3,298 detik**; tidak ditambahkan pada jumlah PHPUnit.
- PHP lint **15 berkas**, Pint **13 berkas terkait**, sintaks provision/verify, kontrak, tautan dan manifest diperiksa saat penyelesaian paket.

Kegagalan awal: nama index UNIQUE otomatis melebihi 64 karakter MariaDB; diperbaiki dengan nama eksplisit. Uji koreksi nilai sempat memakai source_event_id PO lama sesudah revisi, sehingga menerima 409 sesuai kontrak; fixture diperbarui memakai event terkini. Kegagalan tersebut tidak dihitung sebagai acceptance lulus.

Perintah: `php scripts/test-mariadb.php`, `PHP_BIN=/www/server/php/83/bin/php bash scripts/check-ui.sh`, Python unittest helper sesi. Full verify.sh, dependency install/audit, browser desktop/ponsel/keyboard dan PHP-FPM tidak dijalankan pada tahap ini. React SSR bukan browser acceptance.

## Batas dan kelanjutan

Query baca-saja: **6 akun, 1 proyek, 1 permintaan, 30 migration**; readiness alokasi nilai aset **false**. Tidak menjalankan migration/reset/seed trial.

Schema/permission trial belum diterapkan; UI baru menunggu penerapan yang diizinkan. Migration hanya diuji di instance MariaDB privat yang dibersihkan. Tidak ada seed/backfill nilai aset atau verifikasi otomatis atas catatan lama. Skrip provision hanya diperbarui readiness-nya dan tidak dijalankan pada trial. Environment, private storage existing, dependency dan lockfile dipertahankan.

Scope ini atribusi nilai PO ke aset proyek, bukan keputusan kapitalisasi CAPEX/OPEX, depresiasi, jurnal akuntansi, Finance, Non-PO atau BAST final. WBS aset tidak dipaksa sama dengan seluruh WBS sumber tanpa aturan bisnis baru. Aset tanpa sumber PO positif tetap dapat dicatat/diverifikasi teknis; status nilai tetap unallocated. Prasyarat teknis draf handover lama tetap; tidak mengaktifkan aturan final BAST/penutupan melalui asumsi.

Progres source **27/44 (61,4%)** setelah pemeriksaan akhir lulus. Kelompok acceptance P7 menyeluruh, browser/trial/FPM serta P8 BAST/penutupan tetap terbuka. Snapshot percakapan asli masih menunggu Share/ekspor manual; checkpoint menyimpan ringkasan terkurasi.
