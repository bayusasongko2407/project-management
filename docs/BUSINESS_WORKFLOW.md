# Workflow OPE, Project dan Material Engineering

D22 revisi 22 Desember 2026: EA dan Analyst menjalankan fungsi departemen pada seluruh Project/OPE sesuai kewenangan role, tanpa penambahan anggota. Fixed Asset menjalankan fungsi pada Project applicable. Semua Engineering aktif membaca Project/OPE sesuai izin; Leader/Member menjalankan penugasan tim. Client hanya OPE sendiri. [ADR-043](decisions/ADR-043-engineering-role-scope.md).

OPE dan Project adalah dua jenis pekerjaan independen: tidak menjadi parent/child, tidak saling referensi wajib dan tidak dikonversi. Setiap jenis memiliki approval, PIC, planning, execution, status, nomor, monitoring, penyelesaian dan BAST sendiri. Komponen planning/progres dapat digunakan ulang dengan data/scope terpisah. Client mengakses OPE miliknya saja. Seluruh Project milik Engineering; Client tidak dapat mengaksesnya.

## OPE

| Tahap | Pelaksana | Hasil |
|---|---|---|
| 1 | Client | Membuat/mengirim OPE berisi need, kondisi, lokasi, kebutuhan tanggal, prioritas, lampiran; organisasi berasal dari profil Admin |
| 2 | Engineering Manager | Memeriksa; approve wajib menetapkan satu Leader, return/reject disertai alasan |
| 3 | Project Leader (dapat Manager) | Menerima assignment/notifikasi, merencanakan dan mengerjakan OPE dalam record terpisah |
| 4 | Leader/Member sesuai hak | Mengisi shared planning/progress component dengan OPE-specific data dan history |
| 5 | Penanggung jawab OPE | Menyelesaikan OPE dan menggunakan record BAST OPE terpisah; Engineering berwenang dapat melihat/mengunggah dokumen, sementara tanda tangan/penerimaan/persetujuan dan akses Client dikesampingkan |

Approval state dan state kerja terpisah. Nomor sementara tidak berganti saat return/resubmit; setelah approval dan Leader terpilih aplikasi menerbitkan nomor resmi. Reassignment mencatat versi/alasan dan memberi notifikasi, nomor tetap. Tidak ada approval EA atau otomatis membuat Project.

## Project

| Tahap | Pelaksana | Hasil |
|---|---|---|
| 1 | Engineering Manager | Langsung membuat Draft Project dan memilih Project Leader dari dropdown. |
| 2 | Project Leader | Melengkapi detail Draft, menyimpan perubahan, dan memberi tanda siap ditinjau di dalam Draft. |
| 3 | Engineering Manager | Menyetujui Draft awal sebagai Rev.1 dan menerbitkan nomor resmi. Manager pembuat boleh mengambil keputusan ini sesuai pengecualian D15. |
| 4 | Engineering team | Leader membuat tugas dan subtugas. Engiboard menghitung WBS serta bobot saat simpan. Member melaporkan progres penugasannya. Manager dapat menunda, melanjutkan atau membatalkan dengan alasan. |
| 5 | Project Leader dan Manager | Leader mengusulkan perubahan detail Project yang sudah disetujui. Manager memutuskan Rev.2 dan seterusnya. Versi aktif berlaku hingga usulan disetujui. |
| 6 | Leader, Member dan pihak berwenang | Menyelesaikan tugas, pengujian, BAST, dan penutupan mengikuti D24. |

Empat status utama Project adalah Draft, Disetujui, Ditunda, dan Batal. Status pelaksanaan serta keputusan usulan revisi dicatat terpisah. [Alur Project](modules/client-request-project.md).

## Budget, RAB dan SPP

Budget menu memuat allocation resmi yang melewati workflow approval Manager dan Generator Code sesuai master/config. RAB pada Project adalah estimate kebutuhan material/jasa, satu per Project/Tahun Budget, harga boleh kosong dan tidak mengurangi alokasi atau membentuk actual. Item RAB adalah sumber data SPP dan dapat digunakan sebagian pada beberapa SPP. Admin SPP mencatat SPP yang sudah diterbitkan pada sistem eksternal (nomor/tanggal/qty aktual), bukan menganggap rencana sebagai SPP.

Sebelum membuat SPP, Admin SPP menandai Mulai Proses SPP untuk menyimpan basis dan menahan perubahan mayor RAB. Revisi mayor menyimpan before/after/reason dan SPP terdampak; Admin memeriksa proses eksternal/Purchasing dan mengonfirmasi penyelesaian dampak sebelum versi baru menjadi aktif. Manager approval isi SPP tetap mengikuti D12; handoff faktual dan tanggal dokumen aktual dipisah.

## PO/Receipt integrations

D39 memprioritaskan pencatatan mandiri. Engineering mencatat PO resmi, penerimaan parsial dan retur berdasarkan bukti, lalu menelusuri alokasi dari item PO ke item SPP dan versi item RAB. Sinkronisasi eksternal tetap Deferred/Disabled sampai izin, kontrak dan acceptance terpenuhi. Selisih dapat menahan penyelesaian material Engineering. Actual Cost mengikuti PO berwenang sesuai persetujuan dan versi. [Alur PO/Receipt](modules/procurement-po.md).

## Approval Engineering bersama

Pembahasan teknis/rekomendasi dilakukan sekali pada rapat Engineering. Catat versi, rekomendasi, keputusan Manager, isu, PIC dan tenggat. Rapat tidak menggantikan command approval formal, no-self-approval, snapshot, reason dan audit. Tidak ada paraf EA sebagai tahap OPE. Rapat tidak mengubah objek satu sama lain.

## Roles

- Administrator: membuat akun Client, menetapkan organisasi, mengelola Plant/Divisi/Departemen, numbering dan attachment policy.
- Client: kelola OPE milik sendiri; tidak punya Project access.
- Manager: memutuskan OPE, Project, Alokasi Budget resmi dan SPP sesuai izin, menetapkan Leader, memantau dan menyetujui perubahan material.
- Project Leader: PIC OPE atau Project sesuai assignment, memimpin plan/eksekusi dan progress.
- Member: bekerja pada task/receipt hanya dalam scope yang diizinkan; self-verification dilarang.
- Engineering Administration: catat SPP external dan administrasi dokumen/handoff; bukan approval EA atas OPE.
- Analyst: memantau Budget dan biaya sesuai scope, mencatat PO mandiri berbasis bukti dan mendukung tindak lanjut Procurement. Sinkronisasi eksternal tetap nonaktif.
- Fixed Asset: data/verifikasi aset bila relevan.

Project BAST tetap mengikuti D24; BAST OPE terpisah dan saat ini Engineering berwenang dapat melihat/mengunggah dokumennya. Sign/penerimaan/persetujuan dan akses Client dikesampingkan. PO/Receipt source legacy manual perlu direvisi sebelum integrasi disiapkan.
