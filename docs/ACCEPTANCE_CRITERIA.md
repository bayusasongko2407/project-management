# Acceptance criteria

Target D31–D41 mengikuti [overlay aktif](SPECIFICATION_OVERLAY.md), [schema target](DATABASE_SCHEMA.md) dan [permission target](design/PERMISSIONS_TARGET.md). AC30–AC40 dan task roadmap terkait belum dibuktikan oleh koreksi dokumentasi; [QA audit](MARKDOWN_AUDIT_QA.md) hanya memeriksa artefak desain/navigasi. Detail A1–A5 pada [backlog desain](design/AUDIT_DESIGN_BACKLOG.md) belum menjadi acceptance operasional final.

Pembaruan asset2: bukti AC17 pada source mencakup batas bersama alokasi PO, akses negatif, verifikasi independen, race dua petugas dan flag akibat revisi/cancel. [Laporan progres 26–27](ASSET_COST_IMPLEMENTATION.md) membedakan hasil source dari acceptance browser/trial/produksi yang belum dijalankan.

Pembaruan source cost1: AC10 memakai keputusan D12 terbaru, persetujuan Manager atas isi SPP diperlukan sebelum biaya PO disetujui; teks baseline tanpa approval di bawah bersifat riwayat. Bukti AC13–AC16, batas scope current/source dan pengujian MariaDB dicatat di [laporan progres 24–25](PO_COST_IMPLEMENTATION.md). Ini tidak menandai acceptance browser/produksi selesai.
All IDs planned, NOT RUN. Each linked test must assert DB, API, UI or operation as relevant. Use fixtures and real MariaDB.

## AC01
Given inactive/revoked account, when any protected route called, then deny; public registration absent; internal Engineering roles plus Client OPE-only scope are enforced; Client cannot access Project routes.

## AC02
Given Client A, when another Client's OPE or any Project/list/export/attachment is requested, then no row/field/count leak. Client can access only own OPE; ADM has no business approval bypass.

## AC03
Given invalid or executable file, reject/quarantine; valid private document only downloadable with policy; audit excludes secrets.

## AC04
Given Client OPE, validate profile Plant → Divisi → Departemen, snapshot organization, fields/attachments, generated temporary code/date, scope omission, and own-record-only list/detail/edit. Manager receives submission directly and delegates to a Project Leader; no EA approval is inserted. Delegation must not create a Project.

## AC05
Given Manager delegates an OPE, only the assigned Project Leader receives that OPE; the approval/delegation does not create a Project. Project creation remains a separate Engineering-owned workflow, and Client cannot access it; concurrent project creation/reassignment preserves scope.

## AC06
Given cyclic WBS/task or cross-project relation, reject; verified progress weighted only leaf tasks; no cost dependency.

## AC07
Given approved RAB, direct edit rejected; approved revision produces new version/delta and previous snapshot persists; self-approval denied.

## AC08
Given annual capped ceiling 1000, allocations 900 and actual 350, unallocated 100, annual available 650, project remaining 550; rollup current 900, available 550.

## AC09
Given two simultaneous capped allocations exceeding ceiling together, one rejected or deferred; no over-allocation.

## AC10
Given SPP already issued in the external company system, Admin SPP records its actual number/date/quantity against RAB; do not fabricate an issue date or treat planned date as actual. Manager approval of SPP content follows D12 as a separate recorded decision; handoff is factual and separate. Missing references/invalid quantity reject.

## AC11
Given one SPP with multiple items and split PO, derive waiting/partial/full by allocation; edits below allocated qty require correction; no mixed-unit quantity total.

## AC12
Given official PO across SPP/projects, allocation amounts and qty reconcile; duplicate number and inconsistent allocation blocked; scopes mask other projects.

## AC13
Given budget 500, PO 120 → actual 120, available 380; receipt does not change; revision 130 → actual 130; cancel valid → actual 0; no double count.

