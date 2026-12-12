#!/usr/bin/env bash
# Menyiapkan database SQLite lokal.
#
#   ./scripts/local-db.sh              # buat skema (aman diulang)
#   ./scripts/local-db.sh --seed       # skema + data contoh
#   ./scripts/local-db.sh --fresh --seed

set -eu

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# shellcheck source=/dev/null
source "$ROOT/scripts/local-env.sh"

cd "$ROOT"
exec "$PHP_BIN" artisan local:db "$@"
