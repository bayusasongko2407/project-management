# M01 — Identity & Governance

Pada D45 tahap 4, master organisasi memakai editor per baris dan filter Plant/Divisi. Akun memakai tabel, detail akun, filter URL, serta tindakan status, role, izin, organisasi dan verifikasi administratif yang terpisah. Alasan, verifikasi password dan versi record mengikuti kontrak masing-masing.

PIC: Administrator. Akun mencakup tujuh role internal Engineering dan Client OPE-only. Administrator membuat Client account, menetapkan organisasi dan mengelola seluruh Master Data. Client tidak memiliki akses ke Project.

## Hirarki organisasi

Dropdown berjenjang Plant → Divisi → Departemen; hanya kombinasi aktif dengan parent valid. Plant punya Kode Plant, Budget prefix, Nama dan Alamat. Divisi terikat ke Plant; Departemen ke Divisi. Master yang sudah dirujuk dinonaktifkan, bukan hard delete. Perubahan profil Client tidak menulis ulang snapshot dokumen lama.

| Kode Plant | Budget prefix | Nama Plant | Alamat |
|---|---|---|---|
| SJA-I | SJA 1 | PT Santos Jaya Abadi Sidoarjo Plant | Jl. Raya Gilang No. 159, Kec. Taman, Sidoarjo, Jawa Timur 61257 |
| SJA-II | SJA 2 | PT Santos Jaya Abadi Karawang Plant | Jl. Surya Madya Kav. I-18 BC, Kawasan Industri Suryacipta, Karawang, Jawa Barat 41361 |
| SJA-III | SJA 3 | PT Santos Jaya Abadi Sukodono Plant | Jl. Raya Panjunan Km. 3, Kec. Sukodono, Sidoarjo, Jawa Timur 61258 |
| SJA-IV | SJA 5 | PT Santos Jaya Abadi Semarang Plant | Jl. Kawasan Industri Candi Tahap V, Blok G/H, Ngaliyan, Semarang, Jawa Tengah |

OPS—Operational dan ENG—Engineering berada pada Plant SJA-I. Belum ada data kombinasi lain. Pengguna mengonfirmasi organisasi default tim Engineering Sepanjang → Operational → Engineering merujuk pada Master Plant SJA-I → Operational → Engineering. Jangan membuat Plant Sepanjang terpisah. Referensi organisasi default disimpan sebagai konfigurasi Master Data agar dapat diubah Administrator tanpa perubahan source.

## User dan keamanan

Admin membuat akun Client, menetapkan Plant/Divisi/Departemen, status dan role. Client tidak dapat mengubah penugasan organisasi sendiri. Internal Engineering mengelola akses sesuai assignment; semua akses API/list/search/export/file memakai policy dan scope. No self-approval dan tidak ada bypass bisnis Administrator. Akun/nonaktif, token revoke, audit redaction dan private document mengikuti fondasi security existing.

**Status source `2026.12.19-identity1`:** master berjenjang, seed D37, penempatan akun dan konfigurasi default tersedia di `/work`. Create dan ubah penempatan akun memakai pilihan berjenjang. Departemen yang tidak memiliki induk tetap dapat terbaca sebagai data lama.

Administrator memilih organisasi default aktif sebelum menonaktifkan bagian hierarki default sebelumnya. Pengaturan baru digunakan untuk draf Project baru. Perubahan header Project existing dengan Departemen yang sama memakai snapshot yang tersimpan. Ketika organisasi Client nonaktif, Client tetap dapat membuka OPE miliknya dan dapat membuat draf baru setelah Administrator menetapkan organisasi aktif.

Usulan pengelolaan master dropdown dibahas dalam [rekomendasi adaptasi E-SPPB](../design/ESPPB_ADAPTATION.md).

## Impor dan Ekspor Master

**Konfigurasi → Impor dan Ekspor Master** menyediakan template CSV UTF-8 dan ekspor untuk Plant, Divisi, Departemen berinduk, serta Satuan Material. Untuk memperbarui, mulai dari ekspor dan pertahankan kode, kode induk dan `version`. Baris baru memakai `version` kosong. Kolom `active` menerima `1` atau `0`. Impor berjenjang dimulai dari Plant, lalu Divisi, kemudian Departemen. Pratinjau menyajikan perubahan dan kesalahan tanpa mengubah master. Basis usang atau satu baris gagal menghentikan seluruh impor. Impor mempertahankan hierarki default Engineering, snapshot historis, dan rekaman yang tidak tercantum di CSV. [Cakupan dan bukti](../sessions/20261220T095255Z-1dc48e68-master-transfer.md).
