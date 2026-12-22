# Serah terima workspace Engiboard

Diperbarui UTC: 2026-12-22T15:49:04+00:00

- Sesi: `20261222T154729Z-0fcbc098`
- Pemilik (alias): codex-github
- Status: closed_snapshot_pending
- Tugas: Persiapan repositori GitHub dan panduan impor
- Penulis aktif: Tidak ada; sesi berikutnya boleh mulai.
- Snapshot asli: pending (akses/link privat diperiksa melalui skrip; bukan sinkronisasi sesi GPT).
- Checkpoint ringkasan: tersimpan

## Konteks terkurasi

# Menghubungkan Engiboard ke GitHub

Buka `/www/wwwroot/project-management` sebagai pengguna Unix yang mengelola workspace. Buat repositori **Private** di GitHub. Untuk repositori baru, biarkan kosong saat membuatnya. [Panduan impor GitHub](https://docs.github.com/en/migrations/importing-source-code/using-the-command-line-to-import-source-code/adding-locally-hosted-code-to-github)

## 1. Siapkan akses GitHub

Salin URL SSH dari repositori. Formatnya `git@github.com:PEMILIK/NAMA-REPO.git`. Jika akses SSH belum disiapkan, tambahkan kunci publik pengguna server di **GitHub → Settings → SSH and GPG keys**. Verifikasi fingerprint resmi GitHub saat SSH memintanya. Pesan sukses menyebut akun yang dikenali. [Pengujian SSH GitHub](https://docs.github.com/en/authentication/connecting-to-github-with-ssh/testing-your-ssh-connection)

```bash
ssh -T git@github.com
```

## 2. Tinjau dan buat commit pertama

```bash
cd /www/wwwroot/project-management
git init -b main
git config --local user.name "NAMA ANDA"
git config --local user.email "EMAIL COMMIT ANDA"
git add --dry-run .
```

Periksa bahwa `.env`, `.env.testing`, isi penyimpanan privat, dump database, konfigurasi server lokal, hasil build, dan dependensi dikecualikan. `.env.example` dan lockfile tetap ikut. Setelah meninjau daftar dry run, siapkan dan periksa isi commit.

```bash
git add .
git diff --cached --name-only
git diff --cached --stat
git diff --cached --check
git commit -m "Import source Engiboard"
```

Gunakan `git diff --cached -- PATH` untuk meninjau isi file tertentu. Perintah `git diff --cached --check` memeriksa whitespace dan penanda konflik. Pada simulasi impor awal, perintah melaporkan baris kosong di akhir beberapa dokumen lama dan spasi pada patch historis. Tinjau hasilnya sebelum commit. Untuk checksum source lokal, jalankan `sha256sum --quiet -c SOURCE_MANIFEST.sha256`.

## 3. Hubungkan dan push

Ganti URL contoh dengan URL repositori Anda.

```bash
git remote add origin git@github.com:PEMILIK/NAMA-REPO.git
git remote get-url origin
git ls-remote --heads origin
```

Jika pemeriksaan remote berhasil dan tidak mengembalikan cabang, jalankan:

```bash
git push -u origin main
git status --short --branch
```

Jika remote sudah berisi commit, clone remote ke direktori terpisah, buat branch impor dari branch tujuan, lalu salin source yang sudah ditinjau. Gunakan daftar file dari commit lokal sebagai acuan. Commit dan push branch impor, lalu ajukan pull request. Cara ini menjaga riwayat yang sudah ada di remote. [Panduan impor GitHub](https://docs.github.com/en/migrations/importing-source-code/using-the-command-line-to-import-source-code/adding-locally-hosted-code-to-github)

Setelah push, cocokkan commit GitHub dengan `git rev-parse HEAD` dan periksa **Actions**. Workflow yang sudah tersedia berjalan pada push ke `main` atau pull request. Siapkan konfigurasi dan dependensi sesuai README sebelum menjalankan clone baru. [README Engiboard](../README.md)

Baca juga [progres](DEVELOPMENT_PROGRESS.md), [keputusan](DECISIONS.md), [roadmap](ROADMAP_CHECKLIST.md) dan [panduan pergantian akun](WORKSPACE_COLLABORATION.md).
