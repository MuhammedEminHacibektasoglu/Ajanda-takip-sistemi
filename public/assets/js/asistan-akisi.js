/*
 * Asistan akışı: şablonun soruları sohbet gibi tek tek sorulur, son adımda önizleme gelir, "Notu oluştur" tek API çağrısıyla
 * not + eklentileri kaydeder (POST /api/asistan/{id}/olustur). Cevap girdileri eklentiler.js'in girdi oluşturucularıdır.
 *
 * Adımlar: 0..n-1 soru, n önizleme (başlık düzenlenebilir), ardından başarı kartı.
 * Klavye: Enter = İleri (çok satırlı metinde Ctrl+Enter); her adımda odak o sorunun girdisine gider; soru metni
 * #ak-duyuru (aria-live) ile duyurulur. Geri/Atla/İleri düğmeleri 44px. Önceki cevaplar kartın üstünde özet düğmeleridir (tıklayınca o soruya dönülür).
 * Cevap değerleri hatalıysa sunucu 'cevaplar.<soru_id>' alanıyla bildirir; akış o soruya döner.
 *
 * Ajanda.asistanAkisi.kur(kart, sablon, ayar): akışı verilen kutuya kurar (hem /asistan/kullan sayfası hem Yeni Görev penceresi).
 *   ayar.duyuru   → aria-live öğesi · ayar.bekleyenId → periyodik cevap kaydı
 *   ayar.basarili(not) → verilirse yerleşik başarı kartı yerine çağrılır (pencere kapanır)
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = Ajanda.eklentiler;

    function kur(kart, sablon, ayar) {
    var bekleyenId = ayar.bekleyenId || null;
    var takip = sablon.tur === 'periyodik';   // cevap tamamlanmış kayıt olur, açık görev değil
    var sorular = sablon.sorular;
    var n = sorular.length;
    var duyuru = ayar.duyuru;
    var AYLAR = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

    var adim = 0;
    var atlandi = sorular.map(function () { return false; });
    var gonderiyor = false;
    var hataP = null;           // geçerli adımdaki hata paragrafı
    var girdiler = sorular.map(function (q, i) {
        // Girdinin erişilebilir adı sorunun metnidir
        return E.girdi({ ad: q.metin, tip: q.tip, ayarlar: q.ayarlar }, null, {
            degisti: function () { atlandi[i] = false; hataGoster(''); },   // atlanmış soruya dönüp yazılan değer korunur
            hata: function (m) { hataGoster(m); },
            etkinlikYok: takip,
            bitisZorunlu: q.bitis_sor === true   // "Bitişi de sor": bitiş alanı açık ve zorunlu
        });
    });

    // ---------- Yardımcılar ----------
    function hataGoster(mesaj) {
        if (!hataP) return;
        hataP.textContent = mesaj || '';
        hataP.hidden = !mesaj;
    }

    function cevap(i) { return atlandi[i] ? null : girdiler[i].oku(); }

    function cevaplar() {
        var liste = [];
        sorular.forEach(function (q, i) {
            var d = cevap(i);
            if (d !== null) liste.push({ soru_id: q.id, deger: d });
        });
        return liste;
    }

    function gunMetni(t) { var p = t.split('-'); return Number(p[2]) + ' ' + AYLAR[Number(p[1]) - 1] + ' ' + p[0]; }

    /** Özet düğmelerindeki kısa cevap metni (kesin biçimlendirme önizlemede sunucudandır). */
    function ozetMetni(i) {
        var d = cevap(i), q = sorular[i];
        if (d === null) return 'Atlandı';
        if (q.tip === 'tarih') {
            var bas = gunMetni(d.tarih) + (d.saat ? ' ' + d.saat : '');
            return d.bitis_tarih ? bas + ' – ' + gunMetni(d.bitis_tarih) + (d.bitis_saat ? ' ' + d.bitis_saat : '') + (d.guvence ? ' (etkinlik)' : '') : bas;
        }
        if (q.tip === 'para') return '₺' + d;
        if (q.tip === 'sayi') { var br = q.ayarlar && q.ayarlar.birim; return String(d) + (br ? ' ' + br : ''); }
        if (q.tip === 'dosya') {
            var durum = girdiler[i].eleman.querySelector('.dosya-girdi__durum');
            return durum && durum.textContent ? durum.textContent : 'Dosya yüklendi';
        }
        return String(d);
    }

    function duyur(metin) { duyuru.textContent = ''; window.setTimeout(function () { duyuru.textContent = metin; }, 30); }

    // ---------- Parçalar ----------
    /** Üstte ilerleme: n kısa çubuk (renk tek başına anlam taşımaz: yanında "2 / 3" yazar) */
    function ilerleme() {
        var onizlemede = adim >= n;
        var simdi = onizlemede ? n : adim + 1;
        var cubuklar = el('span', { 'class': 'ak__cubuklar', 'aria-hidden': 'true' });
        sorular.forEach(function (q, i) {
            cubuklar.appendChild(el('span', { 'class': 'ak__cubuk' + (i < simdi - (onizlemede ? 0 : 1) ? ' ak__cubuk--bitti' : '') + (!onizlemede && i === adim ? ' ak__cubuk--simdi' : '') }));
        });
        var yazi = onizlemede ? 'Önizleme' : (adim + 1) + ' / ' + n;
        return el('div', {
            'class': 'ak__ilerleme', role: 'progressbar', 'aria-label': 'Soru ilerlemesi',
            'aria-valuemin': 1, 'aria-valuemax': n, 'aria-valuenow': simdi, 'aria-valuetext': yazi
        }, cubuklar, el('span', { 'class': 'ak__sayac' }, yazi));
    }

    /** Önceki cevapların özeti: tıklayınca o soruya dönülür. */
    function ozet() {
        var son = adim >= n ? n : adim;
        if (son === 0) return null;
        var ul = el('ul', { 'class': 'ak__ozet', 'aria-label': 'Önceki cevaplar' });
        for (var i = 0; i < son; i++) {
            (function (i) {
                var d = el('button', { type: 'button', 'class': 'ak__ozet-dugme', 'aria-label': (i + 1) + '. soru: ' + sorular[i].metin + ' Cevap: ' + ozetMetni(i) + '. Değiştirmek için seç.' },
                    el('span', { 'class': 'ak__ozet-ad' }, sorular[i].tur_ad), el('span', { 'class': 'ak__ozet-deger' }, ozetMetni(i)));
                d.addEventListener('click', function () { adim = i; ciz(); });
                ul.appendChild(el('li', null, d));
            })(i);
        }
        return ul;
    }

    function dugme(yazi, sinif, tiklama) {
        var d = el('button', { type: 'button', 'class': 'dugme ' + sinif }, yazi);
        d.addEventListener('click', tiklama);
        return d;
    }

    // ---------- Soru adımı ----------
    function soruCiz() {
        var q = sorular[adim];
        var g = girdiler[adim];
        hataP = el('p', { 'class': 'alan__hata ak__hata', role: 'alert', hidden: '' });
        var geri = adim > 0 ? dugme('Geri', 'dugme--ikincil', function () { git(adim - 1); }) : null;
        var atla = q.zorunlu ? null : dugme('Atla', 'dugme--ikincil', atlaDugmesi);
        var ileri = dugme(adim === n - 1 ? 'Önizleme' : 'İleri', 'dugme--birincil', ileriDugmesi);
        var ozetUl = ozet();
        kart.replaceChildren.apply(kart, [ozetUl, ilerleme(),
            el('div', { 'class': 'ak__soru', role: 'group', 'aria-labelledby': 'ak-soru-metni' },
                el('h2', { id: 'ak-soru-metni', 'class': 'ak__soru-metin' }, q.metin),
                el('p', { 'class': 'ak__zorunlu soluk' }, q.zorunlu ? 'Zorunlu' : 'İsteğe bağlı: boş bırakıp geçebilirsin'),
                el('div', { 'class': 'ak__girdi' }, g.eleman), hataP),
            el('div', { 'class': 'ak__eylemler' }, geri, atla, ileri)
        ].filter(Boolean)); // ilk adımda özet yok: null "null" metni olarak basılmasın
        duyur((adim + 1) + ' / ' + n + '. soru: ' + q.metin + (q.zorunlu ? ' Zorunlu.' : ' İsteğe bağlı.'));
        g.odakla();
    }

    function git(i) { adim = i; ciz(); }

    function ileriDugmesi() {
        var q = sorular[adim], g = girdiler[adim];
        if (g.mesgul()) { hataGoster('Dosya yükleniyor, bitmesini bekleyin.'); return; }
        var d = g.oku();
        var gh = d === null ? null : g.hata();
        if (gh) { hataGoster(gh); g.odakla(); return; }   // örn. bitiş zorunluyken bitiş günü boş
        if (d === null) {
            if (q.zorunlu) { hataGoster('Bu soru zorunlu. Bir cevap gir.'); g.odakla(); return; }
            atlandi[adim] = true;
        } else {
            atlandi[adim] = false;
        }
        ilerle();
    }

    function atlaDugmesi() {
        var g = girdiler[adim];
        if (g.mesgul()) { hataGoster('Dosya yükleniyor, bitmesini bekleyin.'); return; }
        var onceki = sorular[adim].tip === 'dosya' ? g.oku() : null;
        if (onceki) Ajanda.api('/api/yuklemeler/' + onceki + '/sil', { yontem: 'POST', govde: {} });   // vazgeçilen dosya yetim kalmasın
        g.yaz(null);
        atlandi[adim] = true;
        ilerle();
    }

    function ilerle() {
        if (adim + 1 >= n) onizlemeyeGit(); else git(adim + 1);
    }

    // ---------- Önizleme ----------
    function onizlemeyeGit() {
        adim = n;
        kart.setAttribute('aria-busy', 'true');
        Ajanda.api('/api/asistan/' + sablon.id + '/onizleme', { yontem: 'POST', govde: { cevaplar: cevaplar() } }).then(function (y) {
            kart.removeAttribute('aria-busy');
            if (!y.tamam) { hataliCevaba(y); return; }
            onizlemeCiz(y.veri);
        });
    }

    /** Sunucu 'cevaplar.<soru_id>' hatası verdiyse o soruya döner ve hatayı orada gösterir. */
    function hataliCevaba(y) {
        var alanlar = y.alanlar || {};
        for (var i = 0; i < n; i++) {
            var m = alanlar['cevaplar.' + sorular[i].id];
            if (m) {
                adim = i;
                atlandi[i] = false;
                ciz();
                hataGoster(m);
                return;
            }
        }
        adim = n - 1;
        ciz();
        hataGoster(y.hata || 'Bir sorun oldu.');
    }

    function onizlemeCiz(o) {
        var baslik = el('input', { 'class': 'girdi', id: 'ak-baslik', type: 'text', maxlength: 120, autocomplete: 'off', 'aria-describedby': 'ak-baslik-hata' });
        baslik.value = o.baslik;
        hataP = el('p', { 'class': 'alan__hata ak__hata', role: 'alert', id: 'ak-baslik-hata', hidden: '' });
        var bosMesaji = 'Başlık oluşturulamadı: şablonda başlık kalıbı yok ya da cevaplar kalıbı boş bıraktı. Bir başlık yaz.';
        if (o.baslik === '') hataGoster(bosMesaji);
        var liste = el('ul', { 'class': 'ak__onizleme-liste' });
        o.eklentiler.forEach(function (e) {
            liste.appendChild(el('li', null, el('span', { 'class': 'ak__onizleme-ad' }, e.tur_ad), el('span', null, e.gosterim)));
        });
        var atlananSayisi = n - o.eklentiler.length;
        var olustur = dugme(bekleyenId ? 'Kaydet ve soruyu kapat' : takip ? 'Kaydet' : 'Görevi oluştur', 'dugme--birincil', function () { kaydet(baslik, olustur); });
        kart.replaceChildren(
            ozet(), ilerleme(),
            el('div', { 'class': 'ak__soru', role: 'group', 'aria-labelledby': 'ak-onizleme-baslik' },
                el('h2', { id: 'ak-onizleme-baslik', 'class': 'ak__soru-metin' }, takip ? 'Kaydı kontrol et' : 'Görevi kontrol et'),
                el('div', { 'class': 'alan' }, el('label', { 'for': 'ak-baslik' }, takip ? 'Başlık' : 'Görev başlığı'), baslik, hataP),
                el('p', { 'class': 'ak__hedef' }, el('span', { 'class': 'soluk' }, 'Nereye eklenecek: '), o.hedef_ad),
                o.eklentiler.length ? el('div', null, el('h3', { 'class': 'as__alt-baslik' }, 'Eklentiler'), liste) : el('p', { 'class': 'soluk' }, 'Hiç eklenti yok: tüm sorular atlandı.'),
                atlananSayisi > 0 && o.eklentiler.length ? el('p', { 'class': 'soluk' }, atlananSayisi + ' soru atlandı, eklenti oluşmayacak.') : null),
            el('div', { 'class': 'ak__eylemler' }, dugme('Geri', 'dugme--ikincil', function () { git(n - 1); }), olustur)
        );
        baslik.addEventListener('input', function () { hataGoster(''); });
        duyur('Önizleme. Başlık: ' + (o.baslik || 'boş') + '. ' + o.eklentiler.length + ' eklenti.');
        baslik.focus();
        baslik.select();
    }

    function kaydet(baslik, dugmeEl) {
        if (gonderiyor) return;
        if (baslik.value.trim() === '') { hataGoster('Bir başlık yaz.'); baslik.focus(); return; }
        gonderiyor = true;
        dugmeEl.disabled = true;
        var govde = { cevaplar: cevaplar(), baslik: baslik.value.trim() };
        if (bekleyenId) govde.bekleyen_id = bekleyenId;
        Ajanda.api('/api/asistan/' + sablon.id + '/olustur', { yontem: 'POST', govde: govde }).then(function (y) {
            gonderiyor = false;
            dugmeEl.disabled = false;
            if (y.tamam) { basari(y.veri); return; }
            var alanlar = y.alanlar || {};
            if (alanlar.baslik) { hataGoster(alanlar.baslik); baslik.focus(); return; }
            var cevapHatasi = Object.keys(alanlar).some(function (k) { return k.indexOf('cevaplar.') === 0; });
            if (cevapHatasi) { hataliCevaba(y); return; }
            hataGoster(y.vazgecildi ? 'Çakışma nedeniyle oluşturulmadı.' : (y.hata || 'Kaydedilemedi.'));
        });
    }

    // ---------- Başarı ----------
    function basari(not) {
        if (ayar.basarili) { ayar.basarili(not); return; }
        var baglantilar = el('div', { 'class': 'ak__eylemler' },
            el('a', { 'class': 'dugme dugme--birincil', href: '/gorevler/' + not.liste_id + '?not=' + not.id }, 'Görüntüle'),
            bekleyenId
                ? el('a', { 'class': 'dugme dugme--ikincil', href: '/gelen-kutusu' }, 'Gelen Kutusu’na dön')
                : el('a', { 'class': 'dugme dugme--ikincil', href: '/asistan/kullan/' + sablon.id }, takip ? 'Aynı şablonla yeni kayıt' : 'Aynı şablonla yeni görev'),
            bekleyenId ? null : el('a', { 'class': 'dugme dugme--ikincil', href: '/asistan' }, 'Şablonlara dön'));
        var baslik = el('h2', { 'class': 'ak__soru-metin', tabindex: '-1', id: 'ak-basari' }, takip ? 'Kaydedildi' : 'Görev oluşturuldu');
        kart.replaceChildren(
            baslik,
            el('p', null, '“' + not.baslik + '” ' + not.liste_ad + ' › ' + not.bolum_ad + ' bölümüne eklendi' + (not.eklentiler.length ? ' (' + not.eklentiler.length + ' eklenti).' : '.')
                + (takip ? ' Tamamlanmış sayılır, ayrıca işaretlemen gerekmez.' : '')),
            baglantilar);
        duyur((takip ? 'Kaydedildi: ' : 'Görev oluşturuldu: ') + not.baslik);
        baslik.focus();
    }

    // ---------- Çizim ve klavye ----------
    function ciz() {
        if (adim >= n) { onizlemeyeGit(); return; }
        soruCiz();
    }

    kart.addEventListener('keydown', function (o) {
        if (o.key !== 'Enter' || o.isComposing) return;
        var h = o.target;
        var tag = h.tagName;
        if (tag === 'BUTTON' || tag === 'A' || h.type === 'file') return;
        if (tag === 'TEXTAREA' && !(o.ctrlKey || o.metaKey)) return;   // çok satırlı metinde Enter satır başı
        o.preventDefault();
        if (adim >= n) {
            var d = kart.querySelector('.dugme--birincil');
            if (d) d.click();
        } else {
            ileriDugmesi();
        }
    });

    ciz();
    }

    Ajanda.asistanAkisi = { kur: kur };

    // /asistan/kullan/{id} sayfası: akış sayfadaki karta kurulur
    var sayfaKart = document.getElementById('ak-kart');
    if (sayfaKart) {
        var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
        kur(sayfaKart, veri.sablon, { duyuru: document.getElementById('ak-duyuru'), bekleyenId: veri.bekleyen_id });
    }
})();
