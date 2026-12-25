<?php
/** @var bool $loggedIn */
/** @var bool $canRegister */
require_once ROOT . '/views/guide/mocks.php';

$app = (string) config('app.name', 'Kitcho');

$toc = [
    ['demarrer', 'Premiers pas', 'spark'], ['semaine', 'La semaine', 'week'], ['generer', 'Générer un menu', 'refresh'],
    ['deplacer', 'Glisser-déposer', 'copy'], ['restes', 'Idée anti-gaspi', 'leaf'], ['recettes', 'Recettes', 'book'],
    ['courses', 'Courses', 'basket'], ['calendrier', 'Calendrier', 'month'], ['foyer', 'Foyer et partage', 'home'],
    ['appli', "Installer l'app", 'plus'], ['astuces', 'Astuces', 'star'], ['faq', 'Questions fréquentes', 'info'],
];

/** En-tête de section. */
$head = function (string $num, string $title, string $lead, string $icon): string {
    return '<header class="gd-sec__head"><span class="gd-sec__ico">' . icon($icon) . '</span><div><p class="k-eyebrow">' . e($num) . '</p><h2>' . e($title) . '</h2><p class="gd-lead">' . $lead . '</p></div></header>';
};
$tip = fn(string $html): string => '<div class="gd-tip">' . icon('star', 'sm') . '<div>' . $html . '</div></div>';
$note = fn(string $html): string => '<div class="gd-note">' . icon('info', 'sm') . '<div>' . $html . '</div></div>';
?>
<link rel="stylesheet" href="<?= e(asset('guide.css')) ?>">
<script src="<?= e(asset('guide.js')) ?>" defer></script>

<div class="gd">
<?php if ($loggedIn): ?>
    <a class="k-btn k-btn--ghost k-btn--sm back-link" href="<?= e(url('/profile')) ?>"><?= icon('left', 'sm') ?>Retour au profil</a>
<?php else: ?>
    <a class="k-btn k-btn--ghost k-btn--sm back-link" href="<?= e(url('/')) ?>"><?= icon('left', 'sm') ?>Accueil</a>
<?php endif; ?>

<header class="gd-hero">
    <p class="k-eyebrow">Guide d'utilisation</p>
    <h1 class="page-title">Bien utiliser <?= e($app) ?></h1>
    <p><?= e($app) ?> planifie vos repas de la semaine, fabrique la liste de courses toute seule et la partage avec tout le foyer. Ce guide fait le tour de chaque écran, étape par étape, puis répond aux questions les plus courantes.</p>
    <?php if (!$loggedIn): ?>
        <div class="row-form">
            <?php if ($canRegister): ?><a class="k-btn k-btn--primary" href="<?= e(url('/register')) ?>">Créer un compte</a><?php endif; ?>
            <a class="k-btn k-btn--secondary" href="<?= e(url('/login')) ?>">Se connecter</a>
        </div>
    <?php endif; ?>
</header>

<nav aria-label="Sommaire du guide">
    <ul class="gd-toc">
        <?php foreach ($toc as [$id, $label, $ic]): ?>
            <li><a href="#<?= e($id) ?>"><?= icon($ic) ?><?= e($label) ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
<p class="k-help">Les captures d'écran de ce guide sont des illustrations (les recettes et les noms sont inventés). Les pastilles <b style="color:var(--tomato)">numérotées</b> renvoient à la légende à côté de chaque image.</p>

<!-- ============================ 1. Premiers pas ============================ -->
<section class="gd-sec" id="demarrer">
    <?= $head('1 · Premiers pas', 'Démarrer en cinq minutes', 'De l\'inscription à votre première liste de courses.', 'spark') ?>
    <div class="gd-text">
        <h3>Le principe</h3>
        <p><?= e($app) ?> repose sur trois choses : des <b>recettes</b> (avec leurs ingrédients), un <b>menu</b> de la semaine fait de ces recettes, et la <b>liste de courses</b> qui s'en déduit. Tout est partagé entre les membres d'un même <b>foyer</b> : chacun voit les mêmes recettes, le même menu et la même liste, en direct.</p>
        <h3>Les cinq étapes</h3>
        <ol>
            <li><b>Créez votre compte</b> <?= compte_password_login() ? "(adresse e-mail, nom, mot de passe d'au moins 8 caractères)" : '(compte unique, sur invitation)' ?>, ou ouvrez le lien d'invitation que l'on vous a envoyé : vous rejoignez alors directement le foyer de la personne qui vous invite.<?php if ($canRegister): ?> Adresse d'inscription : <a href="<?= e(url('/register')) ?>"><?= e(preg_replace('#^https?://#', '', abs_url('/register'))) ?></a>.<?php endif; ?></li>
            <li><b>Créez votre foyer</b> si vous n'en avez pas encore (par exemple « La famille Dupont »).</li>
            <li><b>Ajoutez des recettes</b> : saisissez-en une, importez-en depuis un lien ou un texte collé, ou collez simplement une liste de vos plats habituels. <a href="#recettes">Voir la section Recettes</a>.</li>
            <li><b>Planifiez la semaine</b> : un clic sur « Générer le menu » (dès que vous avez assez de recettes), ou ajoutez les repas jour par jour. <a href="#semaine">Voir la section Semaine</a>.</li>
            <li><b>Faites vos courses</b> : la liste est prête, rangée par rayon. Cochez au fil des rayons. <a href="#courses">Voir la section Courses</a>.</li>
        </ol>
        <?= $tip("Sur la page Semaine, une carte <b>Premiers pas</b> vous guide à chaque étape et se coche toute seule. Vous pouvez la masquer, et la réafficher depuis votre profil (« Revoir les premiers pas »).") ?>
    </div>
</section>

