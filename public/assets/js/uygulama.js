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
            if (ozellikler[ad] != null) eleman.setAttribute(ad, ozellikler[ad]); // null/undefined: öznitelik hiç konmaz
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
            .catch(function () { return { tamam: false, hata: 'Sunucuya ulaşılamadı. Bağlantınızı kontrol edin.' }; })
            .then(function (y) {
                // Etkinlik çakışması (409): kullanıcı onaylarsa aynı istek `onayla: true` ile yinelenir; vazgeçerse
                // çağıran yine çakışma hatası yanıtını (tamam:false, cakisma:true) alır ve işlemi geri alır / mesaj gösterir.
                if (y.tamam || !y.cakisma || !secenekler.govde || secenekler.govde.onayla) return y;
                return Ajanda.cakismaOnayi(y).then(function (evet) {
                    if (!evet) return Object.assign({}, y, { vazgecildi: true });   // çağıranlar hata tonu göstermez
                    var yeni = Object.assign({}, secenekler);
                    yeni.govde = Object.assign({}, secenekler.govde, { onayla: true });
                    return Ajanda.api(adres, yeni);
                });
            });
    };

    /** Çakışma uyarısı: yanıttaki çakışan görevleri listeler; Promise<bool> ("Yine de kaydet" = true; Vazgeç/Esc = false). */
    var cakismaSirasi = Promise.resolve();   // eşzamanlı ikinci çakışma, açık pencere kapanana kadar bekler
    Ajanda.cakismaOnayi = function (yanit) {
        var sonuc = cakismaSirasi.then(function () { return cakismaPenceresi(yanit); });
        cakismaSirasi = sonuc;
        return sonuc;
    };
    function cakismaPenceresi(yanit) {
        return new Promise(function (coz) {
            var sonuc = false;
            var cakismalar = yanit.cakismalar || [];
            var liste = Ajanda.el('ul', { 'class': 'cakisma-liste' });
            cakismalar.forEach(function (c) {
                liste.appendChild(Ajanda.el('li', null, Ajanda.el('strong', null, c.baslik), ' · ' + c.aralik));
            });
            var fazla = (yanit.toplam || cakismalar.length) - cakismalar.length;
            var vazgec = Ajanda.el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
            var yine = Ajanda.el('button', { type: 'button', 'class': 'dugme dugme--birincil' }, 'Yine de kaydet');
            var pencere = Ajanda.pencere('Zaman çakışması', [
                Ajanda.el('p', null, yanit.hata || 'Bu zamanda başka bir görev ya da etkinlik var.'),
                liste,
                fazla > 0 ? Ajanda.el('p', null, 've ' + fazla + ' görev daha.') : null,
                Ajanda.el('p', null, 'Yine de kaydedilsin mi?'),
                Ajanda.el('div', { 'class': 'pencere__eylemler' }, vazgec, yine)
            ].filter(Boolean), { kapandi: function () { coz(sonuc); } });
            vazgec.addEventListener('click', function () { pencere.close(); });
            yine.addEventListener('click', function () { sonuc = true; pencere.close(); });
            vazgec.focus();
        });
    }

    /* ---------- Ortak veri, ikon, pencere, açılır menü ---------- */
    var uygulamaVerisi = null;
    /** Yerleşimin gömdüğü ortak veri: {ikonlar, listeler, renkler, simgeler}. Aynı nesne paylaşılır (listeler güncel tutulur). */
    Ajanda.uygulamaVerisi = function () {
        if (uygulamaVerisi === null) {
            var d = document.getElementById('uygulama-verisi');
            uygulamaVerisi = d ? JSON.parse(d.textContent) : { ikonlar: {}, listeler: [], renkler: {}, simgeler: {} };
        }
        return uygulamaVerisi;
    };

    /** PHP'deki ikon() ile aynı SVG; işaretleme sunucunun sabit haritasından gelir (kullanıcı verisi değil). */
    Ajanda.ikon = function (ad, boyut) {
        var isaretleme = Ajanda.uygulamaVerisi().ikonlar[ad];
        if (!isaretleme) return null;
        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        var oz = { width: boyut || 20, height: boyut || 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
            'stroke-width': 1.75, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false', 'class': 'ikon' };
        Object.keys(oz).forEach(function (k) { svg.setAttribute(k, oz[k]); });
        var kok = new DOMParser().parseFromString('<svg xmlns="' + ns + '">' + isaretleme + '</svg>', 'image/svg+xml').documentElement;
        Array.prototype.forEach.call(kok.childNodes, function (c) { svg.appendChild(document.importNode(c, true)); });
        return svg;
    };

    /** Önem derecelerinin adları; dizin = derece (0-3). */
    Ajanda.ONEM_ADLARI = ['Yok', 'Düşük', 'Orta', 'Yüksek'];

    /** Önem rozeti (1-3): bayrak simgesi + ad; önem 0 ise null (hiçbir şey gösterilmez). */
    Ajanda.onemRozeti = function (onem) {
        if (!onem) return null;
        var r = document.createElement('span');
        r.className = 'onem-rozet onem-' + onem;
        r.setAttribute('role', 'img');
        r.setAttribute('aria-label', 'Önem: ' + Ajanda.ONEM_ADLARI[onem]);
        r.title = 'Önem: ' + Ajanda.ONEM_ADLARI[onem];
        r.appendChild(Ajanda.ikon('bayrak', 12));
        r.appendChild(document.createTextNode(Ajanda.ONEM_ADLARI[onem]));
        return r;
    };

    /** Önem düğmesinin görünümü: bayrak simgesi + (önem varsa) ad; erişilebilir ad "Önem: Yok" / "Önem: Orta". */
    Ajanda.onemDugmesiniCiz = function (dugme, onem) {
        dugme.dataset.onem = String(onem);
        dugme.className = dugme.className.replace(/\bonem-\d\b/g, '').trim() + (onem ? ' onem-' + onem : '');
        dugme.setAttribute('aria-label', 'Önem: ' + Ajanda.ONEM_ADLARI[onem]);
        dugme.title = 'Önem: ' + Ajanda.ONEM_ADLARI[onem];
        dugme.replaceChildren(Ajanda.ikon('bayrak', 18));
        if (onem) dugme.appendChild(document.createTextNode(Ajanda.ONEM_ADLARI[onem]));
    };

    /** Sayfa yeniden yüklendikten sonra gösterilecek tek seferlik bildirim (silme gibi sayfa değiştiren işlemler için). */
    Ajanda.sonrakiBildirim = function (mesaj) {
        try { sessionStorage.setItem('ajanda-bildirim', mesaj); } catch (h) { /* depolama kapalıysa bildirim atlanır */ }
    };
    Ajanda.bekleyenBildirim = function () {
        try {
            var m = sessionStorage.getItem('ajanda-bildirim');
            sessionStorage.removeItem('ajanda-bildirim');
            return m;
        } catch (h) { return null; }
    };

    // Sayfa betikleri (deferred) bekleyen bildirimi kendi alanında göstermediyse (Takvim, Yeni Not, Ayarlar…) burada,
    // içeriğin başında gösterilir: liste ekleme/silme gibi sayfa yenileten menü işlemlerinin bildirimi kaybolmaz.
    document.addEventListener('DOMContentLoaded', function () {
        var icerik = document.getElementById('icerik');
        if (!icerik || !document.body.classList.contains('uygulama')) return;
        var m = Ajanda.bekleyenBildirim();
        if (!m) return;
        var p = Ajanda.el('p', { 'class': 'bildirim bildirim--basari', role: 'status', tabindex: '-1' }, m);
        icerik.insertBefore(p, icerik.firstChild);
    });

    var pencereSayac = 0;
    /**
     * Modal pencere (<dialog>). icerik: eleman ya da eleman dizisi. Esc ya da dialog.close() ile kapanır;
     * kapanınca DOM'dan kalkar, odak açıldığı yere döner. secenekler.kapandi: kapanınca çağrılır.
     */
    Ajanda.pencere = function (baslik, icerik, secenekler) {
        var n = ++pencereSayac;
        var pencere = Ajanda.el('dialog', { 'class': 'pencere', 'aria-labelledby': 'pencere-baslik-' + n },
            Ajanda.el('h2', { id: 'pencere-baslik-' + n }, baslik));
        [].concat(icerik).forEach(function (c) { pencere.appendChild(c); });
        pencere.addEventListener('close', function () {
            pencere.remove();
            if (secenekler && secenekler.kapandi) secenekler.kapandi();
        });
        document.body.appendChild(pencere);
        pencere.showModal();
        return pencere;
    };

    var acikAcilirMenu = null;
    /**
     * "…" düğmelerinin açtığı küçük menü. ogeler: [{ad, ikon?, tehlike?, secili? (seçim menüsü: true/false), calistir()}]. ↑/↓/Home/End gezer, Enter seçer,
     * Esc kapatır (odak düğmeye döner), dışarı tıklayınca ya da Tab ile kapanır.
     */
    Ajanda.acilirMenu = function (ankraj, ogeler) {
        if (acikAcilirMenu) acikAcilirMenu(false);
        var kutu = Ajanda.el('div', { 'class': 'acilir-menu', role: 'menu' });
        var dugmeler = ogeler.map(function (o) {
            var d = Ajanda.el('button', { type: 'button', role: 'menuitem', 'class': 'acilir-menu__oge' + (o.tehlike ? ' acilir-menu__oge--tehlike' : ''), tabindex: '-1' },
                o.ikon ? Ajanda.ikon(o.ikon, 18) : null, Ajanda.el('span', null, o.ad));
            if (o.secili !== undefined) { d.setAttribute('role', 'menuitemradio'); d.setAttribute('aria-checked', String(o.secili)); }
            d.addEventListener('click', function () { kapat(true); o.calistir(); });
            kutu.appendChild(d);
            return d;
        });
        function kapat(odakDon) {
            document.removeEventListener('mousedown', disariTikla, true);
            document.removeEventListener('keydown', tus, true);
            kutu.remove();
            ankraj.setAttribute('aria-expanded', 'false');
            acikAcilirMenu = null;
            if (odakDon) ankraj.focus();
        }
        function disariTikla(o) { var d = document.querySelector('dialog[open]'); if (d && !d.contains(kutu)) return; if (!kutu.contains(o.target) && !ankraj.contains(o.target)) kapat(false); }
        function tus(o) {
            var d = document.querySelector('dialog[open]'); if (d && !d.contains(kutu)) return; 
            var i = dugmeler.indexOf(document.activeElement);
            if (o.key === 'Escape') { o.preventDefault(); o.stopPropagation(); kapat(true); }
            else if (o.key === 'ArrowDown') { o.preventDefault(); dugmeler[(i + 1) % dugmeler.length].focus(); }
            else if (o.key === 'ArrowUp') { o.preventDefault(); dugmeler[(i - 1 + dugmeler.length) % dugmeler.length].focus(); }
            else if (o.key === 'Home') { o.preventDefault(); dugmeler[0].focus(); }
            else if (o.key === 'End') { o.preventDefault(); dugmeler[dugmeler.length - 1].focus(); }
            else if (o.key === 'Tab') kapat(false);
        }
        (ankraj.closest('[popover]') || document.body).appendChild(kutu); // popover en üst katmandadır: menü onun içinde açılır
        var k = ankraj.getBoundingClientRect();
        var g = kutu.offsetWidth, y = kutu.offsetHeight;
        kutu.style.left = Math.max(8, Math.min(k.right - g, window.innerWidth - g - 8)) + 'px';
        kutu.style.top = (k.bottom + 4 + y > window.innerHeight ? Math.max(8, k.top - y - 4) : k.bottom + 4) + 'px';
        ankraj.setAttribute('aria-expanded', 'true');
        document.addEventListener('mousedown', disariTikla, true);
        document.addEventListener('keydown', tus, true);
        acikAcilirMenu = kapat;
        (kutu.querySelector('[aria-checked="true"]') || dugmeler[0]).focus();
    };

    /* ---------- "/" kısayolu: arama ---------- */
    // Her uygulama sayfasında "/" arama sayfasını açar (arama sayfasındaysak kutuya odaklanır). Yazma alanlarında, pencere/panel
    // içinde ve başka bir betiğin "/" ile kendi menüsünü açtığı yerlerde (defaultPrevented) çalışmaz.
    document.addEventListener('keydown', function (o) {
        if (o.key !== '/' || o.defaultPrevented || o.isComposing || o.ctrlKey || o.metaKey || o.altKey) return;
        if (!document.body.classList.contains('uygulama')) return;
        var h = o.target;
        if (h && h.closest && h.closest('input, textarea, select, [contenteditable], [role="dialog"], dialog, [role="menu"], [role="listbox"]')) return;
        o.preventDefault();
        var q = document.getElementById('ara-q');
        if (q) { q.focus(); q.select(); } else { window.location.href = '/ara'; }
    });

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
            // Profil menüsü açıkken Esc yalnızca onu kapatır
            if (olay.key === 'Escape' && menu.classList.contains('acik') && !menu.querySelector(':popover-open')) kapat(true);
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
