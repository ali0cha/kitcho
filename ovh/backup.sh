#!/bin/sh
# Sauvegarde quotidienne de la base, gardée 14 jours. À lancer par le cron de root (voir OVH.md).
# Identifiants dans /root/.kitcho-backup.cnf (droits 600), au format :
#   [client]
#   user=kitcho
#   password=LE-MOT-DE-PASSE
set -eu
umask 077
DEST=/var/backups/kitcho
mkdir -p "$DEST"
OUT="$DEST/kitcho-$(date +%F).sql.gz"
mysqldump --defaults-extra-file=/root/.kitcho-backup.cnf --single-transaction --no-tablespaces kitcho | gzip > "$OUT.tmp"
mv "$OUT.tmp" "$OUT"
find "$DEST" -name 'kitcho-*.sql.gz' -mtime +14 -delete
