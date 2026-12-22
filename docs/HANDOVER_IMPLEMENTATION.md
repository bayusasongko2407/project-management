# Implementasi progres 28–30 · handover1

> **Konteks riwayat:** angka 27/44 atau 30/44 dan hasil tes rilis bertanggal di dokumen ini adalah roadmap v1, bukan progres atau acceptance scope D41 sekarang. Gunakan [roadmap v2](ROADMAP_BASELINE.md) untuk progres terkini; riwayat implementasi tetap dipertahankan.

Source aktif `/www/wwwroot/project-management`, versi **2026.12.15-handover1**. Tanggal 15 Desember 2026. Keputusan dan batas: [ADR-036](decisions/ADR-036-final-bast-and-closeout.md), [ADR-037](decisions/ADR-037-role-financial-dashboard.md), D24 pada [register](DECISIONS.md). Ini laporan source; penerapan trial dan acceptance browser/FPM belum dilakukan.

## Checklist fitur

- [x] Progres 28: rilis BAST seluruh proyek, PDF kanonis, jalur persetujuan internal atau unggah PDF bertanda tangan, persetujuan Manager+Client, FA mengetahui bila terkait aset.
- [x] Reautentikasi, versi/hash, persetujuan eksplisit, audit akun/waktu/IP/perangkat, scope Client/draf internal terpisah, unggahan privat/dipindai, verifikasi EA bukan pengunggah.
- [x] Progres 29: arsip PDF dan bukti persetujuan minimal sepuluh tahun, koreksi formal dengan arsip lama tetap tersimpan, penutupan oleh Manager berbeda dari Leader pengaju.
- [x] Pemeriksaan SPP/PO/pengiriman/retur, ledger dan alokasi aset; pengecualian D24 dengan alasan/PIC/tenggat/bukti; tindak lanjut pascapenutupan serta review independen, pembatasan mutasi proyek closed.
- [x] Progres 30: KPI finansial proyek/tahun terlingkup Manager/Analyst/Leader, cap/rollup, actual, available, exposure diketahui/tidak diketahui, forecast/overbudget dan drill-down/filter URL.
- [x] Otorisasi, readiness schema, idempotensi, notifikasi dan audit, API/UI serta kontrak diperbarui bersama.
- [ ] Penerapan migration/permission pada database trial oleh operator setelah instruksi eksplisit, backup dan rencana penerapan.
- [ ] Acceptance browser desktop/ponsel/keyboard dua akun, ClamD nyata, renderer sebagai pengguna PHP-FPM, SMTP/backup/pemulihan/retensi operasional.
- [ ] Acceptance menyeluruh AC18–AC26 dan kesiapan produksi. Selesai source tidak menutup kelompok acceptance roadmap.

## Berkas

[Inventaris perubahan](HANDOVER_CHANGED_FILES.md) mencatat seluruh berkas terhadap baseline sesi. Inti backend: [BastFinal](../app/Engineering/BastFinal.php), [BastPdf](../app/Engineering/BastPdf.php), [ProjectCloseout](../app/Engineering/ProjectCloseout.php), [FinancialDashboard](../app/Engineering/FinancialDashboard.php). Dua migration source menambah delapan tabel; permission dalam spec/permissions.json. UI [workspace BAST](../resources/js/components/engineering/bast-workspace.tsx), [final](../resources/js/components/engineering/bast-final.tsx), [penutupan](../resources/js/components/engineering/project-closeout.tsx), [dashboard biaya](../resources/js/components/engineering/financial-dashboard.tsx). Kontrak: [OpenAPI implementasi](api/openapi-implemented-draft.json).

## Aturan penggunaan dan koreksi

Leader menyelesaikan teknis/UAT/aset, EA menyusun draf, Leader memverifikasi, Manager menerbitkan. Pihak yang ditunjuk mengunduh dan membaca PDF sebelum persetujuan. Dalam jalur unggah, petugas membandingkan isi dan tanda tangan secara manual; bukan pemeriksaan sertifikat otomatis. EA mengarsipkan setelah prasyarat terpenuhi. UI persiapan draf dan final/arsip dipisahkan dalam workspace BAST.

