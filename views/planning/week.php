<?php
$prev = $monday->modify('-7 days');
$next = $monday->modify('+7 days');
$isThisWeek = ymd($monday) === ymd(monday_of(today()));
$todayStr = ymd(today());
?>
<div class="page-head">
    <div>
        <h1 class="page-title">Semaine du <?= e($monday->format('j')) ?> <?= e(month_name($monday)) ?></h1>
        <p class="page-head__sub"><?= e(fmt_week_range($monday)) ?> · <?= (int) $meals ?> <?= plural((int) $meals, 'repas planifié', 'repas planifiés') ?></p>
    </div>
    <div class="page-head__actions">
        <div class="k-btn-group" role="group" aria-label="Changer de semaine">
            <a class="k-iconbtn" href="<?= e(url('/week', ['d' => ymd($prev)])) ?>" aria-label="Semaine précédente"><?= icon('left') ?></a>
            <a class="k-btn<?= $isThisWeek ? ' is-current' : '' ?>" href="<?= e(url('/week')) ?>" <?= $isThisWeek ? 'aria-current="true"' : '' ?>>Aujourd'hui</a>
            <a class="k-iconbtn" href="<?= e(url('/week', ['d' => ymd($next)])) ?>" aria-label="Semaine suivante"><?= icon('right') ?></a>
        </div>
        <?php /* Sur mobile, « Courses » est déjà au centre de la barre d'onglets. */ ?>
        <a class="k-btn k-btn--primary k-btn--sm hide-sm" href="<?= e(url('/shopping', ['d' => ymd($monday)])) ?>"><?= icon('basket', 'sm') ?>Courses</a>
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

<?php
// Le générateur n'est utilisable que s'il a assez de recettes pour ce qu'on lui demande (vérifié en direct par app.js, et par le serveur).
$genNone = $genOwn === 0 && !$genCommunity;
?>
<details class="k-details gen-panel" id="generer" data-gen data-own="<?= (int) $genOwn ?>" data-community="<?= (int) $genCommunity ?>" data-filled="<?= e(json_encode($genFilled)) ?>">
    <summary><?= icon($genNone ? 'lock' : 'spark') ?>Générer le menu de la semaine<?= icon('down') ?></summary>
    <div class="k-details__body">
        <?php if ($genNone): ?>
            <div class="k-banner k-banner--off" role="note"><?= icon('lock') ?><div class="k-banner__body"><b>Pas encore disponible</b>Le générateur a besoin de recettes pour composer un menu. Ajoutez-en quelques-unes, il s'activera tout seul.</div></div>
            <p><a class="k-btn k-btn--primary" href="<?= e(url('/recipes/new')) ?>"><?= icon('plus') ?>Ajouter une recette</a></p>
        <?php else: ?>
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
                <div class="k-field"><label class="k-label" for="g-weeks">Période</label>
                    <span class="k-selectwrap"><select class="k-select" id="g-weeks" name="weeks"><option value="1" selected>Cette semaine</option><option value="2">Cette semaine et la suivante</option></select><?= icon('down', 'sm') ?></span></div>
                <div class="k-field"><label class="k-label" for="g-slot">Repas</label>
                    <span class="k-selectwrap"><select class="k-select" id="g-slot" name="slot"><?php foreach (SLOTS as $k => $l): ?><option value="<?= $k ?>" <?= $k === 'dinner' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= icon('down', 'sm') ?></span></div>
                <div class="k-field"><label class="k-label" for="g-people">Personnes</label>
                    <input class="k-input" id="g-people" type="number" name="people" value="<?= (int) $hh['default_servings'] ?>" min="1" max="30" inputmode="numeric"></div>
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
            <div class="gen-community">
                <label class="k-check"><input type="checkbox" name="community" value="1" data-gen-community <?= $genCommunity ? '' : 'disabled' ?>><?= icon('user', 'sm') ?>Inclure des recettes de la communauté</label>
                <?php if ($genCommunity): ?>
                    <div class="gen-community__max">
                        <label class="k-label" for="g-cmax">Jusqu'à</label>
                        <input class="k-input" id="g-cmax" type="number" name="community_max" value="2" min="1" max="6" data-gen-cmax>
                    </div>
                    <p class="k-help">Recettes publiques des autres foyers qui ont ingrédients et étapes. Celles qui sont retenues sont copiées dans vos recettes (vous les modifiez ou les supprimez ensuite). Moins si le choix manque.</p>
                <?php else: ?>
                    <p class="k-help">Aucune recette complète n'est partagée par les autres foyers pour l'instant.</p>
                <?php endif; ?>
            </div>
            <div class="k-banner gen-hint" role="status" data-gen-hint hidden>
                <?= icon('warn') ?><div class="k-banner__body" data-gen-hint-text></div>
            </div>
            <div><button class="k-btn k-btn--primary" data-gen-submit><?= icon('spark') ?>Générer</button></div>
            <p class="k-help">Kitcho varie toujours les plats (pas deux plats proches, pas plus de deux fois poulet, pâtes ou riz). Changez un plat avec ↻.</p>
        </form>
        <?php endif; ?>
    </div>
