<a class="k-btn k-btn--ghost k-btn--sm back-link" href="<?= e(url('/week')) ?>"><?= icon('left', 'sm') ?>Retour</a>
<h1 class="page-title">Mon profil</h1>
<div class="grid-2">
    <section class="k-card k-card--pad">
        <h2>Informations</h2>
        <form method="post" class="stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="name">
            <div class="k-field"><label class="k-label" for="p-email">E-mail</label><input class="k-input" id="p-email" value="<?= e($profile['email']) ?>" disabled></div>
            <div class="k-field"><label class="k-label" for="p-name">Nom</label><input class="k-input" id="p-name" name="name" value="<?= e($profile['name']) ?>" required maxlength="100"></div>
            <button class="k-btn k-btn--secondary">Enregistrer</button>
        </form>
    </section>
    <section class="k-card k-card--pad">
        <h2>Mot de passe</h2>
        <form method="post" class="stack">
            <?= csrf_field() ?><input type="hidden" name="action" value="password">
            <div class="k-field"><label class="k-label" for="p-cur">Mot de passe actuel</label><input class="k-input" id="p-cur" type="password" name="current_password" required autocomplete="current-password"></div>
            <div class="k-field"><label class="k-label" for="p-new">Nouveau mot de passe</label><input class="k-input" id="p-new" type="password" name="new_password" required minlength="8" autocomplete="new-password"></div>
            <div class="k-field"><label class="k-label" for="p-new2">Confirmer</label><input class="k-input" id="p-new2" type="password" name="new_password2" required minlength="8" autocomplete="new-password"></div>
            <button class="k-btn k-btn--secondary">Changer le mot de passe</button>
        </form>
    </section>
</div>
<section class="k-card k-card--pad" id="appareils">
    <h2>Appareils connectés</h2>
    <p class="k-muted">Les appareils sur lesquels votre compte est ouvert. Déconnectez ceux que vous ne reconnaissez pas ou que vous n'utilisez plus : ils devront se reconnecter avec votre mot de passe.</p>
    <ul class="plain list-rows">
        <?php foreach ($devices as $d): ?>
            <li>
                <span>
                    <b><?= e($d['label']) ?></b>
                    <?php if ($d['current']): ?><span class="k-badge k-badge--today">cet appareil</span><?php endif; ?><br>
                    <span class="k-meta">
                        <?= $d['current'] ? 'actif maintenant' : 'actif ' . e(idle_label((int) $d['idle_min'])) ?>
                        · connecté depuis le <?= e(date('d/m/Y', strtotime($d['created_at']))) ?>
                        · <?= (int) $d['remember'] ? 'reste connecté 30 jours' : 'session temporaire' ?>
                    </span>
                </span>
                <?php if (!$d['current']): ?>
                    <form method="post" class="inline" data-confirm="Déconnecter cet appareil (<?= e($d['label']) ?>) ?">
                        <?= csrf_field() ?><input type="hidden" name="action" value="device_revoke"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                        <button class="k-btn k-btn--danger-o k-btn--sm"><?= icon('logout', 'sm') ?>Déconnecter</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if (count($devices) > 1): ?>
        <form method="post" data-confirm="Déconnecter tous les autres appareils ?">
            <?= csrf_field() ?><input type="hidden" name="action" value="devices_revoke_others">
            <button class="k-btn k-btn--secondary"><?= icon('logout') ?>Déconnecter tous les autres appareils</button>
        </form>
    <?php endif; ?>
</section>
<section class="k-card k-card--pad" id="apparence">
    <h2>Apparence</h2>
    <p class="k-muted">Thème clair ou sombre. « Automatique » suit le réglage de votre appareil. Ce choix est propre à cet appareil.</p>
    <div class="theme-choice" role="group" aria-label="Thème">
        <button type="button" class="k-pill" data-theme-set="auto" aria-pressed="false">Automatique</button>
        <button type="button" class="k-pill" data-theme-set="light" aria-pressed="false">Clair</button>
        <button type="button" class="k-pill" data-theme-set="dark" aria-pressed="false">Sombre</button>
    </div>
</section>
<section class="k-card k-card--pad" data-pwa-card id="application">
    <h2>Application</h2>
    <p class="k-muted">Installez Kitcho sur votre téléphone ou votre ordinateur : icône sur l'écran d'accueil, plein écran, et dernières pages disponibles même sans réseau.</p>
    <div class="k-banner k-banner--ok" data-pwa-status role="status" hidden><?= icon('check') ?><div class="k-banner__body"><b>Application installée</b>Vous utilisez déjà Kitcho en plein écran.</div></div>
    <button type="button" class="k-btn k-btn--primary" data-pwa-install hidden><?= icon('plus') ?>Installer l'application</button>
    <div data-pwa-howto>
        <h3>Comment faire</h3>
        <ul class="plain">
            <li><b>Android (Chrome)</b> : menu ⋮ → <i>Installer l'application</i> (ou le bouton ci-dessus).</li>
            <li><b>iPhone / iPad (Safari)</b> : bouton Partager → <i>Sur l'écran d'accueil</i>.</li>
            <li><b>Ordinateur (Chrome, Edge)</b> : icône d'installation dans la barre d'adresse.</li>
        </ul>
    </div>
</section>
<section class="k-card k-card--pad">
    <h2>Premiers pas</h2>
    <p class="k-muted">Revoir la liste d'étapes de mise en route sur la page Semaine.</p>
    <form method="post" action="<?= e(url('/onboarding/reset')) ?>">
        <?= csrf_field() ?>
        <button class="k-btn k-btn--secondary"><?= icon('refresh') ?>Revoir les premiers pas</button>
    </form>
</section>
<section class="k-card k-card--pad">
    <h2>Mes foyers</h2>
    <ul class="plain list-rows">
        <?php foreach ($households as $h): ?>
            <li><span><b><?= e($h['name']) ?></b>
                <span class="k-meta">· <?= (int) $h['members'] ?> <?= plural((int) $h['members'], 'membre', 'membres') ?></span></span>
                <span class="k-badge <?= $h['role'] === 'owner' ? 'k-badge--admin' : 'k-badge--member' ?>"><?= $h['role'] === 'owner' ? 'administrateur' : 'membre' ?></span></li>
        <?php endforeach; ?>
    </ul>
    <p><a class="k-btn k-btn--ghost" href="<?= e(url('/households')) ?>">Gérer mes foyers</a></p>
</section>
<section class="k-card k-card--pad">
    <h2>À propos</h2>
    <?php $ver = app_version(); ?>
    <p class="k-muted"><?= e(config('app.name', 'Kitcho')) ?> · version <b class="k-num"><?= e($ver['short']) ?></b><?= $ver['date'] ? ' · construite le ' . e(date('d/m/Y H:i', strtotime($ver['date']))) : '' ?></p>
</section>
