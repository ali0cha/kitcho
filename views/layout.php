<?php
/** @var string $content */
/** @var string|null $title */
$user = current_user();
$hh = $user ? current_household() : null;
$here = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$nav = [
    ['/week', 'Semaine', 'week'],
    ['/calendar', 'Calendrier', 'month'],
    ['/shopping', 'Courses', 'basket'],
    ['/recipes', 'Recettes', 'book'],
    ['/household', 'Foyer', 'home'],
];
$isActive = fn(string $p) => str_starts_with($here, url($p)) || ($p === '/week' && $here === url('/'));
$app = config('app.name', 'Kitcho');
// Lu avant tout affichage : l'en-tête empêche le service worker de garder en cache une page portant un message.
$flashList = flashes();
if ($flashList) {
    header('X-Kitcho-Flash: 1');
}
?><!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="author" content="aliocha.xyz">
    <meta name="theme-color" content="#FFFDF8" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#211915" media="(prefers-color-scheme: dark)">
<?php if (!empty($meta)):
    // Page publique (ex. le guide) : description + aperçu riche quand on partage le lien (WhatsApp, Messenger, iMessage, réseaux…).
    $mTitle = (($title ?? '') !== '' ? $title . ' · ' : '') . $app;
    $mUrl = abs_url($meta['path'] ?? '/');
    $mImg = abs_url($meta['image'] ?? '/assets/og-image.png');
?>
    <meta name="robots" content="index, follow">
    <meta name="description" content="<?= e($meta['description']) ?>">
    <link rel="canonical" href="<?= e($mUrl) ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:site_name" content="<?= e($app) ?>">
    <meta property="og:title" content="<?= e($mTitle) ?>">
    <meta property="og:description" content="<?= e($meta['description']) ?>">
    <meta property="og:url" content="<?= e($mUrl) ?>">
    <meta property="og:image" content="<?= e($mImg) ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= e($meta['image_alt'] ?? $mTitle) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($mTitle) ?>">
    <meta name="twitter:description" content="<?= e($meta['description']) ?>">
    <meta name="twitter:image" content="<?= e($mImg) ?>">
<?php else: ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
    <?= theme_boot() ?>
    <title><?= e(($title ?? '') !== '' ? $title . ' · ' : '') ?><?= e($app) ?></title>
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="manifest" href="<?= e(url('/manifest.webmanifest')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('icons/apple-touch-icon.png')) ?>">
    <meta name="application-name" content="<?= e($app) ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?= e($app) ?>">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="format-detection" content="telephone=no">
    <link rel="stylesheet" href="<?= e(asset('kitcho.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
    <script src="<?= e(asset('app.js')) ?>" defer></script>
</head>
<body class="k-app<?= $user && $hh ? ' has-tabbar' : '' ?>" data-csrf="<?= e(csrf_token()) ?>" data-base="<?= e(base_path()) ?>"<?= $user ? '' : ' data-guest' ?>>
<a class="skip-link" href="#main">Aller au contenu</a>

<header class="k-topbar app-header">
    <?= logo() ?>
    <?php if ($user && $hh): ?>
        <nav class="k-nav" aria-label="Navigation principale">
            <?php foreach ($nav as [$p, $label, $ic]): ?>
                <a href="<?= e(url($p)) ?>" <?= $isActive($p) ? 'aria-current="page"' : '' ?>><?= icon($ic, 'sm') ?><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <div class="app-header__right">
        <?php if ($user): ?>
            <?php $all = user_households((int) $user['id']); ?>
            <?php if (count($all) > 1 && $hh): ?>
                <form method="post" action="<?= e(url('/households/switch')) ?>" class="inline">
                    <?= csrf_field() ?>
                    <span class="k-selectwrap hh-switch">
                        <select class="k-select" name="id" data-autosubmit aria-label="Foyer actif">
                            <?php foreach ($all as $h): ?>
                                <option value="<?= (int) $h['id'] ?>" <?= (int) $h['id'] === (int) $hh['id'] ? 'selected' : '' ?>><?= e($h['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= icon('down', 'sm') ?>
                    </span>
                </form>
            <?php elseif ($hh): ?>
                <span class="k-muted hide-sm"><?= e($hh['name']) ?></span>
            <?php endif; ?>
            <a class="user-link" href="<?= e(url('/profile')) ?>" aria-label="Mon profil" <?= str_starts_with($here, url('/profile')) ? 'aria-current="page"' : '' ?>>
                <span class="user-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr(trim($user['name']) ?: '?', 0, 1))) ?></span><span class="hide-sm"><?= e($user['name']) ?></span>
            </a>
        <?php endif; ?>
    </div>
</header>

<main class="container" id="main">
    <?php foreach ($flashList as $f): [$cls, $ic] = banner_variant($f['type']); ?>
        <div class="k-banner <?= $cls ?> flash" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= icon($ic) ?><div class="k-banner__body"><?= e($f['message']) ?></div>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="k-foot"><?php require ROOT . '/views/partials/copyright.php'; ?></footer>

<?php if ($user && $hh): ?>
    <nav class="k-tabbar" aria-label="Navigation">
        <?php foreach ($nav as [$p, $label, $ic]): ?>
            <a class="k-tab<?= $p === '/shopping' ? ' k-tab--cta' : '' ?>" href="<?= e(url($p)) ?>" <?= $isActive($p) ? 'aria-current="page"' : '' ?>>
                <span class="k-tab__ico"><?= icon($ic) ?></span><?= e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
</body>
</html>
