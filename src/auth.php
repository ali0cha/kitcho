<?php
declare(strict_types=1);

// ---------------------------------------------------------------- utilisateur

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $user = db_one('SELECT id, email, name, last_household_id FROM users WHERE id = ?', [$_SESSION['uid']]);
            if (!$user) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

/** Adresses qui renvoient des données (JSON, fichiers) : jamais une destination valable après connexion. */
function is_data_path(string $uri): bool
{
    $path = (string) parse_url($uri, PHP_URL_PATH);
    return (bool) preg_match('#/(shopping/state|recipes/export|household/export)$#', $path);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        // Requête de fond (fetch) : on répond « non connecté » au lieu de rediriger,
        // et on ne retient surtout pas cette adresse comme page de retour.
        if (wants_json()) {
            json_response(['error' => 'auth'], 401);
        }
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $_SESSION['next'] = ($_SERVER['REQUEST_METHOD'] === 'GET' && !is_data_path($uri)) ? $uri : '';
        redirect('/login');
    }
    return $u;
}

/** « Se souvenir de moi » : durée du cookie, et inactivité tolérée quand la case n'est pas cochée. */
const REMEMBER_DAYS = 30;
const SESSION_IDLE_SHORT = 12 * 3600;
const REMEMBER_COOKIE = 'kitcho_rm';

/** Options communes des cookies de session et du témoin « se souvenir de moi ». */
function session_cookie_options(int $lifetime): array
{
    $p = session_get_cookie_params();
    return ['lifetime' => $lifetime, 'path' => $p['path'], 'secure' => (bool) $p['secure'], 'httponly' => true, 'samesite' => 'Lax'];
}

/**
 * Envoie les cookies de la session : persistants (30 jours glissants) si l'utilisateur a demandé à être
 * reconnu, sinon cookie de session (jusqu'à la fermeture du navigateur) et témoin supprimé.
 */
function send_remember_cookies(bool $remember): void
{
    $o = session_cookie_options(0);
    unset($o['lifetime']);
    if ($remember) {
        $expires = time() + REMEMBER_DAYS * 86400;
        setcookie(session_name(), session_id(), ['expires' => $expires] + $o);
        setcookie(REMEMBER_COOKIE, '1', ['expires' => $expires] + $o);
    } else {
        setcookie(REMEMBER_COOKIE, '', ['expires' => time() - 3600] + $o);
    }
}

/**
 * Ouvre la session de l'utilisateur $uid. Le choix « se souvenir de moi » est mémorisé côté serveur.
 * session_regenerate_id() envoie le cookie avec les paramètres de la requête (cookie de session) ; le cookie
 * envoyé ensuite par send_remember_cookies() le remplace côté navigateur (le dernier en-tête l'emporte).
 */
function session_begin_login(int $uid, bool $remember): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $uid;
    $_SESSION['remember'] = $remember;
    $_SESSION['seen'] = time();
    device_register($uid, $remember);
    send_remember_cookies($remember);
}

// ---------------------------------------------------------------- appareils connectés

/** Condition SQL : la session de l'appareil est encore valable (30 jours si mémorisée, 12 h d'inactivité sinon). */
const DEVICE_ALIVE_SQL = 'last_seen_at > NOW() - INTERVAL IF(remember = 1, 43200, 720) MINUTE';

/** Enregistre l'appareil courant dans la liste des appareils connectés de $uid. */
function device_register(int $uid, bool $remember): void
{
    db_run('DELETE FROM user_sessions WHERE NOT (' . DEVICE_ALIVE_SQL . ')');   // ménage des sessions expirées
    $token = bin2hex(random_bytes(20));
    db_insert('user_sessions', [
        'user_id' => $uid, 'token' => $token, 'remember' => $remember ? 1 : 0,
        'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null,
    ]);
    $_SESSION['device'] = $token;
}

/** Retire l'appareil courant de la liste (déconnexion, expiration). */
function device_forget(): void
{
    $t = $_SESSION['device'] ?? null;
    if (is_string($t) && $t !== '') {
        db_run('DELETE FROM user_sessions WHERE token = ?', [$t]);
    }
}

