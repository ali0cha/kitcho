<?php
declare(strict_types=1);

/**
 * Connexion facultative par un compte unique (OpenID Connect). Sans le réglage « compte » dans la
 * configuration, rien ne change. Un utilisateur rattaché (users.account_sub) se connecte par le compte unique :
 * son mot de passe Kitcho est rendu inutilisable. Le rapprochement ne se fait jamais sur l'adresse e-mail.
 */

/** Refus dont le message peut être montré à la personne. */
final class CompteRefus extends RuntimeException {}

function compte_enabled(): bool
{
    return config('compte.enabled', true) && config('compte.issuer') && config('compte.client_id') && config('compte.client_secret');
}

/**
 * La connexion par mot de passe Kitcho reste-t-elle proposée ? Le réglage « password_login » => false la retire.
 * Sans effet tant que le compte unique n'est pas actif : on ne ferme jamais toutes les portes à la fois.
 */
function compte_password_login(): bool
{
    return !compte_enabled() || (bool) config('compte.password_login', true);
}

/** Inscription par mot de passe possible ? */
function compte_can_register(): bool
{
    return config('app.allow_registration', true) && compte_password_login();
}

/** Témoin posé par le service de comptes quand une session y est ouverte ; vide sinon. */
function compte_hint(): string
{
    $hint = (string) ($_COOKIE['compte_vu'] ?? '');
    return preg_match('/^[0-9a-f]{16}$/', $hint) ? $hint : '';
}

/** Connexion silencieuse à tenter ? Une seule fois par session du compte unique, et jamais après une déconnexion. */
function compte_auto_due(): bool
{
    return compte_enabled() && compte_hint() !== '' && ($_COOKIE['kitcho_essai'] ?? '') !== compte_hint();
}

/** Ne plus tenter pour cette valeur du témoin ; '' réautorise. */
function compte_no_auto(string $hint): void
{
    $o = session_cookie_options(0);
    unset($o['lifetime']);
    setcookie('kitcho_essai', $hint, ['expires' => $hint === '' ? 1 : time() + 30 * 86400] + $o);
}

/** Page « demander un accès » du compte unique, avec Kitcho précoché. */
function compte_waitlist_url(): string
{
    return rtrim((string) config('compte.issuer'), '/') . '/liste-attente?app=kitcho';
}

function compte_client(): CompteClient
{
    static $client = null;
    require_once SRC . '/compte_client.php';
    return $client ??= new CompteClient(
        rtrim((string) config('compte.issuer'), '/'),
        (string) config('compte.client_id'),
        (string) config('compte.client_secret'),
        abs_url('/compte/callback')
    );
}

function compte_linked(int $userId): bool
{
    return compte_enabled() && (bool) db_val('SELECT account_sub FROM users WHERE id = ?', [$userId]);
}

function compte_email(array $claims): string
{
    return mb_strtolower(trim((string) ($claims['email'] ?? '')));
}

/** Mot de passe que personne ne connaît (et dont la vérification dure autant qu'une vraie). */
function compte_unusable_hash(): string
{
    return password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
}

/** Rattache un utilisateur : son ancien mot de passe et ses sessions ouvertes ne valent plus. */
function compte_attach(int $userId, string $sub): void
{
    db_run('UPDATE users SET account_sub = ?, password_hash = ? WHERE id = ?', [$sub, compte_unusable_hash(), $userId]);
    db_run('DELETE FROM user_sessions WHERE user_id = ?', [$userId]);
}

/** Utilisateur Kitcho correspondant à une connexion par le compte unique ; null s'il reste à le créer. */
function compte_find_user(array $claims): ?int
{
    $sub = (string) $claims['sub'];
    $id = db_val('SELECT id FROM users WHERE account_sub = ?', [$sub]);
    foreach ($id ? [] : (array) ($claims['compte_merged_subs'] ?? []) as $old) {
        if ($id = db_val('SELECT id FROM users WHERE account_sub = ?', [(string) $old])) {
            db_run('UPDATE users SET account_sub = ? WHERE id = ?', [$sub, $id]);
            break;
        }
    }
    if ($id) {
        return (int) $id;
    }
    if (isset($claims['compte_legacy_id'])) {
        $user = db_one('SELECT id, account_sub FROM users WHERE id = ?', [(int) $claims['compte_legacy_id']]);
        if ($user) {
            if ($user['account_sub'] !== null) {
                throw new CompteRefus('Ce compte Kitcho est déjà rattaché à un autre compte.');
            }
            compte_attach((int) $user['id'], $sub);
            return (int) $user['id'];
        }
    }
    if (db_val('SELECT 1 FROM users WHERE email = ?', [compte_email($claims)])) {
        throw new CompteRefus(compte_password_login()
            ? 'Un compte Kitcho existe déjà avec cette adresse. Connectez-vous avec son mot de passe, puis choisissez « Rattacher mon compte unique » dans « Mon profil ».'
            : 'Un compte Kitcho existe déjà avec cette adresse. Sur le compte unique, ouvrez « Mon compte », reliez cet ancien compte, puis revenez.');
    }
    return null;
}

