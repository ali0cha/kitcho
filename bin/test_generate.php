<?php
declare(strict_types=1);

/**
 * Teste la génération de menus (src/planner.php) : une ou deux semaines, recettes de la communauté, cohérence des copies.
 * ÉCRIT dans la base configurée (foyers et recettes préfixés « ZZTEST », supprimés à la fin) : à lancer sur une base de test.
 * Usage : php bin/test_generate.php --base-de-test
 */
require __DIR__ . '/../src/bootstrap.php';

if (!in_array('--base-de-test', $argv, true)) {
    fwrite(STDERR, "Ce test écrit dans la base configurée. Relancez avec --base-de-test sur une base de test.\n");
    exit(2);
}

$fail = 0;
function check(string $label, bool $ok, string $detail = ''): void
{
    global $fail;
    echo ($ok ? 'ok   ' : 'ÉCHEC') . ' ' . $label . ($ok || $detail === '' ? '' : '  → ' . $detail) . "\n";
    $fail += $ok ? 0 : 1;
}

$DISHES = ['Gratin de courgettes', 'Soupe de potiron', 'Salade niçoise', 'Risotto aux champignons', 'Tajine d\'agneau', 'Quiche lorraine', 'Chili sin carne',
    'Lasagnes aux épinards', 'Curry de pois chiches', 'Boulettes sauce tomate', 'Saumon en papillote', 'Ratatouille', 'Hachis parmentier', 'Blanquette de veau',
    'Pizza margherita', 'Velouté de carottes', 'Moules marinières', 'Croque-monsieur', 'Gnocchis au pesto', 'Poêlée de légumes', 'Omelette aux herbes',
    'Couscous végétarien', 'Brandade de morue', 'Tartiflette', 'Pad thaï', 'Falafels et houmous', 'Cassoulet', 'Bœuf bourguignon'];

$ids = ['users' => [], 'hh' => []];
$uid = db_insert('users', ['email' => 'zztest-' . bin2hex(random_bytes(4)) . '@example.invalid', 'name' => 'ZZTEST', 'password_hash' => 'x']);
$ids['users'][] = $uid;

function hh(string $name): int
{
    global $ids, $uid;
    $id = db_insert('households', ['name' => 'ZZTEST ' . $name, 'created_by' => $uid]);
    $ids['hh'][] = $id;
    return $id;
}
/** Crée une recette ; $ing / $steps = nombre d'ingrédients / d'étapes numérotées. */
function rec(int $hid, string $name, bool $public = false, int $ing = 2, int $steps = 2, int $autoOk = 1, string $cat = 'autre'): int
{
    global $uid;
    $id = db_insert('recipes', ['household_id' => $hid, 'name' => $name, 'category' => $cat, 'is_public' => $public ? 1 : 0, 'auto_ok' => $autoOk, 'created_by' => $uid]);
    for ($i = 0; $i < $ing; $i++) {
        db_insert('recipe_ingredients', ['recipe_id' => $id, 'name' => "ingrédient $i de $name", 'quantity' => 100, 'unit' => 'g', 'aisle' => 'Épicerie', 'position' => $i]);
    }
    for ($i = 0; $i < $steps; $i++) {
        db_insert('recipe_steps', ['recipe_id' => $id, 'position' => $i, 'kind' => 'step', 'text' => "Étape $i"]);
    }
    return $id;
}
function names(array $rows): array
{
    $n = array_column($rows, 'name');
    sort($n);
    return $n;
}
function meals_of(int $hid): array
{
    return db_all('SELECT m.meal_date, m.recipe_id, r.name, r.household_id AS rec_hh FROM meals m JOIN recipes r ON r.id = m.recipe_id WHERE m.household_id = ? ORDER BY m.meal_date', [$hid]);
}

