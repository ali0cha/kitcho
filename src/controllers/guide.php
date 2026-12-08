<?php
declare(strict_types=1);

/**
 * Guide d'utilisation : page publique (visible sans compte), reliée depuis le profil,
 * l'accueil et la connexion. Rien ici ne lit de données du foyer.
 */
function guide_index(): void
{
    $user = current_user();
    render('guide/index', [
        'title'     => "Guide d'utilisation",
        'loggedIn'  => (bool) $user,
        'canRegister' => (bool) config('app.allow_registration', true),
    ]);
}
