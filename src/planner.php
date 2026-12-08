<?php
declare(strict_types=1);

/**
 * Nombre de jours entre la semaine cible et la dernière fois que chaque recette a été planifiée
 * (en dehors de cette semaine). Absent = jamais planifiée.
 *
 * @return array<int, int> recipe_id => jours d'écart
 */
function recipe_gaps(int $householdId, DateTimeImmutable $monday): array
{
    $sunday = $monday->modify('+6 days');
    $rows = db_all(
        'SELECT recipe_id,
                MIN(CASE WHEN meal_date < ? THEN DATEDIFF(?, meal_date) ELSE DATEDIFF(meal_date, ?) END) AS gap
           FROM meals
          WHERE household_id = ? AND recipe_id IS NOT NULL AND (meal_date < ? OR meal_date > ?)
          GROUP BY recipe_id',
        [ymd($monday), ymd($monday), ymd($sunday), $householdId, ymd($monday), ymd($sunday)]
    );
    return array_column($rows, 'gap', 'recipe_id');
}

/**
 * Choisit $count recettes en privilégiant d'abord la DIVERSITÉ (jamais optionnelle) :
 * noms qui ne se ressemblent pas, pas deux fois la même famille d'ingrédients (poulet, pâtes, riz…) ni les mêmes
 * ingrédients vedettes dans la semaine (voir src/diversity.php). Viennent ensuite, pour départager : on évite les recettes
 * cuisinées récemment, on favorise les favorites, la saison (si activée) et un peu de hasard. Une catégorie n'est pas
 * répétée à l'excès et un minimum de repas végétariens est garanti.
 *
 * @param int[]      $excludeIds recettes déjà prévues cette semaine (ou à écarter) : elles comptent aussi comme contexte de diversité
 * @param array|null $report     reçoit ['similar' => nombre de choix qui ressemblent à un autre faute de recettes assez variées]
 * @param array[]    $community  recettes publiques d'autres foyers (voir community_eligible_recipes) ; jusqu'à $communityMax sont retenues
 *                               (le quota demandé : elles passent devant les recettes du foyer, sauf si cela casserait la variété ou s'il n'y en a pas assez)
 * @return array[] lignes de recipes (les recettes communautaires portent 'community' => 1), rangées de façon que deux jours consécutifs se ressemblent le moins possible
 */
