#!/usr/bin/env bash
# Database backups. "loop" (the backup container) makes one a day; "now" makes one and prints its name.
set -euo pipefail

dump() {
  local name="$1"
  # Written under a temporary name first, so a half-finished file never looks like a backup.
  mysqldump -hdb -uunicircle --single-transaction --no-tablespaces unicircle | gzip > "/backups/.$name.tmp"
  mv "/backups/.$name.tmp" "/backups/$name"
}

if [ "${1:-loop}" = now ]; then
  name="unicircle-$(date +%Y-%m-%d-%H%M%S).sql.gz"
  dump "$name"
  echo "$name"
  exit 0
fi

while true; do
  today="unicircle-daily-$(date +%Y-%m-%d).sql.gz"
  if [ ! -f "/backups/$today" ]; then
    dump "$today" && echo "Backup saved: $today"
    ls -1t /backups/unicircle-daily-*.sql.gz | tail -n +15 | xargs -r rm --
  fi
  sleep 1800
done
