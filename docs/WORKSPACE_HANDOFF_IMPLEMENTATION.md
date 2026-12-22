# Laporan koordinasi lintas akun

14 Desember 2026. Permintaan: seluruh akun melanjutkan dari satu workspace dengan snapshot percakapan dan catatan progres. Implementasi tidak membagikan sesi GPT aktif; konteks diteruskan melalui file lokal dan lampiran snapshot manual.

## Selesai

- [x] Aturan start/status/checkpoint/finish di AGENTS.md dan panduan satu penulis aktif.
- [x] Penolakan start kedua secara atomik, termasuk dua proses sungguhan; tidak ada expiry otomatis.
- [x] Catatan konteks terkurasi dan prompt yang dapat disalin ke akun berikutnya.
- [x] Checkpoint privat berisi ringkasan, hash source/progres/roadmap serta daftar berkas berubah, tanpa membaca .env atau data aplikasi.
- [x] Handoff/jurnal terkurasi dan manifest diperbarui oleh tool.
- [x] Lampiran snapshot Share/ekspor disimpan privat; akses/isi tidak diklaim sudah diverifikasi.
- [x] Finish ditolak tanpa snapshot atau alasan eksplisit; pending tetap terlihat, dapat dilengkapi setelah sesi ditutup.
- [x] Recover dengan alasan/pernyataan proses lama berhenti; tidak menghapus source atau data.
- [x] Kegagalan checkpoint mempertahankan pemilik; ekspor berubah dan path/URL tidak valid ditolak.
- [x] Private state/transkrip dan cache Python dikecualikan dari manifest; quality gate menyertakan tes helper.
- [ ] Snapshot asli percakapan ini melalui Share/ekspor belum dilampirkan. Membutuhkan tindakan pengguna pada UI/platform yang mendukung. Ringkasan lokal bukan transkrip penuh.

## Berkas

[Helper](../scripts/workspace-session.py), [tes](../tests/Scripts/test_workspace_session.py), [panduan](WORKSPACE_COLLABORATION.md), [prompt akun berikutnya](SESSION_START_PROMPT.md), [catatan konteks](SESSION_NOTES.md), [handoff](SESSION_HANDOFF.md), [jurnal](sessions/LOG.md), [ADR-032](decisions/ADR-032-shared-workspace-handoff.md), [AGENTS](../AGENTS.md), README, verify.sh, manifest updater, gitignore, changelog, progres, scope, checklist dan register arsitektur diperbarui.

## Validasi aktual

- Tes helper: **15 tes PASS** pada fixture temporary filesystem; termasuk dua proses start bersamaan, checkpoint/hash, pembatasan input/path, data privat, snapshot pending/manual export, ekspor rusak, recovery dan kegagalan checkpoint.
- Smoke aktual pada workspace: start dan checkpoint sesi koordinasi berhasil; ID/checkpoint tersedia di handoff. Sesi diselesaikan dengan status snapshot pending secara eksplisit agar akun berikutnya dapat mulai.
- Sintaks verify.sh diperiksa. SOURCE_MANIFEST diregenerasi dan diperiksa; link/ekspor privat serta __pycache__/.pyc tidak dimasukkan.
- Tidak menjalankan ulang Laravel/MariaDB atau frontend build karena aplikasi/API/UI tidak berubah. Bukti aplikasi rab1 tetap **148 tes/2.337 assertion**, bukan digabung menjadi angka tes baru pada perubahan workflow ini.
- Tidak menjalankan verify.sh lengkap atau menginstal dependency. Tidak ada migrasi/reset/koneksi database, perubahan .env/lockfile, source checkout baru atau perubahan izin private storage existing.

## Batas dan cara pakai

Semua akun harus mengikuti protokol; tool tidak dapat melarang editor yang mengabaikannya. Kedua akun perlu akses filesystem yang sesuai. Snapshot asli tidak dibuat otomatis dan kondisi akses Share tetap dicek manual. Riwayat percakapan/terminal yang belum dicatat tidak dijamin tersimpan.

Mulai dengan `python3 scripts/workspace-session.py status`, baca handoff, lalu start dengan alias akun. Gunakan [prompt siap salin](SESSION_START_PROMPT.md). Progres bisnis tetap **23/44 (52,3%)**; pekerjaan ini hanya menyiapkan kelanjutan antar akun.
