<?php
declare(strict_types=1);

/** Connecté : le planning. Déconnecté : la page de présentation publique (indexable). */
function home_index(): void
{
    if (current_user()) {
        redirect('/week');
    }
    if (compte_auto_due()) {
        redirect('/compte/login?silent=1');   // déjà connecté au compte unique
    }
    render('landing', [], false);
}

function auth_login(): void
{
    if (current_user()) {
        redirect('/week');
    }
    if (!is_post() && compte_auto_due()) {
        redirect('/compte/login?silent=1');
    }
    $email = '';
    $remember = !is_post() || input_str('remember') === '1';
    if (is_post() && compte_password_login()) {
        csrf_verify();
        $email = mb_strtolower(input_str('email'));
        $password = (string) ($_POST['password'] ?? '');
        if (login_throttled($email)) {
            flash('error', 'Trop de tentatives. Réessayez dans quelques minutes.');
        } else {
            $user = db_one('SELECT * FROM users WHERE email = ?', [$email]);
            // Vérification factice si l'utilisateur n'existe pas : même temps de réponse.
            $hash = $user['password_hash'] ?? '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuvwxyzABC';
            // Un utilisateur rattaché au compte unique n'entre plus par mot de passe.
            if (password_verify($password, $hash) && $user && !(compte_enabled() && ($user['account_sub'] ?? null) !== null)) {
                clear_login_failures($email);
                if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                    db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
                    compte_sync((int) $user['id']);
                }
                login_user($user, $remember);
                after_login_redirect((int) $user['id']);
            }
            record_login_failure($email);
            flash('error', 'E-mail ou mot de passe incorrect.');
        }
    }
    render('auth/login', ['title' => 'Connexion', 'email' => $email, 'remember' => $remember, 'invite' => pending_invite_info()]);
}

function pending_invite_info(): ?array
{
    return empty($_SESSION['pending_invite']) ? null : find_invitation($_SESSION['pending_invite']);
}

function auth_register(): void
{
    if (current_user()) {
        redirect('/week');
    }
    if (!compte_password_login()) {
        redirect('/login');   // les comptes se créent sur le service de comptes
    }
    $invite = pending_invite_info();
    if (!$invite && !config('app.allow_registration', true)) {
        abort(403, "Les inscriptions sont fermées. Demandez un lien d'invitation à un membre d'un foyer.");
    }
    $old = ['name' => '', 'email' => '', 'household' => ''];
    if (is_post()) {
        csrf_verify();
        $old = ['name' => input_str('name'), 'email' => mb_strtolower(input_str('email')), 'household' => input_str('household')];
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];
        if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
            $errors[] = 'Indiquez votre prénom ou nom (100 caractères max).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 190) {
            $errors[] = 'Adresse e-mail invalide.';
        } elseif (db_val('SELECT id FROM users WHERE email = ?', [$old['email']])) {
            $errors[] = 'Un compte existe déjà avec cet e-mail.';
        }
        if ($e = valid_password($password)) {
            $errors[] = $e;
        }
        if ($password !== (string) ($_POST['password2'] ?? '')) {
            $errors[] = 'Les deux mots de passe ne correspondent pas.';
        }
        if (input_str('accept_terms') !== '1') {
            $errors[] = "Pour créer un compte, acceptez les conditions d'utilisation et la déclaration de confidentialité.";
        }
        if (!$errors) {
            $uid = db_insert('users', [
                'email' => $old['email'], 'name' => $old['name'],
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'terms_accepted_at' => date('Y-m-d H:i:s'), 'terms_version' => LEGAL_VERSION,
            ]);
            compte_sync($uid);
            session_begin_login($uid, true);       // un nouveau compte reste connecté 30 jours, comme avant
            unset($_SESSION['hid']);
            if (!$invite) {
                $name = $old['household'] !== '' ? mb_substr($old['household'], 0, 100) : 'Foyer de ' . $old['name'];
                $hid = create_household($uid, $name);
                $_SESSION['hid'] = $hid;
                db_run('UPDATE users SET last_household_id = ? WHERE id = ?', [$hid, $uid]);
            }
            flash('success', 'Compte créé. Bienvenue !');
            after_login_redirect($uid);
        }
        foreach ($errors as $e) {
            flash('error', $e);
        }
    }
    render('auth/register', ['title' => 'Inscription', 'old' => $old, 'invite' => $invite]);
}

