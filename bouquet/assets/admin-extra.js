/* Admin: label kolom untuk tabel yang berubah jadi kartu di HP. */
(function () {
    'use strict';
    document.querySelectorAll('.admin-table').forEach(function (table) {
        var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
        if (!heads.length) { return; }
        table.querySelectorAll('tbody tr').forEach(function (tr) {
            Array.prototype.forEach.call(tr.children, function (td, i) {
                if (td.tagName === 'TD' && !td.hasAttribute('data-label') && heads[i]) {
                    td.setAttribute('data-label', heads[i]);
                }
            });
        });
    });
})();

/* Form produk: tinggi buket -> ukuran di panduan (Petite, Signature, Grand). */
(function () {
    'use strict';
    var hint = document.querySelector('[data-tier-hint]');
    var input = document.querySelector('input[name="tinggi_cm"]');
    if (!hint || !input) { return; }
    var tiers = [];
    try { tiers = JSON.parse(hint.getAttribute('data-tiers') || '[]'); } catch (e) { tiers = []; }
    function match(cm) {
        for (var i = 0; i < tiers.length; i++) {
            var t = tiers[i], min = t.min, max = t.max;
            if (min === null && max !== null && cm < max) { return t; }
            if (min !== null && max !== null && cm >= min && cm <= max) { return t; }
            if (min !== null && max === null && cm > min) { return t; }
        }
        return null;
    }
    function update() {
        var cm = parseFloat(String(input.value).replace(',', '.'));
        hint.textContent = '';
        if (isNaN(cm) || cm <= 0) { hint.textContent = 'Isi tinggi untuk melihat ukurannya di panduan (Petite, Signature, Grand).'; return; }
        var t = match(cm);
        hint.appendChild(document.createTextNode('Tinggi ' + String(cm).replace('.', ',') + ' cm → '));
        if (t) {
            var s = document.createElement('strong'); s.textContent = 'ukuran ' + t.name;
            hint.appendChild(s); hint.appendChild(document.createTextNode(' di panduan ukuran.'));
        } else { hint.appendChild(document.createTextNode('belum masuk kisaran ukuran mana pun di panduan.')); }
    }
    input.addEventListener('input', update);
})();
