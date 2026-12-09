/* Ortak betik: el() yardımcısı, api() sarmalayıcısı, mobil çekmece menü. */
(function () {
    'use strict';

    var Ajanda = (window.Ajanda = window.Ajanda || {});

    /**
     * Eleman oluşturur. Metin her zaman textContent ile eklenir (innerHTML kullanılmaz).
     * el('button', { class: 'dugme', type: 'button' }, 'Kaydet')
     */
    Ajanda.el = function (etiket, ozellikler) {
        var eleman = document.createElement(etiket);
        Object.keys(ozellikler || {}).forEach(function (ad) {
            eleman.setAttribute(ad, ozellikler[ad]);
        });
        for (var i = 2; i < arguments.length; i++) {
            var cocuk = arguments[i];
            if (cocuk == null) continue;
            eleman.appendChild(typeof cocuk === 'object' ? cocuk : document.createTextNode(String(cocuk)));
        }
        return eleman;
    };

    /**
     * JSON API çağrısı; X-CSRF-Token başlığını kendisi ekler.
     * Her zaman {tamam, veri | hata, alanlar} biçiminde nesne döndürür (ağ hatasında da).
     * Ajanda.api('/api/ornek', { yontem: 'POST', govde: { a: 1 } })   (dosya için govde yerine form: FormData; sayfa kapanırken keepalive: true)
     */
    Ajanda.api = function (adres, secenekler) {
        secenekler = secenekler || {};
        var yontem = (secenekler.yontem || 'GET').toUpperCase();
        var meta = document.querySelector('meta[name="csrf-token"]');
        var basliklar = { Accept: 'application/json', 'X-CSRF-Token': meta ? meta.content : '' };
        var istek = { method: yontem, headers: basliklar, credentials: 'same-origin' };
        if (secenekler.keepalive) istek.keepalive = true; // sayfa kapanırken de gönderilsin (gövde ≤ 64 KB)
        if (secenekler.form) {
            istek.body = secenekler.form; // FormData (dosya yükleme): Content-Type'ı tarayıcı sınırıyla birlikte koyar
        } else if (secenekler.govde !== undefined) {
            basliklar['Content-Type'] = 'application/json';
            istek.body = JSON.stringify(secenekler.govde);
        }
        return fetch(adres, istek)
            .then(function (yanit) { return yanit.json(); })
            .catch(function () { return { tamam: false, hata: 'Sunucuya ulaşılamadı. Bağlantınızı kontrol edin.' }; });
    };

    /* ---------- Mobil çekmece menü ---------- */
    function cekmeceKur() {
        var menu = document.getElementById('menu');
        var acDugme = document.getElementById('menu-ac');
        var kapatDugme = document.getElementById('menu-kapat');
        var ortu = document.getElementById('ortu');
        if (!menu || !acDugme) return;

        // Açıkken arka planın etkileşimi kapanır (odak tuzağı + ekran okuyucu)
        var arkaPlan = ['atla-baglanti', 'ust-cubuk', 'icerik'].map(function (id) { return document.getElementById(id); });
        var mobil = window.matchMedia('(max-width: 720px)');

        function ac() {
            menu.classList.add('acik');
            ortu.hidden = false;
            acDugme.setAttribute('aria-expanded', 'true');
            arkaPlan.forEach(function (e) { if (e) e.inert = true; });
            kapatDugme.focus();
        }

        function kapat(odakDon) {
            menu.classList.remove('acik');
            ortu.hidden = true;
            acDugme.setAttribute('aria-expanded', 'false');
            arkaPlan.forEach(function (e) { if (e) e.inert = false; });
            if (odakDon) acDugme.focus();
        }

        acDugme.addEventListener('click', ac);
        kapatDugme.addEventListener('click', function () { kapat(true); });
        ortu.addEventListener('click', function () { kapat(true); });
        document.addEventListener('keydown', function (olay) {
            if (olay.key === 'Escape' && menu.classList.contains('acik')) kapat(true);
        });
        // Masaüstüne geçilirse durumu temizle
        mobil.addEventListener('change', function () {
            if (!mobil.matches) kapat(false);
        });
    }

    /* ---------- Formlar: şifre göster/gizle ve ilk hatalı alana odak ---------- */
    function formKur() {
        document.querySelectorAll('[data-sifre-goster]').forEach(function (dugme) {
            var girdi = document.getElementById(dugme.getAttribute('aria-controls'));
            if (!girdi) return;
            dugme.hidden = false; // JS yoksa düğme hiç görünmez (işe yaramaz)
            dugme.addEventListener('click', function () {
                var goster = girdi.type === 'password';
                girdi.type = goster ? 'text' : 'password';
                // Metin ve erişilebilir ad sabit kalır; durumu yalnızca aria-pressed bildirir
                dugme.setAttribute('aria-pressed', goster ? 'true' : 'false');
            });
        });

        // Sunucudan hatayla dönen form: ilk geçersiz alana, yoksa genel hata iletisine odaklan
        var hedef = document.querySelector('[aria-invalid="true"]') || document.querySelector('[data-form-hata]');
        if (hedef) hedef.focus();
    }

    cekmeceKur();
    formKur();
})();
