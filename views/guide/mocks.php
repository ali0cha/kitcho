<?php
/**
 * Fausses captures d'écran du guide : de simples maquettes HTML/CSS (aucune image), dessinées aux couleurs de
 * l'application et donc fidèles au thème clair/sombre. Les données (recettes, noms) sont inventées.
 * Les pastilles rondes numérotées (<mk-n class="mk-n">1</mk-n>) renvoient à la légende écrite à côté.
 */

/** Pastille numérotée posée sur la maquette. */
function mk_n(int $n, string $pos = ''): string
{
    return '<mk-n class="mk-n' . ($pos !== '' ? ' mk-n--' . $pos : '') . '" aria-hidden="true">' . $n . '</mk-n>';
}

function mk_tabbar(string $active): string
{
    $tabs = [['week', 'Semaine', 'week'], ['cal', 'Calendrier', 'month'], ['shop', 'Courses', 'basket'], ['rec', 'Recettes', 'book'], ['hh', 'Foyer', 'home']];
    $h = '<div class="mk-tabbar">';
    foreach ($tabs as [$k, $l, $ic]) {
        $h .= '<span class="mk-tab' . ($k === 'shop' ? ' mk-tab--cta' : '') . ($k === $active ? ' is-on' : '') . '"><span class="mk-tab__i">' . icon($ic) . '</span>' . $l . '</span>';
    }
    return $h . '</div>';
}

function mk_top(string $avatar = 'A'): string
{
    return '<div class="mk-top"><b class="mk-logo">Kitcho</b><span class="mk-avatar">' . $avatar . '</span></div>';
}

/** Une ligne de repas, comme sur la page Semaine. */
function mk_meal(string $slot, string $name, string $pers = '4 pers.', bool $actions = true): string
{
    $ic = $slot === 'Déjeuner' ? 'sun' : 'moon';
    return '<div class="mk-meal"><span class="mk-thumb">' . icon('leaf') . '</span>'
        . '<div class="mk-meal__t"><small>' . icon($ic, 'sm') . mb_strtoupper($slot) . '</small><b>' . $name . '</b><span>' . icon('user', 'sm') . $pers . '</span><em>' . icon('edit', 'sm') . 'Modifier</em></div>'
        . ($actions ? '<span class="mk-acts">' . icon('refresh') . icon('x') . '</span>' : '') . '</div>';
}

function mk_day(string $label, string $inner, string $extra = '', string $cls = ''): string
{
    return '<section class="mk-day ' . $cls . '"><div class="mk-day__h"><b>' . $label . '</b>' . $extra . '</div>' . $inner . '</section>';
}

