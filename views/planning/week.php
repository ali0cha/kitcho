<?php
$prev = $monday->modify('-7 days');
$next = $monday->modify('+7 days');
$isThisWeek = ymd($monday) === ymd(monday_of(today()));
$todayStr = ymd(today());
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Semaine du <?= e($monday->format('j')) ?> <?= e(month_name($monday)) ?></h1>
        <p class="k-muted"><?= e(fmt_week_range($monday)) ?> · <?= (int) $meals ?> <?= plural((int) $meals, 'repas planifié', 'repas planifiés') ?></p>
    </div>
    <div class="page-head__actions">
        <a class="k-iconbtn k-iconbtn--tint" href="<?= e(url('/week', ['d' => ymd($prev)])) ?>" aria-label="Semaine précédente"><?= icon('left') ?></a>
        <a class="k-btn k-btn--secondary k-btn--sm<?= $isThisWeek ? ' is-disabled' : '' ?>" href="<?= e(url('/week')) ?>">Aujourd'hui</a>
        <a class="k-iconbtn k-iconbtn--tint" href="<?= e(url('/week', ['d' => ymd($next)])) ?>" aria-label="Semaine suivante"><?= icon('right') ?></a>
        <a class="k-btn k-btn--primary k-btn--sm" href="<?= e(url('/shopping', ['d' => ymd($monday)])) ?>"><?= icon('basket', 'sm') ?>Courses</a>
        <details class="more k-noprint">
            <summary class="k-iconbtn k-iconbtn--tint" aria-label="Plus d'actions"><?= icon('more') ?></summary>
            <div class="more-menu k-card k-card--raised">
                <form method="post" action="<?= e(url('/week/copy')) ?>">
                    <?= csrf_field() ?><input type="hidden" name="d" value="<?= e(ymd($monday)) ?>">
                    <button class="k-btn k-btn--ghost k-btn--block more-item"><?= icon('copy') ?>Copier la semaine précédente</button>
                </form>
                <?php if ($share): ?>
                    <button type="button" class="k-btn k-btn--ghost k-btn--block more-item" data-copy="<?= e($share['link']) ?>" title="Toute personne disposant de ce lien voit le menu et la liste de courses, sans pouvoir modifier."><?= icon('link') ?>Copier le lien de partage</button>
                    <form method="post" action="<?= e(url('/share/revoke')) ?>" data-confirm="Supprimer le lien de partage ? Les personnes qui l'ont reçu n'auront plus accès à cette semaine.">
                        <?= csrf_field() ?><input type="hidden" name="d" value="<?= e(ymd($monday)) ?>">
                        <button class="k-btn k-btn--ghost k-btn--block more-item"><?= icon('x') ?>Supprimer le lien de partage</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= e(url('/share/create')) ?>">
                        <?= csrf_field() ?><input type="hidden" name="d" value="<?= e(ymd($monday)) ?>">
                        <button class="k-btn k-btn--ghost k-btn--block more-item" title="Pour partager avec quelqu'un hors du foyer, en lecture seule."><?= icon('share') ?>Créer un lien de partage</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= e(url('/week/clear')) ?>" data-confirm="Supprimer tous les repas de cette semaine ?">
                    <?= csrf_field() ?><input type="hidden" name="d" value="<?= e(ymd($monday)) ?>">
                    <button class="k-btn k-btn--ghost k-btn--block more-item"><?= icon('trash') ?>Vider la semaine</button>
                </form>
            </div>
        </details>
    </div>
</div>

<?php if (!empty($onboarding)) { require ROOT . '/views/partials/onboarding.php'; } ?>

