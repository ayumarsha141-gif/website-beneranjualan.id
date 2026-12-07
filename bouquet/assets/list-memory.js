/* Ingat posisi terakhir di halaman daftar (katalog, daftar produk/pesanan admin).
   Klik item -> buka detail -> tombol "Kembali" membawa ke halaman daftar yang sama
   (halaman ke-berapa, filter, pencarian) dan menggulir ke posisi terakhir. */
(function () {
    'use strict';
    var KEY = 'bwListMemory';
    var RESTORE = 'bwListRestore';
    var SHOP_LISTS = ['katalog.php'];
    var ADMIN_LISTS = ['produk.php', 'pesanan.php', 'pelanggan.php', 'inventaris.php', 'testimoni.php'];

    function base(pathname) {
        var parts = pathname.split('/');
        return parts[parts.length - 1] || '';
    }
    function inAdmin(pathname) { return pathname.indexOf('/admin/') !== -1; }
    function familyOf(loc) { return (inAdmin(loc.pathname) ? 'admin:' : 'shop:') + base(loc.pathname); }
    function read(k) { try { return JSON.parse(sessionStorage.getItem(k) || 'null'); } catch (e) { return null; } }
    function write(k, v) { try { sessionStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* abaikan */ } }

    var here = familyOf(window.location);
    var isList = (inAdmin(window.location.pathname) ? ADMIN_LISTS : SHOP_LISTS).indexOf(base(window.location.pathname)) !== -1;

    // 1) Di halaman daftar: simpan posisi saat pindah ke halaman lain.
    if (isList) {
        document.addEventListener('click', function (ev) {
            var a = ev.target.closest && ev.target.closest('a[href]');
            if (!a || a.target === '_blank' || ev.defaultPrevented) { return; }
            var url;
            try { url = new URL(a.href, window.location.href); } catch (e) { return; }
            if (url.origin !== window.location.origin) { return; }
            if (url.pathname === window.location.pathname) { return; } // paginasi/filter di halaman yang sama
            write(KEY, { family: here, url: window.location.href, y: window.pageYOffset, t: Date.now() });
        }, true);

        // Pulihkan posisi bila baru kembali dari detail.
        var rs = read(RESTORE);
        if (rs && rs.url === window.location.href) {
            try { sessionStorage.removeItem(RESTORE); } catch (e) { /* abaikan */ }
            if ('scrollRestoration' in history) { history.scrollRestoration = 'manual'; }
            var go = function () { window.scrollTo(0, rs.y || 0); };
            go();
            window.addEventListener('load', go);
            setTimeout(go, 250);
        }
    }

    // 2) Di halaman detail: tombol kembali memakai daftar terakhir.
    var mem = read(KEY);
    document.querySelectorAll('[data-back-to-list]').forEach(function (link) {
        var want = link.getAttribute('data-back-to-list'); // mis. "katalog.php"
        if (!mem || !mem.url) { return; }
        var memBase = base(new URL(mem.url).pathname);
        if (memBase !== want) { return; }
        link.setAttribute('href', mem.url);
        link.addEventListener('click', function () {
            write(RESTORE, { url: mem.url, y: mem.y });
        });
    });
})();
