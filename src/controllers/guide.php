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
        // Aperçu quand le lien est partagé (WhatsApp, réseaux sociaux…) ; image 1200×630 dans assets/.
        'meta'      => [
            'path'        => '/guide',
            'description' => "Kitcho pas à pas : planifier la semaine, générer le menu, glisser-déposer les repas, importer des recettes, faire les courses à plusieurs. Avec des captures d'écran et une FAQ.",
            'image'       => '/assets/og-guide.png',
            'image_alt'   => "Deux écrans du téléphone : la page Semaine et la liste de courses de Kitcho",
        ],
    ]);
}
