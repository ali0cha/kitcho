<?php
declare(strict_types=1);

function week_url(DateTimeImmutable|string $date): string
{
    $d = is_string($date) ? (parse_date($date) ?? today()) : $date;
    return url('/week', ['d' => ymd(monday_of($d))]);
}

function redirect_week(DateTimeImmutable|string $date): never
{
    header('Location: ' . week_url($date));
    exit;
}

function load_meal(int $id, int $householdId): array
{
    $m = db_one('SELECT * FROM meals WHERE id = ? AND household_id = ?', [$id, $householdId]);
    if (!$m) {
        abort(404, 'Repas introuvable.');
    }
    return $m;
}

// ---------------------------------------------------------------- vues

function planning_week(): void
{
    $hh = require_household();
    $hid = (int) $hh['id'];
    $monday = requested_week();
    $days = week_days($monday);

    $rows = db_all(
        'SELECT m.*, r.name AS recipe_name, r.category, r.url AS recipe_url,
                (SELECT COUNT(*) FROM recipe_ingredients i WHERE i.recipe_id = m.recipe_id) AS ingredient_count
           FROM meals m LEFT JOIN recipes r ON r.id = m.recipe_id
          WHERE m.household_id = ? AND m.meal_date BETWEEN ? AND ?
          ORDER BY m.meal_date, m.slot = "dinner", m.id',
        [$hid, ymd($monday), ymd($days[6])]
    );
    $byDate = [];
    foreach ($rows as $m) {
        $byDate[$m['meal_date']][] = $m;
    }
    $share = db_one('SELECT * FROM share_links WHERE household_id = ? AND week_start = ? ORDER BY id DESC LIMIT 1', [$hid, ymd($monday)]);

    // Juste après un déplacement : ?sw=a,b fait ressortir brièvement les deux jours.
    $swapped = [];
    foreach (explode(',', input_str('sw')) as $x) {
        if ($dx = parse_date($x)) {
            $swapped[] = ymd($dx);
        }
    }

    // Idée anti-gaspi : une recette qui réutilise les restes d'au moins 2 repas de la semaine (cartes écartées : en session).
    $idea = count($rows) >= 2
        ? leftover_idea($hid, $monday, (int) $hh['default_servings'], array_map('intval', $_SESSION['leftover_skip'][ymd($monday)] ?? []))
        : null;

    render('planning/week', [
        'idea'     => $idea,
        'swapped'  => $swapped,
        'onboarding' => onboarding_card($hh, current_user()),
        'title'    => 'Semaine du ' . $monday->format('j') . ' ' . month_name($monday),
        'hh'       => $hh,
        'monday'   => $monday,
        'days'     => $days,
        'byDate'   => $byDate,
        'meals'    => count($rows),
        'recipes'  => db_all('SELECT id, name, category FROM recipes WHERE household_id = ? ORDER BY name', [$hid]),
        'genOwn'   => (int) db_val('SELECT COUNT(*) FROM recipes WHERE household_id = ? AND auto_ok = 1', [$hid]),
        'genCommunity' => count(community_eligible_recipes($hid)),
        'genFilled' => generator_filled_slots($hid, $monday),
        'share'    => $share ? $share + ['link' => abs_url('/s/' . $share['token'])] : null,
    ]);
}

function planning_calendar(): void
{
    $hh = require_household();
    $hid = (int) $hh['id'];
    $month = input_str('m');
    $first = parse_date($month . '-01') ?? today()->modify('first day of this month');
    $gridStart = monday_of($first);
    $lastDay = $first->modify('last day of this month');
    $gridEnd = monday_of($lastDay)->modify('+6 days');

    $rows = db_all(
        'SELECT m.meal_date, m.slot, COALESCE(r.name, m.label) AS name
           FROM meals m LEFT JOIN recipes r ON r.id = m.recipe_id
          WHERE m.household_id = ? AND m.meal_date BETWEEN ? AND ?
          ORDER BY m.meal_date, m.slot = "dinner", m.id',
        [$hid, ymd($gridStart), ymd($gridEnd)]
    );
    $byDate = [];
    foreach ($rows as $m) {
        $byDate[$m['meal_date']][] = $m;
    }
    $f = db_one('SELECT token FROM calendar_feeds WHERE household_id = ?', [$hid]);
    $feedUrl = $f ? abs_url('/cal/' . $f['token'] . '.ics') : null;
    render('planning/calendar', [
        'feed' => $feedUrl ? ['link' => $feedUrl, 'webcal' => preg_replace('#^https?://#', 'webcal://', $feedUrl)] : null,
        'title' => ucfirst(month_name($first)) . ' ' . $first->format('Y'),
        'first' => $first, 'gridStart' => $gridStart, 'gridEnd' => $gridEnd, 'byDate' => $byDate,
        'prev' => $first->modify('-1 month')->format('Y-m'), 'next' => $first->modify('+1 month')->format('Y-m'),
    ]);
}

