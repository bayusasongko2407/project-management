# Satu workspace untuk beberapa akun GPT

Source tetap di `/www/wwwroot/project-management`. Akun bekerja **bergantian**, dengan satu penulis aktif. Ini koordinasi lewat berkas, bukan berbagi thread GPT, terminal aktif, login akun, atau memori model secara langsung.

## Persiapan akun

Kedua akun perlu akses ke folder server yang sama. Untuk private checkpoint, jalankan sebagai pengguna Unix aplikasi yang sama; alias `akun-a`/`akun-b` bukan identitas akun terautentikasi. Jika pengguna Unix berbeda, administrator perlu mengatur akses minimum yang sesuai; jangan membuka private storage ke publik.

Sebelum menulis source baca [AGENTS.md](../AGENTS.md), [handoff](SESSION_HANDOFF.md), [catatan terkurasi](SESSION_NOTES.md), [progres](DEVELOPMENT_PROGRESS.md), [keputusan](DECISIONS.md), [roadmap](ROADMAP_CHECKLIST.md), scope, [indeks skill aktif](../SKILL.md) serta ADR/skill modul. Baca skill teknis docs/skills/ sesuai tabel indeks dan skill domain specification/.agents/skills/ sebelum mengedit; discovery manual ini berlaku juga saat berganti akun. [Prompt awal siap salin](SESSION_START_PROMPT.md).

## Mulai

```bash
cd /www/wwwroot/project-management
python3 scripts/workspace-session.py status
python3 scripts/workspace-session.py start --owner akun-a --task "Lanjutkan modul yang tercatat pada handoff"
```

Simpan `id` hasil start sebagai ID_SESI dalam perintah berikut. Start ditolak jika masih ada sesi aktif, termasuk bila aliasnya sama. Untuk melanjutkan sesi yang sama gunakan ID aktif yang sudah ada. Jangan mulai sesi kedua atau menghapus state agar bisa menulis bersamaan.

Penanda bersifat kooperatif: skrip menolak start kedua secara atomik, tetapi tidak mengunci editor atau mencegah proses yang mengabaikan aturan mengubah source. Tidak ada expiry yang diam-diam menghapus kepemilikan.

## Checkpoint setiap selesai perubahan

Perbarui SESSION_NOTES.md dan DEVELOPMENT_PROGRESS.md: apa yang selesai, berkas/tahap aktif, tes yang benar-benar dijalankan, kendala, keputusan dan langkah berikutnya. Jangan memasukkan password, token atau transkrip mentah ke docs.

```bash
python3 scripts/workspace-session.py checkpoint --session ID_SESI --summary-file docs/SESSION_NOTES.md
```

Checkpoint menyimpan ringkasan berlabel, hash progres/roadmap, inventaris/checksum source dan daftar perubahan sejak start ke private storage. Handoff/jurnal serta SOURCE_MANIFEST diperbarui. Status tes berasal dari catatan yang ditulis agen, tidak ditebak atau dianggap PASS otomatis. Checkpoint tidak menjalankan build/tes, membaca .env, menyentuh database, melakukan Git commit atau mencadangkan seluruh source.

## Sertakan snapshot percakapan asli

Buat snapshot dari **Share** atau `/share` pada platform yang menyediakannya, tinjau akses dan isinya, lalu lampirkan tautannya:

```bash
python3 scripts/workspace-session.py attach-snapshot --session ID_SESI --url "https://chatgpt.com/share/TAUTAN_ANDA"
```

Tautan bukan contoh yang siap dipakai; ganti dengan URL Share asli. Tool menerima HTTPS chatgpt.com tanpa query/credential. Ia tidak mengakses akun GPT, memverifikasi penerima atau memastikan link masih bisa dibuka. Tautan disimpan privat dan tidak dicetak ulang dalam hasil/status publik.

Jika tersedia ekspor/manual transcript, letakkan di lokasi privat atau /tmp, lalu:

```bash
python3 scripts/workspace-session.py attach-snapshot --session ID_SESI --file /tmp/snapshot-percakapan.md
```

Ekspor .md/.txt/.json maksimal 10 MiB disalin ke direktori privat mode 0700 dengan file 0600 dan checksum. Jangan menaruh transkrip mentah di docs/source package. Kebenaran/kelengkapan ekspor diperiksa manusia. Ringkasan otomatis **tidak menggantikan snapshot asli** dan tidak dilabeli sebagai transkrip lengkap.

## Akhiri dan pindah akun

```bash
python3 scripts/workspace-session.py finish --session ID_SESI --summary-file docs/SESSION_NOTES.md
```

Finish memerlukan lampiran snapshot, atau alasan eksplisit jika platform belum menyediakannya:

```bash
python3 scripts/workspace-session.py finish --session ID_SESI --summary-file docs/SESSION_NOTES.md --snapshot-unavailable "Link Share belum dapat dibuat dari terminal; menunggu pengguna melampirkan"
```

Pilihan kedua menyimpan status **closed_snapshot_pending**, bukan berpura-pura snapshot sudah tersedia. Akun berikutnya dapat membaca ringkasan dan mulai, sambil mengetahui kekurangan tersebut. Pengguna dapat attach-snapshot ke ID lama sesudah sesi ditutup. Private checkpoint asli tetap tersimpan.

Kegagalan checkpoint tidak melepas pemilik aktif. Periksa status/perizinan/manifest dan ulangi; jangan mengasumsikan handoff selesai jika perintah gagal. Source tidak direset atau ditimpa oleh tool.

## Jika sesi terputus

Checkpoint terakhir bertahan, tetapi perubahan sejak checkpoint, proses terminal, serta konteks model yang belum dicatat tidak otomatis tersimpan. Pastikan akun lama dan seluruh pekerjaan tulisnya sudah berhenti. Kemudian:

```bash
python3 scripts/workspace-session.py recover --session ID_LAMA --reason "Sesi terputus; pekerjaan tulis lama sudah dihentikan" --previous-session-stopped
```

Recover menandai interrupted, menyimpan checkpoint dengan peringatan dan melepas penanda. Pernyataan proses lama berhenti berasal dari operator; tool tidak dapat memeriksa semua sesi GPT atau terminal remote. Jangan memakai recover saat sesi lama masih bekerja. Baca source/progres lalu mulai sesi baru; jangan menganggap tes lama otomatis berlaku pada perubahan yang terputus.

## Berkas dan batasan

- `docs/SESSION_NOTES.md`: catatan terkurasi yang diperbarui agen.
- `docs/SESSION_HANDOFF.md`: indeks kondisi terbaru, dihasilkan tool.
- `docs/sessions/LOG.md`: jurnal koordinasi tanpa link/transkrip privat.
- `storage/app/private/workspace-sessions/`: state, checkpoint JSON/ringkasan dan snapshot asli; tidak masuk manifest/source package.
- `scripts/workspace-session.py`: tanpa dependency baru; Linux/Python 3.9+, fcntl dan filesystem lokal yang mendukung lock.

Manifest merupakan pemeriksaan integritas, bukan riwayat kode atau backup. Workspace saat ini tidak memiliki repository Git aktif; tool ini tidak membuatnya otomatis. Tidak ada jaminan sinkronisasi chat, pemulihan terminal, atau pembuatan link Share otomatis.
