#!/usr/bin/env bash
# Runs Siraj from this Mac, opened to the internet by Tailscale Funnel (free; the Mac must be awake).
# Usage, from the Mac:  deploy/mac-live.sh <host>      e.g. siraj.tail1234.ts.net
#
# Puts what is on GitHub main into $LIVE_DIR (default: ~/siraj-live; outside ~/Documents, which macOS
# keeps from the login items that run the servers):
#   backend/  a clone of the backend with its own production .env and database (siraj_live)
#   web/      the built web app and the router that serves it
# The development copies and their database are left alone. Safe to run again: it updates.
set -euo pipefail

host=${1:?usage: mac-live.sh <host>}
backend=$(cd "$(dirname "$0")/.." && pwd)
frontend=${FRONTEND_DIR:-$backend/../yaz-frontend}
live=${LIVE_DIR:-$HOME/siraj-live}
repo=https://github.com/lamar-js/yaz-backend.git

# Only pushed code goes live, so the site and GitHub always agree.
for dir in "$backend" "$frontend"; do
  [ -z "$(git -C "$dir" status --porcelain)" ] || { echo "Uncommitted changes in $dir"; exit 1; }
  git -C "$dir" fetch -q origin
  [ "$(git -C "$dir" rev-parse HEAD)" = "$(git -C "$dir" rev-parse origin/main)" ] || { echo "$dir differs from GitHub main"; exit 1; }
done

mkdir -p "$live/web" "$live/logs"
[ -d "$live/backend/.git" ] || git clone -q "$repo" "$live/backend"
cd "$live/backend"
git pull --ff-only -q
composer install --no-dev --optimize-autoloader --no-interaction --quiet

if [ ! -f .env ]; then
  mysql -u root -e "CREATE DATABASE IF NOT EXISTS siraj_live CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
  cat > .env <<'EOF'
APP_NAME=Siraj
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=
APP_LOCALE=en
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_SOCKET=/tmp/mysql.sock
DB_DATABASE=siraj_live
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null

QUEUE_CONNECTION=sync
CACHE_STORE=database
MAIL_MAILER=log

FRONTEND_URL=
FRONTEND_URLS=
SANCTUM_STATEFUL_DOMAINS=

# A personal site: only the first account can sign up.
REGISTRATION_OPEN=false
EOF
  chmod 600 .env
  php artisan key:generate --force --no-interaction
  php artisan migrate --force --no-interaction
  php artisan db:seed --class=ContentSeeder --force --no-interaction
  php artisan db:seed --class=OfficialSeriesSeeder --force --no-interaction
fi

# The public address can change (a new Tailscale name), so it is written on every run.
sed -i '' -E \
  -e "s#^(APP_URL|FRONTEND_URL|FRONTEND_URLS)=.*#\1=https://$host#" \
  -e "s#^SANCTUM_STATEFUL_DOMAINS=.*#SANCTUM_STATEFUL_DOMAINS=$host#" .env
php artisan migrate --force --no-interaction
php artisan optimize --no-interaction

(cd "$frontend" && VITE_API_URL=/api npm run build)
rsync -a --delete "$frontend/dist/" "$live/web/dist/"
cp "$backend/deploy/spa-router.php" "$live/web/router.php"

# Restart the two servers, which run as login items (see README).
for agent in com.siraj.api com.siraj.web; do
  launchctl print "gui/$(id -u)/$agent" >/dev/null 2>&1 && launchctl kickstart -k "gui/$(id -u)/$agent"
done
echo "Live copy ready for https://$host"
