/*
 * İstatistik sayfası: GET /api/istatistik?donem=hafta|ay verisini bölümlere çizer. Grafik kütüphanesi yok:
 * SVG createElementNS ile kurulur (innerHTML yok). Her grafiğin role="img" özeti ve aynı veriyi veren "Tabloyu göster" tablosu vardır.
 * Grafik gerçek piksel genişliğinde çizilir (yazılar küçülmesin) ve genişlik değişince yeniden kurulur; viewBox yine de ölçeklenmeyi sağlar.
 * Renkler CSS sınıflarından (tokens.css --grafik-*, --onem-*) gelir.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    // Ajanda.el'in dizi kabul eden hâli (çocuklar düzleştirilir)
    function el(etiket, oz) {
        var cocuklar = Array.prototype.slice.call(arguments, 2).reduce(function (a, c) { return a.concat(c); }, []);
        return Ajanda.el.apply(null, [etiket, oz].concat(cocuklar));
    }
    var NS = 'http://www.w3.org/2000/svg';
    var kok = document.getElementById('istatistik');
    if (!kok) return;

    var govde = document.getElementById('ist-govde');
    var bildirimP = document.getElementById('ist-bildirim');
    var donemDugmeleri = kok.querySelectorAll('[data-donem]');
    var DEPO = 'istatistik-donem';
    var donem = 'hafta';
    try { if (localStorage.getItem(DEPO) === 'ay') donem = 'ay'; } catch (h) { /* depolama kapalı */ }
    var veri = null;
    var istekNo = 0;
    var cizilenGenislik = 0;
    var secilenTur = null;   // "Sayı türlerim" seçicisi (tur_id)

    // ---------- Biçimler ----------
    var sayiBicimi = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 2 });
    var paraBicimi = new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    function sayi(x) { return sayiBicimi.format(x); }
    function para(x) { return paraBicimi.format(x) + ' ₺'; }
    function yuzde(x) { return '%' + sayiBicimi.format(x); }
    function donemAdi() { return veri.donem === 'ay' ? 'Son 12 ayda' : 'Son 12 haftada'; }

    // ---------- SVG yardımcıları ----------
    function sv(ad, oz, metin) {
        var e = document.createElementNS(NS, ad);
        Object.keys(oz || {}).forEach(function (k) { if (oz[k] != null) e.setAttribute(k, oz[k]); });
        if (metin != null) e.textContent = String(metin);
        return e;
    }
    function svgKur(g, y, ozet) {
        return sv('svg', { viewBox: '0 0 ' + g + ' ' + y, role: 'img', 'aria-label': ozet, focusable: 'false' });
    }
    /** Alt kenarı düz, üst köşeleri 4px yuvarlak sütun. */
    function sutunYolu(x, y, g, h) {
        var r = Math.min(4, h, g / 2);
        return 'M' + x + ',' + (y + h) + 'V' + (y + r) + 'Q' + x + ',' + y + ' ' + (x + r) + ',' + y + 'H' + (x + g - r) + 'Q' + (x + g) + ',' + y + ' ' + (x + g) + ',' + (y + r) + 'V' + (y + h) + 'Z';
    }
    /** Sağ ucu 4px yuvarlak, sol kenarı düz çubuk. */
    function cubukYolu(x, y, g, h) {
        var r = Math.min(4, g, h / 2);
        return 'M' + x + ',' + y + 'H' + (x + g - r) + 'Q' + (x + g) + ',' + y + ' ' + (x + g) + ',' + (y + r) + 'V' + (y + h - r) + 'Q' + (x + g) + ',' + (y + h) + ' ' + (x + g - r) + ',' + (y + h) + 'H' + x + 'Z';
    }
    /** 0'dan başlayan eksen için temiz üst sınır ve adım (≈4 aralık). */
    function eksenOlcegi(en, ust) {
        if (!(en > 0)) return { ust: ust || 1, adim: (ust || 1) / 2 };
        var ham = en / 4, us = Math.pow(10, Math.floor(Math.log10(ham)));
        var adim = [1, 2, 2.5, 5, 10].map(function (k) { return k * us; }).filter(function (a) { return a >= ham; })[0];
        return { ust: Math.ceil(en / adim) * adim, adim: adim };
    }
    function kisalt(metin, enCok) {
        return metin.length > enCok ? metin.slice(0, Math.max(1, enCok - 1)) + '…' : metin;
    }

    /**
     * Sütun grafik: bir seri, 12 dönem. ayar: {kovalar, degerler (null = veri yok), bicim(x), eksenBicim(x), sinif, ust (sabit üst sınır), baslik}
     * Değer yazısı yalnızca en yüksek ve son sütunda (seçici etiketleme); öteki değerler tabloda.
     */
    function sutunGrafik(kap, ayar) {
        var W = Math.max(280, Math.floor(kap.clientWidth)), H = 210;
        var sol = 44, sag = 8, ust = 22, alt = 26;
        var n = ayar.degerler.length;
        var en = Math.max.apply(null, ayar.degerler.map(function (d) { return d || 0; }));
        var olc = ayar.ust ? { ust: ayar.ust, adim: ayar.ust / 4 } : eksenOlcegi(en);
        var pw = W - sol - sag, ph = H - ust - alt, bant = pw / n;
        var sutunG = Math.min(24, Math.max(6, bant * 0.62));
        var enIdx = -1, enDeger = 0;
        ayar.degerler.forEach(function (d, i) { if (d != null && d > enDeger) { enDeger = d; enIdx = i; } });
        var svg = svgKur(W, H, ayar.ozet);
        svg.appendChild(sv('title', null, ayar.baslik));
        var y = function (d) { return ust + ph - (d / olc.ust) * ph; };
        for (var t = 0; t <= olc.ust + olc.adim / 1000; t += olc.adim) {
            svg.appendChild(sv('line', { x1: sol, x2: W - sag, y1: y(t), y2: y(t), 'class': t === 0 ? 'ist-eksen' : 'ist-izgara' }));
            svg.appendChild(sv('text', { x: sol - 6, y: y(t) + 4, 'text-anchor': 'end', 'class': 'ist-metin' }, (ayar.eksenBicim || sayi)(t)));
        }
        // x etiketleri: sığmıyorsa aralıklı; son dönem her zaman yazılır
        var etiketGenislik = donem === 'ay' ? 26 : 40;
        var adim = Math.max(1, Math.ceil(etiketGenislik / bant));
        ayar.kovalar.forEach(function (b, i) {
            var cx = sol + bant * i + bant / 2;
            var d = ayar.degerler[i];
            var g = sv('g');
            g.appendChild(sv('title', null, b.etiket + ': ' + (d == null ? 'veri yok' : ayar.bicim(d))));
            g.appendChild(sv('rect', { x: sol + bant * i, y: ust, width: bant, height: ph, fill: 'transparent' }));   // üzerine gelince ipucu için geniş alan
            if (d === 0 && ayar.sifirYaz) {
                g.appendChild(sv('text', { x: cx, y: ust + ph - 5, 'text-anchor': 'middle', 'class': 'ist-deger' }, ayar.bicim(0)));   // 0 = veri var ama sıfır (null = veri yok)
            }
            if (d != null && d > 0) {
                var h = Math.max(2, (d / olc.ust) * ph);
                g.appendChild(sv('path', { d: sutunYolu(cx - sutunG / 2, ust + ph - h, sutunG, h), 'class': ayar.sinif }));
                if (i === enIdx || i === n - 1) {
                    g.appendChild(sv('text', { x: cx, y: ust + ph - h - 5, 'text-anchor': 'middle', 'class': 'ist-deger' }, (ayar.etiketBicim || ayar.bicim)(d)));
                }
            }
            if ((n - 1 - i) % adim === 0) {
                g.appendChild(sv('text', { x: cx, y: H - 8, 'text-anchor': 'middle', 'class': 'ist-metin' }, b.kisa));
            }
            svg.appendChild(g);
        });
        kap.replaceChildren(svg);
    }

    /**
     * Yatay çubuk grafik: satırlar [{ad, deger, sinif, kenar}] (sıra verilen gibi). Değer çubuğun ucunda tek sayı.
     */
    function yatayGrafik(kap, satirlar, ayar) {
        var W = Math.max(280, Math.floor(kap.clientWidth)), SAT = 34;
        var etiketW = Math.min(150, Math.round(W * 0.38));
        var degerW = 74;
        var H = satirlar.length * SAT + 4;
        var en = Math.max.apply(null, satirlar.map(function (s) { return s.deger; }).concat([0]));
        var pw = Math.max(10, W - etiketW - degerW);
        var svg = svgKur(W, H, ayar.ozet);
        svg.appendChild(sv('title', null, ayar.baslik));
        var harf = Math.floor(etiketW / 6.6);
        svg.appendChild(sv('line', { x1: etiketW, x2: etiketW, y1: 0, y2: H - 4, 'class': 'ist-eksen' }));
        satirlar.forEach(function (s, i) {
            var y = 2 + i * SAT;
            var g = sv('g');
            g.appendChild(sv('title', null, s.ad + ': ' + ayar.bicim(s.deger)));
            g.appendChild(sv('rect', { x: 0, y: y, width: W, height: SAT, fill: 'transparent' }));
            g.appendChild(sv('text', { x: etiketW - 8, y: y + SAT / 2 + 4, 'text-anchor': 'end', 'class': 'ist-etiket' }, kisalt(s.ad, harf)));
            var gen = en > 0 ? (s.deger / en) * pw : 0;
            if (gen > 0) {
                g.appendChild(sv('path', { d: cubukYolu(etiketW, y + 5, Math.max(3, gen), SAT - 10), 'class': s.sinif + (s.kenar ? ' ist-onem-cerceve' : '') }));
            }
            g.appendChild(sv('text', { x: etiketW + Math.max(3, gen) + 6, y: y + SAT / 2 + 4, 'class': 'ist-deger' }, ayar.bicim(s.deger)));
            svg.appendChild(g);
        });
        kap.replaceChildren(svg);
    }

    // ---------- Bölüm iskeleti ----------
    /** Başlık + özet + grafik kapları + tablo. grafikler: [{baslik?, ciz(kap)}]; tablo: {baslik: [..], satirlar: [[..]]} */
    function bolum(kimlik, baslik, ozet, govdeOgeleri) {
        var s = el('section', { 'class': 'ist-bolum', 'aria-labelledby': kimlik });
        s.append(el('h2', { 'class': 'ist-bolum__baslik', id: kimlik }, baslik), el('p', { 'class': 'ist-bolum__ozet' }, ozet));
        govdeOgeleri.forEach(function (o) { if (o) s.appendChild(o); });
        return s;
    }
    function bosDurum(mesaj, baglanti) {
        var d = el('div', { 'class': 'bos-durum' }, el('p', null, mesaj));
        if (baglanti) d.appendChild(el('p', null, el('a', { href: baglanti.adres, 'class': 'tek-baglanti' }, baglanti.yazi)));
        return d;
    }
    function tabloAc(sutunlar, satirlar, aciklama) {
        var tablo = el('table', { 'class': 'ist-tablo' }, el('caption', { 'class': 'gorsel-gizli' }, aciklama),
            el('thead', null, el('tr', null, sutunlar.map(function (s) { return el('th', { scope: 'col' }, s); }))),
            el('tbody', null, satirlar.map(function (r) {
                return el('tr', null, r.map(function (h, i) { return i === 0 ? el('th', { scope: 'row' }, h) : el('td', null, h); }));
            })));
        return el('details', { 'class': 'ist-tablo-ac' }, el('summary', null, 'Tabloyu göster'), el('div', { 'class': 'ist-tablo-kap' }, tablo));
    }
    /** Grafik + tablo bloğu; çizim kap DOM'a girdikten sonra (genişlik ölçülsün diye) yapılır. */
    var sonraCiz = [];
    function grafikBlogu(baslik, ciz, sutunlar, satirlar, tabloAciklama) {
        var kap = el('div', { 'class': 'ist-grafik' });
        sonraCiz.push(function () { ciz(kap); });
        var f = el('div', { 'class': 'ist-kart' });
        if (baslik) f.appendChild(el('h3', { 'class': 'ist-kart__baslik' }, baslik));
        f.append(el('figure', { 'class': 'ist-figur' }, kap), tabloAc(sutunlar, satirlar, tabloAciklama));
        return f;
    }
    function topla(d) { return d.reduce(function (a, b) { return a + (b || 0); }, 0); }
    function enYuksekCumle(kovalar, degerler, bicim) {
        var i = -1, en = 0;
        degerler.forEach(function (d, k) { if (d != null && d > en) { en = d; i = k; } });
        return i < 0 ? '' : ' En yüksek dönem: ' + kovalar[i].etiket + ', ' + bicim(en) + '.';
    }

    // ---------- Bölümler ----------
    function tamamlananBolumu(v) {
        var top = topla(v.tamamlanan);
        var ozet = top > 0 ? donemAdi() + ' ' + top + ' görev tamamladın.' : donemAdi() + ' tamamladığın görev yok.';
        var bas = (donem === 'ay' ? 'Aylık' : 'Haftalık') + ' tamamlanan görev sayısı. ';
        return bolum('ist-tamamlanan', 'Tamamlanan görevler', ozet, [top > 0
            ? grafikBlogu(null, function (kap) {
                sutunGrafik(kap, { kovalar: v.kovalar, degerler: v.tamamlanan, bicim: sayi, sinif: 'ist-cubuk-1', baslik: 'Tamamlanan görev sayısı',
                    ozet: bas + ozet + enYuksekCumle(v.kovalar, v.tamamlanan, sayi) + ' Ayrıntılar tabloda.' });
            }, ['Dönem', 'Tamamlanan görev'], v.kovalar.map(function (b, i) { return [b.etiket, sayi(v.tamamlanan[i])]; }), 'Dönem başına tamamlanan görev sayısı')
            : bosDurum('Bu dönemde tamamlanan görev yok. Bir görevi tamamlayınca burada görünür.')]);
    }

    function harcamaBolumu(v) {
        var h = v.harcama, top = topla(h.toplam);
        var ozet = top > 0 ? donemAdi() + ' toplam ' + para(top) + ' harcadın.' : donemAdi() + ' Para eklentisi olan görev yok.';
        var ogeler = [];
        if (top > 0) {
            ogeler.push(grafikBlogu(null, function (kap) {
                sutunGrafik(kap, { kovalar: v.kovalar, degerler: h.toplam, bicim: para, eksenBicim: sayi, etiketBicim: function (x) { return sayi(x); }, sinif: 'ist-cubuk-2', baslik: 'Dönem başına harcama',
                    ozet: 'Dönem başına harcama (₺). ' + ozet + enYuksekCumle(v.kovalar, h.toplam, para) + ' Ayrıntılar tabloda.' });
            }, ['Dönem', 'Harcama'], v.kovalar.map(function (b, i) { return [b.etiket, para(h.toplam[i])]; }), 'Dönem başına harcama toplamı'));
            ogeler.push(el('h3', { 'class': 'ist-alt-baslik' }, 'Listelere göre'));
            var satirlar = h.listeler.map(function (l) { return { ad: l.ad, deger: l.toplam, sinif: 'ist-cubuk-2' }; });
            ogeler.push(grafikBlogu(null, function (kap) {
                yatayGrafik(kap, satirlar, { bicim: para, baslik: 'Liste bazında harcama',
                    ozet: 'Liste bazında harcama: ' + h.listeler.map(function (l) { return l.ad + ' ' + para(l.toplam); }).join(', ') + '.' });
            }, ['Liste', 'Harcama'], h.listeler.map(function (l) { return [l.ad, para(l.toplam)]; }), 'Liste bazında harcama toplamı'));
        } else {
            ogeler.push(bosDurum('Görevlere Para eklentisi eklediğinde harcamaların burada görünür.'));
        }
        return bolum('ist-harcama', 'Harcama', ozet, ogeler);
    }

    function sayiBolumu(v) {
        var turler = v.sayilar;
        if (!turler.length) {
            return bolum('ist-sayilar', 'Sayı türlerim', 'Kendi sayı türlerin henüz yok.',
                [bosDurum('Okunan sayfa, içilen su gibi kendi sayısal eklenti türlerini oluşturabilirsin.', { adres: '/ayarlar/eklentiler', yazi: 'Ayarlar › Eklenti türlerim' })]);
        }
        var t = turler.filter(function (x) { return x.tur_id === secilenTur; })[0] || turler[0];
        secilenTur = t.tur_id;
        var birim = t.birim ? ' ' + t.birim : '';
        var adet = topla(t.adet), top = topla(t.toplam);
        var ozet = adet > 0 ? donemAdi() + ' “' + t.ad + '” için toplam ' + sayi(top) + birim + ' kaydettin (' + adet + ' kayıt).'
            : donemAdi() + ' “' + t.ad + '” için kayıt yok.';
        var sec = el('select', { id: 'ist-tur', 'class': 'ist-sec' }, turler.map(function (x) {
            var o = el('option', { value: x.tur_id }, x.ad + (x.birim ? ' (' + x.birim + ')' : ''));
            if (x.tur_id === t.tur_id) o.selected = true;
            return o;
        }));
        sec.addEventListener('change', function () { secilenTur = Number(sec.value); ciz(); document.getElementById('ist-tur').focus(); });
        var etiket = el('label', { 'class': 'ist-sekme-etiket', 'for': 'ist-tur' }, 'Tür');
        var ogeler = [etiket, sec];
        var eksiVar = t.toplam.concat(t.ortalama).some(function (x) { return x != null && x < 0; });
        if (adet > 0) {
            var bic = function (x) { return sayi(x) + birim; };
            ogeler.push(grafikBlogu('Dönem başına toplam', function (kap) {
                sutunGrafik(kap, { kovalar: v.kovalar, degerler: t.toplam, bicim: bic, eksenBicim: sayi, etiketBicim: sayi, sinif: 'ist-cubuk-3', baslik: t.ad + ' toplamı',
                    ozet: t.ad + ' dönem başına toplam' + (t.birim ? ' (' + t.birim + ')' : '') + '. ' + ozet + enYuksekCumle(v.kovalar, t.toplam, bic) + ' Ayrıntılar tabloda.' });
            }, ['Dönem', 'Kayıt', 'Toplam', 'Ortalama'], v.kovalar.map(function (b, i) {
                return [b.etiket, sayi(t.adet[i]), t.adet[i] ? bic(t.toplam[i]) : '–', t.ortalama[i] == null ? '–' : bic(t.ortalama[i])];
            }), t.ad + ' için dönem başına toplam ve ortalama'));
            ogeler.push(grafikBlogu('Dönem başına ortalama (kayıt başına)', function (kap) {
                sutunGrafik(kap, { kovalar: v.kovalar, degerler: t.ortalama, bicim: bic, eksenBicim: sayi, etiketBicim: sayi, sinif: 'ist-cubuk-3', baslik: t.ad + ' ortalaması',
                    ozet: t.ad + ' dönem başına ortalama' + (t.birim ? ' (' + t.birim + ')' : '') + '. Değerler yukarıdaki tabloda.' });
            }, ['Dönem', 'Ortalama'], v.kovalar.map(function (b, i) { return [b.etiket, t.ortalama[i] == null ? '–' : bic(t.ortalama[i])]; }), t.ad + ' için dönem başına ortalama'));
            if (eksiVar) ogeler.push(el('p', { 'class': 'ist-bolum__ozet' }, 'Grafik yalnızca 0 ve üstü değerleri gösterir; ayrıntı tabloda.'));
        } else {
            ogeler.push(bosDurum('Bu dönemde “' + t.ad + '” kaydı yok. Görevlere bu eklentiyi eklediğinde burada görünür.'));
        }
        return bolum('ist-sayilar', 'Sayı türlerim', ozet, ogeler);
    }

    function dagilimBolumu(v) {
        var d = v.dagilim, toplam = topla(d.onem);
        var ozet = toplam > 0 ? 'Tamamlanmamış ' + toplam + ' görevin var.' : 'Tamamlanmamış görevin yok.';
        if (!toplam) return bolum('ist-dagilim', 'Dağılım', ozet, [bosDurum('Açık görev eklediğinde listelere ve önem derecesine göre dağılımı burada görünür.')]);
        var listeSatir = d.listeler.map(function (l) { return { ad: l.ad, deger: l.sayi, sinif: 'ist-cubuk-1' }; });
        var onemSatir = d.onem.map(function (n, i) { return { ad: i === 0 ? 'Önem yok' : 'Önem ' + i, deger: n, sinif: 'ist-onem-' + i, kenar: true }; });
        return bolum('ist-dagilim', 'Dağılım', ozet + ' Tamamlananlar sayılmaz.', [
            el('h3', { 'class': 'ist-alt-baslik' }, 'Listelere göre'),
            grafikBlogu(null, function (kap) {
                yatayGrafik(kap, listeSatir, { bicim: sayi, baslik: 'Listelere göre açık görevler',
                    ozet: 'Listelere göre açık görevler: ' + d.listeler.map(function (l) { return l.ad + ' ' + l.sayi; }).join(', ') + '.' });
            }, ['Liste', 'Açık görev'], d.listeler.map(function (l) { return [l.ad, sayi(l.sayi)]; }), 'Listelere göre açık görev sayısı'),
            el('h3', { 'class': 'ist-alt-baslik' }, 'Önem derecesine göre'),
            grafikBlogu(null, function (kap) {
                yatayGrafik(kap, onemSatir, { bicim: sayi, baslik: 'Önem derecesine göre açık görevler',
                    ozet: 'Önem derecesine göre açık görevler: ' + onemSatir.map(function (s) { return s.ad + ' ' + s.deger; }).join(', ') + '.' });
            }, ['Önem', 'Açık görev'], onemSatir.map(function (s) { return [s.ad, sayi(s.deger)]; }), 'Önem derecesine göre açık görev sayısı')]);
    }

    function zamanindaBolumu(v) {
        var z = v.zamaninda, ok = topla(z.zamaninda), gec = topla(z.gec), toplam = ok + gec;
        var geciken = z.geciken;
        var gecikenCumle = geciken > 0 ? 'Şu an ' + geciken + ' görev gecikmiş.' : 'Şu an geciken görev yok.';
        var ozet = toplam > 0
            ? donemAdi() + ' zamanı olan ' + toplam + ' görevden ' + ok + ' tanesini (' + yuzde(Math.round(1000 * ok / toplam) / 10) + ') zamanında tamamladın. ' + gecikenCumle
            : donemAdi() + ' zamanı olan tamamlanmış görev yok. ' + gecikenCumle;
        var kutular = el('div', { 'class': 'ist-kutular' },
            kutu('Zamanında tamamlama', toplam > 0 ? yuzde(Math.round(1000 * ok / toplam) / 10) : '–', toplam > 0 ? ok + ' zamanında · ' + gec + ' geç (son gün dahil zamanında)' : 'Veri yok'),
            kutu('Şu an geciken', String(geciken), 'Tamamlanmamış, son günü geçmiş'));
        var ogeler = [kutular];
        if (toplam > 0) {
            ogeler.push(grafikBlogu('Dönem başına zamanında tamamlama oranı', function (kap) {
                sutunGrafik(kap, { kovalar: v.kovalar, degerler: z.oran, bicim: yuzde, eksenBicim: function (x) { return '%' + sayi(x); }, etiketBicim: function (x) { return '%' + sayi(Math.round(x)); }, sifirYaz: true,
                    ust: 100, sinif: 'ist-cubuk-1', baslik: 'Zamanında tamamlama oranı',
                    ozet: 'Dönem başına zamanında tamamlama oranı. ' + ozet + ' Ayrıntılar tabloda.' });
            }, ['Dönem', 'Zamanında', 'Geç', 'Oran'], v.kovalar.map(function (b, i) {
                return [b.etiket, sayi(z.zamaninda[i]), sayi(z.gec[i]), z.oran[i] == null ? '–' : yuzde(z.oran[i])];
            }), 'Dönem başına zamanında ve geç tamamlanan görevler'));
        } else {
            ogeler.push(bosDurum('Tarih ya da Zaman aralığı olan bir görevi tamamladığında zamanında olup olmadığı burada görünür.'));
        }
        return bolum('ist-zamaninda', 'Zamanında tamamlama', ozet, ogeler);
    }
    function kutu(ad, deger, not) {
        return el('div', { 'class': 'ist-kutu' }, el('p', { 'class': 'ist-kutu__ad' }, ad), el('p', { 'class': 'ist-kutu__deger' }, deger), el('p', { 'class': 'ist-kutu__not' }, not));
    }

    // ---------- Sayfa ----------
    function ciz() {
        if (!veri) return;
        sonraCiz = [];
        var odakId = document.activeElement && document.activeElement.id;
        var acik = Array.prototype.map.call(govde.querySelectorAll('details'), function (d) { return d.open; });
        govde.replaceChildren(tamamlananBolumu(veri), harcamaBolumu(veri), sayiBolumu(veri), dagilimBolumu(veri), zamanindaBolumu(veri));
        sonraCiz.forEach(function (f) { f(); });
        govde.querySelectorAll('details').forEach(function (d, i) { if (acik[i]) d.open = true; });
        cizilenGenislik = govde.clientWidth;
        if (odakId === 'ist-tur') document.getElementById('ist-tur').focus();
    }

    function bildir(mesaj, hata, yenidenDene) {
        bildirimP.replaceChildren(document.createTextNode(mesaj));
        bildirimP.classList.toggle('ist__bildirim--hata', !!hata);
        if (yenidenDene) {
            var d = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Yeniden dene');
            d.addEventListener('click', yenidenDene);
            bildirimP.append(' ', d);
        }
    }

    function yukle() {
        var no = ++istekNo;
        donemDugmeleri.forEach(function (d) { d.setAttribute('aria-pressed', d.dataset.donem === donem ? 'true' : 'false'); });
        bildir('Yükleniyor…');
        Ajanda.api('/api/istatistik?donem=' + donem).catch(function () { return { tamam: false }; }).then(function (y) {
            if (no !== istekNo) return;   // daha yeni bir istek var
            if (!y.tamam) { bildir(y.hata || 'İstatistikler alınamadı.', true, yukle); return; }
            bildir('');
            veri = y.veri;
            ciz();
        });
    }

    donemDugmeleri.forEach(function (d) {
        d.addEventListener('click', function () {
            if (donem === d.dataset.donem) return;
            donem = d.dataset.donem;
            try { localStorage.setItem(DEPO, donem); } catch (h) { /* yalnızca kolaylık */ }
            yukle();
        });
    });

    // Genişlik değişince (pencere/yön) grafikler yeniden kurulur
    var zamanlayici = 0;
    window.addEventListener('resize', function () {
        clearTimeout(zamanlayici);
        zamanlayici = setTimeout(function () { if (veri && Math.abs(govde.clientWidth - cizilenGenislik) > 4) ciz(); }, 150);
    });

    yukle();
})();