/** Appareils connectés de l'utilisateur, le plus récemment actif d'abord. 'current' marque l'appareil qui consulte. */
function user_devices(int $uid): array
{
    $cur = (string) ($_SESSION['device'] ?? '');
    $rows = db_all(
        'SELECT id, token, user_agent, remember, created_at, TIMESTAMPDIFF(MINUTE, last_seen_at, NOW()) AS idle_min
           FROM user_sessions WHERE user_id = ? AND ' . DEVICE_ALIVE_SQL . ' ORDER BY last_seen_at DESC, id DESC',
        [$uid]
    );
    foreach ($rows as &$r) {
        $r['current'] = $cur !== '' && hash_equals($cur, $r['token']);
        $r['label'] = device_label($r['user_agent']);
        unset($r['token']);
    }
    return $rows;
}

/** Déconnecte l'appareil $id de l'utilisateur (jamais l'appareil courant). */
function device_revoke(int $uid, int $id): bool
{
    return db_run('DELETE FROM user_sessions WHERE id = ? AND user_id = ? AND token <> ?', [$id, $uid, (string) ($_SESSION['device'] ?? '')])->rowCount() > 0;
}

/** Déconnecte tous les autres appareils ; retourne leur nombre. */
function devices_revoke_others(int $uid): int
{
    return db_run('DELETE FROM user_sessions WHERE user_id = ? AND token <> ?', [$uid, (string) ($_SESSION['device'] ?? '')])->rowCount();
}

/** « Chrome sur Windows », « Safari sur iPhone »… à partir de l'en-tête User-Agent. */
function device_label(?string $ua): string
{
    $ua = (string) $ua;
    if ($ua === '') {
        return 'Appareil inconnu';
    }
    $os = null;
    foreach (['iPhone' => '/iPhone/i', 'iPad' => '/iPad/i', 'Android' => '/Android/i', 'Windows' => '/Windows/i',
              'Mac' => '/Macintosh|Mac OS X/i', 'ChromeOS' => '/CrOS/i', 'Linux' => '/Linux|X11/i'] as $name => $re) {
        if (preg_match($re, $ua)) {
            $os = $name;
            break;
        }
    }
    $browser = null;
    foreach (['Edge' => '#Edg(e|A|iOS)?/#', 'Opera' => '#OPR/|Opera#', 'Samsung Internet' => '#SamsungBrowser#',
              'Firefox' => '#Firefox/|FxiOS#', 'Chrome' => '#Chrome/|CriOS#', 'Safari' => '#Safari/#'] as $name => $re) {
        if (preg_match($re, $ua)) {
            $browser = $name;
            break;
        }
    }
    if ($browser && $os) {
        return "$browser sur $os";
    }
    return $browser ?? $os ?? 'Appareil inconnu';
}

/** « à l'instant », « il y a 5 min », « il y a 3 h », « il y a 2 jours ». */
function idle_label(int $minutes): string
{
    if ($minutes < 2) {
        return "à l'instant";
    }
    if ($minutes < 60) {
        return "il y a $minutes min";
    }
    if ($minutes < 1440) {
        return 'il y a ' . intdiv($minutes, 60) . ' h';
    }
    $d = intdiv($minutes, 1440);
    return "il y a $d " . plural($d, 'jour', 'jours');
}

/**
 * Appelée à chaque requête une fois la session démarrée : prolonge les 30 jours d'une session mémorisée,
 * et déconnecte une session non mémorisée restée inactive trop longtemps.
 */
