/*
 * Eklenti girdileri: her veri tipi için TEK girdi oluşturucu (Yeni Not, ayrıntı paneli ve sonraki aşamalar kullanır).
 *
 *   Ajanda.eklentiler.girdi(tur, deger, olaylar)  → { eleman, oku(), yaz(deger), odakla(), mesgul() }
 *   Ajanda.eklentiler.liste(ul, secenekler)       → eklenti satırlarını yöneten nesne (satır, ana tarih)
 *   Ajanda.eklentiler.turMenusu(secenekler)       → "/" ile açılan tür seçme menüsü
 *   Ajanda.eklentiler.turDialogu(secenekler)      → yeni tür oluştur / tür düzenle penceresi
 *
 * Değer biçimleri sunucudakiyle aynıdır (bkz. app/core/EklentiBicim.php):
 *   metin, uzun_metin, konum, baglanti, secim → string | sayi, para → metin olarak yazılan sayı | sure → dakika (tam sayı)
 *   evet_hayir → true/false | tarih → {tarih, saat, bitis_tarih, bitis_saat} | dosya → yükleme id'si (okurken)
 * oku(): boş girdide null döner. Kullanıcı metni her zaman textContent/value ile eklenir, innerHTML kullanılmaz.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = (Ajanda.eklentiler = {});
    var sayac = 0;

    E.TIP_ADLARI = {
        tarih: 'Tarih', metin: 'Metin', uzun_metin: 'Uzun metin', sayi: 'Sayı', para: 'Para', sure: 'Süre',
        konum: 'Konum', baglanti: 'Bağlantı', dosya: 'Dosya', secim: 'Seçim', evet_hayir: 'Evet / Hayır'
    };
    var DOSYA_UZANTILARI = '.pdf,.png,.jpg,.jpeg,.webp,.docx,.txt,.md';
    var DOSYA_EN_COK = 5 * 1024 * 1024;

    var IKONLAR = { kapat: 'M18 6 6 18M6 6l12 12', arti: 'M12 5v14M5 12h14' };
    /** Sabit yollardan SVG ikon kurar (PHP tarafındaki ikon() ile aynı çizgi stili). */
    E.ikon = function (ad, boyut) {
        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        var oz = { width: boyut || 20, height: boyut || 20, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor',
            'stroke-width': 1.75, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false', 'class': 'ikon' };
        Object.keys(oz).forEach(function (k) { svg.setAttribute(k, oz[k]); });
        var yol = document.createElementNS(ns, 'path');
        yol.setAttribute('d', IKONLAR[ad]);
        svg.appendChild(yol);
        return svg;
    };

    /** Türkçe harfleri sadeleştirip küçültür: "İşin" ~ "isin". */
    E.sadelestir = function (m) {
        return String(m).toLocaleLowerCase('tr').replace(/[çğıöşü]/g, function (c) {
            return { 'ç': 'c', 'ğ': 'g', 'ı': 'i', 'ö': 'o', 'ş': 's', 'ü': 'u' }[c];
        });
    };

    // ------------------------------------------------------------------
    // Girdiler
    // ------------------------------------------------------------------

    function bos() { return function () {}; }

    /**
     * Üç durumlu Evet/Hayır (seçilmedi / Evet / Hayır): isteğe bağlı sorularda dokunulmadan geçilirse oku() null verir.
     * `olaylar.ucDurumlu` verilirse kullanılır (asistan akışı); panel ve Yeni Not'taki onay kutusu değişmez.
     */
    function evetHayirUcDurumlu(tur, olaylar) {
        var sec = el('select', { 'class': 'girdi', 'aria-label': tur.ad },
            el('option', { value: '' }, 'Seçin…'), el('option', { value: 'evet' }, 'Evet'), el('option', { value: 'hayir' }, 'Hayır'));
        sec.addEventListener('change', olaylar.degisti);
        return {
            eleman: sec,
            oku: function () { return sec.value === '' ? null : sec.value === 'evet'; },
            yaz: function (d) { sec.value = d === true ? 'evet' : (d === false ? 'hayir' : ''); },
            odakla: function () { sec.focus(); },
            mesgul: function () { return false; }
        };
    }

    /** Tek alanlı girdiler: metin, konum, bağlantı, uzun metin, sayı. */
    function tekAlan(etiket, oz, tur, baslangic, olaylar) {
        var girdi = el(etiket, Object.assign({ 'class': 'girdi', 'aria-label': tur.ad }, oz));
        girdi.addEventListener('input', olaylar.degisti);
        return {
            eleman: girdi,
            oku: function () { var v = girdi.value.trim(); return v === '' ? null : v; },
            yaz: function (d) { girdi.value = d == null ? '' : String(d); },
            odakla: function () { girdi.focus(); },
            mesgul: function () { return false; }
        };
    }

    var YAPICILAR = {
        metin: function (t, b, o) { return tekAlan('input', { type: 'text', maxlength: 200 }, t, b, o); },
        konum: function (t, b, o) { return tekAlan('input', { type: 'text', maxlength: 200, placeholder: 'Yer ya da adres' }, t, b, o); },
        baglanti: function (t, b, o) {
            return tekAlan('input', { type: 'url', inputmode: 'url', maxlength: 500, placeholder: 'https://', autocapitalize: 'none', spellcheck: 'false' }, t, b, o);
        },
        uzun_metin: function (t, b, o) { return tekAlan('textarea', { rows: 3, maxlength: 5000 }, t, b, o); },
        sayi: function (t, b, o) {
            var g = tekAlan('input', { type: 'text', inputmode: 'decimal', placeholder: '0' }, t, b, o);
            var yaz = g.yaz;
            g.yaz = function (d) { yaz(typeof d === 'number' ? String(d).replace('.', ',') : d); }; // Türkçe ondalık virgülü
            return g;
        },
        para: function (t, b, o) {
            var g = YAPICILAR.sayi(t, b, o);
            g.eleman.placeholder = '0,00';
            var sarma = el('span', { 'class': 'para-girdi' }, el('span', { 'class': 'para-girdi__birim', 'aria-hidden': 'true' }, '₺'), g.eleman);
            g.eleman = sarma;
            g.odakla = function () { sarma.querySelector('input').focus(); };
            return g;
        },

        sure: function (tur, baslangic, olaylar) {
            var sa = el('input', { type: 'number', min: 0, step: 1, inputmode: 'numeric', 'class': 'girdi girdi--dar', 'aria-label': tur.ad + ', saat' });
            var dk = el('input', { type: 'number', min: 0, step: 1, inputmode: 'numeric', 'class': 'girdi girdi--dar', 'aria-label': tur.ad + ', dakika' });
            sa.addEventListener('input', olaylar.degisti);
            dk.addEventListener('input', olaylar.degisti);
            return {
                eleman: el('span', { 'class': 'sure-girdi' }, sa, el('span', { 'aria-hidden': 'true' }, 'sa'), dk, el('span', { 'aria-hidden': 'true' }, 'dk')),
                oku: function () {
                    if (sa.value === '' && dk.value === '') return null;
                    return Number(sa.value || 0) * 60 + Number(dk.value || 0); // dakika
                },
                yaz: function (d) {
                    if (d == null) { sa.value = ''; dk.value = ''; return; }
                    sa.value = String(Math.floor(d / 60));
                    dk.value = String(d % 60);
                },
                odakla: function () { sa.focus(); },
                mesgul: function () { return false; }
            };
        },

        secim: function (tur, baslangic, olaylar) {
            var sec = el('select', { 'class': 'girdi', 'aria-label': tur.ad }, el('option', { value: '' }, 'Seçin…'));
            ((tur.ayarlar && tur.ayarlar.secenekler) || []).forEach(function (s) { sec.appendChild(el('option', { value: s }, s)); });
            sec.addEventListener('change', olaylar.degisti);
            return {
                eleman: sec,
                oku: function () { return sec.value === '' ? null : sec.value; },
                yaz: function (d) {
                    if (d && !Array.prototype.some.call(sec.options, function (o) { return o.value === d; })) {
                        sec.appendChild(el('option', { value: d }, d)); // türden sonradan silinmiş seçenek: değer korunur
                    }
                    sec.value = d == null ? '' : d;
                },
                odakla: function () { sec.focus(); },
                mesgul: function () { return false; }
            };
        },

        evet_hayir: function (tur, baslangic, olaylar) {
            if (olaylar.ucDurumlu) return evetHayirUcDurumlu(tur, olaylar);
            var kutu = el('input', { type: 'checkbox', 'aria-label': tur.ad });
            var yazi = el('span', null, 'Hayır');
            kutu.addEventListener('change', function () { yazi.textContent = kutu.checked ? 'Evet' : 'Hayır'; olaylar.degisti(); });
            return {
                eleman: el('label', { 'class': 'evet-hayir' }, kutu, yazi),
                oku: function () { return kutu.checked; },
                yaz: function (d) { kutu.checked = d === true; yazi.textContent = kutu.checked ? 'Evet' : 'Hayır'; },
                odakla: function () { kutu.focus(); },
                mesgul: function () { return false; }
            };
        },

        tarih: function (tur, baslangic, olaylar) {
            var ay = tur.ayarlar || {};
            // Tür sonradan "saat girilemesin" yapılmış olsa da kayıtlı saat görünür kalır (düzenlemeyle düşmesin)
            var saatIzinli = ay.saat !== false, bitisVar = ay.bitis !== false;
            var saatVar = true;
            var tarih = el('input', { type: 'date', 'class': 'girdi', 'aria-label': tur.ad + ', tarih', min: '1970-01-01', max: '2100-12-31' });
            var saat = el('input', { type: 'time', 'class': 'girdi', 'aria-label': tur.ad + ', saat (isteğe bağlı)' });
            var bitisTarih = el('input', { type: 'date', 'class': 'girdi', 'aria-label': tur.ad + ', bitiş tarihi', min: '1970-01-01', max: '2100-12-31' });
            var bitisSaat = el('input', { type: 'time', 'class': 'girdi', 'aria-label': tur.ad + ', bitiş saati (isteğe bağlı)' });
            function saatleriGoster(goster) {
                saat.hidden = !goster;
                bitisSaat.hidden = !goster;
            }
            saatleriGoster(saatIzinli || !!(baslangic && (baslangic.saat || baslangic.bitis_saat)));
            var bitisEkle = bitisVar ? el('button', { type: 'button', 'class': 'dugme dugme--ikincil', 'aria-expanded': 'false' }, 'Bitiş ekle') : null;
            var bitisKaldir = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Bitişi kaldır');
            var bitisSatiri = el('div', { 'class': 'tarih-girdi__satir', hidden: '' }, el('span', { 'class': 'soluk' }, 'Bitiş'), bitisTarih, bitisSaat, bitisKaldir);

            function bitisGoster(goster) {
                bitisSatiri.hidden = !goster;
                if (bitisEkle) { bitisEkle.hidden = goster; bitisEkle.setAttribute('aria-expanded', goster ? 'true' : 'false'); }
            }
            [tarih, saat, bitisTarih, bitisSaat].forEach(function (g) {
                if (!g) return;
                g.addEventListener('input', olaylar.degisti);
                g.addEventListener('change', olaylar.degisti);
            });
            if (bitisEkle) {
                bitisEkle.addEventListener('click', function () {
                    bitisGoster(true);
                    if (!bitisTarih.value) bitisTarih.value = tarih.value;
                    bitisTarih.focus();
                    olaylar.degisti();
                });
            }
            bitisKaldir.addEventListener('click', function () {
                bitisTarih.value = ''; if (bitisSaat) bitisSaat.value = '';
                bitisGoster(false);
                if (bitisEkle) bitisEkle.focus();
                olaylar.degisti();
            });

            return {
                eleman: el('div', { 'class': 'tarih-girdi' },
                    el('div', { 'class': 'tarih-girdi__satir' }, tarih, saat, bitisEkle), bitisSatiri),
                oku: function () {
                    if (!tarih.value) return null;
                    var d = { tarih: tarih.value, saat: (saat && saat.value) || null, bitis_tarih: null, bitis_saat: null };
                    if (!bitisSatiri.hidden) {
                        d.bitis_tarih = bitisTarih.value || null;
                        d.bitis_saat = (bitisSaat && bitisSaat.value) || null;
                    }
                    return d;
                },
                yaz: function (d) {
                    tarih.value = (d && d.tarih) || '';
                    saat.value = (d && d.saat) || '';
                    bitisTarih.value = (d && d.bitis_tarih) || '';
                    bitisSaat.value = (d && d.bitis_saat) || '';
                    saatleriGoster(saatIzinli || !!(d && (d.saat || d.bitis_saat)));
                    bitisGoster(!!(d && d.bitis_tarih));
                },
                odakla: function () { tarih.focus(); },
                mesgul: function () { return false; }
            };
        },

        dosya: function (tur, baslangic, olaylar) {
            var yuk = null;         // {id, ad, boyut, adres}
            var yukleniyor = false;
            // Yerel dosya girdisi görünmez; etiket düğme gibi görünür. Odak etikette görünür (:focus-within)
            var secici = el('input', { type: 'file', 'class': 'gorsel-gizli', accept: DOSYA_UZANTILARI, 'aria-label': tur.ad + ', dosya seç' });
            var dugmeYazi = el('span', null, 'Dosya seç');
            var dugme = el('label', { 'class': 'dugme dugme--ikincil dosya-girdi__dugme' }, dugmeYazi, secici);
            var durum = el('span', { 'class': 'dosya-girdi__durum', role: 'status' });
            var baglanti = el('a', { 'class': 'dosya-girdi__baglanti', hidden: '', rel: 'noopener' }, 'İndir');

            function goster() {
                dugmeYazi.textContent = yuk ? 'Dosyayı değiştir' : 'Dosya seç';
                durum.textContent = yuk ? yuk.ad + ' (' + boyutMetni(yuk.boyut) + ')' : '';
                if (yuk && yuk.adres) { baglanti.href = yuk.adres; baglanti.hidden = false; } else { baglanti.hidden = true; }
            }
            secici.addEventListener('change', function () {
                var dosya = secici.files && secici.files[0];
                if (!dosya) return;
                if (dosya.size > DOSYA_EN_COK) {
                    (olaylar.hata || bos())('Dosya en çok 5 MB olabilir.');
                    secici.value = '';
                    return;
                }
                var form = new FormData();
                form.append('dosya', dosya);
                yukleniyor = true;
                durum.textContent = 'Yükleniyor…';
                Ajanda.api('/api/yuklemeler', { yontem: 'POST', form: form }).then(function (y) {
                    yukleniyor = false;
                    secici.value = '';
                    if (!y.tamam) { goster(); (olaylar.hata || bos())(y.hata); return; }
                    if (yuk) Ajanda.api('/api/yuklemeler/' + yuk.id + '/sil', { yontem: 'POST', govde: {} }); // eski bağlanmamış dosya
                    yuk = y.veri;
                    yuk.adres = null; // eklentiye bağlanınca indirilebilir
                    goster();
                    olaylar.degisti();
                });
            });
            goster();
            return {
                eleman: el('div', { 'class': 'dosya-girdi' }, dugme, durum, baglanti),
                oku: function () { return yuk ? yuk.id : null; },
                yaz: function (d) { yuk = d || null; goster(); },
                odakla: function () { secici.focus(); },
                mesgul: function () { return yukleniyor; }
            };
        }
    };

    function boyutMetni(bayt) {
        return bayt >= 1048576 ? (bayt / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(bayt / 1024)) + ' KB';
    }

    /**
     * @param {{ad:string, tip:string, ayarlar:object}} tur
     * @param {*} deger başlangıç değeri (API biçiminde) ya da null
     * @param {{degisti:function, hata:function}} olaylar
     */
    E.girdi = function (tur, deger, olaylar) {
        olaylar = olaylar || {};
        var kendi = { degisti: olaylar.degisti || bos(), hata: olaylar.hata, ucDurumlu: !!olaylar.ucDurumlu };
        var g = YAPICILAR[tur.tip](tur, deger, kendi);
        if (deger != null) g.yaz(deger);
        return g;
    };

    // ------------------------------------------------------------------
    // Eklenti satırları ve ana tarih
    // ------------------------------------------------------------------

    /**
     * ul içindeki eklenti satırlarını yönetir.
     * secenekler: { grup, degisti(satir), kaldirIstegi(satir), anaSecildi(satir, onceki) }
     * Kural (sunucudakiyle aynı): tarih satırı varsa tam biri ana tarihtir; ilk tarih satırı kendiliğinden ana olur.
     */
    E.liste = function (ul, secenekler) {
        var satirlar = [];
        var grup = secenekler.grup || 'e' + (++sayac);

        function tarihler() { return satirlar.filter(function (s) { return s.tur.tip === 'tarih'; }); }

        /** Ana tarih işaretlerini ve radyo/rozet görünümünü yeniler. */
        function anaYenile() {
            var t = tarihler();
            if (t.length && !t.some(function (s) { return s.ana; })) t[0].ana = true;
            t.forEach(function (s) {
                s.anaRadyo.checked = s.ana;
                s.anaRadyo.hidden = true;             // ana tarih seçimi kalktı (Aşama 15); ölü kod Faz 2'de temizlenir
                s.anaEtiket.hidden = false;
            });
            satirlar.forEach(function (s) { if (s.tur.tip !== 'tarih') s.anaEtiket.hidden = true; });
        }

        var yonetici = {
            satirlar: function () { return satirlar.slice(); },

            /** Yeni satır ekler. kimlik: sunucudaki eklenti id'si (kaydedilmişse). */
            ekle: function (tur, deger, kimlik, ana) {
                var hataP = el('p', { 'class': 'eklenti-satir__hata', role: 'alert', hidden: '' });
                var satir = { tur: tur, id: kimlik || null, ana: !!ana, sonDeger: deger == null ? null : deger };
                satir.girdi = E.girdi(tur, deger, {
                    degisti: function () { satir.hataTemizle(); if (secenekler.degisti) secenekler.degisti(satir); },
                    hata: function (m) { satir.hataGoster(m); }
                });
                satir.anaRadyo = el('input', { type: 'radio', name: grup + '-ana', 'aria-label': tur.ad + ' ana tarih olsun' });
                satir.anaEtiket = el('label', { 'class': 'eklenti-satir__ana', hidden: '' }, satir.anaRadyo, el('span', null, 'Ana tarih'));
                satir.anaRadyo.addEventListener('change', function () {
                    var onceki = satirlar.filter(function (s) { return s.ana; })[0] || null;
                    yonetici.anaAyarla(satir);
                    if (secenekler.anaSecildi) secenekler.anaSecildi(satir, onceki);
                });
                var kaldir = el('button', { type: 'button', 'class': 'ikon-dugme eklenti-satir__kaldir', 'aria-label': tur.ad + ' eklentisini kaldır' }, E.ikon('kapat', 18));
                kaldir.addEventListener('click', function () { secenekler.kaldirIstegi(satir); });
                satir.eleman = el('li', { 'class': 'eklenti-satir' },
                    el('div', { 'class': 'eklenti-satir__ust' },
                        el('span', { 'class': 'eklenti-satir__ad' }, tur.ad),
                        el('div', { 'class': 'eklenti-satir__girdi' }, satir.girdi.eleman),
                        kaldir),
                    satir.anaEtiket, hataP);
                satir.oku = function () { return satir.girdi.oku(); };
                satir.mesgul = function () { return satir.girdi.mesgul(); };
                satir.hataGoster = function (m) { hataP.textContent = m; hataP.hidden = false; };
                satir.hataTemizle = function () { hataP.hidden = true; hataP.textContent = ''; };
                satir.odakla = function () { satir.girdi.odakla(); };
                satir.kaldirDugmesi = kaldir;
                ul.appendChild(satir.eleman);
                satirlar.push(satir);
                anaYenile();
                return satir;
            },

            sil: function (satir) {
                var i = satirlar.indexOf(satir);
                if (i < 0) return;
                satirlar.splice(i, 1);
                satir.eleman.remove();
                if (satir.ana) satir.ana = false; // ana silindi: kalan ilk tarih ana olur (anaYenile)
                anaYenile();
            },

            /** Verilen satırı ana yapar (diğerlerinin işareti kalkar); null verilirse ilk tarih satırı ana olur. */
            anaAyarla: function (satir) {
                satirlar.forEach(function (s) { s.ana = (s === satir); });
                anaYenile();
            },

            /** Sunucu yanıtındaki not nesnesine göre ana işaretlerini ve kayıtlı değerleri eşler. */
            sunucuyaEsle: function (not) {
                var anaId = null;
                not.eklentiler.forEach(function (e) {
                    if (e.ana_tarih) anaId = e.id;
                    satirlar.forEach(function (s) { if (s.id === e.id) s.sonDeger = e.deger; });
                });
                satirlar.forEach(function (s) { s.ana = anaId !== null && s.id === anaId; });
                anaYenile();
            },

            temizle: function () { satirlar = []; ul.replaceChildren(); }
        };
        return yonetici;
    };

    // ------------------------------------------------------------------
    // "/" ile açılan tür seçme menüsü
    // ------------------------------------------------------------------

    var acikMenu = null;

    /**
     * secenekler: { turler, ankraj (konum için eleman), odakDon (kapanınca odak), secildi(tur), yeniTur() }
     * Klavye: yukarı/aşağı gezer, Enter seçer, Esc kapatır; yazınca süzülür.
     */
    E.turMenusu = function (secenekler) {
        if (acikMenu) acikMenu(false);
        var kimlik = 'tur-menusu-' + (++sayac);
        var arama = el('input', { type: 'text', 'class': 'girdi tur-menusu__arama', role: 'combobox', 'aria-expanded': 'true',
            'aria-controls': kimlik, 'aria-autocomplete': 'list', 'aria-label': 'Eklenti türü ara', placeholder: 'Eklenti türü ara…', autocomplete: 'off' });
        var liste = el('ul', { 'class': 'tur-menusu__liste', role: 'listbox', id: kimlik, 'aria-label': 'Eklenti türleri' });
        var kutu = el('div', { 'class': 'tur-menusu' }, arama, liste);
        var secenekler_ = [];   // görünen seçenekler: {eleman, tur|null}
        var aktif = 0;

        function ciz() {
            var q = E.sadelestir(arama.value.trim());
            liste.replaceChildren();
            secenekler_ = [];
            secenekler.turler.forEach(function (tur) {
                var tipAdi = E.TIP_ADLARI[tur.tip] || '';
                if (q && E.sadelestir(tur.ad).indexOf(q) < 0 && E.sadelestir(tipAdi).indexOf(q) < 0) return;
                secenekler_.push({ tur: tur, eleman: el('li', { role: 'option', id: kimlik + '-' + secenekler_.length, 'class': 'tur-menusu__oge' },
                    el('span', null, tur.ad), el('span', { 'class': 'soluk tur-menusu__tip' }, tipAdi)) });
            });
            if (!secenekler_.length) liste.appendChild(el('li', { 'class': 'tur-menusu__bos soluk', role: 'presentation' }, 'Eşleşen tür yok.'));
            secenekler_.push({ tur: null, eleman: el('li', { role: 'option', id: kimlik + '-' + secenekler_.length, 'class': 'tur-menusu__oge tur-menusu__oge--yeni' },
                E.ikon('arti', 16), el('span', null, 'Yeni eklenti türü oluştur…')) });
            secenekler_.forEach(function (s, i) {
                s.eleman.addEventListener('mousedown', function (o) { o.preventDefault(); }); // aramadan odak kaybolmasın
                s.eleman.addEventListener('click', function () { sec(i); });
                liste.appendChild(s.eleman);
            });
            aktif = Math.min(aktif, secenekler_.length - 1);
            vurgula();
        }
        function vurgula() {
            secenekler_.forEach(function (s, i) {
                s.eleman.setAttribute('aria-selected', i === aktif ? 'true' : 'false');
                s.eleman.classList.toggle('tur-menusu__oge--aktif', i === aktif);
            });
            if (secenekler_[aktif]) {
                arama.setAttribute('aria-activedescendant', secenekler_[aktif].eleman.id);
                secenekler_[aktif].eleman.scrollIntoView({ block: 'nearest' });
            }
        }
        function kapat(odakDon) {
            acikMenu = null;
            document.removeEventListener('mousedown', disTikla, true);
            window.removeEventListener('resize', kapatSessiz);
            kutu.remove();
            if (secenekler.ankraj) secenekler.ankraj.setAttribute('aria-expanded', 'false');
            if (odakDon && secenekler.odakDon) secenekler.odakDon.focus();
        }
        function kapatSessiz() { kapat(false); }
        function disTikla(o) { if (!kutu.contains(o.target)) kapat(false); }
        function sec(i) {
            var s = secenekler_[i];
            if (!s) return;
            kapat(false);
            if (s.tur) secenekler.secildi(s.tur); else secenekler.yeniTur();
        }

        arama.addEventListener('input', function () { aktif = 0; ciz(); });
        arama.addEventListener('keydown', function (o) {
            if (o.isComposing) return;
            if (o.key === 'ArrowDown') { aktif = (aktif + 1) % secenekler_.length; vurgula(); o.preventDefault(); }
            else if (o.key === 'ArrowUp') { aktif = (aktif - 1 + secenekler_.length) % secenekler_.length; vurgula(); o.preventDefault(); }
            else if (o.key === 'Enter') { o.preventDefault(); sec(aktif); }
            else if (o.key === 'Escape') { o.preventDefault(); o.stopPropagation(); kapat(true); }
            else if (o.key === 'Tab') { kapat(false); }
        });

        ciz();
        document.body.appendChild(kutu);
        acikMenu = kapat;
        // Konum: ankrajın altı; sığmazsa üstü
        var r = (secenekler.ankraj || document.body).getBoundingClientRect();
        var genislik = Math.min(320, window.innerWidth - 16);
        kutu.style.width = genislik + 'px';
        kutu.style.left = Math.max(8, Math.min(r.left, window.innerWidth - genislik - 8)) + 'px';
        var yukseklik = kutu.offsetHeight;
        kutu.style.top = (r.bottom + 4 + yukseklik > window.innerHeight && r.top - 4 - yukseklik > 0 ? r.top - 4 - yukseklik : r.bottom + 4) + 'px';
        if (secenekler.ankraj) secenekler.ankraj.setAttribute('aria-expanded', 'true');
        document.addEventListener('mousedown', disTikla, true);
        window.addEventListener('resize', kapatSessiz);
        arama.focus();
        return { kapat: kapat };
    };

    // ------------------------------------------------------------------
    // Eklenti türü oluştur / düzenle penceresi
    // ------------------------------------------------------------------

    /**
     * secenekler: { tur (düzenleme için; yoksa yeni), onKaydet(tur) }
     * Pencere kapandıktan SONRA onKaydet çağrılır. Tür düzenlenirken tip değişmez.
     */
    E.turDialogu = function (secenekler) {
        var tur = secenekler.tur || null;
        var n = ++sayac;
        var ad = el('input', { type: 'text', id: 'tf-ad-' + n, 'class': 'girdi', maxlength: 40, autocomplete: 'off', 'aria-describedby': 'tf-ad-hata-' + n });
        var adHata = el('p', { 'class': 'alan__hata', id: 'tf-ad-hata-' + n, role: 'alert', hidden: '' });
        var tip = el('select', { id: 'tf-tip-' + n, 'class': 'girdi' });
        Object.keys(E.TIP_ADLARI).forEach(function (k) { tip.appendChild(el('option', { value: k }, E.TIP_ADLARI[k])); });
        var tipYardim = el('p', { 'class': 'alan__yardim' }, 'Tür, tür oluşturulduktan sonra değiştirilemez.');

        var saatKutu = el('input', { type: 'checkbox', id: 'tf-saat-' + n });
        var bitisKutu = el('input', { type: 'checkbox', id: 'tf-bitis-' + n });
        var tarihAyar = el('div', { 'class': 'tur-form__ayar' },
            el('label', { 'class': 'onay-satir', 'for': 'tf-saat-' + n }, saatKutu, el('span', null, 'Saat girilebilsin')),
            el('label', { 'class': 'onay-satir', 'for': 'tf-bitis-' + n }, bitisKutu, el('span', null, 'Bitiş girilebilsin')));
        var secenekAlani = el('textarea', { id: 'tf-sec-' + n, 'class': 'girdi', rows: 5, 'aria-describedby': 'tf-sec-hata-' + n });
        var secenekHata = el('p', { 'class': 'alan__hata', id: 'tf-sec-hata-' + n, role: 'alert', hidden: '' });
        var secimAyar = el('div', { 'class': 'alan' },
            el('label', { 'for': 'tf-sec-' + n }, 'Seçenekler (her satıra bir tane)'), secenekAlani, secenekHata);
        var genelHata = el('p', { 'class': 'bildirim bildirim--hata', role: 'alert', hidden: '' });
        var kaydet = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, tur ? 'Kaydet' : 'Oluştur');
        var iptal = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var form = el('form', { 'class': 'tur-form', novalidate: '' },
            genelHata,
            el('div', { 'class': 'alan' }, el('label', { 'for': 'tf-ad-' + n }, 'Ad'), ad, adHata),
            el('div', { 'class': 'alan' }, el('label', { 'for': 'tf-tip-' + n }, 'Tür'), tip, tur ? tipYardim : null),
            tarihAyar, secimAyar,
            el('div', { 'class': 'tur-form__eylemler' }, iptal, kaydet));
        var baslik = el('h2', { id: 'tf-baslik-' + n }, tur ? 'Eklenti türünü düzenle' : 'Yeni eklenti türü');
        var pencere = el('dialog', { 'class': 'tur-dialog', 'aria-labelledby': 'tf-baslik-' + n }, baslik, form);

        function tipAyarlariniGoster() {
            tarihAyar.hidden = tip.value !== 'tarih';
            secimAyar.hidden = tip.value !== 'secim';
        }
        tip.addEventListener('change', tipAyarlariniGoster);
        if (tur) {
            ad.value = tur.ad;
            tip.value = tur.tip;
            tip.disabled = true;
            saatKutu.checked = !(tur.ayarlar && tur.ayarlar.saat === false);
            bitisKutu.checked = !(tur.ayarlar && tur.ayarlar.bitis === false);
            secenekAlani.value = ((tur.ayarlar && tur.ayarlar.secenekler) || []).join('\n');
        } else {
            saatKutu.checked = true;
            bitisKutu.checked = true;
        }
        tipAyarlariniGoster();

        function ayarlar() {
            if (tip.value === 'tarih') return { saat: saatKutu.checked, bitis: bitisKutu.checked };
            if (tip.value === 'secim') return { secenekler: secenekAlani.value.split('\n') };
            return null;
        }
        function hatalariTemizle() {
            [adHata, secenekHata, genelHata].forEach(function (p) { p.hidden = true; p.textContent = ''; });
            ad.removeAttribute('aria-invalid'); secenekAlani.removeAttribute('aria-invalid');
        }
        form.addEventListener('submit', function (o) {
            o.preventDefault();
            hatalariTemizle();
            kaydet.disabled = true;
            var istek = tur
                ? Ajanda.api('/api/eklenti-turleri/' + tur.id, { yontem: 'POST', govde: { ad: ad.value, ayarlar: ayarlar() } })
                : Ajanda.api('/api/eklenti-turleri', { yontem: 'POST', govde: { ad: ad.value, tip: tip.value, ayarlar: ayarlar() } });
            istek.then(function (y) {
                kaydet.disabled = false;
                if (y.tamam) {
                    pencere.close();
                    pencere.remove();
                    secenekler.onKaydet(y.veri);
                    return;
                }
                var a = y.alanlar || {};
                if (a.ad) { adHata.textContent = a.ad; adHata.hidden = false; ad.setAttribute('aria-invalid', 'true'); ad.focus(); }
                if (a.secenekler) {
                    secenekHata.textContent = a.secenekler; secenekHata.hidden = false; secenekAlani.setAttribute('aria-invalid', 'true');
                    if (!a.ad) secenekAlani.focus();
                }
                if (!a.ad && !a.secenekler) { genelHata.textContent = y.hata || 'Kaydedilemedi.'; genelHata.hidden = false; genelHata.focus(); }
            });
        });
        iptal.addEventListener('click', function () { pencere.close(); });
        pencere.addEventListener('close', function () { pencere.remove(); }); // Esc ya da Vazgeç; odak tetikleyiciye döner
        genelHata.setAttribute('tabindex', '-1');

        document.body.appendChild(pencere);
        pencere.showModal();
        ad.focus();
        return pencere;
    };
})();
