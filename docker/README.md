# Docker — Staging API (Laravel 5.7 / PHP 7.4)

Aplikasi dibungkus tanpa mengubah kode maupun versi framework.

| Komponen | Versi | Catatan |
|---|---|---|
| PHP | 7.4.33 | `php:7.4-apache-bullseye` — versi terakhir PHP 7.4 yang masih punya paket Debian |
| Laravel | 5.7.29 | dari `composer.lock`, tidak di-upgrade |
| Composer | 2.2 LTS | kompatibel dengan `composer.lock` lama |
| Web server | Apache 2.4 + mod_rewrite | `DocumentRoot` = `public/` |
| Driver DB | `msodbcsql17` + `sqlsrv`/`pdo_sqlsrv` 5.10.1 | versi terakhir yang mendukung PHP 7.4 |
| MySQL | `pdo_mysql` | built-in |

## Kenapa base image bullseye

PHP 7.4 EOL dan tidak lagi dibuild untuk Debian bookworm/trixie. `bullseye` juga sudah
pindah ke `archive.debian.org`, jadi `Dockerfile` mengarahkan ulang apt ke arsip tersebut.
Jangan ganti base image tanpa menguji ulang ekstensi `sqlsrv`.

## Build & jalankan

```bash
docker compose build
docker compose up -d
docker compose logs -f
```

Akses: `http://<server>:8080` (ubah dengan `APP_PORT`, mis. `APP_PORT=80 docker compose up -d`).

Konfigurasi diambil dari `.env` lewat `env_file`, jadi isinya tidak perlu diubah.
`.env` tidak masuk image (lihat `.dockerignore`).

## Yang ditangani container

- `public/storage` dibuat ulang sebagai symlink relatif ke `storage/app/public`
  (repo berisi symlink absolut ke `/home/web-api/...` yang tidak ada di container).
- `storage/` dan `bootstrap/cache/` di-`chown` ke `www-data` setiap start.
- `storage/app`, `storage/logs`, `storage/framework` memakai named volume agar
  log/cache/upload tetap ada saat container di-recreate.
- `php artisan view:clear` dijalankan tiap start agar cache blade lama tidak nyangkut.
- `docker logs` menampilkan Apache + error PHP (PHP `error_log` ke stderr).

## Variabel yang perlu diperiksa di server baru

`.env` sekarang berisi host internal, jadi wajib disesuaikan:

- `DB_HOST` — IP SQL Server saat ini `139.99.125.57:7977`. Pastikan server baru
  diizinkan (firewall/whitelist) menjangkau port itu, atau arahkan ke hostname internal.
- `DB_HOST_SECOND` — masih `localhost`. Di dalam container `localhost` adalah container
  itu sendiri, sehingga koneksi `mysql` akan gagal bila `DB_HOST_SECOND` tidak diubah
  ke host DB yang sebenarnya.
- `APP_URL` — tambahkan skema, mis. `https://staging-api.ranlegends.com` (Laravel 5.7
  butuh skema untuk generate URL).
- `APP_KEY` — sudah terisi; jangan diganti kecuali ingin invalidasi data terenkripsi.

## Cache config (opsional)

Default `APP_CONFIG_CACHE=false` supaya perubahan `.env` langsung terpakai.
Aktifkan untuk produksi:

```yaml
environment:
  APP_CONFIG_CACHE: "true"
```

## Tanpa compose

```bash
docker build -t ran-another-api:staging .
docker run -d --name ran-another-api \
  --env-file .env -p 8080:80 \
  -v ran-storage:/var/www/html/storage/app \
  -v ran-logs:/var/www/html/storage/logs \
  -v ran-framework:/var/www/html/storage/framework \
  ran-another-api:staging
```

## Catatan keamanan

- `APP_DEBUG=false` dipertahankan. Jangan set `true` di server publik.
- `allow_url_fopen`/ekstensi tidak ditambah melebihi kebutuhan aplikasi.
- `.env` di repo berisi kredensial DB staging. Sebaiknya dirotasi dan disimpan di
  secret manager, bukan di git.
