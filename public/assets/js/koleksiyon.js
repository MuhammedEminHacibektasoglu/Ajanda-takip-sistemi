/*
 * Tamamlananlar, Çöp kutusu ve etiket süzgeci: tüm listelerdeki ilgili notlar, listeye göre gruplu tek sütun.
 * Tamamlananlar: kutuyu kaldırmak notu kendi yerine döndürür (listeden çıkar). Çöp: Geri al ve iki adımlı Kalıcı sil.
 * Etiket: kutu işaretlenip kaldırılabilir (görev listede kalır); etiketi kaldırılan ya da çöpe atılan görev çıkar.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var O = Ajanda.notlarOrtak;
    var kok = document.getElementById('koleksiyon-sayfasi');
    if (!kok) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var mod = veri.mod;                                      // 'tamamlananlar' | 'cop' | 'etiket'
    var listeler = Ajanda.uygulamaVerisi().listeler;
    var notlar = veri.notlar;
    var bugun = veri.bugun;
    var govde = document.getElementById('notlar-govde');
    var bildirimP = document.getElementById('notlar-bildirim');
    var baslikH = document.getElementById('sayfa-baslik');
    var onaydaki = null;                                     // kalıcı silme onayı bekleyen not (Çöp)
    var acikSeriler = {};                                    // kalan tekrarları gösterilen seriler (yalnızca etiket sayfasında toplanır)
    var cikanlar = {};                                       // listeden çıkan görevler (id → son hâl): panelden geri dönebilir

    function bildir(mesaj, hata) {
        bildirimP.classList.toggle('nsayfa__bildirim--hata', !!hata);
        O.bildir(bildirimP, mesaj);
    }

    function yerMetni(n) { return n.liste_ad + ' › ' + n.bolum_ad; }

    /** Notlar sırasıyla gösterilen sırada (gruplar liste sırasıyla, grup içinde sunucu sırasıyla). */
    function gorunenSira() {
        var sonuc = [];
        listeler.forEach(function (l) {
            notlar.forEach(function (n) { if (n.liste_id === l.id) sonuc.push(n); });
        });
        return sonuc;
    }

    function ciz() {
        var odak = document.activeElement && govde.contains(document.activeElement) ? document.activeElement.getAttribute('data-odak') : null;
        var kap = document.createDocumentFragment();
        var sira = gorunenSira();
        if (!sira.length) {
            var bos = {
                cop: ['Çöp kutusu boş.', 'Çöpe attığınız görevler burada görünür.'],
                tamamlananlar: ['Henüz tamamlanmış görev yok.', 'Bir görevin kutusunu işaretlediğinizde burada görünür.'],
                etiket: ['Bu etiketi taşıyan görev yok.', 'Bir görevin ayrıntısından bu etiketi ekleyin.']
            }[mod];
            kap.appendChild(el('div', { 'class': 'kbos' },
                el('p', null, bos[0]),
                el('p', { 'class': 'soluk' }, bos[1]),
                el('a', { 'class': 'dugme dugme--ikincil', href: '/gorevler' }, 'Görevlere dön')));
        }
        listeler.forEach(function (l) {
            var grup = notlar.filter(function (n) { return n.liste_id === l.id; });
            if (!grup.length) return;
            var bolum = el('section', { 'class': 'kgrup', 'aria-labelledby': 'kgrup-' + l.id });
            bolum.appendChild(el('h2', { 'class': 'kgrup__ust', id: 'kgrup-' + l.id },
                el('span', { 'class': 'liste-kutu', 'data-renk': l.renk }, Ajanda.ikon(l.ikon, 16)), el('span', null, l.ad),
                el('span', { 'class': 'kgrup__sayi' }, String(grup.length), el('span', { 'class': 'gorsel-gizli' }, ' görev'))));
            var ul = el('ul', { 'class': 'ls-notlar' });
            if (mod === 'etiket') O.seriyeTopla(grup).forEach(function (s) { O.seriSatirlari(ul, s, acikSeriler, gorevSatiri, ciz); });
            else grup.forEach(function (n) { ul.appendChild(mod === 'cop' ? copSatiri(n) : gorevSatiri(n)); });
            bolum.appendChild(ul);
            kap.appendChild(bolum);
        });
        govde.replaceChildren(kap);
        if (odak) O.odakGeri(govde, [odak]);
    }

    function meta(n) {
        var m = el('span', { 'class': 'ls__meta' });
        if (n.onem) m.appendChild(Ajanda.onemRozeti(n.onem));
        var tekrar = O.tekrarIsareti(n);
        if (tekrar) m.appendChild(tekrar);
        var kisa = O.kisaTarih(n, bugun);
        if (kisa) m.appendChild(el('span', { 'class': 'ls__tarih', title: O.tamTarih(n) }, kisa));
        var ek = O.ekler(n);
        if (ek.sayi) {
            m.appendChild(el('span', { 'class': 'ls__ek', title: ek.adlar }, Ajanda.ikon('ek', 14),
                el('span', { 'aria-hidden': 'true' }, String(ek.sayi)), el('span', { 'class': 'gorsel-gizli' }, ek.sayi + ' eklenti: ' + ek.adlar)));
        }
        return m;
    }

    // ---------- Tamamlananlar ve etiket ----------
    function gorevSatiri(n) {
        var li = el('li', { 'class': 'ls' + (n.tamamlandi ? ' ls--bitti' : ''), 'data-not-id': n.id });
        li.appendChild(O.onayKutusu(n, function (isaret) {
            if (mod === 'etiket') isaretle(n, isaret); else if (!isaret) yenidenAc(n);
        }));
        var baslik = el('button', { type: 'button', 'class': 'ls__baslik', 'data-odak': 'not-' + n.id + '-baslik' }, n.baslik);
        baslik.addEventListener('click', function () { panel.ac(n.id, baslik); });
        li.append(baslik, meta(n), el('p', { 'class': 'ls__yer' }, yerMetni(n)));
        return li;
    }

    function yenidenAc(n) {
        var siradaki = komsu(n.id, 'baslik');
        Ajanda.api('/api/notlar/' + n.id, { yontem: 'POST', govde: { tamamlandi: false } }).then(function (y) {
            if (!y.tamam) { bildir('Kaydedilemedi: ' + y.hata, true); ciz(); return; }
            panel.guncelle(y.veri);
            cikar(n, y.veri, '“' + y.veri.baslik + '” yeniden açıldı, ' + yerMetni(y.veri) + ' yerine döndü.', siradaki);
        });
    }

    function isaretle(n, isaret) {
        Ajanda.api('/api/notlar/' + n.id, { yontem: 'POST', govde: { tamamlandi: isaret } }).then(function (y) {
            if (!y.tamam) { bildir('Kaydedilemedi: ' + y.hata, true); ciz(); return; }
            var i = notlar.findIndex(function (x) { return x.id === n.id; });
            O.menuSayilari(notlar[i], y.veri);
            notlar[i] = y.veri;
            O.siradakiniEkle(y.veri, notlar);
            O.seriyiAc(notlar, y.veri, acikSeriler);
            panel.guncelle(y.veri);
            bildir('“' + y.veri.baslik + '” ' + (isaret ? 'tamamlandı.' : 'yeniden açıldı.') + Ajanda.eklentiler.siradakiMetni(y.veri), !!y.veri.olusmadi);
            ciz();
        });
    }

    // ---------- Çöp kutusu ----------
    function copSatiri(n) {
        var li = el('li', { 'class': 'ls ls--cop', 'data-not-id': n.id });
        li.append(el('span', { 'class': 'ls__baslik' }, n.baslik), meta(n), el('p', { 'class': 'ls__yer' }, yerMetni(n)));
        var eylem = el('div', { 'class': 'cop-eylem' });
        if (onaydaki === n.id) {
            var vazgec = el('button', { type: 'button', 'class': 'dugme dugme--ikincil', 'data-odak': 'not-' + n.id + '-vazgec' }, 'Vazgeç');
            var evet = el('button', { type: 'button', 'class': 'dugme dugme--tehlike-dolu', 'data-odak': 'not-' + n.id + '-evet' }, 'Evet, kalıcı sil');
            vazgec.addEventListener('click', function () { onaydaki = null; ciz(); O.odakGeri(govde, ['not-' + n.id + '-kalici']); });
            evet.addEventListener('click', function () { kaliciSil(n); });
            eylem.append(el('p', { role: 'alert' }, '“' + n.baslik + '” kalıcı olarak silinecek. Bu işlem geri alınamaz.'), vazgec, evet);
        } else {
            var geri = el('button', { type: 'button', 'class': 'dugme dugme--ikincil', 'data-odak': 'not-' + n.id + '-geri',
                'aria-label': '“' + n.baslik + '” görevini geri al' }, Ajanda.ikon('geri-al', 18), el('span', null, 'Geri al'));
            var sil = el('button', { type: 'button', 'class': 'dugme dugme--tehlike', 'data-odak': 'not-' + n.id + '-kalici',
                'aria-label': '“' + n.baslik + '” görevini kalıcı sil' }, Ajanda.ikon('cop', 18), el('span', null, 'Kalıcı sil'));
            geri.addEventListener('click', function () { geriAl(n); });
            sil.addEventListener('click', function () { onaydaki = n.id; ciz(); O.odakGeri(govde, ['not-' + n.id + '-vazgec']); });
            eylem.append(geri, sil);
        }
        li.appendChild(eylem);
        return li;
    }

    function geriAl(n) {
        var siradaki = komsu(n.id, 'geri');
        Ajanda.api('/api/notlar/' + n.id + '/geri-al', { yontem: 'POST', govde: {} }).then(function (y) {
            if (!y.tamam) { bildir('Geri alınamadı: ' + y.hata, true); return; }
            cikar(n, y.veri, '“' + y.veri.baslik + '” geri alındı: ' + yerMetni(y.veri) + '.', siradaki);
        });
    }

    function kaliciSil(n) {
        var siradaki = komsu(n.id, 'geri');
        Ajanda.api('/api/notlar/' + n.id + '/kalici-sil', { yontem: 'POST', govde: {} }).then(function (y) {
            if (!y.tamam) { bildir('Silinemedi: ' + y.hata, true); return; }
            onaydaki = null;
            cikar(n, null, '“' + n.baslik + '” kalıcı olarak silindi.', siradaki);
        });
    }

    // ---------- Ortak ----------
    /** Silinecek notun komşusu (sonraki, yoksa önceki) için odak anahtarı; hiçbiri yoksa null. */
    function komsu(notId, ek) {
        var s = gorunenSira();
        var i = s.findIndex(function (x) { return x.id === notId; });
        var k = s[i + 1] || s[i - 1];
        return k ? 'not-' + k.id + '-' + ek : null;
    }

    /** Notu listeden çıkarır (yeni hâli menü sayılarına yansır), bildirir, odağı komşuya ya da başlığa verir. */
    function cikar(eski, yeni, mesaj, odakAnahtari) {
        var i = notlar.findIndex(function (x) { return x.id === eski.id; });
        if (i >= 0) {
            O.menuSayilari(notlar[i], yeni);
            notlar.splice(i, 1);
            if (yeni) cikanlar[yeni.id] = yeni;
        }
        bildir(mesaj);
        ciz();
        if (!(odakAnahtari && O.odakGeri(govde, [odakAnahtari]))) baslikH.focus();
    }

    // Çöp kutusunda panel açılmaz; sağda yalnızca boş durum durur
    var panel = Ajanda.notPaneli.kur({
        sabit: true,
        turler: veri.turler,
        listeler: listeler,
        onDegisti: function (yeni) {
            var i = notlar.findIndex(function (x) { return x.id === yeni.id; });
            var eski = i < 0 ? cikanlar[yeni.id] : notlar[i];
            if (!eski) return;
            O.menuSayilari(eski, yeni);
            O.siradakiniEkle(yeni, mod === 'etiket' ? notlar : null);
            var cikti = yeni.silindi ? 'çöp kutusuna taşındı.'
                : mod === 'tamamlananlar' && !yeni.tamamlandi ? 'yeniden açıldı, ' + yerMetni(yeni) + ' yerine döndü.'
                : mod === 'etiket' && !yeni.etiketler.some(function (e) { return e.id === veri.etiket_id; }) ? 'artık bu etiketi taşımıyor.'
                : null;
            if (cikti) {
                cikanlar[yeni.id] = yeni;
                if (i >= 0) {
                    notlar.splice(i, 1);
                    bildir('“' + yeni.baslik + '” ' + cikti + Ajanda.eklentiler.siradakiMetni(yeni));
                }
            } else {
                delete cikanlar[yeni.id];
                if (i < 0) notlar.push(yeni); else notlar[i] = yeni;
                O.seriyiAc(notlar, yeni, acikSeriler);
            }
            ciz();
        },
        onKapandi: function (neden, not) {
            if (not && !O.odakGeri(govde, ['not-' + not.id + '-baslik'])) baslikH.focus();
        }
    });

    var bekleyen = Ajanda.bekleyenBildirim();
    if (bekleyen) bildir(bekleyen);
    ciz();
    // Sabit panel açık görevi adrese yazar (?not=): yenilenince yine açılır
    var acilacak = Number(new URLSearchParams(location.search).get('not'));
    if (mod !== 'cop' && notlar.some(function (n) { return n.id === acilacak; })) panel.ac(acilacak, null);
})();
