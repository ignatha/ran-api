# syntax=docker/dockerfile:1

###############################################################################
# PHP 7.4 + Apache (bullseye) — versi PHP dipertahankan, Laravel 5.7 tetap.
# Base image bullseye dipakai karena PHP 7.4 tidak tersedia di distro modern.
###############################################################################
FROM php:7.4-apache-bullseye

ARG DEBIAN_FRONTEND=noninteractive

# --- Repo Debian bullseye sudah EOL: arahkan ke archive.debian.org -----------
RUN set -eux; \
    sed -i 's|deb.debian.org/debian|archive.debian.org/debian|g; s|security.debian.org/debian-security|archive.debian.org/debian-security|g' /etc/apt/sources.list; \
    sed -i '/bullseye-updates/d' /etc/apt/sources.list; \
    printf 'Acquire::Check-Valid-Until "false";\n' > /etc/apt/apt.conf.d/99no-check

# --- Paket sistem + driver ODBC Microsoft -----------------------------------
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        ca-certificates curl gnupg2 apt-transport-https \
        unixodbc-dev unzip git; \
    curl -fsSL https://packages.microsoft.com/keys/microsoft.asc \
        | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg; \
    echo "deb [signed-by=/usr/share/keyrings/microsoft-prod.gpg] https://packages.microsoft.com/debian/11/prod bullseye main" \
        > /etc/apt/sources.list.d/mssql-release.list; \
    apt-get update; \
    ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql17; \
    rm -rf /var/lib/apt/lists/*

# --- Ekstensi PHP: sqlsrv / pdo_sqlsrv (SQL Server) -------------------------
# 5.10.1 = rilis terakhir yang mendukung PHP 7.4
RUN set -eux; \
    pecl channel-update pecl.php.net; \
    pecl install sqlsrv-5.10.1 pdo_sqlsrv-5.10.1; \
    docker-php-ext-enable sqlsrv pdo_sqlsrv; \
    rm -rf /tmp/pear

# --- Ekstensi PHP lain yang dibutuhkan Laravel 5.7 --------------------------
RUN set -eux; \
    docker-php-ext-install -j"$(nproc)" opcache pdo_mysql; \
    a2enmod rewrite headers

# --- Composer 2.2 LTS (kompatibel dengan composer.lock proyek) --------------
COPY --from=composer:2.2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

# --- Konfigurasi PHP & Apache ----------------------------------------------
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf
RUN echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

WORKDIR /var/www/html

# --- Kode aplikasi ----------------------------------------------------------
COPY . /var/www/html

# --- Dependensi -------------------------------------------------------------
RUN set -eux; \
    composer install --no-dev --prefer-dist --no-progress --optimize-autoloader --no-scripts; \
    composer dump-autoload --no-dev --optimize --no-scripts

# --- Siapkan direktori writable & symlink storage ---------------------------
RUN set -eux; \
    rm -rf public/storage; \
    mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache; \
    chown -R www-data:www-data storage bootstrap/cache public; \
    chmod -R ug+rwX storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
