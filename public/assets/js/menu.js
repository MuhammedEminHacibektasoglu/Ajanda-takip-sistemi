/*
 * Sol menüdeki "Görevler" bölümünün aç/kapa durumu ve liste yönetimi: "Liste ekle", her listede "…" (düzenle, sil) ve rozet sayıları.
 * Menü sunucuda çizilir; ad/renk/simge değişince ya da liste eklenip silinince sayfa yeniden yüklenir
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
        }
    };
    // ---------- "Görevler" bölümünü aç/kapat (durum localStorage'da; sayfa bölümün içindeyse hep açık) ----------
    var bolumDugme = document.getElementById('menu-gorevler-dugme');
    var bolumIcerik = document.getElementById('menu-gorevler');
    if (bolumDugme && bolumIcerik) {
        var ANAHTAR = 'menu-gorevler-acik';
        var zorunluAcik = document.getElementById('menu-gorevler-bolum').getAttribute('data-icinde') === '1';
        var bolumAyarla = function (acik) {
            bolumDugme.setAttribute('aria-expanded', acik ? 'true' : 'false');
            bolumIcerik.hidden = !acik;
        };
        var kayitli = true;
        try { kayitli = window.localStorage.getItem(ANAHTAR) !== '0'; } catch (h) { /* depolama kapalı: açık kalır */ }
        bolumAyarla(zorunluAcik || kayitli);
        bolumDugme.addEventListener('click', function () {
            var acik = bolumDugme.getAttribute('aria-expanded') !== 'true';
            bolumAyarla(acik);
            // Bölümün içindeki bir sayfada kapatmak yalnızca bu sayfa için; kalıcı tercih yazılmaz (sonraki sayfada yine açılır)
            if (zorunluAcik) return;
            try { window.localStorage.setItem(ANAHTAR, acik ? '1' : '0'); } catch (h) { /* yok say */ }
        });
    }

    if (!kap || !ekleDugme) return;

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

    function listeFormu(mevcut, odakDon) {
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
    ekleDugme.addEventListener('click', function () { listeFormu(null, ekleDugme); });
    kap.addEventListener('click', function (o) {
        var dugme = o.target.closest('[data-liste-daha]');
        if (!dugme) return;
        var liste = listeBul(Number(dugme.getAttribute('data-liste-daha')));
        if (!liste) return;
        var ogeler = [{ ad: 'Ad, renk ve simge…', ikon: 'gorunum-liste', calistir: function () { listeFormu(liste, dugme); } }];
        if (!liste.sistem) ogeler.push({ ad: 'Sil…', ikon: 'cop', tehlike: true, calistir: function () { silOnayi(liste); } });
        Ajanda.acilirMenu(dugme, ogeler);
    });
})();
