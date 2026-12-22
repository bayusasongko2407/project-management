# ADR-032 · Koordinasi lintas akun dan checkpoint sesi

14 Desember 2026. Status: diterapkan atas permintaan pengguna agar beberapa akun GPT dapat melanjutkan pekerjaan pada workspace yang sama dengan snapshot percakapan dan catatan progres.

## Keputusan

Tetap satu source aktif. Gunakan penanda satu penulis aktif yang disimpan privat; transisi start/checkpoint/attach/finish/recover diserialkan dengan flock. Akun berikutnya membaca handoff/progres dan status sebelum menulis. Ini protokol kooperatif, bukan autentikasi akun GPT atau penguncian semua editor. Alias ditentukan pengguna, tidak diperoleh dari login GPT.

Checkpoint menyimpan ringkasan terkurasi, checksum source/progres/roadmap dan daftar berkas berubah. Handoff serta jurnal koordinasi terkurasi disimpan di docs. State/checkpoint lengkap dan link/ekspor snapshot asli hanya di private storage, dikecualikan dari paket/checksum source. Cache Python juga dikecualikan. Penulisan state memakai temporary file, fsync dan atomic replace. Kegagalan checkpoint mempertahankan pemilik aktif.

Snapshot asli berasal dari Share atau ekspor yang ditambahkan manusia; agen terminal tidak membuat tautan tersebut. Ringkasan lokal dilabeli bukan transkrip lengkap. Finish tanpa snapshot harus menyertakan alasan eksplisit dan dicatat closed_snapshot_pending; sesi berikutnya mengetahui kekurangan ini. Lampiran dapat ditambahkan kemudian. Kebenaran isi/akses Share tidak diverifikasi otomatis; ekspor lokal dicek integritasnya ketika handoff selesai.

Tidak ada expiry otomatis untuk pemilik aktif. Recover membutuhkan alasan dan pernyataan operator bahwa sesi/proses tulis sebelumnya sudah berhenti; riwayat dan source tidak dihapus. Script tidak dapat membuktikan semua terminal/akun remote berhenti.

## Konsekuensi

Pekerjaan dapat dilanjutkan tanpa bergantung pada ingatan chat. Namun checkpoint bukan backup source, Git history, pemulihan terminal atau sinkronisasi thread. Perubahan setelah checkpoint yang belum dicatat tidak otomatis tersimpan. Pengguna Unix berbeda memerlukan pengaturan akses administrator; jangan mengubah private storage menjadi publik.

Tidak ada perubahan aplikasi Laravel/React, role/API/DB, environment atau dependency. Tidak menambah capaian roadmap bisnis. [Panduan](../WORKSPACE_COLLABORATION.md), [prompt awal](../SESSION_START_PROMPT.md) dan [catatan progres](../DEVELOPMENT_PROGRESS.md).
