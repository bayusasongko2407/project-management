# Permintaan dan registrasi proyek

[Indeks manual](../README.md) · [Kendala umum](../KENDALA.md)

**Referensi historis source:** K01–K06 menjelaskan Client Request dan registrasi Project lama; jangan gunakan sebagai prosedur OPE atau Project target. D31 menetapkan OPE terpisah dengan alur Client → Engineering Manager → Project Leader. Lihat [modul OPE](../../modules/ope.md) dan [manual Client](../peran/CLIENT.md). K07 hanya menjelaskan perilaku source lama dan perlu diselaraskan saat Project internal diterapkan.

<a id="k01"></a>

## K01 · Client Request lama (legacy; bukan OPE)

**Pelaksana:** Client → EA.

**Siapkan:** Akun Client aktif; kebutuhan dan bukti sudah disiapkan.

**Langkah:** Buka Permintaan Client → buat draf. Plant, Divisi dan Departemen berasal dari penugasan profil Client; tidak dipilih ulang di form request. Isi judul pekerjaan, latar belakang, kondisi saat ini/harapan, lokasi, tanggal kebutuhan dan prioritas; unggah bukti pendukung. Periksa lalu kirim. Ruang Lingkup tidak diisi pada request; ditetapkan kemudian melalui survei proyek.

**Hasil dan penyerahan:** Status submitted; EA dapat memeriksa. Simpan nomor permintaan untuk komunikasi berikutnya.

**Jika terhenti / batas:** Draf belum menjadi persetujuan atau anggaran proyek. Field wajib/akses pemilik harus benar.

<a id="k02"></a>

## K02 · Request legacy dikembalikan

**Pelaksana:** EA atau Manager → Client.

**Siapkan:** EA memeriksa submitted, atau Manager memeriksa verified; petugas bukan pemohon.

**Langkah:** Petugas membuka detail, memilih Kembalikan dan menulis alasan. Client membaca alasan, memperbaiki draf yang dikembalikan lalu mengirim ulang. EA memeriksa kembali.

**Hasil dan penyerahan:** Status revision_required kembali menjadi submitted setelah pengiriman ulang; riwayat dipertahankan.

**Jika terhenti / batas:** Gunakan akun berbeda untuk review permintaan sendiri. Jangan membuat permintaan duplikat hanya untuk menghindari alasan pengembalian.

<a id="k03"></a>

## K03 · Request legacy disetujui

**Pelaksana:** EA → Manager.

**Siapkan:** Kelengkapan sudah diverifikasi EA; status verified.

**Langkah:** Manager membaca kebutuhan dan bukti, menilai kelayakan lalu memilih Setujui. Setelah itu tunjuk Leader sesuai K05.

**Hasil dan penyerahan:** Permintaan approved; persetujuan RAB dan biaya belum terjadi.

**Jika terhenti / batas:** Persetujuan permintaan tidak mengizinkan melewati konfirmasi scope atau approval RAB/SPP/PO.

<a id="k04"></a>

## K04 · Request legacy ditunda atau ditolak

**Pelaksana:** Manager → Client.

**Siapkan:** Permintaan verified; tersedia alasan keputusan.

**Langkah:** Untuk menunggu informasi/kesiapan pilih Tunda dan tulis alasan. Jika siap ditinjau lagi gunakan tindakan lanjutkan dari on_hold; Manager kemudian memutuskan. Jika tidak dapat dilanjutkan, pilih Tolak dengan alasan.

**Hasil dan penyerahan:** on_hold dapat dikembalikan ke verified melalui tindakan resmi; rejected tercatat sebagai keputusan penolakan.

**Jika terhenti / batas:** Manual ini tidak menyediakan pembukaan kembali rejected. Koordinasikan kebutuhan baru; jangan mengganti status langsung.

<a id="k05"></a>

## K05 · Penugasan pada workflow legacy

**Pelaksana:** Manager → EA/Leader.

**Siapkan:** Permintaan approved, belum diregistrasikan; calon Leader aktif dan berperan Project Leader.

**Langkah:** Buka detail permintaan → penugasan Leader. Pilih orang yang sesuai dan simpan. Periksa nama petugas pada detail.

**Hasil dan penyerahan:** Satu Leader aktif ditetapkan; EA dapat melanjutkan registrasi.

**Jika terhenti / batas:** Pemohon tidak dapat menjadi Leader permintaannya sendiri. Satu proyek hanya memiliki satu Leader utama; anggota lain sebagai Member.

<a id="k06"></a>

## K06 · Registrasi Project dari Request legacy

**Pelaksana:** EA → Leader.

**Siapkan:** Permintaan approved dan Leader sudah ditunjuk; proyek belum terdaftar untuk permintaan itu.

**Langkah:** Buka permintaan → Registrasi proyek. Pilih klasifikasi sesuai kebutuhan dan simpan. Buka proyek yang terbentuk dan periksa nama, Client, Leader, lokasi dan target.

**Hasil dan penyerahan:** Proyek initiated terbentuk dari referensi permintaan, tanpa input ulang seluruh kebutuhan.

**Jika terhenti / batas:** Source saat ini menolak registrasi duplikat dari permintaan yang sudah menjadi proyek. Ini perilaku implementasi saat ini, bukan pengesahan ulang usulan D21 historis.

<a id="k07"></a>

## K07 · Mengganti Leader proyek aktif

**Pelaksana:** Manager → Leader lama/baru.

**Siapkan:** Proyek dan calon Leader dapat diakses; penggantian tersedia pada status proyek tersebut.

**Langkah:** Buka Proyek → Ringkasan → tindakan penggantian Leader. Pilih pengganti, tulis alasan, simpan dan periksa penugasan. Minta kedua petugas memuat ulang pekerjaan; koordinasikan tugas/temuan tersisa.

**Hasil dan penyerahan:** Penugasan terbaru dan audit tercatat; cakupan akses mengikuti peran/keanggotaan terkini.

**Jika terhenti / batas:** Hak lain yang sah tidak otomatis hilang jika Leader lama juga mempunyai peran lain. Jangan membuat dua Leader utama atau memakai penggantian ini untuk self-approval.

## Rujukan

[ADR-006](../../decisions/ADR-006-project-planning.md) · [ADR-028](../../decisions/ADR-028-workspace-ux-structure.md)
