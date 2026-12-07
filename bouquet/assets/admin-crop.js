/* Admin: pratinjau crop (geser + zoom) dan daftar pilihan produk. */
(function () {
    'use strict';

    document.querySelectorAll('[data-crop-form]').forEach(function (form) {
        var imgs = form.querySelectorAll('[data-crop-img]');
        var x = form.querySelector('[data-crop-x]');
        var y = form.querySelector('[data-crop-y]');
        var z = form.querySelector('[data-crop-zoom]');
        var file = form.querySelector('[data-crop-file]');
        var product = form.querySelector('[data-crop-product]');
        var objectUrl = null;

        function apply() {
            var px = x ? x.value : 50, py = y ? y.value : 50, pz = z ? z.value : 1;
            imgs.forEach(function (img) {
                img.style.objectPosition = px + '% ' + py + '%';
                img.style.transformOrigin = px + '% ' + py + '%';
                img.style.transform = 'scale(' + pz + ')';
            });
            var ox = form.querySelector('[data-out="pos_x"]');
            var oy = form.querySelector('[data-out="pos_y"]');
            var oz = form.querySelector('[data-out="zoom"]');
            if (ox) { ox.textContent = px + '%'; }
            if (oy) { oy.textContent = py + '%'; }
            if (oz) { oz.textContent = Number(pz).toFixed(2) + '×'; }
        }
        function setSrc(src) {
            imgs.forEach(function (img) { img.src = src; });
        }
        [x, y, z].forEach(function (el) { if (el) { el.addEventListener('input', apply); } });

        if (file) {
            file.addEventListener('change', function () {
                if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
                var f = file.files && file.files[0];
                if (f) {
                    objectUrl = URL.createObjectURL(f);
                    setSrc(objectUrl);
                    if (product) { product.value = ''; }
                }
            });
        }
        if (product) {
            product.addEventListener('change', function () {
                var opt = product.options[product.selectedIndex];
                if (opt && opt.getAttribute('data-src')) {
                    setSrc(opt.getAttribute('data-src'));
                    if (file) { file.value = ''; }
                }
            });
        }
        apply();
    });

    var pick = document.querySelector('[data-pick]');
    if (pick) {
        var items = pick.querySelectorAll('[data-pick-item]');
        var search = pick.querySelector('[data-pick-search]');
        var count = pick.querySelector('[data-pick-count]');
        var MAX = 12;
        function refresh() {
            var n = pick.querySelectorAll('input[type="checkbox"]:checked').length;
            if (count) { count.textContent = n; }
            items.forEach(function (it) {
                var box = it.querySelector('input');
                box.disabled = !box.checked && n >= MAX;
            });
        }
        pick.addEventListener('change', refresh);
        if (search) {
            search.addEventListener('input', function () {
                var q = search.value.trim().toLowerCase();
                items.forEach(function (it) {
                    it.hidden = q !== '' && it.getAttribute('data-name').indexOf(q) === -1;
                });
            });
        }
        refresh();
    }

    // Foto tambahan produk: batasi jumlah file yang dipilih.
    document.querySelectorAll('input[type="file"][data-max-files]').forEach(function (input) {
        var max = parseInt(input.getAttribute('data-max-files'), 10);
        input.addEventListener('change', function () {
            if (input.files && input.files.length > max) {
                window.alert('Maksimal ' + max + ' foto lagi untuk produk ini. Kurangi pilihan fotomu.');
                input.value = '';
            }
        });
    });
})();
