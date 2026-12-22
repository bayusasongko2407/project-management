# Detail desain lanjutan audit Markdown

Referensi pengembangan lintas modul: [Rekomendasi adaptasi E-SPPB](ESPPB_ADAPTATION.md). Prioritas awal adalah Master Satuan Material.

Tanggal: 16 Desember 2026. Prinsip [D29/D35/D38–D40](../DECISIONS.md) sudah berlaku. Detail di bawah berlabel **usulan**, belum kebijakan perusahaan, kontrak final, implementasi, atau izin aktivasi. [Register audit](../MARKDOWN_AUDIT_REGISTER.md) memisahkan penutupan dokumentasi dari keputusan dan runtime yang masih terbuka.

## A1 — Istilah Budget Code (keputusan bisnis terbuka)

Pertanyaan untuk pemilik konvensi Budget Code perusahaan melalui pengguna/Admin: apa kepanjangan dan arti operasional NB, ENG dan B1ENG; apakah B1ENG kategori khusus atau pola gabungan; kombinasi kategori/unit mana yang sah? Minta contoh resmi beserta tahun/urutan dan aturan Non-Budget. Tidak membuat role/posting Finance. Sambil menunggu, tabel yang telah disahkan pada ADR-038 tetap referensi; contoh ambigu tidak dijadikan validator/generator final. Dampak dibatasi pada pemetaan kode terkait, tidak memblokir core Engineering. PIC jawaban: pemilik konvensi perusahaan, belum ditetapkan individu; implementasi F3.4 sesudah jawaban dicatat D29.

## A2 — Konfigurasi lampiran (nilai/default terbuka)

D40 menetapkan Admin mengonfigurasi jenis, ukuran, jumlah, agregat dan retensi. Angka image 10 MB, general 20 MB, drawing/archive 50 MB, video 100 MB, total 250 MB/20 file tetap rekomendasi awal, bukan hard limit resmi. Pertanyaan: default per kategori, agregat/jumlah, retensi dan perilaku saat nilai belum diisi apa yang disahkan? Jangan menyamakan batas teknis upload source dengan kebijakan OPE baru.

Usulan: konfigurasi berversi dengan aktor/alasan/tanggal efektif; UI menampilkan batas konfigurasi efektif dan error per file; perubahan tidak menghapus file historis. PIC keputusan: pengguna/Admin pemilik kebijakan; PIC uji: operator infrastruktur dan QA (individu belum ditugaskan). Bukti sebelum penerapan: uji batas request multipart PHP/webserver/proxy, timeout, ruang disk, scanner, retry/multi-file, akses privat dan kompatibilitas unduh file lama. Nilai efektif tidak boleh melebihi batas infrastruktur teruji. Tidak mengubah konfigurasi dalam tugas ini.

## A3 — Review dampak revisi RAB/SPP (usulan operasional)

Final D38: snapshot pada Mulai Proses SPP, revisi mayor item yang telah dipakai/proses SPP menunggu pemeriksaan dampak; versi lama tetap aktif sampai konfirmasi penyelesaian. Fakta eksternal SPP tidak ditimpa. Approval isi Manager D12 tetap, bukan tahap approval baru.

Usulan aktor: editor RAB berizin mengajukan; petugas dengan fungsi Admin SPP meninjau dampak, mencatat koordinasi Purchasing dan bukti penyelesaiannya; Manager memutuskan isi yang memang memerlukan D12. Admin SPP adalah fungsi, bukan role kesembilan. Permission usulan `rab.revision.propose`, `spp.impact.review`, `spp.impact.resolve` harus dipetakan ke akun Engineering berwenang dan diuji scope; belum otomatis diberi ke EA/Admin sistem. Guard independensi/no-self tetap berlaku pada keputusan yang memerlukan pemisahan petugas; detail reviewer pengganti memerlukan pemetaan.

Usulan antrean berisi Project/Tahun/RAB/item/versi, SPP/process terdampak, pengaju, alasan, umur dan PIC. State usulan: draft → awaiting-impact-review → awaiting-external-action → impact-resolved → effective, atau returned/cancelled dengan alasan. State usulan tidak menggantikan status fakta dokumen eksternal. Snapshot before/after, qty/UOM, link SPP/process, hash/versi basis, aktor/waktu dan evidence harus tetap dapat dibaca. Resolusi memeriksa ulang versi basis agar tidak mengaktifkan revisi stale; jangan mengaktifkan dua proposal bentrok. Tahan SPP baru pada item terdampak sesuai D38, tetapi izinkan pencatatan fakta SPP yang sudah terbit. Tidak menggunakan PO sync sebagai prasyarat saat integrasi disabled.

Usulan notifikasi: pengajuan ke petugas Admin SPP terlingkup, return/resolved ke pengaju dan Leader terkait, pengingat antrean hanya sesudah SLA disepakati; dedupe dan periksa ulang akses. Bukti eksternal: nomor/tanggal referensi, catatan pihak Purchasing, tindakan aktual dan lampiran privat bila relevan. Pertanyaan terbuka: pemetaan permission/akun, kriteria revisi mayor operasional, reviewer pengganti, transisi final dan SLA/escalation. Tidak menetapkan jumlah hari sepihak. PIC keputusan: pemilik proses Engineering/SPP; PIC desain: pelaksana F7.8/F8.5/F9; individu belum ditugaskan. Acceptance perlu uji concurrent revision, stale basis, audit, no-self, return/cancel dan histori SPP tetap.

