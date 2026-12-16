/*
 * Asistan şablon listesi (ve hazır şablonun salt okunur sayfası): Kopyala, periyodik anahtar (etkinleştir/kapat), Sil.
 * Düğmeler [data-eylem] taşır; kart [data-sablon]. Değişiklikler sayfa yenilenmeden kartta görünür, #as-bildirim (aria-live) duyurur.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var bildirimP = document.getElementById('as-bildirim');

    function bildir(mesaj) {
        if (bildirimP) bildirimP.textContent = mesaj;
    }

    function kopyala(kok, dugme) {
        var ad = kok.getAttribute('data-ad');
        dugme.disabled = true;
        Ajanda.api('/api/asistan/' + kok.getAttribute('data-sablon') + '/kopyala', { yontem: 'POST', govde: {} }).then(function (y) {
            dugme.disabled = false;
            if (!y.tamam) { bildir('Kopyalanamadı: ' + y.hata); return; }
            Ajanda.sonrakiBildirim('“' + ad + '” kopyalandı. Şimdi kendi şablonunu düzenleyebilirsin.');
            window.location.href = '/asistan/sablon/' + y.veri.id;
        });
    }

    function anahtar(kart, dugme) {
        var acik = dugme.getAttribute('aria-checked') === 'true';
        var ad = kart.getAttribute('data-ad');
        dugme.disabled = true;
        Ajanda.api('/api/asistan/' + kart.getAttribute('data-sablon') + (acik ? '/kapat' : '/etkinlestir'), { yontem: 'POST', govde: {} }).then(function (y) {
            dugme.disabled = false;
            if (!y.tamam) { bildir('Değiştirilemedi: ' + y.hata); return; }
            var s = y.veri;
            dugme.setAttribute('aria-checked', s.aktif ? 'true' : 'false');
            dugme.querySelector('[data-anahtar-yazi]').textContent = s.aktif ? 'Açık' : 'Kapalı';
            kart.querySelector('[data-sonraki]').textContent = s.aktif && s.sonraki_metin ? ' · Sonraki: ' + s.sonraki_metin : '';
            // Hazır şablon etkinleşince kullanıcıya özel kopyası oluşur: "İncele" artık o kopyanın "Düzenle"sidir
            var baglanti = kart.querySelector('[data-duzenle]');
            if (baglanti && s.id !== Number(kart.getAttribute('data-sablon'))) {
                baglanti.href = '/asistan/sablon/' + s.id;
                baglanti.textContent = 'Düzenle';
                baglanti.setAttribute('aria-label', ad + ' şablonunu düzenle');
            }
            bildir(s.aktif ? '“' + ad + '” açıldı. Sonraki soru: ' + s.sonraki_metin + '.' : '“' + ad + '” kapatıldı.');
        });
    }

    function sil(kart, dugme) {
        var ad = kart.getAttribute('data-ad');
        var vazgec = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var evet = el('button', { type: 'button', 'class': 'dugme dugme--tehlike-dolu' }, 'Evet, sil');
        var hata = el('p', { 'class': 'alan__hata', role: 'alert', hidden: '' });
        var pencere = Ajanda.pencere('Şablonu sil', [
            el('p', null, '“' + ad + '” şablonu silinecek. Bu şablonla oluşturduğun görevler silinmez.'),
            hata,
            el('div', { 'class': 'pencere__eylemler' }, vazgec, evet)
        ], { kapandi: function () { if (dugme.isConnected) dugme.focus(); } });
        vazgec.addEventListener('click', function () { pencere.close(); });
        vazgec.focus();
        evet.addEventListener('click', function () {
            evet.disabled = true;
            Ajanda.api('/api/asistan/' + kart.getAttribute('data-sablon') + '/sil', { yontem: 'POST', govde: {} }).then(function (y) {
                if (!y.tamam) { evet.disabled = false; hata.textContent = y.hata; hata.hidden = false; return; }
                var sonraki = kart.nextElementSibling || kart.previousElementSibling;
                var bolum = kart.closest('[data-bolum]');
                kart.remove();
                pencere.close();
                bildir('“' + ad + '” silindi.');
                var odak = sonraki && sonraki.querySelector('a, button');
                (odak || (bolum && bolum.querySelector('h2'))).focus();
            });
        });
    }

    document.addEventListener('click', function (o) {
        var dugme = o.target.closest('[data-eylem]');
        if (!dugme) return;
        var kart = dugme.closest('[data-sablon]');
        if (!kart) return;
        var eylem = dugme.getAttribute('data-eylem');
        if (eylem === 'kopyala') kopyala(kart, dugme);
        else if (eylem === 'anahtar') anahtar(kart, dugme);
        else if (eylem === 'sil') sil(kart, dugme);
    });
})();