// ---------------------------------------------------------------- repas

function meals_add(): void
{
    $hh = require_household();
    require_post();
    $date = parse_date(input_str('date'));
    if (!$date) {
        abort(404, 'Date invalide.');
    }
    $slot = isset(SLOTS[input_str('slot')]) ? input_str('slot') : 'dinner';
    $recipeId = input_int('recipe_id', 0);
    $label = mb_substr(input_str('label'), 0, 200);
    $servings = input_int('servings');
    $servings = $servings !== null && $servings >= 1 && $servings <= 30 ? $servings : null;

    if ($recipeId) {
        load_recipe($recipeId, (int) $hh['id']);
        $label = '';
    } elseif ($label === '') {
        flash('error', 'Saisissez le nom du repas.');
        redirect_week($date);
    } else {
        // Champ texte unique : on retrouve la recette si elle existe, sinon on la crée (sauf plat similaire déjà connu).
        $all = db_all('SELECT id, name FROM recipes WHERE household_id = ?', [$hh['id']]);
        $similar = find_similar_recipe($all, $label);
        if ($similar && $similar['strength'] === 'exact') {
            $recipeId = (int) $similar['recipe']['id'];
            if (norm_key($similar['recipe']['name']) !== norm_key($label)) {
                flash('info', '« ' . $label . ' » rapproché de la recette existante « ' . $similar['recipe']['name'] . ' ».');
            }
            $label = '';
        } elseif (is_non_dish($label)) {
            // Sortie, restes, restaurant… : repas libre, jamais ajouté aux recettes.
        } elseif ($similar) {
            flash('info', '« ' . $label . ' » ajouté comme repas libre : une recette proche existe déjà (« ' . $similar['recipe']['name']
                . ' »), aucune nouvelle recette n\'a été créée. Tapez son nom pour l\'utiliser à la place.');
        } else {
            $recipeId = db_insert('recipes', [
                'household_id' => $hh['id'], 'name' => mb_ucfirst($label), 'category' => guess_category($label),
                'servings' => $hh['default_servings'], 'created_by' => current_user()['id'],
            ]);
            flash('success', '« ' . mb_ucfirst($label) . ' » ajouté aux recettes. Ouvrez-le pour saisir ses ingrédients et l\'inclure dans la liste de courses.');
            $label = '';
        }
    }
    db_insert('meals', [
        'household_id' => $hh['id'], 'meal_date' => ymd($date), 'slot' => $slot,
        'recipe_id' => $recipeId ?: null, 'label' => $label !== '' ? $label : null,
        'servings' => $servings, 'created_by' => current_user()['id'],
    ]);
    redirect_week($date);
}

/**
 * Libère le créneau (jour + déjeuner/dîner) en poussant d'un jour la suite ininterrompue de repas du même moment :
 * si le mardi, le mercredi et le jeudi ont déjà un dîner, ils passent à mercredi, jeudi et vendredi ;
 * la chaîne s'arrête au premier jour sans repas de ce moment. $keepId (le repas déplacé) n'est jamais décalé.
 *
 * @return int nombre de repas décalés
 */
function shift_meal_run(int $householdId, string $date, string $slot, int $keepId): int
{
    $run = [];
    $day = parse_date($date);
    while (count($run) < 366) {
        $busy = (int) db_val(
            'SELECT COUNT(*) FROM meals WHERE household_id = ? AND meal_date = ? AND slot = ? AND id <> ?',
            [$householdId, ymd($day), $slot, $keepId]
        );
        if ($busy === 0) {
            break;
        }
        $run[] = ymd($day);
        $day = $day->modify('+1 day');
    }
    $moved = 0;
    foreach (array_reverse($run) as $d) {          // du bout de la chaîne vers le début : jamais de collision
        $st = db_run(
            'UPDATE meals SET meal_date = DATE_ADD(meal_date, INTERVAL 1 DAY) WHERE household_id = ? AND meal_date = ? AND slot = ? AND id <> ?',
            [$householdId, $d, $slot, $keepId]
        );
        $moved += $st->rowCount();
    }
    return $moved;
}

