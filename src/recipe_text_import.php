<?php
declare(strict_types=1);

/**
 * Import d'une recette collée en texte brut (copiée d'un site, d'un PDF, d'un message…).
 *
 * Le texte est découpé en : titre, nombre de portions, durées, ingrédients, étapes, notes. Le résultat a la même forme que
 * import_parse() (recipe_import.php) : import_to_form() fait ensuite la conversion vers le format Kitcho (quantités, unités,
 * rayons, catégorie), puis l'utilisateur vérifie dans le formulaire avant d'enregistrer.
 *
 * Reconnaît : intertitres « Ingrédients » / « Préparation » (avec ou sans « : », « ## », « ** »), « Pour 4 personnes »,
 * « Préparation : 20 min | Cuisson : 1 h 10 », puces et numéros. Sans intertitres, devine : lignes courtes à quantité = ingrédients,
 * phrases = étapes (signalé comme approximatif).
 */

const TEXT_IMPORT_MAX_CHARS = 30000;

/** Retire la mise en forme Markdown / les espaces insécables d'une ligne. */
function text_import_clean(string $line): string
{
    $line = str_replace(["\u{00A0}", "\u{202F}", "\t"], ' ', $line);
    $line = preg_replace('/^\s{0,3}#{1,6}\s*/u', '', $line);
    $line = str_replace(['**', '__'], '', $line);
    return trim((string) preg_replace('/\s+/u', ' ', $line));
}

/** Intertitre de section ? @return 'ing'|'steps'|'notes'|null */
function text_import_heading(string $line): ?string
{
    $t = trim($line, " :-–—*_#");
    if ($t === '' || mb_strlen($t) > 60) {
        return null;
    }
    if (preg_match('/^(?:les\s+)?ingr[ée]dients?\b/iu', $t)) {
        return 'ing';
    }
    if (preg_match('/^(?:la\s+|les\s+|notre\s+|ma\s+)?(?:pr[ée]paration|[ée]tapes?|instructions?|r[ée]alisation|mode op[ée]ratoire|m[ée]thode|d[ée]roulement|recette)\b/iu', $t)
        && !preg_match('/\d+\s*(?:h|heures?|min|minutes?|mn)\b/iu', $t)) {
        return 'steps';
    }
    if (preg_match('/^(?:astuces?|conseils?|notes?|remarques?|le conseil du chef|bon à savoir|variantes?)\b/iu', $t)) {
        return 'notes';
    }
    return null;
}

/** Portions écrites dans une ligne courte (« Pour 4 personnes », « Portions : 6 », « 8 parts ») ; sinon null. */
function text_import_servings(string $line): ?int
{
    $line = trim($line, " .:-–—*");
    if ($line === '' || mb_strlen($line) > 60) {
        return null;
    }
    $unit = '(?:personnes?|pers\.?|parts?|portions?|convives?|couverts?)';
    $n = '(\d{1,2})(?:\s*(?:à|-|–)\s*(\d{1,2}))?';
    if (preg_match("/^(?:pour|donne|ingr[ée]dients?\s+pour|nombre de (?:personnes|portions|parts)\s*:?|portions?\s*:|parts?\s*:|personnes?\s*:|rendement\s*:?)\s*$n\s*(?:$unit)?\s*(?:\(.*\))?$/iu", $line, $m)
        || preg_match("/^$n\s*$unit$/iu", $line, $m)) {
        $v = (int) ($m[2] ?? '' ? $m[2] : $m[1]);      // « 4 à 6 » : borne haute, comme pour les courses
        return $v >= 1 && $v <= 30 ? $v : null;
    }
    return null;
}

/**
 * Durées d'une ligne de métadonnées (« Préparation : 15 min | Cuisson : 1 h 10 »).
 * @return array{prep?: int, cook?: int, total?: int}|null null si la ligne n'en contient pas
 */
function text_import_times(string $line): ?array
{
    if (mb_strlen($line) > 120) {
        return null;
    }
    $dur = '((?:\d+\s*(?:h|heures?)\s*\d*\s*(?:min|minutes?|mn)?|\d+\s*(?:min|minutes?|mn)))';
    if (!preg_match_all("/(pr[ée]paration|cuisson|repos|total|dur[ée]e)[^\d\n|·•]{0,25}?$dur/iu", $line, $all, PREG_SET_ORDER)) {
        return null;
    }
    $starts = preg_match('/^(?:temps\b|pr[ée]paration|cuisson|repos|total|dur[ée]e)/iu', $line);
    if (!$starts && count($all) < 2) {
        return null;
    }
    $out = [];
    foreach ($all as $m) {
        $min = import_minutes($m[2]);
        if ($min === null) {
            continue;
        }
        $key = match (norm_key($m[1])) {
            'preparation' => 'prep', 'cuisson' => 'cook', 'total', 'duree' => 'total', default => null,    // « repos » : ignoré
        };
        if ($key !== null) {
            $out[$key] = $min;
        }
    }
    return $out;
}

