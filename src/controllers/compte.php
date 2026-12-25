<?php
declare(strict_types=1);

// Connexion par le compte unique : /compte/login → service de comptes → /compte/callback.

function compte_require_enabled(): void
{
    if (!compte_enabled()) {
        abort(404);
    }
}

function compte_login(): void
{
    compte_require_enabled();
    if (current_user()) {
        redirect('/week');
    }
    // « silent » : tentative sans écran, depuis l'accueil ou la page de connexion.
    $silent = input_str('silent') === '1';
    if ($silent && !compte_auto_due()) {
        redirect('/login');
    }
    unset($_SESSION['compte_link'], $_SESSION['compte_new'], $_SESSION['compte_silent']);
    $_SESSION['compte_remember'] = !$silent && input_str('remember') === '1';     // le choix suit l'aller-retour
    if ($silent) {
        compte_no_auto(compte_hint());   // avant de partir : un échec ne doit pas faire de boucle
        $_SESSION['compte_silent'] = true;
    }
    header('Location: ' . compte_client()->loginUrl() . ($silent ? '&prompt=none' : ''));
    exit;
}

/** La personne connectée demande à rattacher le compte unique. */
function compte_link(): void
{
    compte_require_enabled();
    $user = require_login();
    require_post();
    unset($_SESSION['compte_silent']);
    $_SESSION['compte_link'] = ['uid' => (int) $user['id'], 'at' => time()];
    header('Location: ' . compte_client()->loginUrl());
    exit;
}

function compte_callback(): void
{
    compte_require_enabled();
    $link = $_SESSION['compte_link'] ?? null;
    $remember = $link ? !empty($_SESSION['remember']) : !empty($_SESSION['compte_remember']);
    $silent = !empty($_SESSION['compte_silent']);
    unset($_SESSION['compte_link'], $_SESSION['compte_remember'], $_SESSION['compte_silent']);
    $user = current_user();
    $back = $link ? '/profile' : '/login';
    // Connexion silencieuse refusée : on reste sur la page de connexion, sans message.
    if ($silent && input_str('error') !== '') {
        redirect('/login');
    }
    try {
        $claims = compte_client()->handleCallback($_GET);
        compte_apply_events();
        if ($link) {
            if (!$user || (int) $user['id'] !== $link['uid'] || $link['at'] < time() - 900) {
                throw new CompteRefus('La demande de rattachement a expiré : reconnectez-vous et recommencez.');
            }
            compte_link_user($link['uid'], $claims);
            compte_open_session($link['uid'], $claims, $remember);
            flash('success', 'Compte unique ' . compte_email($claims) . ' rattaché. Votre ancien mot de passe Kitcho ne sert plus.');
            redirect('/profile');
        }
        if ($user) {
            redirect('/week');
        }
        $uid = compte_find_user($claims);
        if ($uid === null && $silent) {
            redirect('/login');   // jamais de compte créé sans un clic
        }
        if ($uid === null) {
            $_SESSION['compte_new'] = ['claims' => $claims, 'remember' => $remember, 'at' => time()];
            redirect('/compte/new');
        }
        compte_open_session($uid, $claims, $remember);
        compte_no_auto('');
        after_login_redirect($uid);
    } catch (CompteRefus $e) {
        if (!$silent) {
            flash('error', $e->getMessage());
        }
    } catch (RuntimeException $e) {
        error_log('Kitcho : connexion par le compte unique impossible : ' . $e->getMessage());
        if (!$silent) {
            flash('error', 'La connexion n’a pas abouti. Recommencez.');
        }
    }
    redirect($back);
}

/** Première visite d'une personne sans compte Kitcho : conditions à accepter, et nom du foyer. */
function compte_new(): void
{
    compte_require_enabled();
    if (current_user()) {
        redirect('/week');
    }
    $pending = $_SESSION['compte_new'] ?? null;
    if (!$pending || $pending['at'] < time() - 3600) {
        flash('error', 'Connexion expirée, recommencez.');
        redirect('/login');
    }
    $invite = pending_invite_info();
    if ($invite && invitation_state($invite) !== 'active') {
        $invite = null;
    }
    if (!$invite && !config('app.allow_registration', true)) {
        abort(403, "Les inscriptions sont fermées. Demandez un lien d'invitation à un membre d'un foyer.");
    }
    $claims = $pending['claims'];
    $email = compte_email($claims);
    $old = ['name' => mb_substr(trim((string) ($claims['name'] ?? '')), 0, 100), 'household' => ''];
    if (is_post()) {
        csrf_verify();
        $old = ['name' => input_str('name'), 'household' => input_str('household')];
        $errors = [];
        if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
            $errors[] = 'Indiquez votre prénom ou nom (100 caractères max).';
        }
        if ($email === '' || mb_strlen($email) > 190) {
            $errors[] = 'Adresse e-mail du compte unique inutilisable.';
        } elseif (db_val('SELECT 1 FROM users WHERE email = ? OR account_sub = ?', [$email, $claims['sub']])) {
            $errors[] = 'Un compte Kitcho existe déjà pour cette adresse ou ce compte unique.';
        }
        if (input_str('accept_terms') !== '1') {
            $errors[] = "Pour créer un compte, acceptez les conditions d'utilisation et la déclaration de confidentialité.";
        }
        if (!$errors) {
            $uid = db_insert('users', [
                'email' => $email, 'name' => $old['name'], 'password_hash' => compte_unusable_hash(),
                'account_sub' => (string) $claims['sub'],
                'terms_accepted_at' => date('Y-m-d H:i:s'), 'terms_version' => LEGAL_VERSION,
            ]);
            unset($_SESSION['compte_new']);
            compte_open_session($uid, $claims, $pending['remember']);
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
    render('auth/compte', ['title' => 'Créer votre compte Kitcho', 'old' => $old, 'email' => $email, 'invite' => $invite]);
}
