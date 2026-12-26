/*
 * Gelen Kutusu: Ajanda düzeni (Gün / Hafta), gecikenler, önemli notlar, tamamlama, erteleme, not ayrıntı paneli.
 * Veri: GET /api/gelen-kutusu?gorunum&tarih → {gecikenler, eski_gecikenler:{toplam, notlar}, gunler:[{tarih, notlar}], onemli, tarihsiz:{toplam, notlar}, bugun, gun_sayisi}.
 * İlk veri sayfaya gömülüdür; ‹ › ve görünüm seçici sayfayı yenilemez (history.pushState + popstate).
 * Gün hesapları metin günleri üzerindendir (notlar-ortak.js gün numaraları): saat dilimi kayması olmaz; "bugün" sunucudan gelir.
 * Her değişiklik yerel veriyi günceller ya da veriyi yeniden alır; çizim her seferinde baştan yapılır, odak ve kaydırma korunur.
 * Periyodik soru kartları (sunucu çizer, "Bugün atla" gelen-kutusu-sorular.js'te): Ajanda.gelenKutusu.sorularKap.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var O = Ajanda.notlarOrtak;
    var kok = document.getElementById('gelen-kutusu');
    if (!kok) return;

    var sayfa = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var listeler = Ajanda.uygulamaVerisi().listeler;
    var govde = document.getElementById('gk-govde');
    var baslikH = document.getElementById('gk-baslik');
    var aralikP = document.getElementById('gk-aralik');
    var bildirimP = document.getElementById('gk-bildirim');
    var oncekiD = document.getElementById('gk-onceki');
    var sonrakiD = document.getElementById('gk-sonraki');
    var bugunD = document.getElementById('gk-bugun');
    var segmentler = Array.prototype.slice.call(document.querySelectorAll('#gk-gorunum [data-gorunum]'));

    var veri = sayfa.veri;
    var gorunum = veri.gorunum;
    var ref = O.gunNo(veri.tarih);
    var bugunNo = O.gunNo(veri.bugun);
    var yuklemeSirasi = 0;
    var tazeleZamani = null;
    var acikGruplar = {};   // katlanır grup anahtarı -> açık mı (çizim baştan yapıldığı için burada tutulur)

    // Periyodik soru kartlarının kabı ve veriyi tazeleme kancası
    Ajanda.gelenKutusu = { sorularKap: document.getElementById('gk-sorular'), yenile: function () { return yukle(true); },
        // Bildirim listesinden görev, sayfadan ayrılmadan ayrıntı panelinde açılır (bildirim.js)
        notAc: function (id, tetik) { panel.ac(id, tetik); } };

    // ---------- Yardımcılar ----------
    function bildir(mesaj, hata) {
        bildirimP.textContent = mesaj;
        bildirimP.classList.toggle('gk__bildirim--hata', !!hata);
    }

    /** "9 Ara" */
    function kisaGun(metin) { var p = O.tarihParcalari(O.gunNo(metin)); return p.gun + ' ' + O.AYLAR[p.ay]; }
    function uzunGun(no) {
        var p = O.tarihParcalari(no);
        return p.gun + ' ' + O.AY_ADLARI[p.ay] + ' ' + p.yil + ' ' + ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'][O.haftaninGunu(no)];
    }
    function haftaBasi(no) { return no - ((O.haftaninGunu(no) + 6) % 7); }

    function aralikMetni() {
        if (gorunum === 'gun') return uzunGun(ref);
        var b = haftaBasi(ref), s = b + 6, pb = O.tarihParcalari(b), ps = O.tarihParcalari(s);
        return pb.gun + (pb.ay !== ps.ay ? ' ' + O.AY_ADLARI[pb.ay] : '') + ' – ' + ps.gun + ' ' + O.AY_ADLARI[ps.ay] + ' ' + ps.yil;
    }

    function adres(g, r) { return '/gelen-kutusu' + (g === 'hafta' ? '?gorunum=hafta' : '') + (r !== bugunNo ? (g === 'hafta' ? '&' : '?') + 'tarih=' + O.gunMetni(r) : ''); }

    /** Notun her yerdeki (gecikenler, günler, önemli) kopyalarına işlem uygular. */
    function herKopya(notId, is) {
        veri.gecikenler.forEach(function (o) { if (o.id === notId) is(o); });
        [veri.onemli, veri.eski_gecikenler.notlar, veri.tarihsiz.notlar].forEach(function (g) { g.forEach(function (o) { if (o.id === notId) is(o); }); });
        veri.gunler.forEach(function (g) { g.notlar.forEach(function (o) { if (o.id === notId) is(o); }); });
    }

    // ---------- Kart ----------
    function odakAnahtari(tur, o, grup) { return tur + '-' + o.id + '-' + grup; }

    /** o: öğe; grup: odak anahtarı eki; ust: kartın üstündeki küçük metin (saat aralığı, tarih…) */
    function kart(o, grup, ust) {
        var bitti = o.tamamlandi;
        var onay = el('input', { type: 'checkbox', 'aria-label': '“' + o.baslik + '” tamamlandı', 'data-odak': odakAnahtari('onay', o, grup) });
        onay.checked = bitti;
        onay.addEventListener('change', function () { tamamla(o, onay); });

        var baslik = el('button', { type: 'button', 'class': 'gk-kart__baslik', 'data-odak': odakAnahtari('not', o, grup), 'aria-haspopup': panel.sabitMi() ? null : 'dialog' }, o.baslik);
        baslik.addEventListener('click', function () { panel.ac(o.id, baslik); });

        var alt = el('p', { 'class': 'gk-kart__alt' },
            el('span', { 'class': 'gk-kart__liste' }, el('span', { 'class': 'gk-kart__nokta', 'aria-hidden': 'true' }), o.liste_ad));
        if (o.onem) alt.appendChild(Ajanda.onemRozeti(o.onem));
        var tekrar = O.tekrarIsareti(o);
        if (tekrar) alt.appendChild(tekrar);
        if (o.gun_etiketi) alt.appendChild(el('span', null, o.gun_etiketi));

        var ic = el('div', { 'class': 'gk-kart__ic' });
        if (ust) ic.appendChild(ust);
        ic.appendChild(baslik);
        ic.appendChild(alt);
        if (o.eklenti_ozeti) ic.appendChild(el('p', { 'class': 'gk-kart__ozet' }, o.eklenti_ozeti));

        var kartEl = el('article', { 'class': 'gk-kart' + (bitti ? ' gk-kart--bitti' : ''), 'data-renk': o.liste_renk },
            el('label', { 'class': 'gk-kart__onay' }, onay), ic);
        if (o.tarih) {
            var ertele = el('button', { type: 'button', 'class': 'ikon-dugme gk-kart__ertele', 'aria-haspopup': 'menu', 'aria-expanded': 'false',
                'aria-label': '“' + o.baslik + '” ertele', 'data-odak': odakAnahtari('ertele', o, grup) }, Ajanda.ikon('ertele', 20));
            ertele.addEventListener('click', function () { erteleMenusu(o, ertele); });
            kartEl.appendChild(ertele);
        }
        return kartEl;
    }

    function ustMetin(sinif, metin) { return el('p', { 'class': sinif }, metin); }

    // ---------- Gruplar ----------
    function grupBasligi(ad, sayi, id) {
        return el('h2', { 'class': 'gk-grup__baslik', id: id }, ad, el('span', { 'class': 'rozet' }, String(sayi)));
    }

    function gecikenListesi(notlar) {
        var ul = el('ul', { 'class': 'gk-liste' });
        notlar.forEach(function (o) {
            var son = o.bitis_tarih || o.tarih;
            var yil = o.gecikme_gun > 300 ? ' ' + son.slice(0, 4) : '';   // "9 Ara" bir yıl öncesiyse yanıltmasın
            var metin = kisaGun(son) + yil + (o.saat && !o.bitis_tarih ? ' ' + o.saat : '') + ' · ' + o.gecikme_gun + ' gün gecikti';
            ul.appendChild(el('li', null, kart(o, 'geciken', ustMetin('gk-kart__tarih gk-kart__tarih--gecikme', metin))));
        });
        return ul;
    }

    function gecikenGrubu() {
        return el('section', { 'class': 'gk-grup', 'aria-labelledby': 'gk-geciken' }, grupBasligi('Gecikenler', veri.gecikenler.length, 'gk-geciken'), gecikenListesi(veri.gecikenler));
    }

    /** Kapalı gelen grup. grup: {toplam, notlar}; toplam gösterilenden çoksa altında söylenir. */
    function katlanirGrup(anahtar, ad, grup, liste) {
        var d = el('details', { 'class': 'gk-grup gk-katlanir' },
            el('summary', { 'data-odak': 'grup-' + anahtar }, Ajanda.ikon('ok-asagi', 16), el('h2', null, ad), el('span', { 'class': 'rozet' }, String(grup.toplam))),
            liste,
            grup.toplam > grup.notlar.length ? el('p', { 'class': 'soluk' }, 'İlk ' + grup.notlar.length + ' görev gösteriliyor. Kalanlar kendi listelerinde.') : null);
        d.open = !!acikGruplar[anahtar];
        d.addEventListener('toggle', function () { acikGruplar[anahtar] = d.open; });
        return d;
    }

    function tarihsizListesi() {
        var ul = el('ul', { 'class': 'gk-liste' });
        veri.tarihsiz.notlar.forEach(function (o) { ul.appendChild(el('li', null, kart(o, 'tarihsiz', null))); });
        return ul;
    }

    function onemliGrubu() {
        var ul = el('ul', { 'class': 'gk-liste' });
        veri.onemli.forEach(function (o) {
            var metin = o.tarih ? kisaGun(o.tarih) + (o.saat ? ' ' + o.saat : '') : 'Tarihsiz';
            ul.appendChild(el('li', null, kart(o, 'onemli', ustMetin('gk-kart__tarih', metin))));
        });
        return el('section', { 'class': 'gk-grup', 'aria-labelledby': 'gk-onemli' }, grupBasligi('Önemli', veri.onemli.length, 'gk-onemli'), ul);
    }

    function bosDurum(tamamenBos, bugunMu) {
        var d = el('div', { 'class': 'gk-gun__bos' }, el('p', { 'class': 'gk-gun__bos-metin' }, bugunMu ? 'Bugün için planlanmış bir şey yok.' : 'Bu gün için planlanmış bir şey yok.'));
        if (tamamenBos) {
            d.appendChild(el('div', { 'class': 'gk-gun__bos-eylem' },
                el('a', { 'class': 'dugme dugme--birincil', href: '/yeni-gorev' }, Ajanda.ikon('arti', 18), el('span', null, 'Yeni görev')),
                el('a', { 'class': 'dugme dugme--ikincil', href: '/takvim?tarih=' + veri.tarih }, Ajanda.ikon('takvim', 18), el('span', null, 'Takvime git'))));
        }
        return d;
    }

    function gunGrubu(g, onceki, tamamenBos) {
        var no = O.gunNo(g.tarih);
        var p = O.tarihParcalari(no);
        var fark = no - bugunNo;
        var rozet = fark === 0 ? 'Bugün' : fark === 1 ? 'Yarın' : null;
        var bos = g.notlar.length === 0;
        var sinif = 'gk-gun' + (fark === 0 ? ' gk-gun--bugun' : '') + (bos ? ' gk-gun--bos' : '');
        var tarihKutusu = el('div', { 'class': 'gk-gun__tarih' },
            el('span', { 'class': 'gk-gun__sayi' }, String(p.gun)),
            el('span', { 'class': 'gk-gun__ad' }, O.GUN_ADLARI[O.haftaninGunu(no)]));
        var oncekiAy = onceki === null ? null : O.tarihParcalari(O.gunNo(onceki)).ay;
        if (oncekiAy !== p.ay) tarihKutusu.insertBefore(el('span', { 'class': 'gk-gun__ay' }, O.AYLAR[p.ay]), tarihKutusu.firstChild);
        if (rozet) tarihKutusu.appendChild(el('span', { 'class': 'rozet gk-gun__rozet' }, rozet));

        var icerik;
        if (bos) {
            // Gün görünümünde yalnızca bugün (referans gün) notsuz gelir; haftada notsuz günler tek satırdır
            icerik = gorunum === 'hafta' ? el('p', { 'class': 'gk-gun__bos' }, 'Boş gün') : bosDurum(tamamenBos, fark === 0);
        } else {
            icerik = el('ul', { 'class': 'gk-liste' });
            g.notlar.forEach(function (o) {
                var saat = el('div', { 'class': 'gk-saat' }, o.saat_etiketi);
                var ust = o.aralik ? ustMetin('gk-kart__aralik', o.aralik) : null;
                icerik.appendChild(el('li', { 'class': 'gk-satir' + (o.tamamlandi ? ' gk-satir--bitti' : '') },
                    saat, el('div', { 'class': 'gk-cizgi', 'aria-hidden': 'true' }), kart(o, g.tarih, ust)));
            });
        }
        return el('section', { 'class': sinif, 'aria-label': uzunGun(no) + (rozet ? ', ' + rozet : '') }, tarihKutusu, icerik);
    }

    // ---------- Çizim ----------
    function ciz() {
        var odak = document.activeElement && govde.contains(document.activeElement) ? document.activeElement.getAttribute('data-odak') : null;
        var kaydirma = window.scrollY;
        var parcalar = [];
        // Aralıktaki not sayısı sunucu sınırını aştıysa liste eksik olabilir
        if (veri.kesildi) parcalar.push(el('p', { 'class': 'gk__kesildi', role: 'status' }, 'Bu aralıkta çok fazla görev var; liste eksik olabilir. Daha dar bir aralığa bakın.'));
        if (veri.gecikenler.length) parcalar.push(gecikenGrubu());
        if (veri.eski_gecikenler.toplam) parcalar.push(katlanirGrup('eski', '30 günden uzun süredir gecikenler', veri.eski_gecikenler, gecikenListesi(veri.eski_gecikenler.notlar)));
        var tamamenBos = !veri.gecikenler.length && !veri.onemli.length && veri.gunler.every(function (g) { return g.notlar.length === 0; });
        var onceki = null;
        veri.gunler.forEach(function (g) { parcalar.push(gunGrubu(g, onceki, tamamenBos && gorunum === 'gun')); onceki = g.tarih; });
        if (veri.onemli.length) parcalar.push(onemliGrubu());
        if (veri.tarihsiz.toplam) parcalar.push(katlanirGrup('tarihsiz', 'Tarihsiz', veri.tarihsiz, tarihsizListesi()));
        govde.replaceChildren.apply(govde, parcalar);
        govde.removeAttribute('aria-busy');

        aralikP.textContent = aralikMetni();
        segmentler.forEach(function (d) { d.setAttribute('aria-pressed', d.getAttribute('data-gorunum') === gorunum ? 'true' : 'false'); });
        bugunD.setAttribute('aria-label', gorunum === 'hafta' ? 'Bu haftaya git' : 'Bugüne git');
        oncekiD.setAttribute('aria-label', gorunum === 'hafta' ? 'Önceki hafta' : 'Önceki gün');
        sonrakiD.setAttribute('aria-label', gorunum === 'hafta' ? 'Sonraki hafta' : 'Sonraki gün');
        document.title = 'Gelen Kutusu · Günlük Ajanda';
        if (odak) {
            var h = govde.querySelector('[data-odak="' + odak + '"]');
            if (h) h.focus({ preventScroll: true });
        }
        window.scrollTo(0, kaydirma);
    }

    /** Odak anahtarı onek ile başlayan ilk GÖRÜNÜR kopya (kapalı gruptaki öğe odaklanamaz). */
    function gorunenKopya(onek) {
        return Array.prototype.find.call(govde.querySelectorAll('[data-odak^="' + onek + '"]'), function (h) { return !h.closest('details:not([open])'); });
    }

    /** Bir notun görünen ilk kopyasını odaklar; yoksa başlığa gider. */
    function notaOdakla(notId) {
        var h = gorunenKopya('not-' + notId + '-');
        if (h) h.focus(); else baslikH.focus();
    }

    // ---------- Veri ----------
    function yukle(sessiz) {
        var s = ++yuklemeSirasi;
        if (!sessiz) govde.setAttribute('aria-busy', 'true');
        return Ajanda.api('/api/gelen-kutusu?gorunum=' + gorunum + '&tarih=' + O.gunMetni(ref)).then(function (y) {
            if (s !== yuklemeSirasi) return;
            if (!y.tamam) { govde.removeAttribute('aria-busy'); bildir('Gelen Kutusu yüklenemedi: ' + y.hata, true); return; }
            veri = y.veri;
            bugunNo = O.gunNo(veri.bugun);
            ciz();
        });
    }

    function git(yeniGorunum, yeniRef, gecmisEkle) {
        gorunum = yeniGorunum;
        ref = yeniRef;
        if (gecmisEkle) history.pushState(null, '', adres(gorunum, ref));
        bildir('');
        yukle(false).then(function () { baslikH.focus(); });
        ciz();
    }

    oncekiD.addEventListener('click', function () { git(gorunum, ref - (gorunum === 'hafta' ? 7 : 1), true); });
    sonrakiD.addEventListener('click', function () { git(gorunum, ref + (gorunum === 'hafta' ? 7 : 1), true); });
    bugunD.addEventListener('click', function () { git(gorunum, bugunNo, true); });
    segmentler.forEach(function (d) {
        d.addEventListener('click', function () {
            var g = d.getAttribute('data-gorunum');
            if (g !== gorunum) git(g, ref, true);
        });
    });
    window.addEventListener('popstate', function () {
        var q = new URLSearchParams(window.location.search);
        gorunum = q.get('gorunum') === 'hafta' ? 'hafta' : 'gun';
        ref = /^\d{4}-\d{2}-\d{2}$/.test(q.get('tarih') || '') ? O.gunNo(q.get('tarih')) : bugunNo;
        yukle(false);
    });

    // ---------- Tamamla ----------
    function tamamla(o, kutu) {
        var yeni = kutu.checked;
        kutu.disabled = true;
        Ajanda.api('/api/notlar/' + o.id, { yontem: 'POST', govde: { tamamlandi: yeni } }).then(function (y) {
            kutu.disabled = false;
            if (!y.tamam) {
                kutu.checked = !yeni;
                bildir('Kaydedilemedi: ' + y.hata, true);
                return;
            }
            herKopya(o.id, function (k) { k.tamamlandi = yeni; });
            ciz();
            panel.guncelle(y.veri);
            bildir('“' + o.baslik + '” ' + (yeni ? 'tamamlandı.' : 'yeniden açıldı.') + Ajanda.eklentiler.siradakiMetni(y.veri), !!y.veri.olusmadi);
            if (y.veri.olusan) yukle(true);   // sıradaki tekrar bu görünüme düşebilir
        });
    }

    // ---------- Ertele ----------
    function erteleMenusu(o, dugme) {
        // Taban: bugün ile notun gününden hangisi daha sonraysa (geçmişteki not da ileri bir güne ertelenir)
        var notGunu = O.gunNo(o.tarih);
        var taban = Math.max(bugunNo, notGunu);
        var haftaGunu = (O.haftaninGunu(taban) + 6) % 7;   // pazartesi = 0
        var secenekler = [
            { ad: 'Yarın', gun: taban + 1 },
            { ad: '3 gün sonra', gun: taban + 3 },
            { ad: 'Gelecek hafta (pazartesi)', gun: taban + 7 - haftaGunu }
        ].filter(function (s) { return s.gun > notGunu; });   // notun gününe eşit ya da önceki seçenek gösterilmez
        Ajanda.acilirMenu(dugme, secenekler.map(function (s) {
            return { ad: s.ad + ' · ' + kisaGun(O.gunMetni(s.gun)), ikon: 'takvim', calistir: function () { ertele(o, s.gun); } };
        }));
    }

    function ertele(o, gunNo) {
        Ajanda.api('/api/notlar/' + o.id + '/ertele', { yontem: 'POST', govde: { tarih: O.gunMetni(gunNo) } }).then(function (y) {
            if (y.vazgecildi) { bildir('“' + o.baslik + '” ertelenmedi (çakışma nedeniyle vazgeçildi).'); dugmeyeDon(o); return; }
            if (!y.tamam) { bildir('Ertelenemedi: ' + y.hata, true); dugmeyeDon(o); return; }
            bildir('“' + o.baslik + '” ' + kisaGun(O.gunMetni(gunNo)) + ' gününe ertelendi.');
            panel.guncelle(y.veri);
            yukle(true).then(function () { notaOdakla(o.id); });
        });
    }
    function dugmeyeDon(o) {
        var h = gorunenKopya('ertele-' + o.id + '-');
        if (h) h.focus(); else baslikH.focus();
    }

    // ---------- Not ayrıntı paneli ----------
    var panel = Ajanda.notPaneli.kur({
        sabit: true,
        turler: sayfa.turler,
        listeler: listeler,
        // Panelde yapılan her kayıt görünümü tazeler (tarih, tamamlama, önemli, liste…); art arda değişiklikler tek istekte toplanır
        onDegisti: function () {
            clearTimeout(tazeleZamani);
            tazeleZamani = setTimeout(function () { yukle(true); }, 500);
        },
        onKapandi: function (neden, not) {
            clearTimeout(tazeleZamani);
            yukle(true).then(function () { if (not && neden !== 'cope') notaOdakla(not.id); else baslikH.focus(); });
        }
    });

    // ---------- Başlangıç ----------
    bildirimiGoster();
    ciz();
    if (sayfa.ac_not) panel.ac(sayfa.ac_not, null);

    function bildirimiGoster() { var m = Ajanda.bekleyenBildirim && Ajanda.bekleyenBildirim(); if (m) bildir(m); }
})();
