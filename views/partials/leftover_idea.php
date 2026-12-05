<?php
/** Carte « Idée anti-gaspi ». Attend : $idea (voir leftover_idea()), $days, $byDate, $monday, $hh, $todayStr, $isThisWeek. */
$recipe = $idea['recipe'];
$rid = (int) $recipe['id'];
// Jours proposés : ceux qui restent dans la semaine ; par défaut le premier sans dîner prévu.
$choices = array_values(array_filter($days, fn($x) => !$isThisWeek || ymd($x) >= $todayStr));
$default = null;
foreach ($choices as $x) {
    if (!array_filter($byDate[ymd($x)] ?? [], fn($m) => $m['slot'] === 'dinner')) {
        $default = ymd($x);
        break;
    }
}
$default ??= $choices ? ymd($choices[0]) : ymd($days[0]);
?>
<section class="k-card k-card--pad idea-card k-noprint" id="idee-anti-gaspi" aria-labelledby="idea-title">
    <p class="k-meta idea-card__kicker"><?= icon('leaf', 'sm') ?>Idée anti-gaspi</p>
    <h2 id="idea-title" class="idea-card__title"><a href="<?= e(url('/recipes/' . $rid)) ?>"><?= e($recipe['name']) ?></a></h2>
    <p class="k-help">Cette recette utilise des restes d'au moins deux repas de la semaine. Les quantités sont estimées d'après la liste de courses.</p>
    <ul class="idea-card__list">
        <?php foreach ($idea['matches'] as $m): $left = $m['leftover']; ?>
            <li>
                <b><?= e(mb_ucfirst($left['name'])) ?></b>
                <span class="k-muted">· reste ≈ <?= e(leftover_qty_text($left)) ?> de <?= e(implode(' et ', array_values($left['meals']))) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <form method="post" action="<?= e(url('/week/leftovers/add')) ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="d" value="<?= e(ymd($monday)) ?>"><input type="hidden" name="recipe_id" value="<?= $rid ?>">
        <div class="row-form">
            <div class="k-field"><label class="k-label" for="idea-date">Jour</label>
                <span class="k-selectwrap"><select class="k-select" id="idea-date" name="date">
                    <?php foreach ($choices ?: $days as $x): ?><option value="<?= e(ymd($x)) ?>" <?= ymd($x) === $default ? 'selected' : '' ?>><?= e(fmt_day($x)) ?></option><?php endforeach; ?>
                </select><?= icon('down', 'sm') ?></span></div>
            <div class="k-field"><label class="k-label" for="idea-slot">Repas</label>
                <span class="k-selectwrap"><select class="k-select" id="idea-slot" name="slot"><?php foreach (SLOTS as $k => $l): ?><option value="<?= $k ?>" <?= $k === 'dinner' ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= icon('down', 'sm') ?></span></div>
        </div>
        <div class="row-form">
            <button class="k-btn k-btn--primary"><?= icon('plus', 'sm') ?>Ajouter au planning</button>
            <button class="k-btn k-btn--ghost" formaction="<?= e(url('/week/leftovers/skip')) ?>"><?= icon('refresh', 'sm') ?>Une autre idée</button>
        </div>
    </form>
</section>