function session_keepalive(): void
{
    if (empty($_SESSION['uid'])) {
        return;
    }
    if (!array_key_exists('remember', $_SESSION)) {
        $_SESSION['remember'] = true;           // session ouverte avant l'existence de l'option : 30 jours, comme avant
    }
    $now = time();
    if (empty($_SESSION['remember']) && $now - (int) ($_SESSION['seen'] ?? $now) > SESSION_IDLE_SHORT) {
        device_forget();
        unset($_SESSION['uid'], $_SESSION['hid'], $_SESSION['device']);
        return;
    }
    // Cet appareil figure-t-il encore dans la liste ? Sinon l'utilisateur l'a déconnecté depuis un autre appareil.
    $uid = (int) $_SESSION['uid'];
    $token = $_SESSION['device'] ?? null;
    $due = $now - (int) ($_SESSION['seen'] ?? 0) > 60;     // au plus une écriture par minute
    if ((!is_string($token) || $token === '') && compte_linked($uid)) {
        unset($_SESSION['uid'], $_SESSION['hid'], $_SESSION['device']);   // rattaché : cette ancienne session ne vaut plus
        return;
    } elseif (!is_string($token) || $token === '') {
        device_register($uid, !empty($_SESSION['remember']));      // session ouverte avant la liste des appareils
    } elseif (!db_val('SELECT 1 FROM user_sessions WHERE token = ? AND user_id = ?', [$token, $uid])) {
        unset($_SESSION['uid'], $_SESSION['hid'], $_SESSION['device']);
        flash('error', 'Cet appareil a été déconnecté depuis un autre appareil.');
        return;
    } elseif ($due) {
        db_run('UPDATE user_sessions SET last_seen_at = NOW(), user_agent = ? WHERE token = ?',
            [mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255) ?: null, $token]);
    }
    if ($due) {
        $_SESSION['seen'] = $now;
    }
    if (!empty($_SESSION['remember'])) {
        send_remember_cookies(true);
    } elseif (isset($_COOKIE[REMEMBER_COOKIE])) {
        send_remember_cookies(false);
    }
}

function login_user(array $user, bool $remember = true): void
{
    session_begin_login((int) $user['id'], $remember);
    unset($_SESSION['hid']);
    db_run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
}

function logout_user(): void
{
    device_forget();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $o = session_cookie_options(0);
        unset($o['lifetime']);
        setcookie(session_name(), '', ['expires' => time() - 42000] + $o);
        setcookie(REMEMBER_COOKIE, '', ['expires' => time() - 42000] + $o);
    }
    session_destroy();
}

function valid_password(string $p): ?string
{
    if (mb_strlen($p) < 8) {
        return 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    return null;
}

// ---------------------------------------------------------------- anti brute-force

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
}

function login_throttled(string $email): bool
{
    $n = (int) db_val(
        'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND email = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)',
        [client_ip(), $email]
    );
    return $n >= 5;
}