function pick_recipes(int $householdId, DateTimeImmutable $monday, int $count, int $avoidWeeks = 3, int $minVeg = 0, array $excludeIds = [], ?bool $seasonal = null, ?array &$report = null, array $community = [], int $communityMax = 0): array
{
    $report = ['similar' => 0];
    if ($count <= 0) {
        return [];
    }
    $recipes = db_all('SELECT id, name, category, favorite, season_months FROM recipes WHERE household_id = ? AND auto_ok = 1', [$householdId]);
    $recipes = array_values(array_filter($recipes, fn($r) => !in_array((int) $r['id'], $excludeIds, true)));
    if ($communityMax > 0) {
        foreach ($community as $c) {
            if (!in_array((int) $c['id'], $excludeIds, true)) {
                $recipes[] = $c + ['community' => 1];
            }
        }
    }
    if (!$recipes) {
        return [];
    }

    // Saison : bonus pour les recettes de saison, malus pour celles dont des produits frais sont hors saison (mois du milieu de la semaine).
    $seasonal ??= (bool) db_val('SELECT seasonal_pref FROM households WHERE id = ?', [$householdId]);
    $season = $seasonal ? recipes_season_map($recipes, (int) $monday->modify('+3 days')->format('n')) : [];

    $gaps = recipe_gaps($householdId, $monday);
    foreach ($recipes as &$r) {
        if (!empty($r['community'])) {
            // Quota demandé par l'utilisateur : elles passent devant les recettes du foyer (jamais planifiées + favorite + hasard = 280 au plus),
            // mais restent soumises à la diversité ; le plafond $communityMax les empêche de tout envahir.
            $r['gap'] = 365;
            $r['recent'] = false;
            $r['score'] = 380 + mt_rand(0, 60) + ($season[(int) $r['id']]['points'] ?? 0);
            continue;
        }
        $gap = $gaps[$r['id']] ?? 365;
        $r['gap'] = (int) $gap;
        $r['recent'] = $gap < $avoidWeeks * 7;
        // Plus c'est ancien, plus c'est haut ; un peu de hasard pour varier d'une génération à l'autre.
        $r['score'] = min($gap, 180) + ($r['favorite'] ? 40 : 0) + mt_rand(0, 60) - ($r['recent'] ? 1000 : 0) + ($season[(int) $r['id']]['points'] ?? 0);
    }
    unset($r);

    // Diversité : profil de chaque candidate + repas déjà prévus autour de la période.
    $profiles = recipe_profiles($recipes);
    $context = diversity_context($householdId, $monday, array_map('intval', $excludeIds));

    $maxPerCategory = max(2, (int) ceil($count / 2));
    $chosen = [];
    $perCat = [];
    $similar = 0;
    $communityChosen = 0;
    while (count($chosen) < $count && $recipes) {
        $needVeg = count(array_filter($chosen, fn($c) => $c['category'] === 'vegetarien')) < $minVeg;
        // Trois passes de plus en plus souples : (1) contraintes complètes, (2) sans plafond de catégorie, (3) sans exigence végétarienne.
        foreach ([[true, true], [false, true], [false, false]] as [$capCategory, $vegFirst]) {
            $best = null;
            $bestScore = -INF;
            $bestHard = false;
            foreach ($recipes as $i => $r) {
                if ($vegFirst && $needVeg && $r['category'] !== 'vegetarien') {
                    continue;
                }
                if (!empty($r['community']) && $communityChosen >= $communityMax) {
                    continue;
                }
                if ($capCategory && $r['category'] !== 'autre' && ($perCat[$r['category']] ?? 0) >= $maxPerCategory) {
                    continue;
                }
                $ctx = $context;
                foreach ($chosen as $c) {
                    $ctx[] = [$profiles[(int) $c['id']], 1.0];
                }
                $pen = diversity_penalty($profiles[(int) $r['id']], $ctx);
                $score = $r['score'] - $pen['points'];
                if ($score > $bestScore) {
                    $best = $i;
                    $bestScore = $score;
                    $bestHard = $pen['hard'];
                }
            }
            if ($best !== null) {
                break;
            }
        }
        if ($best === null) {
            break;
        }
        $r = $recipes[$best];
        $chosen[] = $r;
        $perCat[$r['category']] = ($perCat[$r['category']] ?? 0) + 1;
        $communityChosen += empty($r['community']) ? 0 : 1;
        $similar += $bestHard ? 1 : 0;
        array_splice($recipes, $best, 1);
    }
    $report = ['similar' => $similar];
    return order_for_variety($chosen, $profiles);
}

/**
 * Recettes publiques d'AUTRES foyers que ce foyer pourrait recevoir en copie via le générateur : autorisées pour la
 * génération (auto_ok), COMPLÈTES (au moins un ingrédient et une étape numérotée), pas déjà copiées, et sans homonyme
 * dans les recettes du foyer.
 *
 * @return array[] lignes id, name, category, favorite, season_months
 */
function community_eligible_recipes(int $householdId): array
{
    return db_all(
        "SELECT r.id, r.name, r.category, 0 AS favorite, r.season_months
           FROM recipes r
          WHERE r.is_public = 1 AND r.auto_ok = 1 AND r.household_id <> ?
            AND EXISTS (SELECT 1 FROM recipe_ingredients i WHERE i.recipe_id = r.id)
            AND EXISTS (SELECT 1 FROM recipe_steps s WHERE s.recipe_id = r.id AND s.kind = 'step' AND TRIM(s.text) <> '')
            AND NOT EXISTS (SELECT 1 FROM recipes c WHERE c.household_id = ? AND (c.source_id = r.id OR LOWER(c.name) = LOWER(r.name)))",
        [$householdId, $householdId]
    );
}

