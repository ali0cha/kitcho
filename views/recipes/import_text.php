<a class="k-btn k-btn--ghost k-btn--sm back-link" href="<?= e(url('/recipes')) ?>"><?= icon('left', 'sm') ?>Recettes</a>
<h1 class="page-title">Coller une recette</h1>

<section class="k-card k-card--pad">
    <form method="post" action="<?= e(url('/recipes/import-text')) ?>" class="stack">
        <?= csrf_field() ?>
        <div class="k-field">
            <label class="k-label" for="imp-text">Texte de la recette</label>
            <textarea class="k-input" id="imp-text" name="text" rows="14" required autofocus maxlength="30000"
                      placeholder="Gratin dauphinois&#10;Pour 4 personnes&#10;Préparation : 20 min · Cuisson : 1 h&#10;&#10;Ingrédients&#10;800 g de pommes de terre&#10;20 cl de crème fraîche&#10;…&#10;&#10;Préparation&#10;1. Préchauffez le four à 180 °C.&#10;…"><?= e($text ?? '') ?></textarea>
            <p class="k-help">Collez la recette en entier : titre, ingrédients et préparation. Kitcho reconnaît les quantités et unités, les étapes, le nombre de personnes et les durées. Vous pourrez tout vérifier et corriger avant d'enregistrer.</p>
        </div>
        <div class="row-form">
            <button class="k-btn k-btn--primary"><?= icon('down') ?>Lire la recette</button>
            <a class="k-btn k-btn--ghost" href="<?= e(url('/recipes/import-url')) ?>">Importer depuis un lien</a>
        </div>
    </form>
</section>

<section class="k-card k-card--pad">
    <h2>Pour un meilleur résultat</h2>
    <ul class="plain pwa-steps">
        <li>Gardez les intertitres « Ingrédients » et « Préparation » : c'est ce qui permet à Kitcho de séparer les deux sans se tromper.</li>
        <li>Une ligne par ingrédient, avec la quantité en premier (« 2 c. à soupe d'huile », « 1/2 chou », « une pincée de sel »).</li>
        <li>Sans intertitres, Kitcho essaie de deviner, et vous prévient de bien relire.</li>
    </ul>
</section>
