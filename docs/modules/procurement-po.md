# M06 — PO, penerimaan, dan retur

D22 revisi 22 Desember 2026: EA/Analyst memiliki akses fungsional Project/OPE lintas tim berdasarkan role/izin, Fixed Asset pada Project applicable, dan role internal membaca Project/OPE sesuai izin modul. Penugasan tim diperlukan untuk tanggung jawab Leader/Member. Cakupan Client tetap OPE sendiri. [Keputusan aktif](../DECISIONS.md).

Rilis `2026.12.22-unit-master1` memakai Master Satuan sebagai dropdown PO. Baris PO tanpa alokasi memilih satuan aktif; koreksi boleh mempertahankan satuan tersimpan untuk referensi item yang sama. Baris dengan alokasi mengikuti satuan item SPP disetujui, termasuk satuan historis yang kini nonaktif. Penerimaan dan retur memakai satuan item PO. Penghapusan satuan yang pernah dipakai ditolak, termasuk histori koreksi PO.

Rilis `2026.12.22-currency1` mengganti kode mata uang bebas di form PO dengan dropdown Master Mata Uang. IDR memakai kurs 1; mata uang lain memerlukan kurs ke IDR yang dicatat saat pengajuan. Mata uang nonaktif dapat dipertahankan pada koreksi PO yang sudah memakai kode itu. Kode yang telah digunakan tidak dapat dihapus. Perubahan simbol memengaruhi tampilan, dan tidak mengubah kode, nominal atau kurs historis PO.

Rilis `2026.12.22-regression1` mengunci pembacaan versi PO, status penerimaan dan alokasi SPP di dalam transaksi Project sebelum mutasi. Dua Manager yang memutuskan versi sama menghasilkan satu persetujuan dan satu konflik. Penutupan Project memeriksa kuantitas SPP/PO yang diketahui, transaksi pending dan selisih penerimaan neto, sesuai D24/D39. Status integrasi eksternal tetap Disabled.

Tanggal PO resmi, penerimaan dan retur menggunakan kalender Asia/Jakarta. Tanggal aktual yang melebihi hari ini ditolak; urutan transaksi terhadap tanggal PO tetap divalidasi. Rilis `2026.12.22-jakarta-date1` menyelaraskan batas tanggal REST pencatatan mandiri.

Acceptance 21 Desember 2026 menutup F12.6–F12.8 serta F13.6–F13.7 pada scope D39 opsi 1. API dan browser menguji item/alokasi PO, penerimaan/retur, approval, saldo neto, actual tahun terbit dan kondisi sinkronisasi Disabled. Opsi 2 tetap Deferred. [Bukti](../sessions/20261221T132542Z-47844bce-acceptance.md).

