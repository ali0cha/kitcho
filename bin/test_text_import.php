<?php
declare(strict_types=1);

/**
 * Vérifie la lecture d'une recette collée en texte (src/recipe_text_import.php), sans base de données.
 * Usage : php bin/test_text_import.php
 */
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/ingredients.php';
require __DIR__ . '/../src/steps.php';
require __DIR__ . '/../src/recipe_import.php';
require __DIR__ . '/../src/recipe_text_import.php';

$fail = 0;
function check(string $label, bool $ok, string $detail = ''): void
{
    global $fail;
    echo ($ok ? 'ok   ' : 'ÉCHEC') . ' ' . $label . ($ok ? '' : "  → $detail") . "\n";
    $fail += $ok ? 0 : 1;
}
$hh = ['default_servings' => 4];
function names(array $p): array { return array_map(fn($l) => parse_ingredient_line($l)['name'] ?? '?', $p['ingredients']); }

// 1. Avec intertitres, métadonnées, puces et numéros.
$a = text_import_parse(<<<TXT
Gratin dauphinois

Pour 6 personnes
Préparation : 20 min | Cuisson : 1 h 10

Ingrédients
- 800 g de pommes de terre
- 20 cl de crème fraîche
- 1/2 c. à café de muscade
- 1 gousse d'ail
- Sel, poivre

Préparation
1. Préchauffez le four à 180 °C.
2. Épluchez les pommes de terre et coupez-les en fines rondelles.

3. Versez la crème et enfournez.

Astuce : frottez le plat avec l'ail.
TXT);
check('titre', $a['name'] === 'Gratin dauphinois', $a['name']);
check('portions (6)', $a['servings'] === 6, (string) $a['servings']);
check('durées (20 / 70 min)', $a['prep'] === 20 && $a['cook'] === 70, "{$a['prep']} / {$a['cook']}");
check('5 ingrédients', count($a['ingredients']) === 5, (string) count($a['ingredients']));
$p = parse_ingredient_line($a['ingredients'][0]);
check('quantité structurée (800 g de pommes de terre)', $p && $p['quantity'] === 800.0 && $p['unit'] === 'g' && $p['name'] === 'pommes de terre', json_encode($p));
check('3 étapes sans numéros', count($a['steps']) === 3 && str_starts_with($a['steps'][0]['text'], 'Préchauffez'), json_encode($a['steps']));
check('astuce → description', str_contains($a['description'], 'frottez'), $a['description']);
check('pas deviné', $a['guessed'] === false);

// 2. Titres Markdown / gras, « Ingrédients pour 4 personnes : », durées sur lignes séparées.
$b = text_import_parse("## Poulet curry coco\n\n**Ingrédients pour 4 personnes :**\n* 4 blancs de poulet\n* 40 cl de lait de coco\n* 2 c. à soupe de curry\n\n**Préparation :**\nCoupez le poulet en dés et faites-le dorer.\nAjoutez le lait de coco et le curry, laissez mijoter 20 minutes.\n\nTemps de cuisson : 25 min");
check('titre Markdown', $b['name'] === 'Poulet curry coco', $b['name']);
check('portions dans le titre de section', $b['servings'] === 4, (string) $b['servings']);
check('3 ingrédients, 2 étapes', count($b['ingredients']) === 3 && count($b['steps']) === 2, count($b['ingredients']) . '/' . count($b['steps']));
check('cuisson 25 min', $b['cook'] === 25, (string) $b['cook']);

// 3. Sans intertitres : devine.
$c = text_import_parse("Salade de pâtes\n200 g de pâtes\n2 tomates\n1 poivron\nUne poignée de basilic\nFaites cuire les pâtes dans l'eau bouillante salée.\nCoupez les légumes en dés et mélangez avec les pâtes refroidies.");
check('devine : titre', $c['name'] === 'Salade de pâtes', $c['name']);
check('devine : 4 ingrédients, 2 étapes', count($c['ingredients']) === 4 && count($c['steps']) === 2, count($c['ingredients']) . '/' . count($c['steps']));
check('devine : signalé', $c['guessed'] === true);

// 4. Ingrédients puis phrases, sans « Préparation ».
$d = text_import_parse("Crêpes\nIngrédients\n250 g de farine\n3 œufs\n50 cl de lait\nMélangez la farine et les œufs, puis versez le lait peu à peu en fouettant.\nFaites cuire chaque crêpe dans une poêle chaude.");
check('phrase après ingrédients → étapes', count($d['ingredients']) === 3 && count($d['steps']) === 2 && $d['guessed'] === true, count($d['ingredients']) . '/' . count($d['steps']));

// 5. Intertitre d'ingrédients « Pour la pâte » ignoré, quantités après le nom, fractions.
$e = text_import_parse("Tarte aux poireaux\nIngrédients\nPour la pâte\n250 g de farine\nPour la garniture\nPoireaux : 4\nfeta 200 g\n1/2 bouquet de ciboulette\nPréparation\nÉtalez la pâte dans un moule.");
check('« Pour la pâte » ignoré', !in_array('Pour la pâte', array_column(array_map('parse_ingredient_line', $e['ingredients']), 'name'), true) && count($e['ingredients']) === 4, json_encode($e['ingredients'], JSON_UNESCAPED_UNICODE));

// 6. Conversion complète vers le format Kitcho.
$f = import_to_form($a, '', $hh);
check('formulaire : nom, catégorie, portions, url vide', $f['recipe']['name'] === 'Gratin dauphinois' && $f['recipe']['servings'] === 6 && $f['recipe']['url'] === null, json_encode($f['recipe'], JSON_UNESCAPED_UNICODE));
check('formulaire : 5 ingrédients / 3 étapes', $f['counts']['ingredients'] === 5 && $f['counts']['steps'] === 3, json_encode($f['counts']));

// 6b. Copier-coller type site de cuisine : « Étape 1 » sur sa propre ligne, « 4 portions », difficulté, coût.
$m = text_import_parse("Soupe de potiron\nDifficulté : facile\nCoût : bon marché\nTemps total : 1 h 30\n\nIngrédients\n4 portions\n1 kg de potiron\n1 oignon\n50 cl de bouillon\n\nPréparation de la recette\nÉtape 1\nÉmincez l'oignon et coupez le potiron en cubes.\nÉtape 2\nFaites revenir l'oignon, ajoutez le potiron et le bouillon, cuisez 25 minutes.\nÉtape 3\nMixez et servez chaud.");
check('site : titre, 4 portions, total 90 min', $m['name'] === 'Soupe de potiron' && $m['servings'] === 4 && $m['total'] === 90, json_encode([$m['name'], $m['servings'], $m['total']], JSON_UNESCAPED_UNICODE));
check('site : 3 ingrédients, 3 étapes, rien dans la description', count($m['ingredients']) === 3 && count($m['steps']) === 3 && $m['description'] === '', count($m['ingredients']) . '/' . count($m['steps']) . ' « ' . $m['description'] . ' »');

// 7. Texte sans rien d'exploitable.
$g = text_import_parse("Bonjour,\nvoici ma recette préférée !");
check('rien de reconnaissable → aucun ingrédient', count($g['ingredients']) === 0);

echo $fail ? "\n$fail échec(s)\n" : "\nTout est bon.\n";
exit($fail ? 1 : 0);
