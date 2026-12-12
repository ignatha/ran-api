#!/usr/bin/env bash
# Jalankan API secara lokal dengan database SQLite.
#
#   ./scripts/serve.sh            # http://127.0.0.1:8080
#   ./scripts/serve.sh 9000       # port lain
#
# Sebelumnya siapkan database sekali:
#   ./scripts/local-db.sh --fresh --seed

set -eu

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# shellcheck source=/dev/null
source "$ROOT/scripts/local-env.sh"

PORT="${1:-8080}"

if [ ! -f "$ROOT/database/sqlite/local.sqlite" ]; then
    echo "[serve] database lokal belum ada, jalankan: ./scripts/local-db.sh --fresh --seed" >&2
    exit 1
fi

cd "$ROOT"
exec "$PHP_BIN" -S "127.0.0.1:${PORT}" server.php
