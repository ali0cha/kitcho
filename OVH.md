# Installer Kitcho sur un VPS OVH

Même image Docker que sur TrueNAS (`ghcr.io/ali0cha/kitcho`, construite par GitHub Actions), avec en plus **Caddy** pour le HTTPS automatique (Let's Encrypt) à la place de Nginx Proxy Manager. Fichiers : [`ovh/compose.yaml`](ovh/compose.yaml), [`ovh/Caddyfile`](ovh/Caddyfile), [`ovh/.env.example`](ovh/.env.example), [`ovh/backup.sh`](ovh/backup.sh).

## 1. Commander et préparer le VPS

1. Offre **VPS** OVH (1 vCore / 2 Go suffisent), image **Ubuntu 24.04**, datacenter en Europe (Gravelines ou Roubaix), clé SSH ajoutée à la commande. Option « Sauvegarde automatique » recommandée.
2. Connexion, mises à jour et pare-feu :

```bash
ssh ubuntu@IP-DU-VPS
sudo apt update && sudo apt -y upgrade
sudo apt -y install ufw unattended-upgrades
sudo ufw allow OpenSSH && sudo ufw allow 80,443/tcp && sudo ufw --force enable
```

3. Docker (dépôt officiel) :

```bash
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER && newgrp docker
```

## 2. Déployer

```bash
sudo mkdir -p /opt/kitcho && sudo chown $USER /opt/kitcho && cd /opt/kitcho
# copiez ici compose.yaml, Caddyfile, .env.example et backup.sh (dossier ovh/ du dépôt)
cp .env.example .env && chmod 600 .env
sed -i "s/^DB_PASS=.*/DB_PASS=$(openssl rand -hex 24)/" .env
docker compose up -d
```

Au premier démarrage, l'application crée ses tables toute seule. Pour tester avant de basculer le DNS, mettez temporairement `DOMAIN=:80` dans `.env` (HTTP simple, sans certificat), puis remettez le vrai nom.

## 3. Reprendre les données du NAS

Export complet (comptes, foyers, recettes, menus) depuis le shell TrueNAS :

```bash
sudo docker exec NOM-DU-CONTENEUR-DB sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > kitcho.sql
```

Copiez `kitcho.sql` sur le VPS (`scp`), puis :

```bash
cd /opt/kitcho
docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < kitcho.sql
docker compose restart kitcho
```

Refaites l'export juste avant la bascule pour ne perdre aucune coche ni aucun menu. Les sessions ne sont pas transférées : tout le monde devra se reconnecter une fois.

## 4. Basculer

1. **La veille** : baissez le TTL de l'enregistrement DNS `kitcho.aliocha.xyz` à 300 s.
2. Dernier export du NAS, import sur le VPS (étape 3).
3. Changez l'enregistrement `A` vers l'IP du VPS. **Supprimez ou changez aussi l'enregistrement `AAAA`** s'il pointe vers votre box, sinon une partie des appareils continuerait d'aller sur le NAS.
4. Dans la minute qui suit, Caddy obtient le certificat. Vérifiez : `bin/check_deploy.sh https://kitcho.aliocha.xyz`.
5. Gardez le NAS allumé une semaine en secours, puis arrêtez l'application et fermez la redirection des ports 80/443 sur la box.

Sur les téléphones où Kitcho est installé, ouvrez l'appli une fois en ligne et reconnectez-vous : le service worker et les pages gardées se mettent à jour.

## 5. Mettre à jour

Même principe que sur le NAS : après un `git push` et un workflow vert,

```bash
cd /opt/kitcho && docker compose pull && docker compose up -d
```

(`KITCHO_TAG=1.0.1` dans `.env` pour épingler une version.) La base n'est pas touchée, les tables sont mises à jour au démarrage.

## 6. Sauvegardes

```bash
sudo crontab -e   # puis ajouter :
17 3 * * * /opt/kitcho/backup.sh
```

Les exports vont dans `/var/backups/kitcho` (14 jours). Copiez-les régulièrement **hors du VPS** (par exemple `scp`/`rsync` vers le NAS, qui peut garder ce rôle) : une sauvegarde sur la même machine ne protège pas de la perte du serveur.

## Commandes utiles

```bash
docker compose logs -f kitcho                 # journaux de l'application
docker compose exec kitcho php bin/reset_password.php votre@email
docker compose exec kitcho php bin/enrich_recipes.php 1 --dry-run
```
