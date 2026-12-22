/*
 * Takvimin çizimleri: Ay, Gün/Hafta (saatli ızgara), Yıl ve mini ay + fare ile sürükleme.
 *   var Z = Ajanda.takvimIzgara.olustur({ gunSec(no, konum), gunAc(no), ayAc(no), notAc(oge, tetik), kilitli(oge) → bool (taşıma sürüyorsa sürüklenemez),
 *                                          ekleAc({gun, saat, ankraj, tetikleyici}), dahaAc({gun, ogeler, ankraj, tetikleyici}),
 *                                          tasi(oge, gunFarki, dakikaFarki) })
 *   Z.ay(kap, d) · Z.saatli(kap, d, sutunSayisi) · Z.yil(kap, d) · Z.mini(kap, d)    d: {ref, bugunNo, ogeler, sayim?, simdiDk?}
 * Çizimler her seferinde sıfırdan yapılır (kap.replaceChildren); odak data-odak anahtarıyla takvim.js'te geri verilir.
 * Not düğmelerinin anahtarı not-<id>-<gün>: aynı not birden çok parçada (gün bloğu, hafta bandı) görünür, her parçanın anahtarı ayrıdır.
 * Konum ve boyutlar CSS özel değişkenleriyle (CSSOM) verilir: satır içi style="" CSP'ye takılır.
 * Sürükleme fare ile (pointer olayları; HTML5 sürükleme Firefox'ta <button> üzerinde çalışmaz); düğme karşılığı ayrıntı panelindeki tarihtir.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var O = Ajanda.notlarOrtak;
    var T = Ajanda.takvimTarih;

    var SAAT_YUKSEKLIK = 48;     // px; takvim.css'teki --takvim-saat ile aynı
    var GORUNEN_SERIT = 3;       // Ay'da bir günde en çok bu kadar not (sonrası "+N daha")
    var ADIM = 15;               // sürüklemede dakika adımı
    var HAFTA_ADLARI = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];

    // ---------------------------------------------------------------- sürükleme
    /**
     * Not düğmesini fareyle sürüklenebilir yapar.
     * ek.tut(o) → tutulan yer; ek.hedef(x, y, tut) → {vurgu: Element, …} | null; ek.birak(hedef, tut); ek.kaydirma (isteğe bağlı kaydırılan kap);
     * ek.kilitli() → true ise (notun önceki taşıması sürüyor) sürükleme hiç başlamaz
     */
    function surukle(dugme, ek) {
        dugme.addEventListener('pointerdown', function (o) {
            if (o.pointerType !== 'mouse' || o.button !== 0) return;
            if (ek.kilitli && ek.kilitli()) return;
            var x0 = o.clientX, y0 = o.clientY, basladi = false, hayalet = null, hedef = null, vurgulu = null;
            var tut = ek.tut(o);

            function vurguKaldir() { if (vurgulu) { vurgulu.classList.remove('tk-hedef'); vurgulu = null; } }
            function hareket(m) {
                if (m.buttons === 0) { iptal(); return; }   // pointerup kaçtıysa düğmesiz hareket taşımayı sürdürmez
                if (!basladi) {
                    if (Math.hypot(m.clientX - x0, m.clientY - y0) < 6) return;
                    basladi = true;
                    window.getSelection().removeAllRanges();
                    hayalet = dugme.cloneNode(true);
                    hayalet.removeAttribute('data-odak');
                    hayalet.classList.add('tk-hayalet');
                    hayalet.style.setProperty('--gen', dugme.offsetWidth + 'px');
                    document.body.appendChild(hayalet);
                    dugme.classList.add('tk-suruklenen');
                    document.body.classList.add('tk-suruklemede');
                }
                hayalet.style.setProperty('--x', (m.clientX + 8) + 'px');
                hayalet.style.setProperty('--y', (m.clientY + 8) + 'px');
                if (ek.kaydirma) {
                    var r = ek.kaydirma.getBoundingClientRect();
                    if (m.clientY < r.top + 60) ek.kaydirma.scrollTop -= 14;
                    else if (m.clientY > r.bottom - 40) ek.kaydirma.scrollTop += 14;
                }
                hedef = ek.hedef(m.clientX, m.clientY, tut);
                vurguKaldir();
                if (hedef && hedef.vurgu) { vurgulu = hedef.vurgu; vurgulu.classList.add('tk-hedef'); }
            }
            function temizle() {
                document.removeEventListener('pointermove', hareket);
                document.removeEventListener('pointerup', birak);
                document.removeEventListener('pointercancel', iptal);
                document.removeEventListener('keydown', tus, true);
                vurguKaldir();
                if (hayalet) hayalet.remove();
                dugme.classList.remove('tk-suruklenen');
                document.body.classList.remove('tk-suruklemede');
            }
            function yut(c) { c.stopPropagation(); c.preventDefault(); }
            /**
             * Sürüklemenin ardından gelen tıklama ayrıntı panelini açmasın. Bırakma/iptal pointer olayıyla olduysa tıklama hemen
             * ardından gelir (bir sonraki görev turunda yutucu kalkar). Esc ile iptalde fare düğmesi hâlâ basılıdır: tıklama
             * düğme bırakılınca gelir, yutucu o pointerup ve ardındaki click'e kadar yaşar (yeni bir pointerdown gelirse hemen kalkar).
             */
            function bitis(escIle) {
                if (!basladi) return;
                document.addEventListener('click', yut, true);
                function kaldir() {
                    document.removeEventListener('click', yut, true);
                    document.removeEventListener('pointerup', yukseldi, true);
                    document.removeEventListener('pointerdown', kaldir, true);
                }
                function yukseldi() { setTimeout(kaldir, 0); }
                if (escIle) {
                    document.addEventListener('pointerup', yukseldi, true);
                    document.addEventListener('pointerdown', kaldir, true);
                } else {
                    setTimeout(kaldir, 0);
                }
            }
            function birak() {
                var son = hedef;
                temizle();
                bitis(false);
                if (basladi && son) ek.birak(son, tut);
            }
            function iptal() { temizle(); bitis(false); }
            function tus(k) { if (k.key === 'Escape' && basladi) { k.preventDefault(); k.stopPropagation(); temizle(); bitis(true); } }
            document.addEventListener('pointermove', hareket);
            document.addEventListener('pointerup', birak);
            document.addEventListener('pointercancel', iptal);
            document.addEventListener('keydown', tus, true);
        });
    }

    /**
     * Boş alandan fareyle basılı tutup birden çok kutu seçme (not düğmesinden başlayan sürükleme taşımadır, burada başlamaz).
     * ek.nokta(x, y) → sayı | null (gün numarası ya da duvar saati dakikası; null = kutu dışı, önceki değer korunur);
     * ek.ciz(a, b) seçimi işaretler; ek.bitir(a, b) bırakınca; ek.sil() işareti kaldırır (Esc/iptal ve kutu kapanınca);
     * ek.kaydirma (isteğe bağlı). 6px altı hareket seçim sayılmaz: bildik tek tıklama (Tarih) çalışır.
     */
    function secimKur(kok, ek) {
        kok.addEventListener('pointerdown', function (o) {
            if (o.pointerType !== 'mouse' || o.button !== 0 || o.target.closest('.tk-not, .ay__daha')) return;
            var a = ek.nokta(o.clientX, o.clientY);
            if (a === null) return;
            var x0 = o.clientX, y0 = o.clientY, b = a, basladi = false;
            function hareket(m) {
                if (m.buttons === 0) { iptal(); return; }   // pointerup kaçtıysa düğmesiz hareket seçimi sürdürmez
                if (!basladi) {
                    if (Math.hypot(m.clientX - x0, m.clientY - y0) < 6) return;
                    basladi = true;
                    document.body.classList.add('tk-secimde');
                    window.getSelection().removeAllRanges();
                }
                if (ek.kaydirma) {
                    var r = ek.kaydirma.getBoundingClientRect();
                    if (m.clientY < r.top + 60) ek.kaydirma.scrollTop -= 14;
                    else if (m.clientY > r.bottom - 40) ek.kaydirma.scrollTop += 14;
                }
                var y = ek.nokta(m.clientX, m.clientY);
                if (y !== null) b = y;
                ek.ciz(a, b);
            }
            function temizle() {
                document.removeEventListener('pointermove', hareket);
                document.removeEventListener('pointerup', birak);
                document.removeEventListener('pointercancel', iptal);
                document.removeEventListener('keydown', tus, true);
                document.body.classList.remove('tk-secimde');
            }
            function yut(c) { c.stopPropagation(); c.preventDefault(); }
            /** Seçimin ardından gelen tıklama (ortak atada) ikinci bir hızlı ekleme açmasın. */
            function tiklamayiYut(escIle) {
                document.addEventListener('click', yut, true);
                function kaldir() {
                    document.removeEventListener('click', yut, true);
                    document.removeEventListener('pointerup', yukseldi, true);
                    document.removeEventListener('pointerdown', kaldir, true);
                }
                function yukseldi() { setTimeout(kaldir, 0); }
                if (escIle) { document.addEventListener('pointerup', yukseldi, true); document.addEventListener('pointerdown', kaldir, true); }
                else setTimeout(kaldir, 0);
            }
            function birak() {
                var oldu = basladi;
                temizle();
                if (!oldu) return;
                tiklamayiYut(false);
                ek.bitir(Math.min(a, b), Math.max(a, b));
            }
            function iptal() { var oldu = basladi; temizle(); if (oldu) ek.sil(); }
            function tus(k) { if (k.key === 'Escape' && basladi) { k.preventDefault(); k.stopPropagation(); temizle(); ek.sil(); tiklamayiYut(true); } }
            document.addEventListener('pointermove', hareket);
            document.addEventListener('pointerup', birak);
            document.addEventListener('pointercancel', iptal);
            document.addEventListener('keydown', tus, true);
        });
    }

    function dikdortgen(e) { var r = e.getBoundingClientRect(); return { left: r.left, right: r.right, top: r.top, bottom: r.bottom }; }
    /** x koordinatının, kutunun $sayi eşit sütunundan hangisine düştüğü (0 tabanlı, sınırlı). */
    function sutunBul(kutu, x, sayi, sol) {
        var r = kutu.getBoundingClientRect();
        var s = sol === undefined ? 0 : sol;
        return Math.max(0, Math.min(sayi - 1, Math.floor((x - r.left - s) / ((r.width - s) / sayi))));
    }

    // ---------------------------------------------------------------- ortak not düğmesi
    /** Ay hücresi ve Gün boyu satırındaki tek günlük ya da bant not düğmesi. */
    function notDugmesi(n, ctx, secenek) {
        var sinif = 'tk-not ' + (secenek.bant ? 'tk-not--bant' : 'tk-not--tek') + (n.tamamlandi ? ' tk-not--bitti' : '')
            + (secenek.solDevam ? ' tk-not--sol-devam' : '') + (secenek.sagDevam ? ' tk-not--sag-devam' : '');
        var ad = T.adi(n);
        var d = el('button', { type: 'button', 'class': sinif, 'data-renk': n.liste_renk, 'data-odak': 'not-' + n.id + '-' + secenek.gun, 'aria-label': ad, title: ad },
            el('span', { 'class': 'tk-not__ad' }, n.baslik),
            secenek.saat ? el('span', { 'class': 'tk-not__saat' }, secenek.saat) : null);
        d.addEventListener('click', function (o) { o.stopPropagation(); ctx.notAc(n, d); });
        return d;
    }

    // ---------------------------------------------------------------- mini ay (Yıl'da da kullanılır)
    /**
     * Bir ayın küçük ızgarası. o: {ref, bugunNo, sayim, tamIzgara, konum, sinir:[ilk,son]|null, tikla(no)}
     * tamIzgara: 6 hafta, ay dışı günler soluk (mini ay); değilse yalnızca ayın günleri (Yıl).
     */
    function minIzgara(yil, ay, o, ctx) {
        var ilk = O.gunNo(yil + '-' + T.sifir(ay + 1) + '-01');
        var sonGun = ilk + T.ayGunSayisi(yil, ay) - 1;
        var bas = o.tamIzgara ? T.haftaBasi(ilk) : ilk;
        var adet = o.tamIzgara ? 42 : sonGun - ilk + 1;
        var kok = el('div', { 'class': 'mini', role: 'group', 'aria-label': O.AY_ADLARI[ay] + ' ' + yil });
        HAFTA_ADLARI.forEach(function (a) { kok.appendChild(el('span', { 'class': 'mini__ad', 'aria-hidden': 'true' }, a.charAt(0))); });
        if (!o.tamIzgara) for (var b = 0; b < T.haftaGunu(ilk); b++) kok.appendChild(el('span', { 'aria-hidden': 'true' }));
        // Tek sekme durağı: seçili gün ızgaradaysa o. Mini ay seçili günü göstermiyorsa ayın ilk günü durak olur;
        // Yıl'da seçili gün hep yıldadır, o yüzden diğer aylarda durak yoktur (tüm yıl tek durak)
        var durak = o.ref >= bas && o.ref < bas + adet && (o.tamIzgara || (o.ref >= ilk && o.ref <= sonGun)) ? o.ref : (o.tamIzgara ? ilk : -1);
        for (var i = 0; i < adet; i++) {
            (function (no) {
                var p = O.tarihParcalari(no);
                var sayi = (o.sayim && o.sayim[no]) || 0;
                var sinif = 'mini__gun' + (no === o.bugunNo ? ' mini__gun--bugun' : '') + (no === o.ref ? ' mini__gun--secili' : '')
                    + (p.ay !== ay ? ' mini__gun--dis' : '') + (sayi ? ' mini__gun--not' : '');
                var d = el('button', { type: 'button', 'class': sinif, 'data-odak': o.konum + '-' + no, tabindex: no === durak ? '0' : '-1',
                    'aria-label': T.uzunGun(no) + (sayi ? ', ' + sayi + ' görev' : ''), 'aria-pressed': no === o.ref ? 'true' : 'false',
                    'aria-current': no === o.bugunNo ? 'date' : null }, el('span', null, String(p.gun)));
                if (sayi) d.setAttribute('data-yogunluk', String(sayi));
                d.addEventListener('click', function () { o.tikla(no); });
                d.addEventListener('keydown', function (k) { izgaraTusu(k, no, o.sinir, o.konum, ctx); });
                kok.appendChild(d);
            })(bas + i);
        }
        return kok;
    }

    /** Ok tuşları: ←/→ ±1 gün, ↑/↓ ±7 gün. Sınırda durur. */
    function izgaraTusu(k, no, sinir, konum, ctx) {
        var fark = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[k.key];
        if (fark === undefined || k.altKey || k.ctrlKey || k.metaKey) return;
        k.preventDefault();
        var yeni = no + fark;
        if (sinir && (yeni < sinir[0] || yeni > sinir[1])) return;
        ctx.gunSec(yeni, konum);
    }

    // ---------------------------------------------------------------- oluştur
    Ajanda.takvimIzgara = {
        olustur: function (ctx) {
            var Z = {};

            // ---- Mini ay
            Z.mini = function (kap, d) {
                var p = O.tarihParcalari(d.miniAy);
                kap.replaceChildren(minIzgara(p.yil, p.ay, {
                    ref: d.ref, bugunNo: d.bugunNo, sayim: d.sayim, tamIzgara: true, konum: 'mini', sinir: null,
                    tikla: function (no) { ctx.gunSec(no, 'mini'); }
                }, ctx));
            };

            // ---- Yıl
            Z.yil = function (kap, d) {
                var yil = O.tarihParcalari(d.ref).yil;
                var sinir = [O.gunNo(yil + '-01-01'), O.gunNo(yil + '-12-31')];
                // Yıl notları yüklemez: gün sayımı sunucudan gelir (d.sayim: {gunNo: adet}); yoksa öğelerden hesaplanır
                var sayim = d.sayim || T.gunSayimi(d.ogeler, sinir[0], sinir[1]);
                var kok = el('div', { 'class': 'yil' });
                for (var a = 0; a < 12; a++) {
                    (function (ay) {
                        var ilk = O.gunNo(yil + '-' + T.sifir(ay + 1) + '-01');
                        var toplam = 0;
                        for (var g = ilk; g < ilk + T.ayGunSayisi(yil, ay); g++) toplam += sayim[g] || 0;
                        var ad = el('button', { type: 'button', 'class': 'yil__ay-ad', 'data-odak': 'yil-ay-' + ay,
                            'aria-label': O.AY_ADLARI[ay] + ' ayını aç' + (toplam ? ', ' + toplam + ' görevli gün' : '') }, O.AY_ADLARI[ay]);
                        ad.setAttribute('data-yogunluk-toplam', String(toplam));
                        ad.addEventListener('click', function () { ctx.ayAc(ilk); });
                        kok.appendChild(el('section', { 'class': 'yil__ay' }, ad,
                            minIzgara(yil, ay, { ref: d.ref, bugunNo: d.bugunNo, sayim: sayim, tamIzgara: false, konum: 'yil', sinir: sinir,
                                tikla: function (no) { ctx.gunAc(no); } }, ctx)));
                    })(a);
                }
                kap.replaceChildren(kok);
            };

            // ---- Ay
            Z.ay = function (kap, d) {
                var rp = O.tarihParcalari(d.ref);
                var ilk = T.ayBasi(d.ref);
                var son = ilk + T.ayGunSayisi(rp.yil, rp.ay) - 1;
                var bas = T.haftaBasi(ilk);
                var kok = el('div', { 'class': 'ay', role: 'group', 'aria-label': O.AY_ADLARI[rp.ay] + ' ' + rp.yil + ' takvimi' });
                var adlar = el('div', { 'class': 'ay__adlar', 'aria-hidden': 'true' });
                HAFTA_ADLARI.forEach(function (a) { adlar.appendChild(el('span', null, a)); });
                kok.appendChild(adlar);
                var sayim = T.gunSayimi(d.ogeler, bas, bas + 41);
                var arkaHarita = {}, isaretli = [];
                for (var h = 0; h < 6; h++) kok.appendChild(haftaSatiri(bas + h * 7));
                kap.replaceChildren(kok);

                // Sürükleyerek gün aralığı seçimi → saatsiz bitişli Zaman
                function secimSil() { isaretli.forEach(function (e) { e.classList.remove('tk-secim'); }); isaretli = []; }
                secimKur(kok, {
                    nokta: function (x, y) {
                        var e = document.elementFromPoint(x, y);
                        var hf = e && e.closest('.ay__hafta');
                        return hf && kok.contains(hf) ? Number(hf.getAttribute('data-bas')) + sutunBul(hf, x, 7) : null;
                    },
                    ciz: function (a, b) {
                        secimSil();
                        for (var g = Math.min(a, b); g <= Math.max(a, b); g++) if (arkaHarita[g]) { arkaHarita[g].classList.add('tk-secim'); isaretli.push(arkaHarita[g]); }
                    },
                    bitir: function (lo, hi) {
                        if (lo === hi) {   // tek kutu: bildik tıklama (Tarih)
                            secimSil();
                            if (O.tarihParcalari(lo).ay === rp.ay) ctx.ekleAc({ gun: lo, saat: null, ankraj: dikdortgen(arkaHarita[lo]), odak: 'ay-' + lo });
                            ctx.gunSec(lo, null);
                            return;
                        }
                        ctx.ekleAc({ gun: lo, saat: null, bitisGun: hi, bitisSaat: null, ankraj: dikdortgen(arkaHarita[hi]), kapandi: secimSil });
                    },
                    sil: secimSil
                });

                function haftaSatiri(hBas) {
                    var hf = el('div', { 'class': 'ay__hafta' });
                    hf.setAttribute('data-bas', String(hBas));
                    var yer = T.seritle(d.ogeler, hBas, 7);
                    var gizli = [0, 0, 0, 0, 0, 0, 0];
                    yer.forEach(function (y) {
                        if (y.serit >= GORUNEN_SERIT) for (var k = y.kol; k < y.kol + y.uz; k++) gizli[k]++;
                    });
                    var arkalar = [];
                    for (var k = 0; k < 7; k++) {
                        (function (k) {
                            var no = hBas + k;
                            var p = O.tarihParcalari(no);
                            var sayi = sayim[no] || 0;
                            var arka = el('div', { 'class': 'ay__arka' + (p.ay !== rp.ay ? ' ay__arka--dis' : '') + (no === d.bugunNo ? ' ay__arka--bugun' : '')
                                + (no === d.ref ? ' ay__arka--secili' : '') });
                            arka.style.setProperty('--k', String(k + 1));
                            arkalar.push(arka);
                            arkaHarita[no] = arka;
                            var etiket = p.gun === 1 ? p.gun + ' ' + O.AYLAR[p.ay] : String(p.gun);
                            var numara = el('button', { type: 'button', 'class': 'ay__no' + (p.ay !== rp.ay ? ' ay__no--dis' : ''), 'data-odak': 'ay-' + no, tabindex: no === d.ref ? '0' : '-1',
                                'aria-label': T.uzunGun(no) + (sayi ? ', ' + sayi + ' görev' : '') + ', görev ekle',
                                'aria-pressed': no === d.ref ? 'true' : 'false', 'aria-current': no === d.bugunNo ? 'date' : null },
                                el('span', null, etiket));
                            numara.style.setProperty('--k', String(k + 1));
                            numara.addEventListener('click', function (o) {
                                o.stopPropagation();
                                // Ekleme kutusu önce açılır (seçim yeniden çizim yapar); ay dışı güne tıklamak yalnızca o aya gider
                                if (p.ay === rp.ay) ctx.ekleAc({ gun: no, saat: null, ankraj: dikdortgen(arka), odak: 'ay-' + no });
                                ctx.gunSec(no, null);
                            });
                            numara.addEventListener('keydown', function (o) { izgaraTusu(o, no, [ilk, son], 'ay', ctx); });
                            hf.append(arka, numara);
                            if (gizli[k]) {
                                var daha = el('button', { type: 'button', 'class': 'ay__daha', 'data-odak': 'ay-daha-' + no, 'aria-label': gizli[k] + ' görev daha, ' + T.uzunGun(no) + ' görevlerinin tümünü göster' },
                                    '+' + gizli[k] + ' daha');
                                daha.style.setProperty('--k', String(k + 1));
                                daha.addEventListener('click', function (o) {
                                    o.stopPropagation();
                                    var gunOgeleri = T.seritle(d.ogeler, no, 1).map(function (y) { return y.oge; });
                                    ctx.dahaAc({ gun: no, ogeler: gunOgeleri, ankraj: dikdortgen(daha), tetikleyici: daha });
                                });
                                hf.appendChild(daha);
                            }
                        })(k);
                    }
                    yer.forEach(function (y) {
                        if (y.serit >= GORUNEN_SERIT) return;
                        var n = y.oge;
                        var saat = !n.tamGun && !n.cokGun ? n.saat : '';  // Ay hücresinde yalnızca başlangıç saati (dar yer)
                        var b = notDugmesi(n, ctx, { bant: n.cokGun, solDevam: y.solDevam, sagDevam: y.sagDevam, saat: saat, gun: hBas + y.kol });
                        b.style.setProperty('--k', String(y.kol + 1));
                        b.style.setProperty('--u', String(y.uz));
                        b.style.setProperty('--s', String(y.serit));
                        // Ayın başındaki hafta satırında adın önüne başlangıç saati yazılmaz; bant adı her hafta satırının başında tekrarlanır
                        var yakala = function (o) { return { gun: hBas + sutunBul(hf, o.clientX, 7) }; };
                        surukle(b, {
                            kilitli: function () { return ctx.kilitli(n); },
                            tut: yakala,
                            hedef: function (x, yy) {
                                var e = document.elementFromPoint(x, yy);
                                var h = e && e.closest('.ay__hafta');
                                if (!h) return null;
                                var kolon = sutunBul(h, x, 7);
                                return { gun: Number(h.getAttribute('data-bas')) + kolon, vurgu: h.querySelectorAll('.ay__arka')[kolon] };
                            },
                            birak: function (hedef, tut) { if (hedef.gun !== tut.gun) ctx.tasi(n, hedef.gun - tut.gun, 0); }
                        });
                        hf.appendChild(b);
                    });
                    // Boş yere (not, "+N daha" ve düğme dışı) tıklama: o güne ekleme kutusu
                    hf.addEventListener('click', function (o) {
                        if (o.target.closest('button')) return;
                        var k = sutunBul(hf, o.clientX, 7);
                        if (O.tarihParcalari(hBas + k).ay === rp.ay) ctx.ekleAc({ gun: hBas + k, saat: null, ankraj: dikdortgen(arkalar[k]), odak: 'ay-' + (hBas + k) });
                        ctx.gunSec(hBas + k, null);
                    });
                    return hf;
                }
            };

            // ---- Gün / Hafta (saatli ızgara)
            Z.saatli = function (kap, d, sayi) {
                var bas = sayi === 1 ? d.ref : T.haftaBasi(d.ref);
                var son = bas + sayi - 1;
                var baslikMetni = sayi === 1 ? T.uzunGun(bas) : T.uzunGun(bas) + ' – ' + T.uzunGun(son);
                var kok = el('div', { 'class': 'sa', role: 'region', tabindex: '0', 'aria-label': (sayi === 1 ? 'Gün' : 'Hafta') + ' takvimi, ' + baslikMetni });
                kok.style.setProperty('--kolon', String(sayi));
                var ic = el('div', { 'class': 'sa__ic' });

                // Başlık satırı
                var baslikSatiri = el('div', { 'class': 'sa__baslik-satiri' }, el('div', { 'class': 'sa__kose' }));
                for (var i = 0; i < sayi; i++) {
                    (function (no) {
                        var p = O.tarihParcalari(no);
                        var icerik = [el('span', { 'class': 'sa__gun-ad' }, T.KISA_GUN[O.haftaninGunu(no)]), el('span', { 'class': 'sa__gun-no' }, String(p.gun))];
                        var sinif = 'sa__gun' + (no === d.bugunNo ? ' sa__gun--bugun' : '') + (no === d.ref ? ' sa__gun--secili' : '');
                        if (sayi === 1) {
                            baslikSatiri.appendChild(el('div', { 'class': sinif, 'aria-current': no === d.bugunNo ? 'date' : null }, icerik[0], icerik[1]));
                        } else {
                            var b = el('button', { type: 'button', 'class': sinif, 'data-odak': 'sa-gun-' + no, 'aria-label': T.uzunGun(no),
                                'aria-pressed': no === d.ref ? 'true' : 'false', 'aria-current': no === d.bugunNo ? 'date' : null }, icerik[0], icerik[1]);
                            b.addEventListener('click', function () { ctx.gunSec(no, 'sa-gun-' + no); });
                            baslikSatiri.appendChild(b);
                        }
                    })(bas + i);
                }

                // "Gün boyu" satırı: saatsiz notlar + 24 saati aşan saatli notlar (bant)
                var bantOgeleri = d.ogeler.filter(function (n) { return n.bant; });
                var bantlar = T.seritle(bantOgeleri, bas, sayi);
                var gizli = [];
                for (var g = 0; g < sayi; g++) gizli.push(0);
                var serit = 1;
                bantlar.forEach(function (y) {
                    if (y.serit >= GORUNEN_SERIT) { for (var k = y.kol; k < y.kol + y.uz; k++) gizli[k]++; return; }
                    serit = Math.max(serit, y.serit + 1);
                });
                var dahaVar = gizli.some(function (x) { return x > 0; });
                var gbAlan = el('div', { 'class': 'sa__gb-alan' });
                gbAlan.style.setProperty('--serit', String(serit + (dahaVar ? 1 : 0)));
                var hucreler = [];
                for (var k = 0; k < sayi; k++) {
                    (function (k) {
                        var no = bas + k;
                        var h = el('div', { 'class': 'sa__gb-hucre' + (no === d.bugunNo ? ' sa__gb-hucre--bugun' : '') });
                        h.style.setProperty('--k', String(k + 1));
                        hucreler.push(h);
                        gbAlan.appendChild(h);
                        if (gizli[k]) {
                            var daha = el('button', { type: 'button', 'class': 'ay__daha sa__daha', 'data-odak': 'sa-daha-' + no, 'aria-label': gizli[k] + ' görev daha, ' + T.uzunGun(no) + ' gün boyu görevlerinin tümünü göster' },
                                '+' + gizli[k] + ' daha');
                            daha.style.setProperty('--k', String(k + 1));
                            daha.style.setProperty('--s', String(serit));
                            daha.addEventListener('click', function (o) {
                                o.stopPropagation();
                                ctx.dahaAc({ gun: no, ogeler: T.seritle(bantOgeleri, no, 1).map(function (y) { return y.oge; }), ankraj: dikdortgen(daha), tetikleyici: daha });
                            });
                            gbAlan.appendChild(daha);
                        }
                    })(k);
                }
                bantlar.forEach(function (y) {
                    if (y.serit >= GORUNEN_SERIT) return;
                    var n = y.oge;
                    var saat = !n.tamGun ? (y.solDevam ? '' : n.saat) : '';
                    var b = notDugmesi(n, ctx, { bant: true, solDevam: y.solDevam, sagDevam: y.sagDevam, saat: saat, gun: bas + y.kol });
                    b.style.setProperty('--k', String(y.kol + 1));
                    b.style.setProperty('--u', String(y.uz));
                    b.style.setProperty('--s', String(y.serit));
                    surukle(b, {
                        kilitli: function () { return ctx.kilitli(n); },
                        tut: function (o) { return { gun: bas + sutunBul(gbAlan, o.clientX, sayi) }; },
                        hedef: function (x, yy) {
                            var e = document.elementFromPoint(x, yy);
                            var a = e && e.closest('.sa__gb-alan');
                            if (a !== gbAlan) return null;
                            var kolon = sutunBul(gbAlan, x, sayi);
                            return { gun: bas + kolon, vurgu: hucreler[kolon] };
                        },
                        birak: function (hedef, tut) { if (hedef.gun !== tut.gun) ctx.tasi(n, hedef.gun - tut.gun, 0); }
                    });
                    gbAlan.appendChild(b);
                });
                var gbIsaretli = [];
                function gbSil() { gbIsaretli.forEach(function (e) { e.classList.remove('tk-secim'); }); gbIsaretli = []; }
                secimKur(gbAlan, {
                    nokta: function (x, y) {
                        var e = document.elementFromPoint(x, y);
                        return e && e.closest('.sa__gb-alan') === gbAlan ? bas + sutunBul(gbAlan, x, sayi) : null;
                    },
                    ciz: function (a, b) {
                        gbSil();
                        for (var g = Math.min(a, b); g <= Math.max(a, b); g++) { hucreler[g - bas].classList.add('tk-secim'); gbIsaretli.push(hucreler[g - bas]); }
                    },
                    bitir: function (lo, hi) {
                        if (lo === hi) { gbSil(); ctx.ekleAc({ gun: lo, saat: null, ankraj: dikdortgen(hucreler[lo - bas]), odak: null }); ctx.gunSec(lo, null); return; }
                        ctx.ekleAc({ gun: lo, saat: null, bitisGun: hi, bitisSaat: null, ankraj: dikdortgen(hucreler[hi - bas]), kapandi: gbSil });
                    },
                    sil: gbSil
                });
                gbAlan.addEventListener('click', function (o) {
                    if (o.target.closest('button')) return;
                    var kolon = sutunBul(gbAlan, o.clientX, sayi);
                    ctx.ekleAc({ gun: bas + kolon, saat: null, ankraj: dikdortgen(hucreler[kolon]), odak: null });
                    ctx.gunSec(bas + kolon, null);
                });
                var gb = el('div', { 'class': 'sa__gb' }, el('div', { 'class': 'sa__etiket' }, 'Gün boyu'), gbAlan);
                var ust = el('div', { 'class': 'sa__ust' }, baslikSatiri, gb);

                // Saat gövdesi
                var saatler = el('div', { 'class': 'sa__saatler', 'aria-hidden': 'true' });
                for (var s = 0; s < 24; s++) saatler.appendChild(el('div', { 'class': 'sa__saat' }, s === 0 ? '' : T.saatMetni(s * 60)));
                var govde = el('div', { 'class': 'sa__govde' }, saatler);
                var kolonlar = {}, kolonTiklari = {};
                for (var c = 0; c < sayi; c++) govde.appendChild(kolonCiz(bas + c));
                ic.append(ust, govde);

                // Sürükleyerek saat aralığı seçimi (15 dk adım; Hafta'da günler arası) → saatli bitişli Zaman
                var secimBloklari = [];
                function saatSil() { secimBloklari.forEach(function (e) { e.remove(); }); secimBloklari = []; }
                /** Ham [lo, hi] duvar saati dakikasından seçilen [başlangıç, bitiş): başlangıç aşağı, bitiş yukarı 15 dk'ya, en az 15 dk. */
                function aralikla(lo, hi) {
                    var b0 = Math.floor(lo / ADIM) * ADIM, b1 = Math.ceil(hi / ADIM) * ADIM;
                    return { bas: b0, bit: b1 > b0 ? b1 : b0 + ADIM };
                }
                secimKur(govde, {
                    kaydirma: kok,
                    nokta: function (x, y) {
                        var e = document.elementFromPoint(x, y);
                        var kl = e && e.closest('.sa__kolon');
                        if (!kl || !govde.contains(kl)) return null;
                        var r = kl.getBoundingClientRect();
                        return Number(kl.getAttribute('data-gun')) * 1440 + Math.max(0, Math.min(1439, (y - r.top) / (r.height / 1440)));
                    },
                    ciz: function (a, b) {
                        saatSil();
                        var s = aralikla(Math.min(a, b), Math.max(a, b));
                        for (var g = T.ayir(s.bas).gun; g * 1440 < s.bit; g++) {
                            if (!kolonlar[g]) continue;
                            var u0 = Math.max(s.bas, g * 1440) - g * 1440, u1 = Math.min(s.bit, (g + 1) * 1440) - g * 1440;
                            var blok = el('div', { 'class': 'tk-secim-blok', 'aria-hidden': 'true' });
                            blok.style.setProperty('--ust-dk', String(u0));
                            blok.style.setProperty('--sure-dk', String(u1 - u0));
                            kolonlar[g].appendChild(blok);
                            secimBloklari.push(blok);
                        }
                    },
                    bitir: function (lo, hi) {
                        var g0 = T.ayir(lo).gun;
                        if (hi - lo < ADIM && T.ayir(hi).gun === g0) { saatSil(); kolonTiklari[g0](Math.floor(T.ayir(lo).dk / 60)); return; }   // çok kısa: bildik tıklama (Tarih)
                        var s = aralikla(lo, hi), b = T.ayir(s.bas), e = T.ayir(s.bit);
                        var son = secimBloklari[secimBloklari.length - 1];
                        ctx.ekleAc({ gun: b.gun, saat: T.saatMetni(b.dk), bitisGun: e.gun, bitisSaat: T.saatMetni(e.dk),
                            ankraj: son ? dikdortgen(son) : { left: 0, right: 0, top: 0, bottom: 0 }, kapandi: saatSil });
                    },
                    sil: saatSil
                });
                kok.appendChild(ic);
                kap.replaceChildren(kok);

                function kolonCiz(gun) {
                    var kolon = el('div', { 'class': 'sa__kolon' + (gun === d.bugunNo ? ' sa__kolon--bugun' : '') + (gun === d.ref && sayi > 1 ? ' sa__kolon--secili' : ''), 'data-gun': String(gun) });
                    var dkPx = function () { return kolon.getBoundingClientRect().height / 1440; };
                    // Bu güne düşen parçalar
                    var parcalar = [];
                    d.ogeler.forEach(function (n) {
                        if (n.bant || n.tamGun) return;
                        // Bitişi olmayan notun ızgara süresi (30 dk) gün sonunda kesilir: 23:30 sonrası not ertesi güne hayalet blok düşürmez
                        var varsayilanSon = Math.min(n.basDk + T.VARSAYILAN_SURE, (n.basGun + 1) * 1440);
                        var bitG = n.sureVar ? Math.max(n.bitDk, varsayilanSon) : varsayilanSon;
                        var s0 = Math.max(n.basDk, gun * 1440) - gun * 1440;
                        var e0 = Math.min(bitG, (gun + 1) * 1440) - gun * 1440;
                        if (e0 > s0) parcalar.push({ oge: n, bas: s0, bit: e0, mutlakBas: gun * 1440 + s0 });
                    });
                    parcalar.sort(function (a, b) { return a.bas - b.bas || b.bit - a.bit || a.oge.id - b.oge.id; });
                    // Çakışanlar yan yana: ardışık çakışan parçalar bir kümedir; her parça kümede ilk boş sütuna konur
                    var kume = [], kumeSonu = -1, sutunSonlari = [];
                    function kumeyiBitir() {
                        kume.forEach(function (p) { p.kolSayisi = sutunSonlari.length; });
                        kume = []; sutunSonlari = []; kumeSonu = -1;
                    }
                    parcalar.forEach(function (p) {
                        if (kume.length && p.bas >= kumeSonu) kumeyiBitir();
                        var kn = 0;
                        while (sutunSonlari[kn] !== undefined && sutunSonlari[kn] > p.bas) kn++;
                        sutunSonlari[kn] = p.bit;
                        p.kol = kn;
                        kumeSonu = Math.max(kumeSonu, p.bit);
                        kume.push(p);
                    });
                    kumeyiBitir();

                    parcalar.forEach(function (p) {
                        var n = p.oge;
                        var devam = n.basDk < gun * 1440;
                        var ad = T.adi(n) + (devam ? ', önceki günden devam ediyor' : '');
                        var saatMetni = T.saatAraligi(n, gun);
                        var blok = el('button', { type: 'button', 'class': 'tk-not tk-not--blok' + (n.tamamlandi ? ' tk-not--bitti' : '') + (p.bit - p.bas < 50 ? ' tk-not--kisa' : '') + (sayi > 1 && p.kolSayisi > 1 ? ' tk-not--dar' : ''),
                            'data-renk': n.liste_renk, 'data-odak': 'not-' + n.id + '-' + gun, 'aria-label': ad, title: ad },
                            saatMetni ? el('span', { 'class': 'tk-not__saat' }, saatMetni) : null,
                            el('span', { 'class': 'tk-not__ad' }, n.baslik));
                        blok.style.setProperty('--ust-dk', String(p.bas));
                        blok.style.setProperty('--sure-dk', String(p.bit - p.bas));
                        blok.style.setProperty('--kol', String(p.kol));
                        blok.style.setProperty('--kol-sayisi', String(p.kolSayisi));
                        blok.addEventListener('click', function (o) { o.stopPropagation(); ctx.notAc(n, blok); });
                        surukle(blok, {
                            kilitli: function () { return ctx.kilitli(n); },
                            kaydirma: kok,
                            // Tutulan yerin duvar saati dakikası: parçanın başı + parça içinde fareyle tutulan uzaklık
                            tut: function (o) { return { mutlak: p.mutlakBas + (o.clientY - blok.getBoundingClientRect().top) / dkPx() }; },
                            hedef: function (x, yy, tut) {
                                var e = document.elementFromPoint(x, yy);
                                var kl = e && e.closest('.sa__kolon');
                                if (!kl) return null;
                                var r = kl.getBoundingClientRect();
                                var dk = Math.max(0, Math.min(1439, (yy - r.top) / (r.height / 1440)));
                                return { mutlak: Number(kl.getAttribute('data-gun')) * 1440 + dk, vurgu: kl };
                            },
                            birak: function (hedef, tut) {
                                var fark = Math.round((hedef.mutlak - tut.mutlak) / ADIM) * ADIM;
                                if (fark !== 0) ctx.tasi(n, 0, fark);
                            }
                        });
                        kolon.appendChild(blok);
                    });
                    if (gun === d.bugunNo && d.simdiDk !== undefined) {
                        var cizgi = el('div', { 'class': 'sa__simdi', 'aria-hidden': 'true' });
                        cizgi.style.setProperty('--ust-dk', String(d.simdiDk));
                        kolon.appendChild(cizgi);
                    }
                    kolonlar[gun] = kolon;
                    function tikla(saat) {
                        var r = kolon.getBoundingClientRect();
                        var ust = r.top + saat * SAAT_YUKSEKLIK;
                        ctx.ekleAc({ gun: gun, saat: T.saatMetni(saat * 60), ankraj: { left: r.left, right: r.right, top: ust, bottom: ust + SAAT_YUKSEKLIK }, odak: null });
                        ctx.gunSec(gun, null);
                    }
                    kolonTiklari[gun] = tikla;
                    kolon.addEventListener('click', function (o) {
                        if (o.target.closest('button')) return;
                        var r = kolon.getBoundingClientRect();
                        tikla(Math.max(0, Math.min(23, Math.floor((o.clientY - r.top) / SAAT_YUKSEKLIK))));
                    });
                    return kolon;
                }
            };

            /** "Şimdi" çizgisini yerinde günceller (yeniden çizim gerekmez). */
            Z.simdiGuncelle = function (kap, dk) {
                var c = kap.querySelector('.sa__simdi');
                if (c) c.style.setProperty('--ust-dk', String(dk));
            };

            return Z;
        }
    };
})();
