<?php
declare(strict_types=1);

/**
 * Idée anti-gaspi : avec ce qui reste des ingrédients achetés pour les repas de la semaine, proposer une recette du foyer
 * qui les réutilise.
 *
 * Kitcho ne connaît pas le contenu du frigo : un « reste » est donc estimé. Un ingrédient laisse un reste quand il s'achète
 * par unité entière et que la semaine n'en consomme qu'une partie :
 *   - article vendu en conditionnement fixe (LEFTOVER_PACKS : 20 cl de crème, boîte de 400 ml de lait de coco…) :
 *     reste = conditionnement(s) à acheter − quantité utilisée ;
 *   - article compté en unités (pièce, boîte, pot, botte…) : reste = unité entière suivante − quantité utilisée
 *     (½ chou + ½ chou dans deux repas → rien ; 1½ poivron → ½ poivron).
 * Les produits qui s'achètent « au poids voulu » (carottes, pommes de terre, viande…) et les produits de base
 * (sel, huile, farine…) ne laissent pas de reste.
 *
 * La proposition doit réutiliser au moins 2 ingrédients en reste, venant d'au moins 2 repas différents de la semaine.
 */

/** Conditionnements courants, par mots du nom (sans accents) : [quantité, unité de base g|ml]. Le premier qui correspond l'emporte. */
const LEFTOVER_PACKS = [
    ['lait de coco', 400, 'ml'],
    ['creme', 200, 'ml'],
    ['lait', 1000, 'ml'],
    ['tomate concassee', 400, 'g'],
    ['mascarpone', 250, 'g'],
    ['ricotta', 250, 'g'],
    ['mozzarella', 125, 'g'],
    ['feta', 200, 'g'],
    ['fromage rape', 200, 'g'],
    ['gruyere', 200, 'g'],
    ['lardon', 200, 'g'],
    ['champignon', 250, 'g'],
    ['epinard', 250, 'g'],
    ['concentre de tomate', 70, 'g'],
];

/** Unités qui se comptent : un reste est la partie non utilisée de l'unité entière. */
const LEFTOVER_COUNTABLE_UNITS = [null, 'morceau', 'boîte', 'pot', 'sachet', 'botte', 'paquet', 'barquette', 'bouquet'];

/** Produits de base : jamais proposés comme « restes ». */
const LEFTOVER_IGNORE = [
    'sel', 'poivre', 'huile', 'farine', 'sucre', 'eau', 'epice', 'vinaigre', 'bouillon', 'cube', 'levure', 'maizena', 'chapelure',
    'moutarde', 'soja', 'miel', 'vin', 'cannelle', 'muscade', 'paprika', 'cumin', 'curry', 'piment', 'laurier', 'thym', 'romarin',
    'oeuf', 'beurre', 'riz', 'pate', 'semoule', 'lentille', 'pois chiche', 'ail', 'oignon', 'echalote',
];

/** Plus petit reste jugé utile : en dessous, on n'en parle pas (en fraction du conditionnement ou de l'unité). */
const LEFTOVER_MIN_FRACTION = 0.2;

/** Nombre de recettes maximum parcourues pour chercher une idée. */
const LEFTOVER_MAX_CANDIDATES = 400;

/** Tous les mots de $phrase figurent, tels quels (pluriels ramenés au singulier), dans le nom d'ingrédient. */
function leftover_has_words(string $name, string $phrase): bool
{
    $have = dish_tokens($name);
    foreach (dish_tokens($phrase) as $w) {
        if (!in_array($w, $have, true)) {
            return false;
        }
    }
    return true;
}

function leftover_ignored(string $name): bool
{
    foreach (LEFTOVER_IGNORE as $w) {
        if (leftover_has_words($name, $w)) {
            return true;
        }
    }
    return false;
}

/** @return array{0: float, 1: string}|null [quantité, unité de base] du conditionnement connu pour cet article */
function leftover_pack(string $name): ?array
{
    foreach (LEFTOVER_PACKS as [$word, $qty, $unit]) {
        if (leftover_has_words($name, $word)) {
            return [(float) $qty, $unit];
        }
    }
    return null;
}

/** Même ingrédient ? Tous les mots du nom le plus court se retrouvent dans l'autre (« crème fraîche » ↔ « crème fraîche épaisse »). */
function leftover_same_ingredient(string $a, string $b): bool
{
    $ta = dish_tokens($a);
    $tb = dish_tokens($b);
    if (!$ta || !$tb) {
        return false;
    }
    [$short, $long] = count($ta) <= count($tb) ? [$ta, $tb] : [$tb, $ta];
    foreach ($short as $s) {
        $found = false;
        foreach ($long as $l) {
            if ($s === $l || (min(strlen($s), strlen($l)) >= 6 && levenshtein($s, $l) <= 1)) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            return false;
        }
    }
    return true;
}

