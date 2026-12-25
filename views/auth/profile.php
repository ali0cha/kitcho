<a class="k-btn k-btn--ghost k-btn--sm back-link" href="<?= e(url('/week')) ?>"><?= icon('left', 'sm') ?>Retour</a>
<div class="page-head">
    <h1 class="page-title">Mon profil</h1>
    <form method="post" action="<?= e(url('/logout')) ?>" class="inline">
        <?= csrf_field() ?>
        <button class="k-btn k-btn--secondary k-btn--sm"><?= icon('logout', 'sm') ?>Se déconnecter</button>
    </form>
</div>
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
    <?php if ($linked): ?>
    <section class="k-card k-card--pad" id="compte">
        <h2>Compte unique</h2>
        <p class="k-help">Ce compte est rattaché : le mot de passe et la sécurité se gèrent sur le compte unique.</p>
        <p><a class="k-btn k-btn--secondary" href="<?= e(rtrim((string) config('compte.issuer'), '/') . '/compte') ?>">Gérer mon compte unique</a></p>
    </section>
    <?php elseif (compte_password_login()): ?>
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
    <?php endif; ?>
</div>
<?php if (compte_enabled() && !$linked): ?>
<section class="k-card k-card--pad" id="compte">
    <h2>Compte unique</h2>
    <p class="k-help">Rattachez ce compte pour vous connecter avec votre compte unique. Son mot de passe Kitcho ne servira plus.</p>
    <form method="post" action="<?= e(url('/compte/link')) ?>">
        <?= csrf_field() ?>
        <button class="k-btn k-btn--secondary">Rattacher mon compte unique</button>
    </form>
</section>
<?php endif; ?>
<div class="grid-2">
<section class="k-card k-card--pad" id="apparence">
    <h2>Apparence</h2>
    <p class="k-help">« Automatique » suit le réglage de l'appareil. Choix propre à cet appareil.</p>
    <div class="theme-choice" role="group" aria-label="Thème">
        <button type="button" class="k-pill" data-theme-set="auto" aria-pressed="false">Automatique</button>
        <button type="button" class="k-pill" data-theme-set="light" aria-pressed="false">Clair</button>
        <button type="button" class="k-pill" data-theme-set="dark" aria-pressed="false">Sombre</button>
    </div>
</section>
<section class="k-card k-card--pad" data-pwa-card id="application">
    <h2>Application</h2>
    <p class="k-help">Une icône sur l'écran d'accueil, et les dernières pages consultées même sans réseau.</p>
    <div class="k-banner k-banner--ok" data-pwa-status role="status" hidden><?= icon('check') ?><div class="k-banner__body"><b>Application installée</b>Vous utilisez déjà Kitcho en plein écran.</div></div>
    <button type="button" class="k-btn k-btn--primary" data-pwa-install hidden><?= icon('plus') ?>Installer l'application</button>
    <div data-pwa-howto>
        <ul class="plain pwa-howto">
            <li><b>Android (Chrome)</b> : menu ⋮ → <i>Installer l'application</i> (ou le bouton ci-dessus).</li>
            <li><b>iPhone / iPad (Safari)</b> : bouton Partager → <i>Sur l'écran d'accueil</i>.</li>
            <li><b>Ordinateur (Chrome, Edge)</b> : icône d'installation dans la barre d'adresse.</li>
        </ul>
    </div>
</section>
</div>
<section class="k-card k-card--pad" id="appareils">
    <h2>Appareils connectés</h2>
    <p class="k-help">Déconnectez ceux que vous ne reconnaissez pas : ils devront redonner le mot de passe.</p>
    <?php
    usort($devices, fn($a, $b) => (int) $b['current'] <=> (int) $a['current']);   // cet appareil d'abord
    $shown = array_slice($devices, 0, 3);
    $more = array_slice($devices, 3);
    ?>
    <?php foreach (['shown' => $shown, 'more' => $more] as $group => $list): if (!$list) { continue; } ?>
    <?php if ($group === 'more'): ?><details class="devices-more"><summary><?= count($more) ?> <?= plural(count($more), 'autre appareil', 'autres appareils') ?><?= icon('down', 'sm') ?></summary><?php endif; ?>
    <ul class="plain list-rows">
        <?php foreach ($list as $d): ?>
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
                        <button class="k-btn k-btn--ghost k-btn--sm"><?= icon('logout', 'sm') ?>Déconnecter</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($group === 'more'): ?></details><?php endif; ?>
    <?php endforeach; ?>
    <?php if (count($devices) > 1): ?>
        <form method="post" data-confirm="Déconnecter tous les autres appareils ?">
            <?= csrf_field() ?><input type="hidden" name="action" value="devices_revoke_others">
            <button class="k-btn k-btn--secondary k-btn--sm"><?= icon('logout', 'sm') ?>Déconnecter tous les autres</button>
        </form>
    <?php endif; ?>
</section>
<section class="k-card k-card--pad" id="aide">
    <h2>Aide</h2>
    <p class="k-help">Le guide explique chaque écran pas à pas, avec des illustrations, et répond aux questions courantes.</p>
    <p><a class="k-btn k-btn--secondary" href="<?= e(url('/guide')) ?>"><?= icon('book', 'sm') ?>Ouvrir le guide d'utilisation</a></p>
    <p class="k-help"><a href="<?= e(url('/confidentialite')) ?>">Confidentialité</a> · <a href="<?= e(url('/conditions')) ?>">Conditions d'utilisation</a></p>
</section>
<div class="grid-2">
<section class="k-card k-card--pad">
    <h2>Mes foyers</h2>
    <ul class="plain list-rows">
        <?php foreach ($households as $h): ?>
            <li><span><b><?= e($h['name']) ?></b>
                <span class="k-meta">· <?= (int) $h['members'] ?> <?= plural((int) $h['members'], 'membre', 'membres') ?></span></span>
                <span class="k-badge <?= $h['role'] === 'owner' ? 'k-badge--admin' : 'k-badge--member' ?>"><?= $h['role'] === 'owner' ? 'administrateur' : 'membre' ?></span></li>
        <?php endforeach; ?>
    </ul>
    <p><a class="k-btn k-btn--ghost k-btn--sm" href="<?= e(url('/households')) ?>">Gérer mes foyers</a></p>
</section>
<section class="k-card k-card--pad">
    <h2>Premiers pas</h2>
    <p class="k-help">Réafficher la mise en route sur la page Semaine.</p>
    <form method="post" action="<?= e(url('/onboarding/reset')) ?>">
        <?= csrf_field() ?>
        <button class="k-btn k-btn--secondary k-btn--sm"><?= icon('refresh', 'sm') ?>Revoir les premiers pas</button>
    </form>
</section>
</div>
<footer class="profile-about k-meta">
    <?php $ver = app_version(); ?>
    <p><?= e(config('app.name', 'Kitcho')) ?> · version <b class="k-num"><?= e($ver['short']) ?></b><?= $ver['date'] ? ' · construite le ' . e(date('d/m/Y H:i', strtotime($ver['date']))) : '' ?></p>
</footer>
