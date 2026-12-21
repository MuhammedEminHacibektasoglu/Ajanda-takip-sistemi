/*
 * Zaman çizelgesi: yalnızca ana tarihli notlar; günler yatayda, notlar ana tarihten bitişe uzanan çubuklar.
 * Ajanda.zamanCizelgesi.olustur({bugun, notAc(not, tetikleyici), ekle(baslik, 'Y-m-d') → Promise,
 *   gunAraligi(not) → {bas, bit, saat, tam}, genislet(yon: -1|1) (isteğe bağlı: kenara yaklaşınca çağrılır), hedefAd (isteğe bağlı)}) → {ciz(kap, notlar, pencere)}
 * pencere = {bas, bit} (gün numaraları): çizilecek aralık; çağıran bu aralığın notlarını getirir, kenara yaklaşılınca genislet'i dinler.
 * Yakınlık (Gün/Hafta/Ay) yalnızca gün sütununun genişliğini değiştirir. Çubuklar tam günleri kaplar (saat çubuk metninde ve
 * erişilebilir adında). Saatsiz tarihler dönüşümsüzdür; gün hesapları notlar-ortak.js'teki gün numaralarıyla yapılır.
 * Konum ve boyutlar CSS özel değişkenleriyle (CSSOM) verilir: satır içi style="" CSP'ye takılır.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var O = Ajanda.notlarOrtak;

    var YAKINLIKLAR = { gun: 200, hafta: 88, ay: 36 };
    var YAKINLIK_ADLARI = { gun: 'Gün', hafta: 'Hafta', ay: 'Ay' };
    var EN_UZAK = 1100;                  // bugünden bu kadar uzağa genişler; ötesi çizilmez, bilgi satırında sayılır

    Ajanda.zamanCizelgesi = {
        olustur: function (sec) {
            var yakinlik = 'hafta';
            var merkez = null;     // görünen genişliğin ortasındaki gün numarası (yeniden çizimde korunur)
            var guncelBas = 0, guncelGw = 0;
            var sonKap = null;     // son çizilen kap (ekleme sonrası odak için)

            function azHareket() { return window.matchMedia('(prefers-reduced-motion: reduce)').matches; }

            function ciz(kap, notlar, pencere) {
                sonKap = kap;
                var onceki = kap.querySelector('.zc');
                if (onceki) merkez = merkezHesapla(onceki);

                var bugunNo = O.gunNo(sec.bugun);
                var tarihli = [];
                var uzak = 0;
                // Çizilen aralık bugün ± EN_UZAK ile sınırlıdır; pencere dışındaki kısım kaydırınca gelir (yalnızca EN_UZAK ötesi "devam ediyor" sayılır)
                var bas = Math.max(pencere.bas, bugunNo - EN_UZAK);
                var bit = Math.min(pencere.bit, bugunNo + EN_UZAK);
                notlar.forEach(function (n) {
                    var a = sec.gunAraligi(n);
                    if (a.bit < bugunNo - EN_UZAK || a.bas > bugunNo + EN_UZAK) { uzak++; return; }
                    if (a.bit < bas || a.bas > bit) return; // pencerenin dışında
                    var kes = {};
                    for (var k in a) kes[k] = a[k];
                    kes.solKesik = a.bas < bugunNo - EN_UZAK;
                    kes.sagKesik = a.bit > bugunNo + EN_UZAK;
                    kes.bas = Math.max(a.bas, bas);
                    kes.bit = Math.min(a.bit, bit);
                    tarihli.push({ not: n, a: kes });
                });
                var gunSayisi = bit - bas + 1;

                // Açgözlü yerleştirme: başlangıca, sonra uzunluğa göre; üst üste binenler alt satıra
                var sirali = tarihli.slice().sort(function (x, y) {
                    return x.a.bas - y.a.bas || (y.a.bit - y.a.bas) - (x.a.bit - x.a.bas) || x.not.id - y.not.id;
                });
                var satirSonlari = [];
                sirali.forEach(function (t) {
                    var s = 0;
                    while (satirSonlari[s] !== undefined && satirSonlari[s] >= t.a.bas) s++;
                    satirSonlari[s] = t.a.bit;
                    t.satir = s;
                });

                var gw = YAKINLIKLAR[yakinlik];
                var pano = el('div', { 'class': 'zc zc--' + yakinlik, role: 'region', 'aria-label': 'Zaman çizelgesi', tabindex: '0' });
                pano.style.setProperty('--gw', gw + 'px');
                pano.style.setProperty('--gun-sayisi', String(gunSayisi));
                pano.style.setProperty('--satir-sayisi', String(Math.max(satirSonlari.length, 2)));
                var ic = el('div', { 'class': 'zc__ic' });

                // Üst şerit (ay adları + günler): süs; tarih bilgisi çubukların erişilebilir adındadır
                var ayShrit = el('div', { 'class': 'zc__ay-serit', 'aria-hidden': 'true' });
                var gunSerit = el('div', { 'class': 'zc__gun-serit', 'aria-hidden': 'true' });
                var alan = el('div', { 'class': 'zc__alan' });
                var ayBas = 0;
                for (var i = 0; i < gunSayisi; i++) {
                    var no = bas + i;
                    var p = O.tarihParcalari(no);
                    var dow = O.haftaninGunu(no);
                    var sonGunMu = i === gunSayisi - 1 || O.tarihParcalari(no + 1).gun === 1;
                    if (i === 0 || p.gun === 1) ayBas = i;
                    if (sonGunMu) {
                        var ay = el('div', { 'class': 'zc__ay' }, el('span', null, O.AY_ADLARI[p.ay] + ' ' + p.yil));
                        ay.style.setProperty('--bas', String(ayBas));
                        ay.style.setProperty('--uz', String(i - ayBas + 1));
                        ayShrit.appendChild(ay);
                    }
                    var g = el('div', { 'class': 'zc__gun' + (no === bugunNo ? ' zc__gun--bugun' : ''), 'aria-current': no === bugunNo ? 'date' : null },
                        el('span', { 'class': 'zc__gun-ad' }, O.GUN_ADLARI[dow]), el('span', { 'class': 'zc__gun-no' }, String(p.gun)));
                    g.style.setProperty('--i', String(i));
                    gunSerit.appendChild(g);
                    if (dow === 0 || dow === 6) {
                        var hs = el('div', { 'class': 'zc__arka zc__arka--hs', 'aria-hidden': 'true' });
                        hs.style.setProperty('--i', String(i));
                        alan.appendChild(hs);
                    }
                }
                var cizgi = el('div', { 'class': 'zc__bugun', 'aria-hidden': 'true' });
                cizgi.style.setProperty('--i', String(bugunNo - bas));
                alan.appendChild(cizgi);

                sirali.forEach(function (t) {
                    var n = t.not;
                    var ad = n.baslik + (t.a.tam ? ', ' + t.a.tam : '') + (n.tamamlandi ? ', tamamlandı' : '')
                        + (t.a.solKesik ? ', çizelgeden önce başlıyor, devam ediyor' : '') + (t.a.sagKesik ? ', çizelgenin ötesinde devam ediyor' : '');
                    var cubuk = el('button', { type: 'button', 'class': 'zc__cubuk' + (n.tamamlandi ? ' zc__cubuk--bitti' : ''),
                        'data-odak': 'not-' + n.id + '-baslik', 'data-renk': n.liste_renk, 'aria-label': ad, title: ad },
                        yakinlik === 'gun' && t.a.saat ? el('span', { 'class': 'zc__cubuk-saat' }, t.a.saat) : null,
                        el('span', { 'class': 'zc__cubuk-metin' }, (t.a.solKesik ? '← devam ediyor · ' : '') + n.baslik + (t.a.sagKesik ? ' · devam ediyor →' : '')));
                    cubuk.style.setProperty('--bas', String(t.a.bas - bas));
                    cubuk.style.setProperty('--uz', String(t.a.bit - t.a.bas + 1));
                    cubuk.style.setProperty('--satir', String(t.satir));
                    cubuk.addEventListener('click', function (o) { o.stopPropagation(); sec.notAc(n, cubuk); });
                    alan.appendChild(cubuk);
                });
                // Boş güne tıklama: o tarihle ekleme kutusu (klavye karşılığı: araç çubuğundaki "Tarihli not ekle")
                alan.addEventListener('click', function (o) {
                    if (o.target.closest('.zc__cubuk')) return;
                    var r = alan.getBoundingClientRect();
                    var idx = Math.floor((o.clientX - r.left) / gw);
                    if (idx >= 0 && idx < gunSayisi) ekleKutusu(O.gunMetni(bas + idx), alan);
                });

                ic.append(ayShrit, gunSerit, alan);
                pano.appendChild(ic);

                // Araç çubuğu
                var onceki_ = arac('zc-onceki', 'ok-sol', 'Önceki günlere kaydır', null, function () { kaydir(pano, -0.75); });
                var bugunDugme = el('button', { type: 'button', 'class': 'dugme dugme--ikincil', 'data-odak': 'zc-bugun' }, 'Bugün');
                bugunDugme.addEventListener('click', function () { ortala(pano, bugunNo - guncelBas + 0.5, 0.5, true); });
                var sonraki = arac('zc-sonraki', 'ok-sag', 'Sonraki günlere kaydır', null, function () { kaydir(pano, 0.75); });
                var seg = el('div', { 'class': 'segment', role: 'group', 'aria-label': 'Yakınlık' });
                Object.keys(YAKINLIK_ADLARI).forEach(function (k) {
                    var d = el('button', { type: 'button', 'class': 'segment__dugme', 'aria-pressed': k === yakinlik ? 'true' : 'false', 'data-odak': 'zc-yakinlik-' + k }, el('span', null, YAKINLIK_ADLARI[k]));
                    d.addEventListener('click', function () {
                        if (k === yakinlik) return;
                        merkez = merkezHesapla(pano);
                        yakinlik = k;
                        ciz(kap, notlar, pencere);
                        O.odakGeri(kap, ['zc-yakinlik-' + k]);
                    });
                    seg.appendChild(d);
                });
                var ekleDugme = el('button', { type: 'button', 'class': 'dugme dugme--birincil', 'data-odak': 'zc-ekle' }, Ajanda.ikon('arti', 18), el('span', null, 'Tarihli görev ekle'));
                ekleDugme.addEventListener('click', function () { ekleKutusu(sec.bugun, ekleDugme); });
                var aracKap = el('div', { 'class': 'zc-arac' }, onceki_, bugunDugme, sonraki, el('span', { 'class': 'zc-arac__bosluk' }), seg, ekleDugme);

                var parcalar = [aracKap];
                var bilgi = [];
                if (uzak) bilgi.push(uzak + ' görev bugünden çok uzak tarihli olduğu için çizilmedi.');
                if (bilgi.length) parcalar.push(el('p', { 'class': 'zc-bilgi' }, bilgi.join(' ')));
                if (!tarihli.length) {
                    parcalar.push(el('div', { 'class': 'zc-bos' },
                        el('p', null, 'Bu aralıkta tarihli görev yok.'),
                        el('p', { 'class': 'soluk' }, 'Görevlere ayrıntı panelinden tarih ya da zaman aralığı ekleyin ya da yukarıdan tarihli görev ekleyin; çizelgede burada görünür.')));
                }
                parcalar.push(pano);
                kap.replaceChildren.apply(kap, parcalar);

                guncelBas = bas;
                guncelGw = gw;
                var hedef = merkez === null ? bugunNo + 0.5 : merkez;
                ortala(pano, hedef - bas, 0.5);
                pano.addEventListener('scroll', function () {
                    merkez = merkezHesapla(pano);
                    // Kenara bir ekran genişliği kala çağıran aralığı genişletir (sınırda ya da yüklenirken o kendi yok sayar)
                    if (!sec.genislet) return;
                    if (pano.scrollLeft < pano.clientWidth) sec.genislet(-1);
                    else if (pano.scrollWidth - pano.scrollLeft - pano.clientWidth < pano.clientWidth) sec.genislet(1);
                });
            }

            function arac(anahtar, ikonAdi, ad, metin, calistir) {
                var d = el('button', { type: 'button', 'class': 'ikon-dugme', 'aria-label': ad, title: ad, 'data-odak': anahtar }, Ajanda.ikon(ikonAdi, 20));
                d.addEventListener('click', calistir);
                return d;
            }

            /** Görünür genişliğin ortasındaki gün (kesirli gün numarası). */
            function merkezHesapla(pano) {
                return guncelBas + (pano.scrollLeft + pano.clientWidth / 2) / guncelGw;
            }

            /** İlk günün sol kenarından $konum gün uzaklıktaki noktayı (kesirli; bir günün ortası = indeks + 0.5) görünür genişliğin $oran'ına getirir. */
            function ortala(pano, konum, oran, yumusak) {
                var sol = konum * guncelGw - pano.clientWidth * oran;
                if (yumusak && !azHareket()) pano.scrollTo({ left: sol, behavior: 'smooth' }); else pano.scrollLeft = sol;
            }

            function kaydir(pano, kesir) {
                pano.scrollBy({ left: kesir * pano.clientWidth, behavior: azHareket() ? 'auto' : 'smooth' });
            }

            /** Küçük ekleme kutusu: başlık + tarih. Kapanınca odak tetikleyiciye (varsa) döner. */
            function ekleKutusu(tarih, tetikleyici) {
                var baslik = el('input', { type: 'text', id: 'zc-baslik', 'class': 'girdi', maxlength: 120, autocomplete: 'off', 'aria-describedby': 'zc-hata' });
                var gun = el('input', { type: 'date', id: 'zc-tarih', 'class': 'girdi', required: '' });
                gun.value = tarih;
                var hata = el('p', { 'class': 'alan__hata', id: 'zc-hata', role: 'alert', hidden: '' });
                var iptal = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
                var ekle = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, 'Ekle');
                var form = el('form', { 'class': 'zc-form', novalidate: '' },
                    el('div', { 'class': 'alan' }, el('label', { 'for': 'zc-baslik' }, 'Görev başlığı'), baslik),
                    el('div', { 'class': 'alan' }, el('label', { 'for': 'zc-tarih' }, 'Tarih'), gun),
                    sec.hedefAd ? el('p', { 'class': 'soluk' }, '“' + sec.hedefAd + '” listesine eklenir.') : null,
                    hata, el('div', { 'class': 'pencere__eylemler' }, iptal, ekle));
                var pencere = Ajanda.pencere('Tarihli görev ekle', form);
                baslik.focus();
                iptal.addEventListener('click', function () { pencere.close(); });
                var gonderiliyor = false; // istek sürerken ikinci gönderim yok sayılır
                form.addEventListener('submit', function (o) {
                    o.preventDefault();
                    if (gonderiliyor) return;
                    hata.hidden = true;
                    if (!baslik.value.trim()) { hata.textContent = 'Başlık boş olamaz.'; hata.hidden = false; baslik.focus(); return; }
                    if (!/^\d{4}-\d{2}-\d{2}$/.test(gun.value)) { hata.textContent = 'Bir tarih seçin.'; hata.hidden = false; gun.focus(); return; }
                    gonderiliyor = true;
                    ekle.disabled = true;
                    form.setAttribute('aria-busy', 'true');
                    sec.ekle(baslik.value.trim(), gun.value).then(function (y) {
                        gonderiliyor = false;
                        ekle.disabled = false;
                        form.removeAttribute('aria-busy');
                        if (y.tamam) {
                            pencere.close();
                            // Yeniden çizilen çizelgede yeni notun çubuğuna odaklan (tetikleyici düğme yeniden çizimde gitti)
                            if (y.veri && sonKap) O.odakGeri(sonKap, ['not-' + y.veri.id + '-baslik']);
                            return;
                        }
                        hata.textContent = (y.alanlar && (y.alanlar.baslik || y.alanlar['eklentiler.0'])) || y.hata;
                        hata.hidden = false;
                        baslik.focus();
                    });
                });
            }

            return { ciz: ciz };
        }
    };
})();
