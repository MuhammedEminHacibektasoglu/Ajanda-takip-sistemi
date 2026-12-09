/* /not/{id}: ayrıntı panelini açık getirir (geçici tam sayfa görünümü; Aşama 4'te Notlar sayfası paneli kendisi açacak). */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var sayfa = document.getElementById('not-sayfasi');
    if (!sayfa) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var notId = Number(sayfa.getAttribute('data-not-id'));
    var copMesaji = document.getElementById('not-sayfasi-cop');

    var panel = Ajanda.notPaneli.kur({
        turler: veri.turler,
        listeler: veri.listeler,
        onDegisti: function (not) { document.querySelector('.sayfa-baslik').textContent = not.baslik; },
        onKapandi: function (neden) {
            if (neden !== 'cope') {
                window.location.href = '/yeni-not';
                return;
            }
            // Çöpe atıldı: geri alma ve dönüş seçenekleri
            var geriAl = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Geri al');
            geriAl.addEventListener('click', function () {
                Ajanda.api('/api/notlar/' + notId + '/geri-al', { yontem: 'POST', govde: {} }).then(function (y) {
                    if (y.tamam) window.location.reload();
                });
            });
            copMesaji.replaceChildren('Not çöpe atıldı. ', geriAl, ' ', el('a', { href: '/yeni-not' }, 'Yeni Not'));
            copMesaji.hidden = false;
            geriAl.focus();
        }
    });
    panel.ac(notId, null);
})();
