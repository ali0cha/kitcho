<?php
/** @var string $app */
/** @var string $version */
$d = new DateTimeImmutable($version);
$host = (string) parse_url(abs_url('/'), PHP_URL_HOST);
?>
<link rel="stylesheet" href="<?= e(asset('legal.css')) ?>">
<article class="legal">
    <p class="legal__kicker"><?= e($app) ?></p>
    <h1>Déclaration de confidentialité</h1>
    <p class="legal__date">Version du <?= e($d->format('j') . ' ' . month_name($d) . ' ' . $d->format('Y')) ?></p>

    <div class="legal__sum">
        <p>En bref</p>
        <ul>
            <li>Aucune publicité, aucun outil de mesure d'audience, aucun traceur, aucune revente de données.</li>
            <li>Nous gardons ce dont le service a besoin : votre compte, vos recettes, vos menus et vos listes de courses.</li>
            <li>Les membres de votre foyer voient vos recettes, vos menus et votre adresse e-mail. Les recettes que vous rendez <b>publiques</b> sont visibles de tous les foyers, avec le nom de votre foyer.</li>
            <li>Vous pouvez exporter vos données, les corriger, et demander la suppression de votre compte.</li>
        </ul>
    </div>

    <ol class="legal__toc">
        <li><a href="#qui">1. Qui est responsable</a></li>
        <li><a href="#donnees">2. Les données concernées</a></li>
        <li><a href="#pourquoi">3. Pourquoi et sur quelle base</a></li>
        <li><a href="#qui-voit">4. Qui peut voir quoi</a></li>
        <li><a href="#cookies">5. Cookies et stockage local</a></li>
        <li><a href="#duree">6. Durées de conservation</a></li>
        <li><a href="#droits">7. Vos droits</a></li>
        <li><a href="#securite">8. Sécurité</a></li>
        <li><a href="#mineurs">9. Mineurs</a></li>
        <li><a href="#changements">10. Modifications</a></li>
    </ol>

    <h2 id="qui">1. Qui est responsable</h2>
    <p>Le service <?= e($app) ?> disponible à l'adresse <b><?= e($host) ?></b> est exploité par <b><?= legal_publisher() ?></b> (« l'éditeur »), qui décide des finalités et des moyens du traitement de vos données : c'est le responsable du traitement au sens du règlement européen sur la protection des données (RGPD) et de la loi belge applicable.</p>
    <p>Contact pour toute question ou pour exercer vos droits : <?= legal_contact() ?>.</p>
    <p><?= e($app) ?> est un logiciel que d'autres personnes peuvent installer chez elles. Cette déclaration ne concerne que l'instance exploitée par l'éditeur à l'adresse ci-dessus ; pour toute autre installation, adressez-vous à la personne qui l'exploite.</p>

    <h2 id="donnees">2. Les données concernées</h2>
    <table>
        <thead><tr><th>Catégorie</th><th>Ce que nous conservons</th></tr></thead>
        <tbody>
            <tr><td data-l="Compte"><b>Compte</b></td><td data-l="Détail">Prénom ou nom, adresse e-mail, mot de passe (conservé sous forme chiffrée irréversible : nous ne pouvons pas le lire), dates de création et de dernière connexion, date et version des conditions acceptées.</td></tr>
            <?php if (compte_enabled()): ?>
            <tr><td data-l="Compte unique"><b>Compte unique</b></td><td data-l="Détail">La connexion peut passer par un service de comptes (<?= e((string) parse_url((string) config('compte.issuer'), PHP_URL_HOST)) ?>), commun aux applications qui le proposent. Il conserve votre adresse e-mail, votre nom, votre mot de passe (sous forme chiffrée irréversible), les réglages de double authentification et vos appareils connectés, et transmet à Kitcho votre identifiant, votre adresse et votre nom.</td></tr>
            <?php endif; ?>
            <tr><td data-l="Foyer"><b>Foyer</b></td><td data-l="Détail">Nom du foyer, nombre de personnes par défaut, préférences (par exemple recettes de saison), liste des membres et leur rôle, liens d'invitation.</td></tr>
            <tr><td data-l="Contenu"><b>Contenu que vous saisissez</b></td><td data-l="Détail">Recettes (nom, ingrédients, étapes, durées, notes, adresse web d'origine), repas planifiés et leurs notes, articles ajoutés ou cochés dans la liste de courses.</td></tr>
            <tr><td data-l="Appareils"><b>Appareils connectés</b></td><td data-l="Détail">Pour chaque session ouverte : un identifiant technique, le type de navigateur ou d'appareil (« user agent »), la date de création et de dernière activité.</td></tr>
            <tr><td data-l="Sécurité"><b>Sécurité</b></td><td data-l="Détail">Tentatives de connexion récentes (adresse IP et e-mail saisi) pour bloquer les attaques par essais successifs, et journaux techniques du serveur (adresse IP, date, adresse demandée).</td></tr>
            <tr><td data-l="Liens"><b>Liens secrets</b></td><td data-l="Détail">Jetons des liens de partage de semaine, d'abonnement au calendrier et d'invitation, avec leur date de création.</td></tr>
            <tr><td data-l="Usage"><b>Progression</b></td><td data-l="Détail">Les étapes de la carte « Premiers pas » que vous avez cochées ou masquées.</td></tr>
        </tbody>
    </table>
    <p>Nous ne demandons ni votre adresse postale, ni votre numéro de téléphone, ni aucune donnée de paiement. Évitez de saisir des données sensibles ou concernant des tiers dans les champs libres (notes de repas, notes de recettes, noms de foyer) : ils peuvent être vus par d'autres personnes (voir « Qui peut voir quoi »).</p>
    <p><?= e($app) ?> ne vous envoie actuellement aucun e-mail.</p>

    <h2 id="pourquoi">3. Pourquoi et sur quelle base</h2>
    <ul>
        <li><b>Faire fonctionner le service que vous demandez</b> : créer votre compte, vous connecter, afficher et générer vos menus, calculer vos listes de courses, partager avec votre foyer. Base : l'exécution du service que vous avez demandé (article 6.1.b du RGPD).</li>
        <li><b>Protéger le service et ses utilisateurs</b> : limiter les tentatives de connexion répétées, prévenir les abus, diagnostiquer les pannes, afficher la liste de vos appareils connectés. Base : l'intérêt légitime de l'éditeur à garder le service sûr (article 6.1.f).</li>
        <li><b>Prouver votre acceptation des conditions</b> : la date et la version sont conservées. Base : l'intérêt légitime.</li>
        <li><b>Respecter la loi</b> si une obligation légale ou une demande d'une autorité compétente l'impose (article 6.1.c).</li>
    </ul>
    <p>Nous n'utilisons vos données ni pour de la publicité, ni pour du profilage, ni pour des décisions automatisées produisant des effets juridiques. Le générateur de menus applique des règles simples sur <i>vos</i> recettes (variété, saison, historique récent) et n'évalue pas les personnes. Nous ne vendons ni ne louons aucune donnée.</p>
    <p>L'import d'une recette depuis une adresse web consiste, pour le serveur, à télécharger la page indiquée ; le site concerné voit alors une demande venant du serveur de <?= e($app) ?>, pas de votre appareil. Le texte que vous collez pour l'importer est analysé sur le serveur, sans être transmis à un service externe.</p>

    <h2 id="qui-voit">4. Qui peut voir quoi</h2>
    <ul>
        <li><b>Les membres de votre foyer</b> voient votre nom et votre adresse e-mail, ainsi que toutes les recettes, tous les menus et toute la liste de courses du foyer. L'administrateur du foyer peut inviter ou retirer des membres et supprimer le foyer.</li>
        <li><b>Les autres foyers</b> voient les recettes que vous avez marquées « publiques », avec le nom de votre foyer, et peuvent les copier chez eux. Une fois copiée, la recette devient indépendante : la dépublier ne la retire pas des foyers qui l'ont déjà copiée.</li>
        <li><b>Toute personne qui possède un lien secret</b> (partage de semaine, abonnement au calendrier, invitation) accède à ce que le lien donne, sans compte : menus de la semaine et liste de courses pour le partage ; repas, nombre de personnes, notes, lien de la recette et ingrédients pour le calendrier ; entrée dans le foyer pour l'invitation. Ne diffusez ces liens qu'à des personnes de confiance ; vous pouvez les régénérer ou les désactiver à tout moment.</li>
        <li><b>L'éditeur</b> a, de par l'exploitation du serveur, un accès technique à la base de données. Il n'y accède que pour la maintenance, la sécurité, le support que vous demandez ou pour respecter la loi.</li>
        <li><b>L'hébergeur</b> : les données sont stockées sur un serveur loué auprès d'OVHcloud, qui agit comme sous-traitant technique. L'éditeur ne transmet vos données à aucun autre prestataire.</li>
        <li><b>Autorités</b> : uniquement sur demande légale valable.</li>
    </ul>

    <h2 id="cookies">5. Cookies et stockage local</h2>
    <p>Nous n'utilisons que ce qui est indispensable au fonctionnement ; il n'y a donc pas de bandeau de consentement.</p>
    <ul>
        <li><b>menu_sid</b> : cookie de session, qui vous garde connecté.</li>
        <li><b>kitcho_rm</b> : cookie qui indique que la session doit être conservée (« rester connecté », 30 jours au maximum).</li>
<?php if (compte_enabled()): ?>
        <li><b>compte_vu</b> et <b>kitcho_essai</b> : déposés respectivement par le compte unique et par Kitcho, ils servent à vous faire entrer sans clic quand vous êtes déjà connecté à votre compte, et à ne pas vous reconnecter après une déconnexion. Ils ne donnent accès à rien à eux seuls.</li>
<?php endif; ?>
        <li><b>Stockage local de votre navigateur</b> : préférences d'affichage (thème, masquer les articles cochés, écran allumé pendant les courses) et, pour le mode hors-ligne, un cache de l'application et les coches de courses pas encore envoyées. Ces éléments restent sur votre appareil.</li>
    </ul>
    <p>Aucun cookie publicitaire, de mesure d'audience ou de réseau social n'est déposé. Vous pouvez supprimer ces éléments depuis les réglages de votre navigateur ; vous serez alors déconnecté.</p>

    <h2 id="duree">6. Durées de conservation</h2>
    <ul>
        <li><b>Compte et contenu</b> : tant que votre compte existe. Un compte resté inactif plus de 24 mois peut être supprimé, avec un préavis raisonnable lorsque c'est possible.</li>
        <li><b>Foyer supprimé</b> : ses recettes, menus et listes sont effacés immédiatement du service.</li>
        <li><b>Tentatives de connexion</b> : 24 heures.</li>
        <li><b>Sessions</b> : jusqu'à leur expiration, leur déconnexion ou la suppression de l'appareil depuis votre profil.</li>
        <li><b>Journaux techniques du serveur</b> : une durée limitée, nécessaire à la sécurité et au diagnostic.</li>
        <li><b>Sauvegardes</b> : des copies techniques peuvent contenir des données supprimées pendant une durée limitée avant d'être écrasées.</li>
    </ul>

    <h2 id="droits">7. Vos droits</h2>
    <p>Vous pouvez à tout moment demander l'accès à vos données, leur rectification, leur effacement, la limitation ou l'opposition à leur traitement, et leur portabilité. Vous pouvez déjà :</p>
    <ul>
        <li><b>corriger</b> votre nom et vos contenus depuis l'application ;</li>
        <li><b>exporter</b> les données de votre foyer (page Foyer) et vos recettes (page Recettes) ;</li>
        <li><b>supprimer</b> votre foyer (page Foyer, si vous en êtes l'administrateur) ;</li>
        <li><b>déconnecter</b> vos appareils (page Profil).</li>
    </ul>
    <p>Pour tout le reste, notamment <b>supprimer votre compte</b>, écrivez à <?= legal_contact() ?> depuis l'adresse e-mail du compte : nous répondons dans un délai d'un mois. Nous pouvons vous demander de prouver votre identité avant d'agir.</p>
    <p>Si vous estimez que vos droits ne sont pas respectés, vous pouvez introduire une réclamation auprès de l'Autorité de protection des données (Belgique) : <a href="https://www.autoriteprotectiondonnees.be" target="_blank" rel="noopener">autoriteprotectiondonnees.be</a>, ou auprès de l'autorité de votre pays de résidence.</p>

    <h2 id="securite">8. Sécurité</h2>
    <p>Les mots de passe sont chiffrés de façon irréversible, les échanges sont protégés par HTTPS, les accès sont contrôlés par foyer, et les tentatives de connexion répétées sont bloquées. Aucun système n'est cependant infaillible : l'éditeur ne peut garantir une sécurité absolue. Choisissez un mot de passe unique et solide, et gardez vos liens secrets confidentiels. En cas de violation de données présentant un risque pour vous, l'éditeur fera les notifications prévues par la loi.</p>

    <h2 id="mineurs">9. Mineurs</h2>
    <p>Le service est destiné aux personnes d'au moins 16 ans. Nous ne collectons pas sciemment de données de personnes plus jeunes ; si vous pensez qu'un compte a été créé en dessous de cet âge, signalez-le à <?= legal_contact() ?> et il sera supprimé.</p>

    <h2 id="changements">10. Modifications</h2>
    <p>Cette déclaration peut évoluer, par exemple si une fonction est ajoutée. La date en haut de page indique la version en vigueur. En cas de changement important, nous le signalerons dans l'application lorsque c'est raisonnablement possible. Les <a href="<?= e(url('/conditions')) ?>">conditions d'utilisation</a> complètent cette déclaration.</p>

    <p class="legal__end">© 2026 aliocha.xyz · <a href="<?= e(url('/conditions')) ?>">Conditions d'utilisation</a> · <a href="<?= e(url($loggedIn ? '/profile' : '/')) ?>">Retour</a></p>
</article>