/**
 * Estime les restes de la semaine.
 *
 * @param array<int, array{name: string, qty: ?float, unit: ?string, meal_id: int, meal: string}> $uses un élément = un ingrédient d'un repas,
 *        quantité déjà adaptée au nombre de convives
 * @return array[] restes : ['name', 'unit', 'qty' (reste), 'pack', 'meals' => [meal_id => nom du repas]]
 */
function compute_leftovers(array $uses): array
{
    $groups = [];
    foreach ($uses as $u) {
        if ($u['qty'] === null || $u['qty'] <= 0 || leftover_ignored($u['name'])) {
            continue;
        }
        [$qty, $unit] = to_base_unit((float) $u['qty'], $u['unit'] ?: null);
        // On regroupe les écritures différentes du même article (« crème fraîche » / « crème fraîche épaisse »).
        $key = null;
        foreach ($groups as $gk => $g) {
            if ($g['unit'] === $unit && leftover_same_ingredient($g['name'], $u['name'])) {
                $key = $gk;
                break;
            }
        }
        $key ??= count($groups) . '|' . norm_key($u['name']) . '|' . ($unit ?? '');
        $groups[$key] ??= ['name' => $u['name'], 'unit' => $unit, 'total' => 0.0, 'meals' => []];
        $groups[$key]['total'] += $qty;
        $groups[$key]['meals'][(int) $u['meal_id']] = $u['meal'];
    }

    $out = [];
    foreach ($groups as $g) {
        $pack = in_array($g['unit'], ['g', 'ml'], true) ? leftover_pack($g['name']) : null;
        if ($pack && $pack[1] === $g['unit']) {
            $bought = ceil($g['total'] / $pack[0] - 1e-9) * $pack[0];
            $rest = $bought - $g['total'];
            $unitSize = $pack[0];
        } elseif (in_array($g['unit'], LEFTOVER_COUNTABLE_UNITS, true)) {
            $rest = ceil($g['total'] - 1e-9) - $g['total'];
            $unitSize = 1.0;
            $pack = null;
        } else {
            continue;
        }
        if ($rest < $unitSize * LEFTOVER_MIN_FRACTION - 1e-9) {
            continue;
        }
        $out[] = ['name' => $g['name'], 'unit' => $g['unit'], 'qty' => round($rest, 2), 'pack' => $pack ? $pack[0] : null, 'meals' => $g['meals']];
    }
    return $out;
}

/**
 * Parmi les ingrédients d'une recette, ceux qui utilisent un reste.
 *
 * @param array<int, array{name: string, quantity: mixed, unit: ?string}> $ingredients ingrédients de la recette
 * @param float $factor convives voulus ÷ convives de la recette
 * @param array[] $leftovers voir compute_leftovers()
 * @return array[] [['leftover' => reste, 'need' => quantité nécessaire ou null, 'fits' => bool], …]
 */
function leftover_matches(array $ingredients, float $factor, array $leftovers): array
{
    $matches = [];
    foreach ($leftovers as $li => $left) {
        foreach ($ingredients as $ing) {
            if (!leftover_same_ingredient($left['name'], (string) $ing['name'])) {
                continue;
            }
            $need = null;
            if ($ing['quantity'] !== null) {
                [$need, $unit] = to_base_unit((float) $ing['quantity'] * $factor, $ing['unit'] ?: null);
                if ($unit !== $left['unit']) {
                    continue;        // « 2 c. à soupe » face à des ml : on ne devine pas
                }
            }
            $matches[$li] = ['leftover' => $left, 'need' => $need, 'fits' => $need === null || $need <= $left['qty'] * 1.1 + 1e-9];
            break;
        }
    }
    return array_values($matches);
}

/**
 * Une recette est une bonne idée si elle réutilise au moins 2 ingrédients en reste, venant d'au moins 2 repas différents.
 * @return array|null ['score' => float, 'matches' => [...], 'meals' => [meal_id => nom]]
 */
function leftover_score(array $matches): ?array
{
    if (count($matches) < 2) {
        return null;
    }
    $meals = [];
    $score = 0.0;
    foreach ($matches as $m) {
        $meals += $m['leftover']['meals'];
        $score += $m['fits'] ? 100 : 50;
    }
    if (count($meals) < 2) {
        return null;
    }
    return ['score' => $score, 'matches' => $matches, 'meals' => $meals];
}