function auth_logout(): void
{
    require_post();
    $central = !empty($_SESSION['central']) && compte_enabled();
    logout_user();
    // Sans cela, la page de connexion reconnecterait aussitôt.
    if (compte_enabled() && compte_hint() !== '') {
        compte_no_auto(compte_hint());
    }
    session_set_cookie_params(session_cookie_options(0));   // la session « invité » du message n'a pas à durer 30 jours
    session_start();
    flash('success', 'Vous êtes déconnecté.');
    if ($central) {
        // Le service de comptes demande confirmation avant de fermer aussi sa session (appareil partagé).
        header('Location: ' . compte_client()->logoutUrl(abs_url('/login')));
        exit;
    }
    redirect('/login');
}

function auth_profile(): void
{
    $user = require_login();
    if (is_post()) {
        csrf_verify();
        $action = input_str('action');
        if ($action === 'name') {
            $name = input_str('name');
            if ($name === '' || mb_strlen($name) > 100) {
                flash('error', 'Nom invalide.');
            } else {
                db_run('UPDATE users SET name = ? WHERE id = ?', [$name, $user['id']]);
                flash('success', 'Profil mis à jour.');
            }
        } elseif ($action === 'password' && (compte_linked((int) $user['id']) || !compte_password_login())) {
            flash('error', 'Le mot de passe se change sur votre compte unique.');
        } elseif ($action === 'password') {
            $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
            $new = (string) ($_POST['new_password'] ?? '');
            if (!password_verify((string) ($_POST['current_password'] ?? ''), $row['password_hash'])) {
                flash('error', 'Mot de passe actuel incorrect.');
            } elseif ($e = valid_password($new)) {
                flash('error', $e);
            } elseif ($new !== (string) ($_POST['new_password2'] ?? '')) {
                flash('error', 'Les deux nouveaux mots de passe ne correspondent pas.');
            } else {
                db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
                session_regenerate_id(true);
                compte_sync((int) $user['id']);
                flash('success', 'Mot de passe modifié.');
            }
        } elseif ($action === 'device_revoke') {
            $ok = device_revoke((int) $user['id'], (int) input_int('id', 0));
            flash($ok ? 'success' : 'error', $ok ? 'Appareil déconnecté.' : "Cet appareil n'est plus connecté (ou c'est celui que vous utilisez).");
        } elseif ($action === 'devices_revoke_others') {
            $n = devices_revoke_others((int) $user['id']);
            flash('success', $n ? "$n " . plural($n, 'autre appareil déconnecté', 'autres appareils déconnectés') . '.' : 'Aucun autre appareil connecté.');
        }
        redirect('/profile#appareils');
    }
    $row = db_one('SELECT name, email, created_at FROM users WHERE id = ?', [$user['id']]);
    render('auth/profile', [
        'title' => 'Mon profil', 'profile' => $row, 'households' => user_households((int) $user['id']),
        'devices' => user_devices((int) $user['id']), 'linked' => compte_linked((int) $user['id']),
    ]);
}

/** Lien d'invitation : /join/{token} */
function invite_join(string $token): void
{
    $inv = find_invitation($token);
    if (!$inv) {
        abort(404, "Ce lien d'invitation n'existe pas.");
    }
    $user = current_user();
    if (is_post()) {
        csrf_verify();
        if (!$user) {
            redirect('/login');
        }
        [$ok, $msg, $hid] = accept_invitation($token, (int) $user['id']);
        flash($ok ? 'success' : 'error', $msg);
        if ($ok && $hid) {
            switch_household($hid);
            redirect('/week');
        }
        redirect('/households');
    }
    if (!$user) {
        $_SESSION['pending_invite'] = $token;
    }
    $member = $user ? household_for_user((int) $inv['household_id'], (int) $user['id']) : null;
    render('auth/join', [
        'title' => 'Invitation', 'inv' => $inv, 'state' => invitation_state($inv),
        'user' => $user, 'already' => (bool) $member,
    ]);
}
