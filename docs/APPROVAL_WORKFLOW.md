# Approval dan state transition

D45 tahap 3 menampilkan antrean Persetujuan Saya sebagai daftar-detail desktop. Pilihan, bagian dan halaman berada pada URL. Panel memuat dasar keputusan dari API dokumen sumber sesuai hak akses. Aksi **Buka keputusan** menuju versi/record sumber dengan workflow persetujuan yang berlaku. Respons detail yang terlambat diabaikan setelah pilihan berubah.


**Kebijakan dan lifecycle final:** [ADR-030](decisions/ADR-030-final-financial-and-operational-policy.md) untuk aturan finansial aktif; [ADR-041](decisions/ADR-041-final-engineering-scope-and-roadmap.md) untuk OPE/Project final. Dokumen ini menjelaskan target, bukan klaim semua state tersedia pada source.
State machines domain terpisah. Nama code Inggris stabil, label UI Indonesia. Setiap command server memeriksa state awal, role, scope, version, prerequisites dan reason; gagal 409/422/403 sesuai API. Approval history append-only dengan actor, decision, object version, timestamp, comment. D15 sudah disahkan: otoritas Manager tunggal, Manager pengganti/setara atau DoA berbatas waktu; persetujuan sendiri dilarang termasuk akun multi-role. Pengecualian satu kali berlaku pada persetujuan awal Draft Project oleh Manager pembuat sesuai D34.

## OPE Client → Engineering Manager → Project Leader

Client mengajukan OPE kepada Manager. Status persetujuan: Draft → Diajukan → Dalam Pemeriksaan → Disetujui/Perlu Perbaikan/Ditolak/Dibatalkan; Perlu Perbaikan → Diajukan Kembali sesudah perbaikan; Return/reject harus beralasan. Approval akhir mengharuskan Manager memilih tepat satu Leader/PIC; Manager boleh menjadi Leader, tetapi no-self-approval D15 berlaku. Nomor OPE resmi terbit setelah approval + Leader dan nomor sementara tetap menjadi referensi. Assignment ulang menjaga nomor dan menambah audit/notifikasi. Status kerja OPE berdiri sendiri dari status approval; detail lifecycle kerja mengikuti modul WBS bersama, dengan data OPE terpisah. BAST OPE juga terpisah dari BAST Project; Engineering berwenang dapat melihat/mengunggah dokumen BAST OPE; tanda tangan/penerimaan/persetujuan dan akses Client dikesampingkan.

## Cara kerja ringkas untuk tim Engineering

Siapkan dokumen dan data sebelum rapat Engineering. Dalam satu pembahasan, Leader/EA/Analyst memeriksa kelengkapan, teknis, nilai Budget, jadwal dan bukti. Catat rekomendasi/isu/PIC/tenggat sekali; Manager mengambil keputusan formal pada versi yang sama bila siap. Tidak ada approval EA atas OPE.

Manager yang berwenang mengambil keputusan formal pada versi yang telah diperiksa, di rapat jika hadir atau sesudahnya di aplikasi. Project Leader mengajukan Alokasi Budget resmi langsung kepada Manager. Analyst memantau biaya dalam scope dan, kelak saat integrasi PO aktif, menyiapkan/meninjau data biaya; Admin SPP mencatat dokumen eksternal yang sudah dibuat. Rapat dan rekomendasi tidak menggantikan tindakan approve/return/reject OPE/Project/Budget/SPP yang tercatat, alasan, snapshot/versi dan audit. Terapkan independensi keputusan sesuai D15. Manager pembuat Draft Project boleh menyetujui draf awal sebagai Rev.1 sesuai D34. Item yang belum lengkap dicatat sebagai tindak lanjut, bukan menahan seluruh agenda yang tidak terkait.

### Checklist rapat

1. Pastikan proyek, tahun, dokumen, versi dan peserta/pemilik keputusan benar.
2. Periksa scope/WBS, kebutuhan, kuantitas/satuan, jadwal, alokasi Budget dan bukti yang relevan.
3. Bahas selisih atau risiko; sepakati koreksi, PIC dan tanggal tindak lanjut.
4. Tutup agenda dengan keputusan Manager atas alokasi yang diajukan Project Leader. Terapkan larangan persetujuan atas pengajuan sendiri.
5. Simpan keputusan formal pada aplikasi dan tautkan ringkasan rapat/bukti yang diwajibkan.

