#!/usr/bin/env bash
# Smoke test semua endpoint API terhadap database SQLite lokal.
#
#   ./scripts/smoke.sh                 # server harus sudah jalan (./scripts/serve.sh)
#   ./scripts/smoke.sh 9000            # port lain
#
# Header signature mengikuti App\Http\Middleware\RanreAuth.

set -eu

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PORT="${1:-8080}"
BASE="http://127.0.0.1:${PORT}/api/v1"

PHP_BIN="${PHP_BIN:-$(command -v php7.4 || command -v php)}"
TIME="$(date +%s)"
SIGNATURE="$("$PHP_BIN" -r 'echo hash_hmac("sha256", "6fl7j1OZDukiVKATsjyP".$argv[1], "IHF7deJwSyhSaThIDm8Z");' "$TIME")"

call() {
    local name="$1" body="$2"
    printf '%-24s ' "$name"
    curl -sS -X POST "$BASE/$name" \
        -H 'Content-Type: application/json' \
        -H 'app-id: 51t3ranr3' \
        -H "time: $TIME" \
        -H "signature: $SIGNATURE" \
        -d "$body" | head -c 300
    echo
}

TODAY="$(date -u +%F)"

call register           '{"username":"smokeuser","email":"smoke@example.com","password":"smoke123"}'
call check_user         '{"username":"tester","password":"tester123"}'
call check_userreg      '{"username":"tester"}'
call check_usr_from_email '{"email":"tester@example.com"}'
call reset_password     '{"username":"smokeuser","password":"smoke456","ipaddr":"127.0.0.1"}'
call change_password    '{"username":"smokeuser","old_password":"smoke456","new_password":"smoke789","ipaddr":"127.0.0.1"}'
call reset_pin          '{"username":"tester","email":"tester@example.com","ipaddr":"127.0.0.1"}'
call add_item           '{"itemmain":99,"itemsub":9,"itemname":"Smoke Item","itemstat":0,"itemprice":500}'
call edit_item          '{"itemmain":99,"itemsub":9,"itemname":"Smoke Item 2","itemstat":0,"itemprice":600,"itemprodnum":3}'
call purchase_item      '{"username":"tester","itemprodnum":2,"purchaseprice":100,"purchaseref":"TR-SMOKE"}'
call search_itemstat    '{"username":"tester","itemprodnum":2,"purchaseref":"TR-SMOKE"}'
call get_char           '{"username":"tester"}'
call player_search      '{"paramtype":"username","paramvalue":"tester"}'
call player_search      '{"paramtype":"charname","paramvalue":"HeroTester"}'
call player_search      '{"paramtype":"email","paramvalue":"tester@example.com"}'
call guild_search       '{"guildid":1}'
call item_search        '{"mid":83,"sid":1}'
call get_leaderboard    '{"criteria":"playerrankingall"}'
call get_leaderboard    '{"criteria":"clubbattle"}'
call get_leaderboard    '{"criteria":"guildranking"}'
call get_ccu            "{\"inputdate\":\"$TODAY\"}"
call get_itemlogreport  '{"mid":83,"sid":1,"itemuuid":"RDczQTJFNkMtMDRDNC0xMUVDLTkwRUYtODQ0NkM4QTJBQjE2"}'
call get_gmcommandreport '{"charname":"HeroTester"}'
call get_moneylogreport '{"charname":"HeroTester"}'
call banned_user        '{"username":"player2","action":"blacklist","enddate":"2030-01-01 00:00:00"}'
call banned_chat        '{"username":"player2","action":"blacklist","enddate":"2030-01-01 00:00:00"}'
call buy_withcp         '{"charname":"DarkPlayer","amount":10}'