<!-- ============================ 2. La semaine ============================ -->
<section class="gd-sec" id="semaine">
    <?= $head('2 · La semaine', 'La page Semaine, votre tableau de bord', 'Elle montre les sept jours, repas par repas. C\'est là que se décide le menu.', 'week') ?>
    <div class="gd-split">
        <div class="gd-figs"><?= guide_phone('week', 'La page Semaine, avec ses jours et ses repas') ?></div>
        <div class="gd-text">
            <ol class="gd-legend">
                <li><b>Changer de semaine.</b> Les flèches vont à la semaine précédente ou suivante ; « Aujourd'hui » revient à la semaine en cours.</li>
                <li><b>Plus d'actions (⋯).</b> Copier la semaine précédente, créer ou supprimer le lien de partage, ou vider la semaine.</li>
                <li><b>Générer le menu.</b> Un volet replié par défaut : voir <a href="#generer">la section suivante</a>.</li>
                <li><b>Une carte par jour.</b> Aujourd'hui est mis en avant. Le jour se déplace par <a href="#deplacer">glisser-déposer</a> grâce à la poignée ⠿.</li>
                <li><b>Ajouter un repas.</b> Un jour vide invite à en ajouter un.</li>
            </ol>
            <h3>Ajouter un repas</h3>
            <p>Touchez « Ajouter un repas » sous un jour, tapez le nom du plat (les recettes du foyer sont proposées au fil de la frappe) puis choisissez <b>Déjeuner</b> ou <b>Dîner</b>. Si le nom ne correspond à aucune recette, c'est un <b>repas libre</b> (une pizza commandée, un restaurant) : il apparaît au menu mais n'ajoute rien à la liste de courses.</p>
            <h3>Sur chaque repas</h3>
            <ul>
                <li><b>↻ Changer de plat</b> : propose une autre recette à la place, sans toucher au reste de la semaine.</li>
                <li><b>✕ Supprimer</b> : retire le repas.</li>
                <li><b>✎ Modifier</b> : change la date, le moment (déjeuner ou dîner), le nombre de personnes et ajoute une note. Le bouton « Reporter au lendemain » décale le repas d'un jour.</li>
                <li>Le nombre de personnes sert à calculer les quantités de la liste de courses ; sans valeur, c'est la valeur par défaut du foyer qui s'applique.</li>
                <li>Un repère ⚠ signale une recette sans ingrédients : elle ne figure pas dans la liste de courses tant que vous ne l'avez pas complétée.</li>
            </ul>
            <h3>Les jours passés</h3>
            <p>Pendant la semaine en cours, les jours déjà écoulés sont rangés dans un volet « Jours écoulés » pour que le jour d'aujourd'hui reste en haut de l'écran.</p>
            <h3>Les outils du menu ⋯</h3>
            <ul>
                <li><b>Copier la semaine précédente</b> : reprend ses repas, utile pour une semaine « comme d'habitude ».</li>
                <li><b>Lien de partage</b> : voir <a href="#foyer">Foyer et partage</a>.</li>
                <li><b>Vider la semaine</b> : supprime tous les repas de la semaine affichée (une confirmation est demandée).</li>
            </ul>
        </div>
    </div>
</section>

<!-- ============================ 3. Générer ============================ -->
<section class="gd-sec" id="generer">
    <?= $head('3 · Générer un menu', 'Un menu varié en un clic', 'Kitcho choisit les plats à votre place, puis vous gardez la main : on change ce qui ne plaît pas.', 'refresh') ?>
    <div class="gd-split gd-split--rev">
        <div class="gd-figs"><?= guide_phone('generate', 'Le volet « Générer le menu de la semaine » ouvert') ?></div>
        <div class="gd-text">
            <p>Ouvrez le volet « Générer le menu de la semaine » sur la page Semaine, réglez les options, puis touchez <b>Générer</b>.</p>
            <ol class="gd-legend">
                <li><b>Jours à remplir.</b> Lundi à vendredi sont cochés par défaut ; touchez un jour pour l'ajouter ou le retirer.</li>
                <li><b>Période.</b> « Cette semaine » ou « Cette semaine et la suivante » : les mêmes jours sont remplis sur les deux semaines, d'un seul coup.</li>
                <li><b>Repas.</b> Déjeuner ou dîner (dîner par défaut). Pour remplir les deux, générez deux fois.</li>
                <li><b>Personnes.</b> Pour combien de personnes cuisiner ; c'est le nombre du foyer par défaut. Les quantités de la liste de courses suivent ce nombre.</li>
                <li><b>Éviter les plats faits récemment.</b> Écarte les recettes déjà planifiées ces dernières semaines (3 par défaut, de « aucune restriction » à 6 semaines).</li>
                <li><b>Recettes de saison.</b> Privilégie les recettes dont les fruits et légumes sont de saison ce mois-ci.</li>
                <li><b>Recettes de la communauté.</b> Inclut jusqu'à N recettes publiques d'autres foyers (voir plus bas).</li>
            </ol>
            <p>Sous la liste, le champ « <b>Végétariens minimum</b> » fixe le nombre minimal de repas végétariens, et la case « <b>Remplacer les repas déjà planifiés</b> » décide du sort de ce qui existe déjà sur ces créneaux : décochée, Kitcho ne remplit que les cases vides.</p>
            <h3>Deux semaines d'un coup</h3>
            <p>La seconde semaine tient compte de la première : un plat servi la semaine 1 n'est pas reproposé la semaine 2 tant que vos recettes le permettent. Tout est enregistré ensemble (ou rien). Pour voir la semaine suivante, utilisez la flèche → en haut de la page Semaine.</p>
            <h3>Recettes de la communauté</h3>
            <p>Les autres foyers peuvent rendre des recettes <b>publiques</b>. En cochant « Inclure des recettes de la communauté », vous laissez le générateur en glisser jusqu'à N (2 par défaut) dans votre menu. Seules les recettes <b>complètes</b> (au moins un ingrédient et une étape) sont proposées, jamais celles que vous avez déjà ou qui portent le même nom qu'une des vôtres. Les recettes retenues sont <b>copiées dans vos recettes</b> : vous pouvez les modifier ou les supprimer, et un message vous dit lesquelles ont été ajoutées.</p>
            <?= $note("Vos <b>propres</b> recettes peuvent toujours être choisies, même sans ingrédients (le repère ⚠ vous le rappelle). La règle « complète » ne concerne que les recettes des autres foyers.") ?>
            <h3>Quand le générateur se bloque</h3>
            <p>Pour ne pas servir deux fois le même plat dans la période, Kitcho a besoin d'<b>au moins une recette par repas à créer</b>. En dessous, un encadré rouge vous le dit (« il en faut au moins 10 pour 10 repas et vous en avez 8 ») et le bouton Générer est grisé : retirez des jours, ajoutez des recettes ou incluez celles de la communauté. Le calcul suit vos choix en direct : jours, période, moment du repas, repas déjà planifiés (s'ils ne sont pas remplacés) et communauté. Tant que vous n'avez aucune recette, le volet reste verrouillé.</p>
            <p>Entre une et une recette et demie par repas, un avertissement jaune prévient seulement : des plats reviendront probablement.</p>
            <h3>Comment il choisit</h3>
            <p>Kitcho varie toujours : pas deux plats trop proches l'un de l'autre, pas plus de deux fois du poulet, des pâtes ou du riz dans la semaine. Si un plat ne vous inspire pas, touchez ↻ sur son repas pour en obtenir un autre.</p>
            <?= $tip("Plus vous avez de recettes (une trentaine suffit), plus les menus sont variés. Importez d'abord vos plats habituels via « Liste de plats », puis complétez leurs ingrédients au fil de l'eau.") ?>
        </div>
    </div>
