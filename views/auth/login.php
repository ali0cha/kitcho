<?= hero() ?>
<section class="k-card k-card--pad auth-card">
    <h1>Connexion</h1>
    <?php if ($invite): ?>
        <div class="k-banner" role="status">
            <?= icon('info') ?><div class="k-banner__body">Vous êtes invité·e à rejoindre le foyer <b><?= e($invite['household_name']) ?></b>. <?php if (compte_password_login()): ?>Connectez-vous ou <a href="<?= e(url('/register')) ?>">créez un compte</a> pour accepter.<?php else: ?>Connectez-vous pour accepter.<?php endif; ?></div>
        </div>
    <?php endif; ?>
    <?php require ROOT . '/views/partials/compte_button.php'; ?>
    <?php if (compte_password_login()): ?>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <div class="k-field"><label class="k-label" for="email">E-mail</label>
            <input class="k-input" id="email" type="email" name="email" value="<?= e($email) ?>" required <?= compte_enabled() ? '' : 'autofocus' ?> autocomplete="username"></div>
        <div class="k-field"><label class="k-label" for="password">Mot de passe</label>
            <input class="k-input" id="password" type="password" name="password" required autocomplete="current-password"></div>
        <label class="k-check"><input type="checkbox" name="remember" value="1" <?= $remember ? 'checked' : '' ?>>Se souvenir de moi pendant 30 jours</label>
        <p class="k-help">Décochez sur un appareil partagé : vous serez alors déconnecté à la fermeture du navigateur, ou après 12 h d'inactivité.</p>
        <button class="k-btn k-btn--primary k-btn--block">Se connecter</button>
    </form>
    <?php if ($invite || config('app.allow_registration', true)): ?>
        <p class="k-help">Pas encore de compte ? <a href="<?= e(url('/register')) ?>">Créer un compte</a></p>
    <?php endif; ?>
    <?php else: ?>
    <p class="k-help center">Pas encore de compte unique ? Demandez-en un à la personne qui gère cette installation de Kitcho.</p>
    <?php endif; ?>
    <p class="k-help"><a href="<?= e(url('/guide')) ?>">Guide d'utilisation</a> : comment fonctionne Kitcho, avant même de vous inscrire.</p>
</section>
