#!/usr/bin/env bash
#
# Container entrypoint. Runs privileged only to fix ownership of the writable
# paths; all application processes run as the unprivileged `app` user.
#
#   * Single-process roles (app / queue / scheduler) drop straight to `app`.
#   * The all-in-one role keeps supervisord as PID 1 (so it can write the
#     container's stdout) but launches web/queue/scheduler as `app`.
#
# Only the app/all roles migrate + onboard, and only when RUN_MIGRATIONS != false
# (set it false on extra replicas so they don't race the migrator).
#
set -e

ROLE="${CONTAINER_ROLE:-app}"
SQLITE_DEFAULT="/app/database/database.sqlite"

# When started as root, fix perms and arrange to run app commands as `app`.
AS_APP=""
if [ "$(id -u)" = "0" ]; then
    mkdir -p \
        storage/framework/cache storage/framework/sessions storage/framework/views \
        storage/logs storage/app/public bootstrap/cache
    if [ "${DB_CONNECTION:-}" = "sqlite" ]; then
        mkdir -p "$(dirname "${DB_DATABASE:-$SQLITE_DEFAULT}")"
    fi
    chown -R app:app storage bootstrap/cache 2>/dev/null || true
    [ "${DB_CONNECTION:-}" = "sqlite" ] && chown -R app:app "$(dirname "${DB_DATABASE:-$SQLITE_DEFAULT}")" 2>/dev/null || true
    AS_APP="gosu app"
fi

run() { $AS_APP "$@"; }

if [ "${DB_CONNECTION:-}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-$SQLITE_DEFAULT}"
    if [ ! -f "$DB_FILE" ]; then
        run touch "$DB_FILE"
        echo "Created sqlite database at $DB_FILE"
    fi
fi

wait_tcp() {
    host="$1"; port="$2"; name="$3"; i=0
    echo "Waiting for ${name} (${host}:${port})..."
    until (exec 3<>"/dev/tcp/${host}/${port}") 2>/dev/null; do
        i=$((i + 1))
        if [ "$i" -ge 60 ]; then echo "  timed out waiting for ${name}"; return 1; fi
        sleep 1
    done
    exec 3>&- 2>/dev/null || true
    echo "  ${name} is up"
}

[ "${DB_CONNECTION:-}" = "pgsql" ] && wait_tcp "${DB_HOST:-postgres}" "${DB_PORT:-5432}" "PostgreSQL"
[ "${DB_CONNECTION:-}" = "mysql" ] && wait_tcp "${DB_HOST:-mysql}" "${DB_PORT:-3306}" "MySQL"

uses_redis=false
for v in "${SESSION_DRIVER:-}" "${CACHE_STORE:-}" "${QUEUE_CONNECTION:-}" "${BROADCAST_CONNECTION:-}"; do
    [ "$v" = "redis" ] && uses_redis=true
done
[ "$uses_redis" = true ] && wait_tcp "${REDIS_HOST:-redis}" "${REDIS_PORT:-6379}" "Redis"

if { [ "$ROLE" = "app" ] || [ "$ROLE" = "all" ]; } && [ "${RUN_MIGRATIONS:-true}" != "false" ]; then
    echo "==> Running migrations"
    run php artisan migrate --force

    echo "==> Running onboarding (idempotent)"
    run php artisan app:install --no-interaction ${INSTALL_FLAGS:-}

    run php artisan storage:link 2>/dev/null || true
fi

echo "==> Optimising caches"
run php artisan optimize
run php artisan filament:optimize || true

# Single-container mode: supervisord stays root (to own stdout) and spawns the
# web/queue/scheduler programs as the `app` user (see supervisord.conf).
if [ "$ROLE" = "all" ]; then
    echo "==> Starting supervisord (web + queue + scheduler)"
    exec supervisord -c /etc/supervisor/supervisord.conf
fi

# Single-process roles run as the app user directly (inherits stdout — fine).
exec $AS_APP "$@"