function meals_update(int $id): void
{
    $hh = require_household();
    require_post();
    $m = load_meal($id, (int) $hh['id']);
    $date = parse_date(input_str('date')) ?? parse_date($m['meal_date']);
    if (input_str('postpone') === '1') {            // « Reporter au lendemain » : le jour suivant celui du repas
        $date = parse_date($m['meal_date'])->modify('+1 day');
    }
    $slot = isset(SLOTS[input_str('slot')]) ? input_str('slot') : $m['slot'];
    $servings = input_int('servings');
    $servings = $servings !== null && $servings >= 1 && $servings <= 30 ? $servings : null;
    $notes = mb_substr(input_str('notes'), 0, 500);

    $moved = ymd($date) !== $m['meal_date'] || $slot !== $m['slot'];
    $shifted = 0;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($moved) {
            $shifted = shift_meal_run((int) $hh['id'], ymd($date), $slot, (int) $m['id']);
        }
        db_run(
            'UPDATE meals SET meal_date = ?, slot = ?, servings = ?, notes = ? WHERE id = ?',
            [ymd($date), $slot, $servings, $notes !== '' ? $notes : null, $m['id']]
        );
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    if ($moved) {
        flash('success', 'Repas déplacé au ' . mb_strtolower(fmt_day($date)) . '.'
            . ($shifted ? " $shifted " . plural($shifted, 'autre repas', 'autres repas') . ' du même moment ' . plural($shifted, 'a été décalé', 'ont été décalés') . " d'un jour." : ''));
    }
    redirect_week($date);
}

function meals_delete(int $id): void
{
    $hh = require_household();
    require_post();
    $m = load_meal($id, (int) $hh['id']);
    db_run('DELETE FROM meals WHERE id = ?', [$m['id']]);
    redirect_week($m['meal_date']);
}

/** Remplace la recette d'un repas par une autre suggestion. */
function meals_reroll(int $id): void
{
    $hh = require_household();
    require_post();
    $m = load_meal($id, (int) $hh['id']);
    $monday = monday_of(parse_date($m['meal_date']));
    $inWeek = array_map('intval', array_column(db_all(
        'SELECT recipe_id FROM meals WHERE household_id = ? AND recipe_id IS NOT NULL AND meal_date BETWEEN ? AND ?',
        [$hh['id'], ymd($monday), ymd($monday->modify('+6 days'))]
    ), 'recipe_id'));
    $pick = pick_recipes((int) $hh['id'], $monday, 1, 3, 0, $inWeek);
    if (!$pick) {
        flash('error', 'Aucune autre recette disponible pour la génération.');
    } else {
        db_run('UPDATE meals SET recipe_id = ?, label = NULL WHERE id = ?', [$pick[0]['id'], $m['id']]);
    }
    redirect_week($m['meal_date']);
}

/** Intervertit tous les repas de deux jours (un jour vide « reçoit » simplement les repas de l'autre). */
/**
 * Glisser-déposer d'un jour sur un autre : échange les repas des moments choisis (midi, soir ou les deux) entre les deux jours.
 * Un moment vide d'un côté devient un simple déplacement. Chaque repas garde son moment (un dîner reste un dîner).
 */
function days_swap(): void
{
    $hh = require_household();
    require_post();
    $a = parse_date(input_str('a'));
    $b = parse_date(input_str('b'));
    $back = parse_date(input_str('d')) ?? $a ?? today();
    $choice = input_str('slots');
    $slots = isset(SLOTS[$choice]) ? [$choice] : array_keys(SLOTS);     // 'both' ou rien : toute la journée
    if (!$a || !$b || ymd($a) === ymd($b)) {
        flash('error', 'Choisissez deux jours différents.');
        redirect_week($back);
    }
    $st = db_run(
        'UPDATE meals SET meal_date = IF(meal_date = ?, ?, ?) WHERE household_id = ? AND meal_date IN (?, ?) AND slot IN (' . in_clause($slots) . ')',
        array_merge([ymd($a), ymd($b), ymd($a), $hh['id'], ymd($a), ymd($b)], $slots)
    );
    $n = $st->rowCount();
    $what = count($slots) > 1 ? 'Repas' : (SLOTS[$slots[0]] . 's');
    $names = mb_strtolower(fmt_day($a)) . ' et ' . mb_strtolower(fmt_day($b));
    if ($n) {
        flash('success', "$what du $names échangés.");
    } else {
        flash('info', "Rien à déplacer : aucun repas à ce moment-là le $names.");
    }
    header('Location: ' . url('/week', ['d' => ymd(monday_of($back)), 'sw' => ymd($a) . ',' . ymd($b)]) . '#d-' . ymd($b));
    exit;
}

