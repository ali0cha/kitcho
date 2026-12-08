(function () {
    'use strict';
    // Guide : filtre de la FAQ. Chaque question est un <details data-faq-item> ; les titres de groupe se masquent seuls.
    var input = document.querySelector('[data-faq-filter]');
    var root = document.querySelector('[data-faq]');
    if (!input || !root) return;
    var items = Array.prototype.slice.call(root.querySelectorAll('[data-faq-item]'));
    var groups = Array.prototype.slice.call(root.querySelectorAll('[data-faq-group]'));
    var empty = root.querySelector('[data-faq-empty]');

    function norm(s) {
        s = String(s || '').toLowerCase();
        return s.normalize ? s.normalize('NFD').replace(/[̀-ͯ]/g, '') : s;
    }
    var texts = items.map(function (d) { return norm(d.textContent); });

    function apply() {
        var terms = norm(input.value).split(/\s+/).filter(Boolean);
        var shown = 0;
        items.forEach(function (d, i) {
            var ok = terms.every(function (t) { return texts[i].indexOf(t) !== -1; });
            d.hidden = !ok;
            if (ok) shown++;
            if (terms.length && ok) d.open = true; else if (!terms.length) d.open = false;
        });
        groups.forEach(function (g) {
            var n = g.nextElementSibling, any = false;
            while (n && n.hasAttribute('data-faq-item')) { if (!n.hidden) any = true; n = n.nextElementSibling; }
            g.hidden = !any;
        });
        if (empty) empty.hidden = shown !== 0;
    }
    input.addEventListener('input', apply);

    // Lien direct vers une question : on ouvre la section de la FAQ qui contient l'ancre.
    if (location.hash) {
        var t = document.getElementById(decodeURIComponent(location.hash.slice(1)));
        if (t && t.closest) { var d = t.closest('details'); if (d) d.open = true; }
    }
})();