/** Copie une recette (ingrédients et étapes compris) dans un foyer. Sans transaction : à l'appelant d'en ouvrir une. Renvoie l'id de la copie. */
function recipe_copy_into_household(int $sourceId, int $householdId, int $userId): int
{
    $existing = db_val('SELECT id FROM recipes WHERE household_id = ? AND source_id = ? ORDER BY id LIMIT 1', [$householdId, $sourceId]);
    if ($existing) {
        return (int) $existing;
    }
    $r = db_one('SELECT * FROM recipes WHERE id = ?', [$sourceId]);
    $newId = db_insert('recipes', [
        'household_id' => $householdId, 'name' => $r['name'], 'category' => $r['category'], 'url' => $r['url'],
        'servings' => $r['servings'], 'prep_minutes' => $r['prep_minutes'], 'cook_minutes' => $r['cook_minutes'],
        'total_minutes' => $r['total_minutes'], 'favorite' => 0, 'auto_ok' => 1, 'is_public' => 0, 'season_months' => $r['season_months'],
        'source_id' => $r['id'], 'created_by' => $userId,
    ]);
    db_run('INSERT INTO recipe_ingredients (recipe_id, name, quantity, unit, aisle, position) SELECT ?, name, quantity, unit, aisle, position FROM recipe_ingredients WHERE recipe_id = ?', [$newId, $sourceId]);
    db_run('INSERT INTO recipe_steps (recipe_id, position, kind, text) SELECT ?, position, kind, text FROM recipe_steps WHERE recipe_id = ?', [$newId, $sourceId]);
    return $newId;
}

/**
 * Cœur de la génération d'UNE semaine, SANS transaction (l'appelant en ouvre une).
 *
 * @param string[] $copied reçoit les noms des recettes communautaires copiées dans le foyer
 * @return int nombre de repas créés
 */
function generate_week_in_tx(int $householdId, int $userId, DateTimeImmutable $monday, array $dayIndexes, string $slot, int $avoidWeeks, int $minVeg, bool $replace, ?bool $seasonal, int $communityMax, array &$copied, int &$similar, ?int $servings = null): int
{
    $days = week_days($monday);
    $targets = [];
    foreach (array_unique($dayIndexes) as $i) {
        if (!isset($days[$i])) {
            continue;
        }
        $date = ymd($days[$i]);
        $exists = (int) db_val('SELECT COUNT(*) FROM meals WHERE household_id = ? AND meal_date = ? AND slot = ?', [$householdId, $date, $slot]);
        if ($exists && !$replace) {
            continue;
        }
        $targets[] = $date;
    }
    sort($targets);
    if (!$targets) {
        return 0;
    }
    if ($replace) {
        foreach ($targets as $date) {
            db_run('DELETE FROM meals WHERE household_id = ? AND meal_date = ? AND slot = ?', [$householdId, $date, $slot]);
        }
    }
    $already = array_map('intval', array_column(db_all(
        'SELECT recipe_id FROM meals WHERE household_id = ? AND recipe_id IS NOT NULL AND meal_date BETWEEN ? AND ?',
        [$householdId, ymd($monday), ymd($monday->modify('+6 days'))]
    ), 'recipe_id'));
    $pool = $communityMax > 0 ? community_eligible_recipes($householdId) : [];
    $report = null;
    $picked = pick_recipes($householdId, $monday, count($targets), $avoidWeeks, $minVeg, $already, $seasonal, $report, $pool, $communityMax);
    $similar += (int) ($report['similar'] ?? 0);
    foreach ($picked as $i => $r) {
        $rid = (int) $r['id'];
        if (!empty($r['community'])) {
            $rid = recipe_copy_into_household($rid, $householdId, $userId);
            $copied[] = (string) $r['name'];
        }
        db_insert('meals', [
            'household_id' => $householdId, 'meal_date' => $targets[$i], 'slot' => $slot,
            'recipe_id' => $rid, 'servings' => $servings, 'created_by' => $userId,
        ]);
    }
    return count($picked);
}

/**
 * Remplit une ou plusieurs semaines d'affilée (les mêmes jours chaque semaine) : un repas par jour coché dans $dayIndexes (0 = lundi).
 * Tout ou rien : une seule transaction. Chaque semaine voit les repas des précédentes comme de l'historique récent,
 * donc les plats ne se répètent pas d'une semaine à l'autre tant que le choix de recettes le permet.
 * Jusqu'à $communityMax recettes publiques d'autres foyers (complètes) sont retenues au total, réparties sur les semaines ; elles sont alors copiées dans le foyer.
 *
 * $servings : nombre de personnes des repas créés ; null = celui du foyer (qui reste suivi s'il change).
 *
 * @param array|null $report reçoit ['weeks' => repas créés par semaine, 'similar' => choix ressemblants, 'copied' => noms des recettes copiées]
 * @return int nombre de repas créés
 */
