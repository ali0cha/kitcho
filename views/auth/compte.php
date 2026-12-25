<?= hero() ?>
<section class="k-card k-card--pad auth-card">
    <h1>Créer votre compte Kitcho</h1>
    <p class="k-help">Vous êtes connecté·e à votre compte unique (<?= e($email) ?>). Il reste à créer votre compte Kitcho.</p>
    <?php if ($invite): ?>
        <div class="k-banner k-banner--ok" role="status">
            <?= icon('home') ?><div class="k-banner__body">Vous rejoindrez automatiquement le foyer <b><?= e($invite['household_name']) ?></b>.</div>
        </div>
    <?php endif; ?>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <div class="k-field"><label class="k-label" for="name">Prénom / nom</label>
            <input class="k-input" id="name" name="name" value="<?= e($old['name']) ?>" required maxlength="100" autocomplete="name"></div>
        <?php if (!$invite): ?>
            <div class="k-field"><label class="k-label" for="household">Nom de votre foyer</label>
                <input class="k-input" id="household" name="household" value="<?= e($old['household']) ?>" maxlength="100" placeholder="Ex. : La famille Dupont">
                <p class="k-help">Facultatif. Vous pourrez inviter d'autres personnes ensuite.</p></div>
        <?php endif; ?>
        <label class="k-check"><input type="checkbox" name="accept_terms" value="1" required>
            <span>J'ai lu et j'accepte les <a href="<?= e(url('/conditions')) ?>" target="_blank" rel="noopener">conditions d'utilisation</a> et la <a href="<?= e(url('/confidentialite')) ?>" target="_blank" rel="noopener">déclaration de confidentialité</a>.</span></label>
        <button class="k-btn k-btn--primary k-btn--block">Créer mon compte</button>
    </form>
</section>
