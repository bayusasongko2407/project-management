# ADR-043 · Akses fungsional Engineering dan monitoring departemen

22 Desember 2026. D22 revisi disetujui pengguna. Project Area adalah tujuan pekerjaan, sehingga cakupan Engineering tidak dibatasi Area tersebut atau organisasi user.

- Role aktif internal dapat membaca daftar dan detail Project/OPE dengan izin baca modul masing-masing. Client hanya OPE sendiri.
- Scope operasional Manager, EA dan Analyst langsung melalui role. Fixed Asset dapat bekerja pada Project applicable sesuai izin aset serta assignment yang sah. Leader dan Member beroperasi berdasarkan penugasan.
- D44 dan kontrol pemisahan kewenangan tetap berlaku. Pengubahan Project, rencana, persetujuan, unggahan/unduhan privat, pengeluaran dan verifikasi menggunakan izin, status, dan actor guard modul. Data biaya khusus tetap mengikuti batas modul. Daftar anggota digunakan untuk kontribusi KPI dan penugasan. Histori anggota existing dipertahankan.
- Query baca daftar/detail/monitoring terpisah dari query mutasi, termasuk payload can_operate dan can_operate_team. Akun kombinasi role fungsional dan Leader/Member tetap memerlukan penugasan untuk mengajukan Budget, mencatat pengujian dan penerimaan. Nilai biaya PO dan histori nilai tetap dibatasi pada pembaca berwenang dalam scope operasional atau D44. Handoff SPP memberi notifikasi kepada Analyst berwenang tanpa persyaratan membership.
