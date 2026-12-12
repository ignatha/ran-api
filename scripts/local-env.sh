#!/usr/bin/env bash
# Sumberkan file ini sebelum menjalankan artisan / server lokal:
#
#   source scripts/local-env.sh
#   php artisan local:db --seed
#   php artisan serve
#
# Fungsi:
#   - memakai APP_ENV=local sehingga Laravel membaca .env.local
#   - memastikan ekstensi PHP pdo_sqlite tersedia (php7.4 di mesin ini
#     belum punya paket php7.4-sqlite3; diunduh otomatis ke .local/php-ext)
#
# Catatan: script ini harus di-"source", jangan dieksekusi langsung.

if [ "${BASH_SOURCE[0]}" = "$0" ]; then
    echo "Jalankan dengan: source scripts/local-env.sh" >&2
    exit 1
fi

set -u

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# --- Pilih binary PHP -------------------------------------------------------
if [ -n "${PHP_BIN:-}" ]; then
    :
elif command -v php7.4 >/dev/null 2>&1; then
    PHP_BIN="$(command -v php7.4)"
else
    PHP_BIN="$(command -v php)"
fi

PHP_VER="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
EXT_DIR="$ROOT/.local/php-ext/$PHP_VER"

# --- Pastikan pdo_sqlite tersedia ------------------------------------------
if ! "$PHP_BIN" -m 2>/dev/null | grep -qi '^pdo_sqlite$'; then
    if [ ! -f "$EXT_DIR/pdo_sqlite.so" ]; then
        echo "[local-env] pdo_sqlite belum ada, mengunduh php${PHP_VER}-sqlite3..." >&2
        mkdir -p "$EXT_DIR"
        TMP="$(mktemp -d)"
        ( cd "$TMP" \
          && apt-get download "php${PHP_VER}-sqlite3" >/dev/null 2>&1 \
          && dpkg -x ./*.deb "$TMP/x" \
          && find "$TMP/x" -name 'pdo_sqlite.so' -exec cp {} "$EXT_DIR/" \; \
          && find "$TMP/x" -name 'sqlite3.so' -exec cp {} "$EXT_DIR/" \; ) || true
        rm -rf "$TMP"
    fi

    if [ ! -f "$EXT_DIR/pdo_sqlite.so" ]; then
        echo "[local-env] GAGAL: pdo_sqlite tidak tersedia. Install paket php${PHP_VER}-sqlite3." >&2
        return 1 2>/dev/null || exit 1
    fi

    printf 'extension=%s/pdo_sqlite.so\n' "$EXT_DIR" > "$EXT_DIR/sqlite.ini"
    if [ -f "$EXT_DIR/sqlite3.so" ]; then
        printf 'extension=%s/sqlite3.so\n' "$EXT_DIR" >> "$EXT_DIR/sqlite.ini"
    fi

    BASE_SCAN="$("$PHP_BIN" --ini | sed -n 's/^Scan for additional .ini files in: //p')"
    export PHP_INI_SCAN_DIR="${BASE_SCAN:+$BASE_SCAN:}$EXT_DIR"
fi

# --- Lingkungan aplikasi ----------------------------------------------------
export APP_ENV=local
export PHP_BINARY="$PHP_BIN"

# DB_DRIVER diambil dari .env.local oleh Laravel (mode sqlite-compat).
echo "[local-env] php=$PHP_BIN APP_ENV=$APP_ENV"