/** La personne connectée avec son mot de passe Kitcho rattache le compte unique qu'elle vient de prouver. */
function compte_link_user(int $userId, array $claims): void
{
    $sub = (string) $claims['sub'];
    $user = db_one('SELECT id, email, name, password_hash, account_sub FROM users WHERE id = ?', [$userId]);
    if (!$user) {
        throw new CompteRefus('Compte Kitcho introuvable.');
    }
    if ($user['account_sub'] !== $sub) {
        if ($user['account_sub'] !== null || db_val('SELECT 1 FROM users WHERE account_sub = ?', [$sub])
            || (isset($claims['compte_legacy_id']) && (int) $claims['compte_legacy_id'] !== $userId)) {
            throw new CompteRefus('Ce compte unique est déjà rattaché à un autre compte Kitcho, ou l’inverse.');
        }
        if (!isset($claims['compte_legacy_id'])) {
            try {
                compte_client()->syncLegacy($userId, compte_legacy_data($user));
                compte_client()->link($sub, $userId);
            } catch (RuntimeException $e) {
                error_log('Kitcho : rattachement refusé : ' . $e->getMessage());
                throw new CompteRefus('Le service de comptes a refusé ce rattachement.');
            }
        }
    }
    compte_attach($userId, $sub);
}

/** Ouvre la session d'une personne venue du compte unique. */
function compte_open_session(int $userId, array $claims, bool $remember): void
{
    session_begin_login($userId, $remember);
    unset($_SESSION['hid']);
    $_SESSION['central'] = true;
    db_run('UPDATE user_sessions SET compte_sid = ? WHERE token = ?', [substr((string) ($claims['sid'] ?? ''), 0, 32) ?: null, $_SESSION['device']]);
    db_run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
}

function compte_legacy_data(array $user): array
{
    return ['email' => $user['email'], 'name' => $user['name'], 'password_hash' => $user['password_hash'], 'totp_secret' => ''];
}

/** Signale au service un compte pas encore rattaché (inscription, mot de passe changé). Ne bloque jamais. */
function compte_sync(int $userId): void
{
    if (!compte_enabled()) {
        return;
    }
    try {
        $user = db_one('SELECT email, name, password_hash, account_sub FROM users WHERE id = ?', [$userId]);
        if ($user && $user['account_sub'] === null) {
            compte_client()->syncLegacy($userId, compte_legacy_data($user));
        }
    } catch (Throwable $e) {
        error_log('Kitcho : signalement au service de comptes impossible pour l’utilisateur ' . $userId . ' : ' . $e->getMessage());
    }
}

/** Applique ce que le service de comptes a signalé depuis le dernier passage. Retourne le nombre d'événements. */
function compte_apply_events(): int
{
    $cursor = (int) db_val("SELECT v FROM compte_state WHERE k = 'events'");
    $total = 0;
    do {
        $page = compte_client()->events($cursor);
        foreach ($page['events'] as $event) {
            compte_apply_event($event);
        }
        $total += count($page['events']);
        $cursor = (int) $page['last'];
        db_run("INSERT INTO compte_state (k, v) VALUES ('events', ?) ON DUPLICATE KEY UPDATE v = GREATEST(v, ?)", [$cursor, $cursor]);
    } while (count($page['events']) === 500);
    return $total;
}

function compte_apply_event(array $event): void
{
    $sub = (string) $event['sub'];
    $detail = (string) ($event['detail'] ?? '');
    $at = (int) strtotime((string) $event['at']);
    $devices = 'DELETE s FROM user_sessions s JOIN users u ON u.id = s.user_id WHERE u.account_sub = ?';
    switch ($event['type']) {
        case 'sessions_revoked':
            // Seulement les sessions ouvertes avant l'événement.
            db_run("$devices AND s.created_at <= FROM_UNIXTIME(?)", [$sub, $at]);
            break;
        case 'session_revoked':
            db_run("$devices AND s.compte_sid = ?", [$sub, $detail]);
            break;
        case 'account_deleted':
            if ($id = db_val('SELECT id FROM users WHERE account_sub = ?', [$sub])) {
                compte_delete_user((int) $id);
            }
            break;
        case 'accounts_merged':
            db_run('UPDATE IGNORE users SET account_sub = ? WHERE account_sub = ?', [$detail, $sub]);
            break;
        case 'account_linked':
            $user = db_one('SELECT id, account_sub FROM users WHERE id = ?', [(int) $detail]);
            if ($user && $user['account_sub'] === null && !db_val('SELECT 1 FROM users WHERE account_sub = ?', [$sub])) {
                compte_attach((int) $user['id'], $sub);
            }
            break;
    }
}

/**
 * Compte supprimé au service central. Ses foyers restent aux autres membres (le plus ancien devient
 * administrateur s'il n'y en a plus) ; un foyer où la personne était seule disparaît avec ses données.
 */
function compte_delete_user(int $userId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach (db_all('SELECT household_id FROM household_members WHERE user_id = ?', [$userId]) as $mine) {
            $hid = (int) $mine['household_id'];
            $others = db_all('SELECT user_id, role FROM household_members WHERE household_id = ? AND user_id <> ? ORDER BY joined_at, user_id FOR UPDATE', [$hid, $userId]);
            if (!$others) {
                db_run('DELETE FROM households WHERE id = ?', [$hid]);
            } elseif (!in_array('owner', array_column($others, 'role'), true)) {
                db_run('UPDATE household_members SET role = "owner" WHERE household_id = ? AND user_id = ?', [$hid, $others[0]['user_id']]);
            }
        }
        db_run('DELETE FROM users WHERE id = ?', [$userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
