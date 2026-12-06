<?php $tab = 'lien'; require ROOT . '/views/recipes/_import_tabs.php'; ?>

<section class="k-card k-card--pad">
    <form method="post" action="<?= e(url('/recipes/import-url')) ?>" class="stack">
        <?= csrf_field() ?>
        <div class="k-field">
            <label class="k-label" for="imp-url">Adresse de la recette</label>
            <input class="k-input" id="imp-url" type="url" name="url" value="<?= e($url ?? '') ?>" required autofocus maxlength="2000"
                   placeholder="https://www.marmiton.org/recettes/…" inputmode="url" autocomplete="off" autocapitalize="off" spellcheck="false">
            <p class="k-help">Kitcho lit la page (titre, ingrédients, étapes, durées, portions). Vous vérifiez avant d'enregistrer.</p>
        </div>
        <div class="row-form">
            <button class="k-btn k-btn--primary" data-busy="Lecture de la page…"><?= icon('down') ?>Importer la recette</button>
        </div>
    </form>
</section>

<details class="k-details">
    <summary><?= icon('info') ?>Quels sites fonctionnent ?<?= icon('down') ?></summary>
    <div class="k-details__body">
        <ul class="plain pwa-steps">
            <li>La plupart des sites de cuisine (Marmiton, 750g, CuisineAZ, Ricardo, HelloFresh, blogs…) : ils publient leurs recettes dans un format standard.</li>
            <li>Les photos ne sont pas copiées ; le lien d'origine reste dans la recette.</li>
            <li>Si un site bloque la lecture, copiez le texte de la recette et utilisez l'onglet « Texte collé ».</li>
        </ul>
    </div>
</details>
