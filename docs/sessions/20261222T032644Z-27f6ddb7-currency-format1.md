# Format tampilan mata uang

Sesi `20261222T032644Z-27f6ddb7` · Rilis `2026.12.22-currency-format1`

- Administrator dapat memilih jumlah desimal otomatis atau 0–6, pemisah desimal titik/koma, dan pemisah ribuan titik/koma/spasi/tanpa pemisah. Tabel master memberi contoh per mata uang. Server menolak tanda desimal dan ribuan yang sama.
- Format tersimpan pada master berversi. Klien API lama dapat mengirim entri tanpa pengaturan baru dan konfigurasi sebelumnya dipertahankan. Nominal, kurs, data ekspor dan kalkulasi memakai presisi tersimpan. Pembulatan khusus tampilan memakai aritmetika bilangan bulat.
- Tidak ada migrasi atau pengubahan konfigurasi mata uang trial.
- Dua tes API MariaDB privat lulus (60 assertion), termasuk proteksi format dan histori PO. Browser terisolasi memverifikasi simpan dan muat ulang master, serta penggunaan format IDR pada plafon Budget. Build aktif, TypeScript, lint, 89 SSR/helper, Pint dan kontrak 260 operasi lulus. Origin trial menyajikan rilis baru dan aset HTTP 200.