// ---------------------------------------------------------------- semaine entière

function week_generate(): void
{
    $hh = require_household();
    require_post();
    $monday = monday_of(parse_date(input_str('d')) ?? today());
    $days = array_map('intval', (array) ($_POST['days'] ?? []));
    $slot = isset(SLOTS[input_str('slot')]) ? input_str('slot') : 'dinner';
    $avoid = max(0, min(12, (int) input_int('avoid_weeks', 3)));
    $minVeg = max(0, min(7, (int) input_int('min_veg', 0)));
    $weeks = max(1, min(2, (int) input_int('weeks', 1)));
    $useCommunity = input_str('community') === '1';
    $communityMax = $useCommunity ? max(1, min(6, (int) input_int('community_max', 2))) : 0;
    $people = input_int('people');
    $people = $people !== null && $people >= 1 && $people <= 30 ? $people : null;
    if ($people === (int) $hh['default_servings']) {
        $people = null; // on suit le nombre de personnes du foyer, même s'il change plus tard
    }
    if (!$days) {
        flash('error', 'Cochez au moins un jour à remplir.');
        redirect_week($monday);
    }
    $replace = input_str('replace') === '1';
    $check = generation_check((int) $hh['id'], $monday, $weeks, $days, $slot, $replace, $communityMax);
    if ($check['needed'] > 0 && !$check['ok']) {
        flash('error', 'Pas assez de recettes pour ' . $check['needed'] . ' ' . plural($check['needed'], 'repas', 'repas') . ' : il en faut au moins ' . $check['needed'] . ' et vous en avez ' . $check['usable']
            . '. Retirez des jours, ajoutez des recettes' . ($useCommunity ? '' : ' ou incluez celles de la communauté') . '.');
        redirect_week($monday);
    }
    $n = generate_weeks((int) $hh['id'], (int) current_user()['id'], $monday, $weeks, $days, $slot, $avoid, $minVeg, $replace, input_str('seasonal') === '1', $communityMax, $report, $people);
    $scope = $weeks > 1 ? ' sur ' . $weeks . ' semaines' : '';
    flash($n ? 'success' : 'info', $n ? "$n " . plural($n, 'repas généré', 'repas générés') . $scope . '.' : 'Rien à générer : les créneaux choisis sont déjà remplis.');
    if ($n && $weeks > 1 && ($report['weeks'][1] ?? 0) > 0) {
        flash('info', 'La semaine suivante est planifiée aussi : utilisez la flèche → en haut de la page.');
    }
    if (!empty($report['copied'])) {
        $names = array_map(fn($x) => '« ' . $x . ' »', $report['copied']);
        $one = count($names) === 1;
        flash('info', ($one ? 'Recette de la communauté ajoutée' : 'Recettes de la communauté ajoutées') . ' à vos recettes : ' . implode(', ', $names) . '. Vous pouvez ' . ($one ? 'la modifier ou la supprimer' : 'les modifier ou les supprimer') . ' depuis la page Recettes.');
    }
    if ($n && !empty($report['similar'])) {
        flash('info', 'Votre choix de recettes est trop limité pour tout varier : ' . $report['similar'] . ' ' . plural((int) $report['similar'], 'repas ressemble', 'repas se ressemblent') . ' à un autre (même plat de base ou mêmes ingrédients). Ajoutez des recettes différentes pour plus de variété.');
    }
    redirect_week($monday);
}

function week_copy(): void
{
    $hh = require_household();
    require_post();
    $monday = monday_of(parse_date(input_str('d')) ?? today());
    $prev = $monday->modify('-7 days');
    $src = db_all('SELECT * FROM meals WHERE household_id = ? AND meal_date BETWEEN ? AND ?', [$hh['id'], ymd($prev), ymd($prev->modify('+6 days'))]);
    $n = 0;
    foreach ($src as $m) {
        $date = ymd(parse_date($m['meal_date'])->modify('+7 days'));
        $dup = db_val(
            'SELECT COUNT(*) FROM meals WHERE household_id = ? AND meal_date = ? AND slot = ? AND recipe_id <=> ? AND label <=> ?',
            [$hh['id'], $date, $m['slot'], $m['recipe_id'], $m['label']]
        );
        if ($dup) {
            continue;
        }
        db_insert('meals', [
            'household_id' => $hh['id'], 'meal_date' => $date, 'slot' => $m['slot'], 'recipe_id' => $m['recipe_id'],
            'label' => $m['label'], 'servings' => $m['servings'], 'notes' => $m['notes'], 'created_by' => current_user()['id'],
        ]);
        $n++;
    }
    flash($n ? 'success' : 'info', $n ? "$n " . plural($n, 'repas copié', 'repas copiés') . ' depuis la semaine précédente.' : 'Rien à copier depuis la semaine précédente.');
    redirect_week($monday);
}

