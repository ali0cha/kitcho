# Kitcho — planning de repas, courses et foyers partagés

Application PHP 8.1+ / MySQL (ou MariaDB), sans framework ni dépendance : on dépose les fichiers sur l'hébergement et c'est parti.

## Page d'accueil publique

Un visiteur non connecté arrive sur une **page de présentation** (`/`) : accroche, maquette animée de la liste de courses, « comment ça marche » en trois temps, aperçu de la semaine, atouts, questions fréquentes et appel à l'inscription. Si `ALLOW_REGISTRATION` est à `false`, les boutons deviennent « Se connecter » et la page précise que l'inscription se fait sur invitation. Elle est indexable (métadonnées, Open Graph, image de partage `assets/og-image.png`) ; `robots.txt` ne laisse accessible que cette page. Un utilisateur connecté qui ouvre `/` est redirigé vers sa semaine.

## Importer une recette depuis un lien

*Recettes → Importer un lien* : collez l'adresse d'une recette (Marmiton, CuisineAZ, Cuisine Actuelle, Journal des Femmes, HelloFresh, blogs…). Dans l'esprit de l'import par URL de [Mealie](https://github.com/mealie-recipes/mealie), Kitcho lit les **données structurées schema.org** de la page (JSON-LD, puis microdonnées), avec un repli sur le texte de la page (titres « Ingrédients » / « Préparation ») pour les sites qui n'en ont pas. Il récupère le titre, les ingrédients, **les étapes**, les durées, les portions, la description et devine la catégorie.

- **Aperçu avant enregistrement** : le formulaire s'affiche prérempli ; rien n'est ajouté tant que vous n'avez pas validé. Les avertissements (aucune étape trouvée, lecture approximative, recette déjà présente) sont affichés.
- **Nettoyage pour le français** : entités HTML, numéros d'étapes (« 1. », « Étape 2 : »), quantités (« 1 ½ c. à soupe », « une pincée de sel », « 2 à 3 gousses d'ail », « Farine (250 g) », « feta bio 200 g »), durées ISO 8601, portions (« Pour 6 personnes »), pages en ISO-8859-1, liens sans paramètres de suivi.
- **Recette existante avec un lien** : sa fiche propose « Récupérer depuis le lien » pour ajouter les étapes et ingrédients manquants, sans jamais écraser ce que vous avez saisi.
- **En masse** : `php bin/enrich_recipes.php <foyer> --dry-run` (puis sans `--dry-run`) complète toutes les recettes qui ont un lien et pas d'étapes (Docker : `docker compose exec app php bin/enrich_recipes.php 1`). Pause de 2 s entre deux pages.
- **Sécurité** : seules les adresses `http(s)` publiques (ports 80/443) sont lues ; le réseau interne, `localhost` et les adresses réservées sont refusés, y compris après redirection ; l'adresse IP vérifiée est utilisée pour la connexion, la taille (3 Mo) et la durée (25 s) sont plafonnées, et 15 imports par 10 minutes sont autorisés par session. Les photos ne sont pas copiées.
- Limites : un site qui bloque les robots ou construit sa page en JavaScript sans données structurées ne pourra pas être lu (Kitcho le dit) ; la page d'un site en néerlandais est importée telle quelle.

## Design

L'interface suit le système de design Kitcho (fond crème, basilic pour agir, tomate pour les favoris, beurre pour « aujourd'hui », titres en serif, motif vichy) : jetons et composants dans `assets/kitcho.css`, mise en page dans `assets/style.css`, guide complet dans [DESIGN.md](DESIGN.md). Mode clair et sombre automatiques, navigation par onglets en bas sur mobile, aucune ressource externe.

## Application installable (PWA)

Kitcho s'installe comme une vraie application : **icône sur l'écran d'accueil, sans barre d'adresse** (manifeste `standalone` : la barre d'état du téléphone, avec l'heure et les notifications, reste visible ; l'en-tête de l'appli reste fixé en haut), et un **service worker** qui garde les fichiers statiques et les dernières pages consultées. Hors connexion, la liste de courses, la semaine, etc. restent lisibles, et les coches faites sans réseau sont envoyées au retour de la connexion. Les pages gardées sont effacées à la déconnexion ; une page portant un message, la connexion et les exports ne sont jamais mis en cache.

Il faut servir l'application en **HTTPS** (sauf `localhost`) : voir [TRUENAS.md](TRUENAS.md), section « Publier sur Internet en HTTPS ». Le manifeste (`/manifest.webmanifest`) et le service worker (`/sw.js`) sont générés par PHP pour suivre le dossier d'installation ; les icônes sont dans `assets/icons/`.

