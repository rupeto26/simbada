# Panduan Deploy SIMBADA-SKP ke Hosting

Panduan ini menyiapkan aplikasi untuk domain dan hosting production.

> Untuk deployment ke VPS menggunakan Docker, gunakan [docs/VPS_DOCKER.md](docs/VPS_DOCKER.md). Dokumen ini tetap ditujukan untuk shared hosting/cPanel tanpa container.

## 1. Kebutuhan Hosting

- PHP 8.3 atau lebih baru.
- Composer tersedia di hosting, atau dependency `vendor/` diunggah dari lokal.
- Database MariaDB/MySQL dari panel hosting atau phpMyAdmin direkomendasikan untuk production.
- Document root domain diarahkan ke folder `public/`.
- Folder `storage/` dan `bootstrap/cache/` harus writable.

## 2. Upload File

Upload isi folder aplikasi ke hosting, lalu pastikan domain mengarah ke:

```text
inventory-laravel/public
```

Jika panel hosting tidak mengizinkan document root ke folder `public/`, gunakan fitur terminal/file manager hosting untuk menaruh project di luar public web root dan arahkan domain ke folder `public`. Ini lebih aman karena file `.env`, `database/`, dan source code tidak terekspos.

## 3. Konfigurasi Environment

Salin file `.env.production.example` menjadi `.env`, lalu ubah:

- `APP_URL` menjadi domain Anda, contoh `https://inventory.domainanda.com`.
- `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai database MariaDB/MySQL hosting.
- `DB_HOST` biasanya `localhost`, tetapi beberapa hosting memakai host khusus seperti `mysql.domainanda.com`.
- `APP_DEBUG=false` wajib untuk production.
- `APP_FORCE_HTTPS=true` jika domain sudah memakai SSL.

Generate key aplikasi:

```bash
php artisan key:generate --force
```

## 4. Install dan Migrasi

Jalankan perintah berikut dari folder project:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
```

Jika ingin memakai akun awal dari seeder, jalankan sekali:

```bash
php artisan db:seed --force
```

Setelah login pertama, ganti password akun admin.

## 4.1 Setup Database di phpMyAdmin

Buat database baru dari panel hosting atau phpMyAdmin, misalnya `simba_inventory`. Setelah itu buat user database dan beri hak akses penuh ke database tersebut.

Isi `.env` production seperti contoh berikut:

```env
DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=simba_inventory
DB_USERNAME=user_database
DB_PASSWORD=password_database
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
```

Anda tidak perlu membuat tabel manual di phpMyAdmin. Tabel akan dibuat otomatis oleh migration Laravel lewat:

```bash
php artisan migrate --force
```

## 5. Optimasi Production

Aktifkan cache Laravel:

```bash
composer run production:cache
```

Jika ada perubahan `.env`, route, config, atau view, clear cache dulu lalu cache ulang:

```bash
composer run production:clear
composer run production:cache
```

## 6. Catatan Database

SQLite masih bisa dipakai untuk hosting kecil, tetapi MariaDB/MySQL lebih cocok untuk production karena lebih stabil saat banyak user dan mudah dikelola lewat phpMyAdmin. Jika tetap memakai SQLite, simpan file database di folder `database/database.sqlite`, pastikan writable, dan jangan pernah menaruh file database di folder `public/`.

## 7. Checklist Go-Live

- Domain sudah memakai HTTPS/SSL.
- Document root mengarah ke `public/`.
- `.env` tidak bisa diakses dari browser.
- `APP_ENV=production`.
- `APP_DEBUG=false`.
- `php artisan migrate --force` sudah berhasil.
- `composer run production:cache` berhasil.
- Akun admin default sudah diganti passwordnya.
- Backup database disiapkan dari panel hosting.
