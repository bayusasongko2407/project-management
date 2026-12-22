# Decision register
CONFIRMED = dari pengguna; USULAN = baseline desain untuk ditinjau; TERBUKA = perlu keputusan sebelum fitur terdampak diaktifkan produksi. Semua keputusan baru dicatat di sini/ADR, bukan tersembunyi dalam kode.

| ID | Status | Keputusan |
|---|---|---|
| D01 | CONFIRMED | Greenfield, Bahasa Indonesia, single company, aaPanel + MariaDB, akses LAN dan internet. |
| D02 | CONFIRMED | Delapan role sesuai matrix; Procurement tidak memiliki akun, role atau token. |
| D03 | CONFIRMED | Engineering Administrator mencatat SPP (tidak ada approval SPP dalam aplikasi); Analyst follow-up ke Procurement dan input PO. |
| D04 | CONFIRMED | Actual Cost berdasarkan PO. Bukan pengakuan akuntansi GL, invoice, penerimaan atau pembayaran. |
| D05 | CONFIRMED | Anggaran tahunan Engineering dan per proyek; annual dapat merupakan kumpulan project budget. |
| D06 | CONFIRMED | BAST mendukung pilihan tanda tangan dalam aplikasi atau upload dokumen bertanda tangan. |
| D07 | CONFIRMED | Fixed asset hanya aset yang berkaitan dengan proyek. |
| D08 | CONFIRMED | WorkDo referensi visual saja, compatibility-first dan API-first; output sesi ini dokumentasi saja. |
| D09 | USULAN | Actual Cost = PO resmi aktif yang sudah divalidasi dan diposting ke sistem Engineering. Draft tidak dihitung. Commitment resmi berbasis PO merupakan metrik overlap, bukan pengurang tambahan. |
| D10 | USULAN | SPP tanpa reservation resmi; estimasi outstanding SPP hanya exposure/forecast, tidak mengurangi available resmi. |
| D11 | USULAN | Annual mode rollup atau capped; hanya salah satu per tahun. Fiscal year kalender, IDR, annual allocation berbasis tahun pendanaan eksplisit per budget line. |
| D12 | USULAN | EA verifikasi request; Manager approval dan assignment; Leader RAB; Analyst review; Manager approve; Member receiving, Leader verifikasi; EA draft BAST, Leader review, Manager release, Client acceptance. |
| D13 | USULAN | PO yang sudah terbit tetap dapat dicatat saat overbudget (fakta eksternal), dengan alert & exception reconciliation, bukan otomatis menambah anggaran. |
| D14 | USULAN | In-app signature sebagai bukti penerimaan elektronik internal, bukan klaim tanda tangan elektronik tersertifikasi; pilih penyedia PSrE jika dibutuhkan. |
| D15 | TERBUKA | Limit approval, otorisasi di atas Manager, SOP self-approval, pejabat penandatangan dan delegasi. Jangan aktifkan approval produksi sampai dikonfirmasi. |
| D16 | TERBUKA | Basis PO yang membebani budget (net/gross pajak, diskon, biaya tambahan, kurs, rounding), kebijakan PO revision/cancellation dan cross-year. Dev gunakan contoh eksplisit; produksi wajib disetujui. |
| D17 | TERBUKA | Legal/SOP penerimaan elektronik, masa simpan, jenis tanda tangan, BAST parsial/bersyarat. Default usulan: hanya full handover tanpa defect kritis. |
| D18 | TERBUKA | OS, web server aktual, PHP extensions, domain, SMTP, backup offsite, RPO/RTO, volume pengguna, SLA Procurement, otorisasi perusahaan untuk data di Home Server. |
| D19 | USULAN | Laravel 13 candidate dengan PHP existing; exact dependency set ditentukan lewat resolver dan test, bukan versi terbaru otomatis. |
| D20 | TERBUKA | Direct expense non-PO: catat referensi bila diperlukan, jangan masuk Actual Cost tanpa keputusan kebijakan baru. |
| D21 | USULAN | Hanya satu project aktif per request untuk v1; multi-project dan request internal di luar scope awal. Project Leader tunggal aktif, bisa menangani banyak proyek. |
| D22 | USULAN | Internal client per request/project assignment; shared department access eksplisit, bukan otomatis semua pengguna departemen. |

Jika D15–D18/D20 belum tuntas, development dapat menggunakan fixture berlabel dan konfigurasi non-production; jangan menganggap usulan sebagai SOP final.
