<?php
// Mention de droits, discrète : « © 2026 aliocha.xyz » (puis « 2026–année en cours » à partir de 2027), avec les pages juridiques.
$since = 2026;
$year = (int) date('Y');
?>
<p class="k-copy">© <?= $year > $since ? $since . '–' . $year : $since ?> <a href="https://aliocha.xyz" rel="author noopener" target="_blank">aliocha.xyz</a>
    <span aria-hidden="true">·</span> <a href="<?= e(url('/confidentialite')) ?>">Confidentialité</a>
    <span aria-hidden="true">·</span> <a href="<?= e(url('/conditions')) ?>">Conditions</a></p>
