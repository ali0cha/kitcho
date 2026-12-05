#!/bin/sh
# Sauvegarde quotidienne de la base, gardée 14 jours. À lancer depuis cron (voir OVH.md).
set -eu
cd /opt/kitcho
DEST=/var/backups/kitcho
mkdir -p "$DEST"
OUT="$DEST/kitcho-$(date +%F).sql.gz"
docker compose exec -T db sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' | gzip > "$OUT.tmp"
mv "$OUT.tmp" "$OUT"
find "$DEST" -name 'kitcho-*.sql.gz' -mtime +14 -delete
