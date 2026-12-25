<?php if (compte_enabled()): ?>
    <form method="get" action="<?= e(url('/compte/login')) ?>" class="stack">
        <button class="k-btn k-btn--secondary k-btn--block">Continuer avec mon compte</button>
        <label class="k-check"><input type="checkbox" name="remember" value="1" checked>Se souvenir de moi pendant 30 jours</label>
    </form>
    <?php if (compte_password_login()): ?><p class="k-help center">ou avec un mot de passe Kitcho :</p><?php endif; ?>
<?php endif; ?>
