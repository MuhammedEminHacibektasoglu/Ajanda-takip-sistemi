/* Yönetim paneli: onay pencereleri (<dialog>) ve hesap silme onayı. Pencereler sunucudan hazır gelir. */
(function () {
    'use strict';

    // Düğme data-pencere-ac="id" ile pencereyi açar; Esc ve "Vazgeç" kapatır, odak düğmeye döner (tarayıcı yapar)
    document.querySelectorAll('[data-pencere-ac]').forEach(function (dugme) {
        dugme.addEventListener('click', function () {
            var pencere = document.getElementById(dugme.getAttribute('data-pencere-ac'));
            if (pencere && typeof pencere.showModal === 'function') pencere.showModal();
        });
    });
    document.querySelectorAll('[data-pencere-kapat]').forEach(function (dugme) {
        dugme.addEventListener('click', function () { dugme.closest('dialog').close(); });
    });

    // Silme: e-posta adresi birebir yazılmadan (büyük/küçük harf farkı yok) düğme "devre dışı" görünür ve gönderilmez.
    // Gerçek disabled kullanılmaz: odak sırası bozulmasın (Vazgeç'ten sonra Tab düğmeye gelsin). Asıl denetim sunucudadır.
    var girdi = document.querySelector('[data-onay-girdi]');
    var hedef = document.querySelector('[data-onay-hedef]');
    var gonder = document.querySelector('[data-onay-gerekli]');
    if (girdi && hedef && gonder) {
        var eslesiyor = function () { return girdi.value.trim().toLowerCase() === hedef.textContent.trim().toLowerCase(); };
        var denetle = function () { gonder.setAttribute('aria-disabled', eslesiyor() ? 'false' : 'true'); };
        girdi.addEventListener('input', denetle);
        gonder.closest('form').addEventListener('submit', function (olay) {
            if (!eslesiyor()) { olay.preventDefault(); girdi.focus(); }
        });
        denetle();
    }
})();
