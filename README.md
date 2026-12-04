# SIMBADA-SKP

SIMBADA-SKP adalah aplikasi web manajemen persediaan barang untuk mencatat stok per lokasi, transaksi barang masuk dan keluar, stock opname, permintaan barang, serta pelaporan. Aplikasi dibangun dengan Laravel 13 dan menyediakan alur persetujuan serta verifikasi dokumen berbasis QR.

> **Pembuat:** aplikasi ini dikembangkan oleh **Muchammad Richo**. Repositori ini adalah salinan dari repositori asli di GitLab dan ditampilkan di sini sebagai bagian dari portofolio tim.

## Fitur Utama

- Dashboard ringkasan persediaan dan notifikasi stok minimum.
- Data master barang, kategori, lokasi, dan satuan.
- Stok barang per lokasi dan konversi satuan pembelian.
- Transaksi barang masuk/keluar dengan alur persetujuan, pembatalan, dan koreksi.
- Stock opname beserta penyesuaian stok.
- Permintaan barang dan proses peninjauan oleh petugas.
- Dokumen transaksi dan opname dengan nomor, tanda tangan digital, serta QR verifikasi.
- Pemindaian dan halaman verifikasi dokumen.
- Impor, pratinjau, dan ekspor data CSV.
- Laporan stok, transaksi, tren, opname, permintaan, barang terlaris, pengguna aktif, dan stok minimum dalam format Excel/PDF.
- Audit log aktivitas serta pengelolaan pengguna.
- Progressive Web App (PWA) untuk akses yang lebih nyaman dari perangkat seluler.

## Hak Akses

| Peran | Akses utama |
| --- | --- |
| `admin` | Seluruh data master, pengguna, persetujuan transaksi, laporan, audit log, dan impor/ekspor. |
| `pengelola` | Operasional persediaan, stock opname, peninjauan permintaan, dan sebagian besar laporan. |
| `verifikator` | Pemindaian/verifikasi dokumen dan bukti stock opname. |
| `pengguna` | Katalog dan stok, pencatatan transaksi yang diizinkan, serta pengajuan permintaan barang. |

## Teknologi

- PHP 8.3+
- Laravel 13
- SQLite untuk pengembangan; MariaDB/MySQL direkomendasikan untuk production
- Tailwind CSS 4 dan Vite 8
- PHPUnit 12

## Persyaratan

Pastikan perangkat memiliki:

- PHP 8.3 atau lebih baru beserta ekstensi yang dibutuhkan Laravel, `pdo_sqlite` (untuk SQLite), dan `zip` (untuk ekspor Excel).
- Composer.
- Node.js dan npm.

## Instalasi Lokal

### Cara cepat

Clone repository, masuk ke direktori proyek, lalu jalankan:

```bash
composer setup
composer dev
```

`composer setup` memasang dependency PHP dan JavaScript, membuat `.env`, menghasilkan application key, menjalankan migration, dan membangun aset front-end. Aplikasi kemudian tersedia pada alamat yang ditampilkan oleh `php artisan serve` (umumnya `http://127.0.0.1:8000`).

