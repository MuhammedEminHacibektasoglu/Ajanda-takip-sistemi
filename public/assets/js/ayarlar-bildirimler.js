/*
 * Ayarlar → Bildirimler: tarayıcı bildirimi izni. Tarayıcı izni burada (kullanıcı tıklamasıyla) istenir; sayfa açılışında
 * ya da başka bir sayfada istenmez. Kutu işaretlenince izin henüz verilmemişse sorulur.
 * İzin tarayıcıya aittir (bu cihaz); "tarayıcı bildirimi açık" ayarı hesaba kaydedilir.
 */
(function () {
    'use strict';

    var kutu = document.getElementById('ab-tarayici-kutu');
    var durum = document.getElementById('ab-izin-durum');
    var dugme = document.getElementById('ab-izin-iste');
    if (!kutu || !durum || !dugme) return;

    function guncelle() {
        dugme.hidden = true;
        if (!('Notification' in window)) {
            durum.textContent = 'Bu tarayıcı site bildirimlerini desteklemiyor. Bildirimler yine de Gelen Kutusu'nda görünür.';
            return;
        }
        var izin = Notification.permission;
        if (izin === 'granted') {
            durum.textContent = 'Bu tarayıcıda bildirim izni verilmiş.';
        } else if (izin === 'denied') {
            durum.textContent = 'Bu site için bildirimler tarayıcıda engellenmiş. Açmak için adres çubuğundaki kilit simgesine tıkla, '
                + 'Bildirimler ayarını "İzin ver" yap ve sayfayı yenile.';
        } else {
            durum.textContent = 'Bu tarayıcıda henüz izin verilmedi.';
            dugme.hidden = false;
        }
    }

    function izinIste() {
        if (!('Notification' in window)) return Promise.resolve();
        // Eski tarayıcılar geri çağrı, yenileri söz döndürür
        return new Promise(function (coz) {
            var s = Notification.requestPermission(coz);
            if (s && typeof s.then === 'function') s.then(coz);
        }).then(guncelle);
    }

    dugme.addEventListener('click', izinIste);
    kutu.addEventListener('change', function () {
        if (kutu.checked && 'Notification' in window && Notification.permission === 'default') izinIste();
    });
    guncelle();
})();
