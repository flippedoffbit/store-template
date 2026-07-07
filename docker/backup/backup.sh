#!/usr/bin/env sh
#
# Database backup — used by the `backup` compose service (a scheduled loop) and
# runnable by hand / host cron. Detects the driver from DB_CONNECTION and writes
# a compressed dump to BACKUP_DIR, keeping the most recent BACKUP_KEEP files.
#
# Requires the matching client in PATH: pg_dump (postgres), mysqldump (mysql).
# For sqlite it just gzips the database file.
#
set -eu

DIR="${BACKUP_DIR:-/backups}"
KEEP="${BACKUP_KEEP:-14}"
mkdir -p "$DIR"
ts=$(date +%Y%m%d-%H%M%S)
base="$DIR/store-${ts}"

case "${DB_CONNECTION:-pgsql}" in
    pgsql)
        export PGPASSWORD="${DB_PASSWORD:-${POSTGRES_PASSWORD:-}}"
        pg_dump -h "${DB_HOST:-postgres}" -p "${DB_PORT:-5432}" \
                -U "${DB_USERNAME:-store}" -d "${DB_DATABASE:-store}" \
            | gzip > "${base}.sql.gz"
        ;;
    mysql|mariadb)
        mysqldump -h "${DB_HOST:-mysql}" -P "${DB_PORT:-3306}" \
                  -u "${DB_USERNAME:-store}" -p"${DB_PASSWORD:-}" \
                  "${DB_DATABASE:-store}" \
            | gzip > "${base}.sql.gz"
        ;;
    sqlite)
        gzip -c "${DB_DATABASE:-/app/storage/database.sqlite}" > "${base}.sqlite.gz"
        ;;
    *)
        echo "Unsupported DB_CONNECTION: ${DB_CONNECTION:-}" >&2
        exit 1
        ;;
esac

echo "backup written: ${base}"

# Rotate — keep the newest $KEEP, delete the rest.
ls -1t "$DIR"/store-* 2>/dev/null | tail -n +"$((KEEP + 1))" | xargs -r rm -f
