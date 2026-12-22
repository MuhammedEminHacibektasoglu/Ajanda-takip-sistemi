/*
 * Şablon düzenleyici (/asistan/sablon/yeni ve /asistan/sablon/{id}). Alanlar sayfada hazırdır (asistan-sablon.php); burada
 * doldurulur, soru satırları kurulur ve POST /api/asistan[/{id}] ile kaydedilir.
 *
 *  - Sorular sıralı listedir: sıra "Yukarı/Aşağı" düğmeleriyle değişir (sürükleme yok), "Soru ekle" en çok 15'e kadar.
 *  - Her sorunun eklenti türü seçicisinin yanında "+ Yeni tür" kısayolu vardır (eklentiler.js turDialogu).
 *  - Başlık kalıbı: {Tür adı} yer tutucuları + {tarih}; altındaki düğmeler yer tutucu ekler, önizleme yazılırken güncellenir.
 *  - ?not=<id> ile gelinirse taslak POST /api/notlar/{id}/sablon-taslagi'ndan alınır ve alanlar önceden doldurulur (kaydedilmez).
 * Sunucu hataları alan alan gösterilir; ilk hatalı alana odaklanılır.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = Ajanda.eklentiler;
    var form = document.getElementById('sb-form');
    if (!form) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var sablon = veri.sablon;
    var turler = veri.turler;
    var listeler = veri.listeler;
    var SORU_EN_COK = 15;
    var TARIH_ENGELI = 'şablonda zaten bir Zaman sorusu var';

    function $(id) { return document.getElementById(id); }
    var adG = $('sb-ad'), kalipG = $('sb-kalip'), listeSec = $('sb-liste'), bolumSec = $('sb-bolum');
    var siklikSec = $('sb-siklik'), gunSec = $('sb-gun'), gunAlan = $('sb-gun-alan'), saatG = $('sb-saat'), aktifK = $('sb-aktif');
    var periyodikKutu = $('sb-periyodik'), sorularOl = $('sb-sorular'), soruEkleD = $('sb-soru-ekle');
    var onizlemeP = $('sb-onizleme'), yerTutucuKutu = $('sb-yer-tutucular'), kalipHata = $('sb-kalip-hata');
    var kaydetD = $('sb-kaydet'), genelHata = $('sb-genel-hata'), sorularHata = $('sb-sorular-hata');
    var turRadyolari = Array.prototype.slice.call(form.querySelectorAll('input[name="sb-tur"]'));
    var duyuru = el('p', { 'class': 'gorsel-gizli', role: 'status', 'aria-live': 'polite' });
    form.appendChild(duyuru);

    var satirlar = [];
    var sayac = 0;
    var kaydediyor = false;

    // ---------- Genel yardımcılar ----------
    function alanHata(girdi, hataP, mesaj) {
        hataP.textContent = mesaj || '';
        hataP.hidden = !mesaj;
        if (girdi) { if (mesaj) girdi.setAttribute('aria-invalid', 'true'); else girdi.removeAttribute('aria-invalid'); }
    }
    function turBul(id) { return turler.filter(function (t) { return t.id === Number(id); })[0] || null; }
    function seciliTur() { return turRadyolari.filter(function (r) { return r.checked; })[0].value; }
    function duyur(m) { duyuru.textContent = ''; window.setTimeout(function () { duyuru.textContent = m; }, 30); }

    // ---------- Hedef liste ve bölüm ----------
    listeler.forEach(function (l) { listeSec.appendChild(el('option', { value: l.id }, l.ad)); });
    function bolumleriDoldur(secili) {
        var liste = listeler.filter(function (l) { return String(l.id) === listeSec.value; })[0];
        bolumSec.replaceChildren(el('option', { value: '' }, 'İlk bölüm'));
        (liste ? liste.bolumler : []).forEach(function (b) { bolumSec.appendChild(el('option', { value: b.id }, b.ad)); });
        bolumSec.value = secili ? String(secili) : '';
    }
    listeSec.addEventListener('change', function () { bolumleriDoldur(null); });

    // ---------- Tür seçimi (periyodik alanları) ----------
    function turGoster() {
        var periyodik = seciliTur() === 'periyodik';
        periyodikKutu.hidden = !periyodik;
        $('sb-kalip-periyodik-not').hidden = !periyodik;
        gunAlan.hidden = siklikSec.value !== 'haftalik';
        onizlemeYenile();
    }
    turRadyolari.forEach(function (r) { r.addEventListener('change', turGoster); });
    siklikSec.addEventListener('change', turGoster);

    // ---------- Başlık kalıbı: yer tutucular ve önizleme ----------
    /** Kalıpta kullanılabilecek tür adları: şablondaki sorulara bağlı, dosya olmayanlar (sunucudaki kuralla aynı). */
    function kullanilabilirTurAdlari() {
        var adlar = [];
        satirlar.forEach(function (s) {
            var t = turBul(s.tur.value);
            if (t && t.tip !== 'dosya' && adlar.indexOf(t.ad) < 0) adlar.push(t.ad);
        });
        return adlar;
    }

    function yerTutuculariCiz() {
        yerTutucuKutu.replaceChildren();
        kullanilabilirTurAdlari().concat(['tarih']).forEach(function (ad) {
            var d = el('button', { type: 'button', 'class': 'sb__yer-tutucu', 'aria-label': 'Başlığa {' + ad + '} yer tutucusunu ekle' }, '{' + ad + '}');
            d.addEventListener('click', function () {
                var bas = kalipG.selectionStart == null ? kalipG.value.length : kalipG.selectionStart;
                var son = kalipG.selectionEnd == null ? bas : kalipG.selectionEnd;
                kalipG.setRangeText('{' + ad + '}', bas, son, 'end');
                kalipG.focus();
                onizlemeYenile();
            });
            yerTutucuKutu.appendChild(d);
        });
    }

    function onizlemeYenile() {
        var kalip = kalipG.value.trim();
        var adlar = kullanilabilirTurAdlari();
        var periyodik = seciliTur() === 'periyodik';
        if (kalip === '') {
            onizlemeP.textContent = periyodik
                ? 'Önizleme: ' + (adG.value.trim() || 'Şablon adı') + ' · ' + veri.bugun_metni
                : 'Önizleme: başlık kalıbı yok; görevi oluştururken başlığı sen yazarsın.';
            alanHata(kalipG, kalipHata, '');
            return;
        }
        var gecersiz = null;
        var ornek = kalip.replace(/\{([^{}]*)\}/g, function (t, ad) {
            if (ad === 'tarih') return veri.bugun_metni;
            if (adlar.indexOf(ad) < 0 && gecersiz === null) gecersiz = ad;
            return '‹' + ad + '›';
        });
        onizlemeP.textContent = 'Önizleme: ' + ornek;
        // Yazarken yalnızca açık yanlışı göster (sunucu kaydederken yine doğrular)
        var kalan = kalip.replace(/\{[^{}]*\}/g, '');
        if (gecersiz !== null) {
            alanHata(kalipG, kalipHata, 'Kalıptaki {' + gecersiz + '} geçersiz. Kullanılabilir yer tutucular: ' + adlar.concat(['tarih']).map(function (a) { return '{' + a + '}'; }).join(', ') + '.');
        } else if (/[{}]/.test(kalan)) {
            alanHata(kalipG, kalipHata, 'Süslü parantezler eşleşmiyor. Yer tutucu {Para} biçiminde yazılır.');
        } else {
            alanHata(kalipG, kalipHata, '');
        }
    }
    kalipG.addEventListener('input', onizlemeYenile);
    adG.addEventListener('input', function () { alanHata(adG, $('sb-ad-hata'), ''); if (kalipG.value.trim() === '') onizlemeYenile(); });

    // ---------- Soru satırları ----------
    function turSecenekleriniDoldur(sec, secili) {
        var hazir = el('optgroup', { label: 'Hazır türler' });
        var benim = el('optgroup', { label: 'Sayı türlerim' });
        turler.forEach(function (t) {
            (t.hazir ? hazir : benim).appendChild(el('option', { value: t.id }, t.ad));
        });
        sec.replaceChildren(el('option', { value: '' }, 'Tür seçin…'), hazir);
        if (benim.children.length) sec.appendChild(benim);
        sec.value = secili ? String(secili) : '';
    }

    function soruEkle(q) {
        var n = ++sayac;
        var satir = {};
        satir.baslik = el('h3', { 'class': 'sb-soru__baslik' });
        satir.metin = el('input', { 'class': 'girdi', id: 'sb-soru-metin-' + n, type: 'text', maxlength: 200, autocomplete: 'off', placeholder: 'Örn. Son teslim tarihi ne?' });
        satir.metinHata = el('p', { 'class': 'alan__hata', id: 'sb-soru-metin-hata-' + n, hidden: '' });
        satir.metin.setAttribute('aria-describedby', 'sb-soru-metin-hata-' + n);
        satir.tur = el('select', { 'class': 'girdi', id: 'sb-soru-tur-' + n });
        satir.turHata = el('p', { 'class': 'alan__hata', id: 'sb-soru-tur-hata-' + n, hidden: '' });
        turSecenekleriniDoldur(satir.tur, q && q.eklenti_turu_id);
        satir.yeniTur = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, '+ Yeni tür');
        satir.zorunlu = el('input', { type: 'checkbox', id: 'sb-soru-zorunlu-' + n });
        satir.zorunlu.checked = q ? q.zorunlu !== false : true;
        satir.bitisSor = el('input', { type: 'checkbox', id: 'sb-soru-bitis-' + n });
        satir.bitisSor.checked = !!(q && q.bitis_sor);
        satir.bitisSatiri = el('label', { 'class': 'onay-satir', 'for': 'sb-soru-bitis-' + n, hidden: '' }, satir.bitisSor, el('span', null, 'Bitişi de sor (bitiş zorunlu olur)'));
        satir.tarihNotu = el('p', { 'class': 'alan__yardim', id: 'sb-soru-tarih-notu-' + n, hidden: '' }, TARIH_ENGELI.charAt(0).toLocaleUpperCase('tr') + TARIH_ENGELI.slice(1) + '.');
        satir.tur.setAttribute('aria-describedby', 'sb-soru-tur-hata-' + n + ' sb-soru-tarih-notu-' + n);
        satir.yukari = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Yukarı');
        satir.asagi = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Aşağı');
        satir.kaldir = el('button', { type: 'button', 'class': 'dugme dugme--tehlike' }, 'Soruyu kaldır');
        if (q) satir.metin.value = q.metin;

        satir.li = el('li', { 'class': 'sb-soru' },
            satir.baslik,
            el('div', { 'class': 'alan' }, el('label', { 'for': 'sb-soru-metin-' + n }, 'Soru'), satir.metin, satir.metinHata),
            el('div', { 'class': 'alan' }, el('label', { 'for': 'sb-soru-tur-' + n }, 'Cevap hangi eklenti olsun?'),
                el('div', { 'class': 'sb-soru__tur' }, satir.tur, satir.yeniTur), satir.turHata, satir.tarihNotu),
            el('label', { 'class': 'onay-satir', 'for': 'sb-soru-zorunlu-' + n }, satir.zorunlu, el('span', null, 'Zorunlu (kapalıysa atlanabilir)')),
            satir.bitisSatiri,
            el('div', { 'class': 'sb-soru__eylemler' }, satir.yukari, satir.asagi, satir.kaldir));

        satir.metin.addEventListener('input', function () { alanHata(satir.metin, satir.metinHata, ''); });
        satir.tur.addEventListener('change', function () { alanHata(satir.tur, satir.turHata, ''); tarihKilitleriniYenile(); yerTutuculariCiz(); onizlemeYenile(); });
        satir.yeniTur.addEventListener('click', function () {
            E.turDialogu({
                onKaydet: function (tur) {
                    turler.push(tur);
                    satirlar.forEach(function (s) { turSecenekleriniDoldur(s.tur, s.tur.value); });
                    satir.tur.value = String(tur.id);
                    tarihKilitleriniYenile();
                    yerTutuculariCiz();
                    onizlemeYenile();
                    satir.tur.focus();
                }
            });
        });
        satir.yukari.addEventListener('click', function () { tasi(satir, -1); });
        satir.asagi.addEventListener('click', function () { tasi(satir, 1); });
        satir.kaldir.addEventListener('click', function () { kaldir(satir); });

        satirlar.push(satir);
        sorularOl.appendChild(satir.li);
        tarihKilitleriniYenile();
        durumlariYenile();
        return satir;
    }

    /**
     * Şablonda en çok bir tarih-tipli soru (Zaman) olur: başka bir soruda varsa bu sorunun seçicisinde
     * tarih türleri devre dışıdır ve nedeni hem seçenek metninde hem satırın altında yazar.
     * "Bitişi de sor" yalnızca tarih-tipli sorunun satırında görünür; başka türe geçilince sıfırlanır.
     */
    function tarihKilitleriniYenile() {
        satirlar.forEach(function (s) {
            var baskaVar = satirlar.some(function (d) {
                var t = d !== s && turBul(d.tur.value);
                return !!t && t.tip === 'tarih';
            });
            var kilitli = false;
            Array.prototype.forEach.call(s.tur.options, function (o) {
                var t = turBul(o.value);
                var kilit = baskaVar && !!t && t.tip === 'tarih';
                o.disabled = kilit;
                o.textContent = t ? (kilit ? t.ad + ' (' + TARIH_ENGELI + ')' : t.ad) : o.textContent;
                kilitli = kilitli || kilit;
            });
            s.tarihNotu.hidden = !kilitli;
            var kendi = turBul(s.tur.value);
            var zamanMi = !!kendi && kendi.tip === 'tarih';
            s.bitisSatiri.hidden = !zamanMi;
            if (!zamanMi) s.bitisSor.checked = false;
        });
    }

    /** Numaralar, düğme durumları, "Soru ekle" sınırı. */
    function durumlariYenile() {
        satirlar.forEach(function (s, i) {
            s.baslik.textContent = 'Soru ' + (i + 1);
            s.yukari.disabled = i === 0;
            s.asagi.disabled = i === satirlar.length - 1;
            s.kaldir.disabled = satirlar.length === 1;
            s.yukari.setAttribute('aria-label', (i + 1) + '. soruyu yukarı taşı');
            s.asagi.setAttribute('aria-label', (i + 1) + '. soruyu aşağı taşı');
            s.kaldir.setAttribute('aria-label', (i + 1) + '. soruyu kaldır');
        });
        soruEkleD.disabled = satirlar.length >= SORU_EN_COK;
    }

    function tasi(satir, yon) {
        var i = satirlar.indexOf(satir), j = i + yon;
        if (j < 0 || j >= satirlar.length) return;
        satirlar[i] = satirlar[j];
        satirlar[j] = satir;
        sorularOl.replaceChildren.apply(sorularOl, satirlar.map(function (s) { return s.li; }));
        durumlariYenile();
        // Taşınan düğme yerinde kalır; sınıra gelindiyse karşı düğmeye geçilir
        (yon < 0 ? (satir.yukari.disabled ? satir.asagi : satir.yukari) : (satir.asagi.disabled ? satir.yukari : satir.asagi)).focus();
        duyur('Soru ' + (i + 1) + ', ' + (j + 1) + '. sıraya taşındı.');
    }

    function kaldir(satir) {
        if (satirlar.length === 1) return;
        var i = satirlar.indexOf(satir);
        satirlar.splice(i, 1);
        satir.li.remove();
        tarihKilitleriniYenile();
        durumlariYenile();
        yerTutuculariCiz();
        onizlemeYenile();
        (satirlar[i] || satirlar[i - 1]).metin.focus();
        duyur('Soru kaldırıldı.');
    }

    soruEkleD.addEventListener('click', function () {
        var s = soruEkle(null);
        yerTutuculariCiz();
        s.metin.focus();
    });

    // ---------- Doldurma ----------
    function doldur(s) {
        adG.value = s.ad || '';
        kalipG.value = s.baslik_kalibi || '';
        turRadyolari.forEach(function (r) { r.checked = r.value === s.tur; });
        var hedefListe = s.hedef_liste_id || (listeler.filter(function (l) { return l.sistem; })[0] || listeler[0] || {}).id;
        listeSec.value = String(hedefListe);
        bolumleriDoldur(s.hedef_bolum_id);
        siklikSec.value = s.siklik || 'gunluk';
        gunSec.value = String(s.gun || 7);
        saatG.value = s.saat || '09:00';
        aktifK.checked = s.id ? !!s.aktif : true;
        sorularOl.replaceChildren();
        satirlar = [];
        (s.sorular && s.sorular.length ? s.sorular : [null]).forEach(function (q) { soruEkle(q); });
        yerTutuculariCiz();
        turGoster();
    }

    // ---------- Kaydet ----------
    function hatalariTemizle() {
        genelHata.hidden = true;
        [['sb-ad', 'sb-ad-hata'], ['sb-siklik', 'sb-siklik-hata'], ['sb-gun', 'sb-gun-hata'], ['sb-saat', 'sb-saat-hata']].forEach(function (c) { alanHata($(c[0]), $(c[1]), ''); });
        alanHata(null, sorularHata, '');
        satirlar.forEach(function (s) { alanHata(s.metin, s.metinHata, ''); alanHata(s.tur, s.turHata, ''); });
        onizlemeYenile();
    }

    function yukSatiri() {
        var periyodik = seciliTur() === 'periyodik';
        var g = {
            ad: adG.value.trim(), tur: seciliTur(), baslik_kalibi: kalipG.value.trim() === '' ? null : kalipG.value.trim(),
            hedef_liste_id: Number(listeSec.value) || null, hedef_bolum_id: Number(bolumSec.value) || null,
            sorular: satirlar.map(function (s) {
                return { metin: s.metin.value.trim(), eklenti_turu_id: Number(s.tur.value) || null, zorunlu: s.zorunlu.checked, bitis_sor: s.bitisSor.checked };
            })
        };
        if (periyodik) {
            g.siklik = siklikSec.value;
            g.gun = siklikSec.value === 'haftalik' ? Number(gunSec.value) : null;
            g.saat = saatG.value;
            g.aktif = aktifK.checked;
        }
        return g;
    }

    form.addEventListener('submit', function (o) {
        o.preventDefault();
        if (kaydediyor) return;
        hatalariTemizle();
        kaydediyor = true;
        kaydetD.disabled = true;
        var adres = sablon && sablon.id ? '/api/asistan/' + sablon.id : '/api/asistan';
        Ajanda.api(adres, { yontem: 'POST', govde: yukSatiri() }).then(function (y) {
            kaydediyor = false;
            kaydetD.disabled = false;
            if (y.tamam) {
                Ajanda.sonrakiBildirim('“' + y.veri.ad + '” şablonu kaydedildi.');
                window.location.href = '/asistan';
                return;
            }
            hatalariGoster(y);
        });
    });

    function hatalariGoster(y) {
        var a = y.alanlar || {};
        var ilk = null;
        function isaretle(girdi, hataP, mesaj) { alanHata(girdi, hataP, mesaj); ilk = ilk || girdi; }
        if (a.ad) isaretle(adG, $('sb-ad-hata'), a.ad);
        if (a.baslik_kalibi) isaretle(kalipG, kalipHata, a.baslik_kalibi);
        if (a.siklik) isaretle(siklikSec, $('sb-siklik-hata'), a.siklik);
        if (a.gun) isaretle(gunSec, $('sb-gun-hata'), a.gun);
        if (a.saat) isaretle(saatG, $('sb-saat-hata'), a.saat);
        if (a.sorular) isaretle(soruEkleD, sorularHata, a.sorular);
        satirlar.forEach(function (s, i) {
            if (a['sorular.' + i + '.metin']) isaretle(s.metin, s.metinHata, a['sorular.' + i + '.metin']);
            if (a['sorular.' + i + '.eklenti_turu_id']) isaretle(s.tur, s.turHata, a['sorular.' + i + '.eklenti_turu_id']);
        });
        var alanVar = Object.keys(a).length > 0;
        if (a.hedef_liste_id || a.hedef_bolum_id || !alanVar) {
            genelHata.textContent = a.hedef_liste_id || a.hedef_bolum_id || y.hata || 'Şablon kaydedilemedi.';
            genelHata.hidden = false;
            ilk = ilk || genelHata;
            if (ilk === genelHata) genelHata.setAttribute('tabindex', '-1');
        } else if (y.hata) {
            genelHata.textContent = y.hata;
            genelHata.hidden = false;
        }
        if (ilk) ilk.focus();
    }

    // ---------- Başlangıç ----------
    var bilgi = $('sb-taslak-bilgi');
    if (sablon) {
        doldur(sablon);
        if (sablon.tur) { turRadyolari.forEach(function (r) { r.disabled = true; }); $('sb-tur-yardim').hidden = false; }
    } else {
        doldur({ ad: '', tur: veri.varsayilan_tur || 'not', sorular: [] });
        if (veri.taslak_not_id) {
            Ajanda.api('/api/notlar/' + veri.taslak_not_id + '/sablon-taslagi', { yontem: 'POST', govde: {} }).then(function (y) {
                if (!y.tamam) {
                    genelHata.textContent = 'Görev taslağa çevrilemedi: ' + y.hata;
                    genelHata.hidden = false;
                    return;
                }
                doldur(y.veri);
                bilgi.textContent = 'Bu şablon “' + y.veri.ad + '” görevinden hazırlandı: görevin eklentileri soru oldu, başlıktaki değerler yer tutucuya dönüştü. Kaydetmeden önce düzenle.';
                bilgi.hidden = false;
                adG.focus();
            });
        }
    }
    if (!veri.taslak_not_id) $('sb-baslik').focus();
})();