</section>

<!-- ============================ 4. Glisser-déposer ============================ -->
<section class="gd-sec" id="deplacer">
    <?= $head('4 · Glisser-déposer', 'Déplacer ou échanger des repas', 'Glissez un jour sur un autre. Kitcho déplace ou échange ses repas, et vous demande seulement quand il y a un doute.', 'copy') ?>
    <div class="gd-split">
        <div class="gd-figs">
            <?= guide_phone('drag', 'On glisse le repas du mardi vers le mercredi vide') ?>
            <?= guide_phone('dialog', 'Quand les deux jours ont des repas, on choisit quoi échanger') ?>
        </div>
        <div class="gd-text">
            <h3>Comment saisir un jour</h3>
            <ul>
                <li><b>Sur téléphone :</b> appui long (une demi-seconde) sur un repas ou sur l'en-tête d'un jour, puis glissez. Un petit retour vibratoire confirme la prise. Un simple coup de doigt pour faire défiler la page ne déclenche rien.</li>
                <li><b>Avec la souris :</b> cliquez sur l'en-tête du jour ou sur un repas, maintenez et glissez.</li>
                <li>Le jour visé s'entoure de pointillés (pastille <b style="color:var(--tomato)">2</b>) ; près du bord de l'écran, la page défile toute seule. Relâchez pour déposer, ou appuyez sur <kbd>Échap</kbd> pour annuler.</li>
            </ul>
            <h3>Ce qui se passe au dépôt</h3>
            <ul class="gd-rules">
                <li><b>Le jour glissé a 2 repas et le jour visé est vide.</b>La journée entière est déplacée, sans question.</li>
                <li><b>Vous glissez un repas isolé</b>(le jour n'en a qu'un, ou vous avez saisi un repas précis)Il rejoint le même moment (déjeuner ou dîner) du jour visé ; s'il y en a déjà un, les deux s'échangent. Un dîner reste un dîner.</li>
                <li><b>Les deux jours ont des repas.</b>Une fenêtre demande quoi échanger : le <b>Midi</b>, le <b>Soir</b> ou <b>Les deux</b>. Le repas que vous teniez est présélectionné (pastille <b style="color:var(--tomato)">1</b>), et <b>Annuler</b> ferme sans rien changer.</li>
            </ul>
            <?= $note("Un jour sans repas ne se saisit pas (il n'y a rien à déplacer), mais il peut recevoir. Pour déplacer un seul repas vers un autre jour sans glisser, utilisez « Modifier » puis changez la date.") ?>
        </div>
    </div>
</section>

