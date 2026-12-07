#!/usr/bin/env bash
#
# Production deploy. Run on the server from the project folder:
#
#     ./deploy.sh
#
# Order matters:
#   1. all old caches are cleared and config is re-cached BEFORE the front-end
#      build, because the build runs `php artisan wayfinder:generate`, which
#      reads the current routes and bakes APP_URL into every link;
#   2. APP_URL is checked before anything is built, so a bad value fails here
#      instead of producing broken links;
#   3. queue workers are restarted LAST: they read config once when they start,
#      so without a restart queued emails keep using the old settings (this is
#      how confirmation emails ended up linking to localhost).
#
# The site is in maintenance mode while this runs and comes back up even if a
# step fails.

set -euo pipefail

cd "$(dirname "$0")"

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
warn() { printf '\033[1;33m!! %s\033[0m\n' "$1"; }
fail() { printf '\033[1;31mxx %s\033[0m\n' "$1" >&2; exit 1; }

# Everything runs inside main(), so bash has read the whole script before
# `git pull` can replace this file mid-run.
main() {
    [ -f .env ] || fail ".env is missing. Copy .env.example and fill it in first."

    if [ "$(id -u)" -eq 0 ]; then
        warn "Running as root: node_modules, the build and caches will be owned by root."
        warn "Prefer running ./deploy.sh as the normal deploy user (it uses sudo only where needed)."
    fi

    step "Maintenance mode on"
    php artisan down --retry=15 || true
    trap 'step "Maintenance mode off"; php artisan up' EXIT

    step "Pull the latest code"
    git pull --ff-only

    step "PHP dependencies"
    composer install --no-dev --optimize-autoloader --no-interaction

    # Drop EVERY cache from the last deploy first. The front-end build runs
    # `wayfinder:generate`, which reads the route list: a stale route cache
    # hides new routes and the build fails with "Could not load
    # resources/js/routes/...". Routes, views and events are cached again by
    # `optimize` after the build.
    # (Not optimize:clear: that also empties the app cache, which holds
    # pending login codes and rate limits.)
    step "Clear the previous deploy's caches"
    php artisan config:clear
    php artisan route:clear
    php artisan event:clear
    php artisan view:clear

    step "Cache config and check APP_URL"
    php artisan config:cache
    app_url="$(php artisan tinker --execute="echo config('app.url');" | tail -n 1)"
    echo "APP_URL resolves to: ${app_url}"
    case "$app_url" in
        https://*) ;;
        *) fail "APP_URL must start with https:// in production (e.g. APP_URL=https://portfolio.bucenta.co.ke). Fix .env and run again." ;;
    esac
    case "$app_url" in
        *localhost* | *127.0.0.1*) fail "APP_URL still points at this machine. Fix .env and run again." ;;
    esac

    step "Database migrations"
    php artisan migrate --force

    step "Front-end build (regenerates Wayfinder links from APP_URL)"
    npm ci --no-audit --no-fund
    npm run build

    step "Cache routes, views and events"
    php artisan optimize

    step "Public storage link"
    [ -L public/storage ] || php artisan storage:link

    step "Restart queue workers (they keep old config until restarted)"
    php artisan queue:restart

    # Clear PHP's opcode cache so the new code is served straight away.
    php_version="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
    if systemctl list-units --type=service --all 2>/dev/null | grep -q "php${php_version}-fpm"; then
        step "Reload php${php_version}-fpm"
        sudo systemctl reload "php${php_version}-fpm" || warn "Could not reload php${php_version}-fpm; reload it by hand."
    fi

    sleep 3 # give the process manager a moment to start a fresh worker
    if ! pgrep -f "artisan queue:work" >/dev/null; then
        warn "No queue worker is running, so emails will not be sent."
        warn "Run the worker under supervisor or systemd so queue:restart brings it back."
    fi

    step "Deployed"
}

main "$@"
