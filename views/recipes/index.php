<div class="page-head">
    <h1 class="page-title">Recettes <span class="k-count" data-filter-count data-total="<?= (int) $total ?>"><?= (int) $total ?></span></h1>
    <div class="page-head__actions">
        <a class="k-btn k-btn--secondary k-btn--sm" href="<?= e(url('/recipes/import-url')) ?>">Importer</a>
        <a class="k-btn k-btn--primary k-btn--sm" href="<?= e(url('/recipes/new')) ?>"><?= icon('plus', 'sm') ?>Nouvelle recette</a>
    </div>
</div>

<form method="get" class="filters" data-live-filter role="search">
    <div class="k-searchbox filters__search">
        <?= icon('search') ?>
        <input class="k-input" type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher une recette…" aria-label="Rechercher une recette" autocomplete="off" autofocus data-filter-input>
    </div>
    <span class="k-selectwrap">
        <select class="k-select" name="cat" aria-label="Catégorie" data-filter-cat>
            <option value="">Catégories</option>
            <?php foreach (CATEGORIES as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $cat === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select><?= icon('down', 'sm') ?>
    </span>
    <span class="k-selectwrap">
        <select class="k-select" name="sort" aria-label="Tri" data-autosubmit>
            <?php foreach (['name' => 'Nom', 'season' => 'De saison d\'abord', 'times' => 'Les plus planifiées', 'last' => 'Dernière fois', 'recent' => 'Ajoutées récemment'] as $k => $label): ?>
                <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select><?= icon('down', 'sm') ?>
    </span>
    <label class="k-check filters__season"><input type="checkbox" name="saison" value="1" data-filter-season <?= $seasonOn ? 'checked' : '' ?>><?= icon('leaf', 'sm') ?>De saison en <?= e(month_name($seasonMonth)) ?></label>
    <?php if ($publicCount || $pub): ?>
        <label class="k-check filters__pub"><input type="checkbox" name="pub" value="1" data-autosubmit <?= $pub ? 'checked' : '' ?>>Afficher les recettes publiques<?= $publicCount ? ' (' . (int) $publicCount . ')' : '' ?></label>
    <?php endif; ?>
</form>

<?php if (!$recipes && !$public): ?>
    <section class="k-card k-empty">
        <?= empty_art() ?>
        <h2>Aucune recette pour le moment</h2>
        <p>Ajoutez votre première recette, ou importez-en depuis un lien, un texte ou une liste de plats.</p>
        <div class="row-form"><a class="k-btn k-btn--primary" href="<?= e(url('/recipes/new')) ?>">Nouvelle recette</a><a class="k-btn k-btn--secondary" href="<?= e(url('/recipes/import-url')) ?>">Importer</a></div>
    </section>
<?php else: ?>
<div class="k-card flush">
    <?php if (!$recipes): ?><p class="k-muted center rec-none">Vous n'avez pas encore de recette à vous.</p><?php endif; ?>
    <ul class="plain rec-list">
    <?php foreach ($recipes as $r): ?>
        <li class="rec-row" data-filter-row data-name="<?= e(norm_key($r['name'])) ?>" data-cat="<?= e($r['category']) ?>" data-season="<?= e($season[(int) $r['id']]['status']) ?>">
            <form method="post" action="<?= e(url('/recipes/' . (int) $r['id'] . '/favorite')) ?>" class="inline">
                <?= csrf_field() ?><input type="hidden" name="back" value="<?= e(request_app_path()) ?>">
                <button class="k-iconbtn fav<?= $r['favorite'] ? ' is-on' : '' ?>" aria-pressed="<?= $r['favorite'] ? 'true' : 'false' ?>"
                        aria-label="<?= $r['favorite'] ? 'Retirer des favoris' : 'Ajouter aux favoris' ?> : <?= e($r['name']) ?>"><?= icon($r['favorite'] ? 'starfill' : 'star') ?></button>
            </form>
            <?= thumb($r['category']) ?>
            <a class="rec-main" href="<?= e(url('/recipes/' . (int) $r['id'])) ?>">
                <b><?= e($r['name']) ?></b>
                <?php
                // Seulement ce qui aide à choisir : quand on l'a mangée, et s'il manque les ingrédients.
                $meta = [];
                if ($r['last_planned']) { $meta[] = 'Dernière fois le ' . date('d/m/Y', strtotime($r['last_planned'])) . ((int) $r['times_planned'] > 1 ? ' · ' . (int) $r['times_planned'] . '×' : ''); }
                if (!$r['ingredient_count']) { $meta[] = 'sans ingrédients'; }
                ?>
                <?php if ($meta): ?><span class="k-meta"><?= e(implode(' · ', $meta)) ?></span><?php endif; ?>
            </a>
            <span class="rec-badges">
                <?= cat_badge($r['category']) ?>
                <?= season_badge($season[(int) $r['id']]) ?>
                <?php if (!empty($r['is_public'])): ?><span class="k-badge k-badge--public" title="Visible par les autres foyers"><?= icon('share', 'sm') ?>publique</span><?php endif; ?>
                <?php if (!$r['auto_ok']): ?><span class="k-badge k-badge--manual" title="Exclue de la génération automatique">manuelle</span><?php endif; ?>
            </span>
        </li>
    <?php endforeach; ?>
    </ul>
    <?php if ($public): ?>
        <h2 class="rec-public-title"><?= icon('share') ?>Recettes publiques d'autres foyers <span class="k-meta">lecture seule · ajoutez-les à vos recettes pour les modifier et les planifier</span></h2>
        <ul class="plain rec-list">
        <?php foreach ($public as $r): ?>
            <li class="rec-row rec-row--public" data-filter-row data-name="<?= e(norm_key($r['name'])) ?>" data-cat="<?= e($r['category']) ?>" data-season="<?= e($season[(int) $r['id']]['status']) ?>">
                <?= thumb($r['category']) ?>
                <a class="rec-main" href="<?= e(url('/recipes/' . (int) $r['id'])) ?>">
                    <b><?= e($r['name']) ?></b>
                    <span class="k-meta">Partagée par <?= e($r['owner_name']) ?> · <?= $r['ingredient_count'] ? (int) $r['ingredient_count'] . ' ' . plural((int) $r['ingredient_count'], 'ingrédient', 'ingrédients') : 'sans ingrédients' ?></span>
                </a>
                <span class="rec-badges"><?= cat_badge($r['category']) ?><?= season_badge($season[(int) $r['id']]) ?><span class="k-badge k-badge--public"><?= icon('share', 'sm') ?>publique</span></span>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <p class="k-muted center filter-empty" data-filter-empty hidden>Aucune recette ne correspond.</p>
</div>
<?php endif; ?>
