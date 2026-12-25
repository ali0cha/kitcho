<?php
declare(strict_types=1);

/**
 * Compte unique : applique ce que le service de comptes a signalé (sessions coupées, comptes supprimés,
 * fusionnés ou rattachés). Sans effet si le compte unique n'est pas configuré. À lancer régulièrement :
 *
 *   php bin/compte_events.php        (cron, par exemple toutes les 5 minutes)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/src/bootstrap.php';

if (compte_enabled()) {
    $n = compte_apply_events();
    if ($n > 0) {
        echo date('Y-m-d H:i:s') . " : $n événement(s) appliqué(s)\n";
    }
}
