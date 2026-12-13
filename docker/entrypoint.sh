#!/usr/bin/env bash
set -euo pipefail

APP_DIR=/var/www/html

# Pastikan direktori runtime ada & writable (juga saat volume di-mount)
mkdir -p \
    "$APP_DIR/storage/app/public" \
    "$APP_DIR/storage/framework/cache/data" \
    "$APP_DIR/storage/framework/sessions" \
    "$APP_DIR/storage/framework/views" \
    "$APP_DIR/storage/logs" \
    "$APP_DIR/bootstrap/cache"

# Symlink public/storage -> storage/app/public (host punya symlink absolut)
if [ ! -L "$APP_DIR/public/storage" ]; then
    rm -rf "$APP_DIR/public/storage"
    ln -s ../storage/app/public "$APP_DIR/public/storage"
fi

chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R ug+rwX "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

if [ -z "${APP_KEY:-}" ] && [ ! -f "$APP_DIR/.env" ]; then
    echo "WARNING: APP_KEY belum di-set dan .env tidak ada. Set lewat env_file / environment." >&2
fi

# Mode dummy/local: database SQLite tidak ikut masuk image karena .dockerignore.
# Buat database bila DB_DRIVER=sqlite-compat dan file belum tersedia.
if [ "${DB_DRIVER:-}" = "sqlite-compat" ]; then
    LOCAL_DB="${DB_DATABASE_LOCAL:-$APP_DIR/database/sqlite/local.sqlite}"
    if [ ! -f "$LOCAL_DB" ]; then
        mkdir -p "$(dirname "$LOCAL_DB")"
        php artisan local:db --seed
    fi
fi

# Jalankan migration hanya untuk database API log MySQL.
# Tabel game live berada di SQL Server dan tidak boleh diubah oleh deploy app.
if [ "${RUN_MIGRATIONS:-false}" = "true" ] && [ "${DB_DRIVER:-}" != "sqlite-compat" ]; then
    php artisan migrate --database=mysql --path=database/migrations/2026_12_12_000000_create_logs_table.php --force
fi

# Cache config/route setelah migration dan sebelum Apache start.
if [ "${APP_CONFIG_CACHE:-false}" = "true" ]; then
    php artisan config:cache
    php artisan route:cache
fi

# Bersihkan cache view lama agar template terbaru terpakai
php artisan view:clear >/dev/null 2>&1 || true

exec "$@"
