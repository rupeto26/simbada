# Import Database SIMBADA-SEKOPER via phpMyAdmin

Gunakan file `simba_phpmyadmin.sql` untuk hosting yang tidak menyediakan terminal.

Langkah singkat:

1. Buat database baru di panel hosting atau phpMyAdmin.
2. Buka phpMyAdmin, pilih database tersebut.
3. Masuk ke tab `Import`.
4. Upload `database/production/simba_phpmyadmin.sql`.
5. Jalankan import.
6. Isi `.env` hosting dengan koneksi MariaDB database tersebut.

Akun awal:

- `admin@simba.local` / `Admin@12345`
- `pengelola@simba.local` / `Pengelola@12345`
- `umum@simba.local` / `Pengguna@12345`
- `tu@simba.local` / `Pengguna@12345`
- `verifikator@simba.local` / `Verifikator@12345`

Setelah berhasil login, segera ganti password akun admin.
