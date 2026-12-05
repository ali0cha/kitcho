<?php
declare(strict_types=1);

/**
 * Sauvegarde complète d'un foyer (recettes, menus planifiés, courses, réglages) en un fichier JSON,
 * pour changer de serveur ou garder une copie. Les comptes et mots de passe n'en font pas partie :
 * on crée son compte sur la nouvelle installation, puis on importe ; les autres membres rejoignent par invitation.
 */

const BACKUP_MAX_BYTES = 16 * 1024 * 1024;
const BACKUP_SLOTS = ['lunch', 'dinner'];

/** Télécharge la sauvegarde du foyer courant. */
function backup_export(): void
{
    $hh = require_household();
    $hid = (int) $hh['id'];

    $meals = [];
    foreach (db_all(
        'SELECT m.meal_date, m.slot, m.label, m.servings, m.notes, r.name AS recipe
           FROM meals m LEFT JOIN recipes r ON r.id = m.recipe_id
          WHERE m.household_id = ? ORDER BY m.meal_date, m.slot, m.id',
        [$hid]
    ) as $m) {
        $meals[] = [
            'date' => $m['meal_date'], 'slot' => $m['slot'], 'recipe' => $m['recipe'], 'label' => $m['label'],
            'servings' => $m['servings'] !== null ? (int) $m['servings'] : null, 'notes' => $m['notes'],
        ];
    }
    $extras = [];
    foreach (db_all('SELECT week_start, name, quantity, aisle, checked FROM shopping_extras WHERE household_id = ? ORDER BY week_start, id', [$hid]) as $x) {
        $extras[] = ['week' => $x['week_start'], 'name' => $x['name'], 'quantity' => $x['quantity'], 'aisle' => $x['aisle'], 'checked' => (bool) $x['checked']];
    }
    $checks = [];
    foreach (db_all('SELECT week_start, item_key FROM shopping_checks WHERE household_id = ? ORDER BY week_start, item_key', [$hid]) as $c) {
        $checks[] = ['week' => $c['week_start'], 'key' => $c['item_key']];
    }

    download_json('kitcho-foyer-' . date('Y-m-d') . '.json', [
        'app'             => 'kitcho',
        'version'         => 2,
        'type'            => 'household',
        'exported_at'     => date('c'),
        'household'       => [
            'name' => $hh['name'], 'default_servings' => (int) $hh['default_servings'],
            'seasonal_pref' => (bool) ($hh['seasonal_pref'] ?? true),
        ],
        'recipes'         => recipes_export_list($hid),
        'meals'           => $meals,
        'shopping_extras' => $extras,
        'shopping_checks' => $checks,
    ]);
}

/**
 * Importe une sauvegarde dans le foyer courant (administrateurs). Tout est fusionné sans doublon et rien d'existant
 * n'est modifié : on peut relancer l'import sans risque. Le tout est fait en une seule transaction.
 */
