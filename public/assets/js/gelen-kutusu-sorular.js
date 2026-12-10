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

    /** Ajanda.api HTTP durumunu vermez; 404/409'u ayırt etmek için yanıta `durum` eklenir. */
    function atlaIstegi(id) {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return fetch('/api/asistan/bekleyenler/' + encodeURIComponent(id) + '/atla', {
            method: 'POST', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': meta ? meta.content : '' },
            body: '{}'
        }).then(function (r) {
            return r.json().then(function (j) { j.durum = r.status; return j; });
        }).catch(function () { return { tamam: false, hata: 'Sunucuya ulaşılamadı. Bağlantınızı kontrol edin.' }; });
    }

    kap.addEventListener('click', function (o) {
        var dugme = o.target.closest('[data-atla]');
        if (!dugme) return;
        var kart = dugme.closest('[data-bekleyen]');
        dugme.disabled = true;
        atlaIstegi(kart.getAttribute('data-bekleyen')).then(function (y) {
            // 404/409: soru artık beklemiyor (başka sekmede cevaplandı/atlandı ya da kaçırıldı) → kart da kalkar
            var artikYok = !y.tamam && (y.durum === 404 || y.durum === 409);
            if (!y.tamam && !artikYok) {
                dugme.disabled = false;
                duyur('Soru atlanamadı: ' + y.hata, true);
                return;
            }
            var sonraki = kart.nextElementSibling || kart.previousElementSibling;
            kart.remove();
            if (artikYok) duyur('Bu soru artık beklemiyor.');
            else duyur('“' + kart.getAttribute('data-ad') + '” bugün için atlandı.');
            if (!kap.querySelector('[data-bekleyen]')) kap.hidden = true;
            var odak = sonraki && sonraki.querySelector('a, button');
            (odak || document.getElementById('gk-baslik')).focus();
        });
    });
})();
