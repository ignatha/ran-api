# Production Deployment

## Architecture

Compose starts two services:

- `app`: Laravel 5.7, PHP 7.4, Apache, SQL Server drivers.
- `mysql`: MySQL 8.4, private Docker network only, stores API `logs` table.

Game data remains on live SQL Server. App connects to these SQL Server databases:

- `RanUser` via `sqlsrv`
- `RanPanel2` via `sqlsrv2`
- `RanGameS1` via `sqlsrv3`
- `RanShop` via `sqlsrv4`
- `RanLogS1` via `sqlsrv5`

API logs use MySQL service `mysql`, database `staging_apiranuniv`, table `logs`.

Do not run the local SQLite compose file in production.

## Requirements

- Linux server with Docker Engine and Docker Compose plugin.
- Network access from Docker host to SQL Server host and port.
- DNS or reverse proxy for `APP_URL`.
- TLS termination at reverse proxy or load balancer.
- Firewall: expose only HTTP/HTTPS or chosen `APP_PORT`; never expose MySQL port publicly.
- Backup policy for Docker volume `mysql-data`.

## 1. Prepare release

```bash
cd /opt
# Transfer or clone this project into /opt/staging-api
cd /opt/staging-api
```

Never copy production `.env.docker` into Git. `.env.docker` is ignored.

## 2. Create production environment file

```bash
cp .env.docker.example .env.docker
chmod 600 .env.docker
```

Set every `REPLACE_*` value. Generate application key with PHP 7.4 or compatible PHP:

```bash
php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;'
```

Required values:

- `APP_KEY`: unique 32-byte key.
- `APP_URL`: public HTTPS URL.
- `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`: live SQL Server.
- `DB_DATABASE_SECOND`, `DB_DATABASE_THIRD`, `DB_DATABASE_FOURTH`, `DB_DATABASE_FIFTH`, `DB_DATABASE_SIX`: exact production database names.
- `DB_PASSWORD_SECOND`: MySQL application password.
- `MYSQL_ROOT_PASSWORD`: separate MySQL root password.
- SMTP values if mail is used.

Set `APP_DEBUG=false`. Never use local SQLite values in this file. Do not set `DB_DRIVER=sqlite-compat`.

## 3. Verify SQL Server network access

From the Docker host:

```bash
nc -vz "$DB_HOST" "$DB_PORT"
```

If `DB_HOST` is private, establish VPN/private network first. Do not open SQL Server to the whole Internet.

## 4. Build image

```bash
docker compose --env-file .env.docker -f docker-compose.yml build --pull app
```

The image installs `pdo_sqlsrv`, `sqlsrv`, `pdo_mysql`, Apache rewrite support, and Composer dependencies.

PHP 7.4 and Laravel 5.7 are end-of-life. Keep this deployment isolated, restrict inbound access, and plan upgrade work.

## 5. Start services

```bash
docker compose --env-file .env.docker -f docker-compose.yml up -d
```

Compose waits for MySQL health before starting `app`. App entrypoint then:

1. Creates writable runtime directories.
2. Runs only the API log migration.
3. Caches Laravel config and routes.
4. Starts Apache.

The migration does **not** modify live game SQL Server tables.

## 6. Verify deployment

```bash
docker compose --env-file .env.docker -f docker-compose.yml ps
docker compose --env-file .env.docker -f docker-compose.yml logs --tail=100 app
docker compose --env-file .env.docker -f docker-compose.yml logs --tail=100 mysql
curl -fsS "$APP_URL/"
```

Check database migration:

```bash
docker compose --env-file .env.docker -f docker-compose.yml exec mysql \
  mysql -u"$DB_USERNAME_SECOND" -p"$DB_PASSWORD_SECOND" "$DB_DATABASE_FOURTH" \
  -e 'SHOW TABLES;'
```

Test one authenticated API request with the `app-id`, `time`, and `signature` headers required by `RanreAuth` middleware. Use `scripts/smoke.sh` only from a controlled environment after setting its target port and ensuring test payloads are safe for production.

## 7. Reverse proxy and TLS

Keep `APP_PORT` bound to localhost when a reverse proxy runs on the same host:

```dotenv
APP_PORT=127.0.0.1:8080
```

Proxy HTTPS traffic to `http://127.0.0.1:8080`. Forward `Host`, `X-Forwarded-For`, `X-Forwarded-Proto`, and API headers. Configure a real TLS certificate and HTTP-to-HTTPS redirect.

## 8. Backup MySQL

Find volume name:

```bash
docker volume ls | grep mysql-data
```

Logical backup:

```bash
docker compose --env-file .env.docker -f docker-compose.yml exec -T mysql \
  sh -c 'exec mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' \
  > /var/backups/staging-api-$(date -u +%Y%m%dT%H%M%SZ).sql
```

Store backups outside the server and test restoration regularly.

## 9. Deploy updates

```bash
git fetch --all --tags
git checkout <release-ref>
docker compose --env-file .env.docker -f docker-compose.yml build --pull app
docker compose --env-file .env.docker -f docker-compose.yml up -d
```

Review migration files before every release. Current entrypoint runs only the explicit `logs` migration, by design; it does not run migrations against game databases.

Rollback image/code:

```bash
docker compose --env-file .env.docker -f docker-compose.yml down
git checkout <previous-release-ref>
docker compose --env-file .env.docker -f docker-compose.yml build app
docker compose --env-file .env.docker -f docker-compose.yml up -d
```

Do not use `down -v` unless intentionally deleting MySQL data volume. That action is destructive.

## 10. Stop or remove

Normal stop, preserving data:

```bash
docker compose --env-file .env.docker -f docker-compose.yml down
```

Never run this in routine deployment:

```bash
docker compose down -v
```

`-v` deletes named volumes, including `mysql-data`, and can destroy API logs.

## Operational checks

- `APP_DEBUG=false`.
- `.env.docker` mode `600`, not committed.
- MySQL has no published host port.
- SQL Server firewall allows only application host/network.
- `mysql-data` backup succeeds.
- Container health is `healthy`.
- Logs contain no SQL connection errors.
- TLS and reverse proxy are active.
- API signature secrets are rotated if exposed.
