# Menjalankan API secara lokal (SQLite)

Aplikasi ini aslinya memakai SQL Server (beberapa database: `RanUser`,
`RanPanel2`, `RanGameS1`, `RanShop`, `RanLogS1`) plus MySQL. Untuk lokal
semuanya dipetakan ke **satu file SQLite**, tanpa mengubah controller/model.

## Cara cepat (tanpa Docker)

```bash
cd staging-api

# 1. dependency PHP (sekali saja)
php7.4 /usr/local/bin/composer install

# 2. buat database + data contoh
./scripts/local-db.sh --fresh --seed

# 3. jalankan server
./scripts/serve.sh            # http://127.0.0.1:8080
./scripts/serve.sh 9000       # port lain
```

Uji semua endpoint (server harus sudah jalan):

```bash
./scripts/smoke.sh 8080
```

## Cara cepat (Docker)

Image resmi `php:7.4-apache` sudah memuat `pdo_sqlite`, jadi tidak perlu
build Dockerfile staging (yang memasang driver ODBC).

```bash
docker compose -f docker-compose.local.yml up -d
# http://127.0.0.1:8080
```

Data SQLite tetap di `./database/sqlite/local.sqlite` (folder di-mount).

## Isi database contoh

| Login   | Password    | Karakter                 |
|---------|-------------|--------------------------|
| tester  | tester123   | HeroTester (level 120)   |
| player2 | player2123  | DarkPlayer (level 90)    |

Data lain: guild `Legends`, 2 item shop, 1 purchase, log GM/money/item,
log kill-dead, dan 1 baris CCU hari ini.

## Header wajib

Semua endpoint `/api/v1/*` memakai middleware `ranreauth`:

```
Content-Type: application/json
app-id: 51t3ranr3
time: <unix timestamp detik>
signature: hmac_sha256("6fl7j1OZDukiVKATsjyP" + time, "IHF7deJwSyhSaThIDm8Z")
```

Contoh:

```bash
T=$(date +%s)
SIG=$(php -r 'echo hash_hmac("sha256","6fl7j1OZDukiVKATsjyP".$argv[1],"IHF7deJwSyhSaThIDm8Z");' "$T")

curl -X POST http://127.0.0.1:8080/api/v1/check_user \
  -H 'Content-Type: application/json' \
  -H 'app-id: 51t3ranr3' -H "time: $T" -H "signature: $SIG" \
  -d '{"username":"tester","password":"tester123"}'
```

## Cara kerjanya

1. `.env.local` berisi `DB_DRIVER=sqlite-compat`. Laravel membaca file ini
   karena `APP_ENV=local` (lihat `scripts/local-env.sh`).
2. `config/database.php` mendeteksi `DB_DRIVER=sqlite-compat` lalu mengarahkan
   koneksi `sqlsrv`, `sqlsrv2..5`, dan `mysql` ke file SQLite yang sama.
   Tanpa variabel itu, konfigurasi staging tidak berubah sama sekali.
3. `App\Database\SqliteCompatConnector` menempelkan alias database SQL Server
   (`RanUser`, `RanGameS1`, `RanShop`, `RanLogS1`, `RanPanel2`) ke file yang
   sama, sehingga query lama seperti `RanGameS1.dbo.ChaInfo` tetap valid.
4. `App\Database\SqliteCompatConnection` menerjemahkan dialek SQL Server:
   `select top N`, `convert(nvarchar(50), x)`, `DB.dbo.Tabel`, referensi kolom
   tiga bagian, dan karakter non-breaking space di klausa `ORDER BY`.

## Skema dan data

| File                            | Isi                                            |
|---------------------------------|------------------------------------------------|
| `database/sqlite/schema.sql`    | DDL semua tabel (satu file = semua "database") |
| `database/sqlite/seed.sql`      | Data contoh                                    |
| `database/sqlite/local.sqlite`  | Database hasil generate (di-gitignore)         |

Perintah artisan:

```bash
./scripts/local-db.sh                 # buat skema bila belum ada
./scripts/local-db.sh --seed          # + data contoh
./scripts/local-db.sh --fresh --seed  # hapus file lalu buat ulang
```

Cek isi database langsung:

```bash
sqlite3 database/sqlite/local.sqlite '.tables'
sqlite3 database/sqlite/local.sqlite 'select UserID, UserEmail from GSUserInfo;'
```

### Daftar tabel

| Tabel             | "Database" asal    | Model / pemakai                        |
|-------------------|--------------------|----------------------------------------|
| `GSUserInfo`      | RanUser            | `Users`                                |
| `UserCount`       | RanUser            | `UserCounts` (endpoint `get_ccu`)      |
| `Points`          | RanPanel2          | `UserPoints`                           |
| `ChaInfo`         | RanGameS1          | `Charinfo`                             |
| `GuildInfo`       | RanGameS1          | `GuildInfo`                            |
| `GuildRegion`     | RanGameS1          | `GuildRegion`                          |
| `UserInven`       | RanGameS1          | `UserInven`                            |
| `Item`            | RanGameS1          | query mentah (`item_search`)           |
| `ItemList`        | RanGameS1          | query mentah (`item_search`)           |
| `ShopItemMap`     | staging_apiranuniv | `Items`                                |
| `ShopPurchase`    | staging_apiranuniv | `Purchases`                            |
| `logs`            | staging_apiranuniv | `Logs`                                 |
| `ItemLog`         | RanLogS1           | query mentah (`get_itemlogreport`)     |
| `LogGmCommand`    | RanLogS1           | `GMCommandLogs`                        |
| `LogMoneyNotify`  | RanLogS1           | `MoneyNotifyLogs`                      |
| `LogKillDead`     | RanLogS1           | query mentah (leaderboard)             |
| `users`           | —                  | auth web Laravel                       |
| `password_resets` | —                  | auth web Laravel                       |

## Tes otomatis

```bash
./scripts/local-db.sh --fresh --seed     # opsional, tes memakai file sendiri
source scripts/local-env.sh
php7.4 vendor/bin/phpunit
```

`tests/Feature/LocalSqliteApiTest.php` memaksa `DB_DRIVER=sqlite-compat`
dan memakai file SQLite sementara, jadi tidak menyentuh SQL Server staging.

## Catatan

- Password di `GSUserInfo.UserPass` disimpan **plain text**, sama seperti
  aplikasi aslinya (bukan hash).
- File `database/sqlite/local.sqlite`, `.env.local`, dan `.local/` masuk
  `.gitignore`.
- `pdo_sqlite` untuk PHP 7.4 di mesin ini belum terpasang sebagai paket.
  `scripts/local-env.sh` mengunduh `php7.4-sqlite3` lalu memuat `.so`-nya
  lewat `PHP_INI_SCAN_DIR` (tersimpan di `.local/php-ext/`). Bila
  `php7.4-sqlite3` sudah terpasang, langkah ini dilewati.
- Beberapa perilaku SQL Server tidak bisa ditiru 1:1 (tipe kolom, `IDENTITY`,
  collation). Untuk debugging logika endpoint, SQLite cukup; untuk validasi
  query produksi tetap pakai SQL Server staging.
