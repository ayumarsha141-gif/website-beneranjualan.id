/* Tab "Pilihan produk" di beranda: tampilkan satu panel per kategori. */
(function () {
    'use strict';
    document.querySelectorAll('[data-bw-tabs]').forEach(function (root) {
        var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
        var panels = Array.prototype.slice.call(root.querySelectorAll('[role="tabpanel"]'));
        if (!tabs.length || !panels.length) { return; }

        function select(tab) {
            tabs.forEach(function (t) {
                var active = t === tab;
                t.setAttribute('aria-selected', active ? 'true' : 'false');
                t.setAttribute('tabindex', active ? '0' : '-1');
            });
            panels.forEach(function (p) {
                p.hidden = p.id !== tab.getAttribute('aria-controls');
            });
        }

        tabs.forEach(function (tab, i) {
            tab.addEventListener('click', function () { select(tab); });
            tab.addEventListener('keydown', function (ev) {
                var next = null;
                if (ev.key === 'ArrowRight') { next = tabs[(i + 1) % tabs.length]; }
                if (ev.key === 'ArrowLeft') { next = tabs[(i - 1 + tabs.length) % tabs.length]; }
                if (next) { ev.preventDefault(); next.focus(); select(next); }
            });
        });
    });
})();

/* Baris geser (produk terbaru / rail momen): tombol kiri-kanan. */
(function () {
    'use strict';
    document.querySelectorAll('[data-bw-row]').forEach(function (wrap) {
        var track = wrap.querySelector('[data-row-track]');
        var prev = wrap.querySelector('[data-row-prev]');
        var next = wrap.querySelector('[data-row-next]');
        var status = wrap.querySelector('[data-row-status]');
        if (!track || !prev || !next) { return; }

        var frame = 0;
        var settleTimer = 0;
        var announcedIndex = 0;
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function nearestIndex() {
            var items = Array.prototype.slice.call(track.children);
            if (!items.length) { return 0; }
            var center = track.getBoundingClientRect().left + track.clientWidth / 2;
            return items.reduce(function (best, item, index) {
                var rect = item.getBoundingClientRect();
                var distance = Math.abs(rect.left + rect.width / 2 - center);
                return distance < best.distance ? { index: index, distance: distance } : best;
            }, { index: 0, distance: Infinity }).index;
        }

        function updateState() {
            prev.setAttribute('aria-disabled', track.scrollLeft < 8 ? 'true' : 'false');
            next.setAttribute('aria-disabled', track.scrollLeft + track.clientWidth >= track.scrollWidth - 8 ? 'true' : 'false');
        }

        function announceSettled() {
            var index = nearestIndex();
            if (status && index !== announcedIndex) {
                status.textContent = 'Produk ' + (index + 1) + ' dari ' + track.children.length;
                announcedIndex = index;
            }
            updateState();
        }

        function onScroll() {
            if (!frame) {
                frame = window.requestAnimationFrame(function () {
                    frame = 0;
                    updateState();
                });
            }
            if (!('onscrollend' in track)) {
                window.clearTimeout(settleTimer);
                settleTimer = window.setTimeout(announceSettled, 180);
            }
        }

        function step(dir) {
            var control = dir < 0 ? prev : next;
            if (control.getAttribute('aria-disabled') === 'true') { return; }
            var item = track.firstElementChild;
            var gap = parseFloat(window.getComputedStyle(track).columnGap) || 22;
            var w = item ? item.getBoundingClientRect().width + gap : track.clientWidth * 0.8;
            track.scrollBy({ left: dir * w * 2, behavior: reduceMotion ? 'auto' : 'smooth' });
        }
        prev.addEventListener('click', function () { step(-1); });
        next.addEventListener('click', function () { step(1); });
        track.addEventListener('scroll', onScroll, { passive: true });
        if ('onscrollend' in track) { track.addEventListener('scrollend', announceSettled); }
        window.addEventListener('resize', updateState, { passive: true });
        if ('ResizeObserver' in window) { new ResizeObserver(updateState).observe(track); }
        announcedIndex = nearestIndex();
        updateState();
    });
})();

