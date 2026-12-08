# Installer Kitcho directement sur un VPS (sans Docker)

Kitcho tourne comme n'importe quelle application PHP : le serveur web Apache du VPS sert le dossier du dépôt, la base est un MariaDB local. Les données du NAS sont reprises par un export SQL, et `https://kitcho.aliocha.xyz` pointe ensuite vers le VPS.

Fichiers fournis dans [`ovh/`](ovh/) : [`kitcho.apache.conf`](ovh/kitcho.apache.conf) (hôte virtuel), [`deploy.sh`](ovh/deploy.sh) (mise à jour), [`backup.sh`](ovh/backup.sh) (sauvegarde quotidienne).

Les commandes supposent Debian/Ubuntu (Ubuntu 24.04 : PHP 8.3, MariaDB 10.11 ou MySQL 8). Kitcho fonctionne avec l'un comme avec l'autre. Il faut **PHP ≥ 8.1** avec `pdo_mysql`, `mbstring`, `curl`, `dom` et `ctype`.

## 1. Vérifier ce qui est déjà installé

```bash
php -v                                    # ≥ 8.1
php -m | grep -E "pdo_mysql|mbstring|curl|dom|ctype"
apache2 -v ; apachectl -M | grep -E "rewrite|headers|php|proxy_fcgi"
mariadb --version
```

Ce qui manque s'installe ainsi (si PHP tourne déjà via PHP-FPM sur ce serveur, gardez-le et n'ajoutez que les extensions `php-*`) :

```bash
sudo apt install git mariadb-server libapache2-mod-php php-mysql php-mbstring php-curl php-xml
```

Si plusieurs sites tournent déjà sur ce serveur, Kitcho n'y touche pas : il ajoute seulement un hôte virtuel.

## 2. Base de données

```bash
sudo mysql <<'SQL'      # ou : sudo mysql -u root -p  si root a un mot de passe
CREATE DATABASE kitcho CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kitcho'@'localhost' IDENTIFIED BY 'MOT-DE-PASSE-A-CHOISIR';   -- MySQL 8 impose souvent majuscules, minuscules, chiffre et symbole
GRANT ALL ON kitcho.* TO 'kitcho'@'localhost';
SQL
```

## 3. Le code

Le dépôt est privé : donnez au VPS une clé de **lecture seule** (clé de déploiement).

```bash
ssh-keygen -t ed25519 -f ~/.ssh/kitcho_deploy -N "" -C "vps-kitcho"
cat ~/.ssh/kitcho_deploy.pub     # à ajouter sur GitHub : dépôt → Settings → Deploy keys (sans droit d'écriture)
printf 'Host github.com\n  IdentityFile ~/.ssh/kitcho_deploy\n  IdentitiesOnly yes\n' >> ~/.ssh/config
```

```bash
sudo mkdir -p /var/www/kitcho && sudo chown $USER:www-data /var/www/kitcho
git clone git@github.com:ali0cha/kitcho.git /var/www/kitcho
cd /var/www/kitcho
cp config.sample.php config.php
nano config.php          # db.user = kitcho, db.name = kitcho, db.pass = le mot de passe ci-dessus, allow_registration = false
chmod 640 config.php && chgrp www-data config.php
chmod -R g+rX .
ovh/deploy.sh            # met à jour, crée/migre les tables et écrit le fichier VERSION
```

**Sessions** (indispensable pour « se souvenir de moi pendant 30 jours ») : sur Ubuntu/Debian, le nettoyage système supprime les sessions PHP inactives depuis ~24 min dans `/var/lib/php/sessions`. Donnez à Kitcho son propre dossier :

```bash
sudo install -d -o www-data -g www-data -m 700 /var/lib/kitcho/sessions
sed -i "s|'timezone'\(.*\)|'timezone'\1\n        'session_path' => '/var/lib/kitcho/sessions',|" /var/www/kitcho/config.php
```

(ou ajoutez à la main `'session_path' => '/var/lib/kitcho/sessions',` dans la partie `app` de `config.php`).

`install.php` reste dans le dépôt mais l’hôte virtuel de l’étape 4 le bloque (inutile de le supprimer).

## 4. Hôte virtuel

```bash
sudo cp ovh/kitcho.apache.conf /etc/apache2/sites-available/kitcho.conf
sudo a2enmod rewrite headers && sudo a2ensite kitcho
sudo apachectl configtest && sudo systemctl reload apache2
```

Avant de toucher au DNS, testez le site depuis votre poste :

```bash
curl -s --resolve kitcho.aliocha.xyz:80:IP-DU-VPS http://kitcho.aliocha.xyz/version
```

## 5. Reprendre les données du NAS

Dans le *Shell* TrueNAS (le nom du conteneur se trouve avec `sudo docker ps | grep db`) :

```bash
sudo docker exec NOM-DU-CONTENEUR-DB sh -c 'mariadb-dump --single-transaction -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > kitcho.sql
```

Copiez `kitcho.sql` sur le VPS (`scp`), puis :

```bash
grep -c uca1400 kitcho.sql                     # doit afficher 0 ; sinon : sed -i 's/utf8mb4_uca1400_ai_ci/utf8mb4_unicode_ci/g' kitcho.sql
sudo mariadb kitcho < kitcho.sql
cd /var/www/kitcho && php bin/migrate.php      # « Schéma à jour »
```