<!-- ============================ 5. Anti-gaspi ============================ -->
<section class="gd-sec" id="restes">
    <?= $head('5 · Idée anti-gaspi', 'Utiliser les restes de la semaine', 'Une carte apparaît parfois sur la page Semaine : une recette qui écoule ce qui va rester.', 'leaf') ?>
    <div class="gd-split gd-split--rev">
        <div class="gd-figs"><?= guide_phone('idea', 'La carte « Idée anti-gaspi » proposée sur la page Semaine') ?></div>
        <div class="gd-text">
            <p>Quand vous cuisinez pour plusieurs repas, il reste souvent un demi-chou, de la crème ou quelques courgettes. Kitcho compare les <b>quantités achetées</b> (d'après la liste de courses) à ce que vos repas consomment, repère les <b>restes d'au moins deux repas</b> et cherche dans vos recettes un plat qui les réunit.</p>
            <ol class="gd-legend">
                <li><b>Les restes concernés</b>, avec l'estimation de la quantité et le repas d'où ils viennent. Ce sont des estimations, pas une pesée !</li>
                <li><b>Une autre idée</b> propose une autre recette. <b>Ajouter au planning</b> place celle-ci sur le jour et le moment choisis.</li>
            </ol>
            <p>Le jour proposé par défaut est le premier jour à venir sans dîner prévu. La carte n'apparaît que s'il existe une vraie recette de votre foyer qui convient : rien n'est inventé.</p>
        </div>
    </div>
</section>

<!-- ============================ 6. Recettes ============================ -->
<section class="gd-sec" id="recettes">
    <?= $head('6 · Recettes', 'Votre livre de recettes', 'Créez, importez, retrouvez, ajustez les portions et planifiez en un geste.', 'book') ?>
    <div class="gd-split">
        <div class="gd-figs"><?= guide_phone('recipes', 'La liste des recettes avec recherche et filtres') ?></div>
        <div class="gd-text">
            <h3>Retrouver une recette</h3>
            <ol class="gd-legend">
                <li><b>La recherche</b> filtre la liste pendant que vous tapez.</li>
                <li><b>Catégorie et tri</b> : Végétarien, Poisson, Viande, Soupe, Salade, Autre ; tri par nom, « de saison d'abord », « les plus planifiées », « dernière fois » ou « ajoutées récemment ». La case « De saison » ne garde que les recettes du mois.</li>
                <li><b>L'étoile</b> met une recette en favori.</li>
            </ol>
            <p>Si d'autres foyers ont rendu des recettes <b>publiques</b>, la case « Afficher les recettes publiques » les affiche aussi. Vous pouvez les consulter et les <b>ajouter à vos recettes</b> pour en avoir une copie modifiable.</p>
        </div>
    </div>

    <div class="gd-split gd-split--rev" style="margin-top:36px">
        <div class="gd-figs">
            <?= guide_phone('recipe-form', 'Le formulaire de recette : un ingrédient par ligne') ?>
            <?= guide_phone('import', "L'import par texte collé") ?>
        </div>
        <div class="gd-text">
            <h3>Créer une recette</h3>
            <p>Touchez « Nouvelle recette ». Seul le nom est obligatoire, mais ce sont les <b>ingrédients</b> qui remplissent la liste de courses.</p>
            <ol class="gd-legend">
                <li><b>Ingrédients : un par ligne, la quantité d'abord</b> : « 200 g pâtes », « 2 gousses d'ail », « 1/2 c. à café de sel ». Kitcho range chaque ingrédient dans son rayon ; pour forcer un rayon, ajoutez « ; Crèmerie » en fin de ligne.</li>
                <li><b>Préparation : une étape par paragraphe</b> (une ligne vide entre deux). Une ligne qui commence par « # » devient un intertitre (« # Pour la pâte »).</li>
                <li><b>Publique</b> : la recette devient visible des autres foyers, qui peuvent la consulter et la copier, sans la modifier. Vos notes restent privées.</li>
            </ol>
            <p>Vous pouvez aussi renseigner les durées (préparation, cuisson ; le total se calcule tout seul), une saison facultative (sinon elle est déduite des fruits et légumes) et un lien vers la source.</p>
            <h3>Importer des recettes</h3>
            <p>« Importer » propose quatre onglets (le deuxième est illustré ci-contre) :</p>
            <ul>
                <li><b>Lien</b> : collez l'adresse d'une page de recette ; Kitcho lit le titre, les ingrédients, les étapes, les durées et les portions. Les photos ne sont pas copiées, le lien d'origine est conservé. Vous vérifiez avant d'enregistrer.</li>
                <li><b>Texte collé</b> : copiez la recette depuis n'importe où (site, message, document…) et collez-la telle quelle ; gardez si possible les intertitres « Ingrédients » et « Préparation ». <b>Lire la recette</b> la découpe pour vous, et vous vérifiez avant d'enregistrer.</li>
                <li><b>Liste de plats</b> : un nom de plat par ligne pour remplir vite votre carnet, sans ingrédients. La catégorie est devinée, les doublons ignorés. Les ingrédients se complètent ensuite.</li>
                <li><b>Fichier</b> : importe un export .json de Kitcho pour transférer ses recettes vers une autre installation (les recettes de même nom ne sont pas modifiées).</li>
            </ul>
            <?= $tip("Un site refuse la lecture ? Copiez le texte de la recette et utilisez l'onglet « Texte collé » : ça marche pour n'importe quelle source.") ?>
        </div>
    </div>

    <div class="gd-split" style="margin-top:36px">
        <div class="gd-figs"><?= guide_phone('recipe', 'Une fiche recette : portions, planification, historique') ?></div>
        <div class="gd-text">
            <h3>La fiche d'une recette</h3>
            <ol class="gd-legend">
                <li><b>Pour N personnes.</b> Les boutons − et + recalculent toutes les quantités. C'est un calcul d'affichage, la recette n'est pas modifiée.</li>
                <li><b>Planifier.</b> Choisissez la date, le moment et le nombre de personnes puis « Ajouter au calendrier » : le repas apparaît sur la page Semaine.</li>
                <li><b>Dernières fois.</b> Quand vous l'avez déjà cuisinée, pratique pour éviter les redites.</li>
            </ol>
            <p>Une recette importée depuis un lien garde un bouton <b>Récupérer depuis le lien</b> pour relire la page d'origine (utile si les ingrédients y ont été corrigés). Le formulaire d'édition contient aussi <b>Supprimer la recette</b>.</p>
        </div>
    </div>
</section>

<!-- ============================ 7. Courses ============================ -->
<section class="gd-sec" id="courses">
    <?= $head('7 · Courses', 'La liste de courses', 'Elle se remplit seule d\'après le menu et se coche à plusieurs, même quand le réseau lâche.', 'basket') ?>
    <div class="gd-split gd-split--rev">
        <div class="gd-figs">
            <?= guide_phone('shopping', 'La liste de courses, rangée par rayon') ?>
            <?= guide_phone('store', 'Le mode magasin : un rayon à la fois') ?>
        </div>
        <div class="gd-text">
            <p>La liste regroupe les ingrédients de tous les repas de la semaine affichée, <b>additionne</b> les quantités identiques et les range par rayon, dans l'ordre d'un parcours de magasin : fruits et légumes, boulangerie, boucherie et poissonnerie, crèmerie, épicerie, surgelés, boissons.</p>
            <ol class="gd-legend">
                <li><b>La progression</b> : combien d'articles sont cochés sur le total.</li>
                <li><b>Cochez</b> un article en le touchant. La case se synchronise avec les autres membres du foyer : si quelqu'un fait les courses en même temps que vous, vous voyez vite ce qui est déjà pris.</li>
                <li><b>Ajouter un article</b> hors menu (café, papier toilette), avec une quantité facultative.</li>
                <li><b>Le menu ⋯</b> : copier la liste (pour l'envoyer par message), l'imprimer, ou tout décocher.</li>
            </ol>
            <h3>Les outils au-dessus de la liste</h3>
            <ul>
                <li><b>Masquer les cochés</b> : ne garde que ce qu'il reste à prendre.</li>
                <li><b>Écran allumé</b> (si votre appareil le permet) : empêche l'écran de s'éteindre en magasin.</li>
                <li><b>Mode magasin</b> : affiche un seul rayon à la fois en grand format. « Rayon suivant » (<b style="color:var(--tomato)">1</b>) passe au rayon d'après, « Quitter » (<b style="color:var(--tomato)">2</b>) revient à la liste complète.</li>
            </ul>
            <h3>Quand quelque chose manque</h3>
            <ul>
                <li><b>Recettes sans ingrédients</b> : un bandeau les liste ; complétez-les pour qu'elles apparaissent.</li>
                <li><b>Repas libres</b> : ils n'ont pas de recette, donc rien dans la liste.</li>
                <li><b>Hors connexion</b> : vos coches sont conservées sur l'appareil et envoyées dès que le réseau revient. Si la liste a changé entre-temps, un bandeau « Liste modifiée » propose d'actualiser.</li>
            </ul>
        </div>
    </div>
</section>

<!-- ============================ 8. Calendrier ============================ -->
<section class="gd-sec" id="calendrier">
    <?= $head('8 · Calendrier', 'Le mois, et votre agenda habituel', 'Une vue d\'ensemble, et un abonnement pour retrouver les repas dans Google, Apple ou Outlook.', 'month') ?>
    <div class="gd-split">
        <div class="gd-figs"><?= guide_phone('calendar', 'Le calendrier du mois et son lien d\'abonnement') ?></div>
        <div class="gd-text">
            <ol class="gd-legend">
                <li><b>Le mois.</b> Un point marque les jours qui ont des repas. Touchez un jour pour voir son détail, puis « Ouvrir la semaine » pour le modifier.</li>
                <li><b>Le lien d'abonnement.</b> C'est une adresse secrète (format ICS) à ajouter à votre agenda habituel.</li>
                <li><b>S'abonner depuis cet appareil</b> ouvre l'application agenda du téléphone avec l'abonnement prêt à valider.</li>
            </ol>
            <p>Une fois abonné, l'agenda se met à jour tout seul : chaque déjeuner (12 h) et dîner (19 h) apparaît avec le nombre de personnes, les notes, le lien de la recette et les ingrédients. Les repas ne bloquent pas votre disponibilité.</p>
            <ul>
                <li><b>Google Agenda</b> : « Autres agendas » → « À partir de l'URL », puis collez le lien.</li>
                <li><b>Apple (iPhone, Mac)</b> : « S'abonner depuis cet appareil », ou Réglages → Calendrier → Comptes → Ajouter un calendrier avec abonnement.</li>
                <li><b>Outlook, Thunderbird, Home Assistant</b> : « Ajouter un calendrier depuis Internet » avec l'adresse.</li>
            </ul>
            <?= $note("Le lien est <b>secret</b> : toute personne qui le possède voit vos repas. S'il a fuité, « Générer un nouveau lien » invalide l'ancien, et « Désactiver » coupe l'abonnement.") ?>
        </div>
    </div>
</section>

<!-- ============================ 9. Foyer ============================ -->
<section class="gd-sec" id="foyer">
    <?= $head('9 · Foyer et partage', 'Cuisiner à plusieurs', 'Un foyer, ses membres, ses invités, et un lien de lecture pour les autres.', 'home') ?>
    <div class="gd-split gd-split--rev">
        <div class="gd-figs"><?= guide_phone('household', 'La page Foyer : membres, invitation, réglages') ?></div>
        <div class="gd-text">
            <ol class="gd-legend">
                <li><b>Les membres.</b> L'<b>administrateur</b> gère le foyer (invitations, rôles, retrait de membres, import de sauvegarde) ; un <b>membre</b> utilise tout le reste : recettes, menu, courses.</li>
                <li><b>Inviter quelqu'un.</b> Choisissez une validité et créez le lien : la personne l'ouvre, crée son compte (ou se connecte) et rejoint le foyer. « Désactiver » annule un lien d'invitation encore en cours.</li>
                <li><b>Les réglages.</b> Le nom du foyer et le nombre de portions par défaut, utilisé pour calculer les quantités tant qu'un repas n'a pas son propre nombre de personnes.</li>
            </ol>
            <h3>Plusieurs foyers</h3>
            <p>Un compte peut appartenir à plusieurs foyers (famille, colocation, résidence secondaire). Un sélecteur « Foyer actif » apparaît en haut de l'écran dès que vous en avez plusieurs. « Mes foyers » (depuis votre profil) permet d'en créer un nouveau.</p>
            <h3>Partager en lecture seule</h3>
            <p>Dans le menu ⋯ de la page Semaine, « Créer un lien de partage » produit une adresse que n'importe qui peut ouvrir <b>sans compte</b> : elle montre le menu de la semaine et la liste de courses, sans rien permettre de modifier. Idéal pour les grands-parents ou une personne qui garde les enfants. « Supprimer le lien de partage » le désactive.</p>
            <h3>Sauvegarde et départ</h3>
            <ul>
                <li><b>Exporter</b> depuis « Sauvegarde et transfert » donne un fichier .json avec les recettes, les menus, les articles ajoutés et les réglages ; l'import (administrateurs) n'écrase ni ne duplique rien, vous pouvez le relancer sans risque.</li>
                <li><b>Quitter le foyer</b> et <b>Supprimer le foyer</b> (qui demande de retaper son nom) se trouvent dans la « Zone sensible » de la page Foyer.</li>
            </ul>
        </div>
    </div>
</section>

<!-- ============================ 10. Installer ============================ -->
<section class="gd-sec" id="appli">
    <?= $head("10 · Installer l'app", 'Sur l\'écran d\'accueil, comme une vraie application', 'Plein écran, icône dédiée et dernières pages disponibles sans réseau.', 'plus') ?>
    <div class="gd-split">
        <div class="gd-figs"><?= guide_phone('profile', 'Votre profil : thème, installation et accès à ce guide') ?></div>
        <div class="gd-text">
            <ol class="gd-legend">
                <li><b>Apparence.</b> Automatique (suit l'appareil), Clair ou Sombre. Le choix est propre à chaque appareil.</li>
                <li><b>Installer l'application.</b> Un bouton apparaît quand votre navigateur le permet ; sinon suivez les repères ci-dessous.</li>
                <li><b>Guide d'utilisation.</b> Cette page, toujours à portée de main.</li>
            </ol>
            <h3>Comment l'installer</h3>
            <ul>
                <li><b>Android (Chrome)</b> : menu ⋮ → « Installer l'application ».</li>
                <li><b>iPhone / iPad (Safari)</b> : bouton Partager → « Sur l'écran d'accueil ».</li>
                <li><b>Ordinateur (Chrome, Edge)</b> : icône d'installation dans la barre d'adresse.</li>
            </ul>
            <h3>Et sans réseau ?</h3>
            <p>Les dernières pages consultées restent lisibles, et vos coches de courses sont conservées puis envoyées au retour du réseau. Créer ou modifier une recette demande, lui, d'être connecté.</p>
            <h3>Votre compte</h3>
            <p>Depuis le profil, vous changez votre nom<?= compte_password_login() ? ' et votre mot de passe' : ' (le mot de passe se change sur le compte unique)' ?>, et vous voyez les <b>appareils connectés</b> : déconnectez ceux que vous ne reconnaissez pas, ils devront redonner le mot de passe. Case « rester connecté » à la connexion : l'appareil reste identifié 30 jours ; sinon la session est temporaire.</p>
        </div>
    </div>
</section>

<!-- ============================ Astuces ============================ -->
<section class="gd-sec" id="astuces">
    <?= $head('11 · Astuces', 'Les petits gestes qui font gagner du temps', 'À garder en tête une fois les bases acquises.', 'star') ?>
    <div class="gd-text">
        <ul>
            <li><b>Le dimanche soir :</b> « Copier la semaine précédente » ou « Générer », puis un coup d'œil à la liste de courses.</li>
            <li><b>Tout de suite des courses justes :</b> prenez l'habitude de remplir les ingrédients d'une recette dès qu'elle revient au menu (le repère ⚠ vous le rappelle).</li>
            <li><b>Un plat de dernière minute ?</b> Ajoutez-le comme repas libre, ou glissez un jour vers un autre.</li>
            <li><b>Des invités ?</b> Modifiez le nombre de personnes du repas : les quantités de la liste suivent.</li>
            <li><b>Agenda de famille :</b> abonnez-vous au lien ICS, tout le monde voit « ce soir, on mange quoi » sans ouvrir l'app.</li>
            <li><b>En magasin :</b> activez « Écran allumé » et le mode magasin, et cochez au fil des rayons.</li>
            <li><b>Un souci de lisibilité ?</b> Passez en thème Clair ou Sombre depuis le profil.</li>
        </ul>
    </div>
</section>

<!-- ============================ FAQ ============================ -->
<section class="gd-sec" id="faq">
    <?= $head('Foire aux questions', 'Questions fréquentes', 'Tapez un mot pour filtrer, ou parcourez par thème.', 'info') ?>
    <?php
    $faq = [
        'Démarrer et compte' => [
            ["Faut-il un compte pour utiliser Kitcho ?", "<p>Oui : le menu et les courses sont ceux de votre foyer, ils sont donc liés à un compte. Sans compte, vous pouvez seulement lire ce guide et ouvrir un <b>lien de partage</b> ou une <b>invitation</b> que l'on vous a envoyé.</p>"],
            ["Qu'est-ce qu'un « foyer » ?", "<p>C'est le groupe qui partage les mêmes recettes, le même menu et la même liste de courses : votre famille, votre colocation… Un compte peut appartenir à plusieurs foyers et passer de l'un à l'autre depuis le sélecteur en haut de l'écran.</p>"],
            ["Comment faire entrer ma famille ?", "<p>Page <b>Foyer</b> → « Inviter quelqu'un » → choisissez la durée de validité → « Créer un lien d'invitation », puis envoyez le lien. La personne l'ouvre, crée son compte ou se connecte, et rejoint le foyer. Un lien peut être désactivé à tout moment.</p>"],
            ["J'ai oublié mon mot de passe.", compte_password_login()
                ? "<p>Kitcho ne propose pas encore de réinitialisation par e-mail. Tant que vous êtes connecté quelque part, vous pouvez le changer depuis <b>Mon profil → Mot de passe</b>. Sinon, contactez la personne qui gère votre installation de Kitcho.</p>"
                : "<p>Sur la page de connexion du compte unique, choisissez <b>Mot de passe oublié</b> : vous recevez un lien par e-mail.</p>"],
            ["Je ne reconnais pas un appareil connecté.", "<p><b>Mon profil → Appareils connectés</b> : touchez « Déconnecter » en face de l'appareil, ou « Déconnecter tous les autres ». Changez ensuite votre mot de passe par précaution.</p>"],
            ["Où sont stockées mes données ?", "<p>Sur le serveur qui héberge votre installation de Kitcho, pas chez un tiers. Le fichier de sauvegarde (Foyer → Sauvegarde et transfert) vous permet d'en garder une copie.</p>"],
        ],
        'La semaine et le menu' => [
            ["Le menu généré ne me plaît pas, que faire ?", "<p>Touchez <b>↻</b> sur un repas pour obtenir un autre plat, ou regénérez en cochant « Remplacer les repas déjà planifiés ». Vous pouvez aussi remplacer un repas à la main en le supprimant puis en ajoutant le plat voulu.</p>"],
            ["Pourquoi le bouton « Générer » est-il grisé ?", "<p>Il faut au moins <b>une recette par repas à créer</b>. Si vous avez 8 recettes et demandez 10 repas, Kitcho se bloque et l'explique dans un encadré rouge. Retirez des jours, choisissez « Cette semaine » plutôt que deux semaines, ajoutez des recettes, ou cochez « Inclure des recettes de la communauté ».</p>"],
            ["Pour combien de personnes le menu généré est-il calculé ?", "<p>Pour le nombre indiqué dans le champ <b>Personnes</b> du volet « Générer » (celui de votre foyer par défaut). Chaque repas créé garde ce nombre, et la liste de courses en tient compte. Vous pouvez le changer ensuite repas par repas.</p>"],
            ["Peut-on générer le menu de deux semaines d'un coup ?", "<p>Oui : dans le volet « Générer », choisissez <b>Période → Cette semaine et la suivante</b>. Les mêmes jours sont remplis sur les deux semaines, et la seconde tient compte de la première pour éviter les redites. Passez à la semaine suivante avec la flèche →.</p>"],
            ["À quoi sert « Inclure des recettes de la communauté » ?", "<p>À faire entrer dans votre menu des recettes que d'autres foyers ont rendues publiques. Seules celles qui ont <b>au moins un ingrédient et une étape</b> sont proposées. Celles qui sont retenues sont <b>copiées dans vos recettes</b> (modifiables, supprimables) ; vos propres recettes ne sont jamais écartées, même sans ingrédients. Si aucun foyer ne partage de recette complète, la case est grisée.</p>"],
            ["Pourquoi voit-on souvent les mêmes plats ?", "<p>Le générateur choisit parmi vos recettes (et, si vous le demandez, celles de la communauté). Avec peu de recettes, les répétitions sont inévitables : un avertissement jaune vous prévient sous une recette et demie par repas. Ajoutez-en (la « Liste de plats » va vite), cochez « Inclure des recettes de la communauté » et augmentez « Éviter les plats faits ces dernières… » à 4 ou 6 semaines.</p>"],
            ["Comment déplacer un repas vers un autre jour ?", "<p>Par <a href=\"#deplacer\">glisser-déposer</a> : appui long sur le repas, puis glissez-le sur le jour voulu. Sans glisser : « Modifier » sur le repas, puis changez la date, ou « Reporter au lendemain ».</p>"],
            ["Le glisser-déposer ne se déclenche pas sur mon téléphone.", "<p>Il faut un <b>appui long</b> d'environ une demi-seconde <i>sans bouger</i> le doigt, sur un repas ou l'en-tête d'un jour. Si votre doigt bouge trop tôt, Kitcho comprend que vous faites défiler la page. Un jour sans repas ne peut pas être saisi.</p>"],
            ["Je me suis trompé en déplaçant des repas.", "<p>Refaites le geste en sens inverse : un échange entre deux jours se défait en échangeant les mêmes jours avec les mêmes choix (Midi, Soir ou Les deux). Pour un repas isolé, glissez-le de nouveau vers son jour d'origine.</p>"],
            ["Qu'est-ce qu'un repas « libre » ?", "<p>Un repas dont le nom ne correspond à aucune recette (restaurant, pizza commandée, restes). Il figure au menu, au calendrier et dans le lien de partage, mais n'ajoute rien à la liste de courses.</p>"],
            ["Que signifie le repère ⚠ sur un repas ?", "<p>La recette n'a pas d'ingrédients : elle n'apparaît donc pas dans la liste de courses. Ouvrez-la, touchez « Modifier » et saisissez ses ingrédients, un par ligne.</p>"],
            ["Peut-on planifier deux semaines d'avance, ou revenir en arrière ?", "<p>Oui : les flèches de la page Semaine (et du Calendrier) naviguent sans limite. Chaque semaine a sa propre liste de courses.</p>"],
        ],
        'Recettes' => [
            ["Comment écrire les ingrédients ?", "<p>Un par ligne, la quantité d'abord : « 400 g tomates pelées », « 1 oignon », « 2 gousses d'ail », « 1/2 c. à café de sel ». Pour ranger un ingrédient dans un autre rayon que celui deviné, ajoutez « ; Crèmerie » (ou un autre rayon) en fin de ligne.</p>"],
            ["L'import depuis un lien ne marche pas.", "<p>Certains sites bloquent la lecture. Copiez le texte de la recette et collez-le dans l'onglet <b>Texte collé</b> : c'est la solution qui fonctionne partout. Vérifiez toujours le résultat avant d'enregistrer.</p>"],
            ["Peut-on copier la recette d'un autre foyer ?", "<p>Si ce foyer l'a rendue <b>publique</b>, oui : cochez « Afficher les recettes publiques » dans la liste, ouvrez la recette, puis « Ajouter à mes recettes ». Vous obtenez une copie que vous pouvez modifier. Vos propres notes ne sont jamais partagées.</p>"],
            ["Comment adapter les quantités à plus de monde ?", "<p>Sur la fiche, utilisez − et + à côté de « Pour N personnes » pour recalculer l'affichage. Pour la liste de courses, c'est le nombre de personnes du <b>repas</b> qui compte (« Modifier » sur le repas), et à défaut la valeur par défaut du foyer. Quand vous générez un menu, le champ <b>Personnes</b> du volet fixe ce nombre pour tous les repas créés.</p>"],
            ["À quoi sert la saison d'une recette ?", "<p>À proposer les recettes de saison (case « De saison », tri « De saison d'abord », option du générateur). Si vous ne la renseignez pas, elle est déduite des fruits et légumes de la recette.</p>"],
        ],
        'Courses' => [
            ["Il manque un ingrédient dans la liste.", "<p>Les causes les plus fréquentes : la recette n'a pas d'ingrédients (bandeau jaune sur la liste), le repas est un repas libre, ou il n'est pas dans la semaine affichée. Vous pouvez aussi ajouter l'article à la main.</p>"],
            ["Peut-on cocher sans réseau ?", "<p>Oui. Vos coches sont gardées sur l'appareil et envoyées dès que le réseau revient. Un bandeau « Hors connexion » vous le rappelle.</p>"],
            ["La liste a changé sous mes yeux.", "<p>Quelqu'un d'autre du foyer a modifié la liste ou le menu. Touchez « Actualiser » dans le bandeau « Liste modifiée ».</p>"],
            ["Comment envoyer la liste à quelqu'un qui n'a pas Kitcho ?", "<p>Menu ⋯ de la page Courses → « Copier la liste » (puis collez dans un message), « Imprimer », ou créez un <b>lien de partage</b> depuis la page Semaine pour qu'il la consulte en ligne.</p>"],
            ["Comment décocher toute la liste ?", "<p>Menu ⋯ → « Tout décocher » (une confirmation est demandée).</p>"],
            ["L'écran de mon téléphone s'éteint en magasin.", "<p>Activez « Écran allumé » au-dessus de la liste (le bouton n'apparaît que si votre appareil le permet).</p>"],
        ],
        'Calendrier, partage et appli' => [
            ["Comment voir mes repas dans mon agenda ?", "<p>Page <b>Calendrier</b> → « Créer le lien d'abonnement », puis abonnez-vous (Google : « À partir de l'URL » ; Apple : « S'abonner depuis cet appareil »). Il se met à jour tout seul, avec un délai qui dépend de votre agenda.</p>"],
            ["J'ai partagé mon lien d'abonnement par erreur.", "<p>Sur la page Calendrier, « Générer un nouveau lien » rend l'ancien inutilisable, ou « Désactiver » coupe l'abonnement.</p>"],
            ["Que voit une personne avec le lien de partage ?", "<p>Le menu et la liste de courses de la semaine partagée, en lecture seule, sans compte. Elle ne peut rien modifier. « Supprimer le lien de partage » (menu ⋯ de la page Semaine) le désactive.</p>"],
            ["Comment installer Kitcho sur mon téléphone ?", "<p>Android (Chrome) : menu ⋮ → « Installer l'application ». iPhone (Safari) : Partager → « Sur l'écran d'accueil ». Détails dans la section <a href=\"#appli\">Installer l'app</a>.</p>"],
            ["Je ne vois pas l'heure ni la batterie en plein écran.", "<p>Fermez complètement l'application installée puis rouvrez-la : la barre d'état du téléphone doit s'afficher. Si elle reste absente, réinstallez l'icône depuis le navigateur.</p>"],
            ["Une ancienne version s'affiche encore.", "<p>Fermez complètement l'application (la retirer des applications récentes) puis rouvrez-la : elle se recharge à la prochaine ouverture avec le réseau.</p>"],
        ],
    ];
    ?>
    <div class="gd-faq-search">
        <?= icon('search') ?>
        <input class="k-input" type="search" placeholder="Rechercher dans la FAQ…" aria-label="Rechercher dans la FAQ" autocomplete="off" data-faq-filter>
    </div>
    <div class="gd-faq" data-faq>
        <?php foreach ($faq as $group => $items): ?>
            <h3 class="gd-faq__group" data-faq-group><?= e($group) ?></h3>
            <?php foreach ($items as [$q, $a]): ?>
                <details data-faq-item>
                    <summary><?= e($q) ?><?= icon('down') ?></summary>
                    <div class="gd-faq__a"><?= $a ?></div>
                </details>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <p class="gd-faq-empty" data-faq-empty hidden>Aucune question ne correspond. Essayez un autre mot, ou parcourez les sections ci-dessus.</p>
    </div>
</section>

<footer class="gd-end">
    <p>Il vous manque une réponse ? Demandez à la personne qui gère votre installation de <?= e($app) ?>.</p>
    <div class="row-form">
        <?php if ($loggedIn): ?>
            <a class="k-btn k-btn--primary" href="<?= e(url('/week')) ?>"><?= icon('week', 'sm') ?>Ouvrir la semaine</a>
            <a class="k-btn k-btn--secondary" href="<?= e(url('/profile')) ?>">Retour au profil</a>
        <?php else: ?>
            <?php if ($canRegister): ?><a class="k-btn k-btn--primary" href="<?= e(url('/register')) ?>">Créer un compte</a><?php endif; ?>
            <a class="k-btn k-btn--secondary" href="<?= e(url('/login')) ?>">Se connecter</a>
        <?php endif; ?>
    </div>
    <a class="k-btn k-btn--ghost k-btn--sm gd-top" href="#main"><?= icon('up', 'sm') ?>Haut de page</a>
</footer>
</div>