## AC14
Given official PO 550 and budget 500, record fact with available -50, alert & exception; no automatic budget increase; rollback all on simulated DB error.

## AC15
Given partial delivery then return, verified qty updates outstanding; excessive qty rejected or authorized exception; actual remains PO basis.

## AC16
Given SPP estimate 200, PO 120 for 100 estimate, exposure 220, actual 120, available 380, forecast available 280; missing estimate flagged; zero budget utilization null.

## AC17
Given FA allocate more than eligible PO, reject; revision creating mismatch flags reconciliation; non-project assets not accessible/created.

## AC18
Given UAT failed or critical punch list open, BAST release blocked; N/A asset has reason; successful UAT and fixes allow readiness.

## AC19
Given in-app path, wrong signer/hash or stale version denied; both designated signers with consent and step-up; immutable evidence; no certified claim.

## AC20
Given upload path, invalid or unsigned/unverified PDF cannot archive; verified correct version archives private; changed BAST invalidates pending signatures.

## AC21
Given archived BAST, project Handed Over not Closed; unresolved commitments/docs/assets block closing until reconciled/disposed; Manager approves.

## AC22
Given cross-role dashboard, export and list totals match scope; KPI aging uses cutoff and unit-safe denominator.

## AC23
Given repeated job/retry, one notification per recipient/event; correct next-follow-up due; no automatic external Procurement action.

## AC24
Given same business action web cookie and mobile token, same authorization and result; unauthorized 401/403/404; CSRF enforced for browser.

## AC25
Given retry same idempotency key/payload, one mutation and same response; key reused with different payload 409; stale version 409.

## AC26
Given breaking v1 response change or undocumented route, CI fails; generated spec matches live schema; old client tests pass; no fake contract.

## AC27
Given clean checkout and actual locks, composer/npm install, lint, type check, build, MariaDB integration pass without bypass flags; PHP FPM smoke pass.

## AC28
Given backup, restore isolated DB/files and verify ledger and signed file hash; no debug/MCP/public storage in prod; TLS and access checks.

## AC29
Given staging on target runtime, measure representative list and build resource usage; record failures/limits, no deployment if critical gate fails.

## AC30 — Document numbering
Given concurrent OPE/Project approvals and Admin numbering configuration changes, issue unique temporary/official codes; never reuse issued/cancelled codes, preserve old format/history, and prevent gaps/inconsistent approval mutation after transaction failure.

## AC31 — Organization and Client account
Given Admin creates Plant/Division/Department and Client account, enforce valid parent hierarchy and Admin-only changes; Client cannot edit assignment; OPE retains organization snapshot after profile changes. Confirm SJA-I/II/III/IV + prefixes; block default Sepanjang alias until Admin confirms mapping.

## AC32 — OPE approval
Given Client OPE submission, expose only owner's OPE; Manager can approve only with active Leader, or return/reject with reason. Preserve temporary number on return/resubmit, issue official number on successful approval+assignment, keep histories, notify Client/old/new Leader on assignment change, reject self-approval, and never create/link Project automatically.

## AC33 — Project approval and revisions

- Manager membuat Draft dengan Leader yang ditugaskan melalui dropdown. Leader tersebut dapat melengkapi detail. Pengguna di luar penugasan serta Client ditolak dari mutasi detail Project.
- Manager pembuat dapat menyetujui Draft awal sesuai D15/D34. Persetujuan pertama dengan data valid menerbitkan satu nomor resmi dan menetapkan Rev.1. Replay atau konflik versi tidak menerbitkan nomor kedua.
- Setelah disetujui, perubahan detail Leader menjadi usulan Rev.2 dan seterusnya. Usulan menunggu keputusan Manager. Pengembalian dan konflik versi mempertahankan detail aktif. Persetujuan mengaktifkan versi baru dan menyimpan histori sebelum/sesudah, alasan, pengaju serta pemutus.
- Ditunda dan Batal adalah tindakan Manager. Histori, nomor resmi dan evaluasi dampak material/SPP tetap dapat ditelusuri. Status pelaksanaan dipisahkan dari status utama.
- Pengecualian D15 berlaku hanya pada persetujuan awal Project. Client tetap ditolak dari semua akses Project. [Skenario dan kompatibilitas](modules/client-request-project.md).

