<?php
declare(strict_types=1);

/**
 * Pages juridiques publiques (visibles sans compte) : déclaration de confidentialité et conditions d'utilisation.
 * LEGAL_VERSION change à chaque modification de fond des textes ; elle est mémorisée à l'inscription.
 */
const LEGAL_VERSION = '2026-12-08';

/** Contact de l'éditeur : adresse e-mail configurée (config « legal.contact_email »), sinon le site de l'éditeur. */
function legal_contact(): string
{
    $mail = trim((string) config('legal.contact_email', ''));
    if ($mail !== '' && filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        return '<a href="mailto:' . e($mail) . '">' . e($mail) . '</a>';
    }
    return '<a href="https://aliocha.xyz" rel="author noopener" target="_blank">aliocha.xyz</a>';
}

/** Nom de l'éditeur, suivi de son adresse postale si elle est renseignée. */
function legal_publisher(): string
{
    $name = trim((string) config('legal.publisher', 'aliocha.xyz')) ?: 'aliocha.xyz';
    $addr = trim((string) config('legal.address', ''));
    return e($name) . ($addr !== '' ? ', ' . e($addr) : '');
}

function legal_common(string $title, string $description, string $path): array
{
    return [
        'title'     => $title,
        'loggedIn'  => (bool) current_user(),
        'app'       => (string) config('app.name', 'Kitcho'),
        'version'   => LEGAL_VERSION,
        'meta'      => ['path' => $path, 'description' => $description],
    ];
}

function legal_privacy(): void
{
    render('legal/privacy', legal_common('Déclaration de confidentialité', "Quelles données Kitcho conserve, pourquoi, pour combien de temps, et comment exercer vos droits.", '/confidentialite'));
}

function legal_terms(): void
{
    render('legal/terms', legal_common("Conditions d'utilisation", "Les règles d'utilisation de Kitcho : service gratuit fourni en l'état, responsabilités, utilisations interdites.", '/conditions'));
}
