// Özellikler sayfası: arama, tür filtresi ve sıralama (sayfa yenilenmeden).
// Kartlar PHP'den gelir; burada yalnızca gizlenir/gösterilir ve sırası değiştirilir.
// Sıra DOM'da da değiştirilir, böylece klavye ve ekran okuyucu sırası görünen sırayla aynı kalır.
'use strict';

(() => {
    const $ = (secici) => document.querySelector(secici);

    const form     = $('#kontrol');
    const aramaGirdi = $('#ozellik-ara');
    const sirala   = $('#ozellik-sirala');
    const turDugmeleri = [...document.querySelectorAll('[data-tur]')].filter(d => d.tagName === 'BUTTON');
    const izgara   = $('#ozellik-izgara');
    const ozet     = $('#sonuc-ozeti');
    const bos      = $('#bos-sonuc');
    const bosMetin = $('#bos-sonuc-metin');
    const temizle  = $('#filtreleri-temizle');

    /**
     * Aramada Türkçe karakterler ve büyük/küçük harf fark etmez:
     * "isin", "ISIN" ve "İşin" hepsi "İşin süresi"ni bulur.
     */
    function sadelestir(metin) {
        return metin
            .toLocaleLowerCase('tr')
            .replace(/ı/g, 'i')
            .normalize('NFD')
            .replace(/[̀-ͯ]/g, '');
    }

    // Kartları bir kez okuyup sadeleştirilmiş adı saklarız
    const kartlar = [...izgara.querySelectorAll('.ozellik-karti')].map(el => ({
        el,
        ad: el.dataset.ad,
        arama: sadelestir(el.dataset.ad),
        tur: el.dataset.tur,
        kullanim: Number(el.dataset.kullanim),
        eklenme: el.dataset.eklenme,   // Y-m-d: metin olarak karşılaştırılabilir
    }));

    const karsilastirma = {
        ad:       (a, b) => a.ad.localeCompare(b.ad, 'tr'),
        kullanim: (a, b) => b.kullanim - a.kullanim || a.ad.localeCompare(b.ad, 'tr'),
        eklenme:  (a, b) => b.eklenme.localeCompare(a.eklenme) || a.ad.localeCompare(b.ad, 'tr'),
    };

    let seciliTur = '';

    function guncelle() {
        const sorgu = sadelestir(aramaGirdi.value.trim());

        // Sırala (DOM sırası da değişir)
        const sirali = [...kartlar].sort(karsilastirma[sirala.value] || karsilastirma.ad);
        izgara.append(...sirali.map(k => k.el));

        // Süz
        let gorunen = 0;
        for (const k of kartlar) {
            const eslesir = (!seciliTur || k.tur === seciliTur) && (!sorgu || k.arama.includes(sorgu));
            k.el.hidden = !eslesir;
            if (eslesir) gorunen++;
        }

        // Özet ve boş durum
        const suzuluyor = sorgu || seciliTur;
        ozet.textContent = suzuluyor
            ? `${kartlar.length} özellikten ${gorunen} tanesi gösteriliyor`
            : `${kartlar.length} özellik`;

        const yok = gorunen === 0;
        bos.hidden = !yok;
        izgara.hidden = yok;
        if (yok) {
            const turAdi = turDugmeleri.find(d => d.dataset.tur === seciliTur)?.textContent;
            const parcalar = [];
            if (sorgu) parcalar.push(`“${aramaGirdi.value.trim()}” aramasına uyan`);
            if (seciliTur) parcalar.push(`${turAdi} türünde`);
            bosMetin.textContent = `${parcalar.join(' ve ')} özellik bulunamadı. Yazımı kontrol et, türü değiştir ya da filtreleri temizle.`;
        }
    }

    // --- Olaylar ---
    aramaGirdi.addEventListener('input', guncelle);
    sirala.addEventListener('change', guncelle);

    // Form hiçbir zaman gönderilmez (Enter sayfayı yenilemesin)
    form.addEventListener('submit', (olay) => olay.preventDefault());

    for (const dugme of turDugmeleri) {
        dugme.addEventListener('click', () => {
            seciliTur = dugme.dataset.tur;
            turDugmeleri.forEach(d => d.setAttribute('aria-pressed', String(d === dugme)));
            guncelle();
        });
    }

    temizle.addEventListener('click', () => {
        aramaGirdi.value = '';
        seciliTur = '';
        turDugmeleri.forEach(d => d.setAttribute('aria-pressed', String(d.dataset.tur === '')));
        guncelle();
        aramaGirdi.focus();   // basılan düğme gizlendi, odak aramaya döner
    });

    guncelle();
})();