/** Les ingrédients de la semaine, un élément par ingrédient et par repas. */
function week_ingredient_uses(int $householdId, DateTimeImmutable $monday, int $defaultServings): array
{
    $meals = db_all(
        'SELECT m.id, m.recipe_id, m.servings, r.name AS recipe_name, r.servings AS recipe_servings
           FROM meals m JOIN recipes r ON r.id = m.recipe_id
          WHERE m.household_id = ? AND m.meal_date BETWEEN ? AND ?',
        [$householdId, ymd($monday), ymd($monday->modify('+6 days'))]
    );
    if (!$meals) {
        return [];
    }
    $ids = array_values(array_unique(array_map(fn($m) => (int) $m['recipe_id'], $meals)));
    $ingByRecipe = [];
    foreach (db_all('SELECT recipe_id, name, quantity, unit FROM recipe_ingredients WHERE recipe_id IN (' . in_clause($ids) . ')', $ids) as $i) {
        $ingByRecipe[(int) $i['recipe_id']][] = $i;
    }
    $uses = [];
    foreach ($meals as $m) {
        $factor = ((int) ($m['servings'] ?: $defaultServings)) / max(1, (int) $m['recipe_servings']);
        foreach ($ingByRecipe[(int) $m['recipe_id']] ?? [] as $i) {
            $uses[] = [
                'name' => $i['name'], 'qty' => $i['quantity'] !== null ? (float) $i['quantity'] * $factor : null,
                'unit' => $i['unit'] ?: null, 'meal_id' => (int) $m['id'], 'meal' => $m['recipe_name'],
            ];
        }
    }
    return $uses;
}

/**
 * La meilleure idée anti-gaspi de la semaine, ou null.
 *
 * @param int[] $skip recettes déjà écartées par l'utilisateur
 * @return array|null ['recipe' => ligne de recettes, 'matches' => [...], 'meals' => [...]]
 */
function leftover_idea(int $householdId, DateTimeImmutable $monday, int $defaultServings, array $skip = []): ?array
{
    $uses = week_ingredient_uses($householdId, $monday, $defaultServings);
    $leftovers = compute_leftovers($uses);
    if (count($leftovers) < 2) {
        return null;
    }

    $inWeek = array_values(array_unique(array_map('intval', array_column(db_all(
        'SELECT recipe_id FROM meals WHERE household_id = ? AND recipe_id IS NOT NULL AND meal_date BETWEEN ? AND ?',
        [$householdId, ymd($monday), ymd($monday->modify('+6 days'))]
    ), 'recipe_id'))));
    $recipes = db_all(
        'SELECT id, name, category, servings, favorite FROM recipes WHERE household_id = ? AND auto_ok = 1 ORDER BY id LIMIT ' . LEFTOVER_MAX_CANDIDATES,
        [$householdId]
    );
    $recipes = array_values(array_filter($recipes, fn($r) => !in_array((int) $r['id'], $inWeek, true) && !in_array((int) $r['id'], $skip, true)));
    if (!$recipes) {
        return null;
    }

    $ingByRecipe = [];
    $rids = array_map(fn($r) => (int) $r['id'], $recipes);
    foreach (db_all('SELECT recipe_id, name, quantity, unit FROM recipe_ingredients WHERE recipe_id IN (' . in_clause($rids) . ')', $rids) as $i) {
        $ingByRecipe[(int) $i['recipe_id']][] = $i;
    }

    $gaps = recipe_gaps($householdId, $monday);
    $profiles = recipe_profiles($recipes);
    $context = diversity_context($householdId, $monday, $inWeek);

    $best = null;
    foreach ($recipes as $r) {
        $rid = (int) $r['id'];
        if (($gaps[$rid] ?? 365) < 14) {
            continue;                                       // déjà cuisinée ces deux dernières semaines
        }
        if (diversity_penalty($profiles[$rid], $context)['hard']) {
            continue;                                       // ressemble trop à un repas de la semaine
        }
        $factor = $defaultServings / max(1, (int) $r['servings']);
        $scored = leftover_score(leftover_matches($ingByRecipe[$rid] ?? [], $factor, $leftovers));
        if (!$scored) {
            continue;
        }
        $total = $scored['score'] + ($r['favorite'] ? 20 : 0) + min(60, (int) ($gaps[$rid] ?? 60)) / 6;
        if ($best === null || $total > $best['total']) {
            $best = ['total' => $total, 'recipe' => $r] + $scored;
        }
    }
    return $best;
}

/** « 100 ml », « ½ », « 1 pot » : quantité d'un reste, lisible. */
function leftover_qty_text(array $left): string
{
    $qty = (float) $left['qty'];
    [$q, $unit] = from_base_unit($qty, $left['unit']);
    if ($unit === null) {
        return fraction_text_inline($q);
    }
    return fraction_text_inline($q) . ' ' . unit_label($unit, $q);
}

function fraction_text_inline(float $q): string
{
    $q = round($q, 2);
    foreach ([[0.25, '¼'], [0.33, '⅓'], [0.5, '½'], [0.66, '⅔'], [0.67, '⅔'], [0.75, '¾']] as [$v, $s]) {
        if (abs($q - $v) < 0.015) {
            return $s;
        }
    }
    $whole = (int) floor($q);
    $frac = round($q - $whole, 2);
    foreach ([[0.25, '¼'], [0.5, '½'], [0.75, '¾']] as [$v, $s]) {
        if ($whole > 0 && abs($frac - $v) < 0.015) {
            return $whole . $s;
        }
    }
    return format_qty($q);
}
