<?php
// Copiez ce fichier en config.php (ou laissez install.php le générer).
return [
    'db' => [
        'host'    => 'localhost',
        'name'    => 'menu',
        'user'    => 'menu',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    // Pages « Confidentialité » et « Conditions d'utilisation » : qui est derrière ce service et comment le joindre.
    // contact_email : adresse affichée pour exercer ses droits (accès, suppression…) ; à défaut, un lien vers le site de l'éditeur.
    'legal' => [
        'publisher'     => 'aliocha.xyz',
        'contact_email' => '',
        'address'       => '',          // Facultatif : adresse postale de l'éditeur, affichée telle quelle.
    ],
    // Facultatif : connexion par un compte unique (serveur OpenID Connect qui fournit aussi la liste des
    // événements, voir README). Laissez vide pour ne rien changer. 'enabled' => false coupe temporairement.
    'compte' => [
        'enabled'       => true,
        'issuer'        => '',          // ex. https://compte.exemple.org
        'client_id'     => '',
        'client_secret' => '',
        // false : retire la connexion et l'inscription par mot de passe Kitcho (quand chacun est passé au compte unique).
        'password_login' => true,
    ],
    'app' => [
        'name'              => 'Kitcho',
        // Inscription ouverte à tous ? Sinon, seules les invitations permettent de créer un compte.
        'allow_registration' => true,
        // Affiche les erreurs PHP détaillées (désactiver en production).
        'debug'             => false,
        'timezone'          => 'Europe/Brussels',
        // Dossier des sessions PHP propre à Kitcho (créé s'il manque, droits 0700). Recommandé sur Debian/Ubuntu :
        // le nettoyage système du dossier par défaut supprime les sessions inactives depuis ~24 min.
        // Ex. : '/var/lib/kitcho/sessions' (à créer : sudo install -d -o www-data -g www-data -m 700 /var/lib/kitcho/sessions)
        'session_path'      => null,
    ],
];
