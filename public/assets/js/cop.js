// Çöp kutusu: "Geri al" ve iki adımlı "Kalıcı sil". Sayfa yenilenmez; veritabanı yok, yenilenince sıfırlanır.
'use strict';

(() => {
    const { bildir } = window.Ajanda;

    const liste = document.getElementById('cop-liste');
    const bos = document.getElementById('cop-bos');
    const sayi = document.getElementById('cop-sayi');
    const baslik = document.getElementById('cop-baslik');

    function sayiyiGuncelle() {
        const adet = liste.children.length;
        sayi.textContent = `${adet} not`;
        liste.hidden = adet === 0;
        bos.hidden = adet > 0;
    }

    /** Satır kalkınca odak kaybolmasın: sıradaki satırın ilk düğmesine, yoksa sayfa başlığına gider. */
    function satiriKaldir(satir) {
        const sonraki = satir.nextElementSibling || satir.previousElementSibling;
        satir.remove();
        sayiyiGuncelle();
        (sonraki?.querySelector('button') || baslik).focus();
    }

    liste.addEventListener('click', (olay) => {
        const satir = olay.target.closest('.cs');
        if (!satir) return;
        const eylemler = satir.querySelector('[data-eylemler]');
        const onay = satir.querySelector('[data-onay]');

        if (olay.target.closest('[data-geri-al]')) {
            // Not kendi dosyasına ve bölümüne döner (silindi işareti kalkar)
            const ad = satir.dataset.baslik, yer = satir.dataset.yer;
            satiriKaldir(satir);
            bildir(`“${ad}” geri alındı → ${yer}`);
        } else if (olay.target.closest('[data-kalici-sil]')) {
            eylemler.hidden = true;
            onay.hidden = false;
            onay.querySelector('[data-vazgec]').focus();   // güvenli seçenek (Vazgeç) odakta başlar
        } else if (olay.target.closest('[data-vazgec]')) {
            onay.hidden = true;
            eylemler.hidden = false;
            eylemler.querySelector('[data-kalici-sil]').focus();
        } else if (olay.target.closest('[data-kalici-evet]')) {
            const ad = satir.dataset.baslik;
            satiriKaldir(satir);
            bildir(`“${ad}” kalıcı olarak silindi`);
        }
    });
})();
