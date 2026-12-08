<?php
/** @var string $app */
/** @var string $version */
$d = new DateTimeImmutable($version);
$host = (string) parse_url(abs_url('/'), PHP_URL_HOST);
?>
<link rel="stylesheet" href="<?= e(asset('legal.css')) ?>">
<article class="legal">
    <p class="legal__kicker"><?= e($app) ?></p>
    <h1>Conditions d'utilisation</h1>
    <p class="legal__date">Version du <?= e($d->format('j') . ' ' . month_name($d) . ' ' . $d->format('Y')) ?></p>

    <div class="legal__sum">
        <p>En bref</p>
        <ul>
            <li><?= e($app) ?> est un projet personnel, gratuit, proposé <b>tel quel</b> : sans garantie, sans engagement de disponibilité, et susceptible de changer ou de s'arrêter.</li>
            <li>Les recettes, quantités, menus et listes de courses sont des <b>aides</b> : il vous revient de les vérifier, surtout en cas d'allergie, d'intolérance ou de régime particulier.</li>
            <li>Vous gardez vos contenus, mais vous êtes responsable de ce que vous publiez, importez ou partagez.</li>
            <li>Vous utilisez le service à vos risques et périls, <b>en particulier pour tout usage non prévu</b>.</li>
            <li>Pensez à exporter régulièrement vos données.</li>
        </ul>
    </div>

    <ol class="legal__toc">
        <li><a href="#objet">1. Objet et acceptation</a></li>
        <li><a href="#service">2. Un service gratuit, en l'état</a></li>
        <li><a href="#compte">3. Compte, foyers et liens secrets</a></li>
        <li><a href="#contenus">4. Vos contenus</a></li>
        <li><a href="#interdits">5. Usages interdits ou non prévus</a></li>
        <li><a href="#sante">6. Recettes, alimentation et santé</a></li>
        <li><a href="#donnees">7. Données, sauvegardes, disponibilité</a></li>
        <li><a href="#pi">8. Propriété intellectuelle</a></li>
        <li><a href="#tiers">9. Contenus et services de tiers</a></li>
        <li><a href="#responsabilite">10. Limitation de responsabilité</a></li>
        <li><a href="#garantie">11. Garantie de l'utilisateur</a></li>
        <li><a href="#fin">12. Suspension et fin</a></li>
        <li><a href="#modifs">13. Modifications</a></li>
        <li><a href="#generales">14. Dispositions générales</a></li>
        <li><a href="#droit">15. Droit applicable et litiges</a></li>
        <li><a href="#contact">16. Contact</a></li>
    </ol>

    <h2 id="objet">1. Objet et acceptation</h2>
    <p><?= e($app) ?> est une application web de planification de repas et de listes de courses, proposée à titre de projet personnel et non professionnel par <b><?= legal_publisher() ?></b> (« l'éditeur »). Ces conditions régissent l'accès et l'utilisation du service disponible à l'adresse <b><?= e($host) ?></b> (« le service »).</p>
    <p>En créant un compte, en cochant la case d'acceptation ou en continuant à utiliser le service, vous déclarez avoir lu ces conditions et les accepter, ainsi que la <a href="<?= e(url('/confidentialite')) ?>">déclaration de confidentialité</a>. Si vous ne les acceptez pas, n'utilisez pas le service. Le service est réservé aux personnes d'au moins 16 ans.</p>

    <h2 id="service">2. Un service gratuit, fourni « en l'état »</h2>
    <p>Le service est gratuit et fourni <b>« tel quel »</b> et <b>« selon disponibilité »</b>. L'éditeur ne donne aucune garantie, expresse ou implicite, notamment quant à son exactitude, sa fiabilité, sa sécurité absolue, son adéquation à un besoin particulier, son fonctionnement ininterrompu ou sans erreur, ou l'absence de défaut, dans la mesure permise par la loi.</p>
    <p>Le service évolue en permanence. L'éditeur peut à tout moment, sans préavis ni indemnité, modifier, limiter, suspendre ou arrêter tout ou partie du service (fonctions, accès, capacité de stockage, inscriptions). Il s'efforcera, sans y être tenu, de laisser un délai raisonnable pour exporter vos données quand l'arrêt est prévisible.</p>
    <p>Aucun support n'est garanti. Les réponses aux demandes sont données quand l'éditeur le peut.</p>

    <h2 id="compte">3. Compte, foyers et liens secrets</h2>
    <ul>
        <li><b>Exactitude et mot de passe.</b> Vous fournissez des informations exactes et gardez votre mot de passe confidentiel. Tout ce qui est fait depuis votre compte est réputé fait par vous. Prévenez l'éditeur sans délai en cas d'accès non autorisé.</li>
        <li><b>Foyers.</b> Les membres d'un foyer partagent les recettes, les menus et les listes, et voient les noms et adresses e-mail des autres membres. L'administrateur du foyer invite et retire les membres et peut supprimer le foyer, et donc tout son contenu, y compris les contributions des autres membres. Vous ne rejoignez un foyer, et n'y invitez des personnes, que si vous acceptez ces conséquences.</li>
        <li><b>Liens secrets.</b> Les liens de partage de semaine, d'abonnement au calendrier et d'invitation donnent accès à des informations à toute personne qui les possède, sans compte. Vous êtes seul responsable des personnes à qui vous les transmettez et de leur éventuelle diffusion (messagerie, agenda partagé, réseaux sociaux…). Régénérez ou désactivez un lien dès qu'il a pu fuiter. L'éditeur n'est pas responsable de l'usage d'un lien que vous avez diffusé.</li>
        <li><b>Un compte, une personne.</b> Ne cédez pas, ne vendez pas et ne louez pas votre compte.</li>
    </ul>

    <h2 id="contenus">4. Vos contenus</h2>
    <p>Vos recettes, notes, noms de foyer, menus et listes (« vos contenus ») restent les vôtres. Pour que le service fonctionne, vous accordez à l'éditeur une licence mondiale, gratuite et non exclusive, pour la durée d'existence de votre compte, d'héberger, de reproduire, d'afficher et d'adapter techniquement vos contenus (par exemple recalculer des quantités ou les mettre en page) dans le seul but de faire fonctionner le service.</p>
    <p><b>Recettes publiques.</b> Si vous marquez une recette « publique », vous autorisez tous les foyers du service à la voir (avec le nom de votre foyer) et à la copier dans leur propre foyer, y compris après que vous l'avez dépubliée pour les copies déjà faites. Ne rendez publique que ce que vous avez le droit de partager.</p>
    <p><b>Vous êtes responsable de vos contenus.</b> Vous garantissez que vous avez le droit de les saisir, de les importer et, s'il y a lieu, de les rendre publics, et qu'ils ne violent ni la loi, ni les droits de tiers (droit d'auteur, vie privée, image, marques, secrets…). L'import depuis une page web ou un texte collé est un outil de commodité personnelle : les recettes, textes et photos de sites tiers sont protégés par leurs auteurs et leurs conditions d'utilisation, et il vous appartient de les respecter. L'éditeur ne contrôle pas les contenus avant leur mise en ligne.</p>
    <p><b>Retrait.</b> L'éditeur peut, à sa seule appréciation et sans préavis, masquer ou supprimer tout contenu, ou suspendre tout compte, qui lui paraît contraire à ces conditions, illicite ou nuisible. Pour signaler un contenu, écrivez à <?= legal_contact() ?> en indiquant la recette concernée et le motif.</p>

    <h2 id="interdits">5. Usages interdits ou non prévus</h2>
    <p><?= e($app) ?> est conçu pour <b>planifier les repas d'un foyer et préparer ses courses</b>, via l'application elle-même, comme décrit dans le <a href="<?= e(url('/guide')) ?>">guide d'utilisation</a>. Il est interdit, sans accord écrit préalable de l'éditeur, de :</p>
    <ul>
        <li>accéder au service par des moyens automatisés (robots, scripts, robots d'indexation, moissonnage ou « scraping »), ou extraire, copier ou republier tout ou partie de la base de recettes ou des contenus d'autres utilisateurs ;</li>
        <li>tenter de contourner, tester ou compromettre la sécurité du service : analyse de vulnérabilités, intrusion, déni de service, tests de charge, force brute sur les comptes, usurpation d'identité ou d'accès, collecte d'identifiants ;</li>
        <li>détourner la fonction d'import par adresse web pour sonder des réseaux, atteindre des adresses internes, ou faire télécharger des contenus sans lien avec des recettes ;</li>
        <li>utiliser le service comme espace de stockage, d'hébergement, de diffusion ou de messagerie, ou y publier du contenu étranger à la cuisine (publicité, spam, contenus illicites, haineux, pornographiques, trompeurs, malveillants ou portant atteinte à autrui) ;</li>
        <li>procéder à de l'ingénierie inverse, décompiler ou copier le code, l'interface, les textes ou les images, sauf dans la mesure où la loi l'autorise malgré cette interdiction ;</li>
        <li>créer des comptes en masse, partager un compte, revendre ou exploiter le service à des fins commerciales ou de restauration collective ou professionnelle ;</li>
        <li>utiliser le service d'une manière qui nuise à son fonctionnement ou à d'autres utilisateurs.</li>
    </ul>
    <p><b>Tout usage qui n'est pas celui décrit ci-dessus est un usage non prévu.</b> L'éditeur ne l'a ni conçu, ni testé, ni anticipé, et ne le garantit pas. Il en va ainsi, par exemple, d'une utilisation en restauration collective, en cantine, en établissement de soins ou en diététique encadrée, de tout contexte où une erreur pourrait causer un dommage corporel, matériel ou financier, des détournements techniques des fonctions du service, et de toute installation modifiée ou auto-hébergée par un tiers. Vous utilisez alors le service entièrement à vos risques et périls, et l'éditeur décline, dans toute la mesure permise par la loi, toute responsabilité à cet égard.</p>
    <p>En cas de manquement, l'éditeur peut sans préavis bloquer l'accès, supprimer des contenus ou le compte, et se réserve le droit d'agir en justice.</p>

    <h2 id="sante">6. Recettes, alimentation et santé</h2>
    <p><b><?= e($app) ?> ne fournit aucun conseil médical, diététique ou nutritionnel</b> et n'est pas un dispositif de santé. Les menus générés, les recettes, les catégories (« végétarien »…), les saisons, les temps de préparation, les quantités, les conversions et les listes de courses sont des <b>aides à l'organisation</b>, calculées automatiquement à partir de ce qui a été saisi ou importé. Ils peuvent comporter des erreurs, des oublis ou des doublons (par exemple lors d'un import, d'un changement du nombre de personnes ou du regroupement d'ingrédients).</p>
    <ul>
        <li><b>Allergies, intolérances, régimes.</b> Le service ne détecte ni les allergènes, ni les incompatibilités alimentaires. Vérifiez toujours la composition des produits et des recettes, et, en cas de doute ou de contrainte médicale, demandez conseil à un professionnel de santé.</li>
        <li><b>Sécurité alimentaire et cuisine.</b> Cuisson, température, conservation, hygiène, usage d'ustensiles et d'appareils : vous décidez et vous en répondez. Une recette ou une durée affichée ne remplace pas votre jugement.</li>
        <li><b>Achats et gaspillage.</b> Une liste de courses ou un menu peuvent être incomplets ou inadaptés ; vérifiez avant d'acheter ou de cuisiner.</li>
    </ul>
    <p>L'éditeur n'est pas responsable, dans la mesure permise par la loi, des intoxications, réactions allergiques, brûlures, blessures, régimes déséquilibrés, achats inutiles, gaspillages ou autres dommages liés à la préparation, à l'achat ou à la consommation d'un plat ou d'un produit, même s'ils découlent d'une information fournie ou calculée par le service.</p>

    <h2 id="donnees">7. Données, sauvegardes, disponibilité</h2>
    <p>Le service peut être interrompu, ralenti, ou perdre des données (panne, erreur, maintenance, mise à jour, attaque, défaillance de l'hébergeur ou de votre appareil, mode hors-ligne). L'éditeur ne garantit ni disponibilité, ni conservation, ni restauration de vos données. <b>Vous êtes seul responsable de sauvegarder vos données</b> : exportez régulièrement votre foyer et vos recettes depuis l'application. Le contenu mis en cache sur votre appareil pour le mode hors-ligne peut différer de celui du serveur.</p>
    <p>Un compte resté inactif plus de 24 mois peut être supprimé, avec un préavis raisonnable lorsque c'est possible. Les modalités de traitement des données personnelles sont décrites dans la <a href="<?= e(url('/confidentialite')) ?>">déclaration de confidentialité</a>.</p>

    <h2 id="pi">8. Propriété intellectuelle</h2>
    <p>Le service (code, interface, design, textes, guide, illustrations, nom et logo) est © 2026 aliocha.xyz, tous droits réservés, sauf licence distincte expressément indiquée avec le code source. Les captures d'écran du guide sont des illustrations fictives. Vous disposez uniquement d'un droit d'utilisation personnel, non exclusif, non transférable et révocable du service, conformément à ces conditions. Aucun autre droit ne vous est cédé.</p>

    <h2 id="tiers">9. Contenus et services de tiers</h2>
    <p>Le service peut afficher ou importer des contenus de tiers (autres utilisateurs, sites de recettes) et dépend de services de tiers (hébergeur, réseau, navigateur, système de votre téléphone, installation sur l'écran d'accueil). L'éditeur ne contrôle pas ces contenus et services, n'en garantit ni l'exactitude, ni la licéité, ni la disponibilité, et n'est pas responsable de leurs défaillances ni des dommages qui en résultent. Les liens vers des sites externes sont fournis pour votre commodité et n'impliquent aucune approbation.</p>

    <h2 id="responsabilite">10. Limitation de responsabilité</h2>
    <p class="legal__caps">DANS TOUTE LA MESURE PERMISE PAR LA LOI, L'ÉDITEUR NE PEUT ÊTRE TENU RESPONSABLE DES DOMMAGES INDIRECTS, ACCESSOIRES, SPÉCIAUX OU CONSÉCUTIFS, NI DE LA PERTE DE DONNÉES, DE PROFITS, DE CLIENTÈLE, DE TEMPS OU D'OPPORTUNITÉS, NI DES DOMMAGES LIÉS À UN USAGE NON PRÉVU, À UNE INDISPONIBILITÉ, À UN BOGUE, À UNE ERREUR DE CALCUL OU DE CONTENU, À UN ACCÈS NON AUTORISÉ DÛ À UN LIEN OU À UN MOT DE PASSE QUE VOUS AVEZ DIVULGUÉ, OU AUX AGISSEMENTS D'AUTRES UTILISATEURS OU DE TIERS.</p>
    <p>Le service étant gratuit, la responsabilité totale de l'éditeur envers vous, pour l'ensemble des réclamations de toute nature, est limitée, dans la mesure permise par la loi, à <b>cent euros (100 €)</b>.</p>
    <p>Ces limitations ne s'appliquent pas dans la mesure où la loi les interdit. Rien dans ces conditions n'exclut ni ne limite la responsabilité de l'éditeur en cas de dol (faute intentionnelle), de faute lourde lorsque la loi ne permet pas de l'exclure, de dommage corporel ou de décès causé par sa faute, ni les droits impératifs dont vous bénéficiez en tant que consommateur.</p>

    <h2 id="garantie">11. Garantie de l'utilisateur</h2>
    <p>Dans la mesure permise par la loi, vous garantissez l'éditeur contre toute réclamation, demande, perte, condamnation, coût et frais (y compris d'avocat, raisonnables) d'un tiers découlant de vos contenus, de votre violation de ces conditions ou de la loi, ou d'un usage non prévu ou interdit du service par vous ou par les personnes à qui vous avez donné accès (membres de votre foyer, destinataires de vos liens).</p>

    <h2 id="fin">12. Suspension et fin</h2>
    <p>L'éditeur peut suspendre ou supprimer votre accès ou votre compte à tout moment, avec ou sans motif, notamment en cas de manquement à ces conditions, d'abus, de risque pour la sécurité, d'inactivité ou d'arrêt du service. Vous pouvez cesser d'utiliser le service quand vous le souhaitez, supprimer votre foyer si vous en êtes l'administrateur, et demander la suppression de votre compte (voir la déclaration de confidentialité). Les clauses qui, par nature, doivent survivre (contenus, propriété intellectuelle, responsabilité, garantie, droit applicable) restent en vigueur après la fin de votre accès.</p>

    <h2 id="modifs">13. Modifications</h2>
    <p>L'éditeur peut modifier ces conditions, par exemple pour tenir compte d'une évolution du service ou de la loi. La date en haut de page indique la version en vigueur, et l'éditeur s'efforcera de signaler un changement important dans l'application. En continuant à utiliser le service après la mise en ligne de la nouvelle version, vous l'acceptez ; sinon, cessez de l'utiliser et demandez la suppression de votre compte.</p>

    <h2 id="generales">14. Dispositions générales</h2>
    <ul>
        <li><b>Intégralité.</b> Ces conditions et la déclaration de confidentialité forment l'accord complet entre vous et l'éditeur au sujet du service.</li>
        <li><b>Divisibilité.</b> Si une clause est jugée nulle ou inapplicable, les autres restent en vigueur ; la clause concernée est remplacée par la clause valable la plus proche de son but.</li>
        <li><b>Non-renonciation.</b> Ne pas exercer un droit n'est pas y renoncer.</li>
        <li><b>Cession.</b> L'éditeur peut céder ces conditions et le service ; vous ne le pouvez pas sans son accord.</li>
        <li><b>Force majeure.</b> L'éditeur n'est pas responsable d'un manquement dû à un événement échappant à son contrôle raisonnable (panne de réseau, d'électricité ou d'hébergeur, cyberattaque, décision d'une autorité, catastrophe…).</li>
        <li><b>Langue.</b> Les présentes conditions sont rédigées en français, qui fait foi.</li>
    </ul>

    <h2 id="droit">15. Droit applicable et litiges</h2>
    <p>Ces conditions sont soumises au droit belge. Avant toute action, contactez l'éditeur pour tenter de régler le différend à l'amiable. À défaut, les tribunaux belges compétents sont seuls compétents, sauf disposition légale impérative contraire. Si vous agissez en tant que consommateur, vous conservez le bénéfice des dispositions impératives de protection du consommateur de votre pays de résidence.</p>

    <h2 id="contact">16. Contact</h2>
    <p>Pour toute question, signalement de contenu ou demande liée à vos données : <?= legal_contact() ?>.</p>

    <p class="legal__end">© 2026 aliocha.xyz · <a href="<?= e(url('/confidentialite')) ?>">Déclaration de confidentialité</a> · <a href="<?= e(url($loggedIn ? '/profile' : '/')) ?>">Retour</a></p>
</article>