function guide_mock(string $name): string
{
    ob_start();
    switch ($name) {

        case 'week': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <h4 class="mk-h1">Semaine du 14 décembre</h4>
                <p class="mk-sub">14 – 20 décembre 2026 · 4 repas planifiés</p>
                <div class="mk-row mk-row--tools">
                    <span class="mk-group"><span><?= icon('left') ?></span><b>Aujourd'hui</b><span><?= icon('right') ?></span><?= mk_n(1, 'tl') ?></span>
                    <span class="mk-ibtn"><?= icon('more') ?><?= mk_n(2, 'tr') ?></span>
                </div>
                <div class="mk-fold"><?= icon('spark') ?>Générer le menu<?= icon('down') ?><?= mk_n(3, 'r') ?></div>
                <?= mk_day('Lundi <small>14 déc.</small>', mk_meal('Dîner', 'Poulet curry coco'), '<span class="mk-grip">⠿</span>' . mk_n(4, 'r'), 'is-today') ?>
                <?= mk_day('Mardi <small>15 déc.</small>', '<div class="mk-add">' . icon('plus', 'sm') . 'Rien de prévu · ajouter un repas' . mk_n(5, 'r') . '</div>') ?>
            </div>
            <?= mk_tabbar('week') ?>
        <?php break;

        case 'generate': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <div class="mk-fold is-open"><?= icon('spark') ?>Générer le menu<?= icon('up') ?></div>
                <div class="mk-panel">
                    <p class="mk-label">Jours à remplir</p>
                    <div class="mk-chips"><?php foreach (['Lun' => 1, 'Mar' => 1, 'Mer' => 1, 'Jeu' => 1, 'Ven' => 1, 'Sam' => 0, 'Dim' => 0] as $d => $on): ?><span class="<?= $on ? 'is-on' : '' ?>"><?= $d ?></span><?php endforeach; ?><?= mk_n(1, 'tr') ?></div>
                    <p class="mk-label">Période</p>
                    <div class="mk-w"><span class="mk-sel">Cette semaine et la suivante<?= icon('down', 'sm') ?></span><?= mk_n(2, 'tr') ?></div>
                    <div class="mk-two">
                        <div><p class="mk-label">Repas</p><span class="mk-sel">Dîner<?= icon('down', 'sm') ?></span><?= mk_n(3, 'tr') ?></div>
                        <div><p class="mk-label">Végétariens min.</p><span class="mk-sel">2</span><?= mk_n(5, 'tr') ?></div>
                    </div>
                    <p class="mk-label">Éviter les plats faits ces dernières…</p>
                    <div class="mk-w"><span class="mk-sel">3 semaines<?= icon('down', 'sm') ?></span><?= mk_n(4, 'tr') ?></div>
                    <p class="mk-check"><span class="mk-box is-on"><?= icon('check', 'sm') ?></span><?= icon('leaf', 'sm') ?>Recettes de saison<?= mk_n(6, 'r') ?></p>
                    <p class="mk-check"><span class="mk-box is-on"><?= icon('check', 'sm') ?></span><?= icon('user', 'sm') ?>Communauté (jusqu'à 2)<?= mk_n(7, 'r') ?></p>
                    <span class="mk-btn"><?= icon('spark', 'sm') ?>Générer</span>
                </div>
            </div>
            <?= mk_tabbar('week') ?>
        <?php break;

        case 'drag': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <?= mk_day('Mardi <small>15 déc.</small>', mk_meal('Déjeuner', 'Soupe de chicons', '4 pers.', false) . mk_meal('Dîner', 'Chili con carne', '4 pers.', false), '<span class="mk-grip">⠿</span>', 'is-lift') ?>
                <?= mk_day('Mercredi <small>16 déc.</small>', '<div class="mk-add">' . icon('plus', 'sm') . 'Rien de prévu · ajouter un repas</div>', '', 'is-drop') ?>
                <?= mk_day('Jeudi <small>17 déc.</small>', mk_meal('Dîner', 'Wok de légumes', '4 pers.', false)) ?>
                <span class="mk-ghost">Chili con carne</span>
                <span class="mk-finger" aria-hidden="true"></span>
                <?= mk_n(1, 'ghost') ?><?= mk_n(2, 'drop') ?>
            </div>
            <?= mk_tabbar('week') ?>
        <?php break;

        case 'dialog': ?>
            <?= mk_top() ?>
            <div class="mk-page mk-dim">
                <?= mk_day('Mardi <small>15 déc.</small>', mk_meal('Dîner', 'Chili con carne', '4 pers.', false)) ?>
                <?= mk_day('Jeudi <small>17 déc.</small>', mk_meal('Dîner', 'Wok de légumes', '4 pers.', false)) ?>
            </div>
            <div class="mk-dialog">
                <b class="mk-dialog__t">Que faut-il échanger ?</b>
                <p class="mk-sub">Mardi 15 décembre ⇄ Jeudi 17 décembre</p>
                <span class="mk-choice"><small>Midi</small>Soupe de chicons ⇄ Pâtes crème poivron</span>
                <span class="mk-choice is-on"><small>Soir</small>Chili con carne ⇄ Wok de légumes<?= mk_n(1, 'r') ?></span>
                <span class="mk-choice"><small>Les deux</small>toute la journée</span>
                <span class="mk-cancel">Annuler<?= mk_n(2, 'r') ?></span>
            </div>
        <?php break;

        case 'idea': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <div class="mk-card mk-idea">
                    <p class="mk-kicker"><?= icon('leaf', 'sm') ?>Idée anti-gaspi</p>
                    <b class="mk-idea__t">Gratin de courgettes et tomates</b>
                    <p class="mk-small">Cette recette utilise des restes d'au moins deux repas de la semaine.</p>
                    <ul class="mk-list"><li><b>Courgette</b> · reste ≈ 1 pièce<?= mk_n(1, 'r') ?></li><li><b>Crème</b> · reste ≈ 10 cl</li></ul>
                    <div class="mk-two"><span class="mk-sel">Jeudi 17 déc.<?= icon('down', 'sm') ?></span><span class="mk-sel">Dîner<?= icon('down', 'sm') ?></span></div>
                    <div class="mk-two"><span class="mk-btn"><?= icon('plus', 'sm') ?>Ajouter</span><span class="mk-btn mk-btn--ghost"><?= icon('refresh', 'sm') ?>Autre idée<?= mk_n(2, 'tr') ?></span></div>
                </div>
            </div>
            <?= mk_tabbar('week') ?>
        <?php break;

        case 'recipes': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <div class="mk-row"><h4 class="mk-h1">Recettes <small class="mk-count">42</small></h4><span class="mk-btn mk-btn--sm"><?= icon('plus', 'sm') ?>Nouvelle</span></div>
                <div class="mk-search"><?= icon('search') ?>Rechercher une recette…<?= mk_n(1, 'r') ?></div>
                <div class="mk-two"><span class="mk-sel">Catégories<?= icon('down', 'sm') ?></span><span class="mk-sel">Nom<?= icon('down', 'sm') ?></span><?= mk_n(2, 'tr') ?></div>
                <p class="mk-check"><span class="mk-box is-on"><?= icon('check', 'sm') ?></span><?= icon('leaf', 'sm') ?>De saison en décembre</p>
                <?php foreach ([['Boulettes liégeoises', 'Viande', 'meat', 1], ['Carbonara', 'Viande', 'meat', 0], ['Chicons au gratin', 'Végétarien', 'veg', 0], ['Chili con carne', 'Viande', 'meat', 0]] as [$n, $c, $k, $f]): ?>
                    <div class="mk-rec"><span class="mk-dot mk-dot--<?= $k ?>"></span><div><b><?= $n ?></b><small><?= $c ?></small></div><span class="mk-star<?= $f ? ' is-on' : '' ?>"><?= icon($f ? 'starfill' : 'star') ?></span><?= $f ? mk_n(3, 'r') : '' ?></div>
                <?php endforeach; ?>
            </div>
            <?= mk_tabbar('rec') ?>
        <?php break;

        case 'import': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <h4 class="mk-h1">Importer des recettes</h4>
                <div class="mk-tabs"><span>Lien</span><span class="is-on">Texte collé</span><span>Liste de plats</span><span>Fichier</span><?= mk_n(1, 'tr') ?></div>
                <p class="mk-label">Texte de la recette</p>
                <div class="mk-text"><b>Gratin dauphinois</b><br>Pour 4 personnes<br>Préparation : 20 min · Cuisson : 1 h<br><br><b>Ingrédients</b><br>800 g de pommes de terre<br>20 cl de crème fraîche<br>2 gousses d'ail<br><br><b>Préparation</b><br>1. Préchauffez le four à 180 °C…<?= mk_n(2, 'r') ?></div>
                <span class="mk-btn">Lire la recette<?= mk_n(3, 'tr') ?></span>
            </div>
            <?= mk_tabbar('rec') ?>
        <?php break;

        case 'recipe-form': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <h4 class="mk-h1">Nouvelle recette</h4>
                <p class="mk-label">Nom</p><div class="mk-input">Gratin dauphinois</div>
                <div class="mk-two"><div><p class="mk-label">Catégorie</p><span class="mk-sel">Végétarien<?= icon('down', 'sm') ?></span></div><div><p class="mk-label">Portions</p><span class="mk-sel">4</span></div></div>
                <p class="mk-label">Ingrédients</p>
                <div class="mk-text mk-text--mono">800 g pommes de terre<br>20 cl crème fraîche<br>2 gousses d'ail<br>1/2 c. à café sel<br>100 g gruyère ; Crèmerie<?= mk_n(1, 'r') ?></div>
                <p class="mk-help">Un par ligne, quantité d'abord.</p>
                <p class="mk-label">Préparation</p>
                <div class="mk-text">Préchauffez le four à 180 °C.<br><br># Pour le gratin<br>Frottez le plat avec l'ail…<?= mk_n(2, 'r') ?></div>
                <p class="mk-check"><span class="mk-box"></span>Publique : visible des autres foyers<?= mk_n(3, 'r') ?></p>
            </div>
        <?php break;

        case 'recipe': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <h4 class="mk-h1">Gratin dauphinois <span class="mk-star is-on"><?= icon('starfill') ?></span></h4>
                <p class="mk-sub">Végétarien · 20 min + 1 h</p>
                <div class="mk-card"><div class="mk-row"><b>Ingrédients</b><span class="mk-stepper"><i>−</i><b>6</b><i>+</i></span></div>
                    <ul class="mk-ing"><li><b>1,2 kg</b> pommes de terre</li><li><b>30 cl</b> crème fraîche</li><li><b>3 gousses</b> d'ail</li></ul></div>
                <div class="mk-card"><b>Planifier</b>
                    <div class="mk-two"><span class="mk-sel">Jeu 17 déc.</span><span class="mk-sel">Dîner</span></div>
                    <span class="mk-btn mk-btn--sm"><?= icon('plus', 'sm') ?>Ajouter au calendrier<?= mk_n(2, 'tr') ?></span></div>
                <div class="mk-card"><b>Dernières fois</b><p class="mk-small">12 nov. · 29 oct. · 3 oct.<?= mk_n(3, 'r') ?></p></div>
            </div>
            <?= mk_tabbar('rec') ?>
        <?php break;

        case 'shopping': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <div class="mk-row"><h4 class="mk-h1">Courses</h4><span class="mk-ibtn"><?= icon('more') ?><?= mk_n(4, 'tr') ?></span></div>
                <p class="mk-sub">Semaine du 14 – 20 décembre</p>
                <div class="mk-progress"><b>7<small> / 18</small></b><span>articles cochés</span><div class="mk-bar"><i style="width:39%"></i></div><?= mk_n(1, 'r') ?></div>
                <div class="mk-aisle"><?= icon('apple', 'sm') ?>Fruits &amp; légumes<small>2/5</small></div>
                <div class="mk-item is-done"><span class="mk-box is-on"><?= icon('check', 'sm') ?></span>Pommes de terre <em>1,2 kg</em><?= mk_n(2, 'r') ?></div>
                <div class="mk-item"><span class="mk-box"></span>Courgettes <em>2</em></div>
                <div class="mk-item"><span class="mk-box"></span>Ail <em>1 tête</em></div>
                <div class="mk-aisle"><?= icon('milk', 'sm') ?>Crèmerie<small>1/3</small></div>
                <div class="mk-item"><span class="mk-box"></span>Crème fraîche <em>30 cl</em></div>
                <div class="mk-quick"><?= icon('plus', 'sm') ?>Ajouter un article…<?= mk_n(3, 'r') ?></div>
            </div>
            <?= mk_tabbar('shop') ?>
        <?php break;

        case 'store': ?>
            <div class="mk-store">
                <div class="mk-store__top"><span>Rayon 2 sur 5</span><span><?= icon('x') ?></span></div>
                <h4 class="mk-store__h"><?= icon('apple') ?>Fruits &amp; légumes</h4>
                <p class="mk-sub">2 articles restants</p>
                <div class="mk-big"><span class="mk-box"></span>Courgettes <em>2</em></div>
                <div class="mk-big"><span class="mk-box"></span>Ail <em>1 tête</em></div>
                <div class="mk-big is-done"><span class="mk-box is-on"><?= icon('check', 'sm') ?></span>Pommes de terre <em>1,2 kg</em></div>
                <span class="mk-btn mk-btn--wide">Rayon suivant<?= icon('right', 'sm') ?><?= mk_n(1, 'r') ?></span>
                <span class="mk-cancel">Quitter<?= mk_n(2, 'r') ?></span>
            </div>
        <?php break;

        case 'calendar': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <div class="mk-row"><h4 class="mk-h1">Décembre 2026</h4><span class="mk-group mk-group--sm"><span><?= icon('left') ?></span><span><?= icon('right') ?></span></span></div>
                <div class="mk-cal">
                    <?php foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $d): ?><b><?= $d ?></b><?php endforeach; ?>
                    <?php for ($i = 1; $i <= 21; $i++): $dot = in_array($i, [2, 3, 4, 7, 9, 10, 14, 15, 17, 18], true); ?>
                        <span class="<?= $i === 14 ? 'is-today' : '' ?>"><?= $i ?><?= $dot ? '<i></i>' : '' ?></span>
                    <?php endfor; ?><?= mk_n(1, 'br') ?>
                </div>
                <div class="mk-card"><b>S'abonner au calendrier (ICS)</b>
                    <p class="mk-small">Retrouvez les repas du foyer dans votre agenda habituel.</p>
                    <div class="mk-input mk-input--link"><?= icon('link', 'sm') ?>https://…/cal/3f9a…c1.ics<?= mk_n(2, 'r') ?></div>
                    <span class="mk-btn mk-btn--sm"><?= icon('month', 'sm') ?>S'abonner depuis cet appareil<?= mk_n(3, 'tr') ?></span></div>
            </div>
            <?= mk_tabbar('cal') ?>
        <?php break;

        case 'household': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <h4 class="mk-h1">Foyer « Famille Dupont »</h4>
                <div class="mk-card"><b>Membres</b>
                    <div class="mk-member"><span class="mk-avatar">A</span><span>Alice</span><em class="is-admin">administrateur</em></div>
                    <div class="mk-member"><span class="mk-avatar mk-avatar--b">T</span><span>Théo</span><em>membre</em><?= mk_n(1, 'r') ?></div></div>
                <div class="mk-card"><b>Inviter quelqu'un</b>
                    <div class="mk-two"><span class="mk-sel">7 jours<?= icon('down', 'sm') ?></span><span class="mk-btn mk-btn--sm">Créer le lien</span><?= mk_n(2, 'tr') ?></div>
                    <div class="mk-input mk-input--link"><?= icon('link', 'sm') ?>https://…/join/8d2f…</div></div>
                <div class="mk-card"><b>Réglages</b><p class="mk-label">Portions par défaut</p><span class="mk-sel">4</span><?= mk_n(3, 'r') ?></div>
            </div>
            <?= mk_tabbar('hh') ?>
        <?php break;

        case 'profile': ?>
            <?= mk_top() ?>
            <div class="mk-page">
                <h4 class="mk-h1">Mon profil</h4>
                <div class="mk-card"><b>Apparence</b><div class="mk-pills"><span class="is-on">Auto</span><span>Clair</span><span>Sombre</span></div><?= mk_n(1, 'r') ?></div>
                <div class="mk-card"><b>Application</b>
                    <p class="mk-small">Une icône sur l'écran d'accueil, et les dernières pages sans réseau.</p>
                    <span class="mk-btn"><?= icon('plus', 'sm') ?>Installer l'application<?= mk_n(2, 'tr') ?></span></div>
                <div class="mk-card mk-help-card"><b>Guide d'utilisation</b><p class="mk-small">Tout savoir sur Kitcho, avec une FAQ.</p><span class="mk-btn mk-btn--ghost mk-btn--sm"><?= icon('book', 'sm') ?>Ouvrir le guide<?= mk_n(3, 'tr') ?></span></div>
            </div>
            <?= mk_tabbar('hh') ?>
        <?php break;
    }
    return (string) ob_get_clean();
}

/** Cadre de téléphone autour d'une maquette. */
function guide_phone(string $name, string $label): string
{
    return '<figure class="gd-fig"><div class="mk-phone" role="img" aria-label="' . e($label) . '"><div class="mk-screen mk-screen--' . e($name) . '">'
        . guide_mock($name) . '</div></div><figcaption>' . e($label) . '</figcaption></figure>';
}