Checklist ini menyederhanakan koordinasi kerja. Tidak menambah approval baru, tidak mengubah otoritas D12/D15, dan tidak menyatakan fitur aplikasi rapat atau notulen otomatis sudah tersedia.

## Hasil analisis pemangkasan birokrasi

**Pangkas putaran review berulang, bukan kontrol keputusan.** Pemeriksaan isi dan klarifikasi dilakukan sekali dalam rapat Engineering. Analyst memberi rekomendasi RAB/menyiapkan biaya PO; Manager memberi keputusan formal pada versi yang sama di rapat itu jika syarat lengkap. Jangan menambahkan paraf Leader/EA/Analyst sebagai approval kedua atau menunggu rapat berikutnya untuk mengulang pemeriksaan yang tidak berubah.

| Alur | Yang dipangkas | Yang tetap wajib |
|---|---|---|
| Alokasi Budget resmi | Tahap rekomendasi Analyst dihapus sesuai revisi D32. | Leader mengajukan, Manager independen memutuskan versi yang sama. Cap, snapshot dan audit berlaku. RAB material tetap estimasi. |
| SPP | Putaran review kedua setelah pemeriksaan bersama; approval isi oleh Analyst atau paraf per fungsi. | EA mencatat; Manager menyetujui isi aktif. Handoff eksternal tetap dicatat sebagai fakta terpisah, dapat dilakukan pada rangkaian kerja yang sama. |
| PO/biaya | Paraf internal tambahan dan pengulangan review biaya yang sama. | Analyst menyiapkan PO/alokasi/bukti; Manager independen memutuskan versi biaya. Revisi nilai/pembatalan, bukti, audit dan ledger tetap. |
| Penutupan | Review Analyst/EA/Fixed Asset sebagai tahap wajib atau antrean persetujuan (D24). | Leader mengajukan; Manager berbeda dari pengaju memutuskan setelah blocker yang ditetapkan D24 diperiksa. Fungsi lain membantu bila ditugaskan, tanpa veto approval tambahan. |
| BAST | Review kelengkapan berulang di tiap meja; satukan sebelum versi rilis. | Review teknis Leader, keputusan/tanda tangan Manager dan Client, serta verifikasi/arsip dokumen yang ditetapkan tetap. |
| OPE Client | Tidak menambah meja approval atau review EA. | Client mengajukan langsung ke Manager; approval wajib menetapkan Leader. Return/reject dengan alasan; status/nomor sementara dan history terjaga. |

Jangan potong larangan self-approval, kewenangan Manager D15, bukti/alasan, versi/hash yang diputuskan, batas cap RAB, verifikasi teknis/serah terima yang diwajibkan, atau verifikasi independen nilai aset. Pada penutupan, blocker fisik/PO/SPP/retur/ledger/aset D24 bukan birokrasi review dan tetap harus selesai.

Alokasi Budget resmi mengikuti persetujuan langsung Manager pada revisi D32. Rekomendasi Analyst masih tercatat pada pengajuan historis. RAB anggaran legacy memakai rekomendasi Analyst lalu keputusan Manager melalui alur terpisah.