try {
    $monday = monday_of(new DateTimeImmutable('2031-03-03'));
    $weekdays = [0, 1, 2, 3, 4];

    // ---- Foyer « source » : recettes publiques complètes et incomplètes
    $src = hh('source');
    $okA = rec($src, 'Tarte aux poireaux', true);
    $okB = rec($src, 'Dahl de lentilles', true);
    $okC = rec($src, 'Poisson vapeur gingembre', true);
    $okD = rec($src, 'Spaghetti citron', true);
    $noSteps = rec($src, 'Soupe miso sans étapes', true, 2, 0);
    $noIng = rec($src, 'Cake salé sans ingrédients', true, 0, 2);
    $noAuto = rec($src, 'Terrine non automatique', true, 2, 2, 0);
    $private = rec($src, 'Recette privée du voisin', false);
    $homonym = rec($src, 'Gratin de courgettes', true);                         // même nom qu'une recette du foyer testé
    $onlyHeading = db_insert('recipes', ['household_id' => $src, 'name' => 'Pâte brisée intertitre seul', 'is_public' => 1, 'created_by' => $uid]);
    db_insert('recipe_ingredients', ['recipe_id' => $onlyHeading, 'name' => 'sel', 'position' => 0]);
    db_insert('recipe_steps', ['recipe_id' => $onlyHeading, 'position' => 0, 'kind' => 'heading', 'text' => 'Pour la pâte']);

    // ---- 1. Éligibilité des recettes de la communauté
    $big = hh('grand carnet');
    foreach (array_slice($DISHES, 0, 24) as $i => $d) {
        rec($big, $d, false, $i % 4 === 0 ? 0 : 2, $i % 4 === 0 ? 0 : 2);   // une sur quatre n'a ni ingrédients ni étapes
    }
    $elig = names(community_eligible_recipes($big));
    $expected = ['Tarte aux poireaux', 'Dahl de lentilles', 'Poisson vapeur gingembre', 'Spaghetti citron'];
    sort($expected);
    check('communauté : seules les 4 recettes complètes sont proposées', $elig === $expected, implode(' | ', $elig));
    check('communauté : sans étapes / sans ingrédients / intertitre seul / non automatique / privée / homonyme : écartées',
        !array_intersect($elig, ['Soupe miso sans étapes', 'Cake salé sans ingrédients', 'Pâte brisée intertitre seul', 'Terrine non automatique', 'Recette privée du voisin', 'Gratin de courgettes']));
    check('communauté : un foyer ne se voit pas ses propres recettes', !array_intersect(names(community_eligible_recipes($src)), ['Tarte aux poireaux']));

    // ---- 2. Ses propres recettes, même sans ingrédients, entrent dans le générateur
    $poor = hh('recettes vides');
    foreach (['Plat un', 'Plat deux', 'Plat trois'] as $d) {
        rec($poor, $d, false, 0, 0);
    }
    $n = generate_weeks($poor, $uid, $monday, 1, [0, 1, 2], 'dinner', 3, 0, false, false, 0, $rep);
    check('recettes du foyer sans ingrédients ni étapes : bien générées', $n === 3, "n=$n");

    // ---- 3. Une semaine, sans communauté
    $n = generate_weeks($big, $uid, $monday, 1, $weekdays, 'dinner', 3, 0, false, false, 0, $rep);
    $m = meals_of($big);
    check('1 semaine, 5 jours : 5 repas', $n === 5 && count($m) === 5, "n=$n");
    check('1 semaine : aucune recette communautaire copiée', $rep['copied'] === []);
    check('1 semaine : uniquement des recettes du foyer', !array_filter($m, fn($x) => (int) $x['rec_hh'] !== $big));

    // ---- 4. Deux semaines : 10 repas, deux semaines distinctes, sans répétition d'un plat
    db_run('DELETE FROM meals WHERE household_id = ?', [$big]);
    $n = generate_weeks($big, $uid, $monday, 2, $weekdays, 'dinner', 3, 0, false, false, 0, $rep);
    $m = meals_of($big);
    $w1 = array_filter($m, fn($x) => $x['meal_date'] < ymd($monday->modify('+7 days')));
    $w2 = array_filter($m, fn($x) => $x['meal_date'] >= ymd($monday->modify('+7 days')));
    check('2 semaines, 5 jours : 10 repas (5 + 5)', $n === 10 && $rep['weeks'] === [5, 5] && count($w1) === 5 && count($w2) === 5, json_encode($rep['weeks']));
    $rids = array_column($m, 'recipe_id');
    check('2 semaines : aucun plat répété d\'une semaine à l\'autre', count($rids) === count(array_unique($rids)));
    $dates = array_unique(array_column($m, 'meal_date'));
    check('2 semaines : les mêmes jours (lun-ven) des deux semaines', count($dates) === 10);

    // ---- 5. Deux semaines, créneaux déjà remplis : rien ne change, et rien n'est cassé
    $n2 = generate_weeks($big, $uid, $monday, 2, $weekdays, 'dinner', 3, 0, false, false, 0, $rep);
    check('2 semaines déjà remplies, sans « remplacer » : 0 repas, rien de dupliqué', $n2 === 0 && count(meals_of($big)) === 10);

    // ---- 6. Communauté : au plus N, copies complètes, repas rattachés aux copies
    $small = hh('petit carnet');
    foreach (['Gratin de courgettes', 'Soupe de potiron', 'Salade niçoise'] as $d) {
        rec($small, $d);
    }
    $n = generate_weeks($small, $uid, $monday, 1, $weekdays, 'dinner', 3, 0, false, false, 2, $rep);
    $m = meals_of($small);
    check('communauté : 5 repas avec 3 recettes à soi + 2 de la communauté', $n === 5 && count($m) === 5, "n=$n");
    check('communauté : exactement 2 recettes copiées (le maximum)', count($rep['copied']) === 2, json_encode($rep['copied']));
    check('communauté : tous les repas pointent vers des recettes DU FOYER (jamais vers celles d\'un autre)', !array_filter($m, fn($x) => (int) $x['rec_hh'] !== $small));
    $copies = db_all('SELECT * FROM recipes WHERE household_id = ? AND source_id IS NOT NULL', [$small]);
    check('communauté : 2 copies créées dans le foyer, avec lien vers la source', count($copies) === 2);
    $okCopy = true;
    foreach ($copies as $c) {
        $ni = (int) db_val('SELECT COUNT(*) FROM recipe_ingredients WHERE recipe_id = ?', [$c['id']]);
        $ns = (int) db_val("SELECT COUNT(*) FROM recipe_steps WHERE recipe_id = ? AND kind = 'step'", [$c['id']]);
        $okCopy = $okCopy && $ni > 0 && $ns > 0 && !(int) $c['is_public'] && (int) $c['auto_ok'] === 1 && !(int) $c['favorite'];
    }
    check('communauté : chaque copie a ingrédients et étapes, n\'est pas publique, pas favorite', $okCopy);
    $srcIds = array_map('intval', array_column($copies, 'source_id'));
    check('communauté : seules des recettes complètes ont été copiées', !array_diff($srcIds, [$okA, $okB, $okC, $okD]), json_encode($srcIds));

    // ---- 7. Communauté désactivée (0) : rien n'est copié même si le carnet est trop petit
    $tiny = hh('carnet minuscule');
    foreach (['Plat un', 'Plat deux'] as $d) {
        rec($tiny, $d);
    }
    $n = generate_weeks($tiny, $uid, $monday, 1, $weekdays, 'dinner', 3, 0, false, false, 0, $rep);
    check('sans communauté : on ne génère que ce qu\'on peut (2 repas), rien n\'est copié', $n === 2 && $rep['copied'] === [] && !(int) db_val('SELECT COUNT(*) FROM recipes WHERE household_id = ? AND source_id IS NOT NULL', [$tiny]));

    // ---- 8. Le plafond vaut pour l'ensemble des semaines
    $cap = hh('plafond');
    foreach (array_slice($DISHES, 4, 3) as $d) {
        rec($cap, $d);
    }
    $n = generate_weeks($cap, $uid, $monday, 2, $weekdays, 'dinner', 3, 0, false, false, 1, $rep);
    // 3 recettes à soi + 1 communautaire = 4 recettes : chaque semaine en reçoit 4 (le choix est limité, des plats reviennent d'une semaine à l'autre).
    check('plafond de 1 recette communautaire sur 2 semaines (3 + 1 recettes → 4 repas par semaine)', count($rep['copied']) === 1 && $n === 8, "n=$n copiées=" . count($rep['copied']));

    // ---- 8 bis. Avec un grand carnet, le quota demandé est bien tenu (les recettes communautaires ne sont pas noyées)
    $quota = hh('quota');
    foreach (array_slice($DISHES, 0, 24) as $d) {
        rec($quota, $d);
    }
    $n = generate_weeks($quota, $uid, $monday, 2, $weekdays, 'dinner', 3, 0, false, false, 2, $rep);
    check('grand carnet (24 recettes) + quota de 2 : exactement 2 recettes communautaires, 10 repas, une par semaine',
        $n === 10 && count($rep['copied']) === 2, "n=$n copiées=" . count($rep['copied']));
    $perWeek = [0, 0];
    foreach (meals_of($quota) as $x) {
        $isCopy = (int) db_val('SELECT source_id IS NOT NULL FROM recipes WHERE id = ?', [$x['recipe_id']]);
        $perWeek[$x['meal_date'] < ymd($monday->modify('+7 days')) ? 0 : 1] += $isCopy;
    }
    check('quota réparti sur les semaines (1 + 1)', $perWeek === [1, 1], json_encode($perWeek));

    // ---- 9. Nouvelle génération : une recette déjà copiée n'est pas recopiée
    $again = (int) db_val('SELECT COUNT(*) FROM recipes WHERE household_id = ? AND source_id IS NOT NULL', [$small]);
    $first = recipe_copy_into_household($srcIds[0], $small, $uid);
    $second = recipe_copy_into_household($srcIds[0], $small, $uid);
    check('copie idempotente : même recette copiée deux fois = une seule copie', $first === $second && (int) db_val('SELECT COUNT(*) FROM recipes WHERE household_id = ? AND source_id IS NOT NULL', [$small]) === $again);

    // ---- 10. Compatibilité : generate_week (une semaine) fonctionne toujours
    $legacy = hh('ancienne signature');
    foreach (array_slice($DISHES, 8, 8) as $d) {
        rec($legacy, $d);
    }
    $n = generate_week($legacy, $uid, $monday, [0, 1, 2], 'dinner', 3, 0, false, false, $rep1);
    check('generate_week (ancienne signature) : 3 repas et un rapport', $n === 3 && isset($rep1['similar']));
} finally {
    foreach ($ids['hh'] as $h) {
        db_run('DELETE FROM households WHERE id = ?', [$h]);      // supprime recettes et repas en cascade
    }
    foreach ($ids['users'] as $u) {
        db_run('DELETE FROM users WHERE id = ?', [$u]);
    }
}

echo $fail ? "\n$fail échec(s)\n" : "\nTout est bon.\n";
exit($fail ? 1 : 0);