/* Hero video: hormati "reduced motion" + tombol jeda/putar. */
(function () {
    'use strict';
    var video = document.querySelector('[data-hero-video]');
    var toggle = document.querySelector('[data-hero-toggle]');
    if (!video || !toggle) { return; }
    var label = toggle.querySelector('[data-hero-toggle-label]');

    function sync() {
        var paused = video.paused;
        toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
        toggle.setAttribute('aria-label', paused ? 'Putar video latar' : 'Jeda video latar');
        if (label) { label.textContent = paused ? 'Putar' : 'Jeda'; }
    }
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        video.removeAttribute('autoplay');
        video.pause();
    }
    toggle.addEventListener('click', function () {
        if (video.paused) { var p = video.play(); if (p && p.catch) { p.catch(function () {}); } }
        else { video.pause(); }
    });
    video.addEventListener('play', sync);
    video.addEventListener('pause', sync);
    sync();
})();

/* Saran pencarian: ketik "su" -> muncul produk yang cocok, tinggal klik.
   Berlaku untuk kolom cari di header, menu HP, dan filter katalog.
   Tidak ada pengiriman form / muat ulang halaman saat mengetik. */
(function () {
    'use strict';
    if (!window.fetch) { return; }
    var headerForm = document.querySelector('.header-search');
    var base = headerForm ? headerForm.getAttribute('action') : '';
    var endpoint = base.replace(/katalog\.php.*$/, 'cari_saran.php');
    if (!endpoint) { return; }

    var inputs = document.querySelectorAll('.header-search input[type="search"], .drawer-search input[type="search"], .mobile-search input[type="search"], input[data-suggest]');
    inputs.forEach(function (input, index) {
        var host = input.closest('.header-search, .drawer-search, .mobile-search') || input.parentElement;
        host.classList.add('bw-suggest-host');
        var list = document.createElement('ul');
        var listId = 'bwSuggest' + index;
        list.className = 'bw-suggest';
        list.id = listId;
        list.setAttribute('role', 'listbox');
        list.hidden = true;
        host.appendChild(list);
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-controls', listId);
        input.setAttribute('aria-expanded', 'false');

        var timer = null, controller = null, active = -1, lastQuery = '';

        /* Jalankan fn tanpa menggeser posisi scroll halaman / panel menu (mencegah layar
           loncat ke atas tiap kali daftar saran diganti). */
        function keepScroll(fn) {
            var root = document.documentElement;
            var y = window.pageYOffset;
            var saved = [];
            for (var el = input.parentElement; el && el !== root; el = el.parentElement) {
                if (el.scrollHeight > el.clientHeight && /(auto|scroll)/.test(window.getComputedStyle(el).overflowY)) {
                    saved.push([el, el.scrollTop]);
                }
            }
            fn();
            var prev = root.style.scrollBehavior;
            root.style.scrollBehavior = 'auto';
            if (window.pageYOffset !== y) { window.scrollTo(0, y); }
            saved.forEach(function (p) { if (p[0].scrollTop !== p[1]) { p[0].scrollTop = p[1]; } });
            root.style.scrollBehavior = prev;
        }

        function close() {
            keepScroll(function () {
                list.hidden = true;
                input.setAttribute('aria-expanded', 'false');
                input.removeAttribute('aria-activedescendant');
                active = -1;
            });
        }
        function options() { return list.querySelectorAll('a[role="option"]'); }
        function highlight(i) {
            var opts = options();
            if (!opts.length) { return; }
            active = (i + opts.length) % opts.length;
            opts.forEach(function (o, n) { o.setAttribute('aria-selected', n === active ? 'true' : 'false'); });
            input.setAttribute('aria-activedescendant', opts[active].id);
        }
        function render(results, query) {
            var frag = document.createDocumentFragment();
            if (!results.length) {
                var empty = document.createElement('li');
                empty.className = 'bw-suggest-empty';
                empty.textContent = 'Tidak ada buket yang cocok dengan "' + query + '".';
                frag.appendChild(empty);
            } else {
                results.forEach(function (r) {
                    var li = document.createElement('li');
                    var a = document.createElement('a');
                    a.href = r.url;
                    a.id = listId + 'Option' + frag.childNodes.length;
                    a.setAttribute('role', 'option');
                    a.setAttribute('aria-selected', 'false');
                    var img = document.createElement('img');
                    img.src = r.gambar; img.alt = ''; img.width = 44; img.height = 54; img.loading = 'lazy';
                    var box = document.createElement('span');
                    var strong = document.createElement('strong');
                    strong.textContent = r.nama;
                    var small = document.createElement('small');
                    small.textContent = r.kategori + ' · ' + r.harga;
                    box.appendChild(strong); box.appendChild(small);
                    a.appendChild(img); a.appendChild(box);
                    li.appendChild(a);
                    frag.appendChild(li);
                });
            }
            /* Ganti isi daftar sekaligus (tanpa dikosongkan dulu) supaya tinggi halaman tidak berkedip. */
            keepScroll(function () {
                if (list.replaceChildren) { list.replaceChildren(frag); }
                else { list.innerHTML = ''; list.appendChild(frag); }
                list.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                input.removeAttribute('aria-activedescendant');
                active = -1;
            });
        }
        function search() {
            var q = input.value.trim();
            if (q.length < 1) { close(); lastQuery = ''; return; }
            if (q === lastQuery && !list.hidden) { return; }
            lastQuery = q;
            if (controller) { controller.abort(); }
            controller = window.AbortController ? new AbortController() : null;
            fetch(endpoint + '?q=' + encodeURIComponent(q), {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
                signal: controller ? controller.signal : undefined
            }).then(function (r) { return r.json(); })
              .then(function (data) { if (input.value.trim() === q) { render(data.results || [], q); } })
              .catch(function () {});
        }

        input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 180); });
        input.addEventListener('focus', function () { if (input.value.trim()) { search(); } });
        input.addEventListener('keydown', function (ev) {
            if (list.hidden) { return; }
            if (ev.key === 'ArrowDown') { ev.preventDefault(); highlight(active + 1); }
            else if (ev.key === 'ArrowUp') { ev.preventDefault(); highlight(active - 1); }
            else if (ev.key === 'Escape') { close(); }
            else if (ev.key === 'Enter' && active >= 0) {
                var opts = options();
                if (opts[active]) { ev.preventDefault(); window.location.href = opts[active].href; }
            }
        });
        document.addEventListener('click', function (ev) { if (!host.contains(ev.target)) { close(); } });
    });
})();

