/*
 * Zaman çizelgesi sayfası: tüm listelerin ana tarihli görevleri + sol liste süzgeci (Takvim ile aynı localStorage tercihi).
 * Veri: GET /api/takvim?baslangic&bitis&listeler (aralık ≤400 gün: uzun pencere parçalara bölünür). Pencere bugün -30 / +90 gün ile
 * başlar; çizelge kenara yaklaşınca 120 gün genişler (bugünden en çok ±1100 gün). Çizim zaman-cizelgesi.js'te, gün hesapları takvim-tarih.js'tedir.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var O = Ajanda.notlarOrtak;
    var T = Ajanda.takvimTarih;
    var kok = document.getElementById('zaman-sayfasi');
    if (!kok) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var listeler = Ajanda.uygulamaVerisi().listeler;
    var DEPO_ANAHTARI = 'takvim-gizli-listeler';   // Takvim sayfasıyla aynı: birinde gizlenen liste ötekinde de gizli
    var PARCA = 400;        // /api/takvim bir istekte en çok bu kadar gün verir
    var ADIM = 120;         // kenara yaklaşınca pencere bu kadar gün genişler
    var EN_UZAK = 1100;

    var govde = document.getElementById('zs-govde');
    var suzgecKap = document.getElementById('zs-suzgec');
    var bildirimP = document.getElementById('zs-bildirim');
    var baslikH = document.getElementById('sayfa-baslik');

    var bugunNo = O.gunNo(veri.bugun);
    var pencere = { bas: bugunNo - 30, bit: bugunNo + 90 };
    var ogeler = [];          // takvim öğeleri (T.hazirla ile hesaplanmış)
    var gizli = gizliOku();   // gizlenen liste id'leri {id: true}
    var surum = 0;            // süzgeç değişince eski yanıtlar atılır
    var yukleniyor = false;
    // Yanıt beklenirken yazılan görevler (id → son hâl): yanıt gelince üstüne uygulanır (Takvim'deki yazimGunlugu ile aynı yöntem)
    var yazimGunlugu = [], bekleyen = 0;

    // ---------- Süzgeç saklama (localStorage: yalnızca kolaylık) ----------
    function gizliOku() {
        try {
            var d = JSON.parse(localStorage.getItem(DEPO_ANAHTARI) || '[]');
            var s = {};
            if (Array.isArray(d)) d.forEach(function (id) { if (typeof id === 'number') s[id] = true; });
            return s;
        } catch (h) { return {}; }
    }
    function gizliYaz() {
        try { localStorage.setItem(DEPO_ANAHTARI, JSON.stringify(Object.keys(gizli).map(Number))); } catch (h) { /* depolama kapalı: seçim yalnızca bu sayfada kalır */ }
    }

    /** Durum satırı; yenidenDene verilirse yanına "Yeniden dene" düğmesi konur. */
    function bildir(mesaj, hata, yenidenDene) {
        bildirimP.replaceChildren(document.createTextNode(mesaj));
        bildirimP.classList.toggle('tk__bildirim--hata', !!hata);
        if (yenidenDene) {
            var d = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Yeniden dene');
            d.addEventListener('click', yenidenDene);
            bildirimP.append(' ', d);
        }
    }

    function istekBasla() { bekleyen++; return yazimGunlugu.length; }
    function istekBitti() { if (--bekleyen === 0) yazimGunlugu = []; }
    /** Yanıt listesine, istek başladıktan sonra yazılan görevlerin son hâlini uygular. */
    function yazimlariUygula(liste, baslangic) {
        yazimGunlugu.slice(baslangic).forEach(function (y) {
            for (var i = liste.length - 1; i >= 0; i--) if (liste[i].id === y.id) liste.splice(i, 1);
            if (y.oge && !gizli[y.oge.liste_id]) liste.push(y.oge);
        });
        return liste;
    }

    // ---------- Veri ----------
    function secili() { return listeler.filter(function (l) { return !gizli[l.id]; }).map(function (l) { return l.id; }); }

    /** [bas, bit] gün aralığının öğelerini alır (≤400 günlük parçalarla) → dizi; hata olursa null. */
    function aralikIste(bas, bit) {
        var dahil = secili();
        if (!dahil.length) { bildir(''); return Promise.resolve([]); }
        var sorgu = dahil.length < listeler.length ? '&listeler=' + dahil.join(',') : '';
        var istekler = [];
        for (var b = bas; b <= bit; b += PARCA) {
            istekler.push(Ajanda.api('/api/takvim?baslangic=' + O.gunMetni(b) + '&bitis=' + O.gunMetni(Math.min(b + PARCA - 1, bit)) + sorgu));
        }
        var bas0 = istekBasla();
        return Promise.all(istekler).then(function (yanitlar) {
            istekBitti();
            var sonuc = [], kesildi = false;
            for (var i = 0; i < yanitlar.length; i++) {
                var y = yanitlar[i];
                if (!y.tamam) { bildir('Zaman çizelgesi yüklenemedi: ' + y.hata, true, yukle); return null; }
                kesildi = kesildi || !!y.veri.kesildi;
                sonuc = sonuc.concat(y.veri.ogeler.map(T.hazirla));
            }
            bildir(kesildi ? 'Çok fazla görev var; bir kısmı gösterilmiyor. Liste süzgecini daraltın.' : '');
            return yazimlariUygula(sonuc, bas0);
        });
    }

    /** Öğeleri id'ye göre birleştirir: sınırdaki çok günlü görev iki parçada da gelir; var olan (daha yeni) kalır. */
    function birlestir(yeniler) {
        var var_ = {};
        ogeler.forEach(function (o) { var_[o.id] = true; });
        yeniler.forEach(function (o) { if (!var_[o.id]) { ogeler.push(o); var_[o.id] = true; } });
    }

    /** Süzgeç değişti ya da ilk açılış: pencerenin tamamı yeniden alınır. */
    function yukle() {
        var benim = ++surum;
        yukleniyor = true;
        bildir('');
        // Pencere yükleme sürerken değişmez: genişletme yalnızca yükleniyor değilken başlar, süren genişletme de bu yüklemeyle eskir
        return aralikIste(pencere.bas, pencere.bit).then(function (liste) {
            if (benim !== surum) return; // daha yeni bir yükleme başladı; yukleniyor onundur
            yukleniyor = false;
            ogeler = liste || []; // hatada eski süzgecin görevleri gösterilmez
            ciz();
        });
    }

    /** Çizelge kenara yaklaştı: pencere o yönde ADIM gün genişler (yalnızca yeni parça alınır). */
    function genislet(yon) {
        if (yukleniyor) return;
        var yeni = yon < 0
            ? { bas: Math.max(pencere.bas - ADIM, bugunNo - EN_UZAK), bit: pencere.bas - 1 }
            : { bas: pencere.bit + 1, bit: Math.min(pencere.bit + ADIM, bugunNo + EN_UZAK) };
        if (yeni.bit < yeni.bas) return; // sınıra ulaşıldı
        var benim = surum;
        yukleniyor = true;
        aralikIste(yeni.bas, yeni.bit).then(function (liste) {
            if (benim !== surum) return; // süzgeç değişti: yukleniyor yeni yüklemeye aittir
            yukleniyor = false;
            if (!liste) return;
            birlestir(liste);
            pencere = { bas: Math.min(pencere.bas, yeni.bas), bit: Math.max(pencere.bit, yeni.bit) };
            ciz();
        });
    }

    // ---------- Not <-> öğe ----------
    /** Not nesnesinden (API) öğe; ana tarihi yoksa ya da çöpteyse null. */
    function notuOgeye(not) {
        if (not.silindi) return null;
        var e = O.anaTarih(not);
        if (!e) return null;
        var l = listeler.filter(function (x) { return x.id === not.liste_id; })[0];
        var d = e.deger;
        return T.hazirla({ id: not.id, baslik: not.baslik, liste_id: not.liste_id, liste_ad: not.liste_ad, liste_renk: l ? l.renk : 'adacayi',
            onem: not.onem, tamamlandi: not.tamamlandi, eklenti_id: e.id,
            tarih: d.tarih, saat: d.saat, bitis_tarih: d.bitis_tarih, bitis_saat: d.bitis_saat });
    }

    /** Öğeyi yerinde günceller; null ise ya da listesi gizliyse kaldırır. */
    function ogeYaz(notId, oge) {
        if (bekleyen > 0) yazimGunlugu.push({ id: notId, oge: oge });
        for (var i = ogeler.length - 1; i >= 0; i--) if (ogeler[i].id === notId) ogeler.splice(i, 1);
        if (oge && !gizli[oge.liste_id]) ogeler.push(oge);
    }

    // ---------- Çizelge ----------
    var panel = Ajanda.notPaneli.kur({
        sabit: true,
        turler: veri.turler,
        listeler: listeler,
        onDegisti: function (not) {
            ogeYaz(not.id, notuOgeye(not));
            if (not.olusan) ogeYaz(not.olusan.id, notuOgeye(not.olusan));   // süresiz tekrarın sıradaki görevi
            ciz();
        },
        onKapandi: function (neden, not) {
            if (not && !O.odakGeri(govde, ['not-' + not.id + '-baslik'])) baslikH.focus();
        }
    });

    var hedef = listeler.filter(function (l) { return l.id === veri.sistem_liste_id; })[0];
    var zaman = Ajanda.zamanCizelgesi.olustur({
        bugun: veri.bugun,
        hedefAd: hedef ? hedef.ad : null,
        notAc: function (oge, tetikleyici) { panel.ac(oge.id, tetikleyici); },
        gunAraligi: function (n) { return { bas: n.basGun, bit: n.sonGun, saat: n.saat, bitisSaat: n.bitis_saat, tam: T.tamMetin(n) }; },
        genislet: genislet,
        ekle: tarihliEkle
    });

    function ciz() { zaman.ciz(govde, ogeler, pencere); }

    /** Çizelgeden: ana tarihli (saatsiz, hazır "Zaman" türü) görev ekler; sistem listesine gider. */
    function tarihliEkle(baslik, tarih) {
        var tur = veri.turler.filter(function (t) { return t.hazir && t.tip === 'tarih'; })[0];
        if (!tur) return Promise.resolve({ tamam: false, hata: 'Zaman türü bulunamadı.' });
        return Ajanda.api('/api/notlar', { yontem: 'POST', govde: { baslik: baslik, liste_id: veri.sistem_liste_id, eklentiler: [{ tur_id: tur.id, deger: { tarih: tarih } }] } })
            .then(function (y) {
                if (y.tamam) {
                    ogeYaz(y.veri.id, notuOgeye(y.veri));
                    bildir('“' + y.veri.baslik + '” eklendi' + (gizli[y.veri.liste_id] ? '; “' + y.veri.liste_ad + '” listesi süzgeçte gizli olduğu için görünmüyor.' : '.'));
                    ciz();
                }
                return y;
            });
    }

    // ---------- Liste süzgeci (Takvim'dekiyle aynı biçim) ----------
    function suzgecCiz(odak) {
        var sayi = listeler.filter(function (l) { return !gizli[l.id]; }).length;
        var tumu = el('input', { type: 'checkbox', id: 'zs-liste-tumu', 'data-odak': 'liste-tumu' });
        tumu.checked = sayi === listeler.length;
        tumu.indeterminate = sayi > 0 && sayi < listeler.length;
        tumu.addEventListener('change', function () {
            gizli = {};
            if (!tumu.checked) listeler.forEach(function (l) { gizli[l.id] = true; });
            suzgecDegisti('liste-tumu');
        });
        var ul = el('ul', { 'class': 'tk-suzgec__liste' },
            el('li', null, el('label', { 'class': 'tk-suzgec__oge', 'for': 'zs-liste-tumu' }, tumu, el('span', { 'class': 'tk-suzgec__ad' }, 'Tümü'))));
        listeler.forEach(function (l) {
            var k = el('input', { type: 'checkbox', id: 'zs-liste-' + l.id, 'data-odak': 'liste-' + l.id });
            k.checked = !gizli[l.id];
            k.addEventListener('change', function () {
                if (k.checked) delete gizli[l.id]; else gizli[l.id] = true;
                suzgecDegisti('liste-' + l.id);
            });
            ul.appendChild(el('li', null, el('label', { 'class': 'tk-suzgec__oge', 'for': 'zs-liste-' + l.id }, k,
                el('span', { 'class': 'liste-kutu', 'data-renk': l.renk }, Ajanda.ikon(l.ikon, 16)),
                el('span', { 'class': 'tk-suzgec__ad' }, l.ad))));
        });
        suzgecKap.replaceChildren(el('h2', { 'class': 'tk-suzgec__baslik', id: 'zs-suzgec-baslik' }, 'Listeler'), ul);
        ul.setAttribute('aria-labelledby', 'zs-suzgec-baslik');
        if (odak) { var h = suzgecKap.querySelector('[data-odak="' + odak + '"]'); if (h) h.focus(); }
    }

    function suzgecDegisti(odak) {
        gizliYaz();
        suzgecCiz(odak);
        yukle();
    }

    suzgecCiz();
    yukle();   // ilk çizim veri gelince yapılır (boş "görev yok" görüntüsü çakılmasın)
})();
