/*
 * Not ayrıntı paneli (sağdan açılan). Aşama 4'te Notlar sayfası ve Takvim de kullanacak.
 *
 *   var panel = Ajanda.notPaneli.kur({ turler, listeler, onDegisti(not), onKapandi(neden, not) });
 *   panel.ac(notId, tetikleyici);   panel.kapat();   panel.acikMi();   panel.guncelle(not) (panel dışında değişen açık notu yansıtır)
 *
 * Üst bar: Tamamlandı · Zaman (açılır kutuda Zaman girdisi) · Hatırlatıcı (açılır) · Önem (menü). Zaman eklentiler listesinde yer almaz.
 * Açılır kutudaki geçersiz Zaman girdisi dışarı tıklamayla kaybolmaz (kutu açık kalır); Esc son kayıtlı değere döner.
 * Değişiklikler anında kaydedilir: metin girdileri 500 ms bekletilir (debounce), seçiciler hemen gider.
 * Kaydedilemezse alan eski değerine döner ve bildirim verilir. neden: 'kapat' | 'cope'.
 * Her eklenti satırı için aynı anda en çok BİR istek uçar; uçuştayken gelen düzenleme "beklemede" işaretlenir ve
 * yanıt gelince satırın SON değeriyle yeniden kaydedilir (yanıtlar sıralı kalır, geri alma değeri bayatlamaz).
 * Başka nota geçmeden önce ve sayfadan ayrılırken (pagehide, keepalive) bekleyen kayıtlar gönderilir.
 * Sabit kip: kur({sabit:true}) ve ≥1280px (görev sayfalarında ≥1100px) ise açık panel sağda yer kaplar, içerik daralır (rol "complementary", odağı hapsetmez);
 * görev seçili değilken panel gizlidir; ✕/Esc kapatır (kapatınca ?not= her kipte adresten silinir). Ekran daralırsa açılır panele döner.
 * 1000px altında panel üstte açılan sayfadır: arka plan inert olur; Esc ya da ✕ kapatır, odak tetikleyiciye döner.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = Ajanda.eklentiler;
    var BEKLEME = 500;

    Ajanda.notPaneli = {
        kur: function (secenekler) {
            var panel = document.getElementById('not-paneli');
            var ortu = document.getElementById('np-ortu');
            var yukleniyor = document.getElementById('np-yukleniyor');
            var hataP = document.getElementById('np-hata');
            var icerik = document.getElementById('np-icerik');
            var baslik = document.getElementById('np-baslik');
            var baslikHata = document.getElementById('np-baslik-hata');
            var tamamlandi = document.getElementById('np-tamamlandi');
            var onemli = document.getElementById('np-onemli');
            var listeSec = document.getElementById('np-liste');
            var bolumSec = document.getElementById('np-bolum');
            var olusturma = document.getElementById('np-olusturma');
            var ekleDugme = document.getElementById('np-eklenti-ekle');
            var copeDugme = document.getElementById('np-cope-at');
            var sablonDugme = document.getElementById('np-sablon-yap');   // asistan şablon düzenleyicisini bu notun taslağıyla açar
            var bildirim = document.getElementById('np-bildirim');
            var hatKutular = Array.prototype.slice.call(document.querySelectorAll('#np-hatirlatici input'));
            var hatYardim = document.getElementById('np-hatirlatici-yardim');
            var HAT_EN_COK = 3;
            var zamanDugme = document.getElementById('np-zaman');
            var zamanKutu = document.getElementById('np-zaman-kutu');
            var hatDugme = document.getElementById('np-hat-dugme');
            var hatKutu = document.getElementById('np-hat-kutu');
            var hatSayi = document.getElementById('np-hat-sayi');
            var tekrarKutu = document.getElementById('np-tekrar');
            var tekrarDurum = document.getElementById('np-tekrar-durum');
            var tekrarUzat = document.getElementById('np-tekrar-uzat');
            var tekrarBitir = document.getElementById('np-tekrar-bitir');
            var tekrarSecim = document.getElementById('np-tekrar-secim');
            var tekrarSiklik = document.getElementById('np-tekrar-siklik');
            var tekrarAlan = document.getElementById('np-tekrar-alan');
            var tekrarSon = document.getElementById('np-tekrar-son');
            var tekrarBilgi = document.getElementById('np-tekrar-bilgi');
            var tekrarDugme = document.getElementById('np-tekrar-olustur');
            var TEKRAR_ADI = Ajanda.eklentiler.TEKRAR_ADI;
            // Eklentilerin sabit sırası: Açıklama, Adres, Dosya, Para, sonra kullanıcının (sayı) türleri
            var TIP_SIRASI = { uzun_metin: 0, konum: 1, dosya: 2, para: 3 };
            var turler = secenekler.turler;
            var listeler = secenekler.listeler;

            // Panel <body>'nin sonuna taşınır: yerleşimin (menü + içerik) dışında kalsın ki arka plan inert yapılabilsin
            document.body.appendChild(panel);
            document.body.appendChild(ortu);

            var not = null;          // sunucudaki son hâl
            var acik = false;
            var tetikleyici = null;
            var zamanlayicilar = {}; // anahtar -> {sayac, is}
            var bekleyen = [];       // uçuştaki istekler
            var bekleyenKayit = 0; // kuyruktaki çekirdek kayıt sayısı
            var cekirdekSirasi = Promise.resolve(); // çekirdek alan kayıtları sırayla gider
            var ayriliyor = false;   // sayfa kapanırken istekler keepalive ile gönderilir
            var acSayaci = 0;        // art arda ac() çağrılarında yalnızca sonuncusu geçerli
            var satirSayaci = 0;
            var kucuk = window.matchMedia('(max-width: 999px)');
            var genis = secenekler.sabit ? window.matchMedia(document.querySelector('.gorev-duzen') ? '(min-width: 1100px)' : '(min-width: 1280px)') : null;
            function sabitMi() { return !!genis && genis.matches; }

            // ---------- Açık görevin sayfadaki işareti ----------
            // Görünümler kendini yeniden çizdiği için işaret burada, panel açıkken izlenerek konur (aria-current; görünüşü CSS'te)
            var icerikAlani = document.getElementById('icerik');
            var acikId = null;
            var OGELER = ':is(.ls__baslik, .gk-kart__baslik, .zc__cubuk, .tk-not)';
            function acikIsaretle() {
                icerikAlani.querySelectorAll(':is(' + OGELER + ', .ara-sonuc__baglanti)[aria-current]').forEach(function (e) { e.removeAttribute('aria-current'); });
                if (acikId === null) return;
                icerikAlani.querySelectorAll(OGELER + '[data-odak^="not-' + acikId + '-"], .ara-sonuc__baglanti[data-not-id="' + acikId + '"]').forEach(function (e) { e.setAttribute('aria-current', 'true'); });
            }
            var cizimIzleyici = new MutationObserver(acikIsaretle);
            function acikGorev(id) {
                acikId = id;
                cizimIzleyici.disconnect();
                if (id !== null) cizimIzleyici.observe(icerikAlani, { childList: true, subtree: true });
                acikIsaretle();
            }

            function satirDegisti(satir) {
                satir.anahtar = satir.anahtar || 'e' + (++satirSayaci);
                planla(satir.anahtar, BEKLEME, function () { eklentiKaydet(satir); });
            }
            var eklentiler = E.liste(document.getElementById('np-eklentiler'), {
                degisti: satirDegisti,
                kaldirIstegi: eklentiSil,
                sira: function (tur) {
                    return tur.tip in TIP_SIRASI ? TIP_SIRASI[tur.tip] : 4 + turler.map(function (t) { return t.id; }).indexOf(tur.id);
                },
                etiketGizli: function (tur) { return tur.tip !== 'sayi'; },   // hazır türlerin görünen adı yok
                dosyaYardimsiz: true   // tür/boyut bilgisi Yardım sayfasında
            });
            // Üst bardaki Zaman: tek satırlı ayrı bir liste; kayıt yolu öteki eklentilerle aynı
            var zamanListe = E.liste(document.getElementById('np-zaman-satir'), {
                degisti: satirDegisti,
                kaldirIstegi: eklentiSil,
                etiketGizli: function () { return true; },
                kaldirYazisi: 'Tarihi kaldır'
            });
            function tumSatirlar() { return zamanListe.satirlar().concat(eklentiler.satirlar()); }
            function zamanEklentisi() { return not.eklentiler.filter(function (e) { return e.tip === 'tarih'; })[0]; }
            function sunucuyaEsle() { eklentiler.sunucuyaEsle(not); zamanListe.sunucuyaEsle(not); }

            // ---------- Yardımcılar ----------
            function bildir(mesaj, hata) {
                bildirim.textContent = mesaj;
                bildirim.classList.toggle('np__bildirim--hata', !!hata);
            }

            function planla(anahtar, ms, is) {
                clearTimeout(zamanlayicilar[anahtar] && zamanlayicilar[anahtar].sayac);
                zamanlayicilar[anahtar] = { is: is, sayac: setTimeout(function () { delete zamanlayicilar[anahtar]; is(); }, ms) };
            }

            /** Bekleyen zamanlayıcıları hemen çalıştırır; hepsi (zincirleme yeniden kayıtlar dahil) bitince çözülür. */
            function hepsiniKaydet() {
                if (not) etiketAlani.gonder(); // Enter'a basılmadan bırakılan etiket yazısı da kaydedilir
                Object.keys(zamanlayicilar).forEach(function (k) {
                    var z = zamanlayicilar[k];
                    clearTimeout(z.sayac);
                    delete zamanlayicilar[k];
                    z.is();
                });
                // Açık kutudaki geçersiz Zaman girdisi "kaydedilemeyen değişiklik" sayılır (kapatma ve görev değiştirme durur)
                var sonuclar = !zamanKutu.hidden && zamanGecersiz() ? [{ tamam: false }] : [];
                function bosalt() {
                    if (!bekleyen.length) return Promise.resolve(sonuclar);
                    return Promise.all(bekleyen.slice()).then(function (s) {
                        sonuclar = sonuclar.concat(s);
                        return bosalt();
                    });
                }
                return bosalt();
            }

            /** Dosya yüklemesi sürüyor mu? (Yükleme bitmeden kapatmak ya da başka nota geçmek dosyayı kaybettirir.) */
            function yuklemeSuruyor() {
                return tumSatirlar().some(function (s) { return s.mesgul(); });
            }

            /** Bekleyen işlere bir söz ekler; bitince listeden düşer (hepsiniKaydet bunları bekler). */
            function izle(p) {
                bekleyen.push(p);
                var cikar = function () { var i = bekleyen.indexOf(p); if (i >= 0) bekleyen.splice(i, 1); };
                p.then(cikar, cikar);
                return p;
            }

            /** $canli: sayfa ayrılırken iptal edilmemesi gereken istek (taslak eklentinin oluşturulması; bkz. eklentiDene). */
            function istek(adres, govde, canli) {
                govde = govde || {};
                if (ayriliyor) govde.onayla = true;   // kapanan sayfada çakışma sorulamaz: değişiklik kaybolacağına kaydedilir
                return izle(Ajanda.api(adres, { yontem: 'POST', govde: govde, keepalive: ayriliyor || !!canli }));
            }

            /** Yanıttaki not, açık not değilse (geç gelen yanıt) panele dokunmaz; yalnızca dışarıya haber verilir. */
            function guncelle(yeniNot) {
                if (not && yeniNot.id === not.id) { not = yeniNot; hatirlaticiGoster(); }
                if (secenekler.onDegisti) secenekler.onDegisti(yeniNot);
            }
            function aciktaMi(notId) { return acik && not && not.id === notId; }

            /**
             * Panelin dışında (satırdaki kutu, taşıma, sürükle-bırak) değişen açık notun alanlarını yeniden doldurur.
             * Kullanıcının panelde yazdığı, henüz kaydedilmemiş alanlara dokunulmaz. onDegisti çağrılmaz.
             */
            function disaridanGuncelle(yeniNot) {
                if (!acik || !not || !yeniNot || yeniNot.id !== not.id) return;
                var eski = not;
                not = yeniNot;
                if (!('seri' in not)) not.seri = eski.seri;   // liste yanıtlarında tekrar bilgisi yok
                var baslikYaziliyor = !!zamanlayicilar.baslik || document.activeElement === baslik;
                if (!baslikYaziliyor) { baslik.value = not.baslik; baslikHataGoster(''); }
                tamamlandi.checked = not.tamamlandi;
                Ajanda.onemDugmesiniCiz(onemli, not.onem);
                hatirlaticiGoster();
                etiketleriGoster();
                if (eski.liste_id !== not.liste_id || eski.bolum_id !== not.bolum_id || String(not.bolum_id) !== bolumSec.value) secicileriDoldur();
                var bekleyenVar = Object.keys(zamanlayicilar).some(function (k) { return k !== 'baslik'; })
                    || eklentiler.satirlar().some(function (r) { return r.ucusta || r.beklemede || r.id === null || r.mesgul(); });
                if (!bekleyenVar && JSON.stringify(eski.eklentiler) !== JSON.stringify(not.eklentiler)) {
                    // Eklenti değerleri dışarıda değişti (ör. takvimde sürükleme) ve panelde bekleyen düzenleme yok: satırlar yeniden kurulur
                    eklentileriDoldur();
                    if (zamanKutu.hidden) zamanKur();
                }
                sunucuyaEsle();
            }

            // ---------- Doldurma ----------
            function secicileriDoldur() {
                listeSec.replaceChildren();
                listeler.forEach(function (l) { listeSec.appendChild(el('option', { value: l.id }, l.ad)); });
                listeSec.value = String(not.liste_id);
                bolumleriDoldur();
            }
            function bolumleriDoldur() {
                var liste = listeler.filter(function (l) { return l.id === Number(listeSec.value); })[0];
                bolumSec.replaceChildren();
                (liste ? liste.bolumler : []).forEach(function (b) { bolumSec.appendChild(el('option', { value: b.id }, b.ad)); });
                bolumSec.value = String(not.bolum_id);
            }
            // ---------- Etiketler ----------
            var etiketAlani = Ajanda.etiketAlani(document.getElementById('np-etiketler'), {
                ekle: function (ad) { etiketIstegi('', { ad: ad }, '“' + ad + '” etiketi eklendi.'); },
                kaldir: function (e) { etiketIstegi('/' + e.id + '/sil', {}, '“' + e.ad + '” etiketi kaldırıldı.'); }
            });
            function etiketleriGoster() { etiketAlani.ciz(not.etiketler); }
            function etiketIstegi(ek, govde, mesaj) {
                var notId = not.id;
                var p = cekirdekSirasi.then(function () { return istek('/api/notlar/' + notId + '/etiketler' + ek, govde); });
                cekirdekSirasi = p.then(function () {}, function () {});
                izle(p.then(function (y) {
                    if (y.tamam) {
                        guncelle(y.veri);
                        y.veri.etiketler.forEach(Ajanda.etiketKaydi);
                        if (Ajanda.menu) Ajanda.menu.etiketleriCiz(); // tamamlanmış görevde sayı değişmez; yeni etiket yine görünmeli
                        if (aciktaMi(notId)) { etiketleriGoster(); bildir(mesaj); }
                    } else if (aciktaMi(notId)) {
                        etiketAlani.hata((y.alanlar && y.alanlar.ad) || y.hata);
                        if (govde.ad) etiketAlani.girdi.value = govde.ad;
                    }
                    return y; // hepsiniKaydet: eklenemeyen etiket "kaydedilemeyen değişiklik"tir
                }));
            }

            function turDe(e) { return { id: e.tur_id, ad: e.tur_ad, tip: e.tip, ayarlar: e.ayarlar }; }
            function eklentileriDoldur() {
                eklentiler.temizle();
                not.eklentiler.forEach(function (e) { if (e.tip !== 'tarih') eklentiler.ekle(turDe(e), e.deger, e.id).notId = not.id; });
            }

            // ---------- Üst bar: Zaman ----------
            /** Açılır kutudaki Zaman satırını sunucudaki değerden yeniden kurar (yoksa boş taslak). Kaydı süren satıra dokunmaz. */
            function zamanKur() {
                var s = zamanListe.satirlar()[0];
                if (s && s.notId === not.id && (s.ucusta || zamanlayicilar[s.anahtar])) return;
                var z = zamanEklentisi();
                var tur = z ? turDe(z) : turler.filter(function (t) { return t.tip === 'tarih'; })[0];
                zamanListe.temizle();
                if (!tur) return;
                s = zamanListe.ekle(tur, z ? z.deger : null, z ? z.id : null);
                s.notId = not.id;
                kaldirDugmesiniAyarla(s);
                // Kayıtlı tarihte geçersiz düzenlemeyi geri alan düğme (Esc'in dokunmatik karşılığı); geri alınacak şey yoksa gizli
                var vazgec = el('button', { type: 'button', 'class': 'dugme dugme--ikincil eklenti-satir__kaldir', hidden: '' }, 'Vazgeç');
                vazgec.addEventListener('click', kutudanVazgec);
                s.kaldirDugmesi.after(vazgec);
                s.vazgecDugmesi = vazgec;
            }
            function vazgecDugmesiniAyarla() {
                var s = zamanListe.satirlar()[0];
                if (s) s.vazgecDugmesi.hidden = !(s.id !== null && zamanGecersiz());
            }
            ['input', 'change', 'click'].forEach(function (olay) { zamanKutu.addEventListener(olay, vazgecDugmesiniAyarla); });
            /** Kayıtlı değer varsa "Tarihi kaldır", taslakta "Vazgeç" (Esc'in düğme karşılığı: dokunmatikte geçersiz taslaktan çıkış). */
            function kaldirDugmesiniAyarla(s) {
                s.kaldirDugmesi.textContent = s.id === null ? 'Vazgeç' : 'Tarihi kaldır';
                s.kaldirDugmesi.classList.toggle('dugme--tehlike', s.id !== null);
                s.kaldirDugmesi.classList.toggle('dugme--ikincil', s.id === null);
            }
            /** Girdi eksik/yanlış ya da sunucunun reddettiği, henüz kayıtlı olmayan bir değer mi? */
            function zamanGecersiz() {
                var s = zamanListe.satirlar()[0];
                return !!s && (!!s.istemciHatasi() || (s.hatali() && JSON.stringify(s.oku()) !== JSON.stringify(s.sonDeger)));
            }
            /** "gg.aa.yyyy [ss:dd][ – gg.aa.yyyy [ss:dd]]"; aynı gün saatli bitiş "14:00–16:00" biçiminde. */
            function zamanYazisi(d) {
                function gun(g) { return g.split('-').reverse().join('.'); }
                var metin = gun(d.tarih) + (d.saat ? ' ' + d.saat : '');
                if (!d.bitis_tarih) return metin;
                if (d.bitis_tarih === d.tarih) return d.bitis_saat && d.bitis_saat !== d.saat ? metin + '–' + d.bitis_saat : metin;
                return metin + ' – ' + gun(d.bitis_tarih) + (d.bitis_saat ? ' ' + d.bitis_saat : '');
            }
            function zamanCiz() {
                var z = zamanEklentisi();
                var metin = z && z.deger ? zamanYazisi(z.deger) : null;
                zamanDugme.classList.toggle('np__zaman--bos', !metin);
                zamanDugme.replaceChildren();
                if (!metin) zamanDugme.appendChild(Ajanda.ikon('takvim', 18));
                zamanDugme.appendChild(el('span', null, metin || 'Tarih ekle'));
                if (metin) zamanDugme.setAttribute('aria-label', 'Zaman: ' + metin); else zamanDugme.removeAttribute('aria-label');
                tekrarCiz();
            }

            // ---------- Tekrar (Zaman kutusunda) ----------
            function tekrarSuresiz() { return !!not.seri && not.seri.surekli; }
            function tekrarSeride() { return !!not.seri && not.seri.toplam > 1 && !not.seri.surekli; }   // son tarihli seri: yalnızca uzatılır
            function tekrarAlaniAc(acik) {
                tekrarAlan.hidden = !acik;
                tekrarSecim.hidden = tekrarSeride() || (tekrarSuresiz() && !acik);
                tekrarUzat.setAttribute('aria-expanded', acik ? 'true' : 'false');
            }
            function tekrarCiz() {
                var seride = tekrarSeride();
                tekrarKutu.hidden = !zamanEklentisi();
                var suresiz = tekrarSuresiz();
                tekrarDurum.hidden = !seride && !suresiz;
                tekrarUzat.hidden = !seride && (!suresiz || not.tamamlandi);
                tekrarSon.labels[0].textContent = seride ? 'Son tarih' : 'Son tarih (isteğe bağlı)';
                tekrarUzat.textContent = suresiz ? 'Tekrarı değiştir' : 'Tekrarı uzat';
                tekrarBitir.hidden = !suresiz;
                tekrarSiklik.options[0].hidden = tekrarSiklik.options[0].disabled = suresiz;   // kaldırmanın yolu "Tekrarı bitir"
                if (suresiz && !tekrarSiklik.value) tekrarSiklik.value = not.seri.siklik;
                tekrarAlaniAc(!tekrarAlan.hidden && !tekrarUzat.hidden || (!seride && !suresiz && !!tekrarSiklik.value));
                if (suresiz) tekrarDurum.textContent = 'Tekrar: ' + TEKRAR_ADI[not.seri.siklik] + ', süresiz.'
                    + (not.tamamlandi || !not.seri.siradaki ? '' : ' Bu görev tamamlanınca sıradaki oluşur: ' + Ajanda.eklentiler.trGun(not.seri.siradaki) + '.');
                if (seride) tekrarDurum.textContent = 'Tekrar: ' + TEKRAR_ADI[not.seri.siklik] + ', ' + Ajanda.eklentiler.trGun(not.seri.son) + ' gününe kadar, toplam ' + not.seri.toplam
                    + ' görev. Buradaki değişiklik yalnızca bu göreve uygulanır.';
                tekrarBilgiCiz();
            }
            /** Son tarihe kadar kaç görev oluşur (süresizde 1); geçersizse 0 ve nedeni yazılır. */
            function tekrarBilgiCiz() {
                tekrarDugme.textContent = tekrarSon.value || tekrarSeride() ? 'Görevleri oluştur' : tekrarSuresiz() ? 'Tekrarı kaydet' : 'Tekrarı başlat';
                var z = zamanEklentisi();
                if (!z || !z.deger || (!tekrarSeride() && !tekrarSiklik.value)) return 0;
                return Ajanda.eklentiler.tekrarDenetle(tekrarSeride() ? not.seri : { siklik: tekrarSiklik.value, baslangic: z.deger.tarih, son: z.deger.tarih, acik: 1, yeni: true },
                    tekrarSon, tekrarBilgi, not.eklentiler.some(function (e) { return e.tip === 'dosya'; }));
            }
            tekrarSiklik.addEventListener('change', function () {
                tekrarAlaniAc(!!tekrarSiklik.value);
                tekrarBilgiCiz();
            });
            tekrarUzat.addEventListener('click', function () {
                tekrarAlaniAc(tekrarAlan.hidden);
                if (!tekrarAlan.hidden) (tekrarSuresiz() ? tekrarSiklik : tekrarSon).focus();
            });
            tekrarBitir.addEventListener('click', function () {
                var notId = not.id;
                tekrarBitir.disabled = true;
                istek('/api/notlar/' + notId + '/tekrari-bitir').then(function (y) {
                    tekrarBitir.disabled = false;
                    if (!y.tamam) { if (aciktaMi(notId)) { bildir('Tekrar bitirilemedi: ' + y.hata, true); tekrarBitir.focus(); } return; }
                    guncelle(y.veri);
                    if (!aciktaMi(notId)) return;
                    tekrarSiklik.value = '';
                    tekrarAlaniAc(false);
                    tekrarSiklik.focus();
                    bildir('Tekrar bitti. Bu görev duruyor, yenisi oluşmayacak.');
                });
            });
            tekrarSon.addEventListener('input', tekrarBilgiCiz);
            tekrarDugme.addEventListener('click', function () {
                var notId = not.id;
                if (yuklemeSuruyor()) { bildir('Dosya yükleniyor, bitmesini bekleyin.', true); return; }
                tekrarDugme.disabled = true;
                // Önce bekleyen düzenlemeler gider: kopyalar görevin son hâlinden çıkar
                hepsiniKaydet().then(function (sonuclar) {
                    if (sonuclar.some(function (y) { return y && y.tamam === false; })) return { tamam: false, hata: 'Önce kaydedilemeyen değişiklikleri düzeltin.' };
                    if (!aciktaMi(notId) || ayriliyor) return null;   // sayfa kapanırken çakışma sorulamaz: toplu oluşturma yapılmaz
                    if (!tekrarBilgiCiz()) {
                        if (!tekrarSon.value && !tekrarSon.validity.badInput) { tekrarBilgi.classList.add('tekrar-hata'); tekrarBilgi.textContent = 'Son tarihi seçin.'; }
                        tekrarSon.focus();
                        return null;
                    }
                    return istek('/api/notlar/' + notId + '/tekrarla', tekrarSeride() ? { son_tarih: tekrarSon.value } : { siklik: tekrarSiklik.value, son_tarih: tekrarSon.value || null });
                }).then(function (y) {
                    tekrarDugme.disabled = false;
                    if (!y) return;
                    if (!y.tamam) {
                        if (!aciktaMi(notId)) return;
                        tekrarBilgi.classList.add('tekrar-hata');
                        tekrarBilgi.textContent = y.vazgecildi ? 'Çakışma nedeniyle oluşturulmadı.' : y.hata;
                        tekrarDugme.focus();   // istek sırasında kapalıydı, odağı yitirdi
                        return;
                    }
                    // Yeni görevler sayfanın her yerinde (liste, sayılar, takvim) görünsün diye sayfa yenilenir
                    var mesaj = '“' + y.veri.not.baslik + '” ' + TEKRAR_ADI[y.veri.not.seri.siklik] + ' tekrarlanıyor' + (y.veri.not.seri.surekli ? '. Tamamlayınca sıradaki oluşur.' : ': ' + y.veri.adet + ' görev daha oluşturuldu.');
                    // İstek sürerken yazılan bir şey varsa önce o kaydedilir; kaydedilemiyorsa kaybolmasın diye sayfa yenilenmez
                    hepsiniKaydet().then(function (sonuclar) {
                        if (sonuclar.some(function (s) { return s && s.tamam === false; })) { bildir(mesaj + ' Görmek için sayfayı yenile.'); return; }
                        Ajanda.sonrakiBildirim(mesaj);
                        location.reload();
                    });
                });
            });

            // ---------- Üst bar: açılır kutular (Zaman, Hatırlatıcı) ----------
            var acikKutu = null;   // {dugme, kutu}
            function kutuKapat(odakDon) {
                if (!acikKutu) return;
                var k = acikKutu;
                acikKutu = null;
                k.kutu.hidden = true;
                k.dugme.setAttribute('aria-expanded', 'false');
                if (odakDon) k.dugme.focus();
            }
            /** Dışarı tıklama / odak çıkışı: geçersiz Zaman girdisi varsa kutu açık kalır ve hata gösterilir; bekleyen geçerli değer hemen gider. */
            function kutuyuBirak() {
                if (acikKutu.kutu === zamanKutu) {
                    var s = zamanListe.satirlar()[0];
                    if (zamanGecersiz()) {
                        if (s.istemciHatasi()) s.hataGoster(s.istemciHatasi());
                        return false;
                    }
                    var z = s && zamanlayicilar[s.anahtar];
                    if (z) { clearTimeout(z.sayac); delete zamanlayicilar[s.anahtar]; z.is(); }
                }
                kutuKapat(false);
                return true;
            }
            /** Esc: geçersiz girdi son kayıtlı değere döner. */
            function kutudanVazgec() {
                if (acikKutu.kutu === zamanKutu && zamanGecersiz()) {
                    var s = zamanListe.satirlar()[0];
                    clearTimeout(zamanlayicilar[s.anahtar] && zamanlayicilar[s.anahtar].sayac);
                    delete zamanlayicilar[s.anahtar];
                    s.beklemede = false;
                    s.girdi.yaz(s.sonDeger);
                    s.hataTemizle();
                    bildir('Değişiklik geri alındı.');
                    kutuKapat(true);
                    return;
                }
                var dugme = acikKutu.dugme;
                kutuyuBirak();
                dugme.focus();
            }
            [[zamanDugme, zamanKutu], [hatDugme, hatKutu]].forEach(function (c) {
                c[0].addEventListener('click', function () {
                    if (acikKutu && acikKutu.dugme === c[0]) { kutuyuBirak(); return; }
                    if (acikKutu && !kutuyuBirak()) return;
                    if (c[1] === zamanKutu) zamanKur();
                    acikKutu = { dugme: c[0], kutu: c[1] };
                    c[1].hidden = false;
                    c[0].setAttribute('aria-expanded', 'true');
                    var ilk = c[1].querySelector('input:not(:disabled)');
                    (ilk || c[1].querySelector('button') || c[0]).focus();
                });
            });
            // Çakışma penceresi (dialog) açıkken kutu olduğu gibi kalır: girdi kaybolmaz
            function kutuDisi(o) {
                if (!acikKutu || document.querySelector('dialog[open]')) return;
                // Kutudaki odaklanamayan yere (etiket, boşluk) basınca odak panele geçer: kutuyu saran ögeye odak "dışarı çıkış" değildir
                if (o.type === 'focusin' && o.target.contains(acikKutu.kutu)) return;
                if (!acikKutu.kutu.contains(o.target) && !acikKutu.dugme.contains(o.target)) kutuyuBirak();
            }
            document.addEventListener('mousedown', kutuDisi, true);
            document.addEventListener('focusin', kutuDisi);
            document.addEventListener('keydown', function (o) {
                if (o.key !== 'Escape' || !acikKutu || document.querySelector('dialog[open]')) return;
                o.preventDefault();
                o.stopPropagation();
                kutudanVazgec();
            }, true);

            function doldur() {
                baslik.value = not.baslik;
                baslikHataGoster('');
                tamamlandi.checked = not.tamamlandi;
                Ajanda.onemDugmesiniCiz(onemli, not.onem);
                olusturma.textContent = not.olusturma_gosterim.replace(/ \d\d:\d\d$/, '');
                sablonDugme.href = '/asistan/sablon/yeni?not=' + not.id;
                secicileriDoldur();
                eklentileriDoldur();
                zamanKur();
                tekrarSiklik.value = '';
                tekrarAlaniAc(false);
                tekrarSon.value = '';
                hatirlaticiGoster();
                etiketAlani.girdi.value = '';
                etiketAlani.hata('');
                etiketleriGoster();
                bildir('');
            }

            function baslikHataGoster(m) {
                baslikHata.textContent = m;
                baslikHata.hidden = !m;
                if (m) baslik.setAttribute('aria-invalid', 'true'); else baslik.removeAttribute('aria-invalid');
            }

            // ---------- Çekirdek alanlar ----------
            /** Alanları kaydeder; olmazsa o alanlar sunucudaki eski değerlerine döner. */
            function cekirdekKaydet(notId, alanlar) {
                // Sırayla: bir önceki kayıt bitmeden sonraki gitmez, yanıtlar karışmaz
                bekleyenKayit++;
                var p = cekirdekSirasi.then(function () { return istek('/api/notlar/' + notId, alanlar); });
                cekirdekSirasi = p.then(function () {}, function () {});
                return izle(p.then(function (y) {
                    bekleyenKayit--;
                    var sonMu = bekleyenKayit === 0; // arkada kayıt varsa düğme/alan o kaydın sonucunu bekler
                    if (y.tamam) {
                        guncelle(y.veri);
                        if (aciktaMi(notId) && 'tamamlandi' in alanlar) {
                            var siradaki = Ajanda.eklentiler.siradakiMetni(y.veri);
                            if (siradaki) bildir('Tamamlandı.' + siradaki, !!y.veri.olusmadi);
                        }
                        if (sonMu && aciktaMi(notId) && 'onem' in alanlar) Ajanda.onemDugmesiniCiz(onemli, not.onem);
                        return true;
                    }
                    if (!aciktaMi(notId)) return false;
                    bildir('Kaydedilemedi: ' + y.hata + ' Eski değer geri yüklendi.', true);
                    // Yalnızca kaydedilemeyen alan eski değerine döner
                    if ('baslik' in alanlar) baslik.value = not.baslik;
                    if ('tamamlandi' in alanlar) tamamlandi.checked = not.tamamlandi;
                    if ('onem' in alanlar && sonMu) Ajanda.onemDugmesiniCiz(onemli, not.onem);
                    if ('liste_id' in alanlar || 'bolum_id' in alanlar) {
                        listeSec.value = String(not.liste_id);
                        bolumleriDoldur();
                    }
                    return false;
                }));
            }

            baslik.addEventListener('input', function () {
                baslikHataGoster('');
                var notId = not.id; // zamanlayıcı, planlandığı notu hatırlar (panel başka nota geçse bile)
                planla('baslik', BEKLEME, function () {
                    var v = baslik.value.trim();
                    if (!aciktaMi(notId)) return;
                    if (v === '') { baslikHataGoster('Başlık boş olamaz.'); return; }
                    if (v !== not.baslik) cekirdekKaydet(notId, { baslik: v });
                });
            });
            baslik.addEventListener('blur', function () {
                if (baslik.value.trim() === '' && not) { baslik.value = not.baslik; baslikHataGoster(''); }
            });
            baslik.addEventListener('keydown', function (o) {
                if (o.key === 'Enter') { o.preventDefault(); baslik.blur(); }
            });
            tamamlandi.addEventListener('change', function () { cekirdekKaydet(not.id, { tamamlandi: tamamlandi.checked }); });
            onemli.addEventListener('click', function () {
                var simdiki = Number(onemli.dataset.onem);
                Ajanda.acilirMenu(onemli, Ajanda.ONEM_ADLARI.map(function (ad, n) {
                    return {
                        ad: n === 0 ? 'Önem yok' : ad + ' önem',
                        ikon: 'bayrak', secili: n === simdiki,
                        calistir: function () {
                            if (n === simdiki) return;
                            Ajanda.onemDugmesiniCiz(onemli, n);
                            bildir('Önem: ' + ad + '.');
                            cekirdekKaydet(not.id, { onem: n });
                        }
                    };
                }));
            });
            listeSec.addEventListener('change', function () {
                var liste = listeler.filter(function (l) { return l.id === Number(listeSec.value); })[0];
                // Sunucu yeni listenin ilk bölümüne koyar; yanıt gelince bölüm seçicisi eşlenir
                bolumSec.replaceChildren();
                (liste ? liste.bolumler : []).forEach(function (b) { bolumSec.appendChild(el('option', { value: b.id }, b.ad)); });
                var notId = not.id;
                cekirdekKaydet(notId, { liste_id: Number(listeSec.value) }).then(function (tamam) { if (tamam && aciktaMi(notId)) bolumSec.value = String(not.bolum_id); });
            });
            bolumSec.addEventListener('change', function () { cekirdekKaydet(not.id, { bolum_id: Number(bolumSec.value) }); });

            // ---------- Hatırlatıcı ----------
            /**
             * Onay kutularını görevin hatırlatıcılarına eşler; zaman eklentisi (Zaman) yoksa kilitler, 3 seçiliyse kalanları kapatır.
             * Zaman eklentisi saatsizse yalnızca gün bazlı seçenekler görünür (O gün (09:00), 1 gün, 2 gün, 1 hafta önce).
             */
            function hatirlaticiGoster() {
                if (!not) return;
                var secili = not.hatirlaticilar || [];
                zamanCiz();
                var zaman = zamanEklentisi();
                var zamanVar = !!zaman;
                var saatsiz = zamanVar && !(zaman.deger && zaman.deger.saat);
                hatKutular.forEach(function (k) {
                    var etiket = k.parentNode;
                    var gunMu = etiket.getAttribute('data-gun') === '1';
                    var gizli = saatsiz && !gunMu;
                    etiket.hidden = gizli;
                    var ad = etiket.querySelector('span');
                    ad.textContent = ad.getAttribute(saatsiz ? 'data-saatsiz-ad' : 'data-ad');
                    k.checked = !gizli && secili.indexOf(Number(k.value)) >= 0;
                    k.disabled = !zamanVar || (!k.checked && secili.length >= HAT_EN_COK);
                });
                hatYardim.textContent = zamanVar ? 'En çok ' + HAT_EN_COK + ' hatırlatıcı seçilebilir.' + (saatsiz ? ' Saatsiz görevde hatırlatıcı gün bazlıdır.' : '') : 'Hatırlatıcı için önce bir tarih ekle.';
                var sayi = zamanVar ? secili.length : 0;
                hatSayi.textContent = sayi;
                hatSayi.hidden = !sayi;
                hatDugme.setAttribute('aria-label', 'Hatırlatıcı, ' + (sayi ? sayi + ' seçili' : 'seçili yok'));
            }
            hatKutular.forEach(function (k) {
                k.addEventListener('change', function () {
                    var notId = not.id;
                    var secilen = hatKutular.filter(function (x) { return x.checked; }).map(function (x) { return Number(x.value); });
                    var p = cekirdekSirasi.then(function () { return istek('/api/notlar/' + notId + '/hatirlaticilar', { once_dk: secilen }); });
                    cekirdekSirasi = p.then(function () {}, function () {});
                    izle(p.then(function (y) {
                        if (y.tamam) {
                            guncelle(y.veri);
                            if (aciktaMi(notId)) bildir('Hatırlatıcı kaydedildi.');
                        } else if (aciktaMi(notId)) {
                            hatirlaticiGoster();   // eski değere dön
                            bildir('Hatırlatıcı kaydedilemedi: ' + y.hata, true);
                        }
                    }));
                });
            });

            // ---------- Eklentiler ----------
            /**
             * Satırı kaydeder. Satır başına tek uçuş: bir istek uçuyorsa yalnızca "beklemede" işaretlenir,
             * yanıt gelince satırın o andaki SON değeriyle yeniden kaydedilir. Döndürülen söz zincirin sonunda çözülür.
             */
            function eklentiKaydet(satir) {
                if (satir.ucusta) {
                    satir.beklemede = true;
                    return satir.zincir;
                }
                if (satir.mesgul()) return Promise.resolve({ tamam: true }); // yükleme bitince girdi yeniden haber verir
                satir.ucusta = true;
                satir.zincir = izle(eklentiDene(satir).then(function (sonuc) {
                    satir.ucusta = false;
                    if (satir.beklemede) {
                        satir.beklemede = false;
                        return eklentiKaydet(satir);
                    }
                    return sonuc;
                }));
                return satir.zincir;
            }

            /** Tek kayıt isteği (yeni eklenti ya da değer güncelleme). Hata yanıtı da çözülür (y.tamam === false). */
            function eklentiDene(satir) {
                var d = satir.oku();
                var notId = satir.notId;
                var istemciHatasi = satir.istemciHatasi();
                if (istemciHatasi) {   // örn. bitiş saati var ama bitiş günü boş: kaydedilmez, alanda gösterilir (kullanıcı tamamlayınca gider)
                    satir.hataGoster(istemciHatasi);
                    return Promise.resolve({ tamam: false, hata: istemciHatasi });   // kapatma/geçiş "kaydedilemeyen değişiklik" yolunu izler
                }
                if (satir.id === null) {
                    // Taslak: değer girilince ilk kez kaydedilir
                    if (d === null) return Promise.resolve({ tamam: true });
                    // keepalive: oluşturma isteği uçuştayken sayfa kapanırsa iptal edilmez. İptal edilirse istemci "ulaşılamadı" sanıp
                    // aynı eklentiyi yeniden oluştururdu, oysa sunucu ilkini çoktan kaydetmiş olabilir (kopya eklenti).
                    return istek('/api/notlar/' + notId + '/eklentiler', { tur_id: satir.tur.id, deger: d }, true)
                        .then(function (y) {
                            if (!y.tamam) {
                                if (!satir.beklemede) satir.hataGoster(y.vazgecildi ? 'Çakışma nedeniyle kaydedilmedi.' : y.hata);
                                if (!satir.beklemede && aciktaMi(notId)) bildir(y.vazgecildi ? 'Çakışma nedeniyle kaydedilmedi.' : 'Kaydedilemedi: ' + y.hata, !y.vazgecildi);
                                return y;
                            }
                            satir.id = y.veri.eklenti.id;
                            satir.sonDeger = y.veri.eklenti.deger;
                            if (satir.tur.tip === 'tarih') kaldirDugmesiniAyarla(satir);
                            guncelle(y.veri.not);
                            if (aciktaMi(notId)) {
                                sunucuyaEsle();
                                bildir(satir.tur.ad + ' eklendi.');
                            }
                            return y;
                        });
                }
                if (d === null) {
                    satir.girdi.yaz(satir.sonDeger);
                    satir.hataGoster('Değer boş olamaz. Eklentiyi silmek için kaldır düğmesini kullanın.');
                    // Zaman kutusu kapanırken satır görünmez: geri alma panelin durum satırında da duyurulur
                    if (satir.tur.tip === 'tarih' && aciktaMi(notId)) bildir('Değer boş olamaz. Değişiklik geri alındı.');
                    return Promise.resolve({ tamam: true });
                }
                // Sunucudaki değerle aynıysa (ör. beklemedeki düzenleme zaten gitmiş) gereksiz istek atılmaz
                if (JSON.stringify(d) === JSON.stringify(satir.sonDeger)) return Promise.resolve({ tamam: true });
                return istek('/api/eklentiler/' + satir.id, { deger: d }).then(function (y) {
                    if (y.tamam) {
                        guncelle(y.veri.not);
                        if (aciktaMi(notId)) {
                            // Satırda bu arada yeni bir düzenleme varsa (beklemede) onun değeri korunur
                            sunucuyaEsle();
                            bildir(satir.tur.ad + ' kaydedildi.');
                        }
                        return y;
                    }
                    if (satir.beklemede) return y; // daha yeni bir değer yeniden denenecek; kullanıcının yazdığı silinmez
                    satir.girdi.yaz(satir.sonDeger); // geri al
                    if (y.vazgecildi) { satir.hataGoster('Çakışma nedeniyle kaydedilmedi. Eski değer geri yüklendi.'); bildir('Çakışma nedeniyle kaydedilmedi.'); return y; }
                    satir.hataGoster(y.hata + ' Eski değer geri yüklendi.');
                    bildir('Kaydedilemedi: ' + y.hata, true);
                    return y;
                });
            }

            function eklentiSil(satir) {
                // Satırın zamanlayıcısı ve beklemedeki düzenlemesi iptal edilir (silinen eklentiye istek gitmesin)
                if (satir.anahtar && zamanlayicilar[satir.anahtar]) {
                    clearTimeout(zamanlayicilar[satir.anahtar].sayac);
                    delete zamanlayicilar[satir.anahtar];
                }
                satir.beklemede = false;
                if (satir.ucusta) { // uçuştaki kayıt bitsin: taslaksa eklenti id'sini alır, sonra gerçekten silinir
                    satir.zincir.then(function () { eklentiSil(satir); });
                    return;
                }
                if (satir.id === null && satir.tur.tip === 'tarih') { // kaydedilmemiş Zaman taslağı atılır
                    if (satir.oku() !== null) bildir('Değişiklik geri alındı.');
                    zamanListe.temizle();
                    kutuKapat(false);
                    zamanDugme.focus();
                    return;
                }
                if (satir.id === null) {
                    var yuklemeId = satir.tur.tip === 'dosya' ? satir.oku() : null;
                    if (yuklemeId) Ajanda.api('/api/yuklemeler/' + yuklemeId + '/sil', { yontem: 'POST', govde: {} });
                    eklentiler.sil(satir);
                    ekleDugme.focus();
                    return;
                }
                var notId = satir.notId;
                istek('/api/eklentiler/' + satir.id + '/sil').then(function (y) {
                    if (!y.tamam) { satir.hataGoster(y.hata); bildir('Silinemedi: ' + y.hata, true); return; }
                    guncelle(y.veri.not);
                    if (!aciktaMi(notId)) return;
                    if (satir.tur.tip === 'tarih') {
                        zamanListe.temizle();
                        kutuKapat(false);
                        zamanDugme.focus();
                    } else {
                        eklentiler.sil(satir);
                        ekleDugme.focus();
                    }
                    sunucuyaEsle();
                    bildir(satir.tur.ad + ' kaldırıldı.');
                });
            }

            function taslakEkle(tur) {
                var satir = eklentiler.ekle(tur, null);
                satir.notId = not.id;
                satir.odakla();
                if (satir.oku() !== null) { // hemen değeri olan türler kaydedilir
                    satir.anahtar = 'e' + (++satirSayaci);
                    planla(satir.anahtar, 0, function () { eklentiKaydet(satir); });
                }
            }
            ekleDugme.addEventListener('click', function () {
                E.turMenusu({
                    turler: turler.filter(function (t) { return t.tip !== 'tarih'; }), ankraj: ekleDugme, odakDon: ekleDugme, secildi: taslakEkle,
                    yeniTur: function () { E.turDialogu({ onKaydet: function (tur) { turler.push(tur); taslakEkle(tur); } }); }
                });
            });
            // "/" eklenti bölümündeyken menüyü açar (yazma alanlarında normal karakterdir)
            document.querySelector('.np__eklentiler').addEventListener('keydown', function (o) {
                var yazma = o.target.matches('input:not([type="checkbox"]):not([type="radio"]):not([type="file"]), textarea, select');
                if (o.key === '/' && !yazma && !o.isComposing && !o.ctrlKey && !o.metaKey && !o.altKey) {
                    o.preventDefault();
                    ekleDugme.click();
                }
            });

            // ---------- Çöpe at ----------
            copeDugme.addEventListener('click', function () {
                copeDugme.disabled = true;
                var notId = not.id;
                if (yuklemeSuruyor()) { copeDugme.disabled = false; bildir('Dosya yükleniyor, bitmesini bekleyin.', true); return; }
                // Önce bekleyen düzenlemeler gider (çöpteki not düzenlenemez)
                hepsiniKaydet().then(function (sonuclar) {
                    if (sonuclar.some(function (y) { return y && y.tamam === false; })) return { tamam: false, hata: 'önce kaydedilemeyen değişiklikleri düzeltin.' };
                    if (!aciktaMi(notId) || !not.seri || (not.seri.surekli ? not.tamamlandi : !not.seri.sonraki)) return istek('/api/notlar/' + notId + '/cope-at');
                    return seriSor(not.seri).then(function (secim) {
                        return secim && istek('/api/notlar/' + notId + '/cope-at', secim === 'sonrakiler' ? { sonrakiler: true } : {});
                    });
                }).then(function (y) {
                    copeDugme.disabled = false;
                    if (!y) { copeDugme.focus(); return; }   // vazgeçildi
                    if (!y.tamam) { bildir('Çöpe atılamadı: ' + y.hata, true); return; }
                    guncelle(y.veri);
                    kapatTemiz('cope');
                    if (y.veri.atilan > 1 || y.veri.olusmadi) {   // öteki görevler de sayfadan kalksın; sıradakinin oluşmadığı her sayfada görünsün
                        Ajanda.sonrakiBildirim('“' + y.veri.baslik + '”: ' + y.veri.atilan + ' görev çöp kutusuna taşındı.' + Ajanda.eklentiler.siradakiMetni(y.veri));
                        location.reload();
                    }
                });
            });
            /** Tekrarlanan görev çöpe atılırken kapsam sorulur; Promise<'bu' | 'sonrakiler' | null>. */
            function seriSor(seri) {
                return new Promise(function (coz) {
                    var secim = null;
                    var dugme = function (yazi, sinif, deger) {
                        var d = el('button', { type: 'button', 'class': 'dugme ' + sinif }, yazi);
                        d.addEventListener('click', function () { secim = deger; pencere.close(); });
                        return d;
                    };
                    var vazgec = dugme('Vazgeç', 'dugme--ikincil', null);
                    var pencere = Ajanda.pencere('Tekrarlanan görevi çöpe at', [
                        el('p', null, seri.surekli ? 'Bu görev süresiz tekrarlanıyor (' + TEKRAR_ADI[seri.siklik] + '). Yalnızca bunu atarsan tekrar sıradaki görevle sürer.'
                                + (seri.sonraki ? ' Tekrarı bitirirsen sonraki ' + seri.sonraki + ' açık görev de atılır.' : '')
                            : 'Bu görev tekrarlanıyor. Bundan sonra ' + seri.sonraki + ' açık görev daha var. Tamamlananlara dokunulmaz.'),
                        el('div', { 'class': 'pencere__eylemler' }, vazgec, dugme('Yalnızca bu', 'dugme--ikincil', 'bu'), dugme(seri.surekli ? 'Tekrarı bitir' : 'Bu ve sonrakiler', 'dugme--tehlike', 'sonrakiler'))
                    ], { kapandi: function () { coz(secim); } });
                    vazgec.focus();
                });
            }

            // ---------- Açma / kapama ----------
            function arkaPlan() {
                return ['atla-baglanti', 'ust-cubuk'].map(function (id) { return document.getElementById(id); })
                    .concat([document.querySelector('.duzen')]).filter(Boolean);
            }
            function gorunumuUygula() {
                var ortuluMu = acik && kucuk.matches;
                ortu.hidden = !ortuluMu;
                panel.setAttribute('aria-modal', ortuluMu ? 'true' : 'false');
                arkaPlan().forEach(function (e) { e.inert = ortuluMu; });
            }
            kucuk.addEventListener('change', gorunumuUygula);

            /** Sabit kip ile açılır kip arasında geçiş (kurulumda ve genişlik sınırı aşılınca). */
            function sabitiUygula() {
                var sabit = sabitMi();
                document.body.classList.toggle('panel-sabit', sabit && acik);
                panel.classList.toggle('np--sabit', sabit);
                panel.hidden = !acik;
                if (sabit) {
                    panel.setAttribute('role', 'complementary');
                    panel.removeAttribute('aria-modal');
                    panel.classList.remove('np--acik');
                    document.body.classList.remove('panel-acik');
                } else {
                    panel.setAttribute('role', 'dialog');
                    panel.setAttribute('aria-modal', 'false');
                    panel.classList.toggle('np--acik', acik);
                    document.body.classList.toggle('panel-acik', acik);
                }
                gorunumuUygula();
            }
            if (genis) { genis.addEventListener('change', sabitiUygula); sabitiUygula(); }

            /**
             * Notu açar. Panel zaten açıksa önce bekleyen tüm kayıtlar boşaltılır (yarım kalan düzenleme
             * yeni notun üstüne yazılmasın); dosya yükleniyorsa geçiş reddedilir.
             */
            function ac(notId, tetik) {
                var sira = ++acSayaci;
                if (acik && yuklemeSuruyor()) {
                    bildir('Dosya yükleniyor, bitmesini bekleyin.', true);
                    return Promise.resolve(false);
                }
                var oncedenAcik = acik;
                var once = acik ? hepsiniKaydet() : Promise.resolve();
                return once.then(function (sonuclar) {
                    if (sira !== acSayaci) return false; // bu arada başka bir açma isteği geldi
                    if (oncedenAcik && sonuclar && sonuclar.some(function (y) { return y && y.tamam === false; })) {
                        bildir('Kaydedilemeyen değişiklikler var. Düzeltin ya da yeniden deneyin.', true);
                        return false;   // geçersiz düzenleme sessizce kaybolmasın: açık görevde kalınır
                    }
                    if (oncedenAcik && !acik) return false; // bu arada kullanıcı paneli kapattı: yeniden açılmaz
                    return ac2(notId, tetik, sira);
                });
            }

            function ac2(notId, tetik, sira) {
                if (!acik || (sabitMi() && tetik)) tetikleyici = tetik || document.activeElement;
                acik = true;
                not = null;
                acikGorev(Number(notId));
                kutuKapat(false);
                panel.hidden = false;
                icerik.hidden = true;
                hataP.hidden = true;
                yukleniyor.hidden = false;
                bildir('');
                if (!sabitMi()) {
                    document.body.classList.add('panel-acik');
                    requestAnimationFrame(function () { panel.classList.add('np--acik'); });
                } else {
                    sabitiUygula();
                    // İçerik daralınca tıklanan öğe (sağdaki sütun, çizelge çubuğu) panelin altında kalmasın
                    if (tetik) tetik.scrollIntoView({ block: 'nearest', inline: 'nearest' });
                    // Sabit kipte açık görev adrese yazılır (derin bağlantı); açılır kipte adres değişmez
                    var a = new URL(location.href);
                    a.searchParams.set('not', notId);
                    try { history.replaceState(null, '', a.pathname + a.search + a.hash); } catch (h) { /* adres güncellenemedi */ }
                }
                gorunumuUygula();
                panel.focus();
                return Ajanda.api('/api/notlar/' + notId).then(function (y) {
                    if (sira !== acSayaci || !acik) return false;
                    yukleniyor.hidden = true;
                    if (!y.tamam) {
                        hataP.textContent = y.hata || 'Görev açılamadı.';
                        hataP.hidden = false;
                        return false;
                    }
                    not = y.veri;
                    doldur();
                    icerik.hidden = false;
                    return true;
                });
            }

            function kapatTemiz(neden) {
                kutuKapat(false);
                acik = false;
                acikGorev(null);
                panel.classList.remove('np--acik');
                document.body.classList.remove('panel-acik', 'panel-sabit');
                panel.hidden = true;
                // Kapatılan görev yenilemede yeniden açılmasın: ?not= iki kipte de adresten silinir
                var adres = new URL(location.href);
                if (adres.searchParams.has('not')) {
                    adres.searchParams.delete('not');
                    try { history.replaceState(null, '', adres.pathname + adres.search + adres.hash); } catch (h) { /* adres güncellenemedi: panel yine çalışır */ }
                }
                gorunumuUygula();
                var donus = tetikleyici;
                tetikleyici = null;
                if (donus && document.body.contains(donus) && typeof donus.focus === 'function') donus.focus();
                if (secenekler.onKapandi) secenekler.onKapandi(neden, not);
            }

            /** Bekleyen değişiklikler kaydedilince kapanır; kaydedilemeyen varsa açık kalır. */
            function kapat() {
                if (!acik) return Promise.resolve();
                if (yuklemeSuruyor()) {
                    // Yükleme bitmeden kapanırsa dosya notla eşleşmeden kalır: kapanış engellenir
                    bildir('Dosya yükleniyor, bitmesini bekleyin.', true);
                    return Promise.resolve();
                }
                var sira = acSayaci;
                return hepsiniKaydet().then(function (sonuclar) {
                    if (sira !== acSayaci) return; // bu arada başka görev açıldı: kapatma geçersiz
                    var basarisiz = sonuclar.some(function (y) { return y && y.tamam === false; });
                    if (basarisiz) {
                        bildir('Kaydedilemeyen değişiklikler var. Düzeltin ya da yeniden deneyin.', true);
                        return;
                    }
                    kapatTemiz('kapat');
                });
            }

            // Sayfadan ayrılırken bekleyen düzenlemeler keepalive isteğiyle gönderilir (normal fetch iptal olurdu)
            window.addEventListener('pagehide', function () {
                if (!acik || !not) return;
                ayriliyor = true;
                etiketAlani.gonder();
                Object.keys(zamanlayicilar).forEach(function (k) {
                    var z = zamanlayicilar[k];
                    clearTimeout(z.sayac);
                    delete zamanlayicilar[k];
                    z.is();
                });
                // Uçuştaki isteğin ardından bekleyen yeni değer de gönderilir
                tumSatirlar().forEach(function (satir) {
                    if (satir.ucusta && satir.beklemede && satir.id !== null) {
                        satir.beklemede = false;
                        var d = satir.oku();
                        if (d !== null) istek('/api/eklentiler/' + satir.id, { deger: d });
                    }
                });
            });

            /**
             * pagehide'ın (keepalive) kurtaramadığı durumlar: henüz id'si olmayan taslak eklentinin oluşturma isteği uçuştayken
             * (sunucu id'yi vermeden ikinci kez oluşturmak kopya yaratır) ve dosya yüklenirken. Bu durumlarda tarayıcı
             * sayfadan ayrılmadan önce uyarır.
             */
            function kurtarilamayanVarMi() {
                return acik && not && tumSatirlar().some(function (satir) {
                    return satir.mesgul() || (satir.id === null && satir.ucusta);
                });
            }
            window.addEventListener('beforeunload', function (o) {
                if (!kurtarilamayanVarMi()) return;
                o.preventDefault();
                o.returnValue = 'Kaydedilmemiş değişiklik var.'; // eski tarayıcılar için; yeni olanlar kendi metnini gösterir
                return o.returnValue;
            });

            document.getElementById('np-kapat').addEventListener('click', kapat);
            ortu.addEventListener('click', kapat);
            document.addEventListener('keydown', function (o) {
                // Tür menüsü, pencere (dialog) ve Profil menüsü (popover) kendi Esc'lerini işler
                if (o.key === 'Escape' && acik && !o.defaultPrevented && !(sabitMi() && !panel.contains(document.activeElement)) && !document.querySelector('dialog[open]') && !document.querySelector(':popover-open')) kapat();
            });

            return { ac: ac, kapat: kapat, guncelle: disaridanGuncelle, acikMi: function () { return acik; }, acikNot: function () { return acik && not ? not.id : null; }, sabitMi: sabitMi };
        }
    };
})();
