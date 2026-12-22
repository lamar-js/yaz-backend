# Running Siraj online

## Free: from the Mac, through Tailscale Funnel (in use)

`deploy/mac-live.sh <host>` keeps a live copy in `~/siraj-live` (a backend clone with its own
production `.env` and `siraj_live` database, plus the built web app). It lives outside `~/Documents`
because macOS keeps login items out of that folder. Two login items in `~/Library/LaunchAgents`
run it, start with the Mac, and restart after a crash (logs in `~/siraj-live/logs`):

- `com.siraj.api`: `php artisan serve --host=127.0.0.1 --port=8100` in `~/siraj-live/backend`
- `com.siraj.web`: `php -S 127.0.0.1:4180 -t dist router.php` in `~/siraj-live/web`

Restart one by hand: `launchctl kickstart -k gui/$(id -u)/com.siraj.api`.

Tailscale Funnel publishes them on one HTTPS address (`/` → 4180, `/api` and `/sanctum` → 8100):

    tailscale funnel --bg --set-path=/ http://127.0.0.1:4180
    tailscale funnel --bg --set-path=/api http://127.0.0.1:8100/api
    tailscale funnel --bg --set-path=/sanctum http://127.0.0.1:8100/sanctum

The site is up while the Mac is awake; it needs neither Claude nor a terminal. To update it: push both repos, then run `deploy/mac-live.sh <host>`.

## Paid: Amazon Lightsail

One small server (Ubuntu 24.04, 1 GB) runs everything: nginx serves the React build and passes
`/api` and `/sanctum` to Laravel (PHP-FPM), with MySQL on the same machine. One address for both
keeps Sanctum's sign-in cookie first-party.

The address is free: `<ip-with-dashes>.sslip.io` (for 3.120.45.6, `3-120-45-6.sslip.io`), which
resolves to the server's static IP, with a Let's Encrypt certificate for HTTPS.

### First time

1. Lightsail: create an Ubuntu 24.04 instance (1 GB), add this Mac's SSH public key, attach a
   static IP, and open port 443 (HTTPS) in the instance's IPv4 firewall.
2. On the server: `bash server-setup.sh <host>` (copy it over with scp, or run it from a clone).
3. From the Mac: `deploy/deploy.sh <host>`.
4. HTTPS, on the server:
   `sudo certbot --nginx -d <host> --non-interactive --agree-tos --register-unsafely-without-email --redirect`
5. The owner signs up at `https://<host>/register`. With `REGISTRATION_OPEN=false` that first
   account is the only one the site accepts.

### Every update

Push both repos to GitHub main, then from the Mac: `deploy/deploy.sh <host>`.

## Notes (both)

- Lightsail has no database password: MySQL admits the `www-data` system user through its socket
  (`auth_socket`). Run artisan on the server as `sudo -u www-data php artisan …`.
- Mail is the `log` driver, so "forgot password" sends no email; reset a password from the server instead.
- The scheduler is not set up: `promos:sync` only serves series with `auto_promos`, and the Seerah has none.
