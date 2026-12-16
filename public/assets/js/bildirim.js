/*
 * Bildirimler: her girişli sayfada okunmamış sayısı (menüde Gelen Kutusu rozeti), 60 sn'de bir yoklama, kibar duyuru,
 * tarayıcı bildirimi. Gelen Kutusu sayfasında ayrıca üstteki katlanır "Bildirimler" bölümü (liste, okundu işaretleme) çizilir.
 * Açılışta sayı ve son bildirim id'si sayfaya gömülüdür (uygulama-verisi); liste yalnızca bölüm olan sayfada alınır.
 * Yoklama: GET /api/bildirimler?sonra=<son id> (sekme gizliyken durur, görününce hemen yoklar).
 * Yeni bildirim gelince kibar (aria-live="polite") duyuru yapılır; Ayarlar'da tarayıcı bildirimi açıksa ve izin verilmişse
 * new Notification(...) gösterilir (tıklayınca ilgili görev açılır). İzin burada İSTENMEZ: yalnızca Ayarlar'daki düğme ister.
 * Bildirim, bağlandığı görevin sayfasını açar: /gorevler/{liste}?not={id}; Gelen Kutusu'nda görev ayrıntı panelinde açılır.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var rozet = document.getElementById('menu-rozet');
    var ustRozet = document.getElementById('ust-rozet');     // mobil üst çubuktaki menü düğmesinin rozeti
    var menuAc = document.getElementById('menu-ac');
    var duyuru = document.getElementById('bildirim-duyuru');
    // Gelen Kutusu'ndaki katlanır bölüm (başka sayfalarda yoktur)
    var dugme = document.getElementById('bildirim-dugme');
    var sayiMetni = document.getElementById('bildirim-yeni');
    var panel = document.getElementById('bildirim-panel');
    var liste = document.getElementById('bildirim-liste');
    var bosP = document.getElementById('bildirim-bos');
    var hepsiD = document.getElementById('bildirim-hepsi');
    var veri = Ajanda.uygulamaVerisi().bildirim || { okunmamis: 0, son_id: 0, tarayici: false };

    var okunmamis = veri.okunmamis;
    var sonId = veri.son_id;
    var tarayici = !!veri.tarayici;
    var ogeler = [];          // son 30 bildirim (en yeni üstte)
    var alindi = false;
    var YOKLAMA_MS = 60000;
    var bilinen = {};         // görülmüş bildirim id'leri (yoklama ile yükleme yarışında aynı bildirim iki kez işlenmesin)
    var istekSirasi = 0;      // en son başlatılan istek; daha eski bir yanıt sayacı geri almasın
    var uygulananSira = 0;
    var bekleyenOkundu = 0;   // yanıtı gelmemiş okundu istekleri: bu sürede sunucudan gelen sayı yerel sayıyı ezmesin
    var sonImza = '';         // en son çizilen listenin özeti; değişmediyse yeniden çizilmez (odak ve kaydırma korunur)

    function adres(b) {
        if (b.tur === 'periyodik_soru') return '/gelen-kutusu'; // bekleyen soru kartı Gelen Kutusu'nda
        return b.not_id && b.liste_id ? '/gorevler/' + b.liste_id + '?not=' + b.not_id : null;
    }

    /** "az önce", "5 dk önce", "3 sa önce", "dün", "9 Ara". */
    function goreli(iso) {
        var fark = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 60000));
        if (fark < 1) return 'az önce';
        if (fark < 60) return fark + ' dk önce';
        if (fark < 1440) return Math.floor(fark / 60) + ' sa önce';
        if (fark < 2880) return 'dün';
        var t = new Date(iso);
        return t.getDate() + ' ' + ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'][t.getMonth()];
    }

    /** Menü rozeti (0'da gizli, 99+ sınırı; sayı yanında gizli metin: renk/sayı tek başına anlam taşımaz) ve bölüm başlığı. */
    function rozetGuncelle() {
        if (rozet) {
            rozet.hidden = okunmamis <= 0;
            rozet.replaceChildren(
                el('span', { 'aria-hidden': 'true' }, okunmamis > 99 ? '99+' : String(okunmamis)),
                el('span', { 'class': 'gorsel-gizli' }, ' okunmamış bildirim')
            );
        }
        if (ustRozet) {
            ustRozet.hidden = okunmamis <= 0;
            ustRozet.textContent = okunmamis > 99 ? '99+' : String(okunmamis);
        }
        if (menuAc) menuAc.setAttribute('aria-label', 'Menüyü aç' + (okunmamis > 0 ? ', ' + okunmamis + ' okunmamış bildirim' : ''));
        if (sayiMetni) sayiMetni.textContent = okunmamis > 0 ? ' · ' + okunmamis + ' yeni' : '';
    }

    function listeCiz() {
        if (!liste) return;
        var imza = okunmamis + '|' + ogeler.map(function (b) { return b.id + (b.okundu ? 'o' : 'y'); }).join(',');
        if (imza === sonImza) return;
        sonImza = imza;
        // Yeniden çizimde odaktaki öğe ve kaydırma konumu korunur
        var odakId = document.activeElement && liste.contains(document.activeElement) ? document.activeElement.getAttribute('data-bildirim') : null;
        var kaydirma = liste.scrollTop;
        liste.replaceChildren();
        bosP.hidden = ogeler.length > 0;
        hepsiD.hidden = ogeler.length === 0;
        hepsiD.disabled = okunmamis === 0;
        ogeler.forEach(function (b) {
            var href = adres(b);
            var ic = [
                b.okundu ? null : el('span', { 'class': 'gorsel-gizli' }, 'Okunmamış: '),
                el('span', null, b.mesaj),
                el('span', { 'class': 'bildirim-oge__zaman' }, goreli(b.olusturma))
            ];
            var sinif = 'bildirim-oge' + (b.okundu ? '' : ' bildirim-oge--yeni');
            // Bağlantısız bildirim de tıklanabilir düğmedir (tıklayınca okundu olur)
            var oge = href ? el('a', { 'class': sinif, href: href, 'data-bildirim': b.id })
                : el('button', { type: 'button', 'class': sinif, 'data-bildirim': b.id });
            if (href && b.not_id && b.tur !== 'periyodik_soru') oge.setAttribute('data-not', b.not_id);
            if (b.tur === 'periyodik_soru') oge.setAttribute('data-soru', '1');
            ic.forEach(function (c) { if (c) oge.appendChild(c); });
            liste.appendChild(el('li', null, oge));
        });
        liste.scrollTop = kaydirma;
        if (odakId) { var odakOge = liste.querySelector('[data-bildirim="' + odakId + '"]'); if (odakOge) odakOge.focus(); }
    }

    // ---------- Bölümü aç/kapa (Gelen Kutusu) ----------
    if (dugme) {
        dugme.addEventListener('click', function () {
            var acik = dugme.getAttribute('aria-expanded') === 'true';
            dugme.setAttribute('aria-expanded', acik ? 'false' : 'true');
            panel.hidden = acik;
        });
    }

    /** Son 30 bildirimi alır (yalnızca bölüm olan sayfada). */
    function yukle() {
        var sira = ++istekSirasi;
        return Ajanda.api('/api/bildirimler').then(function (y) {
            if (!y.tamam) return;
            var yeni = sira > uygulananSira;
            if (yeni) { uygulananSira = sira; if (!bekleyenOkundu) okunmamis = y.veri.okunmamis; }
            tarayici = !!y.veri.tarayici;
            if (yeni || !alindi) ogeler = y.veri.bildirimler;
            y.veri.bildirimler.forEach(function (b) { bilinen[b.id] = true; if (b.id > sonId) sonId = b.id; });
            alindi = true;
            rozetGuncelle();
            listeCiz();
        });
    }
    if (liste) yukle();

    // ---------- Okundu (yalnızca bölüm olan sayfada) ----------
    function okunduYap(o) {
        var a = o.target.closest('[data-bildirim]');
        if (!a) return;
        var id = Number(a.getAttribute('data-bildirim'));
        var b = ogeler.filter(function (x) { return x.id === id; })[0];
        if (b && !b.okundu) {
            b.okundu = true;
            okunmamis = Math.max(0, okunmamis - 1);
            rozetGuncelle();
            // Sayfa değişirken de gitsin diye keepalive; gezinme normal sürer
            bekleyenOkundu++;
            var bitti = function () { bekleyenOkundu--; };
            Ajanda.api('/api/bildirimler/' + id + '/okundu', { yontem: 'POST', govde: {}, keepalive: true }).then(bitti, bitti);
        }
        // Gelen Kutusu'nda görev sayfadan ayrılmadan ayrıntı panelinde açılır (liste yeniden çizilir, odak yeni öğeye döner);
        // periyodik soru bildirimi sayfayı yenilemek yerine bekleyen soru kartlarına götürür. Ctrl/Cmd/Shift/orta tık: bağlantı normal açılır.
        var notId = a.getAttribute('data-not');
        var gk = Ajanda.gelenKutusu;
        var duz = o.type === 'click' && o.button === 0 && !o.ctrlKey && !o.metaKey && !o.shiftKey && !o.altKey;
        var panelde = duz && notId && gk && gk.notAc;
        var soruda = duz && a.hasAttribute('data-soru') && gk && gk.sorularKap && !gk.sorularKap.hidden;
        if (panelde || soruda) o.preventDefault();
        if (panelde || soruda || a.tagName === 'BUTTON') {
            listeCiz();
            a = liste.querySelector('[data-bildirim="' + id + '"]');
            if (panelde) gk.notAc(Number(notId), a);
            else if (soruda) { gk.sorularKap.setAttribute('tabindex', '-1'); gk.sorularKap.scrollIntoView({ block: 'start' }); gk.sorularKap.focus(); }
            else if (a) a.focus();
        }
    }
    if (liste) {
        liste.addEventListener('click', okunduYap);
        // Orta tık yeni sekmede açar (click tetiklenmez): okundu yine işaretlensin
        liste.addEventListener('auxclick', function (o) { if (o.button === 1) okunduYap(o); });
        hepsiD.addEventListener('click', function () {
            hepsiD.disabled = true;
            bekleyenOkundu++;
            Ajanda.api('/api/bildirimler/okundu', { yontem: 'POST', govde: {} }).then(function (y) {
                bekleyenOkundu--;
                if (!y.tamam) { hepsiD.disabled = false; duyuru.textContent = 'Okundu işaretlenemedi: ' + y.hata; return; }
                ogeler.forEach(function (b) { b.okundu = true; });
                okunmamis = 0;
                rozetGuncelle();
                listeCiz();
                duyuru.textContent = 'Tüm bildirimler okundu olarak işaretlendi.';
                dugme.focus();   // düğme devre dışı kaldı: odak bölüm başlığına gider
            });
        });
    }

    // ---------- Yoklama ve tarayıcı bildirimi ----------
    function tarayiciBildirimi(yeniler) {
        if (!tarayici || !('Notification' in window) || Notification.permission !== 'granted') return;
        // Birden çok sekme aynı bildirimi gösterirse etiket (tag) onları tek bildirime indirir
        yeniler.slice(0, 3).forEach(function (b) {
            try {
                var n = new Notification('Günlük Ajanda', { body: b.mesaj, tag: 'ajanda-bildirim-' + b.id });
                n.onclick = function () {
                    window.focus();
                    var href = adres(b);
                    if (href) window.location.href = href;
                    n.close();
                };
            } catch (h) { /* bazı mobil tarayıcılar yapıcıyı desteklemez; site içi bildirim zaten var */ }
        });
    }

    function yokla() {
        if (document.hidden) return Promise.resolve();
        var sira = ++istekSirasi;
        return Ajanda.api('/api/bildirimler?sonra=' + sonId).then(function (y) {
            if (!y.tamam) return;
            tarayici = !!y.veri.tarayici;
            if (sira > uygulananSira) { uygulananSira = sira; if (!bekleyenOkundu) okunmamis = y.veri.okunmamis; }
            // Yükleme ile yarışta aynı bildirim ikinci kez gelirse (id'ye göre) yok sayılır: ne eklenir ne duyurulur
            var yeniler = y.veri.bildirimler.filter(function (b) { return !bilinen[b.id]; });   // en yeni üstte
            y.veri.bildirimler.forEach(function (b) { if (b.id > sonId) sonId = b.id; });
            if (yeniler.length) {
                yeniler.forEach(function (b) { bilinen[b.id] = true; });
                if (alindi) ogeler = yeniler.concat(ogeler).slice(0, 30);
                duyuru.textContent = yeniler.length === 1 ? 'Yeni bildirim: ' + yeniler[0].mesaj : yeniler.length + ' yeni bildirim.';
                tarayiciBildirimi(yeniler.slice().reverse());
            }
            rozetGuncelle();
            if (alindi) listeCiz();   // özet değişmediyse çizim atlanır
        });
    }
    setInterval(yokla, YOKLAMA_MS);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) yokla(); });

    // Sayfa içinden (ör. başka betikler) tetiklenebilsin
    Ajanda.bildirimler = { yokla: yokla };
})();
