/*
 * Yeni Görev: "Asistanla oluştur" penceresi. Bağlantı JS yokken /asistan'a gider; JS varken tıklama <dialog> açar.
 * Adım 1: not şablonları (GET /api/asistan; periyodikler hariç) · Adım 2: aynı soru akışı (asistan-akisi.js, Ajanda.asistanAkisi.kur).
 * Görev oluşunca pencere kapanır, sayfanın durum satırına bağlantılı mesaj yazılır, odak "Asistanla oluştur"a döner.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var tetik = document.querySelector('.yeni-not__asistan');
    var bildirim = document.getElementById('yn-bildirim');
    if (!tetik || !bildirim || !Ajanda.asistanAkisi) return;

    var sayac = 0;

    function ac() {
        var n = ++sayac;
        var baslikId = 'ya-baslik-' + n;
        var kapat = el('button', { type: 'button', 'class': 'asistan-pencere__kapat', 'aria-label': 'Pencereyi kapat' }, Ajanda.eklentiler.ikon('kapat', 20));
        var govde = el('div', { 'class': 'asistan-pencere__govde' });
        var pencere = el('dialog', { 'class': 'asistan-pencere', 'aria-labelledby': baslikId },
            el('div', { 'class': 'asistan-pencere__ust' }, el('h2', { id: baslikId }, 'Asistanla oluştur'), kapat),
            govde,
            el('p', { 'class': 'asistan-pencere__alt' }, el('a', { href: '/asistan' }, 'Asistan ayarları')));
        var sablonlar = null;   // GET /api/asistan'dan gelen not şablonları (sorularıyla)

        pencere.addEventListener('close', function () { pencere.remove(); tetik.focus(); });
        kapat.addEventListener('click', function () { pencere.close(); });

        function sablonListesi() {
            if (sablonlar === null) {
                govde.replaceChildren(el('p', { 'class': 'soluk', role: 'status' }, 'Şablonlar yükleniyor…'));
                Ajanda.api('/api/asistan').then(function (y) {
                    if (!y.tamam) { govde.replaceChildren(el('p', { 'class': 'bildirim bildirim--hata', role: 'alert' }, y.hata || 'Şablonlar yüklenemedi.')); return; }
                    sablonlar = y.veri.filter(function (s) { return s.tur === 'not'; });
                    sablonListesi();
                });
                return;
            }
            if (!sablonlar.length) {
                govde.replaceChildren(el('p', { 'class': 'bos-durum' }, 'Henüz görev şablonu yok. Aşağıdaki bağlantıdan şablon oluşturabilirsin.'));
                return;
            }
            var ul = el('ul', { 'class': 'asistan-pencere__liste' });
            sablonlar.forEach(function (s) {
                var d = el('button', { type: 'button', 'class': 'asistan-pencere__sablon' },
                    el('span', { 'class': 'asistan-pencere__ad' }, s.ad),
                    el('span', { 'class': 'soluk' }, s.soru_sayisi + ' soru · ' + s.hedef_ad + (s.hazir ? ' · Hazır' : '')));
                d.addEventListener('click', function () { akis(s); });
                ul.appendChild(el('li', null, d));
            });
            govde.replaceChildren(el('p', { 'class': 'soluk' }, 'Bir şablon seç; asistan soruları tek tek sorar.'), ul);
            ul.querySelector('button').focus();
        }

        function akis(s) {
            var kart = el('div', { 'class': 'ak__kart' });
            var duyuru = el('p', { 'class': 'gorsel-gizli', role: 'status', 'aria-live': 'polite' });
            var geri = el('button', { type: 'button', 'class': 'dugme dugme--ikincil asistan-pencere__geri' }, 'Şablonlara dön');
            geri.addEventListener('click', function () { sablonListesi(); });
            govde.replaceChildren(geri, el('p', { 'class': 'asistan-pencere__sablon-adi' }, s.ad), duyuru, kart);
            Ajanda.asistanAkisi.kur(kart, s, {
                duyuru: duyuru,
                basarili: function (not) {
                    bildirim.replaceChildren(el('p', { 'class': 'bildirim bildirim--basari' },
                        'Görev oluşturuldu: ' + not.baslik + ' · ',
                        el('a', { href: '/gorevler/' + not.liste_id + '?not=' + not.id }, 'Görüntüle')));
                    pencere.close();
                }
            });
        }

        document.body.appendChild(pencere);
        pencere.showModal();
        sablonListesi();
    }

    tetik.setAttribute('aria-haspopup', 'dialog');
    tetik.addEventListener('click', function (o) {
        if (o.button !== 0 || o.ctrlKey || o.metaKey || o.shiftKey || o.altKey) return;   // yeni sekmede açma serbest
        o.preventDefault();
        ac();
    });
})();
