#!/usr/bin/env bash
# Puts what is on GitHub main online. Run it from the Mac:  deploy/deploy.sh <host>
# The backend is pulled on the server; the web app is built here and copied over,
# so the 1 GB server never needs Node.
set -euo pipefail

host=${1:?usage: deploy.sh <host>}
backend=$(cd "$(dirname "$0")/.." && pwd)
frontend=${FRONTEND_DIR:-$backend/../yaz-frontend}
ssh_opts="-o StrictHostKeyChecking=accept-new"

# Only pushed code goes online, so the site and GitHub always agree.
for repo in "$backend" "$frontend"; do
  [ -z "$(git -C "$repo" status --porcelain)" ] || { echo "Uncommitted changes in $repo"; exit 1; }
  git -C "$repo" fetch -q origin
  [ "$(git -C "$repo" rev-parse HEAD)" = "$(git -C "$repo" rev-parse origin/main)" ] || { echo "$repo differs from GitHub main"; exit 1; }
done

# shellcheck disable=SC2086
ssh $ssh_opts "ubuntu@$host" 'bash -s' <<'EOF'
set -euo pipefail
umask 002
cd /var/www/siraj/backend
git pull --ff-only -q
composer install --no-dev --optimize-autoloader --no-interaction --quiet
sudo -u www-data php artisan migrate --force --no-interaction
sudo -u www-data php artisan optimize --no-interaction
sudo systemctl reload 'php*-fpm.service'
EOF

(cd "$frontend" && VITE_API_URL=/api npm run build)
rsync -az --delete -e "ssh $ssh_opts" "$frontend/dist/" "ubuntu@$host:/var/www/siraj/frontend/"

echo "Online: https://$host"
