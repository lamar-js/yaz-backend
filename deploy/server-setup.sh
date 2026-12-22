#!/usr/bin/env bash
# One-time setup of a fresh Ubuntu 24.04 server (Amazon Lightsail, 1 GB) for Siraj.
# Run it on the server as the default "ubuntu" user:  bash server-setup.sh <host>
# <host> is the site's address, e.g. 3-120-45-6.sslip.io. Safe to run again.
#
# No database password exists: MySQL lets the "www-data" system user in through its socket
# (auth_socket), which is the user PHP runs as. Run artisan as www-data for the same reason.
set -euo pipefail
# Files ubuntu creates stay writable for the www-data group (logs, caches).
umask 002

host=${1:?usage: server-setup.sh <host>}
php=8.5
app=/var/www/siraj
repo=https://github.com/lamar-js/yaz-backend.git

# 1 GB of memory is tight for MySQL and PHP together; swap keeps a busy moment from killing MySQL.
if ! sudo swapon --show | grep -q /swapfile; then
  sudo fallocate -l 1G /swapfile
  sudo chmod 600 /swapfile
  sudo mkswap /swapfile
  sudo swapon /swapfile
  echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab >/dev/null
fi

# Ubuntu 24.04 ships PHP 8.3; the locked Symfony packages need 8.4 or newer.
export DEBIAN_FRONTEND=noninteractive
sudo apt-get update -q
sudo apt-get install -yq software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt-get update -q
sudo apt-get install -yq nginx mysql-server git unzip certbot python3-certbot-nginx \
  "php$php-fpm" "php$php-cli" "php$php-mysql" "php$php-mbstring" "php$php-xml" \
  "php$php-curl" "php$php-zip" "php$php-intl" "php$php-bcmath"

if ! command -v composer >/dev/null; then
  expected=$(curl -fsSL https://composer.github.io/installer.sig)
  curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
  [ "$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")" = "$expected" ] || { echo "Composer installer checksum mismatch"; exit 1; }
  sudo php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
  rm /tmp/composer-setup.php
fi

# A small MySQL: one site, a handful of rows.
sudo tee /etc/mysql/mysql.conf.d/siraj.cnf >/dev/null <<'EOF'
[mysqld]
performance_schema = OFF
innodb_buffer_pool_size = 128M
max_connections = 30
EOF
sudo systemctl restart mysql
sudo mysql <<'SQL'
CREATE DATABASE IF NOT EXISTS siraj CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'www-data'@'localhost' IDENTIFIED WITH auth_socket;
GRANT ALL PRIVILEGES ON siraj.* TO 'www-data'@'localhost';
SQL

# Code: owned by ubuntu (who pulls and installs), readable by www-data (who runs it).
sudo mkdir -p "$app/frontend"
sudo chown -R ubuntu:www-data "$app"
[ -d "$app/backend/.git" ] || git clone -q "$repo" "$app/backend"
cd "$app/backend"
composer install --no-dev --optimize-autoloader --no-interaction --quiet

if [ ! -f .env ]; then
  cat > .env <<EOF
APP_NAME=Siraj
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://$host
APP_LOCALE=en
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_SOCKET=/var/run/mysqld/mysqld.sock
DB_DATABASE=siraj
DB_USERNAME=www-data
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null

QUEUE_CONNECTION=sync
CACHE_STORE=database
MAIL_MAILER=log

FRONTEND_URL=https://$host
FRONTEND_URLS=https://$host
SANCTUM_STATEFUL_DOMAINS=$host

# A personal site: only the first account can sign up.
REGISTRATION_OPEN=false
EOF
  php artisan key:generate --force --no-interaction
fi
sudo chgrp www-data .env
chmod 640 .env
sudo chgrp -R www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 2775 {} +
sudo find storage bootstrap/cache -type f -exec chmod 664 {} +

sudo -u www-data php artisan migrate --force --no-interaction
sudo -u www-data php artisan db:seed --class=ContentSeeder --force --no-interaction
sudo -u www-data php artisan db:seed --class=OfficialSeriesSeeder --force --no-interaction
sudo -u www-data php artisan optimize --no-interaction

sed -e "s/__HOST__/$host/g" -e "s/__PHP__/$php/g" deploy/nginx.conf | sudo tee /etc/nginx/sites-available/siraj >/dev/null
sudo ln -sf /etc/nginx/sites-available/siraj /etc/nginx/sites-enabled/siraj
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx

echo "Server ready for $host. Next: deploy/deploy.sh from the Mac, then HTTPS (see deploy/README.md)."
