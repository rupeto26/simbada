# Deployment SIMBADA-SKP dengan Docker di VPS

Panduan ini menjalankan SIMBADA-SKP menggunakan empat service: Nginx (`web`), PHP-FPM (`app`), Laravel queue worker (`queue`), dan MariaDB (`db`). Port aplikasi hanya dibuka pada loopback VPS agar TLS dapat ditangani reverse proxy host seperti Nginx, Caddy, atau Traefik.

## 1. Persyaratan VPS

- Linux VPS dengan Docker Engine dan Docker Compose plugin.
- Domain yang sudah mengarah ke alamat IP VPS.
- Reverse proxy dan sertifikat TLS pada host.
- Minimal 2 GB RAM direkomendasikan untuk build image di VPS.

## 2. Siapkan Environment

Di direktori proyek, salin template:

```bash
cp .env.docker.example .env.docker
```

Ganti seluruh nilai contoh, terutama:

- `APP_URL` dengan URL HTTPS sebenarnya.
- `DB_PASSWORD` dan `DB_ROOT_PASSWORD` dengan password kuat yang berbeda.
- `MAIL_*` jika aplikasi akan mengirim email melalui SMTP.
- `APP_PORT` jika port `8080` sudah digunakan.

Untuk instalasi baru, buat application key tanpa menyimpan container sementara:

```bash
docker compose --env-file .env.docker run --rm --no-deps app php artisan key:generate --show
```

Salin hasilnya ke `APP_KEY` dalam `.env.docker`. Jangan commit file `.env.docker`.

Jika memigrasikan instalasi yang sudah berjalan, jangan membuat key baru. Salin `APP_KEY` dan `DOCUMENT_SIGNING_KEY` dari environment hosting lama agar data terenkripsi serta tanda tangan/QR dokumen yang sudah terbit tetap valid.

## 3. Build dan Jalankan

```bash
docker compose --env-file .env.docker build
docker compose --env-file .env.docker up -d db
docker compose --env-file .env.docker run --rm app php artisan migrate --force
docker compose --env-file .env.docker up -d
```

Seeder demo tidak dijalankan otomatis. Jika benar-benar dibutuhkan pada instalasi baru:

```bash
docker compose --env-file .env.docker run --rm app php artisan db:seed --force
```

Segera ganti password akun demo setelah login pertama.

## 4. Reverse Proxy dan HTTPS

Secara default, container web tersedia hanya pada `127.0.0.1:8080`. Contoh blok reverse proxy Nginx pada host:

```nginx
server {
    listen 443 ssl http2;
    server_name inventaris.example.com;

    # Tambahkan konfigurasi sertifikat dari Certbot atau penyedia TLS Anda.

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto https;
    }
}
```

Pastikan port database tidak dipublikasikan ke internet. File Compose bawaan tidak membuka port MariaDB.

## 5. Migrasi Data dari Hosting Lama

Aktifkan maintenance mode pada hosting lama sebelum dump final agar tidak ada transaksi baru selama perpindahan:

```bash
php artisan down
```

Ekspor database lama dari phpMyAdmin atau `mysqldump`, lalu salin dump ke VPS. Import ke container database tanpa menaruh dump di dalam image:

```bash
docker compose --env-file .env.docker exec -T db sh -c \
  'mariadb -u root -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' < backup.sql
```

Setelah import, jalankan migration terbaru:

```bash
docker compose --env-file .env.docker run --rm app php artisan migrate --force
```

Salin juga isi `storage/app/public` dari hosting lama ke volume `app-storage`. Cara yang aman adalah membuat arsip direktori tersebut, menyalinnya ke VPS, lalu mengekstraknya melalui container sementara yang memasang volume aplikasi.

Sebelum mengalihkan DNS, periksa login, jumlah barang, stok, transaksi, gambar, laporan, dan verifikasi QR. Simpan hosting lama dalam mode read-only sampai hasil migrasi divalidasi.

## 6. Update Aplikasi

Setelah menarik versi source terbaru:

```bash
docker compose --env-file .env.docker build
docker compose --env-file .env.docker run --rm app php artisan migrate --force
docker compose --env-file .env.docker up -d --remove-orphans
```

Periksa kondisi service dan log:

```bash
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker logs --tail=100 app queue web db
```

## 7. Backup

Contoh backup database dari VPS:

```bash
docker compose --env-file .env.docker exec -T db sh -c \
  'mariadb-dump -u root -p"$MARIADB_ROOT_PASSWORD" --single-transaction "$MARIADB_DATABASE"' > backup.sql
```

Backup terjadwal setidaknya harus mencakup:

- Dump MariaDB.
- Volume `app-storage` yang berisi unggahan pengguna.
- File `.env.docker`, disimpan terenkripsi dan terpisah dari source code.

Uji proses restore secara berkala. Backup yang belum pernah diuji belum dapat dianggap dapat dipulihkan.

## 8. Perintah Operasional

```bash
# Menjalankan perintah Artisan
docker compose --env-file .env.docker exec app php artisan about

# Membersihkan dan membuat ulang cache production
docker compose --env-file .env.docker exec app php artisan optimize:clear
docker compose --env-file .env.docker exec app php artisan optimize

# Restart worker setelah perubahan kode atau konfigurasi
docker compose --env-file .env.docker exec app php artisan queue:restart

# Menghentikan service tanpa menghapus data
docker compose --env-file .env.docker down
```

Jangan menjalankan `docker compose down -v` pada production karena opsi `-v` menghapus volume database dan unggahan aplikasi.
