<?php
declare(strict_types=1);

/**
 * Vérifie le calcul des restes et l'appariement avec une recette (src/leftovers.php), sans base de données.
 * Usage : php bin/test_leftovers.php
 */
require __DIR__ . '/../src/ingredients.php';
require __DIR__ . '/../src/leftovers.php';

$fail = 0;
function check(string $label, bool $ok): void
{
    global $fail;
    echo ($ok ? 'ok   ' : 'ÉCHEC') . ' ' . $label . "\n";
    $fail += $ok ? 0 : 1;
}
function use_(string $name, ?float $qty, ?string $unit, int $meal, string $mealName): array
{
    return ['name' => $name, 'qty' => $qty, 'unit' => $unit, 'meal_id' => $meal, 'meal' => $mealName];
}
function find_left(array $list, string $word): ?array
{
    foreach ($list as $l) {
        if (leftover_same_ingredient($l['name'], $word)) {
            return $l;
        }
    }
    return null;
}

$uses = [
    use_('Crème fraîche', 10, 'cl', 1, 'Gratin'),                 // 100 ml sur 200 ml → reste 100 ml
    use_('Poivron rouge', 0.5, null, 1, 'Gratin'),
    use_('Poivron rouge', 1, null, 2, 'Wok'),                      // 1,5 poivron → reste ½
    use_('Lait de coco', 200, 'ml', 2, 'Curry'),                   // 200 ml sur 400 ml → reste 200 ml
    use_('Carottes', 300, 'g', 2, 'Wok'),                          // pas de conditionnement : aucun reste
    use_('Sel', 1, 'pincée', 2, 'Wok'),                            // produit de base
    use_('Laitue', 1, null, 3, 'Salade'),                          // 1 entière : aucun reste (et ce n'est pas du lait)
    use_('Mozzarella', 125, 'g', 3, 'Pizza'),                      // 1 boule exacte : aucun reste
];
$left = compute_leftovers($uses);

$creme = find_left($left, 'crème fraîche');
check('crème : reste 100 ml', $creme !== null && $creme['unit'] === 'ml' && abs($creme['qty'] - 100) < 0.01);
$poivron = find_left($left, 'poivron');
check('poivron : reste ½ et vient de 2 repas', $poivron !== null && abs($poivron['qty'] - 0.5) < 0.01 && count($poivron['meals']) === 2);
$coco = find_left($left, 'lait de coco');
check('lait de coco : reste 200 ml (pas confondu avec le lait)', $coco !== null && abs($coco['qty'] - 200) < 0.01);
check('carottes, sel, laitue, mozzarella : aucun reste', !find_left($left, 'carotte') && !find_left($left, 'sel') && !find_left($left, 'laitue') && !find_left($left, 'mozzarella'));
check('la laitue n\'est pas du lait', leftover_pack('Laitue') === null);
check('le pluriel est ignoré (tomates concassées)', leftover_pack('Tomates concassées') === [400.0, 'g']);

// Écritures différentes du même article : regroupées (2 × 100 ml = 1 boîte de 200 ml, pas de reste).
$two = compute_leftovers([use_('Crème fraîche', 10, 'cl', 1, 'A'), use_('Crème fraîche épaisse', 100, 'ml', 2, 'B')]);
check('deux écritures de la crème se cumulent : aucun reste', !$two);

// Recette candidate.
$ok = [['name' => 'Crème fraîche', 'quantity' => 5, 'unit' => 'cl'], ['name' => 'Poivron jaune', 'quantity' => 0.5, 'unit' => null], ['name' => 'Pâtes', 'quantity' => 300, 'unit' => 'g']];
check('« poivron jaune » ≠ « poivron rouge » : un seul reste utilisé', count(leftover_matches($ok, 1.0, $left)) === 1);
$ok[1]['name'] = 'Poivron';
$m = leftover_matches($ok, 1.0, $left);
$score = leftover_score($m);
check('2 restes, 2 repas : idée valable', $score !== null && count($score['matches']) === 2 && count($score['meals']) === 2 && $score['score'] === 200.0);
check('2× plus de convives : la crème tient encore (100 ml), le poivron entier non', ($s2 = leftover_score(leftover_matches($ok, 2.0, $left))) !== null && $s2['score'] === 150.0);
check('trop de crème (30 cl > reste) : valable mais moins bien classée', ($s3 = leftover_score(leftover_matches([['name' => 'Crème', 'quantity' => 30, 'unit' => 'cl'], ['name' => 'Poivron', 'quantity' => null, 'unit' => null]], 1.0, $left))) !== null && $s3['score'] === 150.0);
check('un seul reste utilisé : pas d\'idée', leftover_score(leftover_matches([['name' => 'Crème', 'quantity' => 5, 'unit' => 'cl']], 1.0, $left)) === null);
check('unité incompatible (c. à soupe face à des ml) : ignoré', leftover_matches([['name' => 'Crème', 'quantity' => 2, 'unit' => 'c. à soupe']], 1.0, $left) === []);

// Deux restes qui viennent du même repas : il en faut au moins 2 différents.
$same = compute_leftovers([use_('Crème', 10, 'cl', 1, 'Gratin'), use_('Poivron', 0.5, null, 1, 'Gratin')]);
check('2 restes d\'un même repas : pas d\'idée', leftover_score(leftover_matches($ok, 1.0, $same)) === null);

echo $fail ? "\n$fail échec(s)\n" : "\nTout est bon.\n";
exit($fail ? 1 : 0);
