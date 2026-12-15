#!/usr/bin/env bash
#
# Deploy script for cPanel shared hosting.
#
# First deploy (after cloning the repo and uploading .env):
#     bash deploy.sh --first
#
# Every later update:
#     bash deploy.sh
#
# Options:
#     --first      Also run the database seeder (safe to re-run: it uses updateOrCreate).
#     --no-pull    Skip "git pull" (use when the code was uploaded by other means).
#
# Overrides (cPanel often has several PHP versions):
#     PHP_BIN=/usr/local/bin/ea-php83 bash deploy.sh
#     COMPOSER_BIN=/opt/cpanel/composer/bin/composer bash deploy.sh
#     BRANCH=main bash deploy.sh
#
# Frontend assets (public/build) are committed to git, so npm is not needed on
# the server. Run "npm run build" locally and commit before deploying a UI change.

set -euo pipefail

cd "$(dirname "$0")"

BRANCH="${BRANCH:-main}"
PHP_BIN="${PHP_BIN:-php}"
FIRST=0
PULL=1

for arg in "$@"; do
    case "$arg" in
        --first)   FIRST=1 ;;
        --no-pull) PULL=0 ;;
        -h|--help) sed -n '2,22p' "$0"; exit 0 ;;
        *) echo "Unknown option: $arg" >&2; exit 1 ;;
    esac
done

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
fail() { printf '\n\033[1;31mERROR: %s\033[0m\n' "$*" >&2; exit 1; }

# --- Pre-flight checks -------------------------------------------------------

step "Checking environment"

command -v "$PHP_BIN" >/dev/null 2>&1 || fail "PHP not found ($PHP_BIN). Set PHP_BIN, e.g. PHP_BIN=/usr/local/bin/ea-php83"

PHP_VERSION="$("$PHP_BIN" -r 'echo PHP_VERSION;')"
"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' \
    || fail "PHP 8.2+ required, found $PHP_VERSION. Set PHP_BIN to a newer version (cPanel: /usr/local/bin/ea-php83)."
echo "PHP $PHP_VERSION"

if [ -n "${COMPOSER_BIN:-}" ]; then
    COMPOSER=("$PHP_BIN" "$COMPOSER_BIN")
elif [ -f composer.phar ]; then
    COMPOSER=("$PHP_BIN" composer.phar)
elif command -v composer >/dev/null 2>&1; then
    COMPOSER=("$PHP_BIN" "$(command -v composer)")
else
    fail "Composer not found. Install it in this folder:  curl -sS https://getcomposer.org/installer | $PHP_BIN"
fi

[ -f .env ] || fail ".env missing. Copy your production .env into $(pwd) first (never commit it)."

grep -qE '^APP_ENV=production' .env || echo "WARNING: APP_ENV is not 'production' in .env"
grep -qE '^APP_DEBUG=false' .env    || echo "WARNING: APP_DEBUG is not 'false' in .env (errors would be shown to visitors)"

artisan() { "$PHP_BIN" artisan "$@"; }

# --- Maintenance mode --------------------------------------------------------
# Only once vendor/ exists (on the very first deploy artisan cannot run yet).
# If anything below fails, the trap brings the site back up.

WENT_DOWN=0
if [ -f vendor/autoload.php ]; then
    step "Enabling maintenance mode"
    artisan down --retry=15 || true
    WENT_DOWN=1
fi

cleanup() {
    status=$?
    if [ "$WENT_DOWN" -eq 1 ]; then
        artisan up || true
    fi
    if [ "$status" -ne 0 ]; then
        printf '\n\033[1;31mDeploy FAILED (exit %s). Site has been brought back up on the previous state where possible.\033[0m\n' "$status" >&2
    fi
}
trap cleanup EXIT

# --- Code --------------------------------------------------------------------

if [ "$PULL" -eq 1 ]; then
    step "Pulling latest code ($BRANCH)"
    # composer install runs "artisan filament:upgrade", which republishes these
    # committed assets and leaves them modified. They are generated files, so
    # discard those changes before checking for real local edits.
    git checkout -- public/css/filament public/js/filament public/fonts/filament
    if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
        git status --short --untracked-files=no
        fail "Server has local changes to tracked files. Commit them in the repo or run 'git checkout -- .' on the server, then deploy again."
    fi
    git fetch origin "$BRANCH"
    git checkout "$BRANCH"
    git pull --ff-only origin "$BRANCH"
    git log -1 --oneline
fi

# --- Dependencies ------------------------------------------------------------
# pcntl/posix are needed only by Horizon, which does not run on shared hosting;
# queues run via cron instead (see bottom of this file).

step "Installing Composer dependencies"
"${COMPOSER[@]}" install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --prefer-dist \
    --ignore-platform-req=ext-pcntl \
    --ignore-platform-req=ext-posix

if [ "$WENT_DOWN" -eq 0 ]; then
    step "Enabling maintenance mode"
    artisan down --retry=15 || true
    WENT_DOWN=1
fi

# --- App key -----------------------------------------------------------------

if ! grep -qE '^APP_KEY=.+' .env; then
    step "Generating APP_KEY"
    artisan key:generate --force
fi

# --- Database ----------------------------------------------------------------

step "Running migrations"
artisan migrate --force

if [ "$FIRST" -eq 1 ]; then
    step "Seeding database"
    artisan db:seed --force
fi

# --- Storage & caches --------------------------------------------------------

if [ ! -e public/storage ]; then
    step "Linking storage"
    artisan storage:link
fi

step "Rebuilding caches"
artisan optimize:clear
artisan optimize
artisan filament:optimize

step "Restarting queue workers"
artisan queue:restart

# --- Done --------------------------------------------------------------------

artisan up
WENT_DOWN=0

APP_URL="$(grep -E '^APP_URL=' .env | cut -d= -f2- | tr -d '"')"
printf '\n\033[1;32mDeploy complete: %s\033[0m\n' "${APP_URL:-}"

if [ "$FIRST" -eq 1 ]; then
    cat <<EOF

Next steps (first deploy only):
  1. Change the admin password: log in at ${APP_URL}/admin as admin@demos.local / password
  2. Add these cron jobs in cPanel -> Cron Jobs (every minute, * * * * *):

     cd $(pwd) && $PHP_BIN artisan schedule:run >> /dev/null 2>&1
     cd $(pwd) && $PHP_BIN artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
EOF
fi
