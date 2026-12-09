// Rehberli sorular: projenin ayırt edici fikri. Not hızlı eklemeyle KAYDEDİLDİKTEN SONRA, başlıktaki anahtar kelimeye
// göre küçük ve atlanabilir bir öneri çıkar ("Ne kadar sürecek?"); cevap nota özellik olarak eklenir.
// Not alırken önü kesilmez: kutu hep boş ve odaklı kalır, öneri kutunun altında sessizce (aria-live) belirir,
// odak çalınmaz. Esc ya da "Hepsini atla" öneriyi kapatır. Kurallar: includes/veri/sorular.php
// (anahtarlar kök hâlinde, ör. "yeme"; anahtarı boş "genel" soru önerilmez).
// Kullanan sayfalar: dosya sayfası (hızlı ekleme ve bölüm "+") ve Takvim (gün paneli).
'use strict';

(() => {
    const { el, ikon, veriOku, bildir } = window.Ajanda;

    const SORULAR = (veriOku('veri-sorular') || []).filter(s => s.anahtarlar.length > 0);
    const EN_COK_SORU = 2;   // bir not için en çok bu kadar öneri (hafif kalsın)

    const kucuk = (metin) => metin.toLocaleLowerCase('tr');

    /** Kullanıcının yazdığı değeri türüne göre düzenler ("250" → "₺250", "45" → "45 dk"). */
    function degerBicimle(tip, ham) {
        const deger = ham.trim();
        if (tip === 'para' && /^\d+([.,]\d+)?$/.test(deger)) return '₺' + deger;
        if (tip === 'sure' && /^\d+$/.test(deger)) return deger + ' dk';
        return deger;
    }

    /** Türe göre değer geçerli mi; geçersizse hata metni döner. */
    function degerDogrula(tip, deger) {
        if (!deger) return 'Bir değer yaz.';
        if (tip === 'sure' && !/\d/.test(deger)) return 'Süreyi sayıyla yaz, örneğin 45 ya da 1 sa 30 dk.';
        if (tip === 'sayi' && !/^\d+$/.test(deger)) return 'Yalnızca sayı yaz, örneğin 4.';
        if (tip === 'para' && !/^₺?\d+([.,]\d+)?$/.test(deger)) return 'Tutarı sayı olarak yaz, örneğin 250.';
        return '';
    }

    /** Başlığa uyan sorular: not zaten o özelliğe sahipse ve aynı özellik adı bir kez sorulur. */
    function eslesenSorular(not) {
        const metin = kucuk(not.baslik);
        const sahip = new Set(not.ozellikler.map(o => o.ad));
        const sonuc = [];
        for (const soru of SORULAR) {
            if (!soru.anahtarlar.some(a => metin.includes(a)) || sahip.has(soru.ozellik)) continue;
            sahip.add(soru.ozellik);
            sonuc.push(soru);
            if (sonuc.length === EN_COK_SORU) break;
        }
        return sonuc;
    }

    let aktif = null;   // { konteyner, odak, not, sorular, sira, ozellikEkle }

    function temizle() {
        if (!aktif) return;
        aktif.konteyner.replaceChildren();
        aktif = null;
    }

    /** Öneriyi kapatır; kullanıcı öneri içindeyse odak not kutusuna döner (arka arkaya not eklemeye devam eder). */
    function kapat(odagiDondur) {
        const odak = aktif?.odak;
        temizle();
        if (odagiDondur) odak?.focus();
    }

    function sonraki(icindeydi) {
        aktif.sira++;
        if (aktif.sira >= aktif.sorular.length) return kapat(icindeydi);
        ciz();
        if (icindeydi) aktif.konteyner.querySelector('button')?.focus();   // klavye kullanıcısı akışta kalır
    }

    function cevapla(soru, deger, icindeydi) {
        const ozellik = { ad: soru.ozellik, tip: soru.tip, deger };
        // Not bu arada silindi ya da başka yere taşındıysa öneri kapanır
        if (!aktif.ozellikEkle(ozellik)) return kapat(false);
        bildir(`“${aktif.not.baslik}” notuna ${soru.ozellik}: ${deger} eklendi`);
        sonraki(icindeydi);
    }

    function ciz() {
        const soru = aktif.sorular[aktif.sira];
        const kalan = aktif.sorular.length - aktif.sira - 1;
        const metinGirdi = soru.tip === 'metin';
        const ozel = el('input', {
            type: 'text', class: 'girdi', autocomplete: 'off',
            'aria-label': 'Kendi cevabın', placeholder: metinGirdi ? 'Yaz…' : 'Başka…',
            inputmode: soru.tip === 'sayi' || soru.tip === 'para' ? 'numeric' : false,
        });
        const hata = el('p', { class: 'not-hata', role: 'alert', hidden: true });

        const ozelCevap = () => {
            const deger = degerBicimle(soru.tip, ozel.value);
            const sorun = degerDogrula(soru.tip, deger);
            if (sorun) {
                hata.textContent = sorun;
                hata.hidden = false;
                ozel.setAttribute('aria-invalid', 'true');
                ozel.focus();
                return;
            }
            cevapla(soru, deger, true);
        };
        ozel.addEventListener('keydown', (olay) => {
            if (olay.key === 'Enter') { olay.preventDefault(); ozelCevap(); }
        });
        ozel.addEventListener('input', () => { hata.hidden = true; ozel.removeAttribute('aria-invalid'); });

        aktif.konteyner.replaceChildren(
            el('section', { class: 'oneri', 'aria-label': 'Öneri' },
                el('p', { class: 'oneri__soru' },
                    ikon('soru'),
                    el('span', {},
                        el('span', { class: 'oneri__not' }, `“${aktif.not.baslik}” için `),
                        soru.soru,
                    ),
                ),
                el('div', { class: 'oneri__cevaplar' },
                    ...soru.secenekler.map(deger =>
                        el('button', { type: 'button', class: 'secenek', 'data-deger': deger }, deger)),
                    el('span', { class: 'oneri__ozel' },
                        ozel,
                        el('button', { type: 'button', class: 'dugme dugme--ikincil', 'data-ozel-ekle': true }, 'Ekle'),
                    ),
                    el('button', { type: 'button', class: 'dugme dugme--hayalet', 'data-atla': true }, 'Atla'),
                    kalan > 0 ? el('button', { type: 'button', class: 'dugme dugme--hayalet', 'data-hepsini-atla': true }, 'Hepsini atla') : null,
                ),
                hata,
            ),
        );

        const kart = aktif.konteyner.firstElementChild;
        kart.addEventListener('click', (olay) => {
            const dugme = olay.target.closest('button');
            if (!dugme) return;
            if (dugme.dataset.deger !== undefined) cevapla(soru, dugme.dataset.deger, true);
            else if ('ozelEkle' in dugme.dataset) ozelCevap();
            else if ('atla' in dugme.dataset) sonraki(true);
            else if ('hepsiniAtla' in dugme.dataset) kapat(true);
        });
        kart.addEventListener('keydown', (olay) => {
            if (olay.key === 'Escape') { olay.stopPropagation(); kapat(true); }
        });
    }

    /**
     * Kaydedilen not için öneri gösterir.
     *   not        : { baslik, ozellikler[] }
     *   konteyner  : önerinin çizileceği (aria-live) kap
     *   odak       : kapanınca odağın döneceği not kutusu
     *   ozellikEkle(ozellik) : özelliği nota ekleyip ekranı günceller; not artık yoksa false döner
     */
    function oner(not, { konteyner, odak, ozellikEkle }) {
        temizle();
        const sorular = eslesenSorular(not);
        if (!sorular.length || !konteyner) return;
        aktif = { konteyner, odak, not, sorular, sira: 0, ozellikEkle };
        ciz();
    }

    window.Ajanda.rehber = { oner, temizle };
})();
