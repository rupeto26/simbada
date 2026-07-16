# Konfigurasi MariaDB/phpMyAdmin

File ini adalah panduan cepat saat aplikasi dipasang di hosting yang menyediakan phpMyAdmin.

## Isi `.env` Hosting

```env
DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
```

Jika hosting memberi nama host khusus, ganti `DB_HOST=localhost` dengan host dari panel hosting.

## Langkah di phpMyAdmin

1. Buat database baru, misalnya `simba_inventory`.
2. Pastikan user database punya akses ke database tersebut.
3. Jangan membuat tabel secara manual.
4. Jalankan migration Laravel:

```bash
php artisan migrate --force
```

## Catatan

Laravel akan membuat tabel aplikasi secara otomatis. phpMyAdmin dipakai untuk membuat database, melihat data, backup, dan restore.
