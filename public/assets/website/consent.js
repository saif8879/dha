/*
 * Cookie choice for the public website (see the Cookie Policy, /cookie-policy).
 * Strictly necessary cookies are always on. The Meta Pixel loads only after the visitor says yes.
 * The choice is kept in this browser's local storage, not in a cookie, and can be changed from any
 * element with the data-cookie-preferences attribute (the "Cookie preferences" link in the footers).
 * The Meta Pixel ID comes from this script tag's data-pixel attribute; without it nothing is sent to Meta.
 */
(function () {
    'use strict';

    var KEY = 'dn.cookie-choice';
    var VERSION = '1.0'; // The Cookie Policy version the visitor answered. A new version asks again.
    var me = document.currentScript;
    var pixelId = me && me.getAttribute('data-pixel');
    var pixelLoaded = false;

    function read() {
        try {
            var v = JSON.parse(window.localStorage.getItem(KEY) || 'null');
            return v && v.version === VERSION && typeof v.ads === 'boolean' ? v : null;
        } catch (e) {
            return null;
        }
    }

    function save(ads) {
        try {
            window.localStorage.setItem(KEY, JSON.stringify({ ads: ads, version: VERSION, at: new Date().toISOString() }));
        } catch (e) { /* Private mode: the choice lasts for this page only. */ }
    }

    function loadPixel() {
        if (!pixelId) return;
        if (pixelLoaded) {
            window.fbq('consent', 'grant');
            return;
        }
        pixelLoaded = true;
        /* Meta's standard loader. */
        !function (f, b, e, v, n, t, s) {
            if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
            if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0;
            t.src = v; s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s);
        }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
        window.fbq('init', pixelId);
        window.fbq('track', 'PageView');
    }

    function stopPixel() {
        if (pixelLoaded && window.fbq) window.fbq('consent', 'revoke');
        // Remove the Meta cookies this site set earlier.
        ['_fbp', '_fbc'].forEach(function (name) {
            var host = window.location.hostname;
            var domains = ['', host, '.' + host.replace(/^www\./, '')];
            domains.forEach(function (d) {
                document.cookie = name + '=; Max-Age=0; path=/' + (d ? '; domain=' + d : '');
            });
        });
    }

    var css = '.dn-cc{position:fixed;z-index:2147483000;left:16px;right:16px;bottom:16px;max-width:560px;margin:0 auto;padding:18px 20px;border-radius:16px;background:#fff;color:#0b1b33;border:1px solid #dbe4f0;box-shadow:0 24px 48px -20px rgba(11,27,51,.45);font:400 15px/1.55 Inter,system-ui,"Segoe UI",sans-serif}'
        + '.dn-cc h2{margin:0 0 6px;font:700 17px/1.3 Inter,system-ui,sans-serif;color:#0b1b33}'
        + '.dn-cc p{margin:0 0 14px;color:#33415c}'
        + '.dn-cc a{color:#0050d8}'
        + '.dn-cc .dn-cc-b{display:flex;flex-wrap:wrap;gap:10px}'
        + '.dn-cc button{flex:1 1 140px;min-height:44px;padding:0 18px;border-radius:999px;font:600 15px/1 Inter,system-ui,sans-serif;cursor:pointer;border:1.5px solid #0b6cff}'
        + '.dn-cc .dn-yes{background:#0b6cff;color:#fff}.dn-cc .dn-no{background:#fff;color:#0050d8}'
        + '.dn-cc button:focus-visible{outline:3px solid #0b1b33;outline-offset:2px}'
        + '.dn-cc .dn-now{margin:-6px 0 12px;font-size:14px;color:#56637a}';

    var box = null;

    function close() {
        if (box) {
            box.remove();
            box = null;
        }
    }

    function open(focus) {
        if (box) return;
        if (!document.getElementById('dn-cc-css')) {
            var st = document.createElement('style');
            st.id = 'dn-cc-css';
            st.textContent = css;
            document.head.appendChild(st);
        }
        var now = read();
        box = document.createElement('section');
        box.className = 'dn-cc';
        box.setAttribute('role', 'region');
        box.setAttribute('aria-label', 'Cookie choice');
        box.innerHTML = '<h2>Cookies on Dhanode</h2>'
            + '<p>We use cookies that keep the site working. With your permission, we also use the Meta Pixel to measure our ads. '
            + 'Read the <a href="/cookie-policy">Cookie Policy</a>.</p>'
            + (now ? '<p class="dn-now">Your current choice: ' + (now.ads ? 'ads measurement allowed' : 'only necessary cookies') + '.</p>' : '')
            + '<div class="dn-cc-b"><button type="button" class="dn-no">Only necessary</button><button type="button" class="dn-yes">Allow ads measurement</button></div>';
        box.querySelector('.dn-yes').addEventListener('click', function () { save(true); close(); loadPixel(); });
        box.querySelector('.dn-no').addEventListener('click', function () { save(false); close(); stopPixel(); });
        document.body.appendChild(box);
        if (focus) box.querySelector('button').focus();
    }

    // Footer links: <button data-cookie-preferences>. Works for links added later by the page too.
    document.addEventListener('click', function (e) {
        var t = e.target && e.target.closest && e.target.closest('[data-cookie-preferences]');
        if (!t) return;
        e.preventDefault();
        close();
        open(true);
    });

    // Lets the website report a booked demo. Sent only when the visitor allowed ads measurement.
    window.dhanodeTrack = function (event, data) {
        var c = read();
        if (c && c.ads && pixelLoaded && window.fbq) window.fbq('track', event, data || {});
    };

    function start() {
        var c = read();
        if (!c) open(false);
        else if (c.ads) loadPixel();
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
