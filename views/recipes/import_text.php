<?php $tab = 'texte'; require ROOT . '/views/recipes/_import_tabs.php'; ?>

<section class="k-card k-card--pad">
    <form method="post" action="<?= e(url('/recipes/import-text')) ?>" class="stack">
        <?= csrf_field() ?>
        <div class="k-field">
            <label class="k-label" for="imp-text">Texte de la recette</label>
            <textarea class="k-input" id="imp-text" name="text" rows="14" required autofocus maxlength="30000"
                      placeholder="Gratin dauphinois&#10;Pour 4 personnes&#10;Préparation : 20 min · Cuisson : 1 h&#10;&#10;Ingrédients&#10;800 g de pommes de terre&#10;20 cl de crème fraîche&#10;…&#10;&#10;Préparation&#10;1. Préchauffez le four à 180 °C.&#10;…"><?= e($text ?? '') ?></textarea>
            <p class="k-help">Titre, ingrédients et préparation, tels quels. Gardez si possible les intertitres « Ingrédients » et « Préparation ». Vous vérifiez avant d'enregistrer.</p>
        </div>
        <div><button class="k-btn k-btn--primary"><?= icon('down') ?>Lire la recette</button></div>
    </form>
</section>
