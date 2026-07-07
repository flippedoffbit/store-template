#!/usr/bin/env sh
#
# One-command deploy / bootstrap for the store.
#
#   git pull && cd store && sh deploy.sh
#
# Safe to run on a fresh checkout or an existing install: dependencies, assets,
# migrations (additive) and caches are refreshed, then `php artisan app:install`
# handles first-run onboarding (admin accounts, base settings). The installer is
# idempotent, so redeploys don't force you back through the prompts.
#
# Non-interactive / CI:
#   ADMIN_EMAIL=you@store.com ADMIN_BASE_PASSWORD=... sh deploy.sh --no-interaction
#
set -eu

# Always operate from the project root (this script's directory).
SCRIPT_DIR=$(cd "$(dirname "$0")" && pwd)
cd "$SCRIPT_DIR"

# Pass any extra args (e.g. --no-interaction, --force) straight to app:install.
INSTALL_ARGS="$*"

step() { printf '\n\033[1;36m==> %s\033[0m\n' "$1"; }
warn() { printf '\033[1;33m! %s\033[0m\n' "$1"; }

env_val() {
    # Read a key from .env, stripping surrounding quotes.
    grep "^$1=" .env 2>/dev/null | head -n1 | cut -d= -f2- | sed 's/^"//; s/"$//'
}

if ! command -v php >/dev/null 2>&1; then
    printf '\033[1;31mPHP is required but was not found in PATH.\033[0m\n' >&2
    exit 1
fi

# ---------------------------------------------------------------------------
step "Environment file"
if [ ! -f .env ]; then
    cp .env.example .env
    echo "Created .env from .env.example"
else
    echo ".env already present"
fi

# ---------------------------------------------------------------------------
step "PHP dependencies"
if command -v composer >/dev/null 2>&1; then
    composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
elif [ -f composer.phar ]; then
    php composer.phar install --no-dev --optimize-autoloader --no-interaction --prefer-dist
elif [ -d vendor ]; then
    warn "composer not found; using existing vendor/ directory"
else
    printf '\033[1;31mComposer not found and vendor/ is missing.\033[0m\n' >&2
    exit 1
fi

# ---------------------------------------------------------------------------
step "Application key"
if [ -z "$(env_val APP_KEY)" ]; then
    php artisan key:generate --force
    echo "Generated APP_KEY"
else
    echo "APP_KEY already set"
fi

# ---------------------------------------------------------------------------
APP_ENV=$(env_val APP_ENV)
DB_CONNECTION=$(env_val DB_CONNECTION)

# Clear any stale caches so the following steps read fresh config.
php artisan optimize:clear >/dev/null 2>&1 || true

# Ensure the sqlite database file exists when using the sqlite driver.
if [ "$DB_CONNECTION" = "sqlite" ]; then
    DB_FILE=$(env_val DB_DATABASE)
    [ -z "$DB_FILE" ] && DB_FILE="database/database.sqlite"
    if [ ! -f "$DB_FILE" ]; then
        mkdir -p "$(dirname "$DB_FILE")"
        touch "$DB_FILE"
        echo "Created sqlite database at $DB_FILE"
    fi
fi

# ---------------------------------------------------------------------------
step "Database migrations"
php artisan migrate --force

# ---------------------------------------------------------------------------
step "Frontend assets"
if command -v npm >/dev/null 2>&1; then
    if [ -f package-lock.json ]; then
        npm ci --no-audit --no-fund || npm install --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi
    npm run build
else
    warn "npm not found; skipping asset build (run 'npm run build' manually)"
fi

# ---------------------------------------------------------------------------
step "Storage symlink"
php artisan storage:link 2>/dev/null || true

# ---------------------------------------------------------------------------
step "Store onboarding"
# shellcheck disable=SC2086
php artisan app:install $INSTALL_ARGS

# ---------------------------------------------------------------------------
step "Optimising"
if [ "$APP_ENV" = "local" ]; then
    echo "APP_ENV=local — skipping config/route cache to keep iteration fast"
    php artisan optimize:clear >/dev/null 2>&1 || true
else
    php artisan optimize
    php artisan filament:optimize || true
fi

# Restart queue workers so they pick up the new code (no-op if none running).
php artisan queue:restart >/dev/null 2>&1 || true

step "Done"
printf '\033[1;32mDeployment complete. Sign in at %s/admin\033[0m\n' "$(env_val APP_URL)"