| Entity | Transition | Actor / guard |
|---|---|---|
| OPE | draft → submitted | Client pemilik, field lengkap |
| OPE | submitted → under_review → approved / revision_required / rejected | Engineering Manager; approval requires assigned Project Leader; reason for return/reject |
| OPE | revision_required → submitted | Client pemilik, versi baru |
| Draf Project | Draft → Disetujui | Manager mencatat Draft dan memilih Leader pada form. Leader mengisi detail. Manager pembuat dapat menyetujui persetujuan awal sebagai Rev.1 sesuai D15/D34. |
| Status utama Project | Draft atau Disetujui → Ditunda atau Batal | Manager mencatat alasan. Lanjutkan penundaan ke status sebelum ditunda. Histori dan dampak pembatalan dicatat. |
| Revisi Project | Usulan Rev.n → disetujui atau dikembalikan | Leader mengusulkan perubahan detail. Manager mengambil keputusan pada versi yang sama sesuai D15. Versi aktif dan nomor resmi bertahan saat usulan menunggu. |
| Pelaksanaan Project | planning → not_started → in_progress → completing → completed | Dikelola terpisah dari status utama, dengan akses sesuai penugasan. |
| Project close | completing → handed_over/closed | D24 mengatur BAST dan closeout. Core berjalan tanpa sinkronisasi eksternal. Penerapan gate material dari catatan PO/Receipt mengikuti D39 dan acceptance. |
| Alokasi Budget resmi | draft → approved/returned | Leader mengajukan langsung kepada Manager. Status recommended historis tetap dapat diputuskan. |
| RAB anggaran legacy | under_review/pending_approval → revision_required | Analyst atau Manager mengembalikan dengan alasan. Versi baru diperlukan. |
| RAB anggaran legacy | pending_approval → approved/rejected | Manager memeriksa limit, scope dan versi. Persetujuan sendiri dilarang. |
| SPP (D12) | pencatatan → persetujuan isi Manager → serah terima Procurement | EA mencatat; tim Engineering dapat meninjau bersama; Manager memutuskan versi aktif dan bukan pembuat/pengoreksi sendiri; status handoff tetap terpisah |
| SPP | registered/submitted → revised/cancelled | EA, external evidence and reconcile PO allocations; revised new version |
| SPP fulfillment | waiting → partial → full | system derived from active allocation; cancellation can reopen outstanding |
| PO/Receipt | Pencatatan mandiri berbasis bukti, kemudian opsi sinkronisasi | Pencatatan mandiri mengikuti scope petugas, approval D12/D15, dan histori. Sinkronisasi eksternal Deferred/Disabled sampai readiness gate dan persetujuan aktivasi. |
| SPP recording | draft → submitted/approved → corrected/cancelled | Admin SPP records external actual; Manager approval in D12 remains; RAB item quantity and history reconcile |
| Task | todo → in_progress → pending_review → completed | Member submit; Leader verify; return to in_progress with reason |
| UAT | draft → submitted → passed/failed | Leader submit, Client authorized acceptance; failed creates punch list |
| Asset | identified → verified → registered/handed_over | FA, source project; N/A via reason |
| BAST | draft → leader_verified → release_approved → pending_client_acceptance | EA draft, Leader verify, Manager release; exact immutable document version |
| BAST | pending_client_acceptance → accepted / revision_required / rejected | Client; acceptance not signature |
| BAST | accepted → signing / upload_pending → signed → archived | selected method, required signer(s)/verified signed PDF; EA archive; system handover |
| BAST | revision_required → draft | EA creates new version; prior consent invalid, reapproval |

Cancel/reject terminal unless authorized explicit reopen/new version. Workflow status not overwritten via PATCH. D17 kini menyetujui partial/conditional BAST, punch list minor maksimum 14 hari dan blokir temuan kritis; implementasi serta rincian penandatangan masih mengikuti ADR-030. Approval routing config version snapshot and delegation time-bound, no silent routing changes. Project health (late/at risk/overbudget) derived independent of lifecycle.

Alokasi Budget resmi mengikuti D32. Project Leader mengajukan langsung kepada Engineering Manager yang berwenang dan berbeda dari pengaju. Manager dapat menyetujui satu alokasi dari detail atau beberapa alokasi sekaligus dari tabel Budget untuk Project dan tahun yang sama. Catatan persetujuan opsional. Alasan pengembalian wajib. RAB kebutuhan material adalah estimasi terpisah. Pengajuan historis berstatus Direkomendasikan tetap dapat diputuskan Manager independen.

## DoA RAB doa1

Manager dapat memilih otoritas langsung atau DoA RAB dari Manager berwenang lain pada proyek/periode yang sama. Pemberi maupun penerima yang menjadi pembuat/pengaju dilarang self-approval. Password create/revoke diverifikasi dari akun terkunci; perubahan role/versi keamanan, revoke atau akhir periode menolak penggunaan. Penggunaan tercatat atomik bersama keputusan dan snapshot/hash. Tidak ada fallback dari ID invalid. Delegasi SPP/PO/BAST belum termasuk.