Leader membuka Penyelesaian → Penutupan, menandai kelengkapan dokumen pelengkap, mengunggah bukti dan melengkapi seluruh pengecualian yang dinilai server. Manager meninjau daftar dan menyetujui atau mengembalikan. Setelah proyek closed, PIC/Manager tetap dapat melihat dan menindaklanjuti kewajiban. Member memakai modul temuan untuk perbaikan minor, kemudian Manager meninjau penyelesaian kewajiban. Penutupan tidak menyelesaikan kewajiban otomatis.

Koreksi BAST aktif dilakukan dengan pengembalian dan revisi draf/rilis baru. Arsip yang sudah final memerlukan Manager membuka koreksi formal sebelum penutupan; arsip lama tetap tersimpan. Proyek closed tidak dibuka kembali oleh fitur ini. Belum ada keputusan untuk pembukaan ulang proyek closed; jangan mengubah status langsung di database.

## Bukti verifikasi

[Rekaman QA terstruktur](qa/2026-12-15-handover1.json) mencatat perintah, hasil dan batas aktual.

Suite penuh terakhir: **203 tes/3.210 assertion PASS**, **260,087 detik**. PHP lint/Pint **39 berkas** dan sintaks shell provision/check-ui/verify PASS. Build **3,35 detik**, TypeScript, format/lint **106 berkas** serta **28 pemeriksaan URL/ReactSSR PASS**. Kontrak **179 operasi/1.711 referensi PASS**. Helper kolaborasi **15 tes PASS**. Pemeriksaan 237 tautan Markdown lokal PASS; checklist utama terhitung 30/44. Empat manifest/lockfile dependency dan specification asli cocok baseline; tidak ada source dihapus. Tes BAST terakhir setelah pengetatan can_request: **12 tes / 263 assertion PASS**, 29,379 detik. Pengujian reset hanya memakai `php scripts/test-mariadb.php`, MariaDB privat 10.11.10/socket privat/networking disabled; storage pengujian terpisah dari dokumen trial. Suite pertama menemukan regresi; yang dilaporkan final adalah hasil setelah perbaikan, bukan hasil lama.

Tes mencakup dua jalur BAST nyata dengan renderer lokal, pembacaan PDF Unicode/escaping melalui pdftotext, hash/signature/consent/password, idempotensi, akses negatif, pihak FA, arsip/retensi/koreksi/notifikasi rilis ulang, minor maksimum 14 hari dan perbaikan setelah closed, bukti wajib, Manager bukan pengaju, delivery/ledger/over-allocation block, serta dua proses Manager bersaing memutuskan pengajuan.

Browser dan PHP-FPM belum diuji. Pemeriksaan React SSR/source bukan bukti interaksi browser. MCP tidak tersedia dalam daftar aktual sesi ini; tidak memasang tool/paket baru. wkhtmltopdf lokal yang sudah ada menjadi kebutuhan runtime, dicatat di [register arsitektur](ARCHITECTURE_REGISTER.md). ClamD di-fake dalam tes; service nyata tetap gate trial.

## Batas dan pekerjaan tersisa

Query baca-saja trial menunjukkan6 akun,1 proyek,1 permintaan,30 migrasi dan readiness BAST/penutupan false. Database trial tidak di-reset/seed/migrasikan, .env/.env.testing dan lockfile dipertahankan. Skrip provision hanya diperbarui readiness-nya; tidak dijalankan. Source aktif satu root. Private storage, snapshot percakapan dan kredensial tidak masuk manifest.

Tidak ada role/posting Finance atau actual kedua dari penerimaan/BAST. Pending exposure informatif; tidak menambah pengurangan budget. Tidak menambahkan BAST parsial, pembukaan ulang proyek closed, kapitalisasi akuntansi, laporan historis as-of, DoA PO, Non-PO atau konfigurasi operasional lengkap. D09–D22 sudah disahkan, rincian scope tambahan yang belum ditentukan tidak diasumsikan. Snapshot asli Share/ekspor belum tersedia; checkpoint hanya ringkasan terkurasi dan inventaris.