/* Koleksi kami: tampil satu baris saja. Produk lainnya lewat tombol "Lihat semua". */
(function () {
    'use strict';
    document.querySelectorAll('[data-collapsible]').forEach(function (panel) {
        var grid = panel.querySelector('.bw-grid');
        if (grid) { grid.classList.add('is-collapsed'); }
    });
})();

/* Filter katalog: langsung berlaku saat memilih (tanpa tombol "Terapkan"),
   pilihan harga cepat, dan penulisan harga fleksibel (50rb, 50k, 1,5jt). */
(function () {
    'use strict';
    var form = document.querySelector('[data-auto-filter]');
    if (!form) { return; }

    function parsePrice(raw) {
        var s = String(raw || '').toLowerCase().replace(/rp\.?|\s+/g, '');
        if (!s) { return ''; }
        var mult = 1;
        if (/(juta|jt)$/.test(s)) { mult = 1000000; s = s.replace(/(juta|jt)$/, ''); }
        else if (/(ribu|rb|k)$/.test(s)) { mult = 1000; s = s.replace(/(ribu|rb|k)$/, ''); }
        if (!s || !/^[0-9.,]+$/.test(s)) { return ''; }
        if (mult > 1) {
            s = s.replace(',', '.');
            if ((s.match(/\./g) || []).length > 1) { s = s.replace(/\./g, ''); }
            return String(Math.round(parseFloat(s) * mult));
        }
        return s.replace(/\D+/g, '');
    }
    function submit() {
        if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
    }

    form.classList.add('js-auto');
    var minI = form.querySelector('[name="min"]');
    var maxI = form.querySelector('[name="max"]');

    // Radio, centang, dan urutan: terapkan langsung.
    form.addEventListener('change', function (ev) {
        var t = ev.target;
        if (t.matches('input[type="radio"], input[type="checkbox"], select')) { submit(); }
    });
    // Harga: normalkan lalu terapkan saat selesai mengetik (keluar kolom / Enter).
    [minI, maxI].forEach(function (input) {
        if (!input) { return; }
        var before = input.value;
        input.addEventListener('focus', function () { before = input.value; });
        input.addEventListener('change', function () {
            input.value = parsePrice(input.value);
            if (input.value !== before) { submit(); }
        });
        input.addEventListener('keydown', function (ev) {
            if (ev.key === 'Enter') { input.value = parsePrice(input.value); }
        });
    });
    form.addEventListener('submit', function () {
        if (minI) { minI.value = parsePrice(minI.value); }
        if (maxI) { maxI.value = parsePrice(maxI.value); }
    });
    // Pilihan cepat harga.
    form.querySelectorAll('.price-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (minI) { minI.value = chip.getAttribute('data-price-min') || ''; }
            if (maxI) { maxI.value = chip.getAttribute('data-price-max') || ''; }
            submit();
        });
    });
})();

