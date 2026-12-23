/*
 * Not ayrıntı paneli (sağdan açılan). Aşama 4'te Notlar sayfası ve Takvim de kullanacak.
 *
 *   var panel = Ajanda.notPaneli.kur({ turler, listeler, onDegisti(not), onKapandi(neden, not) });
 *   panel.ac(notId, tetikleyici);   panel.kapat();   panel.acikMi();   panel.guncelle(not) (panel dışında değişen açık notu yansıtır)
 *
 * Değişiklikler anında kaydedilir: metin girdileri 500 ms bekletilir (debounce), seçiciler hemen gider.
 * Kaydedilemezse alan eski değerine döner ve bildirim verilir. neden: 'kapat' | 'cope'.
 * Her eklenti satırı için aynı anda en çok BİR istek uçar; uçuştayken gelen düzenleme "beklemede" işaretlenir ve
 * yanıt gelince satırın SON değeriyle yeniden kaydedilir (yanıtlar sıralı kalır, geri alma değeri bayatlamaz).
 * Başka nota geçmeden önce ve sayfadan ayrılırken (pagehide, keepalive) bekleyen kayıtlar gönderilir.
 * Sabit kip: kur({sabit:true}) ve ≥1280px (görev sayfalarında ≥1100px) ise panel sağda hep görünür (rol "complementary", odağı hapsetmez);
 * görev seçili değilken boş durum gösterir; ✕/Esc seçimi kaldırır (kapatınca ?not= her kipte adresten silinir). Ekran daralırsa açılır panele döner.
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
            var bos = document.getElementById('np-bos');
            var kapatDugme = document.getElementById('np-kapat');
            function sabitMi() { return !!genis && genis.matches; }

            var eklentiler = E.liste(document.getElementById('np-eklentiler'), {
                degisti: function (satir) {
                    satir.anahtar = satir.anahtar || 'e' + (++satirSayaci);
                    planla(satir.anahtar, BEKLEME, function () { eklentiKaydet(satir); });
                },
                kaldirIstegi: eklentiSil
            });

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
                Object.keys(zamanlayicilar).forEach(function (k) {
                    var z = zamanlayicilar[k];
                    clearTimeout(z.sayac);
                    delete zamanlayicilar[k];
                    z.is();
                });
                var sonuclar = [];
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
                return eklentiler.satirlar().some(function (s) { return s.mesgul(); });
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
                return izle(Ajanda.api(adres, { yontem: 'POST', govde: govde || {}, keepalive: ayriliyor || !!canli }));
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
                var baslikYaziliyor = !!zamanlayicilar.baslik || document.activeElement === baslik;
                if (!baslikYaziliyor) { baslik.value = not.baslik; baslikHataGoster(''); }
                tamamlandi.checked = not.tamamlandi;
                Ajanda.onemDugmesiniCiz(onemli, not.onem);
                hatirlaticiGoster();
                if (eski.liste_id !== not.liste_id || eski.bolum_id !== not.bolum_id || String(not.bolum_id) !== bolumSec.value) secicileriDoldur();
                var bekleyenVar = Object.keys(zamanlayicilar).some(function (k) { return k !== 'baslik'; })
                    || eklentiler.satirlar().some(function (r) { return r.ucusta || r.beklemede || r.id === null || r.mesgul(); });
                if (!bekleyenVar && JSON.stringify(eski.eklentiler) !== JSON.stringify(not.eklentiler)) {
                    // Eklenti değerleri dışarıda değişti (ör. takvimde sürükleme) ve panelde bekleyen düzenleme yok: satırlar yeniden kurulur
                    eklentiler.temizle();
                    not.eklentiler.forEach(function (e) { eklentiler.ekle(turDe(e), e.deger, e.id).notId = not.id; });
                } else {
                    eklentiler.sunucuyaEsle(not);
                }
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
            function turDe(e) { return { id: e.tur_id, ad: e.tur_ad, tip: e.tip, ayarlar: e.ayarlar }; }

            function doldur() {
                baslik.value = not.baslik;
                baslikHataGoster('');
                tamamlandi.checked = not.tamamlandi;
                Ajanda.onemDugmesiniCiz(onemli, not.onem);
                olusturma.textContent = not.olusturma_gosterim;
                sablonDugme.href = '/asistan/sablon/yeni?not=' + not.id;
                secicileriDoldur();
                eklentiler.temizle();
                not.eklentiler.forEach(function (e) { eklentiler.ekle(turDe(e), e.deger, e.id).notId = not.id; });
                hatirlaticiGoster();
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
                var yeni = (Number(onemli.dataset.onem) + 1) % 6; // düğmedeki son değerden döner: hızlı basışlar sırayla kaydedilir, sonuncusu kalır
                Ajanda.onemDugmesiniCiz(onemli, yeni);
                bildir(yeni ? 'Önem: ' + yeni + ' / 5.' : 'Önem yok.');
                cekirdekKaydet(not.id, { onem: yeni });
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
                var zaman = not.eklentiler.filter(function (e) { return e.tip === 'tarih'; })[0];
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
                hatYardim.textContent = zamanVar ? 'En çok ' + HAT_EN_COK + ' hatırlatıcı seçilebilir.' + (saatsiz ? ' Saatsiz görevde hatırlatıcı gün bazlıdır.' : '') : 'Hatırlatıcı için önce bir Zaman eklentisi ekle.';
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
                                return y;
                            }
                            satir.id = y.veri.eklenti.id;
                            guncelle(y.veri.not);
                            if (aciktaMi(notId)) {
                                eklentiler.sunucuyaEsle(not);
                                bildir(satir.tur.ad + ' eklendi.');
                            }
                            return y;
                        });
                }
                if (d === null) {
                    satir.girdi.yaz(satir.sonDeger);
                    satir.hataGoster('Değer boş olamaz. Eklentiyi silmek için kaldır düğmesini kullanın.');
                    return Promise.resolve({ tamam: true });
                }
                // Sunucudaki değerle aynıysa (ör. beklemedeki düzenleme zaten gitmiş) gereksiz istek atılmaz
                if (JSON.stringify(d) === JSON.stringify(satir.sonDeger)) return Promise.resolve({ tamam: true });
                return istek('/api/eklentiler/' + satir.id, { deger: d }).then(function (y) {
                    if (y.tamam) {
                        guncelle(y.veri.not);
                        if (aciktaMi(notId)) {
                            // Satırda bu arada yeni bir düzenleme varsa (beklemede) onun değeri korunur
                            eklentiler.sunucuyaEsle(not);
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
                    eklentiler.sil(satir);
                    eklentiler.sunucuyaEsle(not);
                    bildir(satir.tur.ad + ' kaldırıldı.');
                    ekleDugme.focus();
                });
            }

            function taslakEkle(tur) {
                if (eklentiler.engel(tur)) return;   // görevde zaten Zaman eklentisi var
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
                    turler: turler, engel: eklentiler.engel, ankraj: ekleDugme, odakDon: ekleDugme, secildi: taslakEkle,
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
                    return istek('/api/notlar/' + notId + '/cope-at');
                }).then(function (y) {
                    copeDugme.disabled = false;
                    if (!y.tamam) { bildir('Çöpe atılamadı: ' + y.hata, true); return; }
                    guncelle(y.veri);
                    kapatTemiz('cope');
                });
            });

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
                document.body.classList.toggle('panel-sabit', sabit);
                panel.classList.toggle('np--sabit', sabit);
                if (sabit) {
                    panel.setAttribute('role', 'complementary');
                    panel.removeAttribute('aria-modal');
                    panel.hidden = false;
                    panel.classList.remove('np--acik');
                    document.body.classList.remove('panel-acik');
                } else {
                    panel.setAttribute('role', 'dialog');
                    panel.setAttribute('aria-modal', 'false');
                    panel.hidden = !acik;
                    panel.classList.toggle('np--acik', acik);
                    document.body.classList.toggle('panel-acik', acik);
                }
                bos.hidden = !(sabit && !acik);
                kapatDugme.hidden = sabit && !acik;
                if (sabit && !acik) { yukleniyor.hidden = true; icerik.hidden = true; hataP.hidden = true; }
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
                panel.hidden = false;
                bos.hidden = true;
                kapatDugme.hidden = false;
                icerik.hidden = true;
                hataP.hidden = true;
                yukleniyor.hidden = false;
                bildir('');
                if (!sabitMi()) {
                    document.body.classList.add('panel-acik');
                    requestAnimationFrame(function () { panel.classList.add('np--acik'); });
                } else {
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
                acik = false;
                panel.classList.remove('np--acik');
                document.body.classList.remove('panel-acik');
                if (sabitMi()) {
                    // Sabit kipte panel kalır: boş duruma döner
                    icerik.hidden = true; yukleniyor.hidden = true; hataP.hidden = true;
                    bildir('');
                    sabitiUygula();
                } else {
                    panel.hidden = true;
                }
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
                Object.keys(zamanlayicilar).forEach(function (k) {
                    var z = zamanlayicilar[k];
                    clearTimeout(z.sayac);
                    delete zamanlayicilar[k];
                    z.is();
                });
                // Uçuştaki isteğin ardından bekleyen yeni değer de gönderilir
                eklentiler.satirlar().forEach(function (satir) {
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
                return acik && not && eklentiler.satirlar().some(function (satir) {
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