## Fonctionnalités

- **Premiers pas (onboarding)** : au premier lancement, une carte d'accueil sur la page Semaine explique le principe (recettes → menu → courses) et propose l'étape suivante. Les étapes se cochent toutes seules : recettes ajoutées, ingrédients saisis, premier menu, liste de courses ouverte, foyer invité (propriétaires), application installée en plein écran. La carte se masque (croix) et se rouvre depuis le profil ; un membre invité dans un foyer déjà rempli ne voit que les étapes qui le concernent.

- **Comptes** : inscription, connexion, changement de mot de passe, limitation des tentatives de connexion, protection CSRF.
  - **Se souvenir de moi** : la page de connexion propose « Se souvenir de moi pendant 30 jours » (cochée par défaut). Cochée, le cookie dure 30 jours et se prolonge à chaque visite ; décochée (appareil partagé), la session s'arrête à la fermeture du navigateur ou après 12 h d'inactivité. Les sessions ouvertes avant l'existence de l'option restent mémorisées.
  - **Thème clair / sombre** : *Mon profil → Apparence* propose Automatique (suit l'appareil), Clair ou Sombre. Le choix est mémorisé sur l'appareil (localStorage) et appliqué avant l'affichage, sans clignotement.
  - **Appareils connectés** : *Mon profil → Appareils connectés* liste les appareils sur lesquels le compte est ouvert (navigateur, système, dernière activité, durée de la session). Chacun peut être déconnecté à distance, ou tous les autres d'un coup ; l'appareil déconnecté est renvoyé à la page de connexion dès sa prochaine requête. Table `user_sessions`, créée automatiquement ; les sessions ouvertes avant la mise à jour apparaissent dans la liste dès leur prochaine visite.
  - **Dossier de sessions** : sur Debian/Ubuntu, le nettoyage système (`phpsessionclean`) supprime les sessions inactives depuis ~24 min dans le dossier PHP par défaut, ce qui annule les 30 jours. Renseignez `app.session_path` dans `config.php` (ou la variable `SESSION_PATH`) : Kitcho garde alors ses sessions dans son propre dossier. Inutile avec l'image Docker.
- **Foyers (« households »)** : un utilisateur peut appartenir à plusieurs foyers et basculer de l'un à l'autre. Rôles *administrateur* / *membre*.
  - **Lien d'invitation** : `…/join/<jeton>`, durée 1 j / 7 j / 30 j / illimitée, usage unique ou multiple, désactivable à tout moment. La personne invitée crée son compte (ou se connecte) et rejoint le foyer automatiquement.
  - Les administrateurs nomment/retirent des membres, renomment le foyer, règlent le nombre de portions par défaut, suppriment le foyer.
- **Recettes** (propres au foyer) : catégorie, lien, notes, portions, favori, ingrédients saisis en texte libre (`200 g pâtes`, `2 oignons`, `1/2 c. à café de sel`…). Le rayon du magasin est deviné, ou forcé avec `; Crèmerie`.
  - **Recherche** : la liste se **filtre pendant la frappe** (sans accents ni majuscules, plusieurs mots possibles) et se combine avec le filtre par catégorie et le filtre « De saison ».
  - **Étapes de préparation** numérotées (avec intertitres « # Pour la pâte »), temps de préparation / cuisson / total.
  - **Quantités adaptables** : sur la fiche, le sélecteur « Pour N personnes » (− / + ou saisie, de 1 à 30) recalcule les ingrédients à partir des portions de la recette ; il part du nombre de personnes du foyer, s'arrondit comme en cuisine (½, ¼, 1 ½ gousses ; 1 500 g → 1,5 kg ; 500 ml pour ½ l), reste dans l'adresse (`?p=3`, partageable) et préremplit « Planifier ». Sans JavaScript, les liens − / + fonctionnent aussi.
  - **Saison automatique** : Kitcho compare les fruits et légumes frais de chaque recette à un calendrier de saison belge (`src/seasons.php`, modifiable). Chaque recette est « de saison », « en partie de saison » ou « hors saison » pour le mois en cours (pastille dans la liste, filtre « De saison en… », tri « De saison d'abord »). La fiche explique pourquoi (« hors saison : tomate, de mai à oct. ») et montre les 12 mois d'un coup d'œil. Les produits importés toute l'année (banane, avocat, citron…), les conserves, surgelés et produits secs ne comptent pas ; une soupe sans légume frais est considérée de saison en hiver, une salade en été. On peut aussi cocher les mois à la main dans la recette, ce qui remplace le calcul. Pour vérifier le calcul sur vos recettes : `docker compose exec app php bin/season_report.php 1` (lecture seule ; `--mois=7` pour un autre mois).
  - **Recettes publiques** : cochez « Recette publique » dans une recette pour la partager avec les autres foyers de la même installation de Kitcho. Ils la trouvent dans *Recettes* en cochant « Afficher les recettes publiques », la consultent en lecture seule (avec le nom du foyer, les ingrédients, les étapes et le lien ; vos notes restent privées) et peuvent l'« Ajouter à mes recettes » pour en avoir une copie indépendante, modifiable et planifiable. Décocher l'option retire la recette de la vitrine sans toucher aux copies déjà faites ; seul le foyer propriétaire peut modifier ou supprimer l'original.
  - **Export / import** d'un fichier JSON (recettes, ingrédients et étapes) pour sauvegarder ou transférer vers une autre installation, sans doublons. L'état « publique » et les mois de saison choisis à la main ne sont pas exportés. Voir aussi « Importer une recette depuis un lien » plus haut.
- **Calendrier** : vue mois et vue semaine (déjeuner / dîner, portions par repas, notes, déplacement d'un repas à une autre date, repas « libres »).
  - **Semaine en cours** : les jours déjà écoulés sont regroupés dans un volet replié « Jours écoulés » (ouvert d'un tap, ou depuis la bande des jours), pour que le jour actuel reste en haut de l'écran. Les semaines passées ou futures s'affichent en entier.
  - **Déplacer un repas** (Modifier → date / moment, ou **Reporter au lendemain**) : si le créneau visé a déjà un repas, la suite ininterrompue de repas du même moment (déjeuner ou dîner) est décalée d'un jour, jusqu'au premier jour libre. Les repas de l'autre moment ne bougent pas. **Intervertir deux jours** : le bouton « Échanger » d'un jour (ou, à la souris, glisser l'en-tête d'un jour sur un autre) échange tous leurs repas ; un jour vide reçoit simplement les repas de l'autre. Les deux jours ressortent brièvement après l'échange, et refaire le même échange annule.
  - **Abonnement ICS** : un lien secret par foyer (`/cal/<jeton>.ics`) permet de suivre les repas dans Google Agenda, Apple Calendrier, Outlook, Thunderbird… Chaque repas devient un événement (déjeuner 12 h, dîner 19 h, sans bloquer la disponibilité) avec le nombre de personnes, la note, le lien de la recette et les ingrédients recalculés. Le lien se régénère ou se désactive depuis la page Calendrier ; il n'exige pas de connexion, donc ne le partagez qu'avec les personnes du foyer.
  - **Saisie d'un repas par un simple champ texte avec autocomplétion** : si le texte correspond à une recette (accents, pluriels et « de/du/la » ignorés, abréviations et petites fautes tolérées, ex. « pâtes bolo » → *Pâtes bolognaise*), elle est utilisée. Sinon, **la recette est créée automatiquement** (catégorie devinée, sans ingrédients) — sauf si un plat qui y ressemble déjà (ex. « Pizza » pour *Pizza maison*) : le repas reste alors libre et l'appli vous indique la recette proche. Les libellés qui ne sont pas des plats (« Restaurant », « Restes », « Chez Marie », « Cantine »…) restent des repas libres.
- **Génération du menu de la semaine** : choisissez les jours, l'app propose des plats variés. **La diversité passe avant tout et n'est jamais désactivable** (`src/diversity.php`) : pas deux recettes dont les noms se ressemblent (« Poulet curry » et « Poulet rôti », « Pâtes carbonara » et « Pâtes bolognaise »), pas plus de deux fois la même famille d'ingrédients dans la semaine (volaille, bœuf, porc, poisson, pâtes, riz, céréales, légumineuses… ; trois pour les pommes de terre), pas les mêmes ingrédients vedettes d'un repas à l'autre, et un ordre des jours qui évite que deux plats voisins se ressemblent. Les repas déjà prévus et ceux des jours voisins (semaine précédente et suivante) comptent aussi. Viennent ensuite, pour départager : les plats récents sont évités, les favoris et les recettes de saison sont privilégiés, une catégorie n'est pas répétée à l'excès et un minimum de repas végétariens est garanti. Si votre liste de recettes est trop restreinte pour tout varier, le menu est quand même rempli et l'app vous le dit. Bouton ↻ pour changer un plat (le remplaçant ne ressemble pas aux autres). « Copier la semaine précédente » disponible.
- **Liste de courses hebdomadaire** : ingrédients agrégés (même article = additionné, kg/g et l/cl/ml convertis), adaptés au nombre de portions de chaque repas, rangés par rayon, **chaque article ajouté automatiquement indique d'où il vient : le plat et le(s) jour(s) où il est au menu** (« Pâtes bolognaise · mar. 10 nov., sam. 14 nov. »), avec le nom du foyer en tête de liste, dans le texte copié et sur la page partagée ; les recettes sans ingrédients et les repas libres sont signalés avec leur jour ; cases à cocher sans rechargement, **mode magasin** plein écran (un rayon à la fois, grosses cibles), articles ajoutés à la main, copie en texte, impression.
  - **Pensée pour le magasin, sur téléphone** : toute la ligne est cliquable (grande zone tactile), les articles cochés descendent en bas du rayon et sont barrés, une barre de progression reste visible en haut, chaque rayon est repliable avec son compteur, « Masquer les cochés » et « Écran allumé » (l'écran ne se met pas en veille).
  - **Réseau capricieux** : la coche s'affiche instantanément ; sans réseau elle est conservée et envoyée dès le retour de la connexion.
  - **À plusieurs en même temps** : si une autre personne du foyer coche un article, votre liste se met à jour toute seule (toutes les ~12 s).
- **Menus partagés** : tous les membres du foyer voient et modifient le même planning. En plus, un **lien de partage en lecture seule** (menu + courses d'une semaine) peut être créé pour quelqu'un hors du foyer.

## Installation sur TrueNAS

Voir [TRUENAS.md](TRUENAS.md) : l'image est publiée automatiquement par GitHub Actions et se déploie avec un simple YAML à coller (fichier [`truenas/compose.yaml`](truenas/compose.yaml)).

## Installation sur un VPS (sans Docker)

Voir [OVH.md](OVH.md) : Apache + PHP + MariaDB, reprise des données d'une autre installation, HTTPS avec Certbot, mise à jour par `ovh/deploy.sh` et sauvegardes.

## Installation avec Docker Compose

```bash
cp .env.example .env        # puis changez au minimum DB_PASS
docker compose up -d --build
```

L'application est alors disponible sur http://localhost:8080 (port modifiable avec `APP_PORT`). Créez votre compte sur `/register`.

- Deux services : `app` (PHP 8.3 + Apache, `mod_rewrite` activé) et `db` (MariaDB 11, données dans le volume `db_data`).
- Le schéma SQL est créé par l'application elle-même au démarrage (`bin/migrate.php`, idempotent) ; aucune étape d'installation web (`install.php` est retiré de l'image).
- La configuration se fait par variables d'environnement (`.env`) : `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_NAME`, `ALLOW_REGISTRATION`, `APP_DEBUG`, `TZ`.
- Importer vos recettes : `docker compose exec app php bin/import_recipes.php` (liste les foyers), puis `docker compose exec app php bin/import_recipes.php 1`.
- Sauvegarde : `docker compose exec db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > sauvegarde.sql`
- Mise à jour après modification du code : `docker compose up -d --build`. Pour repartir de zéro (efface les données) : `docker compose down -v`.
- Derrière un reverse proxy HTTPS (Traefik, Caddy, nginx…), transmettez `X-Forwarded-Proto: https` : le cookie de session passe alors en `Secure`. N'exposez pas le port de la base.

## Installation (hébergement OVH mutualisé ou autre)

1. Créez une base MySQL vide depuis le manager de l'hébergeur.
2. Envoyez le contenu du dossier sur le serveur (ici `public_html/menu/`).
3. Ouvrez `https://votre-site/menu/install.php`, saisissez les identifiants de la base : l'installeur crée les tables et écrit `config.php`.
4. **Supprimez `install.php`** du serveur.
5. Créez votre compte sur `/register` : un premier foyer est créé avec.

Alternative manuelle : importez `sql/schema.sql` via phpMyAdmin, copiez `config.sample.php` en `config.php` et renseignez la base.

Prérequis : PHP ≥ 8.1 avec `pdo_mysql` et `mbstring` ; Apache avec `mod_rewrite` (le `.htaccess` fourni protège `src/`, `views/`, `sql/`, `bin/`, `seed/` et `config.php`).

### Options (`config.php`)

| Clé | Rôle |
|---|---|
| `app.allow_registration` | `false` = inscription possible uniquement via un lien d'invitation |
| `app.debug` | affiche les erreurs détaillées (laisser à `false` en production) |
| `app.timezone` | fuseau horaire (défaut `Europe/Brussels`) |

## Compte unique (facultatif)

Kitcho peut proposer « Continuer avec mon compte » à côté de la connexion par mot de passe. Sans réglage, rien ne change.
Il faut un service de comptes compatible : OpenID Connect (code + PKCE), et les adresses `/api/evenements`,
`/api/relier` et `/api/ancien-compte` utilisées par `src/compte_client.php`.

1. Déclarer Kitcho auprès du service, avec l'adresse de retour `https://…/compte/callback` et de déconnexion `https://…/login`.
2. Renseigner `compte.issuer`, `compte.client_id` et `compte.client_secret` dans `config.php` (ou les variables `COMPTE_*`).
3. Lancer régulièrement `php bin/compte_events.php` (cron) : il applique les déconnexions, suppressions et fusions de comptes.
4. Facultatif, quand chacun est passé au compte unique : `'password_login' => false` (ou `COMPTE_PASSWORD_LOGIN=0`) retire la
   connexion et l'inscription par mot de passe Kitcho. Les sessions déjà ouvertes durent jusqu'à leur expiration. Les nouveaux
   venus, invitations comprises, doivent avoir un compte sur le service de comptes. Désactiver le compte unique rétablit les formulaires.

Un utilisateur rattaché n'a plus de mot de passe Kitcho. Quand son compte unique est supprimé, son compte Kitcho
l'est aussi : ses foyers passent au plus ancien membre restant, et un foyer où il était seul est effacé.

## Importer les recettes de votre fichier Excel

`seed/recipes.json` a été généré depuis `Menu.xlsx` : les libellés de la feuille « Feuille 1 » ont été regroupés par plat (variantes d'orthographe fusionnées : « bolo », « pâtes bolognaise », « pates bolo » → *Pâtes bolognaise*), avec leur nombre d'occurrences, et les liens de la feuille « Recettes » ont été ajoutés. Les plats cuisinés au moins 4 fois sont marqués favoris.

En SSH :

```bash
php bin/import_recipes.php            # liste vos foyers et leurs identifiants
php bin/import_recipes.php 1          # importe dans le foyer n° 1 (plats cuisinés ≥ 2 fois + idées jamais testées)
php bin/import_recipes.php 1 --min=1  # importe tout
```

Sans SSH : sur la page *Recettes*, « Importer une liste de plats » accepte un nom par ligne.

Les recettes importées n'ont **pas d'ingrédients** (votre Excel n'en contient pas) : elles sont utilisables dans le calendrier et la génération, mais n'alimentent la liste de courses qu'une fois leurs ingrédients saisis (un ⚠ le signale dans la semaine et la page Courses).

## Version déployée

L'image Docker embarque le commit Git qui l'a construite (fichier `VERSION`, écrit par le workflow GitHub). Elle s'affiche dans *Profil → À propos* et sur `/version`. `bin/check_deploy.sh` compare le dépôt, GitHub, l'image publiée et l'application en ligne ; en local, `GIT_SHA=$(git rev-parse HEAD) docker compose up -d --build` renseigne aussi la version.

## Structure

```
index.php            contrôleur frontal + table des routes
install.php          installeur (à supprimer après usage)
src/                 noyau : db, auth, dates, ingrédients et courses, générateur (planner, diversity),
                     saisons (seasons), étapes (steps), import par lien (recipe_import), schéma auto (schema)
src/controllers/     un fichier par domaine : auth, households, recipes, planning, shopping, onboarding, pwa, compte
views/               gabarits PHP (+ views/partials)
assets/              kitcho.css (design system), style.css, app.js (interactions), scale.js (quantités par personne)
sql/schema.sql       schéma (les colonnes ajoutées plus tard sont migrées par src/schema.php)
bin/                 migrate, compte_events, import_recipes (+ seed/recipes.json), enrich_recipes, season_report, reset_password, check_deploy
docker/, truenas/    image Docker et fichiers d'installation TrueNAS
```

## Limites connues

- Connexion mémorisée **30 jours** sur l'appareil. Les sessions sont gardées dans le conteneur : après une mise à jour de l'image, il faut se reconnecter une fois (les coches non envoyées de la liste de courses sont conservées sur l'appareil et renvoyées après reconnexion).
- La base se met à jour toute seule à l'ouverture de l'application après une mise à jour du code (empreinte du schéma mémorisée dans `.schema_ok`) ; `php bin/migrate.php` fait la même chose à la demande.
- Pas de « mot de passe oublié » par e-mail : l'administrateur du serveur réinitialise un mot de passe avec `php bin/reset_password.php <email>` (voir TRUENAS.md pour Docker).
- Semaine du lundi au dimanche ; la liste de courses porte sur une semaine à la fois.
- L'historique daté de votre Excel n'est pas importé (dates à la semaine, jours inconnus, et trop ancien pour influencer la génération).