[Laporan dan bukti](DOA_RAB_IMPLEMENTATION.md).

## Persetujuan SPP dan biaya PO · cost1

Persetujuan isi SPP memakai hash snapshot aktif, oleh Manager berbeda dari pembuat/pengoreksi. Status operasional serah terima terpisah; PO belum menjadi actual sebelum seluruh isi SPP terkait approved dan biaya PO diputuskan Manager berbeda dari pembuat PO/pengaju. Revisi nilai/kurs selalu mendapat keputusan baru; versi approved lama tetap aktif sampai pengganti disetujui. Reject/pending tidak menambah ledger. Pembatalan mempertahankan nilai proporsional bagian diterima dan mereversal sisa dengan bukti/alasan. DoA RAB tidak berlaku untuk PO. [Rincian](decisions/ADR-034-po-cost-ledger-and-reconciliation.md).

## Verifikasi nilai aset asset2

Status teknis identified/verified dan endpoint lama tetap. Nilai mempunyai cost_version serta verifikasi terpisah setelah teknis verified. Petugas independen memeriksa nilai, bukti privat aset dan basis hash sumber. Edit alokasi atau approved revision/cancel PO membuat dasar review berubah; rekonsiliasi diperlukan tanpa menghapus nilai/verifikasi lama. Pending/reject PO mempertahankan actual/basis aktif. Tidak mengaktifkan final BAST atau aturan kapitalisasi. [ADR-035](decisions/ADR-035-asset-po-value-allocation.md).

## Persetujuan isi dan serah terima SPP core · spp-recording1

EA mencatat nomor/dokumen aktual dan satu RAB, Manager berbeda dari pencatat/pengoreksi memutuskan approve/return/reject atas versi dan snapshot isi. Hash disimpan pada event keputusan dan diverifikasi terhadap snapshot serta isi aktif. Koreksi memerlukan versi terkini, alasan dan referensi; isi kembali menunggu keputusan. Serah terima Procurement dicatat sebagai tanggal aktual, referensi dan bukti operasi privat opsional. Catatan handoff tetap terpisah dari status approval, termasuk ketika pencatatan fakta mendahului keputusan internal atau isi direvisi. Pembatalan eksternal mempertahankan histori dan kuantitas baris lama. PO/Receipt tetap Deferred/Disabled.

## Rilis approval-audit1 · 19 Desember 2026

UI `/work/audit` menggunakan endpoint audit sistem (Administrator) dan bisnis (Manager/Analyst sesuai permission dan scope aktif). Event keputusan core baru mencatat versi, status approval/kerja, aktor, perubahan PIC dan anggota. Alasan keputusan bisnis tetap tersedia pada detail pekerjaan yang berwenang; daftar audit bisnis mempertahankan redaksi payload. BAST terfilter secara tersendiri sesuai jenis dan scope. Snapshot alokasi Budget resmi menyimpan hash, konteks cap, kode serta alasan Manager. Status integritas dibaca sebagai verified/historical/mismatch; bukti agregat tahunan lengkap terlingkup Manager. Otoritas langsung Manager lain yang independen berlaku pada core. DoA existing tetap scope RAB sebagaimana ADR-033.

## Persetujuan Saya · 20 Desember 2026

`/work/approvals` membaca `GET /api/v1/core/approvals` dengan filter **Menunggu tindakan saya**, **Menunggu pihak lain** dan **Dikembalikan**. Hitungan berasal dari pengajuan dalam cakupan akun saat dibaca. Cakupan meliputi OPE, Project, alokasi Budget, isi SPP eksternal, rilis BAST Project dan penutupan Project. Client melihat OPE miliknya dan menerima tahap keputusan revisi setelah Manager menyetujui. Administrator memerlukan peran dan izin bisnis untuk mengambil keputusan.

Keputusan, validasi versi, pemeriksaan prasyarat dan histori berjalan melalui detail modul sumber. Fitur ini memakai kewenangan langsung yang sudah diterapkan di core. Delegasi tetap mengikuti lingkup yang tercatat dalam ADR-033. [Ruang lingkup dan bukti](sessions/20261220T052035Z-bd4a6573-my-approvals.md).
