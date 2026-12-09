/*
 * Gelen Kutusu'ndaki bekleyen periyodik soru kartları (kartları sunucu çizer, bkz. parcalar/gelen-kutusu-sorular.php).
 * "Cevapla" asistan akışına bağlantıdır; "Bugün atla" kaydı atlandı yapar (POST /api/asistan/bekleyenler/{id}/atla),
 * kartı kaldırır, durumu #gk-bildirim'de duyurur ve odağı sıradaki karta (yoksa sayfa başlığına) taşır.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var kap = document.getElementById('gk-sorular');
    if (!kap) return;

    function duyur(mesaj, hata) {
        var p = document.getElementById('gk-bildirim');
        if (!p) return;
        p.textContent = mesaj;
        p.classList.toggle('gk__bildirim--hata', !!hata);
    }

    kap.addEventListener('click', function (o) {
        var dugme = o.target.closest('[data-atla]');
        if (!dugme) return;
        var kart = dugme.closest('[data-bekleyen]');
        dugme.disabled = true;
        Ajanda.api('/api/asistan/bekleyenler/' + kart.getAttribute('data-bekleyen') + '/atla', { yontem: 'POST', govde: {} }).then(function (y) {
            if (!y.tamam) {
                dugme.disabled = false;
                duyur('Soru atlanamadı: ' + y.hata, true);
                return;
            }
            var sonraki = kart.nextElementSibling || kart.previousElementSibling;
            kart.remove();
            duyur('“' + kart.getAttribute('data-ad') + '” bugün için atlandı.');
            if (!kap.querySelector('[data-bekleyen]')) kap.hidden = true;
            var odak = sonraki && sonraki.querySelector('a, button');
            (odak || document.getElementById('gk-baslik')).focus();
        });
    });
})();
