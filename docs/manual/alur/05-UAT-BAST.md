# Pengujian, UAT dan BAST

> **Batas target D31–D41:** langkah source legacy di bawah bukan izin input manual PO/Receipt (Deferred/Disabled tanpa fallback), akses Client Project/UAT/BAST, atau konversi OPE–Project. BAST OPE hanya lihat/unggah Engineering berwenang. Baca [overlay aktif](../../SPECIFICATION_OVERLAY.md) dan [gap source](../../SOURCE_SCOPE.md); target baru belum seluruhnya tersedia.

[Indeks manual](../README.md) · [Kendala umum](../KENDALA.md)

Scope operasional setelah D30: Client tidak login atau menyetujui in-app. Langkah UAT, penerimaan, dan tanda tangan Client pada kasus historis harus dilakukan di luar aplikasi lalu dicatat/diunggah oleh Engineering. Petugas Engineering mengikuti source aktual dan tidak mengklaim perubahan ini telah diterapkan.

<a id="k34"></a>

## K34 · Pengujian teknis

**Pelaksana:** Leader/Member → Leader pemeriksa.

**Siapkan:** Scope/kriteria terkonfirmasi; proyek terbuka untuk pengujian dan bukti hasil tersedia.

**Langkah:** Buka Penyelesaian → Pengujian. Catat tanggal, kriteria, hasil, kesimpulan dan bukti. Leader memeriksa hasil orang lain, lalu menerima atau menolak dengan catatan.

**Hasil dan penyerahan:** Hasil uji verified menjadi dasar pengajuan UAT.

**Jika terhenti / batas:** Hasil diuji sendiri tidak boleh diverifikasi sendiri. Catatan pengujian bukan persetujuan UAT atau BAST.

<a id="k35"></a>

## K35 · Temuan kritis

**Pelaksana:** Leader → Member → Leader.

**Siapkan:** Ada kegagalan/temuan yang harus dicatat pada pengujian proyek.

**Langkah:** Catat punch list severity critical, uraian, PIC Member dan tenggat. Member memperbaiki serta mengunggah bukti, lalu Leader memverifikasi perbaikan. Jika belum sesuai, kembalikan untuk perbaikan lagi.

**Hasil dan penyerahan:** Temuan resolved setelah verifikasi; prasyarat yang semula terblokir diperiksa ulang.

**Jika terhenti / batas:** Temuan kritis terbuka memblokir BAST/penutupan serta approval biaya yang terkait aturan proyek. Tidak dapat menjadi pengecualian minor.

<a id="k36"></a>

## K36 · Temuan minor dan penerimaan bersyarat

**Pelaksana:** Leader → Member → Manager/Client.

**Siapkan:** Temuan minor mempunyai PIC aktif dan tanggal jatuh tempo, bukan risiko kritis.

**Langkah:** Catat temuan dan rencana perbaikan. Jika belum tuntas saat handover, pastikan BAST bersyarat mencantumkan minor/PIC/tenggat yang benar. Manager memilih conditional saat rilis; pihak membaca kewajiban sebelum persetujuan.

**Hasil dan penyerahan:** Minor tetap terbuka dan harus diperbaiki; BAST bersyarat tidak menyelesaikan temuan.

**Jika terhenti / batas:** Source membekukan tenggat saat rilis, paling lambat 14 hari dari rilis, dan tidak memperpanjangnya karena Client menerima belakangan; tetap dalam maksimum 14 hari sejak penerimaan. Minor lewat tenggat tidak dapat dikecualikan saat penutupan.

<a id="k37"></a>

## K37 · UAT lulus atau tidak lulus

**Pelaksana:** Leader → Client.

**Siapkan:** Hasil uji verified dan Client yang ditunjuk sesuai proyek.

**Langkah:** Leader mengajukan ringkasan UAT beserta kriteria. Client membuka UAT Client, memeriksa hasil dan memilih lulus atau belum lulus dengan alasan. Bila gagal, Leader menindaklanjuti temuan dan mencatat dan memverifikasi uji ulang bertanggal setelah keputusan gagal, menautkan nomor UAT yang gagal, lalu mengajukan UAT baru setelah temuan kritis tuntas.

**Hasil dan penyerahan:** UAT passed merupakan prasyarat handover; failed memerlukan tindak lanjut.

**Jika terhenti / batas:** UAT tidak otomatis memberi tanda tangan BAST. Catat temuan melalui modul punch list; jangan mengasumsikan semua kegagalan sudah membuat item temuan otomatis.

<a id="k38"></a>

## K38 · Pengajuan handover

**Pelaksana:** Leader → EA.

**Siapkan:** UAT passed, scope/Client sesuai, temuan kritis selesai dan dampak/aset teknis lengkap.

**Langkah:** Periksa kesiapan proyek. Buka BAST/Penyelesaian dan ajukan serah terima dengan alasan bila diperlukan. EA membaca dasar handover sebelum membuat draf.

**Hasil dan penyerahan:** Basis UAT/scope/aset tersimpan sebagai dasar draf.

**Jika terhenti / batas:** Kebutuhan berubah setelah basis disimpan dapat mengharuskan pengajuan ulang. Belum ada BAST proyek parsial; receipt parsial berada di modul penerimaan.

<a id="k39"></a>

## K39 · Draf BAST dan koreksi teknis

**Pelaksana:** EA → Leader.

**Siapkan:** Handover aktif tersedia.

