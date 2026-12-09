/*
 * Not ayrıntı paneli (sağdan açılan). Aşama 4'te Notlar sayfası ve Takvim de kullanacak.
 *
 *   var panel = Ajanda.notPaneli.kur({ turler, listeler, onDegisti(not), onKapandi(neden, not) });
 *   panel.ac(notId, tetikleyici);   panel.kapat();   panel.acikMi();
 *
 * Değişiklikler anında kaydedilir: metin girdileri 500 ms bekletilir (debounce), seçiciler hemen gider.
 * Kaydedilemezse alan eski değerine döner ve bildirim verilir. neden: 'kapat' | 'cope'.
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
            var bildirim = document.getElementById('np-bildirim');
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
            var satirSayaci = 0;
            var kucuk = window.matchMedia('(max-width: 999px)');

            var eklentiler = E.liste(document.getElementById('np-eklentiler'), {
                grup: 'np',
                degisti: function (satir) {
                    satir.anahtar = satir.anahtar || 'e' + (++satirSayaci);
                    planla(satir.anahtar, BEKLEME, function () { eklentiKaydet(satir); });
                },
                kaldirIstegi: eklentiSil,
                anaSecildi: anaSec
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

            /** Bekleyen kaydetmeleri hemen çalıştırır; hepsi bitince çözülür. */
            function hepsiniKaydet() {
                Object.keys(zamanlayicilar).forEach(function (k) {
                    var z = zamanlayicilar[k];
                    clearTimeout(z.sayac);
                    delete zamanlayicilar[k];
                    z.is();
                });
                return Promise.all(bekleyen.slice());
            }

            function istek(adres, govde) {
                var p = Ajanda.api(adres, { yontem: 'POST', govde: govde || {} });
                bekleyen.push(p);
                p.then(function () { bekleyen.splice(bekleyen.indexOf(p), 1); });
                return p;
            }

            function guncelle(yeniNot) {
                not = yeniNot;
                if (secenekler.onDegisti) secenekler.onDegisti(not);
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
                onemli.setAttribute('aria-pressed', not.onemli ? 'true' : 'false');
                olusturma.textContent = not.olusturma_gosterim;
                secicileriDoldur();
                eklentiler.temizle();
                not.eklentiler.forEach(function (e) { eklentiler.ekle(turDe(e), e.deger, e.id, e.ana_tarih); });
                bildir('');
            }

            function baslikHataGoster(m) {
                baslikHata.textContent = m;
                baslikHata.hidden = !m;
                if (m) baslik.setAttribute('aria-invalid', 'true'); else baslik.removeAttribute('aria-invalid');
            }

            // ---------- Çekirdek alanlar ----------
            /** Alanları kaydeder; olmazsa o alanlar sunucudaki eski değerlerine döner. */
            function cekirdekKaydet(alanlar) {
                return istek('/api/notlar/' + not.id, alanlar).then(function (y) {
                    if (y.tamam) {
                        guncelle(y.veri);
                        return true;
                    }
                    bildir('Kaydedilemedi: ' + y.hata + ' Eski değer geri yüklendi.', true);
                    // Yalnızca kaydedilemeyen alan eski değerine döner
                    if ('baslik' in alanlar) baslik.value = not.baslik;
                    if ('tamamlandi' in alanlar) tamamlandi.checked = not.tamamlandi;
                    if ('onemli' in alanlar) onemli.setAttribute('aria-pressed', not.onemli ? 'true' : 'false');
                    if ('liste_id' in alanlar || 'bolum_id' in alanlar) {
                        listeSec.value = String(not.liste_id);
                        bolumleriDoldur();
                    }
                    return false;
                });
            }

            baslik.addEventListener('input', function () {
                baslikHataGoster('');
                planla('baslik', BEKLEME, function () {
                    var v = baslik.value.trim();
                    if (v === '') { baslikHataGoster('Başlık boş olamaz.'); return; }
                    if (v !== not.baslik) cekirdekKaydet({ baslik: v });
                });
            });
            baslik.addEventListener('blur', function () {
                if (baslik.value.trim() === '' && not) { baslik.value = not.baslik; baslikHataGoster(''); }
            });
            baslik.addEventListener('keydown', function (o) {
                if (o.key === 'Enter') { o.preventDefault(); baslik.blur(); }
            });
            tamamlandi.addEventListener('change', function () { cekirdekKaydet({ tamamlandi: tamamlandi.checked }); });
            onemli.addEventListener('click', function () {
                var yeni = onemli.getAttribute('aria-pressed') !== 'true';
                onemli.setAttribute('aria-pressed', yeni ? 'true' : 'false');
                cekirdekKaydet({ onemli: yeni });
            });
            listeSec.addEventListener('change', function () {
                var liste = listeler.filter(function (l) { return l.id === Number(listeSec.value); })[0];
                // Sunucu yeni listenin ilk bölümüne koyar; yanıt gelince bölüm seçicisi eşlenir
                bolumSec.replaceChildren();
                (liste ? liste.bolumler : []).forEach(function (b) { bolumSec.appendChild(el('option', { value: b.id }, b.ad)); });
                cekirdekKaydet({ liste_id: Number(listeSec.value) }).then(function (tamam) { if (tamam) bolumSec.value = String(not.bolum_id); });
            });
            bolumSec.addEventListener('change', function () { cekirdekKaydet({ bolum_id: Number(bolumSec.value) }); });

            // ---------- Eklentiler ----------
            function eklentiKaydet(satir) {
                var d = satir.oku();
                if (satir.mesgul()) return;
                if (satir.id === null) {
                    // Taslak: değer girilince ilk kez kaydedilir
                    if (d === null || satir.kaydediliyor) return;
                    satir.kaydediliyor = true;
                    istek('/api/notlar/' + not.id + '/eklentiler', { tur_id: satir.tur.id, deger: d, ana_tarih: satir.tur.tip === 'tarih' && satir.ana })
                        .then(function (y) {
                            satir.kaydediliyor = false;
                            if (!y.tamam) { satir.hataGoster(y.hata); return; }
                            satir.id = y.veri.eklenti.id;
                            guncelle(y.veri.not);
                            eklentiler.sunucuyaEsle(not);
                            bildir(satir.tur.ad + ' eklendi.');
                        });
                    return;
                }
                if (d === null) {
                    satir.girdi.yaz(satir.sonDeger);
                    satir.hataGoster('Değer boş olamaz. Eklentiyi silmek için kaldır düğmesini kullanın.');
                    return;
                }
                istek('/api/eklentiler/' + satir.id, { deger: d }).then(function (y) {
                    if (y.tamam) {
                        guncelle(y.veri.not);
                        eklentiler.sunucuyaEsle(not);
                        bildir(satir.tur.ad + ' kaydedildi.');
                        return;
                    }
                    satir.girdi.yaz(satir.sonDeger); // geri al
                    satir.hataGoster(y.hata + ' Eski değer geri yüklendi.');
                    bildir('Kaydedilemedi: ' + y.hata, true);
                });
            }

            function eklentiSil(satir) {
                if (satir.id === null) {
                    clearTimeout(zamanlayicilar[satir.anahtar] && zamanlayicilar[satir.anahtar].sayac);
                    delete zamanlayicilar[satir.anahtar];
                    var yuklemeId = satir.tur.tip === 'dosya' ? satir.oku() : null;
                    if (yuklemeId) Ajanda.api('/api/yuklemeler/' + yuklemeId + '/sil', { yontem: 'POST', govde: {} });
                    eklentiler.sil(satir);
                    ekleDugme.focus();
                    return;
                }
                istek('/api/eklentiler/' + satir.id + '/sil').then(function (y) {
                    if (!y.tamam) { satir.hataGoster(y.hata); bildir('Silinemedi: ' + y.hata, true); return; }
                    eklentiler.sil(satir);
                    guncelle(y.veri.not);
                    eklentiler.sunucuyaEsle(not);
                    bildir(satir.tur.ad + ' kaldırıldı.');
                    ekleDugme.focus();
                });
            }

            function anaSec(satir, onceki) {
                if (satir.id === null) return; // taslak: kaydedilirken ana_tarih olarak gider
                istek('/api/notlar/' + not.id + '/ana-tarih', { eklenti_id: satir.id }).then(function (y) {
                    if (y.tamam) {
                        guncelle(y.veri.not);
                        eklentiler.sunucuyaEsle(not);
                        bildir('Ana tarih değişti.');
                    } else {
                        eklentiler.anaAyarla(onceki);
                        bildir('Ana tarih değiştirilemedi: ' + y.hata, true);
                    }
                });
            }

            function taslakEkle(tur) {
                var satir = eklentiler.ekle(tur, null);
                satir.odakla();
                if (satir.oku() !== null) { // evet/hayır gibi her zaman değeri olan türler hemen kaydedilir
                    satir.anahtar = 'e' + (++satirSayaci);
                    planla(satir.anahtar, 0, function () { eklentiKaydet(satir); });
                }
            }
            ekleDugme.addEventListener('click', function () {
                E.turMenusu({
                    turler: turler, ankraj: ekleDugme, odakDon: ekleDugme, secildi: taslakEkle,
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
                istek('/api/notlar/' + not.id + '/cope-at').then(function (y) {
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

            function ac(notId, tetik) {
                tetikleyici = tetik || document.activeElement;
                acik = true;
                panel.hidden = false;
                icerik.hidden = true;
                hataP.hidden = true;
                yukleniyor.hidden = false;
                bildir('');
                document.body.classList.add('panel-acik');
                requestAnimationFrame(function () { panel.classList.add('np--acik'); });
                gorunumuUygula();
                panel.focus();
                return Ajanda.api('/api/notlar/' + notId).then(function (y) {
                    yukleniyor.hidden = true;
                    if (!y.tamam) {
                        hataP.textContent = y.hata || 'Not açılamadı.';
                        hataP.hidden = false;
                        return;
                    }
                    not = y.veri;
                    doldur();
                    icerik.hidden = false;
                });
            }

            function kapatTemiz(neden) {
                acik = false;
                panel.classList.remove('np--acik');
                panel.hidden = true;
                document.body.classList.remove('panel-acik');
                gorunumuUygula();
                var donus = tetikleyici;
                tetikleyici = null;
                if (donus && document.body.contains(donus) && typeof donus.focus === 'function') donus.focus();
                if (secenekler.onKapandi) secenekler.onKapandi(neden, not);
            }

            /** Bekleyen değişiklikler kaydedilince kapanır; kaydedilemeyen varsa açık kalır. */
            function kapat() {
                if (!acik) return Promise.resolve();
                return hepsiniKaydet().then(function (sonuclar) {
                    var basarisiz = sonuclar.some(function (y) { return y && y.tamam === false; });
                    if (basarisiz) {
                        bildir('Kaydedilemeyen değişiklikler var. Düzeltin ya da yeniden deneyin.', true);
                        return;
                    }
                    kapatTemiz('kapat');
                });
            }

            document.getElementById('np-kapat').addEventListener('click', kapat);
            ortu.addEventListener('click', kapat);
            document.addEventListener('keydown', function (o) {
                // Tür menüsü ve pencere (dialog) kendi Esc'lerini işler
                if (o.key === 'Escape' && acik && !o.defaultPrevented && !document.querySelector('dialog[open]')) kapat();
            });

            return { ac: ac, kapat: kapat, acikMi: function () { return acik; } };
        }
    };
})();