## AC34 — Shared planning records
Given one OPE or Project form, submit multiple WBS/tasks/milestones with intra-batch references atomically; failure rolls back all. Keep work record scope/history separate across OPE and Project.

## AC35 — Hierarchical WBS weights
Given root WBS weights, validate root total 100%, child local total 100% per parent, no negative/cycle/double count. Roll up actual progress by hierarchical product and verified task progress; material procurement does not increase work progress. Draft may be incomplete until baseline.

## AC36 — Budget vs material RAB
Given Budget allocations and material RAB estimates for same Project/year, only approved Budget allocation impacts cap/available; blank estimate is unknown, never zero; RAB edit does not alter budget/actual. One RAB per Project/year with partial reuse to SPP items.

## AC37 — External SPP recording and RAB revision
Given SPP created in external company system, Engiboard records actual number/date/quantity; never marks planning date as issued. Start-process snapshot locks major RAB changes. Major revision waits for Admin SPP impact review/confirmation; old version remains active until decision; external facts remain recordable.

## AC38 — PO/Receipt integration default state
D39 opsi 1: Engineering mencatat PO resmi, alokasi item SPP, penerimaan parsial dan retur berdasarkan bukti dan kewenangan. Uji approval independen, batas kuantitas, koreksi, idempotensi, histori dan penghitungan actual PO satu kali. Endpoint sinkronisasi dan pencatatan PO/Receipt legacy tetap Disabled; fungsi Engineering mandiri tetap berjalan. Opsi 2 berstatus Deferred sampai izin, readiness dan acceptance terpenuhi. Setelah diaktifkan, cocokkan Header/Lines/Receipts dengan catatan mandiri per item, deduplikasi transaksi yang sama, simpan histori sinkronisasi dan tampilkan perbedaan.

## AC39 — Configurable attachment policy
Given Admin file policy, enforce allowed content/type/size/count/aggregate, private scope and audit. Multiple upload reports per-file result; failure preserves successful files and form data. Replacements preserve old submitted file/history; config change does not delete historical attachments.

## AC40 — Distinct BAST OPE/Project
Given OPE and Project completion, maintain separate numbering, record, access, approval and archive. A Project BAST cannot close an OPE or vice versa. Engineering users authorized for the OPE can view/upload its BAST documents; do not expose Client access or sign/accept/approval actions, which are outside the current scope.

Untuk bukti browser pada acceptance yang berdampak UI, role, auth dan workflow, ikuti [Browser Automation](BROWSER-AUTOMATION.md).


## AC41 — Workspace desktop A+B+D