<nav class="week-strip k-noprint" aria-label="Aller à un jour">
    <?php foreach ($days as $d): $ds = ymd($d); ?>
        <a href="#d-<?= e($ds) ?>" class="<?= $ds === $todayStr ? 'is-today' : (($isThisWeek && $ds < $todayStr) ? 'is-past' : '') ?>">
            <span><?= e(ucfirst(mb_substr(day_name($d), 0, 3))) ?></span><b class="k-num"><?= e($d->format('j')) ?></b>
            <?php if (!empty($byDate[$ds])): ?><i class="week-strip__dot" aria-hidden="true"></i><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<details class="k-details gen-panel" id="generer" <?= $meals === 0 ? 'open' : '' ?>>
    <summary><?= icon('spark') ?>Générer le menu de la semaine<?= icon('down') ?></summary>
    <div class="k-details__body">
        <form method="post" action="<?= e(url('/week/generate')) ?>" class="stack">
            <?= csrf_field() ?><input type="hidden" name="d" value="<?= e(ymd($monday)) ?>">
            <fieldset class="k-fieldset">
                <legend class="k-label">Jours à remplir</legend>
                <div class="day-chips">
                    <?php foreach ($days as $i => $d): ?>
                        <label class="k-day" aria-label="<?= e(ucfirst(day_name($d))) ?>">
                            <input type="checkbox" class="sr-only" name="days[]" value="<?= $i ?>" <?= $i < 5 ? 'checked' : '' ?>>
                            <?= e(ucfirst(mb_substr(day_name($d), 0, 3))) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="row-form">
                <div class="k-field"><label class="k-label" for="g-slot">Repas</label>
                    <span class="k-selectwrap"><select class="k-select" id="g-slot" name="slot"><?php foreach (SLOTS as $k => $l): ?><option value="<?= $k ?>" <?= $k === 'dinner' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= icon('down', 'sm') ?></span></div>
                <div class="k-field grow"><label class="k-label" for="g-avoid">Éviter les plats faits ces dernières…</label>
                    <span class="k-selectwrap"><select class="k-select" id="g-avoid" name="avoid_weeks">
                        <?php foreach ([0 => 'Aucune restriction', 1 => '1 semaine', 2 => '2 semaines', 3 => '3 semaines', 4 => '4 semaines', 6 => '6 semaines'] as $v => $l): ?>
                            <option value="<?= $v ?>" <?= $v === 3 ? 'selected' : '' ?>><?= e($l) ?></option>
                        <?php endforeach; ?></select><?= icon('down', 'sm') ?></span></div>
                <div class="k-field"><label class="k-label" for="g-veg">Végétariens minimum</label>
                    <input class="k-input" id="g-veg" type="number" name="min_veg" value="2" min="0" max="7"></div>
            </div>
            <label class="k-check"><input type="checkbox" name="replace" value="1">Remplacer les repas déjà planifiés sur ces créneaux</label>
            <label class="k-check"><input type="checkbox" name="seasonal" value="1" <?= !isset($hh['seasonal_pref']) || $hh['seasonal_pref'] ? 'checked' : '' ?>><?= icon('leaf', 'sm') ?>Privilégier les recettes de saison (<?= e(month_name($monday->modify('+3 days'))) ?>)</label>
            <div><button class="k-btn k-btn--primary"><?= icon('spark') ?>Générer</button></div>
            <p class="k-help">La variété passe avant tout, et on ne peut pas la désactiver : pas deux plats qui se ressemblent (« Poulet curry » et « Poulet rôti »), pas plus de deux fois le poulet, les pâtes ou le riz dans la semaine, des ingrédients différents d'un jour à l'autre, des plats récents écartés. La saison et vos favoris départagent ensuite. Changez un plat avec ↻.</p>
        </form>
    </div>
</details>

<?php if (!empty($idea)) { require ROOT . '/views/partials/leftover_idea.php'; } ?>

<datalist id="recipe-list">
    <?php foreach ($recipes as $r): ?><option value="<?= e($r['name']) ?>"></option><?php endforeach; ?>
</datalist>

<?php
// Semaine en cours : les jours déjà écoulés sont regroupés dans un volet replié, pour que aujourd'hui reste en haut de l'écran.
$isCurrentWeek = ymd($monday) === ymd(monday_of(today()));
$pastDays = $isCurrentWeek ? array_values(array_filter($days, fn($x) => ymd($x) < $todayStr)) : [];
$upcoming = array_values(array_filter($days, fn($x) => !$pastDays || ymd($x) >= $todayStr));
?>
<?php if (!empty($swap)):
    $swapDay = parse_date($swap);
    $swapMeals = $byDate[$swap] ?? [];
?>
<div class="swap-bar k-noprint" role="status" id="swap-bar">
    <?= icon('swap') ?>
    <div class="swap-bar__text">
        <b>Échanger <?= e(fmt_day($swapDay)) ?> avec…</b>
        <span><?= $swapMeals ? e(implode(' · ', array_map(fn($m) => $m['recipe_name'] ?? $m['label'], $swapMeals))) : 'Aucun repas ce jour-là' ?></span>
        <small>Touchez « Échanger avec… » sur le jour voulu.</small>
    </div>
    <a class="k-btn k-btn--ghost k-btn--sm" href="<?= e(url('/week', ['d' => ymd($monday)])) ?>">Annuler</a>
</div>
<?php endif; ?>
<div class="week-grid<?= !empty($swap) ? ' is-swapping' : '' ?>">
<?php if ($pastDays):
    $pastMeals = array_sum(array_map(fn($x) => count($byDate[ymd($x)] ?? []), $pastDays));
?>
    <details class="k-details past-days" id="passes"<?= !empty($swap) && $swap < $todayStr ? ' open' : '' ?>>
        <summary><?= icon('week') ?>Jours écoulés
            <span class="k-meta"><?= count($pastDays) ?> <?= plural(count($pastDays), 'jour', 'jours') ?> · <?= (int) $pastMeals ?> <?= plural((int) $pastMeals, 'repas', 'repas') ?></span><?= icon('down') ?></summary>
        <div class="k-details__body">
            <div class="week-grid week-grid--inner">
                <?php foreach ($pastDays as $d) { require ROOT . '/views/partials/day_card.php'; } ?>
            </div>
        </div>
    </details>
<?php endif; ?>
<?php foreach ($upcoming as $d) { require ROOT . '/views/partials/day_card.php'; } ?>
</div>

<form method="post" action="<?= e(url('/days/swap')) ?>" id="swap-form" class="sr-only" hidden>
    <?= csrf_field() ?><input type="hidden" name="d" value="<?= e(ymd($monday)) ?>">
    <input type="hidden" name="a" value=""><input type="hidden" name="b" value="">
</form>