/* Panduan ukuran: pilih ukuran, animasi lucu, hati melayang. */
(function () {
    'use strict';
    var root = document.querySelector('[data-size-guide]');
    if (!root) { return; }
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var figures = Array.prototype.slice.call(root.querySelectorAll('.sg-figure'));
    var info = root.querySelector('[data-sg-info]');

    function select(fig, announce) {
        figures.forEach(function (f) {
            var on = f === fig;
            f.classList.toggle('is-active', on);
            f.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        var name = fig.getAttribute('data-name');
        var range = fig.getAttribute('data-range');
        var desc = fig.getAttribute('data-desc');
        info.textContent = '';
        var strong = document.createElement('strong');
        strong.textContent = name;
        info.appendChild(strong);
        info.appendChild(document.createTextNode(range ? ' · Tinggi ' + range : ''));
        if (desc) { info.appendChild(document.createTextNode(' · ' + desc)); }
        if (announce) { bump(fig); }
    }
    function bump(fig) {
        if (reduce) { return; }
        fig.classList.remove('is-bump');
        void fig.offsetWidth;
        fig.classList.add('is-bump');
        for (var i = 0; i < 4; i++) { heart(fig, i); }
    }
    function heart(fig, i) {
        var h = document.createElement('span');
        h.className = 'sg-heart';
        h.setAttribute('aria-hidden', 'true');
        h.textContent = i % 2 ? '♥' : '✦';
        h.style.left = (20 + Math.random() * 60) + '%';
        h.style.setProperty('--dx', (Math.random() * 40 - 20).toFixed(0) + 'px');
        h.style.animationDelay = (i * 70) + 'ms';
        fig.appendChild(h);
        setTimeout(function () { if (h.parentNode) { h.parentNode.removeChild(h); } }, 1400);
    }

    figures.forEach(function (fig) {
        fig.addEventListener('click', function () { select(fig, true); });
    });

    // Tautan dari halaman produk: ?ukuran=32 menyorot ukuran yang cocok.
    var wanted = parseFloat(new URLSearchParams(window.location.search).get('ukuran'));
    var start = figures.filter(function (f) { return f.classList.contains('is-active'); })[0] || figures[0];
    if (!isNaN(wanted)) {
        figures.forEach(function (f) {
            var min = f.getAttribute('data-min') === '' ? null : parseFloat(f.getAttribute('data-min'));
            var max = f.getAttribute('data-max') === '' ? null : parseFloat(f.getAttribute('data-max'));
            var hit = (min === null && max !== null && wanted < max) ||
                      (min !== null && max !== null && wanted >= min && wanted <= max) ||
                      (min !== null && max === null && wanted > min);
            if (hit) { start = f; }
        });
    }
    select(start, false);

    if (reduce || !('IntersectionObserver' in window)) {
        root.classList.add('is-in');
    } else {
        var io = new IntersectionObserver(function (entries) {
            if (entries.some(function (e) { return e.isIntersecting; })) {
                io.disconnect();
                root.classList.add('is-in');
                setTimeout(function () { bump(start); }, 700);
            }
        }, { threshold: 0.3 });
        io.observe(root);
    }
})();
