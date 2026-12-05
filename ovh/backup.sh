#!/bin/sh
# Sauvegarde quotidienne de la base, gardée 14 jours. À lancer par le cron de root (voir OVH.md).
set -eu
DEST=/var/backups/kitcho
mkdir -p "$DEST"
OUT="$DEST/kitcho-$(date +%F).sql.gz"
mariadb-dump --single-transaction kitcho | gzip > "$OUT.tmp"
mv "$OUT.tmp" "$OUT"
find "$DEST" -name 'kitcho-*.sql.gz' -mtime +14 -delete
