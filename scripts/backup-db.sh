#!/usr/bin/env bash
# Aarem database backup — no credentials hardcoded; reads .env values
# passed in the environment (export them or use your host's cron env).
# Usage:
#   DB_CONNECTION=pgsql DB_HOST=... DB_DATABASE=... DB_USERNAME=... \
#   DB_PASSWORD=... ./scripts/backup-db.sh /path/to/backups
set -euo pipefail

OUT_DIR="${1:-./backups}"
mkdir -p "$OUT_DIR"
STAMP="$(date +%Y%m%d-%H%M%S)"
CONNECTION="${DB_CONNECTION:-mysql}"

case "$CONNECTION" in
  pgsql)
    : "${DB_HOST:?set DB_HOST}" "${DB_DATABASE:?set DB_DATABASE}" "${DB_USERNAME:?set DB_USERNAME}"
    PGPASSWORD="${DB_PASSWORD:-}" pg_dump \
      -h "$DB_HOST" -p "${DB_PORT:-5432}" -U "$DB_USERNAME" \
      --no-owner --no-privileges "$DB_DATABASE" \
      | gzip > "$OUT_DIR/aarem-$STAMP.sql.gz"
    ;;
  mysql)
    : "${DB_HOST:?set DB_HOST}" "${DB_DATABASE:?set DB_DATABASE}" "${DB_USERNAME:?set DB_USERNAME}"
    MYSQL_PWD="${DB_PASSWORD:-}" mysqldump \
      -h "$DB_HOST" -P "${DB_PORT:-3306}" -u "$DB_USERNAME" \
      --single-transaction --routines "$DB_DATABASE" \
      | gzip > "$OUT_DIR/aarem-$STAMP.sql.gz"
    ;;
  sqlite)
    cp "${DB_DATABASE:-database/database.sqlite}" "$OUT_DIR/aarem-$STAMP.sqlite"
    gzip -f "$OUT_DIR/aarem-$STAMP.sqlite"
    ;;
  *)
    echo "Unknown DB_CONNECTION: $CONNECTION" >&2; exit 1 ;;
esac

# Keep the last 14 backups.
ls -1t "$OUT_DIR"/aarem-*.gz 2>/dev/null | tail -n +15 | xargs -r rm -f
echo "Backup written to $OUT_DIR (stamp $STAMP)"
