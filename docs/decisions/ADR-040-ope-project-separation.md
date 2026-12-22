> **Status:** Keputusan dalam ADR ini adalah rekaman desain historis. Bila berbeda, D31–D41 dan [ADR-041](ADR-041-final-engineering-scope-and-roadmap.md) yang berlaku, pemetaan Sepanjang↔SJA-I yang telah dikonfirmasi pengguna dan ruang lingkup BAST OPE terbaru.

# ADR-040 · Pemisahan OPE dan Project Engineering

15 Desember 2026. Status: keputusan pengguna D31/D32; belum diterapkan pada source.

## Konteks

Source handover1 memiliki Client Request yang disetujui Manager, diperiksa EA, lalu dapat didaftarkan menjadi Project. Pengguna menetapkan kebutuhan baru: Client tetap mempunyai akun untuk mengajukan Order Permintaan Engineering (OPE), sedangkan Project Management hanya untuk tim internal Engineering dan semua Project dimiliki Departemen Engineering.

## Keputusan

1. OPE adalah record/workflow tersendiri, bukan nama baru bagi Project atau Client Request lama. OPE tidak otomatis membuat Project dan tidak memakai kode, WBS atau tab Project. Relasi eksplisit OPE–Project belum ditentukan.
2. Client mengelola OPE miliknya. Form memuat judul, latar belakang, kondisi saat ini, kondisi yang diharapkan, lokasi, tanggal kebutuhan, prioritas dan lampiran. Ruang Lingkup dihapus. Nomor sementara dibuat sebelum persetujuan; tanggal pengajuan read-only pada edit.
3. Profil Client memakai organisasi berjenjang Plant → Divisi → Departemen. Administrator mengelola master. OPE menyimpan snapshot organisasi saat pengajuan. Seed Plant dan kombinasi OPS/ENG dibatasi pada data yang diberikan; default Project internal Sepanjang merupakan organisasi berbeda dan metadata Plant-nya belum lengkap.
4. Alur OPE satu jalur: Client mengajukan kepada Engineering Manager; Manager meninjau dan mendelegasikan kepada Project Leader. Tidak ada tahap approval EA. Detail status, return/reject dan nomor final perlu ditetapkan saat desain implementasi. Pendelegasian menugaskan pekerjaan OPE, bukan membuat Project.
5. Project dibuat dan dikelola terpisah oleh Engineering, dengan UI/header dan enam tab yang dicatat di D32 serta modul Project. Client tidak memiliki akses Project. Bila pekerjaan OPE memerlukan Project, keterkaitan harus melalui keputusan dan tindakan eksplisit yang belum dirancang.
6. Sumber rencana dalam Project memakai satu form/konteks terpadu untuk WBS, tugas dan milestone sesuai D26; rincian record tetap terpisah. Budget, RAB, SPP dan PO mengikuti aturan tab Project D32 dan workflow finansial aktif.

## Konsekuensi

Dokumentasi OPE, Project, permission, alur persetujuan, acceptance dan manual harus dipisahkan. Source saat ini belum memiliki OPE; permission Client Request/Project/UAT/BAST lama tidak boleh dianggap izin untuk OPE atau Project baru. Perlu implementasi model/migrasi, API/resource, policy/scope, UI/nav, lampiran privat, audit, notifikasi, kontrak dan acceptance. Data Request lama tidak boleh dihapus atau dikonversi tanpa pemetaan yang disetujui.

## Rujukan

[D31/D32](../DECISIONS.md) · [Modul OPE](../modules/ope.md) · [Modul Project](../modules/client-request-project.md) · [ADR-039](ADR-039-engineering-project-ownership.md).
