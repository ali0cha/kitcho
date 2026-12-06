<?php
/** En-tête commun des pages d'import, avec onglets. Attend : $tab ('lien' | 'texte' | 'liste' | 'fichier'). */
$tabs = [
    'lien'    => ['Lien', url('/recipes/import-url'), 'link'],
    'texte'   => ['Texte collé', url('/recipes/import-text'), 'copy'],
    'liste'   => ['Liste de plats', url('/recipes/import', ['tab' => 'liste']), 'list'],
    'fichier' => ['Fichier', url('/recipes/import', ['tab' => 'fichier']), 'down'],
];
?>
<a class="k-btn k-btn--ghost k-btn--sm back-link" href="<?= e(url('/recipes')) ?>"><?= icon('left', 'sm') ?>Recettes</a>
<h1 class="page-title">Importer des recettes</h1>
<nav class="k-tabs" aria-label="Type d'import">
    <?php foreach ($tabs as $k => [$label, $href, $ic]): ?>
        <a class="k-tabs__tab" href="<?= e($href) ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