function record_login_failure(string $email): void
{
    db_insert('login_attempts', ['ip' => client_ip(), 'email' => $email]);
    db_run('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}

function clear_login_failures(string $email): void
{
    db_run('DELETE FROM login_attempts WHERE ip = ? AND email = ?', [client_ip(), $email]);
}

// ---------------------------------------------------------------- foyers

function user_households(int $userId): array
{
    return db_all(
        'SELECT h.id, h.name, hm.role,
                (SELECT COUNT(*) FROM household_members x WHERE x.household_id = h.id) AS members
           FROM households h JOIN household_members hm ON hm.household_id = h.id
          WHERE hm.user_id = ? ORDER BY h.name',
        [$userId]
    );
}

/** Foyer actif de l'utilisateur (vérifié à chaque requête), avec son rôle. */
function current_household(): ?array
{
    static $cache = false;
    $user = current_user();
    if (!$user) {
        return null;
    }
    if ($cache !== false) {
        return $cache;
    }
    $candidates = array_filter([$_SESSION['hid'] ?? null, $user['last_household_id']]);
    $hh = null;
    foreach ($candidates as $id) {
        $hh = household_for_user((int) $id, (int) $user['id']);
        if ($hh) {
            break;
        }
    }
    if (!$hh) {
        $hh = db_one(
            'SELECT h.*, hm.role FROM households h JOIN household_members hm ON hm.household_id = h.id
              WHERE hm.user_id = ? ORDER BY hm.joined_at LIMIT 1',
            [$user['id']]
        );
    }
    if ($hh) {
        $_SESSION['hid'] = (int) $hh['id'];
    }
    return $cache = $hh;
}

function household_for_user(int $householdId, int $userId): ?array
{
    return db_one(
        'SELECT h.*, hm.role FROM households h JOIN household_members hm ON hm.household_id = h.id
          WHERE h.id = ? AND hm.user_id = ?',
        [$householdId, $userId]
    );
}

function switch_household(int $householdId): bool
{
    $user = current_user();
    if (!$user || !household_for_user($householdId, (int) $user['id'])) {
        return false;
    }
    $_SESSION['hid'] = $householdId;
    db_run('UPDATE users SET last_household_id = ? WHERE id = ?', [$householdId, $user['id']]);
    return true;
}

/** Utilisateur connecté + foyer actif, sinon redirections. */
function require_household(): array
{
    require_login();
    $hh = current_household();
    if (!$hh) {
        redirect('/households');
    }
    return $hh;
}

function require_owner(): array
{
    $hh = require_household();
    if ($hh['role'] !== 'owner') {
        abort(403, 'Réservé aux administrateurs du foyer.');
    }
    return $hh;
}

function create_household(int $userId, string $name, int $servings = 4): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $id = db_insert('households', ['name' => $name, 'default_servings' => $servings, 'created_by' => $userId]);
        db_insert('household_members', ['household_id' => $id, 'user_id' => $userId, 'role' => 'owner']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $id;
}

// ---------------------------------------------------------------- invitations

function invitation_state(array $inv): string
{
    if ($inv['revoked_at'] !== null) {
        return 'revoked';
    }
    if ($inv['expires_at'] !== null && strtotime($inv['expires_at']) < time()) {
        return 'expired';
    }
    if ($inv['max_uses'] !== null && (int) $inv['uses'] >= (int) $inv['max_uses']) {
        return 'used';
    }
    return 'active';
}

function find_invitation(string $token): ?array
{
    if (!preg_match('/^[0-9a-f]{40}$/', $token)) {
        return null;
    }
    return db_one(
        'SELECT i.*, h.name AS household_name,
                (SELECT COUNT(*) FROM household_members m WHERE m.household_id = h.id) AS members
           FROM invitations i JOIN households h ON h.id = i.household_id WHERE i.token = ?',
        [$token]
    );
}

/** @return array{0: bool, 1: string, 2: ?int} [succès, message, id du foyer] */
function accept_invitation(string $token, int $userId): array
{
    $inv = find_invitation($token);
    if (!$inv) {
        return [false, "Ce lien d'invitation n'existe pas.", null];
    }
    $hid = (int) $inv['household_id'];
    if (household_for_user($hid, $userId)) {
        return [true, 'Vous faites déjà partie de ce foyer.', $hid];
    }
    $state = invitation_state($inv);
    if ($state !== 'active') {
        $msg = ['revoked' => 'Ce lien a été désactivé.', 'expired' => 'Ce lien a expiré.', 'used' => "Ce lien a déjà été utilisé."][$state];
        return [false, $msg, null];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Verrou sur la ligne pour respecter max_uses en cas de clics simultanés.
        $fresh = db_one('SELECT * FROM invitations WHERE id = ? FOR UPDATE', [$inv['id']]);
        if (!$fresh || invitation_state($fresh) !== 'active') {
            $pdo->rollBack();
            return [false, "Ce lien n'est plus valide.", null];
        }
        db_insert('household_members', ['household_id' => $hid, 'user_id' => $userId, 'role' => 'member']);
        db_run('UPDATE invitations SET uses = uses + 1 WHERE id = ?', [$inv['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return [true, 'Bienvenue dans le foyer « ' . $inv['household_name'] . ' » !', $hid];
}

/** Après connexion / inscription : consomme une invitation en attente, puis choisit où aller. */
function after_login_redirect(int $userId): never
{
    if (!empty($_SESSION['pending_invite'])) {
        [$ok, $msg, $hid] = accept_invitation($_SESSION['pending_invite'], $userId);
        unset($_SESSION['pending_invite']);
        flash($ok ? 'success' : 'error', $msg);
        if ($ok && $hid) {
            $_SESSION['hid'] = $hid;
            db_run('UPDATE users SET last_household_id = ? WHERE id = ?', [$hid, $userId]);
        }
    }
    $next = $_SESSION['next'] ?? '';
    unset($_SESSION['next']);
    // N'autorise qu'un chemin local, jamais une URL externe.
    if (is_string($next) && $next !== '' && $next[0] === '/' && !str_starts_with($next, '//') && !str_contains($next, "\n") && !is_data_path($next)) {
        header('Location: ' . $next);
        exit;
    }
    redirect('/week');
}
