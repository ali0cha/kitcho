<?php $tab = $tab ?? 'liste'; require ROOT . '/views/recipes/_import_tabs.php'; ?>

<?php if ($tab === 'liste'): ?>
<section class="k-card k-card--pad">
    <form method="post" action="<?= e(url('/recipes/import')) ?>" class="stack">
        <?= csrf_field() ?>
        <div class="k-field"><label class="k-label" for="names">Un plat par ligne</label>
            <textarea class="k-textarea" id="names" name="names" rows="8" autofocus placeholder="Pâtes carbonara&#10;Soupe aux chicons&#10;Quiche saumon épinards"></textarea>
            <p class="k-help">Pour ajouter vite vos plats habituels, sans ingrédients. La catégorie est devinée, les doublons sont ignorés.</p></div>
        <div><button class="k-btn k-btn--primary">Ajouter les plats</button></div>
    </form>
</section>
<?php else: ?>
<section class="k-card k-card--pad stack">
    <p class="k-help">Pour transférer vos recettes avec leurs ingrédients vers une autre installation de Kitcho. Les recettes déjà présentes (même nom) ne sont pas modifiées.</p>
    <form method="post" action="<?= e(url('/recipes/import-file')) ?>" enctype="multipart/form-data" class="row-form">
        <?= csrf_field() ?>
        <div class="k-field grow"><label class="k-label" for="file">Fichier d'export (.json)</label>
            <input class="k-input" id="file" type="file" name="file" accept=".json,application/json" required></div>
        <button class="k-btn k-btn--primary">Importer</button>
    </form>
    <p><a class="k-btn k-btn--secondary k-btn--sm" href="<?= e(url('/recipes/export')) ?>" download><?= icon('down', 'sm') ?>Exporter mes recettes</a></p>
</section>
<?php endif; ?>