(L'image du NAS utilise MariaDB 11, le VPS en a peut-être une version plus ancienne : le `grep` repère le seul réglage qui pourrait poser problème.)

Les sessions ne sont pas transférées : chacun devra se reconnecter une fois.

## 6. Basculer le sous-domaine et le HTTPS

1. **La veille** : baissez le TTL de `kitcho.aliocha.xyz` à 300 s chez votre registrar.
2. Refaites l'export du NAS et l'import (étape 5) juste avant la bascule, pour ne perdre aucune coche ni aucun menu.
3. Changez l'enregistrement `A` vers l'IP du VPS. **Changez ou supprimez aussi l'enregistrement `AAAA`** s'il pointe vers votre box : sinon une partie des appareils continuerait d'aller sur le NAS.
4. Dès que le DNS répond, obtenez le certificat :

```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d kitcho.aliocha.xyz
```

Certbot ajoute le HTTPS, la redirection depuis le HTTP et le renouvellement automatique. Kitcho détecte seul le HTTPS (cookie `Secure`, en-tête HSTS) : rien à régler. Le NAS ayant envoyé un HSTS d'un an, les navigateurs refusent le HTTP simple : le site est donc inaccessible entre la bascule du DNS et l'obtention du certificat. C'est l'affaire de quelques minutes, d'où l'intérêt de lancer `certbot` tout de suite.

5. Vérifiez : `bin/check_deploy.sh https://kitcho.aliocha.xyz` (depuis une copie du dépôt).
6. Gardez le NAS allumé une semaine en secours, puis arrêtez l'application et fermez la redirection des ports 80/443 de votre box.

Sur les téléphones où Kitcho est installé, ouvrez l'appli une fois en ligne et reconnectez-vous.

## 7. Mettre à jour

Après un merge sur `main` :

```bash
/var/www/kitcho/ovh/deploy.sh
```

Le script récupère le code (`git pull --ff-only`), met la base à jour (`bin/migrate.php`) et écrit le numéro de version affiché dans *Profil → À propos*. Aucun redémarrage n'est nécessaire.

### Déploiement automatique (GitHub Actions)

Le workflow [`deploy.yml`](.github/workflows/deploy.yml) lance `deploy.sh` sur le VPS à chaque push sur `main`. Il est ignoré tant que les secrets ci-dessous manquent. Mise en place, une seule fois, **depuis votre PC** (remplacez `UTILISATEUR` et `VPS`) :

```bash
# 1. Une clé réservée au déploiement, sans phrase de passe
ssh-keygen -t ed25519 -N "" -C github-deploy-kitcho -f ~/kitcho_deploy

# 2. Sur le VPS, cette clé ne peut lancer QUE deploy.sh (pas de shell, pas de redirection)
ssh UTILISATEUR@VPS "echo 'command=\"/var/www/kitcho/ovh/deploy.sh\",restrict $(cat ~/kitcho_deploy.pub)' >> ~/.ssh/authorized_keys"

# 3. Les secrets du dépôt (ou à la main : GitHub → Settings → Secrets and variables → Actions)
gh secret set VPS_HOST  -R ali0cha/kitcho --body "VPS"
gh secret set VPS_USER  -R ali0cha/kitcho --body "UTILISATEUR"
gh secret set VPS_SSH_KEY -R ali0cha/kitcho < ~/kitcho_deploy
ssh-keyscan -t ed25519 VPS | gh secret set VPS_KNOWN_HOSTS -R ali0cha/kitcho
gh variable set KITCHO_URL -R ali0cha/kitcho --body "https://kitcho.aliocha.xyz"   # facultatif : vérifie /version après coup

# 4. La clé privée est maintenant dans GitHub : on la retire du PC
rm ~/kitcho_deploy ~/kitcho_deploy.pub
```

Si SSH écoute sur un autre port que 22 : `gh secret set VPS_PORT -R ali0cha/kitcho --body "2222"` (et `ssh-keyscan -p 2222`).
Test : GitHub → *Actions* → *Déploiement OVH* → *Run workflow*. Pour couper l'accès : supprimez la ligne `github-deploy-kitcho` de `~/.ssh/authorized_keys` sur le VPS.

## 8. Sauvegardes

```bash
printf '[client]\nuser=kitcho\npassword=LE-MOT-DE-PASSE\n' | sudo tee /root/.kitcho-backup.cnf >/dev/null && sudo chmod 600 /root/.kitcho-backup.cnf
sudo crontab -e      # puis ajouter :
17 3 * * * /var/www/kitcho/ovh/backup.sh
```

Les exports vont dans `/var/backups/kitcho` (14 jours). Copiez-les régulièrement **hors du VPS** (par exemple vers le NAS, qui peut garder ce rôle) : une sauvegarde sur la même machine ne protège pas de la perte du serveur. Pour restaurer : `gunzip -c fichier.sql.gz | sudo mariadb kitcho`.

## Commandes utiles

```bash
sudo tail -f /var/log/apache2/error.log
cd /var/www/kitcho && php bin/reset_password.php votre@email
cd /var/www/kitcho && php bin/enrich_recipes.php 1 --dry-run
```