/** Sans intertitres : cette ligne ressemble-t-elle à un ingrédient (court, quantité ou liste) plutôt qu'à une phrase de recette ? */
function text_import_looks_like_ingredient(string $line): bool
{
    $l = trim($line);
    if ($l === '' || mb_strlen($l) > 90 || preg_match('/[.!]$/u', $l)) {
        return false;
    }
    if (preg_match('/^(?:étape\s*)?\d{1,2}\s*[.):]\s+\p{L}{3,}.{25,}$/iu', $l)) {
        return false;                                        // « 1. Préchauffez le four… » : étape numérotée
    }
    if (preg_match('/^[-*•·–]\s*\S/u', $l) || preg_match('/^(?:\d|[½¼¾⅓⅔]|un\b|une\b|quelques\b|un peu\b|une pincée|du\b|de la\b|des\b)/iu', $l)) {
        return true;
    }
    return count(preg_split('/\s+/u', $l)) <= 4;
}

/** Texte collé → même forme que import_parse(), plus 'guessed' (sections devinées faute d'intertitres). */
function text_import_parse(string $text): array
{
    $text = mb_substr(str_replace(["\r\n", "\r"], "\n", $text), 0, TEXT_IMPORT_MAX_CHARS);
    $r = ['source' => 'texte collé', 'name' => '', 'description' => '', 'ingredients' => [], 'steps' => [], 'servings' => null,
          'prep' => null, 'cook' => null, 'total' => null, 'category' => '', 'keywords' => [], 'approximate' => false, 'guessed' => false];

    $mode = 'pre';
    $pre = $ings = $stepsBuf = $notes = [];
    $sawIng = $sawSteps = false;
    foreach (explode("\n", $text) as $raw) {
        $line = text_import_clean($raw);
        if ($line === '') {
            if ($mode === 'steps') {
                $stepsBuf[] = '';                           // une ligne vide sépare deux étapes
            }
            continue;
        }
        if (($t = text_import_times($line)) !== null) {
            $r['prep'] ??= $t['prep'] ?? null;
            $r['cook'] ??= $t['cook'] ?? null;
            $r['total'] ??= $t['total'] ?? null;
            continue;
        }
        if (preg_match('/^(?:difficult[ée]|co[uû]t|budget|niveau)\s*:/iu', $line)) {
            continue;                                       // métadonnées de site sans intérêt pour Kitcho
        }
        if (preg_match('/^(?:astuces?|conseils?|notes?|remarques?)\s*:\s*(\S.*)$/iu', $line, $nm)) {   // « Astuce : … » sur une seule ligne
            $mode = 'notes';
            $notes[] = $nm[1];
            continue;
        }
        if (($h = text_import_heading($line)) !== null) {
            $mode = $h;
            $sawIng = $sawIng || $h === 'ing';
            $sawSteps = $sawSteps || $h === 'steps';
            if ($h === 'ing') {                             // « Ingrédients pour 4 personnes : », « Ingrédients (4 pers.) »
                $r['servings'] ??= text_import_servings(trim((string) preg_replace('/^(?:les\s+)?ingr[ée]dients?/iu', '', $line), " :-–()"));
            }
            continue;
        }
        if (($s = text_import_servings($line)) !== null) {
            $r['servings'] ??= $s;
            continue;
        }
        switch ($mode) {
            case 'ing':
                // Sans intertitre « Préparation », la première vraie phrase après des ingrédients ouvre les étapes.
                if (!$sawSteps && count($ings) >= 2 && !text_import_looks_like_ingredient($line)) {
                    $mode = 'steps';
                    $r['guessed'] = true;
                    $stepsBuf[] = $line;
                } else {
                    $ings[] = $line;
                }
                break;
            case 'steps':
                // Un numéro (« 2. », « Étape 3 ») ou une puce ouvre une nouvelle étape, même sans ligne vide avant.
                if ($stepsBuf && end($stepsBuf) !== '' && preg_match('/^(?:(?:étape\s*)?\d{1,2}\s*[.):]\s*\S|étape\s*\d|[-*•–]\s+\S)/iu', $line)) {
                    $stepsBuf[] = '';
                }
                $stepsBuf[] = $line;
                break;
            case 'notes':
                $notes[] = $line;
                break;
            default:
                $pre[] = $line;
        }
    }

    // Titre : première ligne d'avant les sections, si ce n'est pas un ingrédient.
    if ($pre && !preg_match('/^(?:[-*•·–]\s|\d|[½¼¾⅓⅔])/u', $pre[0]) && mb_strlen($pre[0]) <= 120 && !preg_match('/[.!]$/u', $pre[0])) {
        $r['name'] = rtrim(array_shift($pre), ' :');
    }
    // Sans intertitres du tout : on devine ce qui est ingrédient et ce qui est étape.
    if (!$sawIng && !$sawSteps) {
        $r['guessed'] = true;
        foreach ($pre as $line) {
            if (!$stepsBuf && text_import_looks_like_ingredient($line)) {
                $ings[] = $line;
            } else {
                $stepsBuf[] = $line;
            }
        }
    } elseif ($pre) {
        $notes = array_merge($pre, $notes);                 // texte d'introduction (« Un classique de… ») : description
    }

    $r['ingredients'] = array_values(array_filter($ings, function ($l) {
        $l = trim($l, " \t-–•*");
        return $l !== '' && !(mb_strlen($l) <= 40 && preg_match('/^pour\s+(?:la|le|les|l\'|l’|une?)\b/iu', $l) && !preg_match('/\d/', $l));   // « Pour la pâte » = intertitre
    }));
    $r['steps'] = parse_steps(implode("\n", $stepsBuf));
    $r['description'] = mb_substr(implode(' ', $notes), 0, 1000);
    return $r;
}
