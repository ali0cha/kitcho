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