function backup_import(): void
{
    $hh = require_owner();
    require_post();
    $hid = (int) $hh['id'];

    $f = $_FILES['file'] ?? null;
    $err = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!$f || $err !== UPLOAD_ERR_OK || $f['size'] > BACKUP_MAX_BYTES) {
        flash('error', in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'Fichier trop gros pour la configuration du serveur (upload_max_filesize / post_max_size de PHP).'
            : 'Choisissez un fichier de sauvegarde JSON (16 Mo maximum).');
        redirect('/household');
    }
    $data = json_decode((string) file_get_contents($f['tmp_name']), true);
    $recipes = is_array($data) ? ($data['recipes'] ?? []) : null;
    if (!is_array($data) || ($data['app'] ?? '') !== 'kitcho' || !is_array($recipes) || !array_is_list($recipes) || count($recipes) > 5000) {
        flash('error', 'Fichier non reconnu : utilisez une sauvegarde produite par Kitcho (bouton « Exporter les données du foyer »).');
        redirect('/household');
    }
    $lists = [];
    foreach (['meals' => 200000, 'shopping_extras' => 50000, 'shopping_checks' => 500000] as $key => $max) {
        $v = $data[$key] ?? [];
        if (!is_array($v) || !array_is_list($v) || count($v) > $max) {
            flash('error', "Fichier non reconnu : la section « $key » est invalide.");
            redirect('/household');
        }
        $lists[$key] = $v;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $r = import_recipe_list($hh, $recipes);
        $ids = $r['ids'];
        $me = (int) current_user()['id'];

        // Repas planifiés : une même date + moment + recette (ou libellé) n'est créée qu'une fois.
        $have = [];
        foreach (db_all('SELECT meal_date, slot, recipe_id, label FROM meals WHERE household_id = ?', [$hid]) as $m) {
            $have[$m['meal_date'] . '|' . $m['slot'] . '|' . (int) $m['recipe_id'] . '|' . norm_key((string) $m['label'])] = true;
        }
        $mealsAdded = $mealsSkipped = 0;
        foreach ($lists['meals'] as $m) {
            $date = is_array($m) && is_string($m['date'] ?? null) ? parse_date($m['date']) : null;
            if (!$date || !in_array($m['slot'] ?? null, BACKUP_SLOTS, true)) {
                continue;
            }
            $rname = is_string($m['recipe'] ?? null) ? trim($m['recipe']) : '';
            $rid = $rname !== '' ? ($ids[norm_key($rname)] ?? null) : null;
            $label = is_string($m['label'] ?? null) && trim($m['label']) !== '' ? mb_substr(trim($m['label']), 0, 200) : null;
            if ($rid === null && $label === null) {
                if ($rname === '') {
                    continue;
                }
                $label = mb_substr($rname, 0, 200);       // recette introuvable : on garde au moins son nom
            }
            $k = $date->format('Y-m-d') . '|' . $m['slot'] . '|' . (int) $rid . '|' . norm_key((string) $label);
            if (isset($have[$k])) {
                $mealsSkipped++;
                continue;
            }
            $have[$k] = true;
            $servings = isset($m['servings']) && is_int($m['servings']) ? max(1, min(30, $m['servings'])) : null;
            db_insert('meals', [
                'household_id' => $hid, 'meal_date' => $date->format('Y-m-d'), 'slot' => $m['slot'], 'recipe_id' => $rid,
                'label' => $label, 'servings' => $servings,
                'notes' => is_string($m['notes'] ?? null) && trim($m['notes']) !== '' ? mb_substr($m['notes'], 0, 500) : null,
                'created_by' => $me,
            ]);
            $mealsAdded++;
        }

        // Articles ajoutés à la main sur la liste de courses.
        $haveExtra = [];
        foreach (db_all('SELECT week_start, name FROM shopping_extras WHERE household_id = ?', [$hid]) as $x) {
            $haveExtra[$x['week_start'] . '|' . norm_key($x['name'])] = true;
        }
        $extrasAdded = 0;
        foreach ($lists['shopping_extras'] as $x) {
            $week = is_array($x) && is_string($x['week'] ?? null) ? parse_date($x['week']) : null;
            $name = is_array($x) && is_string($x['name'] ?? null) ? mb_substr(trim($x['name']), 0, 150) : '';
            if (!$week || $name === '') {
                continue;
            }
            $k = $week->format('Y-m-d') . '|' . norm_key($name);
            if (isset($haveExtra[$k])) {
                continue;
            }
            $haveExtra[$k] = true;
            $qty = is_string($x['quantity'] ?? null) && trim($x['quantity']) !== '' ? mb_substr(trim($x['quantity']), 0, 50) : null;
            db_insert('shopping_extras', [
                'household_id' => $hid, 'week_start' => $week->format('Y-m-d'), 'name' => $name, 'quantity' => $qty,
                'aisle' => in_array($x['aisle'] ?? null, AISLES, true) ? $x['aisle'] : guess_aisle($name),
                'checked' => !empty($x['checked']) ? 1 : 0,
            ]);
            $extrasAdded++;
        }

        // Articles cochés (clé = empreinte nom|unité, identique d'une installation à l'autre).
        foreach ($lists['shopping_checks'] as $c) {
            $week = is_array($c) && is_string($c['week'] ?? null) ? parse_date($c['week']) : null;
            if ($week && is_string($c['key'] ?? null) && preg_match('/^[0-9a-f]{40}$/', $c['key'])) {
                db_run('INSERT IGNORE INTO shopping_checks (household_id, week_start, item_key) VALUES (?, ?, ?)', [$hid, $week->format('Y-m-d'), $c['key']]);
            }
        }

        // Réglages du foyer (portions par défaut, préférence de saison), si demandé.
        $settings = false;
        $hs = $data['household'] ?? null;
        if (input_str('settings') === '1' && is_array($hs)) {
            $servings = $hs['default_servings'] ?? null;
            if (is_int($servings) && $servings >= 1 && $servings <= 30) {
                db_run('UPDATE households SET default_servings = ?, seasonal_pref = ? WHERE id = ?', [$servings, !empty($hs['seasonal_pref']) ? 1 : 0, $hid]);
                $settings = true;
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    flash('success', 'Import terminé : '
        . "{$r['added']} " . plural($r['added'], 'recette ajoutée', 'recettes ajoutées')
        . ($r['completed'] ? " ({$r['completed']} complétée" . ($r['completed'] > 1 ? 's' : '') . ')' : '')
        . ", $mealsAdded " . plural($mealsAdded, 'repas planifié', 'repas planifiés')
        . ", $extrasAdded " . plural($extrasAdded, 'article de courses ajouté', 'articles de courses ajoutés')
        . ($settings ? ', réglages du foyer repris' : '')
        . (($r['skipped'] + $mealsSkipped) ? '. Déjà présents et laissés tels quels : '
            . "{$r['skipped']} " . plural($r['skipped'], 'recette', 'recettes') . ", $mealsSkipped " . plural($mealsSkipped, 'repas', 'repas') : '')
        . '.');
    redirect('/household');
}