**Langkah:** Buka BAST → Persiapan draf. EA menyusun nomor/tanggal/uraian serta data perwakilan, mengunggah bukti draf. Leader memeriksa dan memverifikasi atau mengembalikan dengan alasan. EA membuat revisi bila diperlukan lalu meminta review ulang.

**Hasil dan penyerahan:** Draf leader_verified siap dirilis Manager.

**Jika terhenti / batas:** Verifikasi Leader adalah teknis, bukan tanda tangan final. Nama teks perwakilan pada draf tidak menggantikan akun pihak yang diikat pada rilis.

<a id="k40"></a>

## K40 · Rilis dan persetujuan dalam aplikasi

**Pelaksana:** Manager → Client/FA → EA.

**Siapkan:** Draf leader_verified, Manager bukan pengaju/penyusun/peninjau; pihak aktif dan prasyarat mutakhir.

**Langkah:** Manager pilih Terbitkan BAST final, metode dalam aplikasi, clean/conditional, FA bila terkait aset, alasan dan kata sandi. Manager dan Client masing-masing membuka rilis, mengunduh/membaca PDF, mencentang consent serta mengonfirmasi kata sandi sendiri. FA melakukan K42 bila ditunjuk.

**Hasil dan penyerahan:** Persetujuan terikat versi/hash PDF kanonis; EA dapat mengarsipkan setelah seluruh prasyarat lengkap.

**Jika terhenti / batas:** Jangan membagikan kata sandi atau mencentang sebelum membaca PDF. Persetujuan versi lama tidak berlaku untuk rilis pengganti; metode tidak dicampur dengan upload.

<a id="k41"></a>

## K41 · Jalur unggah PDF bertanda tangan

**Pelaksana:** Manager → EA/Client → EA pemeriksa → Client/FA.

**Siapkan:** Rilis memakai metode upload; PDF kanonis siap dan Manager+Client menandatangani dokumen yang sama.

**Langkah:** Unduh PDF kanonis. Lengkapi tanda tangan Manager+Client di luar alur persetujuan in-app, lalu EA atau Client mengunggah PDF lengkap. EA berbeda dari pengunggah mengunduh kedua PDF dan memeriksa isi/versi/tanda tangan, mencatat pernyataan pemeriksaan, alasan dan kata sandi. Client mencatat penerimaan atas PDF unggahan yang sudah verified; FA mengikuti K42.

**Hasil dan penyerahan:** PDF bertanda tangan dan bukti pemeriksaan/penerimaan tersimpan; arsip menunggu kelengkapan seluruh pihak.

**Jika terhenti / batas:** Jika EA mengunggah, perlu EA lain untuk verifikasi; atau Client mengunggah dan EA memeriksa. Pemeriksaan manual bukan validasi sertifikat PSrE otomatis. Tidak dapat mengganti file pada rilis yang sama; gunakan pengembalian/revisi.

<a id="k42"></a>

## K42 · Fixed Asset mengetahui

**Pelaksana:** FA yang ditunjuk → EA.

**Siapkan:** BAST terkait aset dan akun FA tersebut ditetapkan pada rilis; pada upload, unggahan sudah verified.

**Langkah:** Buka rilis dari BAST, unduh PDF yang akan diakui, cocokkan daftar aset, lalu pilih pernyataan mengetahui, consent dan kata sandi akun sendiri.

**Hasil dan penyerahan:** Acknowledgment FA dicatat terhadap file yang sama; bukan pengganti tanda tangan Manager/Client.

**Jika terhenti / batas:** FA lain yang tidak ditunjuk tidak dapat menandatangani atas nama petugas. Jika daftar aset/pihak salah, kembalikan untuk koreksi resmi.

<a id="k43"></a>

## K43 · Pengarsipan BAST

**Pelaksana:** EA → Leader/Client.

**Siapkan:** Manager+Client lengkap sesuai jalur; FA mengetahui bila wajib; integritas dan dasar BAST tetap valid.

**Langkah:** Buka Final dan arsip, periksa seluruh pihak dan PDF/bukti, pilih Arsipkan dengan alasan. Unduh PDF arsip dan bukti audit bila diperlukan sesuai izin.

**Hasil dan penyerahan:** BAST archived dan proyek handed_over. Retensi minimal 10 tahun dicatat; proyek belum closed.

**Jika terhenti / batas:** Arsip tidak dapat dihapus melalui alur pengguna. Retensi aplikasi tidak menggantikan backup organisasi; kegagalan hash/renderer/storage memerlukan operator.

<a id="k44"></a>

## K44 · Mengembalikan rilis atau mengoreksi arsip

**Pelaksana:** Client/Manager → EA → Leader → Manager.

**Siapkan:** Rilis aktif salah, atau arsip memerlukan koreksi formal sebelum proyek ditutup.

**Langkah:** Rilis aktif: pilih pengembalian dengan alasan/kata sandi, EA revisi draf, Leader tinjau dan Manager rilis ulang. Arsip: Manager membuka koreksi arsip dengan alasan/kata sandi saat handed_over, lalu melalui revisi/review/rilis baru.

**Hasil dan penyerahan:** Rilis pengganti memerlukan persetujuan baru; arsip lama tetap ada dan penggantian terlacak.

**Jika terhenti / batas:** Tidak menimpa PDF bertanda tangan. Setelah proyek closed, pembukaan kembali/koreksi status bukan fitur aktif; eskalasi tanpa mengedit database.

## Rujukan

[ADR-014](../../decisions/ADR-014-project-testing-and-uat.md) · [ADR-015](../../decisions/ADR-015-bast-draft-preparation.md) · [ADR-036](../../decisions/ADR-036-final-bast-and-closeout.md)
