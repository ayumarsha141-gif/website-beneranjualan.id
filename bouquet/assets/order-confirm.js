/* Admin: salin teks konfirmasi pesanan, gambar QRIS, dan format Joki Kurir. */
(function () {
    'use strict';
    var boxes = document.querySelectorAll('[data-confirm-box]');
    if (!boxes.length) { return; }

    var canImage = !!(window.ClipboardItem && navigator.clipboard && navigator.clipboard.write);

    function toPng(blob) {
        if (blob.type === 'image/png') { return Promise.resolve(blob); }
        return new Promise(function (resolve, reject) {
            var img = new Image();
            var url = URL.createObjectURL(blob);
            img.onload = function () {
                var c = document.createElement('canvas');
                c.width = img.naturalWidth; c.height = img.naturalHeight;
                c.getContext('2d').drawImage(img, 0, 0);
                URL.revokeObjectURL(url);
                c.toBlob(function (b) { b ? resolve(b) : reject(new Error('png')); }, 'image/png');
            };
            img.onerror = reject;
            img.src = url;
        });
    }

    boxes.forEach(function (box) {
        var area = box.querySelector('[data-confirm-text]');
        var statusEl = box.querySelector('[data-confirm-status]');
        if (!area || !statusEl) { return; }
        var qrisUrl = box.getAttribute('data-qris') || '';
        var wa = box.getAttribute('data-wa') || '';
        var copySuccessMsg = box.getAttribute('data-copy-label') || 'Teks konfirmasi tersalin.';

        function say(msg, bad) {
            statusEl.textContent = msg;
            statusEl.style.color = bad ? '#a34753' : '#315846';
        }
        function fallbackCopy(text) {
            area.focus(); area.select();
            try { return document.execCommand('copy'); } catch (e) { return false; }
        }
        function copyText() {
            var text = area.value;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                return navigator.clipboard.writeText(text).then(function () { return true; }, function () { return fallbackCopy(text); });
            }
            return Promise.resolve(fallbackCopy(text));
        }
        function loadQris() {
            return fetch(qrisUrl, { credentials: 'same-origin' }).then(function (r) { return r.blob(); }).then(toPng);
        }

        var bText = box.querySelector('[data-copy-text]');
        var bBoth = box.querySelector('[data-copy-both]');
        var bQris = box.querySelector('[data-copy-qris]');
        var bWa = box.querySelector('[data-open-wa]');

        if (bText) { bText.addEventListener('click', function () {
            copyText().then(function (ok) { say(ok ? copySuccessMsg : 'Gagal menyalin. Blok teks lalu salin manual.', !ok); });
        }); }
        if (bQris) { bQris.addEventListener('click', function () {
            if (!canImage) { say('Browser ini belum bisa menyalin gambar. Pakai tombol Unduh QRIS.', true); return; }
            loadQris().then(function (png) { return navigator.clipboard.write([new ClipboardItem({ 'image/png': png })]); })
                .then(function () { say('Gambar QRIS tersalin. Tempel di chat WhatsApp.'); })
                .catch(function () { say('Gagal menyalin gambar. Pakai tombol Unduh QRIS.', true); });
        }); }
        if (bBoth) { bBoth.addEventListener('click', function () {
            if (!canImage) { copyText().then(function () { say('Browser ini tidak bisa menyalin gambar; teks tersalin. Unduh QRIS lalu lampirkan.', true); }); return; }
            loadQris().then(function (png) {
                return navigator.clipboard.write([new ClipboardItem({
                    'text/plain': new Blob([area.value], { type: 'text/plain' }),
                    'image/png': png
                })]);
            }).then(function () { say('Teks + QRIS tersalin. Jika yang tertempel hanya gambar, tempel teksnya lewat "Salin teks".'); })
              .catch(function () { copyText().then(function () { say('Gagal menyalin keduanya; teks tersalin. Salin gambar QRIS lewat tombol terpisah.', true); }); });
        }); }
        if (bWa) { bWa.addEventListener('click', function () {
            if (!wa) { say('Nomor pelanggan tidak terbaca.', true); return; }
            window.open('https://wa.me/' + wa + '?text=' + encodeURIComponent(area.value), '_blank', 'noopener');
            say(qrisUrl ? 'WhatsApp dibuka dengan teks terisi. Salin gambar QRIS lalu tempel di chat.' : 'WhatsApp dibuka dengan teks terisi.');
        }); }
    });
})();