function week_clear(): void
{
    $hh = require_household();
    require_post();
    $monday = monday_of(parse_date(input_str('d')) ?? today());
    db_run('DELETE FROM meals WHERE household_id = ? AND meal_date BETWEEN ? AND ?', [$hh['id'], ymd($monday), ymd($monday->modify('+6 days'))]);
    db_run('DELETE FROM shopping_checks WHERE household_id = ? AND week_start = ?', [$hh['id'], ymd($monday)]);
    flash('success', 'Semaine vidée.');
    redirect_week($monday);
}

// ---------------------------------------------------------------- abonnement au calendrier (flux ICS)

/** Flux ICS public, protégé par un jeton secret dans l'adresse (les applications de calendrier ne peuvent pas se connecter). */
function calendar_feed_ics(string $token): void
{
    $hh = db_one('SELECT h.* FROM calendar_feeds f JOIN households h ON h.id = f.household_id WHERE f.token = ?', [$token]);
    if (!$hh) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Lien d'abonnement inconnu ou désactivé.\n";
        exit;
    }
    $body = build_calendar_feed($hh);
    $etag = '"' . sha1($body) . '"';
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: inline; filename="kitcho.ics"');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('ETag: ' . $etag);
    header('X-Robots-Tag: noindex, nofollow');
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        exit;
    }
    echo $body;
    exit;
}

function feed_back(): never
{
    $m = input_str('m');
    $query = ['abo' => 1];
    if (parse_date($m . '-01')) {
        $query['m'] = $m;
    }
    header('Location: ' . url('/calendar', $query) . '#abonnement');
    exit;
}

/** Crée le lien d'abonnement du foyer, ou en génère un nouveau (l'ancien cesse de fonctionner). */
function calendar_feed_create(): void
{
    $hh = require_household();
    require_post();
    db_run(
        'INSERT INTO calendar_feeds (household_id, token, created_by) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE token = VALUES(token), created_by = VALUES(created_by), created_at = NOW()',
        [$hh['id'], new_token(), current_user()['id']]
    );
    flash('success', "Lien d'abonnement prêt. Si vous en aviez déjà un, l'ancien ne fonctionne plus : réabonnez vos calendriers avec le nouveau.");
    feed_back();
}

function calendar_feed_revoke(): void
{
    $hh = require_household();
    require_post();
    db_run('DELETE FROM calendar_feeds WHERE household_id = ?', [$hh['id']]);
    flash('success', "Abonnement désactivé : les calendriers déjà abonnés ne recevront plus de mises à jour.");
    feed_back();
}

/** Ajoute au planning la recette proposée par l'idée anti-gaspi. */
function leftover_idea_add(): void
{
    $hh = require_household();
    require_post();
    $monday = monday_of(parse_date(input_str('d')) ?? today());
    $date = parse_date(input_str('date'));
    if (!$date || ymd(monday_of($date)) !== ymd($monday)) {
        flash('error', 'Choisissez un jour de cette semaine.');
        redirect_week($monday);
    }
    $recipe = load_recipe(input_int('recipe_id', 0) ?? 0, (int) $hh['id']);
    $slot = isset(SLOTS[input_str('slot')]) ? input_str('slot') : 'dinner';
    db_insert('meals', [
        'household_id' => $hh['id'], 'meal_date' => ymd($date), 'slot' => $slot,
        'recipe_id' => $recipe['id'], 'created_by' => current_user()['id'],
    ]);
    flash('success', '« ' . $recipe['name'] . ' » ajouté ' . mb_strtolower(fmt_day($date)) . '.');
    redirect_week($monday);
}

/** Écarte la recette proposée : la suivante prend sa place (ou la carte disparaît). Mémorisé pour la session, par semaine. */
function leftover_idea_skip(): void
{
    require_household();
    require_post();
    $monday = monday_of(parse_date(input_str('d')) ?? today());
    $id = input_int('recipe_id', 0);
    if ($id) {
        $_SESSION['leftover_skip'][ymd($monday)][] = $id;
    }
    redirect_week($monday);
}
