# M03 — WBS, Tugas, Milestone dan Progres

Tanggal kerja aktual dan realisasi milestone mengikuti tanggal kalender Asia/Jakarta, sama dengan tanggal acuan kurva. Tanggal setelah hari ini ditolak. Rilis `2026.12.22-jakarta-date1` menyelaraskan validasi REST core dengan tampilan Jakarta; penyimpanan timestamp tetap UTC.

Acceptance 21 Desember 2026 menutup F6.1–F6.5, F6.8 dan F6.9. Browser serta MariaDB privat menguji tugas dan subtugas, PIC multipel, verifikasi progres, bobot dinamis dan rencana OPE terpisah. [Bukti](../sessions/20261221T132542Z-47844bce-acceptance.md).

Project menampilkan tabel tugas, subtugas, dan bobot WBS. Buka kolom **Progres** pada tugas yang dikerjakan untuk melapor atau memverifikasi sesuai kewenangan. [Kerangka desktop](../design/DESKTOP_WORKSPACE.md#3-peta-menu-dan-form).

## Project

Pada Project disetujui yang dapat dikerjakan, Project Leader membuka **Perencanaan dan tugas → Tambah tugas**. Form memuat nama, keterangan, penanggung jawab, tanggal mulai dan tanggal selesai. Tugas utama memiliki satu penanggung jawab dari Project Leader yang ditugaskan atau Project Member aktif. Subtugas opsional memakai field yang sama, dapat memiliki beberapa Project Member aktif, dan tanggalnya berada dalam rentang tugas utama. Pencabutan keanggotaan membatasi akses pelaporan berikutnya.

Satu simpan mencatat penugasan, menghasilkan paket WBS, dan membuka pelaporan. Bobot tugas dibagi merata pada akar yang memiliki pekerjaan. Jika ada dua tugas, masing-masing berbobot 50%. Jika tugas A memiliki lima subtugas, masing-masing berbobot lokal 20% dari tugas A atau 10% dari Project. Pembulatan ke dua desimal membagi selisih satu per seratus secara deterministik agar setiap kelompok tepat 100%. Tugas induk bersubtugas dihitung dari progres subtugas. Penanggung jawab bersama melaporkan satu nilai progres yang sama untuk subtugas itu.

Leader terlingkup atau Manager memverifikasi progres sesuai alur existing. Penanggung jawab dan pelapor sebelumnya tidak dapat memverifikasi penugasan mereka sendiri. Manager dapat memverifikasi laporan Leader yang menjadi penanggung jawab. Progres menggunakan bobot efektif dan nilai terverifikasi. Data material tetap terpisah.

`PUT /api/v1/core/project/{id}/task-plan` menyimpan satu tugas beserta subtugas satu tingkat. `GET /api/v1/core/project/{id}/plan` memuat data penugasan dan WBS. Histori memakai snapshot berversi pada penyimpanan yang sama. Tugas lama, laporan, milestone, kurva, dan snapshot historis tetap tersedia. Saat tugas baru ditambahkan ke rencana lama, bobot akar yang mempunyai pekerjaan dihitung ulang. Bobot lokal pada rencana lama yang aktif dipertahankan. Draf historis yang belum lengkap dapat memuat paket kosong berbobot nol. Hapus subtugas dari form hanya jika belum memiliki laporan. Penugasan yang sudah dilaporkan tidak dialihkan atau dihilangkan diam-diam.

## OPE dan kompatibilitas rencana lama

## Struktur dan bobot

Pada editor OPE, bobot tingkat akar WBS untuk satu pekerjaan berjumlah 100%. Anak pada setiap parent mempunyai total bobot lokal 100% terhadap parent. Bobot efektif node adalah perkalian bobot lokal sepanjang jalur. Parent yang memiliki anak tidak dihitung lagi sebagai task/progres terpisah. Draft boleh belum total 100%; validasi wajib saat baseline disahkan. Tidak boleh negatif, ada siklus, atau link lintas OPE/Project.

Mode manual wajib tersedia. Opsi otomatis dapat menyarankan distribusi dari jumlah task, durasi atau estimasi effort jika informasinya ada; Leader dapat mengubahnya. Durasi lebih panjang tidak otomatis berarti kontribusi lebih besar. Faktor mode dan revisi disimpan supaya progres terdahulu dapat diterangkan.

Progres aktual dihitung dari task yang diselesaikan/diverifikasi dengan bobot efektif; material yang diminta/di-SPP/PO/diterima tidak menambah progres kerja. Progres parent di-rollup dari children tanpa double count. Baseline, schedule variance, milestone acceptance/actual dates dan revisi bobot/struktur disimpan berversi.

## PIC dan verifikasi

Assignee task bisa Leader utama (termasuk self-assignment bila authorized), Leader lain yang punya assignment/scope, atau Member aktif. Project Leader/OPE Leader tidak memverifikasi laporannya sendiri; sistem harus menyediakan reviewer lain. Pencabutan anggota/assignment segera membatasi akses berikutnya.

## Implementasi

Endpoint kompatibilitas `GET/PUT /api/v1/core/{kind}/{id}/plan` memakai satu batch berversi untuk WBS, tugas, dan milestone. Referensi WBS dan dependensi tugas divalidasi dalam batch untuk object yang sama. Kode unik tanpa membedakan kapital dan ejaan kode tersimpan dipertahankan. Milestone dapat mengaitkan WBS pada batch yang sama dengan `node_key` opsional; null berarti milestone seluruh pekerjaan. Migration `2026_12_19_010000_add_wbs_to_plan_milestones` menambahkan foreign key nullable pada skema. Record lama tanpa relasi tetap dapat dibaca; field yang tidak dikirim mempertahankan hubungan lama.

Bobot manual serta usulan merata, jumlah tugas, durasi kalender dan poin effort relatif tersedia. Mode, poin dan bobot akhir disimpan dalam snapshot revisi. Untuk menerapkan usulan effort, isi poin pada seluruh tugas; bobot akhir dapat disesuaikan manual. Rollup membulatkan persentase sekali pada hasil akar. Rencana dengan tugas menunggu verifikasi tidak dapat dinonaktifkan atau menghapus tugas tersebut sampai review selesai.

Assignee Leader/Member terlingkup; aksi lapor/verifikasi memperhatikan state dan assignment server. Manager independen dapat memverifikasi tugas Leader. Kurva jadwal eksplisit opsional berisi minimal dua titik kumulatif dari 0 sampai 100%, tanggal meningkat dan interpolasi hari kalender sesuai ADR-006. Kurva tersimpan di `engineering_plan_history` bersama bobot, jadwal, progres dan deviasi saat revisi. Progress rencana dan deviasi kosong untuk draf atau tanpa kurva. Deviasi adalah progres terverifikasi dikurangi progres rencana pada tanggal Jakarta; selisih realisasi milestone dihitung dalam hari. Endpoint `GET /api/v1/core/{kind}/{id}/plan/history` memuat daftar berversi terpaginasikan, `GET .../plan/history/{version}` snapshot detail. Keduanya Engineering terlingkup; Client tetap hanya ringkasan OPE. Histori laporan tugas di `engineering_plan_reports` tetap tersedia untuk proses internal. Acceptance AC06/AC34/AC35; [roadmap](../ROADMAP_BASELINE.md).
