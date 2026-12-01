// public/js/about.js
// Halaman Tentang ikut berubah otomatis saat admin menyimpan Pengaturan Akun & Toko.
// Cara kerja: tiap beberapa detik minta data terbaru ke /about/info (JSON), lalu perbarui teks & peta
// hanya bila ada yang berubah. Berhenti saat tab disembunyikan dan langsung cek lagi saat tab dibuka.
(function () {
    var script = document.currentScript;
    var url = script && script.dataset.infoUrl;
    if (!url) return;

    var INTERVAL = 5000; // ms
    var timer = null;
    var busy = false;

    function all(sel) { return document.querySelectorAll(sel); }
    function setText(sel, text) {
        all(sel).forEach(function (el) { if (el.textContent !== text) el.textContent = text; });
    }

    function apply(d) {
        setText('[data-store-name]', d.storeName);
        document.title = 'Tentang Kami - ' + d.storeName;
        setText('[data-store-address]', d.storeAddress);
        setText('[data-store-hours]', d.openTime + ' - ' + d.closeTime + ' WIB');

        all('[data-store-status]').forEach(function (el) {
            el.classList.toggle('is-open', !!d.isOpen);
            el.classList.toggle('is-closed', !d.isOpen);
        });
        setText('[data-store-status-text]', d.isOpen ? 'Toko Buka' : 'Toko Tutup');

        // Peta & tombol rute: ubah hanya jika lokasinya berbeda (supaya peta tidak berkedip tiap 5 detik)
        var map = document.querySelector('[data-store-map]');
        if (map && map.dataset.query !== d.mapQuery) {
            map.dataset.query = d.mapQuery;
            map.src = 'https://maps.google.com/maps?q=' + encodeURIComponent(d.mapQuery) + '&z=17&output=embed';
            map.title = 'Lokasi ' + d.storeName;
        }
        var route = document.querySelector('[data-store-route]');
        if (route) route.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(d.mapQuery);
    }

    function poll() {
        if (busy || document.hidden) return;
        busy = true;
        fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) { if (d) apply(d); })
            .catch(function () { /* jaringan putus: coba lagi di putaran berikutnya */ })
            .then(function () { busy = false; });
    }

    function start() { if (!timer) timer = setInterval(poll, INTERVAL); }
    function stop() { clearInterval(timer); timer = null; }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) { stop(); } else { poll(); start(); }
    });
    start();
})();
