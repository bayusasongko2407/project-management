# M09 — Testing, UAT & BAST

Rilis `2026.12.22-regression1` memasukkan data pengadaan mandiri ke pemeriksaan D24. SPP aktif yang belum terpenuhi, PO pending/dikembalikan, penerimaan pending dan selisih penerimaan bersih (kurang atau lebih terhadap PO yang disetujui) memblokir penutupan. Retur terverifikasi dapat mengoreksi saldo; Actual Cost tetap berasal dari PO disetujui.

Tanggal pengujian/UAT eksternal, tanggal tanda tangan BAST dan tenggat kewajiban penutupan mengikuti kalender Asia/Jakarta. Tanggal aktual esok ditolak dan tenggat yang sudah lewat ditolak. Rilis `2026.12.22-jakarta-date1` menyelaraskan validasi REST core dengan aturan tersebut.

D45 tahap 3 memisahkan Dokumen dan Penyelesaian dalam tab Dokumen Project. Penyelesaian memuat Pengujian/UAT, Temuan, Aset, BAST Project dan Penutupan. Tabel memilih versi BAST atau pengajuan penutupan tertentu. Aksi pada detail memakai izin, versi dan kontrak yang tersedia. Deep link persetujuan menuju bagian dan versi yang terkait.


PIC Project BAST: Leader, Member, EA, Manager dan perwakilan Client eksternal; FA bila relevan. OPE BAST merupakan jenis dokumen/lifecycle terpisah.

## Prosedur Project pada workspace /work

Engineering mencatat bukti uji teknis dan UAT eksternal. EA menyiapkan versi BAST dari PDF bertanda tangan Client eksternal. Leader memeriksa teknis, Manager meninjau PDF dan menyetujui rilis dengan kata sandi saat ini. EA yang berbeda dari pengunggah memeriksa tanda tangan dan mengarsipkan PDF. Fixed Asset memberi pengakuan bila terkait aset.

Manager menggunakan salah satu metode per versi. Pada metode **Tanda tangan pada PDF unggahan**, PDF memuat tanda tangan Manager dan Client eksternal yang diperiksa EA. Pada metode **Tanda tangan internal di aplikasi**, Manager yang ditunjuk mengunduh PDF, memberi persetujuan eksplisit dan memasukkan kata sandi setelah rilis. Bukti audit mengikat nama dan akun Manager, waktu, nomor dan versi BAST, teks persetujuan serta SHA-256 PDF. EA tetap memeriksa tanda tangan Client eksternal pada PDF yang sama. Bukti internal tercatat di aplikasi sesuai D14. Validasi sertifikat PSrE tidak tersedia pada alur ini.

Rilis, tanda tangan internal dan arsip memeriksa hash PDF versi yang ditinjau. Arsip Project BAST dicatat dengan retensi minimum sepuluh tahun sejak pengarsipan.

Leader mengajukan penutupan dan Manager lain mengonfirmasi keputusan dengan kata sandi. Dokumen BAST dan basis teknis diperiksa kembali. Setelah Project ditutup, PIC memperbaiki temuan minor yang termasuk pengecualian. Leader lain dari pelapor memverifikasi perbaikannya di Temuan. PIC atau Manager yang berwenang dapat mencatat kemajuan kewajiban administratif dan mengajukan penyelesaiannya. Manager yang berbeda memutuskan bukti penyelesaian. Gunakan kategori **Bukti tindak lanjut penutupan** untuk unggah berkas baru setelah Project ditutup.

Lihat [hasil verifikasi dan batas penerapan](../VIBE_IMPLEMENTATION.md).

## Referensi alur source legacy (bukan prosedur target)

Paragraf Inggris berikut mendeskripsikan baseline/source Client berakun; bagian client review/accept/sign/upload/download tidak berlaku pada target D31/D40. Pembuatan dari project/request juga bukan relasi target. D24 pihak Client eksternal tetap, namun Engineering menangani bukti tanpa akun/akses Client Project. OPE BAST hanya lihat/unggah Engineering berwenang, tanpa tindakan lain. Mekanisme bukti Project eksternal perlu desain/implementasi terpisah.

Testing criteria from confirmed scope; record test date, result, evidence, verifier. Client UAT accept/fail; failed creates punch list severity, owner, due date, correction proof, verification. Critical defect blocks handover; default full handover only (D17). Leader requests, EA drafts BAST from project/request/scope/result, dates, asset info, warranty, attachments, named Engineering and Client representatives; Leader verify, Manager approve release, Client review/accept or return with reason. BAST number unique, template version and exact canonical PDF hash immutable after release. Do not include internal budget/PO. Acceptance separate from signature.

Two exclusive finalization paths, selected per released version before signing. (A) In-app electronic acceptance/signing: authorized named signer sees exact PDF, explicit consent text and purpose, step-up authentication (no signature image as sole evidence), capture identity/designation, timestamp, consent version, document SHA-256 and request/audit ID. Both required signers independently sign same immutable version; produce final evidence package and signed artifact with hash. This is internal electronic evidence, not certified cryptographic digital signature; if legally required integrate authorized PSrE and verify certificate/time/signature chain per approved SOP. Do not claim scanned/stamped signature is certified. (B) Upload signed PDF: EA or authorized Client uploads document with required parties, MIME/size/security and version comparison; EA verifies signatures/completeness and source version, record verifier and hash. Upload alone is not automatically accepted/signed. No mixing methods after first signer; abandon version with reason and re-release if method changes.

Return/reject creates revised version with reapproval and invalidates previous pending signatures; preserve history. After all required signers or verified signed PDF, archive immutable private file and notify parties; project Handed Over. BAST correction formal supersession, never overwrite. Client can download authorized final PDF. Closing separate: Leader submits directly to Manager. Analyst/EA/FA may supply reconciliation or documents when assigned, but are not mandatory sequential reviewers (D24); required physical/PO/SPP/return/ledger/asset blockers remain checked. Project BAST tetap mengikuti D24 (Manager dan Client eksternal menandatangani; Client tidak memperoleh akun/akses Project). BAST OPE adalah record terpisah. Scope saat ini dibatasi pada pengguna Engineering yang berwenang terhadap OPE untuk melihat dan mengunggah dokumen BAST. Penandatanganan, penerimaan, persetujuan dan akses Client dikesampingkan; jangan sediakan aksi tersebut sampai ada keputusan lanjutan. Jangan memakai satu approval/BAST record untuk OPE dan Project. Integrasi PO/Receipt Disabled/Deferred; prasyarat penutupan yang berkaitan dengannya tidak boleh diam-diam menganggap input manual aktif. Dependencies: Project, WBS, Budget and integrations only when enabled.

## Acceptance
AC18, AC19, AC20, AC21. See [acceptance criteria](../ACCEPTANCE_CRITERIA.md) and [workflow](../BUSINESS_WORKFLOW.md). Implement only approved policy; unresolved decisions in [decision register](../DECISIONS.md).
