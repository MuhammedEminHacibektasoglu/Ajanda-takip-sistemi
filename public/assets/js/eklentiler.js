/*
 * Eklenti girdileri: her veri tipi için TEK girdi oluşturucu (Yeni Görev, ayrıntı paneli, asistan akışı kullanır).
 *
 *   Ajanda.eklentiler.girdi(tur, deger, olaylar)  → { eleman, oku(), yaz(deger), odakla(), mesgul(), hata() }
 *   Ajanda.eklentiler.liste(ul, secenekler)       → eklenti satırlarını yöneten nesne
 *   Ajanda.eklentiler.tekrarSecici(baslangic, dosyaVar) → yeni görev için tekrar seçimi (sıklık + son tarih)
 *   Ajanda.eklentiler.turMenusu(secenekler)       → "/" ile açılan tür seçme menüsü
 *   Ajanda.eklentiler.turDialogu(secenekler)      → yeni sayı türü oluştur / düzenle penceresi
 *
 * Değer biçimleri sunucudakiyle aynıdır (bkz. app/core/EklentiBicim.php):
 *   uzun_metin, konum → string | sayi, para → metin olarak yazılan sayı
 *   tarih (Zaman) → {tarih, saat, bitis_tarih, bitis_saat, guvence} (bitiş isteğe bağlı, guvence = "Bu bir etkinlik", yalnızca bitişle) | dosya → yükleme id'si (okurken)
 * oku(): boş girdide null döner. hata(): istemci tarafı eksik/yanlış bilgi için mesaj ya da null (sunucu yine doğrular).
 * Kullanıcı metni her zaman textContent/value ile eklenir, innerHTML kullanılmaz.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = (Ajanda.eklentiler = {});
    var sayac = 0;

    /** Türün kısa açıklaması (menüde ve Ayarlar'da gösterilir). */
    E.turAciklamasi = function (tur) {
        var ay = tur.ayarlar || {};
        if (tur.tip === 'tarih') return 'Gün, saat ve isteğe bağlı bitiş';
        if (tur.tip === 'sayi') return ay.birim ? 'Sayı (' + ay.birim + ')' : 'Sayı';
        return { uzun_metin: 'Uzun yazı', para: 'Tutar (₺)', konum: 'Yer ya da adres', dosya: 'Dosya yükle' }[tur.tip] || '';
    };
    var DOSYA_UZANTILARI = '.pdf,.txt,.md,.png,.jpg,.jpeg,.webp,.docx';
    var DOSYA_YARDIM = 'pdf, txt, md, png, jpg, jpeg, webp, docx · en çok 5 MB';
    E.ETKINLIK_YARDIM = 'Ders, toplantı, randevu gibi. Aynı saate başka görev koyarsan uyarılırsın; bitince kendiliğinden tamamlanır.';
    /**
     * Etkinliğin bitişini önerir: saatliyse bir saat sonrası (gece yarısını aşabilir), saatsizse aynı gün. Dönen işlev girdiler değişince çağrılır.
     * Yalnızca boş bitişe ya da kendi son önerisine yazar; öneri böylece değişen başlangıcı izler, kullanıcının yazdığı bitişe dokunulmaz.
     */
    E.bitisOnerici = function (isaret, bitisTarih, bitisSaat, baslangic) {
        var son = null;
        return function () {
            var b = baslangic();
            if (!isaret.checked || !b.tarih) return;
            var ayniGun = bitisTarih.value === b.tarih;
            var bos = !bitisSaat.value && (!bitisTarih.value || ayniGun);
            var bizim = son && bitisSaat.value === son.saat && (ayniGun || bitisTarih.value === son.tarih);
            if (!bos && !bizim) return;
            // Yalnızca duvar saati hesabı ("Z" ile), saat dilimi dönüşümü yok
            var d = b.saat ? new Date(Date.parse(b.tarih + 'T' + b.saat + ':00Z') + 3600000).toISOString() : null;
            son = d ? { tarih: d.slice(0, 10), saat: d.slice(11, 16) } : { tarih: b.tarih, saat: '' };
            bitisTarih.value = son.tarih; bitisSaat.value = son.saat;
        };
    };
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

    /** Tek alanlı girdiler: konum, uzun metin, sayı. */
    function tekAlan(etiket, oz, tur, olaylar) {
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

    /** Sayı ve para: Türkçe ondalık virgüllü metin girdisi; önüne/arkasına birim yazısı konabilir. */
    function sayisal(tur, o, yerTutucu, on, son) {
        var g = tekAlan('input', { type: 'text', inputmode: 'decimal', placeholder: yerTutucu, 'aria-label': tur.ad + (son ? ', birim ' + son : '') }, tur, o);
        var yaz = g.yaz;
        g.yaz = function (d) { yaz(typeof d === 'number' ? String(d).replace('.', ',') : d); };
        if (on || son) {
            var input = g.eleman;
            g.eleman = el('span', { 'class': 'birimli-girdi' },
                on ? el('span', { 'class': 'birimli-girdi__birim', 'aria-hidden': 'true' }, on) : null, input,
                son ? el('span', { 'class': 'birimli-girdi__birim', 'aria-hidden': 'true' }, son) : null);
            g.odakla = function () { input.focus(); };
        }
        return g;
    }

    var YAPICILAR = {
        konum: function (t, b, o) { return tekAlan('input', { type: 'text', maxlength: 250, placeholder: 'Yer ya da adres' }, t, o); },
        uzun_metin: function (t, b, o) { return tekAlan('textarea', { rows: 3, maxlength: 5000, placeholder: t.ad }, t, o); },
        sayi: function (t, b, o) { return sayisal(t, o, '0', null, (t.ayarlar && t.ayarlar.birim) || null); },
        para: function (t, b, o) { return sayisal(t, o, '0,00', '₺', null); },

        /**
         * Zaman: başlangıç günü + isteğe bağlı saat; "Bitiş ekle" ile bitiş günü + isteğe bağlı saat açılır, "Bitişi kaldır" kapatır.
         * "Bu bir etkinlik" (değerde guvence) bitiş ister: işaretlenince bitiş açılır (saatliyse 1 saat sonrası), bitiş kalkınca işaret de kalkar.
         * olaylar.etkinlikYok: işaret gösterilmez (takip sorusunda anlamı yok).
         * olaylar.bitisZorunlu: bitiş hep açık ve zorunlu (asistan "Bitişi de sor"), kaldırma düğmesi yok.
         */
        tarih: function (tur, baslangic, olaylar) {
            var zorunlu = olaylar.bitisZorunlu === true;
            var n = ++sayac;
            var tarih = el('input', { type: 'date', 'class': 'girdi', 'aria-label': tur.ad + ', başlangıç günü', min: '1970-01-01', max: '2100-12-31' });
            var saat = el('input', { type: 'time', 'class': 'girdi', 'aria-label': tur.ad + ', başlangıç saati (isteğe bağlı)' });
            var bitisTarih = el('input', { type: 'date', 'class': 'girdi', 'aria-label': tur.ad + ', bitiş günü', min: '1970-01-01', max: '2100-12-31' });
            var bitisSaat = el('input', { type: 'time', 'class': 'girdi', 'aria-label': tur.ad + ', bitiş saati (isteğe bağlı)' });
            var guvence = el('input', { type: 'checkbox', 'aria-describedby': 'tg-yardim-' + n });
            var ekleDugme = el('button', { type: 'button', 'class': 'dugme dugme--ikincil tarih-girdi__dugme' }, 'Bitiş ekle');
            var kaldirDugme = zorunlu ? null : el('button', { type: 'button', 'class': 'dugme dugme--ikincil tarih-girdi__dugme' }, 'Bitişi kaldır');
            var bitisBolumu = el('div', { 'class': 'tarih-girdi__bitis', hidden: '' },
                el('div', { 'class': 'tarih-girdi__satir' }, el('span', { 'class': 'tarih-girdi__etiket soluk', 'aria-hidden': 'true' }, 'Bitiş'), bitisTarih, bitisSaat, kaldirDugme));
            var etkinlikBolumu = olaylar.etkinlikYok ? null : el('div', null,
                el('label', { 'class': 'onay-satir' }, guvence, el('span', null, 'Bu bir etkinlik')),
                el('p', { 'class': 'tarih-girdi__yardim soluk', id: 'tg-yardim-' + n }, Ajanda.eklentiler.ETKINLIK_YARDIM));
            var bitisAcik = false;

            function bitisKur(ac) {
                bitisAcik = ac || zorunlu;
                bitisBolumu.hidden = !bitisAcik;
                ekleDugme.hidden = bitisAcik;
                if (!bitisAcik) { bitisTarih.value = ''; bitisSaat.value = ''; guvence.checked = false; }
            }
            bitisKur(false);
            if (zorunlu) bitisKur(true);

            ekleDugme.addEventListener('click', function () {
                bitisKur(true);
                if (tarih.value && !bitisTarih.value) bitisTarih.value = tarih.value;   // hemen geçerli bir bitişle başlar
                bitisTarih.focus();
                olaylar.degisti();
            });
            if (kaldirDugme) kaldirDugme.addEventListener('click', function () {
                bitisKur(false);
                ekleDugme.focus();
                olaylar.degisti();
            });
            // Bitiş boşsa ya da başlangıçtan öndeyse başlangıç gününe çekilir
            tarih.addEventListener('input', function () {
                if (bitisAcik && tarih.value && (!bitisTarih.value || bitisTarih.value < tarih.value)) bitisTarih.value = tarih.value;
            });
            // Etkinliğin bitişi olmalı: boşsa önerilir. Aşağıdaki "degisti" dinleyicilerinden önce bağlanır ki kayıt öneriyle gitsin
            var oner = E.bitisOnerici(guvence, bitisTarih, bitisSaat, function () { return { tarih: tarih.value, saat: saat.value }; });
            guvence.addEventListener('input', function () { if (guvence.checked && !bitisAcik) bitisKur(true); });
            [guvence, tarih, saat].forEach(function (g) { g.addEventListener('input', oner); });
            // Bitiş alanları elle boşaltılırsa etkinlik işareti de kalkar (sunucu bitişsiz etkinlik saklamaz)
            [bitisTarih, bitisSaat].forEach(function (g) {
                g.addEventListener('input', function () { if (!bitisTarih.value && !bitisSaat.value) guvence.checked = false; });
            });
            [tarih, saat, bitisTarih, bitisSaat, guvence].forEach(function (g) {
                g.addEventListener('input', olaylar.degisti);
                g.addEventListener('change', olaylar.degisti);
            });

            return {
                eleman: el('div', { 'class': 'tarih-girdi' },
                    el('div', { 'class': 'tarih-girdi__satir' }, el('span', { 'class': 'tarih-girdi__etiket soluk', 'aria-hidden': 'true' }, 'Başlangıç'), tarih, saat),
                    bitisBolumu, ekleDugme,
                    el('p', { 'class': 'tarih-girdi__yardim soluk' }, 'Saat boş kalırsa tüm gün olur.'),
                    etkinlikBolumu),
                oku: function () {
                    // Tümüyle boşsa null; yarım doldurulmuş (gün yok ama saat/bitiş var) satır atılmasın, hata() bildirsin
                    if (!tarih.value && !saat.value && !bitisTarih.value && !bitisSaat.value) return null;
                    var bitisVar = bitisAcik && !!(bitisTarih.value || bitisSaat.value);
                    return {
                        tarih: tarih.value || null, saat: saat.value || null,
                        bitis_tarih: bitisVar ? (bitisTarih.value || null) : null,
                        bitis_saat: bitisVar ? (bitisSaat.value || null) : null,
                        guvence: bitisVar && guvence.checked
                    };
                },
                yaz: function (d) {
                    tarih.value = (d && d.tarih) || '';
                    saat.value = (d && d.saat) || '';
                    bitisKur(!!(d && (d.bitis_tarih || d.bitis_saat)));
                    bitisTarih.value = (d && d.bitis_tarih) || '';
                    bitisSaat.value = (d && d.bitis_saat) || '';
                    guvence.checked = !!(d && d.guvence && bitisAcik);
                },
                /** Sunucudaki kurallarla aynı: bitiş başlangıçtan önce olamaz, saatsiz başlangıca bitiş saati girilemez. */
                hata: function () {
                    if (!tarih.value) return (saat.value || bitisTarih.value || bitisSaat.value) ? 'Başlangıç gününü girin.' : null;
                    if (bitisAcik && !bitisTarih.value && (bitisSaat.value || zorunlu)) return 'Bitiş gününü girin.';
                    if (!bitisTarih.value) return null;
                    if (bitisSaat.value && !saat.value) return 'Bitiş saati için başlangıç saatini de girin.';
                    var bas = tarih.value + ' ' + (saat.value || '00:00');
                    var bit = bitisTarih.value + ' ' + (bitisSaat.value || saat.value || '00:00');
                    if (bit < bas) return 'Bitiş, başlangıçtan önce olamaz.';
                    return guvence.checked && saat.value && bit === bas ? 'Etkinliğin bitişi başlangıcından sonra olmalı.' : null;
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
            var yardim = olaylar.dosyaYardimsiz ? null : el('span', { 'class': 'dosya-girdi__yardim soluk' }, DOSYA_YARDIM);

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
                eleman: el('div', { 'class': 'dosya-girdi' }, dugme, durum, baglanti, yardim),
                oku: function () { return yuk ? yuk.id : null; },
                yaz: function (d) { yuk = d || null; goster(); },
                odakla: function () { secici.focus(); },
                mesgul: function () { return yukleniyor; }
            };
        }
    };

    // ------------------------------------------------------------------
    // Tekrar
    // ------------------------------------------------------------------

    var TEKRAR_EN_COK = 52;   // Tekrar::EN_COK ile aynı (serideki açık görev)
    E.TEKRAR_ADI = { gun: 'her gün', hafta: 'her hafta', iki_hafta: 'iki haftada bir', ay: 'her ay' };
    E.trGun = function (g) { return g.split('-').reverse().join('.'); };

    /** Serinin k. günü; ayda o gün yoksa ayın son günü (Tekrar::gun ile aynı). */
    function tekrarGunu(baslangic, siklik, k) {
        var p = baslangic.split('-').map(Number);
        var adim = { gun: 1, hafta: 7, iki_hafta: 14 }[siklik];
        var t = adim ? new Date(Date.UTC(p[0], p[1] - 1, p[2] + k * adim))
            : new Date(Date.UTC(p[0], p[1] - 1 + k, Math.min(p[2], new Date(Date.UTC(p[0], p[1] + k, 0)).getUTCDate())));
        return t.toISOString().slice(0, 10);
    }

    /**
     * Son tarihe kadar kaç görev oluşacağını bilgi satırına yazar ve verir; geçersizse 0 (neden yazılır). Son tarih boşsa: yeni tekrarda süresizdir (1), uzatmada 0. Kesin denetim sunucudadır.
     * @param {{siklik:string, baslangic:string, son:string, acik:number, yeni:boolean}} kural yeni: seri şimdi başlıyor; son: serinin ulaştığı gün; acik: serideki açık görev
     */
    E.tekrarDenetle = function (kural, sonGirdi, bilgi, dosyaVar) {
        var bos = TEKRAR_EN_COK - kural.acik;   // eklenebilecek görev
        var hata = '', adet = 0;
        if (sonGirdi.validity.badInput) hata = 'Son tarihi tam yazın' + (kural.yeni ? ' ya da boş bırakın.' : '.');   // yarım yazılmış tarih boş sayılmasın
        else if (bos < 1) hata = 'Bu tekrarda ' + kural.acik + ' açık görev var; en çok ' + TEKRAR_EN_COK + ' olabilir.';
        else {
            var gunler = [];
            for (var k = 0; gunler.length <= bos; k++) {
                var g = tekrarGunu(kural.baslangic, kural.siklik, k);
                if (g > kural.son) gunler.push(g);
            }
            sonGirdi.min = gunler[0];
            sonGirdi.max = new Date(Date.parse(gunler[bos]) - 86400000).toISOString().slice(0, 10);   // sığmayan ilk tekrardan bir gün önce
            adet = sonGirdi.value ? gunler.filter(function (g) { return g <= sonGirdi.value; }).length : 0;
            if (sonGirdi.value && !adet) hata = 'Son tarih en erken ' + E.trGun(gunler[0]) + ' olabilir (sıradaki tekrar).';
            else if (sonGirdi.value > sonGirdi.max) hata = 'En çok ' + TEKRAR_EN_COK + ' açık görev olabilir. Son tarih en geç ' + E.trGun(sonGirdi.max) + ' olabilir.';
        }
        bilgi.classList.toggle('tekrar-hata', !!hata);
        bilgi.textContent = hata || (adet ? adet + ' görev daha oluşur, bu görevin kopyası olarak.' + (dosyaVar ? ' Dosyalar kopyalanmaz.' : '')
            : kural.yeni ? 'Son tarih yoksa tekrar süresizdir: görevi tamamlayınca sıradaki oluşur.' + (dosyaVar ? ' Dosyalar kopyalanmaz.' : '')
            : 'Bu tarihe kadar her tekrar için ayrı bir görev oluşur.')
            + (kural.siklik === 'ay' && +kural.baslangic.slice(8) > 28 ? ' Kısa aylarda ayın son gününe gelir.' : '');
        return hata ? 0 : adet || (kural.yeni ? 1 : 0);
    };

    /** Süresiz tekrarda tamamlanan / çöpe atılan görevin yanıtından bildirim eki: " Sıradaki: 12.01.2027." ya da neden oluşmadığı; yoksa boş. */
    E.siradakiMetni = function (not) {
        if (not.olusmadi) return ' Sıradaki tekrar oluşmadı: ' + not.olusmadi;
        if (!not.olusan) return '';
        return ' Sıradaki: ' + E.trGun(not.olusan.eklentiler.filter(function (e) { return e.ana_tarih; })[0].deger.tarih) + '.';
    };

    /**
     * Yeni görevin tekrar seçimi. baslangic(): görevin günü ('Y-m-d') ya da boş; dosyaVar(): görevde dosya var mı. Gün değişince guncelle() çağrılır.
     * oku(): {siklik, son_tarih (null: süresiz)} ya da null; hata(): eksik/yanlışsa mesajı yazar ve verir, yoksa null.
     */
    E.tekrarSecici = function (baslangic, dosyaVar) {
        var n = ++sayac;
        var siklik = el('select', { 'class': 'girdi', id: 'tekrar-siklik-' + n }, el('option', { value: '' }, 'Tekrarlanmaz'));
        Object.keys(E.TEKRAR_ADI).forEach(function (k) {
            var ad = E.TEKRAR_ADI[k];
            siklik.appendChild(el('option', { value: k }, ad.charAt(0).toLocaleUpperCase('tr') + ad.slice(1)));
        });
        var son = el('input', { type: 'date', 'class': 'girdi', id: 'tekrar-son-' + n, 'aria-describedby': 'tekrar-bilgi-' + n });
        var bilgi = el('p', { 'class': 'tekrar-girdi__bilgi soluk', id: 'tekrar-bilgi-' + n, role: 'status', hidden: '' });
        var sonAlani = el('div', { 'class': 'tekrar-girdi__alan', hidden: '' }, el('label', { 'for': son.id }, 'Son tarih (isteğe bağlı)'), son);
        var secici = {
            eleman: el('div', { 'class': 'tekrar-girdi' }, el('div', { 'class': 'tekrar-girdi__alan' }, el('label', { 'for': siklik.id }, 'Tekrar'), siklik), sonAlani, bilgi),
            oku: function () { return siklik.value ? { siklik: siklik.value, son_tarih: son.value || null } : null; },
            guncelle: function () {
                sonAlani.hidden = bilgi.hidden = !siklik.value;
                son.removeAttribute('aria-invalid');
                if (!siklik.value) return 0;
                var b = baslangic();
                if (b) return E.tekrarDenetle({ siklik: siklik.value, baslangic: b, son: b, acik: 1, yeni: true }, son, bilgi, !!dosyaVar && dosyaVar());
                bilgi.classList.remove('tekrar-hata');
                bilgi.textContent = 'Önce görevin gününü seçin.';
                return 0;
            },
            hataGoster: function (m) {
                bilgi.hidden = false;
                bilgi.classList.add('tekrar-hata');
                bilgi.textContent = m;
                son.setAttribute('aria-invalid', 'true');
            },
            hata: function () {
                if (!siklik.value || secici.guncelle()) return null;
                secici.hataGoster(bilgi.textContent);
                return bilgi.textContent;
            },
            odakla: function () { (sonAlani.hidden ? siklik : son).focus(); }
        };
        siklik.addEventListener('change', secici.guncelle);
        son.addEventListener('input', secici.guncelle);
        return secici;
    };

    function boyutMetni(bayt) {
        return bayt >= 1048576 ? (bayt / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(bayt / 1024)) + ' KB';
    }

    /**
     * @param {{ad:string, tip:string, ayarlar:object}} tur
     * @param {*} deger başlangıç değeri (API biçiminde) ya da null
     * @param {{degisti:function, hata:function, bitisZorunlu:boolean, etkinlikYok:boolean, dosyaYardimsiz:boolean}} olaylar (bitisZorunlu ve etkinlikYok yalnızca Zaman girdisinde)
     */
    E.girdi = function (tur, deger, olaylar) {
        olaylar = olaylar || {};
        var kendi = { degisti: olaylar.degisti || bos(), hata: olaylar.hata, bitisZorunlu: olaylar.bitisZorunlu === true, etkinlikYok: olaylar.etkinlikYok === true,
            dosyaYardimsiz: olaylar.dosyaYardimsiz === true };
        var g = YAPICILAR[tur.tip](tur, deger, kendi);
        if (!g.hata) g.hata = function () { return null; };
        if (deger != null) g.yaz(deger);
        return g;
    };

    // ------------------------------------------------------------------
    // Eklenti satırları
    // ------------------------------------------------------------------

    var ZAMAN_ENGELI = 'Görevde zaten bir Zaman eklentisi var';

    /**
     * ul içindeki eklenti satırlarını yönetir.
     * secenekler: { degisti(satir), kaldirIstegi(satir), sira?(tur) → sayı (küçük olan üstte), etiketGizli?(tur) → görünen ad gizlensin,
     *               dosyaYardimsiz?, kaldirYazisi? (kaldır düğmesi simge yerine yazılı) }
     * Görevde en çok bir tarih-tipli eklenti olur (Zaman): engel(tur) menüde devre dışı nedenini verir.
     */
    E.liste = function (ul, secenekler) {
        var satirlar = [];

        var yonetici = {
            satirlar: function () { return satirlar.slice(); },

            /** Türün eklenemeyeceği neden metni; eklenebiliyorsa null. */
            engel: function (tur) {
                return tur.tip === 'tarih' && satirlar.some(function (s) { return s.tur.tip === 'tarih'; }) ? ZAMAN_ENGELI : null;
            },

            /** Yeni satır ekler. kimlik: sunucudaki eklenti id'si (kaydedilmişse). */
            ekle: function (tur, deger, kimlik) {
                var hataId = 'es-hata-' + (++sayac);
                var hataP = el('p', { 'class': 'eklenti-satir__hata', id: hataId, role: 'alert', hidden: '' });
                var satir = { tur: tur, id: kimlik || null, sonDeger: deger == null ? null : deger };
                satir.girdi = E.girdi(tur, deger, {
                    degisti: function () { satir.hataTemizle(); if (secenekler.degisti) secenekler.degisti(satir); },
                    hata: function (m) { satir.hataGoster(m); },
                    dosyaYardimsiz: secenekler.dosyaYardimsiz
                });
                var kaldir = secenekler.kaldirYazisi
                    ? el('button', { type: 'button', 'class': 'dugme dugme--tehlike eklenti-satir__kaldir' }, secenekler.kaldirYazisi)
                    : el('button', { type: 'button', 'class': 'ikon-dugme eklenti-satir__kaldir', 'aria-label': tur.ad + ' eklentisini kaldır' }, E.ikon('kapat', 18));
                kaldir.addEventListener('click', function () { secenekler.kaldirIstegi(satir); });
                satir.eleman = el('li', { 'class': 'eklenti-satir' },
                    el('div', { 'class': 'eklenti-satir__ust' },
                        el('span', { 'class': secenekler.etiketGizli && secenekler.etiketGizli(tur) ? 'gorsel-gizli' : 'eklenti-satir__ad' }, tur.ad),
                        el('div', { 'class': 'eklenti-satir__girdi' }, satir.girdi.eleman),
                        kaldir),
                    hataP);
                satir.oku = function () { return satir.girdi.oku(); };
                satir.mesgul = function () { return satir.girdi.mesgul(); };
                satir.istemciHatasi = function () { return satir.girdi.hata(); };
                function alanlar() { return satir.girdi.eleman.querySelectorAll('input:not([type="file"]), textarea, select'); }
                satir.hataGoster = function (m) {
                    hataP.textContent = m; hataP.hidden = false;
                    Array.prototype.forEach.call(alanlar(), function (a) {
                        a.setAttribute('aria-invalid', 'true');
                        var d = (a.getAttribute('aria-describedby') || '').split(' ').filter(Boolean);
                        if (d.indexOf(hataId) < 0) a.setAttribute('aria-describedby', d.concat(hataId).join(' '));
                    });
                };
                satir.hataTemizle = function () {
                    hataP.hidden = true; hataP.textContent = '';
                    Array.prototype.forEach.call(alanlar(), function (a) {
                        a.removeAttribute('aria-invalid');
                        var d = (a.getAttribute('aria-describedby') || '').split(' ').filter(function (x) { return x && x !== hataId; });
                        if (d.length) a.setAttribute('aria-describedby', d.join(' ')); else a.removeAttribute('aria-describedby');
                    });
                };
                satir.hatali = function () { return !hataP.hidden; };
                satir.odakla = function () { satir.girdi.odakla(); };
                satir.kaldirDugmesi = kaldir;
                var sonraki = null;
                if (secenekler.sira) sonraki = satirlar.filter(function (s) { return secenekler.sira(s.tur) > secenekler.sira(tur); })
                    .sort(function (a, b) { return secenekler.sira(a.tur) - secenekler.sira(b.tur); })[0];
                ul.insertBefore(satir.eleman, sonraki ? sonraki.eleman : null);
                satirlar.push(satir);
                return satir;
            },

            sil: function (satir) {
                var i = satirlar.indexOf(satir);
                if (i < 0) return;
                satirlar.splice(i, 1);
                satir.eleman.remove();
            },

            /** Sunucu yanıtındaki görev nesnesine göre kayıtlı değerleri eşler. */
            sunucuyaEsle: function (not) {
                not.eklentiler.forEach(function (e) {
                    satirlar.forEach(function (s) { if (s.id === e.id) s.sonDeger = e.deger; });
                });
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
     * secenekler: { turler, ankraj (konum için eleman), odakDon (kapanınca odak), secildi(tur), yeniTur(), engel(tur) → neden metni ya da null }
     * Klavye: yukarı/aşağı gezer, Enter seçer, Esc kapatır; yazınca süzülür.
     */
    E.turMenusu = function (secenekler) {
        if (acikMenu) acikMenu(false);
        var kimlik = 'tur-menusu-' + (++sayac);
        var arama = el('input', { type: 'text', 'class': 'girdi tur-menusu__arama', role: 'combobox', 'aria-expanded': 'true',
            'aria-controls': kimlik, 'aria-autocomplete': 'list', 'aria-label': 'Eklenti türü ara', placeholder: 'Eklenti türü ara…', autocomplete: 'off' });
        var liste = el('ul', { 'class': 'tur-menusu__liste', role: 'listbox', id: kimlik, 'aria-label': 'Eklenti türleri' });
        var durum = el('p', { 'class': 'tur-menusu__durum soluk', role: 'status' });
        var kutu = el('div', { 'class': 'tur-menusu' }, arama, liste, durum);
        var secenekler_ = [];   // görünen seçenekler: {eleman, tur|null}
        var aktif = 0;

        function ciz() {
            var q = E.sadelestir(arama.value.trim());
            liste.replaceChildren();
            secenekler_ = [];
            secenekler.turler.forEach(function (tur) {
                var tipAdi = E.turAciklamasi(tur);
                if (q && E.sadelestir(tur.ad).indexOf(q) < 0 && E.sadelestir(tipAdi).indexOf(q) < 0) return;
                var neden = secenekler.engel ? secenekler.engel(tur) : null;
                var kimlikOge = kimlik + '-' + secenekler_.length;
                var oge = el('li', { role: 'option', id: kimlikOge, 'class': 'tur-menusu__oge' + (neden ? ' tur-menusu__oge--devre' : '') },
                    el('span', null, tur.ad), el('span', { 'class': 'soluk tur-menusu__tip' }, tipAdi));
                if (neden) {
                    oge.setAttribute('aria-disabled', 'true');
                    oge.appendChild(el('span', { 'class': 'tur-menusu__neden soluk' }, neden));
                }
                secenekler_.push({ tur: tur, eleman: oge, devre: !!neden, neden: neden ? tur.ad + ': ' + neden + '.' : '' });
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
            while (aktif < secenekler_.length - 1 && secenekler_[aktif].devre) aktif++;   // açılışta devre dışı seçenekte durma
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
        function disTikla(o) { var d = document.querySelector('dialog[open]'); if (d && !d.contains(kutu)) return; if (!kutu.contains(o.target)) kapat(false); }
        function sec(i) {
            var s = secenekler_[i];
            if (!s) return;
            if (s.devre) { durum.textContent = ''; window.setTimeout(function () { durum.textContent = s.neden; }, 30); return; }   // devre dışı seçenek menüyü kapatmaz, nedeni söylenir
            durum.textContent = '';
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
    // Sayı türü oluştur / düzenle penceresi
    // ------------------------------------------------------------------

    /**
     * secenekler: { tur (düzenleme için; yoksa yeni), onKaydet(tur) }
     * Kullanıcı yalnızca sayı türü oluşturur: Ad + isteğe bağlı Birim. Pencere kapandıktan SONRA onKaydet çağrılır.
     */
    E.turDialogu = function (secenekler) {
        var tur = secenekler.tur || null;
        var n = ++sayac;
        var ad = el('input', { type: 'text', id: 'tf-ad-' + n, 'class': 'girdi', maxlength: 40, autocomplete: 'off', 'aria-describedby': 'tf-ad-hata-' + n });
        var adHata = el('p', { 'class': 'alan__hata', id: 'tf-ad-hata-' + n, role: 'alert', hidden: '' });
        var birim = el('input', { type: 'text', id: 'tf-birim-' + n, 'class': 'girdi', maxlength: 12, autocomplete: 'off', 'aria-describedby': 'tf-birim-yardim-' + n + ' tf-birim-hata-' + n });
        var birimYardim = el('p', { 'class': 'alan__yardim', id: 'tf-birim-yardim-' + n }, 'Örn. km, kg, sayfa. Değerin yanında gösterilir.');
        var birimHata = el('p', { 'class': 'alan__hata', id: 'tf-birim-hata-' + n, role: 'alert', hidden: '' });
        var genelHata = el('p', { 'class': 'bildirim bildirim--hata', role: 'alert', hidden: '' });
        var kaydet = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, tur ? 'Kaydet' : 'Oluştur');
        var iptal = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var form = el('form', { 'class': 'tur-form', novalidate: '' },
            genelHata,
            el('div', { 'class': 'alan' }, el('label', { 'for': 'tf-ad-' + n }, 'Ad'), ad, adHata),
            el('div', { 'class': 'alan' }, el('label', { 'for': 'tf-birim-' + n }, 'Birim (isteğe bağlı)'), birim, birimYardim, birimHata),
            el('div', { 'class': 'tur-form__eylemler' }, iptal, kaydet));
        var baslik = el('h2', { id: 'tf-baslik-' + n }, tur ? 'Sayı türünü düzenle' : 'Yeni sayı türü');
        var pencere = el('dialog', { 'class': 'tur-dialog', 'aria-labelledby': 'tf-baslik-' + n }, baslik, form);

        if (tur) {
            ad.value = tur.ad;
            birim.value = (tur.ayarlar && tur.ayarlar.birim) || '';
        }

        function hatalariTemizle() {
            [adHata, birimHata, genelHata].forEach(function (p) { p.hidden = true; p.textContent = ''; });
            ad.removeAttribute('aria-invalid'); birim.removeAttribute('aria-invalid');
        }
        form.addEventListener('submit', function (o) {
            o.preventDefault();
            hatalariTemizle();
            kaydet.disabled = true;
            var ayarlar = { birim: birim.value };
            var istek = tur
                ? Ajanda.api('/api/eklenti-turleri/' + tur.id, { yontem: 'POST', govde: { ad: ad.value, ayarlar: ayarlar } })
                : Ajanda.api('/api/eklenti-turleri', { yontem: 'POST', govde: { ad: ad.value, tip: 'sayi', ayarlar: ayarlar } });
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
                if (a.birim) {
                    birimHata.textContent = a.birim; birimHata.hidden = false; birim.setAttribute('aria-invalid', 'true');
                    if (!a.ad) birim.focus();
                }
                if (!a.ad && !a.birim) { genelHata.textContent = y.hata || 'Kaydedilemedi.'; genelHata.hidden = false; genelHata.focus(); }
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

/*
 * Etiket alanı (görev paneli ve Yeni Görev): etiket çipleri (× ile kaldır) + öneri listeli girdi (Enter ya da "+" ekler).
 *   var alan = Ajanda.etiketAlani(kap, { ekle(ad), kaldir(etiket) });  alan.ciz(etiketler);  alan.hata(mesaj);
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;

    /** Ortak veride (alt sütun, öneriler) etiketi bulur; yoksa ekler. */
    Ajanda.etiketKaydi = function (etiket) {
        var veri = Ajanda.uygulamaVerisi();
        veri.etiketler = veri.etiketler || [];
        var kayit = veri.etiketler.filter(function (e) { return e.id === etiket.id; })[0];
        if (!kayit) {
            kayit = { id: etiket.id, ad: etiket.ad, sayi: 0 };
            veri.etiketler.push(kayit);
            veri.etiketler.sort(function (a, b) { return a.ad.localeCompare(b.ad, 'tr'); });
        }
        return kayit;
    };

    Ajanda.etiketAlani = function (kap, secenekler) {
        var kimlik = kap.id;
        var ul = el('ul', { 'class': 'etiket-liste', 'aria-label': 'Etiketler' });
        var girdi = el('input', { type: 'text', 'class': 'girdi etiket-form__girdi', id: kimlik + '-girdi', list: kimlik + '-oneri', maxlength: 50,
            autocomplete: 'off', placeholder: 'Etiket ekle', 'aria-label': 'Etiket ekle', 'aria-describedby': kimlik + '-hata', enterkeyhint: 'done' });
        var oneri = el('datalist', { id: kimlik + '-oneri' });
        var form = el('form', { 'class': 'etiket-form', novalidate: '' }, girdi,
            el('button', { type: 'submit', 'class': 'ikon-dugme', 'aria-label': 'Etiketi ekle', title: 'Etiketi ekle' }, Ajanda.ikon('arti', 18)), oneri);
        var hataP = el('p', { 'class': 'alan__hata etiket-alan__hata', id: kimlik + '-hata', role: 'alert', hidden: '' });
        kap.replaceChildren(ul, form, hataP);

        function hata(m) {
            hataP.textContent = m || '';
            hataP.hidden = !m;
            if (m) girdi.setAttribute('aria-invalid', 'true'); else girdi.removeAttribute('aria-invalid');
        }
        function gonder() {
            var ad = girdi.value.trim();
            if (!ad) return;
            hata('');
            girdi.value = '';
            secenekler.ekle(ad);
        }
        form.addEventListener('submit', function (o) { o.preventDefault(); gonder(); });
        girdi.addEventListener('input', function () { hata(''); });
        // Esc önce yazılanı siler (panel kapanmaz); girdi boşken olağan davranışa bırakılır
        girdi.addEventListener('keydown', function (o) {
            if (o.key === 'Escape' && girdi.value) { o.preventDefault(); girdi.value = ''; hata(''); }
        });

        return {
            girdi: girdi,
            hata: hata,
            gonder: gonder,
            ciz: function (etiketler) {
                var odakta = ul.contains(document.activeElement);
                ul.replaceChildren.apply(ul, etiketler.map(function (e) {
                    var sil = el('button', { type: 'button', 'class': 'etiket__sil', 'aria-label': '“' + e.ad + '” etiketini kaldır', title: 'Etiketi kaldır' }, Ajanda.ikon('kapat', 16));
                    sil.addEventListener('click', function () { secenekler.kaldir(e); });
                    return el('li', { 'class': 'etiket' }, el('span', { 'class': 'etiket__ad' }, e.ad), sil);
                }));
                ul.hidden = !etiketler.length;
                var secili = etiketler.map(function (e) { return e.ad; });
                oneri.replaceChildren.apply(oneri, (Ajanda.uygulamaVerisi().etiketler || [])
                    .filter(function (e) { return secili.indexOf(e.ad) < 0; })
                    .map(function (e) { return el('option', { value: e.ad }); }));
                if (odakta) girdi.focus(); // kaldırılan çipin düğmesi gitti
            }
        };
    };
})();
