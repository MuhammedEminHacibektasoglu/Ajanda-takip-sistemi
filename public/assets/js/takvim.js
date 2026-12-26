/*
 * Takvim sayfası: Gün · Hafta · Ay · Yıl, mini ay, liste süzgeci, hızlı ekleme, sürükleyerek tarih değiştirme.
 * Veri: GET /api/takvim?baslangic&bitis&listeler → {ogeler, kesildi} (yalnızca ana tarihli, çöpte olmayan notlar; en çok 5000, fazlası
 * kesildi: true ve sayfada uyarı). Yıl görünümü not yüklemez: GET /api/takvim/sayim?yil → {"Y-m-d": adet}; notlar güne gidilince yüklenir. Sayfa kabuğu PHP'den gelir;
 * notlar açılışta ve gezinirken API'den alınır (‹ › sayfayı yenilemez: history.pushState + popstate). Aralık hesabı tek yerdedir (takvim-tarih.js).
 * Görünen aralık zaten yüklüyse yeniden istek yapılmaz. Not eklenince/taşınınca/panelde değişince öğe yerinde güncellenir.
 * "Şimdi" çizgisi ve "bugün" sunucunun verdiği, kullanıcının saat dilimindeki dakikadan yürütülür (tarayıcı saat dilimi kullanılmaz).
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var O = Ajanda.notlarOrtak;
    var T = Ajanda.takvimTarih;
    var E = Ajanda.takvimEkle;
    var kok = document.getElementById('takvim-sayfasi');
    if (!kok) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var listeler = Ajanda.uygulamaVerisi().listeler;
    var GORUNUMLER = { gun: 'Gün', hafta: 'Hafta', ay: 'Ay', yil: 'Yıl' };
    var SURE_ADLARI = { gun: 'gün', hafta: 'hafta', ay: 'ay', yil: 'yıl' };
    var ILK_SAAT = 7;             // Gün/Hafta açılışta bu saate kaydırılır
    var SAAT_YUKSEKLIK = 48;      // takvim.css'teki --takvim-saat ile aynı
    var DEPO_ANAHTARI = 'takvim-gizli-listeler';
    var SINIR = 5000;             // sunucunun bir istekte verdiği en çok not (Takvim::SINIR)

    var govde = document.getElementById('tk-govde');
    var baslikH = document.getElementById('tk-baslik');
    var bildirimP = document.getElementById('tk-bildirim');
    var miniKap = document.getElementById('tk-mini');
    var suzgecKap = document.getElementById('tk-suzgec');
    var yan = document.getElementById('tk-yan');
    var yanOrtu = document.getElementById('tk-yan-ortu');
    var yanAc = document.getElementById('tk-yan-ac');
    var yanKapat = document.getElementById('tk-yan-kapat');
    var ana = document.getElementById('tk-ana');
    var oncekiD = document.getElementById('tk-onceki');
    var sonrakiD = document.getElementById('tk-sonraki');
    var bugunD = document.getElementById('tk-bugun');
    var ekleD = document.getElementById('tk-ekle');
    var uyariP = document.getElementById('tk-uyari');
    var segmentler = Array.prototype.slice.call(document.querySelectorAll('#tk-gorunum [data-gorunum]'));

    // ---------- Durum ----------
    var bugunNo = O.gunNo(veri.bugun);
    var yuklemeZamani = Date.now();
    var durum = { gorunum: veri.gorunum, ref: O.gunNo(veri.tarih), miniAy: 0 };
    durum.miniAy = T.ayBasi(durum.ref);
    var ogeler = [], yukluAna = null;       // ana görünümün notları ve yüklü gün aralığı {bas, bit, kesildi}
    var miniOgeler = [], yukluMini = null;  // mini ay ana aralığın dışına taşınca ayrı alınan notlar
    var yuklemeSirasi = 0;
    var sayim = {}, yukluSayimYil = null, sayimSurumu = 0; // Yıl görünümü: {gunNo: adet}, hangi yıl yüklü, geçersiz kılma sayacı
    // Yükleme sürerken yazılan notlar (id → son hâl): yanıt gelince üstüne uygulanır, yeni değişiklik eski yanıtla ezilmesin
    var yazimGunlugu = [], bekleyen = 0;
    var tasiyanlar = {};                    // taşıma isteği süren not id'leri (aynı not ikinci kez sürüklenemez)
    var yuklemeHatasi = false;
    var sonNotAnahtari = null;              // paneli açan düğmenin data-odak anahtarı (kapanınca odak o parçaya döner)
    var gizli = gizliOku();                 // gizlenen liste id'leri {id: true}
    var sonCizilen = null;                  // son çizilen görünüm (kaydırma konumunu korumak için)

    // ---------- Süzgeç saklama (localStorage: yalnızca kolaylık; erişilemezse sayfa yine çalışır) ----------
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

    // ---------- Saat ----------
    function simdiDk() {
        var toplam = veri.simdi_dk + Math.floor((Date.now() - yuklemeZamani) / 60000);
        return { gun: O.gunNo(veri.bugun) + Math.floor(toplam / 1440), dk: toplam % 1440 };
    }

    // ---------- Bildirim ----------
    function bildir(mesaj, hata) {
        bildirimP.textContent = mesaj;
        bildirimP.classList.toggle('tk__bildirim--hata', !!hata);
    }

    // ---------- Veri ----------
    function kapsar(yuklu, aralik) { return !!yuklu && yuklu.bas <= aralik.bas && yuklu.bit >= aralik.bit; }

    /** Kapsam: yüklü aralık istenen aralığı içerir. Kırpılmış (kesildi) yükleme yalnızca tam aynı aralık için geçerlidir. */
    function kapsar(yuklu, aralik) {
        if (!yuklu || yuklu.bas > aralik.bas || yuklu.bit < aralik.bit) return false;
        return !yuklu.kesildi || (yuklu.bas === aralik.bas && yuklu.bit === aralik.bit);
    }

    /** Bir yükleme isteği başlarken çağrılır: günlükteki konumu verir (bundan sonraki yazımlar yanıta uygulanır). */
    function istekBasla() { bekleyen++; return yazimGunlugu.length; }
    function istekBitti() { if (--bekleyen === 0) yazimGunlugu = []; }
    /** Yanıt listesine, istek başladıktan sonra yazılan notların son hâlini uygular. */
    function yazimlariUygula(liste, baslangic) {
        yazimGunlugu.slice(baslangic).forEach(function (y) {
            for (var i = liste.length - 1; i >= 0; i--) if (liste[i].id === y.id) liste.splice(i, 1);
            if (y.oge && !gizli[y.oge.liste_id]) liste.push(y.oge);
        });
        return liste;
    }

    function secili() { return listeler.filter(function (l) { return !gizli[l.id]; }).map(function (l) { return l.id; }); }
    function listeSorgusu(dahil) { return dahil.length < listeler.length ? '&listeler=' + dahil.join(',') : ''; }

    /** Aralığın notlarını alır → {ogeler, kesildi}; hata olursa null (bildirim verilir). Hiç liste seçili değilse boş döner. */
    function aralikIste(aralik) {
        var dahil = secili();
        if (!dahil.length) return Promise.resolve({ ogeler: [], kesildi: false });
        var adres = '/api/takvim?baslangic=' + O.gunMetni(aralik.bas) + '&bitis=' + O.gunMetni(aralik.bit) + listeSorgusu(dahil);
        var bas = istekBasla();
        return Ajanda.api(adres).then(function (y) {
            var sonuc = null;
            if (y.tamam) sonuc = { ogeler: yazimlariUygula(y.veri.ogeler.map(T.hazirla), bas), kesildi: !!y.veri.kesildi };
            else { yuklemeHatasi = true; bildir('Takvim yüklenemedi: ' + y.hata, true); }
            istekBitti();
            return sonuc;
        });
    }

    /** Yılın gün sayımı → {gunNo: adet}; hata olursa null. */
    function sayimIste(yil) {
        var dahil = secili();
        if (!dahil.length) return Promise.resolve({});
        return Ajanda.api('/api/takvim/sayim?yil=' + yil + listeSorgusu(dahil)).then(function (y) {
            if (!y.tamam) { yuklemeHatasi = true; bildir('Takvim yüklenemedi: ' + y.hata, true); return null; }
            var h = {};
            Object.keys(y.veri).forEach(function (k) { h[O.gunNo(k)] = y.veri[k]; });
            return h;
        });
    }

    /**
     * Görünen aralığın (ve mini ayın) notları yüklü değilse alır, sonra yeniden çizer. Yıl'da notlar değil gün sayımı alınır.
     * Yükleme başarısız olursa (ör. 1970-2100 dışı: 422) eski notlar çizilmez: boş çizilir ve hata bildirimi kalır.
     */
    function yukle() {
        var s = ++yuklemeSirasi;
        var anaAralik = T.aralik(durum.gorunum, durum.ref);
        var miniAralik = T.miniAralik(durum.miniAy);
        var adim = Promise.resolve();
        if (durum.gorunum === 'yil') {
            var yil = O.tarihParcalari(durum.ref).yil;
            if (yukluSayimYil !== yil) {
                var surum = sayimSurumu;
                govde.setAttribute('aria-busy', 'true');
                adim = sayimIste(yil).then(function (r) {
                    if (s !== yuklemeSirasi) return;
                    if (surum !== sayimSurumu) { yukle(); return; } // yüklenirken bir not değişti: sayım yeniden alınır
                    sayim = r === null ? {} : r;
                    yukluSayimYil = r === null ? null : yil;
                    if (r !== null && yuklemeHatasi) { yuklemeHatasi = false; bildir(''); }
                });
            }
        } else if (!kapsar(yukluAna, anaAralik)) {
            govde.setAttribute('aria-busy', 'true');
            adim = aralikIste(anaAralik).then(function (r) {
                if (s !== yuklemeSirasi) return;
                if (r === null) { ogeler = []; yukluAna = null; return; }
                ogeler = r.ogeler; yukluAna = { bas: anaAralik.bas, bit: anaAralik.bit, kesildi: r.kesildi };
                if (yuklemeHatasi) { yuklemeHatasi = false; bildir(''); }
            });
        }
        adim.then(function () {
            if (s !== yuklemeSirasi) return null;
            if (kapsar(yukluAna, miniAralik) || kapsar(yukluMini, miniAralik)) return null;
            return aralikIste(miniAralik).then(function (r) {
                if (s !== yuklemeSirasi) return;
                if (r === null) { miniOgeler = []; yukluMini = null; return; }
                miniOgeler = r.ogeler; yukluMini = { bas: miniAralik.bas, bit: miniAralik.bit, kesildi: r.kesildi };
            });
        }).then(function () {
            if (s !== yuklemeSirasi) return;
            govde.removeAttribute('aria-busy');
            ciz();
        });
    }

    /** Süzgeç değişince eski notlar atılır, yeniden alınır. */
    function onbellegiAt() { ogeler = []; miniOgeler = []; yukluAna = null; yukluMini = null; sayim = {}; yukluSayimYil = null; sayimSurumu++; }

    /** Not nesnesinden (API) takvim öğesi; ana tarihi yoksa ya da çöpteyse null. */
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

    /** Öğeyi (varsa) iki depoda da yerinde günceller; null ise o notu kaldırır. Gizli listenin notu eklenmez. */
    function ogeYaz(notId, oge) {
        if (bekleyen > 0) yazimGunlugu.push({ id: notId, oge: oge });
        [ogeler, miniOgeler].forEach(function (d) {
            for (var i = d.length - 1; i >= 0; i--) if (d[i].id === notId) d.splice(i, 1);
            if (oge && !gizli[oge.liste_id]) d.push(oge);
        });
        // Yıl sayımı bu yazımı bilmez: geçersiz kılınır, Yıl görünümündeysek hemen yeniden alınır
        sayimSurumu++; yukluSayimYil = null;
        if (durum.gorunum === 'yil') yukle();
    }

    // ---------- Çizim ----------
    var Z = Ajanda.takvimIzgara.olustur({
        gunSec: gunSec,
        gunAc: function (no) { git('gun', no, null); },
        ayAc: function (no) { git('ay', no, null); },
        notAc: function (oge, tetik) { notAc(oge, tetik); },
        kilitli: function (oge) { return !!tasiyanlar[oge.id]; },
        ekleAc: ekleAc,
        dahaAc: function (s) {
            E.gunListesi({ baslik: T.uzunGun(s.gun), ogeler: s.ogeler, ankraj: s.ankraj, tetikleyici: s.tetikleyici,
                ac: function (oge, tetik) { notAc(oge, tetik); } });
        },
        tasi: tasi
    });

    function baslikMetni() {
        var p = O.tarihParcalari(durum.ref);
        if (durum.gorunum === 'yil') return String(p.yil);
        if (durum.gorunum === 'gun') return T.uzunGun(durum.ref);
        if (durum.gorunum === 'hafta') {
            var b = O.tarihParcalari(T.haftaBasi(durum.ref)), s = O.tarihParcalari(T.haftaBasi(durum.ref) + 6);
            if (b.ay === s.ay && b.yil === s.yil) return O.AY_ADLARI[b.ay] + ' ' + b.yil;
            return O.AYLAR[b.ay] + ' ' + b.yil + ' – ' + O.AYLAR[s.ay] + ' ' + s.yil;
        }
        return O.AY_ADLARI[p.ay] + ' ' + p.yil;
    }

    /** Odağı olan öğenin anahtarı (data-odak); yeniden çizimden sonra geri verilir. */
    function odakAnahtari() {
        var a = document.activeElement;
        return a && (govde.contains(a) || yan.contains(a)) ? a.getAttribute('data-odak') : null;
    }

    /** data-odak anahtarıyla düğmeyi bulur. not-<id>-<gün> bulunamazsa (not başka güne/parçaya geçti) aynı notun herhangi bir parçası. */
    function odakBul(anahtar) {
        var h = document.querySelector('[data-odak="' + anahtar + '"]');
        if (!h) {
            var m = /^not-(\d+)-/.exec(anahtar);
            if (m) h = document.querySelector('[data-odak^="not-' + m[1] + '-"]');
        }
        return h && !h.hidden ? h : null;
    }

    /** Odağı nota geri verir: önce tercih edilen anahtar (paneli açan parça), yoksa notun herhangi bir parçası. */
    function notaOdak(notId, tercih) {
        var h = (tercih && odakBul(tercih)) || odakBul('not-' + notId + '-0');
        if (h) h.focus();
        return !!h;
    }

    function notAc(oge, tetik) {
        sonNotAnahtari = tetik && tetik.getAttribute ? tetik.getAttribute('data-odak') : null;
        panel.ac(oge.id, tetik);
    }

    function uyariCiz() {
        var kes = durum.gorunum !== 'yil' && !!yukluAna && yukluAna.kesildi && kapsar(yukluAna, T.aralik(durum.gorunum, durum.ref));
        uyariP.hidden = !kes;
        uyariP.textContent = kes ? 'Bu aralıkta çok fazla görev var: ilk ' + SINIR + ' görev gösteriliyor. Aralığı daraltmak için Gün ya da Hafta görünümüne geçin.' : '';
    }

    function ciz(odak) {        var anahtar = odak || odakAnahtari();
        var eskiKaydirma = govde.querySelector('.sa');
        var kaydirma = eskiKaydirma ? { ust: eskiKaydirma.scrollTop, sol: eskiKaydirma.scrollLeft } : null;
        var s = simdiDk();

        baslikH.textContent = baslikMetni();
        segmentler.forEach(function (d) { d.setAttribute('aria-pressed', d.getAttribute('data-gorunum') === durum.gorunum ? 'true' : 'false'); });
        var birim = SURE_ADLARI[durum.gorunum];
        oncekiD.setAttribute('aria-label', 'Önceki ' + birim);
        sonrakiD.setAttribute('aria-label', 'Sonraki ' + birim);

        var d = { ref: durum.ref, bugunNo: bugunNo, ogeler: ogeler, sayim: sayim, simdiDk: s.dk };
        if (durum.gorunum === 'ay') Z.ay(govde, d);
        else if (durum.gorunum === 'yil') Z.yil(govde, d);
        else Z.saatli(govde, d, durum.gorunum === 'gun' ? 1 : 7);
        govde.setAttribute('data-gorunum', durum.gorunum);

        var sa = govde.querySelector('.sa');
        if (sa) {
            if (kaydirma && (sonCizilen === 'gun' || sonCizilen === 'hafta')) { sa.scrollTop = kaydirma.ust; sa.scrollLeft = kaydirma.sol; }
            else sa.scrollTop = ILK_SAAT * SAAT_YUKSEKLIK - 12;
        }
        sonCizilen = durum.gorunum;

        miniCiz();
        suzgecCiz();
        uyariCiz();
        if (anahtar) {
            var h = odakBul(anahtar);
            if (h) h.focus();
        }
    }

    function miniCiz() {
        var p = O.tarihParcalari(durum.miniAy);
        var aralik = T.miniAralik(durum.miniAy);
        var kaynak = kapsar(yukluAna, aralik) ? ogeler : miniOgeler;
        var onceki = el('button', { type: 'button', 'class': 'ikon-dugme', 'data-odak': 'mini-onceki', 'aria-label': 'Mini takvim: önceki ay' }, Ajanda.ikon('ok-sol', 20));
        var sonraki = el('button', { type: 'button', 'class': 'ikon-dugme', 'data-odak': 'mini-sonraki', 'aria-label': 'Mini takvim: sonraki ay' }, Ajanda.ikon('ok-sag', 20));
        var baslik = el('p', { 'class': 'mini-ust__baslik', 'aria-live': 'polite' }, O.AY_ADLARI[p.ay] + ' ' + p.yil);
        var izgara = el('div');
        miniKap.replaceChildren(el('div', { 'class': 'mini-ust' }, baslik, onceki, sonraki), izgara);
        Z.mini(izgara, { ref: durum.ref, bugunNo: bugunNo, miniAy: durum.miniAy, sayim: T.gunSayimi(kaynak, aralik.bas, aralik.bit) });
        function kaydir(n) { durum.miniAy = T.ayEkle(durum.miniAy, n); ciz('mini-' + (n < 0 ? 'onceki' : 'sonraki')); yukle(); }
        onceki.addEventListener('click', function () { kaydir(-1); });
        sonraki.addEventListener('click', function () { kaydir(1); });
    }

    function suzgecCiz() {
        var secili = listeler.filter(function (l) { return !gizli[l.id]; }).length;
        var tumu = el('input', { type: 'checkbox', id: 'tk-liste-tumu', 'data-odak': 'liste-tumu' });
        tumu.checked = secili === listeler.length;
        tumu.indeterminate = secili > 0 && secili < listeler.length;
        tumu.addEventListener('change', function () {
            gizli = {};
            if (!tumu.checked) listeler.forEach(function (l) { gizli[l.id] = true; });
            suzgecDegisti('liste-tumu');
        });
        var ul = el('ul', { 'class': 'tk-suzgec__liste' },
            el('li', null, el('label', { 'class': 'tk-suzgec__oge', 'for': 'tk-liste-tumu' }, tumu, el('span', { 'class': 'tk-suzgec__ad' }, 'Tümü'))));
        listeler.forEach(function (l) {
            var k = el('input', { type: 'checkbox', id: 'tk-liste-' + l.id, 'data-odak': 'liste-' + l.id });
            k.checked = !gizli[l.id];
            k.addEventListener('change', function () {
                if (k.checked) delete gizli[l.id]; else gizli[l.id] = true;
                suzgecDegisti('liste-' + l.id);
            });
            ul.appendChild(el('li', null, el('label', { 'class': 'tk-suzgec__oge', 'for': 'tk-liste-' + l.id }, k,
                el('span', { 'class': 'liste-kutu', 'data-renk': l.renk }, Ajanda.ikon(l.ikon, 16)),
                el('span', { 'class': 'tk-suzgec__ad' }, l.ad))));
        });
        suzgecKap.replaceChildren(el('h2', { 'class': 'tk-suzgec__baslik', id: 'tk-suzgec-baslik' }, 'Listeler'), ul);
        ul.setAttribute('aria-labelledby', 'tk-suzgec-baslik');
    }

    function suzgecDegisti(odak) {
        gizliYaz();
        onbellegiAt();
        ciz(odak);
        yukle();
    }

    // ---------- Gezinme ----------
    function adres() { return '/takvim?gorunum=' + durum.gorunum + '&tarih=' + O.gunMetni(durum.ref); }
    function gecmisYaz(ekle) {
        try { history[ekle ? 'pushState' : 'replaceState'](null, '', adres()); } catch (h) { /* adres güncellenemedi: sayfa yine çalışır */ }
    }

    /** Görünüm ve/ya da referans gün değişir (geçmişe yeni kayıt eklenir). odak: yeniden çizimde odaklanacak data-odak anahtarı. */
    function git(gorunum, ref, odak) {
        var degisti = gorunum !== durum.gorunum || ref !== durum.ref; // değişmediyse (ör. zaten bugündeyken "Bugün") geçmişe kayıt eklenmez
        durum.gorunum = gorunum;
        durum.ref = ref;
        durum.miniAy = T.ayBasi(ref);
        gecmisYaz(degisti);
        ciz(odak);
        yukle();
    }

    /** Aynı görünümde seçili günü değiştirir (adres değişir, geçmiş kaydı eklenmez). konum: odak anahtarının öneki ya da null. */
    function gunSec(no, konum) {
        if (no === durum.ref && !konum) return;
        durum.ref = no;
        durum.miniAy = T.ayBasi(no);
        gecmisYaz(false);
        ciz(konum ? konum + '-' + no : undefined);
        yukle();
    }

    function adim(yon) {
        var r = durum.ref;
        if (durum.gorunum === 'gun') r += yon;
        else if (durum.gorunum === 'hafta') r += 7 * yon;
        else r = T.ayEkle(r, durum.gorunum === 'ay' ? yon : 12 * yon);
        git(durum.gorunum, r, null);
    }

    oncekiD.addEventListener('click', function () { adim(-1); });
    sonrakiD.addEventListener('click', function () { adim(1); });
    bugunD.addEventListener('click', function () { git(durum.gorunum, bugunNo, null); });
    segmentler.forEach(function (d) {
        d.addEventListener('click', function () {
            var g = d.getAttribute('data-gorunum');
            if (g !== durum.gorunum) git(g, durum.ref, null);
        });
    });
    window.addEventListener('popstate', function () {
        var q = new URLSearchParams(location.search);
        var g = q.get('gorunum');
        durum.gorunum = GORUNUMLER[g] ? g : 'ay';
        var t = q.get('tarih');
        durum.ref = /^\d{4}-\d{2}-\d{2}$/.test(t || '') && !isNaN(Date.parse(t)) ? O.gunNo(t) : bugunNo;
        durum.miniAy = T.ayBasi(durum.ref);
        ciz();
        yukle();
    });

    // ---------- Panel ----------
    var panel = Ajanda.notPaneli.kur({
        turler: veri.turler,
        listeler: listeler,
        onDegisti: function (not) {
            ogeYaz(not.id, notuOgeye(not));
            if (not.olusan) ogeYaz(not.olusan.id, notuOgeye(not.olusan));   // süresiz tekrarın sıradaki görevi
            ciz();
        },
        onKapandi: function (neden, not) {
            if (not && !notaOdak(not.id, sonNotAnahtari)) baslikH.focus();
        }
    });

    // ---------- Ekleme ve taşıma ----------
    function ekleAc(s) {
        E.ekleKutusu({
            gun: s.gun, saat: s.saat, bitisGun: s.bitisGun, bitisSaat: s.bitisSaat, ankraj: s.ankraj, bugunNo: bugunNo, listeler: listeler,
            tetikleyici: s.tetikleyici || (s.odak ? function () { return govde.querySelector('[data-odak="' + s.odak + '"]'); } : null),
            kapandi: s.kapandi,
            ekle: function (g) { return notEkle(s.gun, g); }
        });
    }

    /** Tek hazır zaman türü ("Zaman", tip tarih). */
    function hazirTur() {
        return veri.turler.filter(function (t) { return t.hazir && t.tip === 'tarih'; })[0];
    }

    /** Ana tarih eklentisiyle görev ekler: bitiş yoksa tek an/gün, varsa aralık (saatsiz ya da saatli). */
    function notEkle(gun, g) {
        var aralik = !!g.bitisTarih;
        var tur = hazirTur();
        if (!tur) return Promise.resolve({ tamam: false, hata: 'Zaman türü bulunamadı.' });
        var deger = { tarih: O.gunMetni(gun) };
        if (g.saat) deger.saat = g.saat;
        if (aralik) {
            deger.bitis_tarih = g.bitisTarih;
            deger.bitis_saat = g.saat ? g.bitisSaat : null;
            deger.guvence = !!g.guvence;
        }
        return Ajanda.api('/api/notlar', { yontem: 'POST', govde: { baslik: g.baslik, liste_id: g.listeId, eklentiler: [{ tur_id: tur.id, deger: deger }], tekrar: g.tekrar } })
            .then(function (y) {
                if (y.tamam) {
                    eklendi(y.veri);
                    if (g.tekrar) { yukluAna = yukluMini = null; yukle(); }   // öteki tekrarlar da görünsün
                }
                return y;
            });
    }

    function eklendi(not) {
        var oge = notuOgeye(not);
        if (!oge) return;
        if (gizli[not.liste_id]) {
            bildir('“' + not.baslik + '” eklendi, ancak “' + not.liste_ad + '” listesi takvimde gizli.');
            return;
        }
        ogeYaz(not.id, oge);
        ciz();
        notaOdak(not.id, null);
        bildir('“' + not.baslik + '” eklendi: ' + T.tamMetin(oge) + '.' + (!not.seri ? '' : not.seri.surekli ? ' Tamamlayınca sıradaki oluşur.' : ' Tekrarlarıyla toplam ' + not.seri.toplam + ' görev.'));
    }

    /** Sürüklemeden: notun ana tarihini gunFarki gün + dakikaFarki dakika kaydırır (süre korunur). */
    function tasi(n, gunFarki, dakikaFarki) {
        var deger;
        if (n.tamGun) {
            deger = { tarih: O.gunMetni(n.basGun + gunFarki), saat: null };
            if (n.bitis_tarih) deger.bitis_tarih = O.gunMetni(O.gunNo(n.bitis_tarih) + gunFarki);
        } else {
            var f = gunFarki * 1440 + dakikaFarki;
            var b = T.ayir(n.basDk + f);
            deger = { tarih: O.gunMetni(b.gun), saat: T.saatMetni(b.dk) };
            if (n.saklananBitDk !== null) {
                var e = T.ayir(n.saklananBitDk + f);
                deger.bitis_tarih = O.gunMetni(e.gun); deger.bitis_saat = T.saatMetni(e.dk);
            }
        }
        if (tasiyanlar[n.id]) return; // önceki taşıma yanıtı gelmeden aynı not yeniden taşınmaz (sürükleme zaten başlamaz)
        tasiyanlar[n.id] = true;
        bildir('“' + n.baslik + '” taşınıyor…');
        Ajanda.api('/api/eklentiler/' + n.eklenti_id, { yontem: 'POST', govde: { deger: deger } }).then(function (y) {
            delete tasiyanlar[n.id];
            if (y.vazgecildi) { bildir('“' + n.baslik + '” taşınmadı (çakışma nedeniyle vazgeçildi).'); return; }
            if (!y.tamam) { bildir('Taşınamadı: ' + y.hata, true); return; }
            var yeni = notuOgeye(y.veri.not);
            panel.guncelle(y.veri.not); // açık ayrıntı paneli yeni tarihi göstersin
            ogeYaz(n.id, yeni);
            ciz();
            notaOdak(n.id, null);
            bildir('“' + n.baslik + '” taşındı: ' + (yeni ? T.tamMetin(yeni) : '') + '.');
        });
    }

    ekleD.addEventListener('click', function () {
        var r = ekleD.getBoundingClientRect();
        ekleAc({ gun: durum.ref, saat: null, ankraj: { left: r.left, right: r.right, top: r.top, bottom: r.bottom }, tetikleyici: ekleD, odak: null });
    });

    // ---------- Kenar çubuğu çekmecesi (1000px altı) ----------
    var kucuk = window.matchMedia('(max-width: 999px)');
    var cekmeceAcik = false;
    function arkaPlan() {
        return [ana, document.getElementById('menu'), document.getElementById('ust-cubuk'), document.getElementById('atla-baglanti')]
            .filter(function (e) { return !!e; });
    }
    function cekmece(ac, odakDon) {
        cekmeceAcik = ac && kucuk.matches;
        yan.classList.toggle('tk__yan--acik', cekmeceAcik);
        yanOrtu.hidden = !cekmeceAcik;
        yanAc.setAttribute('aria-expanded', cekmeceAcik ? 'true' : 'false');
        arkaPlan().forEach(function (e) { e.inert = cekmeceAcik; });
        if (cekmeceAcik) yanKapat.focus();
        else if (odakDon) yanAc.focus();
    }
    yanAc.addEventListener('click', function () { cekmece(true, false); });
    yanKapat.addEventListener('click', function () { cekmece(false, true); });
    yanOrtu.addEventListener('click', function () { cekmece(false, true); });
    document.addEventListener('keydown', function (o) {
        if (o.key === 'Escape' && cekmeceAcik && !o.defaultPrevented) { cekmece(false, true); }
    });
    kucuk.addEventListener('change', function () { if (!kucuk.matches) cekmece(false, false); });

    // ---------- Kısayollar: t bugün, g/h/a/y görünüm ----------
    document.addEventListener('keydown', function (o) {
        if (o.defaultPrevented || o.ctrlKey || o.metaKey || o.altKey || o.shiftKey) return;
        var h = o.target;
        if (h && (/^(INPUT|SELECT|TEXTAREA)$/.test(h.tagName) || h.isContentEditable)) return;
        if (cekmeceAcik || E.acikMi() || panel.acikMi() || document.querySelector('dialog[open]')) return;
        var tus = o.key.toLowerCase();
        if (tus === 't') git(durum.gorunum, bugunNo, null);
        else if (tus === 'g') git('gun', durum.ref, null);
        else if (tus === 'h') git('hafta', durum.ref, null);
        else if (tus === 'a') git('ay', durum.ref, null);
        else if (tus === 'y') git('yil', durum.ref, null);
        else return;
        o.preventDefault();
    });

    // ---------- Zaman: "şimdi" çizgisi dakikada bir, gün değişince "bugün" ----------
    setInterval(function () {
        var s = simdiDk();
        if (s.gun !== bugunNo) { bugunNo = s.gun; ciz(); return; }
        Z.simdiGuncelle(govde, s.dk);
    }, 20000);

    // ---------- Açılış ----------
    gecmisYaz(false); // geçersiz ya da eksik adres parametreleri düzeltilmiş hâliyle yazılır
    ciz();
    yukle();
})();