- Pada 1366 × 768 dan 1920 × 1080, buka RAB dan Perencanaan Project. Kolom terkait tugas terlihat, area tabel dan sidebar bisa digunakan, header tetap terbaca, dan aksi simpan maupun fokus keyboard dapat dicapai. Lakukan pemeriksaan layar sempit, zoom, tema dan input panjang.
- Dengan keyboard, tambah sepuluh baris RAB dalam konteks Project/Tahun yang sama. Isi kategori data yang tersedia, termasuk satu harga kosong dan satu nilai tidak valid. Error mengarah ke sel yang salah dan nilai lain bertahan. Perbaiki lalu simpan. Nilai, sisa kuantitas dan pembulatan yang ditampilkan sesuai respons server.
- Untuk kontrak batch RAB, satu baris gagal menghasilkan nol mutasi batch. Ulangi request dengan kunci yang sama untuk membuktikan satu mutasi. Uji versi usang, scope dicabut, kondisi terkunci oleh SPP, serta operasi serentak. Pesan konflik mengarahkan pemuatan versi terkini dan data editor tetap tersedia untuk ditinjau.
- Pada satu kelompok tugas Project, tambah lima subtugas. Pilih beberapa Member aktif pada satu subtugas. Simpan dan periksa bobot tiap subtugas 20% lokal. Tambahkan tugas utama kedua, periksa bobot akar masing-masing 50% dan laporan progres tetap memakai bobot efektif tanpa hitung ganda. Uji penolakan PIC di luar cakupan.
- Catat minimal dua item SPP parsial, periksa sisa RAB dan versi sumber, lalu uji penolakan baris duplikat. Catat PO dengan beberapa item dan alokasi, uji pesan pada indeks baris ketika kuantitas alokasi melebihi jumlah PO, dan periksa bukti serta persetujuan independen. Verifikasi penerimaan dan retur parsial, saldo neto serta akses harga per role. Periksa preview Budget Code, edit plafon per tahun, keputusan alokasi resmi, serta reload filter dan record terpilih.
- Edit satu baris master melalui B, lalu uji batal, filter, refresh, penonaktifan dan konflik versi. Dropdown berikutnya memakai pilihan aktif. Data historis masih menampilkan nilai yang pernah digunakan.
- Pada D, pilih dua item persetujuan secara berurutan dengan respons berbeda kecepatan. Detail, snapshot, lampiran, aksi, dan versi harus sesuai item yang terpilih. Jalankan keputusan, kembali ke daftar dan lihat pilihan/filter tetap relevan. Periksa Client, Administrator, Manager, Leader dan Member menurut kewenangannya. Uji larangan persetujuan sendiri dan pengecualian awal Project sesuai D15.
- Pada OPE, isi identitas, kebutuhan dan lampiran dalam halaman yang sama. Uji pemilihan jenis, kategori wajib, WBS/tugas, milestone dan kurva dengan tabel. Reload daftar memulihkan filter dan pilihan OPE.
- Saat satu unggahan gagal, baris file lain menyimpan hasilnya. Retry per baris hanya memproses berkas terkait dengan identitas permintaan awal untuk hasil ambigu. Pratinjau dan histori versi mengikuti izin unduh. Privasi dan penugasan diuji pula lewat akses langsung.
- Pada Dokumen Project, pilih Penyelesaian lalu Pengujian/UAT, Temuan, Aset, BAST atau Penutupan. Pastikan detail, bukti, versi, keputusan dan tautan dari antrean merujuk record yang dipilih.

- Pada Pengguna, buka satu akun dari tabel, jalankan tindakan status atau role dengan password sesuai kontrak, lalu muat ulang URL detail dan filter. Uji larangan perubahan akun sendiri dan hak akses Client.
- Pada Konfigurasi, terbitkan versi penomoran dan template PDF, pilih detail versi, periksa urutan field serta aturan D29. Simulasikan perubahan koleksi dari sesi lain saat editor dibuka dan uji penolakan versi usang.
- Pada Laporan, Audit dan Notifikasi, pilih record dari daftar, muat ulang URL dan periksa detail. Ekspor harus mengikuti filter dan cakupan sumber. Notifikasi dibaca hanya oleh penerima yang berhak dan tautan sumber mengikuti izin terkini.

Implementasi merekam bukti Playwright desktop, keyboard dan role. Gunakan MariaDB privat untuk batch, konflik, konkurensi dan cakupan API. Lacak hasil pada [kerangka desktop](design/DESKTOP_WORKSPACE.md#5-tahapan-pelaksanaan).

### Pemeriksaan form desktop lintas modul

Pada tabel isian, gunakan Tab dari satu baris ke baris berikutnya. Periksa sorotan baris dan keterbacaan angka di tema terang serta gelap. Kirim dua baris dengan kesalahan yang sama, lalu pilih kesalahan baris kedua. Fokus harus menuju kontrol baris kedua, termasuk ketika kontrol berada dalam rincian tertutup. Ulangi pada viewport sempit dengan menggulir tabel secara lokal.
