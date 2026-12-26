/* Yeni Görev sayfası: başlık, liste/bölüm, önem (0-3), eklentiler; tek API çağrısıyla kaydeder, sayfa yenilenmez. */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = Ajanda.eklentiler;
    var kok = document.getElementById('yeni-not');
    if (!kok) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var turler = veri.turler;
    var listeler = veri.listeler;

    var baslik = document.getElementById('yn-baslik');
    var baslikHata = document.getElementById('yn-baslik-hata');
    var sayac = document.getElementById('yn-sayac');
    var listeDugme = document.getElementById('yn-liste');
    var onemli = document.getElementById('yn-onemli');
    var ekleDugme = document.getElementById('yn-eklenti-ekle');
    var kaydetDugme = document.getElementById('yn-kaydet');
    var bildirim = document.getElementById('yn-bildirim');
    var eklentiBolumu = document.querySelector('.yeni-not__eklentiler');
    var eklentiUl = document.getElementById('yn-eklentiler');
    var kaydediyor = false;

    // ---------- Liste ve bölüm seçici (tek düğme + açılır menü) ----------
    var secili = { liste: null, bolum: null };

    function listeBul(id) { return listeler.filter(function (l) { return l.id === id; })[0]; }
    function seciliAyarla(l, b) {
        secili = { liste: l, bolum: b };
        var etiket = 'Liste: ' + l.ad + ' / ' + b.ad;
        listeDugme.setAttribute('aria-label', etiket);
        listeDugme.title = etiket;
        var kutu = el('span', { 'class': 'liste-kutu', 'data-renk': l.renk }, Ajanda.ikon(l.ikon, 18));
        listeDugme.replaceChildren(kutu, el('span', { 'class': 'yn-yuvarlak__ad' }, l.bolumler.length > 1 ? l.ad + ' / ' + b.ad : l.ad));
    }
    var varsayilan = listeBul(veri.varsayilanListe) || listeler[0];
    seciliAyarla(varsayilan, varsayilan.bolumler[0]);

    var acikListeMenusu = null;
    function listeMenusuAc() {
        if (acikListeMenusu) { acikListeMenusu(true); return; }
        var kutu = el('div', { 'class': 'acilir-menu yn-liste-menu', role: 'menu', 'aria-label': 'Liste ve bölüm seç' });
        var dugmeler = [];
        function oge(l, b, etiket, ekSinif) {
            var d = el('button', { type: 'button', role: 'menuitemradio', tabindex: '-1',
                'aria-checked': (secili.bolum && secili.bolum.id === b.id) ? 'true' : 'false',
                'class': 'acilir-menu__oge yn-liste-menu__oge' + ekSinif }, el('span', null, etiket));
            d.addEventListener('click', function () { seciliAyarla(l, b); kapat(true); });
            dugmeler.push(d);
            return d;
        }
        listeler.forEach(function (l) {
            var grup = el('div', { role: 'group' });
            if (l.bolumler.length > 1) grup.setAttribute('aria-label', l.ad); // tek bölümlüde öğe zaten liste adını taşır
            if (l.bolumler.length === 1) {
                // Tek bölümlü liste doğrudan seçilir
                var tek = oge(l, l.bolumler[0], l.ad, ' yn-liste-menu__oge--liste');
                tek.insertBefore(el('span', { 'class': 'liste-kutu', 'data-renk': l.renk }, Ajanda.ikon(l.ikon, 16)), tek.firstChild);
                grup.appendChild(tek);
            } else {
                grup.appendChild(el('div', { 'class': 'yn-liste-menu__baslik', 'aria-hidden': 'true' },
                    el('span', { 'class': 'liste-kutu', 'data-renk': l.renk }, Ajanda.ikon(l.ikon, 16)), el('span', null, l.ad)));
                l.bolumler.forEach(function (b) { grup.appendChild(oge(l, b, b.ad, '')); });
            }
            kutu.appendChild(grup);
        });
        function kapat(odakDon) {
            document.removeEventListener('mousedown', disariTikla, true);
            document.removeEventListener('keydown', tus, true);
            window.removeEventListener('resize', kapatSessiz);
            window.removeEventListener('scroll', kaydirildi, true);
            kutu.remove();
            listeDugme.setAttribute('aria-expanded', 'false');
            acikListeMenusu = null;
            if (odakDon) listeDugme.focus();
        }
        function kapatSessiz() { kapat(false); }
        function kaydirildi(o) { if (!kutu.contains(o.target)) kapat(false); } // menünün kendi kaydırması kapatmaz
        function disariTikla(o) { var d = document.querySelector('dialog[open]'); if (d && !d.contains(kutu)) return; if (!kutu.contains(o.target) && !listeDugme.contains(o.target)) kapat(false); }
        function tus(o) {
            var d = document.querySelector('dialog[open]'); if (d && !d.contains(kutu)) return; 
            var i = dugmeler.indexOf(document.activeElement);
            if (o.key === 'Escape') { o.preventDefault(); o.stopPropagation(); kapat(true); }
            else if (o.key === 'ArrowDown') { o.preventDefault(); dugmeler[(i + 1) % dugmeler.length].focus(); }
            else if (o.key === 'ArrowUp') { o.preventDefault(); dugmeler[(i - 1 + dugmeler.length) % dugmeler.length].focus(); }
            else if (o.key === 'Home') { o.preventDefault(); dugmeler[0].focus(); }
            else if (o.key === 'End') { o.preventDefault(); dugmeler[dugmeler.length - 1].focus(); }
            else if (o.key === 'Tab') { listeDugme.focus(); kapat(false); } // Tab varsayılanı düğmeden sonraki denetime geçer
        }
        document.body.appendChild(kutu);
        var k = listeDugme.getBoundingClientRect();
        var g = kutu.offsetWidth, y = kutu.offsetHeight;
        kutu.style.left = Math.max(8, Math.min(k.left, window.innerWidth - g - 8)) + 'px';
        kutu.style.top = (k.bottom + 4 + y > window.innerHeight ? Math.max(8, k.top - y - 4) : k.bottom + 4) + 'px';
        listeDugme.setAttribute('aria-expanded', 'true');
        document.addEventListener('mousedown', disariTikla, true);
        document.addEventListener('keydown', tus, true);
        window.addEventListener('resize', kapatSessiz);
        window.addEventListener('scroll', kaydirildi, true);
        acikListeMenusu = kapat;
        var secilen = dugmeler.filter(function (d) { return d.getAttribute('aria-checked') === 'true'; })[0] || dugmeler[0];
        secilen.focus();
    }
    listeDugme.addEventListener('click', listeMenusuAc);

    // Önem düğmesi: simge + "Önem" + ad
    function onemCiz(n) {
        Ajanda.onemDugmesiniCiz(onemli, n);
        onemli.firstChild.after(el('span', null, 'Önem'));
        onemli.setAttribute('aria-label', 'Önem: ' + Ajanda.ONEM_ADLARI[n] + '. Değiştirmek için basın');
    }
    onemCiz(0);
    onemli.addEventListener('click', function () {
        var yeni = (Number(onemli.dataset.onem) + 1) % Ajanda.ONEM_ADLARI.length; // Yok→Düşük→Orta→Yüksek→Yok
        onemCiz(yeni);
        bildirim.replaceChildren(el('p', { 'class': 'gorsel-gizli' }, 'Önem: ' + Ajanda.ONEM_ADLARI[yeni] + '.')); // role=status: sesli duyurulur
    });

    // ---------- Başlık ----------
    function baslikHataGoster(mesaj) {
        baslikHata.textContent = mesaj || '';
        baslikHata.hidden = !mesaj;
        if (mesaj) baslik.setAttribute('aria-invalid', 'true'); else baslik.removeAttribute('aria-invalid');
    }
    baslik.addEventListener('input', function () {
        baslikHataGoster('');
        // Sayaç yalnızca sona yaklaşınca görünür
        var uzunluk = baslik.value.length;
        sayac.hidden = uzunluk < 100;
        sayac.textContent = uzunluk + ' / 120';
    });

    // ---------- Etiketler (görevle birlikte kaydedilir) ----------
    var etiketler = []; // {ad}
    var kucult = function (s) { return s.toLocaleLowerCase('tr'); };
    var etiketAlani = Ajanda.etiketAlani(document.getElementById('yn-etiketler'), {
        ekle: function (ad) {
            ad = ad.replace(/\s+/g, ' ');
            if (!etiketler.some(function (e) { return kucult(e.ad) === kucult(ad); })) etiketler.push({ ad: ad });
            etiketAlani.ciz(etiketler);
        },
        kaldir: function (e) {
            etiketler.splice(etiketler.indexOf(e), 1);
            etiketAlani.ciz(etiketler);
        }
    });
    etiketAlani.ciz(etiketler);

    // ---------- Eklentiler ----------
    var liste = E.liste(document.getElementById('yn-eklentiler'), {
        degisti: tekrariGuncelle,
        kaldirIstegi: function (satir) {
            // Yüklenmiş ama notla birlikte hiç kaydedilmeyecek dosya sunucuda yetim kalmasın
            if (satir.tur.tip === 'dosya') {
                var yuklemeId = satir.oku();
                if (yuklemeId) Ajanda.api('/api/yuklemeler/' + yuklemeId + '/sil', { yontem: 'POST', govde: {} });
            }
            liste.sil(satir);
            tekrariGuncelle();
            bolumuGuncelle();
            ekleDugme.focus();
        }
    });

    /** Gün ya da dosya değişince Zaman satırındaki tekrar bilgisi yenilenir. */
    function tekrariGuncelle() { liste.satirlar().forEach(function (s) { if (s.tekrar) s.tekrar.guncelle(); }); }

    // Eklenti yoksa bölüm hiç görünmez (boş durum yazısı yok)
    function bolumuGuncelle() { eklentiBolumu.hidden = !eklentiUl.children.length; }

    function eklentiEkle(tur) {
        if (liste.engel(tur)) return; // görevde zaten Zaman eklentisi varsa ikincisi eklenmez (menüde de devre dışı)
        var satir = liste.ekle(tur, null);
        if (tur.tip === 'tarih') {
            satir.tekrar = E.tekrarSecici(function () { var d = satir.oku(); return d && d.tarih; },
                function () { return liste.satirlar().some(function (s) { return s.tur.tip === 'dosya' && s.oku(); }); });
            satir.eleman.appendChild(satir.tekrar.eleman);
        }
        bolumuGuncelle(); // odakla() görünür öğede çalışsın
        satir.odakla();
    }

    function menuAc(odakDon) {
        E.turMenusu({
            turler: turler,
            engel: liste.engel,
            ankraj: ekleDugme,
            odakDon: odakDon,
            secildi: eklentiEkle,
            yeniTur: function () {
                E.turDialogu({
                    onKaydet: function (tur) {
                        turler.push(tur);
                        eklentiEkle(tur);
                    }
                });
            }
        });
    }
    ekleDugme.addEventListener('click', function () { menuAc(ekleDugme); });

    // "/" menüyü açar: boş başlıkta ve eklenti bölümünde (metin girdilerinde "/" normal karakterdir)
    baslik.addEventListener('keydown', function (o) {
        if (o.key === '/' && baslik.value === '' && !o.isComposing && !o.ctrlKey && !o.metaKey && !o.altKey) {
            o.preventDefault();
            menuAc(baslik);
        } else if (o.key === 'Enter' && !o.isComposing) {
            o.preventDefault();
            kaydet();
        }
    });
    eklentiBolumu.addEventListener('keydown', function (o) {
        var hedef = o.target;
        var yazmaAlani = hedef.matches('input:not([type="checkbox"]):not([type="radio"]):not([type="file"]), textarea, select');
        if (o.key === '/' && !yazmaAlani && !o.isComposing && !o.ctrlKey && !o.metaKey && !o.altKey) {
            o.preventDefault();
            menuAc(hedef);
        }
    });
    // Ctrl/Cmd+Enter her yerde kaydeder
    kok.addEventListener('keydown', function (o) {
        if (o.key === 'Enter' && (o.ctrlKey || o.metaKey)) {
            o.preventDefault();
            kaydet();
        }
    });

    // ---------- Kaydet ----------
    function bildir(tur, icerik) {
        var parcalar = [].concat(icerik);
        bildirim.replaceChildren(el.apply(null, ['p', { 'class': 'bildirim bildirim--' + tur }].concat(parcalar)));
    }

    function sifirla() {
        baslik.value = '';
        sayac.hidden = true;
        liste.temizle();
        bolumuGuncelle();
        onemCiz(0);
        etiketler = [];
        etiketAlani.girdi.value = '';
        etiketAlani.hata('');
        etiketAlani.ciz(etiketler);
        // Liste ve bölüm seçimi kalır: art arda aynı yere not eklemek kolay olsun
        baslik.focus();
    }

    function kaydet() {
        if (kaydediyor) return;
        bildirim.replaceChildren();
        var metin = baslik.value.trim();
        if (metin === '') {
            baslikHataGoster('Başlık boş olamaz.');
            baslik.focus();
            return;
        }
        etiketAlani.gonder(); // girdide kalan yazı da etiket olur
        var kalemler = [];
        var satirlar = [];
        var mesgul = null;
        var ilkIstemciHatasi = null;
        var tekrar = null;
        liste.satirlar().forEach(function (s) {
            s.hataTemizle();
            if (s.mesgul()) { mesgul = s; return; }
            if (s.tekrar) {
                if (s.tekrar.hata()) { ilkIstemciHatasi = ilkIstemciHatasi || (s.oku() ? s.tekrar : s); return; }
                tekrar = s.tekrar;
            }
            var d = s.oku();
            if (d === null) return; // boş eklentiler kaydedilmez
            var m = s.istemciHatasi();
            if (m) { s.hataGoster(m); ilkIstemciHatasi = ilkIstemciHatasi || s; return; }
            kalemler.push({ tur_id: s.tur.id, deger: d });
            satirlar.push(s);
        });
        if (mesgul) {
            mesgul.hataGoster('Dosya yükleniyor, bitmesini bekleyin.');
            return;
        }
        if (ilkIstemciHatasi) { ilkIstemciHatasi.odakla(); return; }

        kaydediyor = true;
        kaydetDugme.disabled = true;
        Ajanda.api('/api/notlar', {
            yontem: 'POST',
            govde: {
                baslik: metin, liste_id: secili.liste.id, bolum_id: secili.bolum.id,
                onem: Number(onemli.dataset.onem), eklentiler: kalemler,
                etiketler: etiketler.map(function (e) { return e.ad; }),
                tekrar: tekrar && tekrar.oku()
            }
        }).then(function (y) {
            kaydediyor = false;
            kaydetDugme.disabled = false;
            if (y.tamam) {
                y.veri.etiketler.forEach(Ajanda.etiketKaydi);
                bildir('basari', [
                    !y.veri.seri ? 'Görev kaydedildi · ' : y.veri.seri.surekli ? 'Görev kaydedildi, tamamlayınca sıradaki oluşur · ' : 'Görev ve ' + (y.veri.seri.toplam - 1) + ' tekrarı kaydedildi · ',
                    el('a', { href: '/gorevler/' + y.veri.liste_id + '?not=' + y.veri.id }, 'Görüntüle'),
                    ' · ',
                    el('a', { href: '/asistan/sablon/yeni?not=' + y.veri.id }, 'Bu görevi şablon yap')
                ]);
                sifirla();
                return;
            }
            if (y.vazgecildi) { bildir('bilgi', 'Çakışma nedeniyle kaydedilmedi. Görev olduğu gibi duruyor.'); return; }
            var a = y.alanlar || {};
            var ilkHata = null;
            if (a.baslik) { baslikHataGoster(a.baslik); ilkHata = baslik; }
            if (a.etiketler) { etiketAlani.hata(a.etiketler); ilkHata = ilkHata || etiketAlani.girdi; }
            satirlar.forEach(function (s, i) {
                if (a['eklentiler.' + i]) {
                    s.hataGoster(a['eklentiler.' + i]);
                    ilkHata = ilkHata || s;
                }
            });
            if (tekrar && (a.son_tarih || a.siklik)) { tekrar.hataGoster(a.son_tarih || a.siklik); ilkHata = ilkHata || tekrar; }
            if (a.eklentiler) bildir('hata', a.eklentiler);
            else if (!ilkHata) bildir('hata', y.hata || 'Görev kaydedilemedi.');
            if (ilkHata === baslik || ilkHata === etiketAlani.girdi) ilkHata.focus(); else if (ilkHata) ilkHata.odakla();
        });
    }
    kaydetDugme.addEventListener('click', kaydet);

    baslik.focus();
})();
