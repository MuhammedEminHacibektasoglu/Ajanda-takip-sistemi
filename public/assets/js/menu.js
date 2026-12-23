/*
 * Profil açılır menüsü (her sayfada) ve Görevler alt sütunu: dar ekranda çekmece, "Liste ekle", her listede "…" (düzenle, sil),
 * etiketler (çizim, "…": yeniden adlandır, sil) ve rozet sayıları. Listeler sunucuda çizilir; ad/renk/simge değişince ya da liste eklenip silinince sayfa yeniden yüklenir
 * (bildirim Ajanda.sonrakiBildirim ile yeni sayfada gösterilir). Sayılar sayfa içinde Ajanda.menu ile güncellenir.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var veri = Ajanda.uygulamaVerisi();
    var kap = document.getElementById('menu-listeler');
    var ekleDugme = document.getElementById('liste-ekle');
    var sayac = 0;

    Ajanda.menu = {
        /** Listenin açık not sayısını (menü rozeti) yazar. */
        sayiAyarla: function (listeId, n) {
            var s = document.querySelector('[data-liste-sayi="' + listeId + '"]');
            if (s) s.firstChild.nodeValue = String(Math.max(0, n));
            veri.listeler.forEach(function (l) { if (l.id === listeId) l.acik_sayi = Math.max(0, n); });
        },
        sayiDegistir: function (listeId, fark) {
            var l = veri.listeler.filter(function (x) { return x.id === listeId; })[0];
            if (l) Ajanda.menu.sayiAyarla(listeId, l.acik_sayi + fark);
        },
        /** Bir görevin sayılan eski ve yeni etiketleri arasındaki farkı etiket sayılarına yansıtır. */
        etiketSayilari: function (eski, yeni) {
            if (!eski.length && !yeni.length) return;
            eski.forEach(function (e) { var k = Ajanda.etiketKaydi(e); k.sayi = Math.max(0, k.sayi - 1); });
            yeni.forEach(function (e) { Ajanda.etiketKaydi(e).sayi += 1; });
            etiketleriCiz();
        },
        /** Etiketler kartını yeniden çizer (yeni bir etiket kaydedilince). */
        etiketleriCiz: function () { etiketleriCiz(); }
    };
    // ---------- İpucu: Esc, odağı ve fareyi oynatmadan kapatır (WCAG 1.4.13); öğeden ayrılınca yine çalışır ----------
    document.addEventListener('keydown', function (o) {
        if (o.key !== 'Escape') return;
        document.querySelectorAll('#menu .menu__oge:hover, #menu .menu__oge:focus').forEach(function (oge) {
            oge.classList.add('ipucu-gizli');
            ['mouseleave', 'blur'].forEach(function (ad) {
                oge.addEventListener(ad, function () { oge.classList.remove('ipucu-gizli'); }, { once: true });
            });
        });
    });

    // ---------- Profil menüsü: aç/kapa, Esc ve dışarı tıklama tarayıcının popover'ından; burada durum ve klavye ----------
    var profilDugme = document.getElementById('profil-dugme');
    var profil = document.getElementById('profil-menu');
    if (profilDugme && profil) {
        var ogeler = profil.querySelectorAll('a, button');
        profil.addEventListener('toggle', function (o) {
            var acik = o.newState === 'open';
            profilDugme.setAttribute('aria-expanded', acik ? 'true' : 'false');
            if (acik) ogeler[0].focus();
        });
        profil.addEventListener('keydown', function (o) {
            var i = Array.prototype.indexOf.call(ogeler, document.activeElement), n = ogeler.length;
            var hedef = { ArrowDown: (i + 1) % n, ArrowUp: (i - 1 + n) % n, Home: 0, End: n - 1 }[o.key];
            if (hedef === undefined) return;
            o.preventDefault();
            ogeler[hedef].focus();
        });
        // Sekmeyle dışarı çıkınca kapanır
        profil.addEventListener('focusout', function (o) {
            var h = o.relatedTarget;
            if (h && h !== profilDugme && !profil.contains(h)) profil.hidePopover();
        });
    }

    if (!kap || !ekleDugme) return;

    // ---------- Dar ekran: alt sütun "Listeler" düğmesiyle açılan popover (Esc, dışarı tıklama ve tek açık popover tarayıcıdan) ----------
    var sutun = document.getElementById('gorev-sutun');
    var sutunAc = document.getElementById('gorev-sutun-ac');
    var dar = window.matchMedia('(max-width: 899px)');
    function sutunuUygula() {
        if (dar.matches) sutun.setAttribute('popover', 'auto');
        else { sutun.removeAttribute('popover'); sutunAc.setAttribute('aria-expanded', 'false'); }
    }
    sutunAc.hidden = false;
    dar.addEventListener('change', sutunuUygula);
    sutunuUygula();
    sutun.addEventListener('toggle', function (o) {
        var acik = o.newState === 'open';
        sutunAc.setAttribute('aria-expanded', acik ? 'true' : 'false');
        if (acik) (sutun.querySelector('[aria-current]') || sutun.querySelector('button')).focus();
        // Arka plana tıklayınca odak sütunu saran öğeye (#icerik) ya da gövdeye düşer: "Listeler" düğmesine döner
        else if (dar.matches && (document.activeElement.contains(sutun) || sutun.contains(document.activeElement))) sutunAc.focus();
    });
    // Sekmeyle dışarı çıkınca kapanır. Sütunu saran öğeye (#icerik) geçiş sayılmaz: çekmecede boş yere tıklamak
    // (Safari'de bağlantıya dokunmak da) odağı oraya verir
    sutun.addEventListener('focusout', function (o) {
        var h = o.relatedTarget;
        if (h && h !== sutunAc && !h.contains(sutun) && !sutun.contains(h) && sutun.matches(':popover-open')) sutun.hidePopover();
    });
    /** Pencere açılmadan çekmece kapanır; pencere kapanınca odak "Listeler" düğmesine döner. */
    function sutunuKapat() {
        if (!sutun.matches(':popover-open')) return;
        sutun.hidePopover();
        sutunAc.focus();
    }

    // ---------- Etiketler ----------
    var etiketKart = document.getElementById('etiket-kart');
    var etiketUl = document.getElementById('menu-etiketler');
    var seciliEtiket = Number(etiketKart.getAttribute('data-secili')) || null;

    function etiketleriCiz() {
        if (!etiketUl) return; // alt sütunsuz sayfa
        var odak = etiketUl.contains(document.activeElement) ? document.activeElement.getAttribute('data-odak') : null;
        var etiketler = veri.etiketler || [];
        etiketUl.replaceChildren.apply(etiketUl, etiketler.map(function (e) {
            var bag = el('a', { 'class': 'menu__oge', href: '/gorevler/etiket/' + e.id, title: e.ad, 'data-odak': 'etiket-' + e.id,
                'aria-current': e.id === seciliEtiket ? 'page' : null },
                Ajanda.ikon('etiket', 18), el('span', { 'class': 'menu__ad' }, e.ad),
                el('span', { 'class': 'menu__sayi' }, String(e.sayi), el('span', { 'class': 'gorsel-gizli' }, ' açık görev')));
            var daha = el('button', { type: 'button', 'class': 'menu__daha', 'aria-haspopup': 'menu', 'aria-expanded': 'false', 'data-odak': 'etiket-daha-' + e.id,
                'aria-label': e.ad + ' etiketi işlemleri' }, Ajanda.ikon('uc-nokta', 20));
            daha.addEventListener('click', function () {
                Ajanda.acilirMenu(daha, [
                    { ad: 'Yeniden adlandır…', ikon: 'gorunum-liste', calistir: function () { etiketAdla(e); } },
                    { ad: 'Sil…', ikon: 'cop', tehlike: true, calistir: function () { etiketSil(e); } }
                ]);
            });
            return el('li', { 'class': 'menu__liste' }, bag, daha);
        }));
        if (!etiketler.length) etiketUl.appendChild(el('li', { 'class': 'menu__bos soluk' }, 'Henüz etiket yok. Bir görevin ayrıntısından ekleyin.'));
        if (odak) { var h = etiketUl.querySelector('[data-odak="' + odak + '"]'); if (h) h.focus(); }
    }
    document.addEventListener('DOMContentLoaded', etiketleriCiz); // Ajanda.etiketKaydi (eklentiler.js) sonra yüklenir

    function etiketAdla(etiket) {
        sutunuKapat();
        var ad = el('input', { type: 'text', 'class': 'girdi', id: 'etiket-ad-girdi', maxlength: 50, autocomplete: 'off', 'aria-describedby': 'etiket-ad-hata' });
        ad.value = etiket.ad;
        var hata = el('p', { 'class': 'alan__hata', id: 'etiket-ad-hata', role: 'alert', hidden: '' });
        var iptal = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var kaydet = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, 'Kaydet');
        var form = el('form', { novalidate: '' }, el('div', { 'class': 'alan' }, el('label', { 'for': 'etiket-ad-girdi' }, 'Etiket adı'), ad, hata),
            el('div', { 'class': 'pencere__eylemler' }, iptal, kaydet));
        var pencere = Ajanda.pencere('Etiketi yeniden adlandır', form);
        ad.select();
        iptal.addEventListener('click', function () { pencere.close(); });
        form.addEventListener('submit', function (o) {
            o.preventDefault();
            hata.hidden = true;
            ad.removeAttribute('aria-invalid');
            kaydet.disabled = true;
            Ajanda.api('/api/etiketler/' + etiket.id, { yontem: 'POST', govde: { ad: ad.value } }).then(function (y) {
                kaydet.disabled = false;
                if (y.tamam) { Ajanda.sonrakiBildirim('Etiket güncellendi.'); window.location.reload(); return; }
                hata.textContent = (y.alanlar && y.alanlar.ad) || y.hata;
                hata.hidden = false;
                ad.setAttribute('aria-invalid', 'true');
                ad.focus();
            });
        });
    }

    function etiketSil(etiket) {
        sutunuKapat();
        var genel = el('p', { 'class': 'bildirim bildirim--hata', role: 'alert', hidden: '', tabindex: '-1' });
        var vazgec = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var onay = el('button', { type: 'button', 'class': 'dugme dugme--tehlike-dolu' }, 'Evet, etiketi sil');
        var pencere = Ajanda.pencere('Etiketi sil', [
            genel,
            el('p', null, '“' + etiket.ad + '” etiketi silinecek.'),
            el('p', { 'class': 'soluk' }, 'Görevler silinmez; yalnızca bu etiket üzerlerinden kalkar.'),
            el('div', { 'class': 'pencere__eylemler' }, vazgec, onay)
        ]);
        vazgec.focus();
        vazgec.addEventListener('click', function () { pencere.close(); });
        onay.addEventListener('click', function () {
            onay.disabled = true;
            Ajanda.api('/api/etiketler/' + etiket.id + '/sil', { yontem: 'POST', govde: {} }).then(function (y) {
                if (!y.tamam) { onay.disabled = false; genel.textContent = y.hata || 'Silinemedi.'; genel.hidden = false; genel.focus(); return; }
                Ajanda.sonrakiBildirim('“' + etiket.ad + '” etiketi silindi.');
                if (seciliEtiket === etiket.id) window.location.href = '/gorevler'; else window.location.reload();
            });
        });
    }

    function listeBul(id) { return veri.listeler.filter(function (l) { return l.id === id; })[0]; }
    function suAnkiListe() {
        var s = document.getElementById('notlar-sayfasi');
        return s ? Number(s.getAttribute('data-liste-id')) : null;
    }

    // ---------- Oluştur / düzenle penceresi ----------
    function secenekGrubu(baslik, ad, secenekler, secili, yuz) {
        var kutu = el('fieldset', { 'class': 'alan' }, el('legend', null, baslik));
        var sarma = el('div', { 'class': 'secenekler', role: 'radiogroup' });
        Object.keys(secenekler).forEach(function (kod) {
            var girdi = el('input', { type: 'radio', name: ad, value: kod, 'aria-label': secenekler[kod], title: secenekler[kod] });
            if (kod === secili) girdi.checked = true;
            sarma.appendChild(el('label', { 'class': 'secenek', 'data-renk': ad === 'lf-renk' ? kod : null }, girdi, yuz(kod))); // data-renk yalnızca renk seçeneğinde
        });
        kutu.appendChild(sarma);
        return kutu;
    }

    function listeFormu(mevcut) {
        sutunuKapat();
        var n = ++sayac;
        var sistem = !!(mevcut && mevcut.sistem);
        var ad = el('input', { type: 'text', id: 'lf-ad-' + n, 'class': 'girdi', maxlength: 24, autocomplete: 'off', 'aria-describedby': 'lf-hata-' + n });
        ad.value = mevcut ? mevcut.ad : '';
        if (sistem) ad.disabled = true;
        var adHata = el('p', { 'class': 'alan__hata', id: 'lf-hata-' + n, role: 'alert', hidden: '' });
        var genel = el('p', { 'class': 'bildirim bildirim--hata', role: 'alert', hidden: '', tabindex: '-1' });
        var renk = secenekGrubu('Renk', 'lf-renk', veri.renkler, mevcut ? mevcut.renk : 'adacayi', function () { return el('span', { 'class': 'secenek__yuz secenek__yuz--renk' }); });
        var simge = secenekGrubu('Simge', 'lf-simge', veri.simgeler, mevcut ? mevcut.ikon : 'notlar', function (kod) { return el('span', { 'class': 'secenek__yuz' }, Ajanda.ikon(kod, 20)); });
        var kaydet = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, mevcut ? 'Kaydet' : 'Oluştur');
        var iptal = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var form = el('form', { novalidate: '' }, genel,
            el('div', { 'class': 'alan' }, el('label', { 'for': 'lf-ad-' + n }, 'Ad'), ad,
                sistem ? el('p', { 'class': 'alan__yardim' }, 'Bu listenin adı değiştirilemez.') : null, adHata),
            renk, simge, el('div', { 'class': 'pencere__eylemler' }, iptal, kaydet));
        var pencere = Ajanda.pencere(mevcut ? 'Listeyi düzenle' : 'Yeni liste', form);
        iptal.addEventListener('click', function () { pencere.close(); });
        if (!sistem) ad.focus();

        form.addEventListener('submit', function (o) {
            o.preventDefault();
            [adHata, genel].forEach(function (p) { p.hidden = true; });
            ad.removeAttribute('aria-invalid');
            var govde = {
                renk: form.querySelector('input[name="lf-renk"]:checked').value,
                ikon: form.querySelector('input[name="lf-simge"]:checked').value
            };
            if (!sistem) govde.ad = ad.value;
            kaydet.disabled = true;
            Ajanda.api(mevcut ? '/api/listeler/' + mevcut.id : '/api/listeler', { yontem: 'POST', govde: govde }).then(function (y) {
                kaydet.disabled = false;
                if (y.tamam) {
                    Ajanda.sonrakiBildirim(mevcut ? 'Liste güncellendi.' : '“' + y.veri.ad + '” listesi oluşturuldu.');
                    if (mevcut) window.location.reload(); else window.location.href = '/gorevler/' + y.veri.id;
                    return;
                }
                var a = y.alanlar || {};
                if (a.ad) { adHata.textContent = a.ad; adHata.hidden = false; ad.setAttribute('aria-invalid', 'true'); ad.focus(); }
                else { genel.textContent = y.hata || 'Kaydedilemedi.'; genel.hidden = false; genel.focus(); }
            });
        });
    }

    // ---------- Silme onayı ----------
    function silOnayi(liste) {
        sutunuKapat();
        var genel = el('p', { 'class': 'bildirim bildirim--hata', role: 'alert', hidden: '', tabindex: '-1' });
        var vazgec = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var onay = el('button', { type: 'button', 'class': 'dugme dugme--tehlike-dolu' }, 'Evet, listeyi sil');
        var pencere = Ajanda.pencere('Listeyi sil', [
            genel,
            el('p', null, '“' + liste.ad + '” listesi silinecek.'),
            el('p', { 'class': 'soluk' }, 'İçindeki görevler silinmez; “Görevlerim” listesine taşınır. Bölümler silinir.'),
            el('div', { 'class': 'pencere__eylemler' }, vazgec, onay)
        ]);
        vazgec.focus();
        vazgec.addEventListener('click', function () { pencere.close(); });
        onay.addEventListener('click', function () {
            onay.disabled = true;
            Ajanda.api('/api/listeler/' + liste.id + '/sil', { yontem: 'POST', govde: {} }).then(function (y) {
                if (!y.tamam) { onay.disabled = false; genel.textContent = y.hata || 'Silinemedi.'; genel.hidden = false; genel.focus(); return; }
                var t = y.veri.tasinan;
                Ajanda.sonrakiBildirim('“' + liste.ad + '” listesi silindi.' + (t ? ' ' + t + ' görev “Görevlerim” listesine taşındı.' : ''));
                if (suAnkiListe() === liste.id) window.location.href = '/gorevler'; else window.location.reload();
            });
        });
    }

    // ---------- Olaylar ----------
    ekleDugme.addEventListener('click', function () { listeFormu(null); });
    kap.addEventListener('click', function (o) {
        var dugme = o.target.closest('[data-liste-daha]');
        if (!dugme) return;
        var liste = listeBul(Number(dugme.getAttribute('data-liste-daha')));
        if (!liste) return;
        var ogeler = [{ ad: 'Ad, renk ve simge…', ikon: 'gorunum-liste', calistir: function () { listeFormu(liste); } }];
        if (!liste.sistem) ogeler.push({ ad: 'Sil…', ikon: 'cop', tehlike: true, calistir: function () { silOnayi(liste); } });
        Ajanda.acilirMenu(dugme, ogeler);
    });
})();
