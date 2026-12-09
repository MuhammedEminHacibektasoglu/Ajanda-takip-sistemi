// Ajanda: "Önceki günler" düğmesi bugünden önceki günleri (ve yalnızca onlardan oluşan ay başlıklarını) açıp kapatır.
// Sayfa yenilenmez. Geçmiş günler aynı sürekli listede, `data-gecmis hidden` ile başta gizli durur.
'use strict';

(() => {
    const dugme = document.getElementById('onceki-gunler');
    if (!dugme) return;   // geçmiş günde not yoksa düğme basılmaz

    const etiket = document.getElementById('onceki-gunler-etiket');
    const gecmisler = document.querySelectorAll('#ajanda-liste [data-gecmis]');

    dugme.addEventListener('click', () => {
        const acilacak = dugme.getAttribute('aria-expanded') !== 'true';
        gecmisler.forEach(oge => { oge.hidden = !acilacak; });
        dugme.setAttribute('aria-expanded', String(acilacak));
        etiket.textContent = acilacak ? 'Önceki günleri gizle' : 'Önceki günler';
        // Odak düğmede kalır; geçmiş günler düğmenin hemen altında, bugünden önce açılır
    });
})();