## A4 — Readiness/security gate PO/Receipt (usulan bukti penerapan)

D39 revisi memprioritaskan pencatatan mandiri berbasis bukti. Gate di bawah berlaku untuk aktivasi sinkronisasi eksternal. Core Engineering berjalan tanpa layanan luar. [Rancangan dua opsi](../modules/procurement-po.md).

| Gate usulan | Bukti yang harus tersedia sebelum enable | Penanggung jawab fungsi (individu belum ditetapkan) |
|---|---|---|
| Otorisasi | persetujuan aktivasi Admin berwenang, scope sumber/tujuan dan pencatatan aktor/alasan/versi konfigurasi | Admin dan pemilik integrasi |
| Akses minimum | akun/API key minimum, izin pemilik sumber, transport, rotasi/revokasi; kredensial hanya privat, tanpa browser extension/parser otomatis yang belum direview | security/operator |
| Kontrak/mapping | versi Header/Lines/Receipt/Return, identitas stabil, SPP/item/UOM/currency/FX, cakupan data dan aturan mismatch | pemilik data dan Engineering Analyst |
| Idempotensi | replay/dedupe, pagination, ordering, checkpoint/watermark, transaksi parsial dan revisi/cancel/retur lintas sync | pelaksana integrasi dan QA |
| Rekonsiliasi | qty/nilai/versi aktif, ledger delta, no double count, provenance dan history immutable, scoped shared PO | Analyst dan QA |
| Data tidak lengkap | freshness/coverage/error ditampilkan; belum sync bukan nol atau bukti tidak ada transaksi | pemilik produk dan QA |
| Kegagalan | failure/retry/backoff, timeout, malformed data, pencabutan key, pemulihan checkpoint, audit tanpa rahasia | operator dan QA |
| Disable/rollback | hentikan sinkronisasi, pertahankan histori dan checkpoint, serta gunakan rekonsiliasi sebelum mengubah sumber pencatatan transaksi yang sama | Admin/operator |
| Acceptance | uji core OPE/Project/Budget/RAB/SPP tetap berjalan tanpa layanan; Client denied; mismatch hanya menahan penyelesaian material Engineering, bukan transaksi eksternal | QA dan pemilik Engineering |

Simpan hasil PASS/FAIL/NOT RUN beserta versi konfigurasi, fixture terisolasi dan bukti review sebelum persetujuan enable. Pertanyaan yang tersisa adalah penugasan PIC, kontrak sumber, pemetaan dan persetujuan bukti gate; bukan pengesahan ulang default Disabled. Perubahan arsitektur baru yang muncul kemudian memerlukan ADR tersendiri. F12.1–F12.4 tetap Deferred. Scope mandiri dilacak pada F12.6–F12.8.

## A5 — History numbering (usulan schema/API)

Final D35: Admin mengonfigurasi nomor; perubahan hanya penerbitan berikut; histori dipertahankan, nomor lama tidak diterbitkan ulang dan nomor batal tidak dipakai ulang.

Usulan `numbering_config_versions`: document_type, version, components/format, sequence_scope/reset, start/padding, actor, reason, created_at, effective_at, supersedes, status. Validasi preview memakai versi eksplisit dan mencatat audit preview/perubahan tanpa mengambil nomor resmi. Perubahan config tidak mereset sequence lama secara diam-diam.

Usulan `number_issues`: domain OPE/Project/BAST masing-masing, object_id, temporary/official, config_version, snapshot format/komponen, scope/period/counter, rendered_number, actor/time, approval/assignment basis dan void reason. Simpan snapshot saat terbit; revisi config atau reassignment tidak menulis ulang nomor. Constraint unik pada identitas scope/period/counter serta rendered number sesuai namespace jenis, disertai mutex/transaction saat penerbitan; approval + Leader + nomor resmi harus atomik. Uji race dua penerbit, pergantian effective config, return/resubmit, retry idempoten, rollback, nomor batal dan pergantian tahun.

API usulan: preview, create config version, activate/schedule version, list history dan inspect issued basis; route/payload/nama permission belum final. Admin tidak mendapat approval bisnis melalui izin konfigurasi. Pertanyaan desain: aturan transisi format saat periode aktif, zona waktu tanggal efektif dan scope uniqueness/default format per dokumen; jangan menetapkan default perusahaan. PIC: Admin pemilik penomoran dan pelaksana F3/F9.5, individu belum ditugaskan. Detail arsitektur/kontrak memerlukan review implementasi tersendiri.

## A6 dan A7 — Disposisi tanpa keputusan bisnis baru

A6: istilah target roadmap sudah OPE; Client Request dan PO manual hanya evidence source legacy. Status/task count tidak berubah.

A7: specification asli tetap utuh; [overlay](../SPECIFICATION_OVERLAY.md) dan entrypoint aktif mengatur precedence. Tidak perlu keputusan pengarsipan massal. Membuka skill lama langsung tetap berisiko; pembaca harus kembali ke indeks aktif.