D45 tahap 2 menerapkan tabel item PO dan alokasi SPP, daftar-detail PO, saldo per item dan tabel transaksi penerimaan/retur. Pencatatan penerimaan atau retur menyimpan satu item per transaksi sesuai API. Pilihan PO dan item tersimpan dalam URL. [Rancangan tabel PO, penerimaan, dan retur](../design/DESKTOP_WORKSPACE.md#3-peta-menu-dan-form).

Revisi D39 tanggal 21 Desember 2026 memprioritaskan pencatatan mandiri agar Engineering bisa memantau pengadaan sambil menunggu izin sinkronisasi eksternal. [Register keputusan](../DECISIONS.md).

## Opsi 1 — Pencatatan mandiri di Engiboard

1. Petugas berwenang mencatat nomor dan tanggal PO resmi, vendor, serta item, kuantitas, satuan, dan nilai berdasarkan bukti resmi. Simpan identitas dokumen dan item yang tersedia di bukti serta sumber pencatatannya.
2. Alokasikan kuantitas dari item PO ke satu atau beberapa item SPP. Satu item SPP dapat dipenuhi oleh beberapa item PO. Pertahankan tautan item SPP ke versi item RAB. Tampilkan item PO tanpa kaitan yang diketahui sebagai belum tertaut dan catat alasannya.
3. Catat setiap penerimaan parsial dan retur pada item PO terkait, beserta tanggal, kuantitas, satuan, dan bukti. Penerimaan bersih adalah jumlah penerimaan dikurangi retur. Status pemenuhan per SPP mengikuti bukti atau aturan alokasi yang disepakati jika satu item PO melayani beberapa SPP.
4. Tampilkan jumlah diminta, dipesan, diterima bersih, dan selisih secara terpisah. Bandingkan kuantitas yang satuannya sebanding. Pertahankan histori versi, pembatalan dan koreksi beserta alasan dan aktor. Persetujuan mengikuti D12/D15 dan scope Project. Actual Cost mengikuti PO resmi yang memenuhi D09, persetujuan, serta versi aktif. Penerimaan tidak menambah biaya PO yang sama.

RAB dan SPP mengikuti alur masing-masing. Engiboard mencatat dokumen PO dan penerimaan berdasarkan bukti. Penerbitan SPP dan PO resmi mengikuti proses perusahaan. [Alur SPP](spp.md).

## Opsi 2 — Sinkronisasi eksternal

Sumber eksternal menyediakan PO, item PO, penerimaan, dan retur setelah izin pemilik sumber serta kontrak data disetujui. Simpan identitas eksternal, versi, waktu, dan asal data. Gunakan referensi resmi untuk memetakan alokasi item SPP–PO. Selisih, referensi yang belum ditemukan, dan data yang belum lengkap masuk rekonsiliasi Engineering. Selisih dapat menahan penyelesaian material di Engiboard. Transaksi eksternal mengikuti kewenangan sistem pemiliknya.

Saat mulai sinkronisasi, cocokkan data sumber dengan catatan mandiri memakai identitas dokumen, item, dan transaksi yang telah diverifikasi. Pertahankan jejak kedua sumber pada transaksi yang sama dan hitung satu kali. Jika kecocokan ambigu, tunggu klarifikasi sebelum menggabungkan. Uji replay, perubahan versi, pembatalan, retur dan duplikasi. [Gate integrasi](../design/AUDIT_DESIGN_BACKLOG.md#a4--readinesssecurity-gate-poreceipt-usulan-bukti-penerapan).

## Status penerapan

- Opsi 1 tersedia pada source `2026.12.21-manual-procurement1` di **Project → Material** dan `/api/v1/core/procurement/{project}`. F12.6–F12.8 berstatus Testing. Skema harus diterapkan pada target sebelum jalur mandiri dapat digunakan. Endpoint legacy masih dibatasi.
- Opsi 2 masih Deferred/Disabled pada F12.1–F12.4. Status sumber yang belum lengkap atau belum sinkron perlu terlihat di laporan.
- Pemetaan final permission, penanganan selisih dan perpindahan sumber diuji sesuai scope setiap opsi. [Roadmap F12 dan F13](../ROADMAP_BASELINE.md#fase-12--po-penerimaan-dan-retur).

## Cakupan rilis mandiri

- Analyst mencatat nomor PO per Project dan melampirkan bukti operasi privat. Manager independen memberi keputusan. Kembalikan PO untuk koreksi sebelum transaksi penerimaan dicatat. Pembatalan memerlukan penyelesaian transaksi pending dan penerimaan bersih nol. Perubahan PO disimpan dalam audit.
- Anggota Project mengajukan penerimaan atau retur. Leader yang ditugaskan memverifikasi transaksi. Koreksi transaksi terverifikasi menggunakan pembatalan tercatat dan pengajuan ulang. Histori tetap tersedia. Referensi aktif unik per PO, item dan jenis transaksi.
- Cakupan pesanan dihitung per item SPP. Penerimaan bersih dihitung per item PO. Penerimaan gabungan memerlukan aturan alokasi tambahan sebelum saldo fisiknya bisa dibagi per SPP. PO lintas Project perlu cara membagi biaya yang disahkan saat acceptance.
- Laporan menampilkan actual tercatat dari PO mandiri disetujui berdasarkan tahun terbit, memakai kurs dan ketentuan nilai D16. Data yang belum lengkap belum digunakan untuk saldo tersedia atau forecast. Verifikasi penerimaan dan retur tidak memposting biaya.