function generate_weeks(int $householdId, int $userId, DateTimeImmutable $monday, int $weeks, array $dayIndexes, string $slot, int $avoidWeeks, int $minVeg, bool $replace, ?bool $seasonal = null, int $communityMax = 0, ?array &$report = null, ?int $servings = null): int
{
    $weeks = max(1, min(2, $weeks));
    $report = ['weeks' => [], 'similar' => 0, 'copied' => []];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $remaining = max(0, $communityMax);
        $total = 0;
        for ($w = 0; $w < $weeks; $w++) {
            $copied = [];
            // Le quota est réparti sur les semaines (la 1re n'accapare pas tout).
            $quota = (int) ceil($remaining / ($weeks - $w));
            $n = generate_week_in_tx($householdId, $userId, $monday->modify('+' . $w . ' weeks'), $dayIndexes, $slot, $avoidWeeks, $minVeg, $replace, $seasonal, $quota, $copied, $report['similar'], $servings);
            $remaining -= count($copied);
            $report['weeks'][] = $n;
            $report['copied'] = array_merge($report['copied'], $copied);
            $total += $n;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $total;
}

/**
 * Le générateur a-t-il assez de recettes pour ce qu'on lui demande ?
 * « needed » = repas à créer (créneaux vides, ou tous si $replace) ; « usable » = recettes du foyer utilisables par le générateur
 * + recettes communautaires qu'on l'autorise à ajouter. « ok » est faux sous 1 recette par repas ; « comfortable » est faux sous 1,5 par repas
 * (des plats reviendront alors probablement).
 *
 * @return array{needed:int, usable:int, own:int, community:int, ok:bool, comfortable:bool}
 */
function generation_check(int $householdId, DateTimeImmutable $monday, int $weeks, array $dayIndexes, string $slot, bool $replace, int $communityMax): array
{
    $weeks = max(1, min(2, $weeks));
    $needed = 0;
    for ($w = 0; $w < $weeks; $w++) {
        $days = week_days($monday->modify('+' . $w . ' weeks'));
        foreach (array_unique($dayIndexes) as $i) {
            if (!isset($days[$i])) {
                continue;
            }
            $exists = (int) db_val('SELECT COUNT(*) FROM meals WHERE household_id = ? AND meal_date = ? AND slot = ?', [$householdId, ymd($days[$i]), $slot]);
            if ($replace || !$exists) {
                $needed++;
            }
        }
    }
    $own = (int) db_val('SELECT COUNT(*) FROM recipes WHERE household_id = ? AND auto_ok = 1', [$householdId]);
    $community = $communityMax > 0 ? min($communityMax, count(community_eligible_recipes($householdId))) : 0;
    $usable = $own + $community;
    return ['needed' => $needed, 'usable' => $usable, 'own' => $own, 'community' => $community,
        'ok' => $usable >= $needed, 'comfortable' => $usable >= $needed * 1.5];
}

/**
 * Remplit la semaine : un repas par jour coché dans $dayIndexes (0 = lundi).
 * @return int nombre de repas créés
 */
function generate_week(int $householdId, int $userId, DateTimeImmutable $monday, array $dayIndexes, string $slot, int $avoidWeeks, int $minVeg, bool $replace, ?bool $seasonal = null, ?array &$report = null): int
{
    $n = generate_weeks($householdId, $userId, $monday, 1, $dayIndexes, $slot, $avoidWeeks, $minVeg, $replace, $seasonal, 0, $r);
    $report = ['similar' => $r['similar']];
    return $n;
}

/** Créneaux déjà remplis sur la semaine affichée et la suivante, pour le formulaire du générateur : [moment => [[jours de la semaine 1], [jours de la semaine 2]]], 0 = lundi. */
function generator_filled_slots(int $householdId, DateTimeImmutable $monday): array
{
    $out = [];
    foreach (array_keys(SLOTS) as $k) {
        $out[$k] = [[], []];
    }
    $rows = db_all('SELECT meal_date, slot FROM meals WHERE household_id = ? AND meal_date BETWEEN ? AND ?', [$householdId, ymd($monday), ymd($monday->modify('+13 days'))]);
    foreach ($rows as $r) {
        $offset = (int) $monday->diff(parse_date($r['meal_date']))->format('%r%a');
        if ($offset >= 0 && $offset < 14 && isset($out[$r['slot']]) && !in_array($offset % 7, $out[$r['slot']][intdiv($offset, 7)], true)) {
            $out[$r['slot']][intdiv($offset, 7)][] = $offset % 7;
        }
    }
    return $out;
}
