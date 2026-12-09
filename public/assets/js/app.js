// Tüm sayfalarda çalışan ortak betik.
'use strict';

window.Ajanda = (() => {
    let bildirimZamanlayici;

    /** Sağ üstte kısa bir bildirim gösterir (ekran okuyucu da duyurur). */
    function bildir(mesaj) {
        const kutu = document.getElementById('bildirim');
        if (!kutu) return;
        kutu.textContent = mesaj;
        kutu.classList.add('bildirim--gorunur');
        clearTimeout(bildirimZamanlayici);
        bildirimZamanlayici = setTimeout(() => kutu.classList.remove('bildirim--gorunur'), 2600);
    }

    /** <template id="ikon-..."> içindeki SVG'nin bir kopyasını döndürür. */
    function ikon(ad) {
        const sablon = document.getElementById('ikon-' + ad);
        return sablon ? sablon.content.firstElementChild.cloneNode(true) : document.createTextNode('');
    }

    /** Küçük DOM yardımcısı: el('span', {class: 'cip'}, 'metin', baskaDugum) */
    function el(etiket, nitelikler = {}, ...cocuklar) {
        const dugum = document.createElement(etiket);
        for (const [ad, deger] of Object.entries(nitelikler)) {
            if (deger === false || deger == null) continue;
            if (ad === 'dataset') Object.assign(dugum.dataset, deger);
            else dugum.setAttribute(ad, deger === true ? '' : deger);
        }
        for (const cocuk of cocuklar) {
            if (cocuk == null || cocuk === false) continue;
            dugum.append(cocuk);   // metinler textContent gibi eklenir, HTML olarak yorumlanmaz
        }
        return dugum;
    }

    /** Sayfadaki <script type="application/json"> verisini okur. */
    function veriOku(id) {
        const dugum = document.getElementById(id);
        return dugum ? JSON.parse(dugum.textContent) : null;
    }

    /** "2026-11-30" → yerel Date (saat dilimi kaymasını önler). */
    function tarihCoz(iso) {
        const [y, a, g] = iso.split('-').map(Number);
        return new Date(y, a - 1, g);
    }

    /** Date → "2026-11-30" */
    function isoTarih(tarih) {
        const iki = n => String(n).padStart(2, '0');
        return `${tarih.getFullYear()}-${iki(tarih.getMonth() + 1)}-${iki(tarih.getDate())}`;
    }

    const uzunTarihBicimi = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long', weekday: 'long' });

    /** "30 Kasım Pazartesi" */
    function uzunTarih(iso) {
        return uzunTarihBicimi.format(tarihCoz(iso));
    }

    // Açılır paneller açılınca odak panelin içine taşınır (Esc ile kapanır, odak geri döner).
    document.addEventListener('toggle', (olay) => {
        const panel = olay.target;
        if (!(panel instanceof HTMLElement) || !panel.hasAttribute('popover')) return;
        if (olay.newState === 'open') {
            const ilk = panel.querySelector('button:not([hidden]), input:not([hidden]):not([type="hidden"]), textarea:not([hidden]), a[href]');
            const secili = panel.querySelector('input[type="radio"]:checked');
            (secili || ilk)?.focus();
        }
    }, true);

    // =====================================================================
    // Mobil menü çekmecesi (720px altı): ☰ ile açılır; Esc, örtüye dokunma ya da kapat düğmesi kapatır.
    // Açıkken arka plan `inert` olur (Tab ve ekran okuyucu menünün içinde kalır), kapanınca odak ☰'ye döner.
    // =====================================================================
    const menu    = document.getElementById('yan-menu');
    const menuAc  = document.getElementById('menu-ac');
    const menuKapat = document.getElementById('menu-kapat');
    const ortu    = document.getElementById('menu-ortu');
    const mobil   = window.matchMedia('(max-width: 720px)');

    function menuyuAyarla(acik, odagiDondur = true) {
        if (!menu || !menuAc) return;
        menu.dataset.acik = String(acik);
        menuAc.setAttribute('aria-expanded', String(acik));
        menuAc.setAttribute('aria-label', acik ? 'Menüyü kapat' : 'Menüyü aç');
        ortu.hidden = !acik;
        // Arka plan: menü dışındaki her şey (üst çubuk, sayfa içeriği, paneller)
        for (const oge of document.querySelectorAll('.uygulama > :not(#yan-menu):not(#menu-ortu), body > :not(.uygulama):not(script)')) {
            oge.inert = acik;
        }
        if (acik) {
            (menu.querySelector('[aria-current="page"]') || menuKapat).focus();
            menu.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' });
        } else if (odagiDondur) {
            menuAc.focus();
        }
    }

    if (menu && menuAc) {
        menuAc.addEventListener('click', () => menuyuAyarla(menu.dataset.acik !== 'true'));
        menuKapat.addEventListener('click', () => menuyuAyarla(false));
        ortu.addEventListener('click', () => menuyuAyarla(false));
        document.addEventListener('keydown', (olay) => {
            if (olay.key === 'Escape' && menu.dataset.acik === 'true') menuyuAyarla(false);
        });
        // Masaüstüne geçilirse çekmece durumu temizlenir (açık kalırsa arka plan `inert` takılı kalırdı)
        const masaustuneGectiyse = () => { if (!mobil.matches && menu.dataset.acik === 'true') menuyuAyarla(false, false); };
        mobil.addEventListener('change', masaustuneGectiyse);
        window.addEventListener('resize', masaustuneGectiyse);
    }

    return { bildir, ikon, el, veriOku, tarihCoz, isoTarih, uzunTarih };
})();
