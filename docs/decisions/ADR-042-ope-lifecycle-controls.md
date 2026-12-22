# ADR-042 — Pembatalan, revisi, transparansi, dan target OPE

- Status: DITERIMA SEBAGAI ACUAN DESAIN
- Tanggal: 17 Desember 2026
- Keputusan bisnis: D42 pada [register aktif](../DECISIONS.md).
- Scope: OPE saja. OPE tetap independen dari Project; tidak menambah konversi, Budget, PO/Receipt atau akses Client ke modul Engineering lain.

## Konteks

Kebijakan D33 menetapkan status approval OPE, tetapi belum menetapkan hak pembatalan Client, pembatalan pekerjaan sesudah approval, revisi pasca-approval, batas histori yang terlihat Client, progres Client, kewajiban lampiran per jenis, dan pengingat target. Source OPE aktif belum menerapkan sebagian besar lifecycle tambahan tersebut.

## Keputusan

1. Client hanya membatalkan record berstatus `draft` atau `rejected`. Pada `submitted`, `resubmitted`, atau `under_review`, Client meminta Manager mengembalikan pengajuan; Manager tetap yang melakukan return beralasan. Return mengarah ke `revision_required`, bukan pembatalan.
2. Setelah approval/delegasi, Project Leader yang ditugaskan mengajukan pembatalan dengan alasan. Engineering Manager memutuskan. Pembatalan resmi memberi tahu Client beserta alasan final. Setiap permintaan/keputusan dicatat dan mempertahankan versi/history. Permintaan yang belum diputuskan tidak otomatis menutup pekerjaan.
3. Project Leader mengevaluasi OPE yang tidak dapat selesai sampai akhir tahun. Tidak ada job yang membatalkan otomatis. Leader dapat mempertahankan OPE sebagai carry over atau mengajukan pembatalan. Carry over mempertahankan record OPE yang sama; tidak membuat OPE/Project pengganti. Perubahan target yang disetujui tetap memakai revisi.
4. Setelah approval/delegasi, Project Leader saja yang mengajukan revisi berversi untuk kebutuhan, lingkup, target tanggal, atau spesifikasi. Manager Engineering dan Client harus menyetujui; versi lama tetap aktif hingga semua persetujuan lengkap, lalu versi baru berlaku atomik. Snapshot, actor, alasan, waktu dan keputusan disimpan.
5. Client hanya melihat perubahan status, alasan resmi return/reject, dan keputusan resmi terkait OPE miliknya. Catatan review/internal Engineering dibatasi sesuai permission internal. Progress Client berisi status, pembaruan ringkas, milestone, dan persentase agregat; tugas/aktivitas dan komentar internal tidak disertakan.
6. Lampiran pengajuan opsional secara umum; Admin dapat mengatur kewajiban kategori lampiran menurut jenis OPE. Server memvalidasi persyaratan sebelum Client dapat submit. Validasi file privat/isi, ukuran, retention, versi dan audit yang sudah berlaku tetap dipertahankan.
7. SLA prioritas belum ditetapkan. Tanggal kebutuhan berasal dari Client; target penyelesaian Engineering ditampilkan terpisah. Target terlewati memicu peringatan internal, tanpa mengarang target/SLA otomatis. Desain boleh menyiapkan konfigurasi SLA mendatang tanpa mengaktifkannya.

## Klarifikasi pengguna · 18 Desember 2026

- Revisi disetujui Manager Engineering terlebih dahulu, kemudian Client; baru berlaku setelah keduanya menyetujui.
- Admin dapat membuat dan mengubah jenis OPE serta kategori lampiran wajib per jenis. Pengaturan ini terpisah dari batas MIME/ukuran global.
- Target Engineering awal ditetapkan Project Leader yang ditugaskan. Perubahan berikutnya memerlukan revisi yang disetujui Manager dan Client.

Keputusan ini berlaku sebagai acuan implementasi; status migrasi dan penerimaan tetap dicatat terpisah.

## Konsekuensi implementasi

Perubahan memerlukan transisi API/action terpisah, audit dan notifikasi idempoten, scope data Client yang ketat, UI per peran, tes authorization/konkurensi/history, serta update kontrak API. Status Implemented mengikuti bukti source dan verifikasi terarah. Status Completed mengikuti acceptance D41.

Source `2026.12.19-ope-lifecycle1` melengkapi alur Manager sebagai PIC, status permintaan pengembalian, notifikasi alih tugas tanpa perluasan scope, serta peringatan target internal. [Bukti dan batas verifikasi](../sessions/20261218T174319Z-d16e8428.md).