### Cara manual

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
npm run build
```

Pada Windows PowerShell, ganti perintah penyalinan environment dengan:

```powershell
Copy-Item .env.example .env
```

Jalankan aplikasi dengan:

```bash
composer dev
```

Perintah tersebut menjalankan web server Laravel, queue listener, log viewer, dan Vite secara bersamaan. Untuk menjalankan komponen secara terpisah, gunakan `php artisan serve` dan `npm run dev` pada terminal berbeda.

## Data Demo (Opsional)

Isi database dengan data contoh menggunakan:

```bash
php artisan db:seed
```

Seeder menyediakan akun berikut:

| Peran | Email | Password |
| --- | --- | --- |
| Admin | `admin@simba.local` | `Admin@12345` |
| Pengelola | `pengelola@simba.local` | `Pengelola@12345` |
| Pengguna | `umum@simba.local` | `Pengguna@12345` |
| Pengguna | `tu@simba.local` | `Pengguna@12345` |

Seeder juga membuat satu akun berstatus menunggu persetujuan (`pending@simba.local`) beserta contoh data barang dan transaksi. Kredensial tersebut hanya untuk pengembangan. Jangan menjalankan seeder demo pada production kecuali memang diperlukan, dan segera ganti seluruh password bawaan.

Untuk mengulang database lokal dari awal beserta data demo:

```bash
php artisan migrate:fresh --seed
```

> Perintah ini menghapus seluruh data pada database yang sedang terhubung.

## Konfigurasi Penting

Konfigurasi utama berada di `.env`. Nilai yang perlu diperiksa antara lain:

```env
APP_NAME="SIMBADA-SKP"
APP_URL=http://localhost
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=sqlite
QUEUE_CONNECTION=database
SESSION_DRIVER=database
CACHE_STORE=database
```

- `DOCUMENT_SIGNING_KEY` bersifat opsional. Jika kosong, aplikasi menggunakan `APP_KEY` untuk penandatanganan dokumen.
- Untuk production dengan HTTPS, atur `APP_FORCE_HTTPS=true`.
- Jika memakai SQLite secara manual, pastikan file `database/database.sqlite` tersedia.
- Jalankan `php artisan storage:link` agar gambar barang pada disk public dapat diakses browser.

Contoh konfigurasi MariaDB tersedia di `.env.production.example` dan panduan deployment lengkap tersedia di [DEPLOYMENT.md](DEPLOYMENT.md). Panduan khusus hosting MariaDB dapat dilihat di [docs/MARIADB_HOSTING.md](docs/MARIADB_HOSTING.md).

## Perintah Pengembangan

| Perintah | Kegunaan |
| --- | --- |
| `composer dev` | Menjalankan server, queue, log viewer, dan Vite. |
| `npm run dev` | Menjalankan Vite dengan hot reload. |
| `npm run build` | Membuat aset front-end untuk production. |
| `composer test` | Membersihkan cache konfigurasi dan menjalankan seluruh test. |
| `vendor/bin/pint` | Memformat kode PHP sesuai standar Laravel. |
| `php artisan migrate` | Menjalankan migration yang belum diterapkan. |
| `composer run production:cache` | Membuat cache konfigurasi, route, view, dan event untuk production. |
| `composer run production:clear` | Membersihkan cache optimasi Laravel. |

## Menjalankan Test

```bash
composer test
```

Test menggunakan SQLite in-memory serta konfigurasi cache, session, mail, dan queue khusus pengujian yang didefinisikan dalam `phpunit.xml`.

## Struktur Proyek

```text
app/                    Model, controller, middleware, dan logika aplikasi
database/               Migration, factory, seeder, dan skrip database production
docs/                   Dokumentasi tambahan
public/                 Entry point dan aset publik
resources/css/          Entry point CSS
resources/js/           Entry point JavaScript
resources/views/        Blade view yang dikelompokkan berdasarkan fitur
routes/web.php          Route aplikasi web
tests/                  Unit test dan feature test
```

## Deployment

Untuk production, arahkan document root web server ke folder `public/`, gunakan `APP_ENV=production` dan `APP_DEBUG=false`, lalu ikuti langkah instalasi, migration, permission, HTTPS, dan cache pada [DEPLOYMENT.md](DEPLOYMENT.md).

### VPS dengan Docker

Repository menyediakan image multi-stage dan Docker Compose untuk menjalankan Nginx, PHP-FPM, queue worker, serta MariaDB. Siapkan konfigurasi dari template lalu validasi Compose:

```bash
cp .env.docker.example .env.docker
docker compose --env-file .env.docker config
```

Jangan gunakan password contoh pada production. Alur build, migrasi database hosting lama, reverse proxy HTTPS, update, dan backup dijelaskan dalam [docs/VPS_DOCKER.md](docs/VPS_DOCKER.md).

Jangan commit file `.env`, kredensial, log, database lokal, atau data sensitif lainnya ke repository.

## Kredit

Seluruh kode aplikasi ini ditulis oleh **Muchammad Richo**. Riwayat commit lengkapnya tersimpan di repositori ini.