</details>

<?php
// Repas dont la recette n'a pas d'ingrédients : signalés une seule fois ici plutôt que sur chaque repas.
$noIng = [];
foreach ($byDate as $dayRows) {
    foreach ($dayRows as $m) {
        if ($m['recipe_id'] && !$m['ingredient_count']) {
            $noIng[(int) $m['recipe_id']] = $m['recipe_name'];
        }
    }
}
?>
<?php if ($noIng): ?>
    <div class="k-banner k-banner--warn noing-banner k-noprint" role="note">
        <?= icon('warn') ?>
        <div class="k-banner__body">
            <?= count($noIng) ?> <?= plural(count($noIng), 'recette', 'recettes') ?> de la semaine <?= plural(count($noIng), "n'a", "n'ont") ?> pas d'ingrédients (<?= icon('warn', 'sm') ?>) : <?= plural(count($noIng), 'elle manque', 'elles manquent') ?> dans la liste de courses.
        </div>
    </div>
<?php endif; ?>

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
<div class="week-grid" data-dnd-week>
<?php if ($pastDays):
    $pastMeals = array_sum(array_map(fn($x) => count($byDate[ymd($x)] ?? []), $pastDays));
?>
    <details class="k-details past-days" id="passes">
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

<?php /* Glisser-déposer (assets/app.js) : déplace ou échange les repas d'un jour vers un autre. */ ?>
<form method="post" action="<?= e(url('/days/swap')) ?>" id="move-form" hidden>
    <?= csrf_field() ?><input type="hidden" name="d" value="<?= e(ymd($monday)) ?>">
    <input type="hidden" name="a" value=""><input type="hidden" name="b" value=""><input type="hidden" name="slots" value="both">
</form>
<dialog class="k-card k-card--raised move-dialog k-noprint" id="move-dialog" aria-labelledby="move-dialog-title">
    <form method="dialog" class="stack">
        <h2 id="move-dialog-title" class="move-dialog__title">Que faut-il échanger ?</h2>
        <p class="k-help move-dialog__help" data-move-help></p>
        <div class="move-dialog__choices">
            <button class="k-btn k-btn--secondary" value="lunch" data-move-choice><?= icon('sun', 'sm') ?><span>Midi</span><small data-move-detail="lunch"></small></button>
            <button class="k-btn k-btn--secondary" value="dinner" data-move-choice><?= icon('moon', 'sm') ?><span>Soir</span><small data-move-detail="dinner"></small></button>
            <button class="k-btn k-btn--secondary" value="both" data-move-choice><?= icon('swap', 'sm') ?><span>Les deux</span><small>toute la journée</small></button>
        </div>
        <div><button class="k-btn k-btn--ghost k-btn--sm" value="cancel">Annuler</button></div>
    </form>
</dialog>
