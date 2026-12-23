/*
 * Ara sayfası: yazdıkça (250 ms bekleterek) GET /api/ara ile sonuç, sayfa yenilenmez (history.replaceState).
 * Sonuçta eşleşen kısımlar <mark> olarak textContent parçalarıyla kurulur (innerHTML yok). Sonuca tıklayınca not ayrıntı paneli açılır
 * (Ctrl/⌘/orta tık bağlantı olarak çalışır). "Daha fazla göster" sonraki 50 sonucu ekler. JS yokken form GET ile çalışır.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var kok = document.getElementById('ara-sayfasi');
    if (!kok) return;

    var sayfa = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var form = document.getElementById('ara-form');
    var q = document.getElementById('ara-q');
    var liste = document.getElementById('ara-liste');
    var etiket = document.getElementById('ara-etiket');
    var bas = document.getElementById('ara-bas');
    var bit = document.getElementById('ara-bit');
    var tamam = document.getElementById('ara-tamam');
    var ozet = document.getElementById('ara-ozet');
    var kap = document.getElementById('ara-liste-kap');
    var bosP = document.getElementById('ara-bos');
    var ilkP = document.getElementById('ara-ilk');
    var dahaD = document.getElementById('ara-daha');
    var zaman = null;
    var sira = 0;           // yalnızca en son isteğin yanıtı işlenir
    var sonSayfa = Number(new URLSearchParams(location.search).get('sayfa')) || 1;   // sunucunun çizdiği sayfa
    var gosterilen = (sonSayfa - 1) * sayfa.sayfa_boyu + kap.children.length;        // şu ana kadar gösterilen sonuç sayısı
    var sonFiltre = '';

    // ---------- Hata alanları ----------
    function alanHatasi(ad, girdi, mesaj) {
        var p = document.getElementById('ara-hata-' + ad);
        if (!p) return;
        p.textContent = mesaj || '';
        p.hidden = !mesaj;
        if (mesaj) { girdi.setAttribute('aria-invalid', 'true'); } else { girdi.removeAttribute('aria-invalid'); }
        var tanim = (girdi === q ? ['ara-yardim'] : []).concat(mesaj ? ['ara-hata-' + ad] : []).join(' ');
        if (tanim) girdi.setAttribute('aria-describedby', tanim); else girdi.removeAttribute('aria-describedby');
    }
    function hatalariGoster(alanlar) {
        alanlar = alanlar || {};
        alanHatasi('q', q, alanlar.q);
        alanHatasi('liste', liste, alanlar.liste);
        alanHatasi('etiket', etiket, alanlar.etiket);
        alanHatasi('baslangic', bas, alanlar.baslangic);
        alanHatasi('bitis', bit, alanlar.bitis);
    }

    // ---------- Sorgu dizgesi ----------
    function parametreler(sayfaNo) {
        var p = new URLSearchParams();
        var metin = q.value.trim();
        if (metin) p.set('q', metin);
        if (liste.value) p.set('liste', liste.value);
        if (etiket.value) p.set('etiket', etiket.value);
        if (tamam.checked) p.set('tamamlanan', '1');
        if (bas.value) p.set('baslangic', bas.value);
        if (bit.value) p.set('bitis', bit.value);
        if (sayfaNo > 1) p.set('sayfa', String(sayfaNo));
        return p;
    }

    // ---------- Çizim ----------
    function parcalar(kabuk, liste) {
        (liste || []).forEach(function (p) {
            kabuk.appendChild(p.e ? el('mark', null, p.t) : document.createTextNode(p.t));
        });
    }
    function sonucOgesi(s) {
        var baglanti = el('a', { 'class': 'ara-sonuc__baglanti', href: s.adres, 'data-not-id': s.id });
        var baslik = el('span', { 'class': 'ara-sonuc__baslik' });
        parcalar(baslik, s.baslik_parcalar);
        var bilgi = el('span', { 'class': 'ara-sonuc__bilgi' },
            el('span', { 'class': 'ara-sonuc__liste' }, el('span', { 'class': 'ara-sonuc__nokta', 'aria-hidden': 'true' }), s.liste_ad));
        if (s.ana_tarih) bilgi.appendChild(el('span', { 'class': 'ara-sonuc__tarih' }, s.ana_tarih));
        if (s.tamamlandi) bilgi.appendChild(el('span', { 'class': 'ara-sonuc__durum' }, 'Tamamlandı'));
        baglanti.appendChild(baslik);
        baglanti.appendChild(bilgi);
        if (s.alinti) {
            var tur = el('span', { 'class': 'ara-sonuc__tur' });
            parcalar(tur, s.alinti.tur_parcalar);
            tur.appendChild(document.createTextNode(':'));
            var alinti = el('span', { 'class': 'ara-sonuc__alinti' }, tur, ' ', s.alinti.bas_kesik ? '…' : null);
            parcalar(alinti, s.alinti.parcalar);
            if (s.alinti.son_kesik) alinti.appendChild(document.createTextNode('…'));
            baglanti.appendChild(alinti);
        }
        return el('li', { 'class': 'ara-sonuc' + (s.tamamlandi ? ' ara-sonuc--bitti' : ''), 'data-renk': s.liste_renk }, baglanti);
    }
    function sonuclariCiz(veri, ekle) {
        if (!ekle) { kap.textContent = ''; gosterilen = 0; }
        veri.sonuclar.forEach(function (s) { kap.appendChild(sonucOgesi(s)); });
        gosterilen += veri.sonuclar.length;
        sonSayfa = veri.sayfa;
        ozet.textContent = veri.toplam === 0 ? 'Sonuç bulunamadı.'
            : veri.toplam + ' sonuç' + (gosterilen < veri.toplam ? ' (' + gosterilen + ' gösteriliyor)' : '');
        bosP.hidden = veri.toplam !== 0;
        ilkP.hidden = true;
        dahaD.hidden = gosterilen >= veri.toplam;
        if (!dahaD.hidden) dahaD.href = '/ara?' + parametreler(sonSayfa + 1).toString();
    }
    function bosDurum() {
        kap.textContent = '';
        gosterilen = 0;
        ozet.textContent = '';
        bosP.hidden = true;
        dahaD.hidden = true;
        ilkP.hidden = false;
    }

    // ---------- İstek ----------
    function ara(sayfaNo, ekle) {
        clearTimeout(zaman);
        var metin = q.value.trim();
        var p = parametreler(1);
        if (!ekle) {
            var adres = '/ara' + (p.toString() ? '?' + p.toString() : '');
            history.replaceState(null, '', adres);
        }
        if (metin === '') { hatalariGoster({}); bosDurum(); return Promise.resolve(); }
        if (Array.from(metin).length < 2) {
            // Tek karakter henüz arama değildir: hata göstermeden bekle
            hatalariGoster({}); bosDurum();
            return Promise.resolve();
        }
        var benim = ++sira;
        kap.setAttribute('aria-busy', 'true');
        return Ajanda.api('/api/ara?' + parametreler(sayfaNo).toString()).then(function (y) {
            if (benim !== sira) return;
            kap.removeAttribute('aria-busy');
            if (!y.tamam) {
                hatalariGoster(y.alanlar || {});
                if (!y.alanlar) ozet.textContent = y.hata || 'Arama yapılamadı.';
                else { bosDurum(); ilkP.hidden = true; ozet.textContent = ''; }
                return;
            }
            hatalariGoster({});
            sonFiltre = p.toString();
            sonuclariCiz(y.veri, ekle);
        });
    }
    function beklet() {
        clearTimeout(zaman);
        zaman = setTimeout(function () { ara(1, false); }, 250);
    }

    q.addEventListener('input', beklet);
    [liste, etiket, bas, bit, tamam].forEach(function (g) { g.addEventListener('change', function () { ara(1, false); }); });
    form.addEventListener('submit', function (o) { o.preventDefault(); ara(1, false); });
    dahaD.addEventListener('click', function (o) {
        o.preventDefault();
        var once = gosterilen;
        ara(sonSayfa + 1, true).then(function () {
            var yeni = kap.children[once];
            var b = yeni && yeni.querySelector('a');
            if (b) b.focus();
        });
    });

    // ---------- Ayrıntı paneli ----------
    var yenileZamani = null;
    var panel = Ajanda.notPaneli.kur({
        turler: sayfa.turler,
        listeler: Ajanda.uygulamaVerisi().listeler,
        onDegisti: function () {
            clearTimeout(yenileZamani);
            yenileZamani = setTimeout(function () { ara(1, false); }, 600);
        },
        onKapandi: function (neden, not) {
            clearTimeout(yenileZamani);
            ara(1, false).then(function () {
                var b = not && neden !== 'cope' ? kap.querySelector('[data-not-id="' + not.id + '"]') : null;
                (b || q).focus();
            });
        }
    });
    kap.addEventListener('click', function (o) {
        var b = o.target.closest ? o.target.closest('a[data-not-id]') : null;
        if (!b || o.ctrlKey || o.metaKey || o.shiftKey || o.altKey || o.button !== 0) return;
        o.preventDefault();
        panel.ac(Number(b.getAttribute('data-not-id')), b);
    });
    var acNot = new URLSearchParams(location.search).get('not');
    if (acNot && /^\d+$/.test(acNot)) panel.ac(Number(acNot), null);

    // Sayfa açılışında kutu odaklıdır (autofocus); geri/ileri ile gelince metin imleci sona
    q.focus();
    var uz = q.value.length;
    try { q.setSelectionRange(uz, uz); } catch (h) { /* arama türü girdi bazı tarayıcılarda seçim vermez */ }
})();
