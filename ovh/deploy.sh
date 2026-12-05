#!/bin/sh
# Met le VPS à la version de la branche suivie : ovh/deploy.sh depuis n'importe où.
set -eu
cd "$(dirname "$0")/.."
git pull --ff-only
php bin/migrate.php
# Version affichée dans Profil → À propos et sur /version (lue par bin/check_deploy.sh).
printf '%s\n%s\n' "$(git rev-parse HEAD)" "$(date -u +%Y-%m-%dT%H:%M:%SZ)" > VERSION
echo "Kitcho à jour : $(git rev-parse --short HEAD)"
