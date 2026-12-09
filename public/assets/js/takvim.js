// Takvim: gün seçimi, seçili günün paneli ve hızlı not ekleme, saat gruplarını aç/kapa, ızgarada ok tuşlarıyla gezinme.
// Gün düğmeleri `button[data-tarih]` olarak her görünümde (ay, hafta başlığı, yıl) aynı şekilde çalışır.
// Veritabanı yok: eklenen notlar yalnızca ekranda görünür, sayfa yenilenince sıfırlanır.
'use strict';

(() => {
    const { ikon, el, veriOku, uzunTarih, tarihCoz, isoTarih, bildir } = window.Ajanda;

    const NOTLAR = veriOku('veri-notlar');   // { "2026-11-30": [not, ...] }
    const TAKVIM = veriOku('veri-takvim');   // { bugun, secili, gorunum }

    const kapsayici = document.getElementById('takvim');
    const baslik  = document.getElementById('gun-paneli-baslik');   // Gün görünümünde panel yok
    const liste   = document.getElementById('gun-paneli-liste');
    const gunLink = document.getElementById('gun-paneli-gun');
    const ekleForm   = document.getElementById('gun-ekle');
    const ekleGirdi  = document.getElementById('gun-ekle-girdi');
    const ekleDosya  = document.getElementById('gun-ekle-dosya');
    const ekleHata   = document.getElementById('gun-ekle-hata');
    let seciliGun = TAKVIM.secili;   // hızlı ekleme bu güne yapılır

    // =====================================================================
    // Seçili günün paneli
    // =====================================================================

    /** Etiketin adı her zaman yazılır; renk yalnızca noktadır. */
    function etiketCipi(e) {
        return el('span', { class: 'ls__etiket', 'data-renk': e.renk },
            el('span', { class: 'ls__nokta', 'aria-hidden': 'true' }), e.ad);
    }

    function notSatiri(not) {
        const bitti = not.tamamlandi;
        const sonEk = [not.gun_etiketi, not.aralik].filter(Boolean).join(' · ');
        return el('li', { class: 'gun-notu' + (bitti ? ' gun-notu--bitti' : '') },
            el('span', { class: 'gun-notu__saat' }, not.zaman_etiketi || 'Gün boyu'),
            el('div', {},
                el('p', { class: 'gun-notu__baslik' },
                    not.baslik,
                    bitti ? el('span', { class: 'gorsel-gizli' }, ' (bitti)') : null,
                ),
                sonEk ? el('p', { class: 'gun-notu__devam' }, sonEk) : null,
                (not.ozellikler.length || not.hatirlatici || not.etiket_ayrinti.length || not.dosya_ad)
                    ? el('div', { class: 'gun-notu__meta' },
                        not.dosya_ad ? el('span', { class: 'gun-notu__dosya' }, not.dosya_ad) : null,
                        ...not.etiket_ayrinti.map(etiketCipi),
                        not.hatirlatici
                            ? el('span', { class: 'cip' }, ikon('zil'), el('span', { class: 'cip__deger' }, not.hatirlatici))
                            : null,
                        ...not.ozellikler.map(o =>
                            el('span', { class: 'cip', title: `${o.ad}: ${o.deger}` },
                                ikon(o.tip),
                                el('span', { class: 'cip__ad' }, o.ad),
                                el('span', { class: 'cip__deger' }, o.deger),
                            )
                        ),
                    )
                    : null,
            ),
        );
    }

    function paneliCiz(tarih) {
        seciliGun = tarih;
        if (!baslik) return;
        const notlar = [...(NOTLAR[tarih] || [])].sort((a, b) => (a.saat_satiri || '').localeCompare(b.saat_satiri || ''));
        baslik.textContent = (tarih === TAKVIM.bugun ? 'Bugün · ' : '') + uzunTarih(tarih);
        liste.replaceChildren(
            ...(notlar.length
                ? notlar.map(notSatiri)
                : [el('li', { class: 'bos-durum' }, 'Bu gün için not yok.')])
        );
        gunLink.href = '/takvim.php?gorunum=gun&tarih=' + encodeURIComponent(tarih);
    }

    const gunDugmeleri = () => [...kapsayici.querySelectorAll('button[data-tarih]')];

    function gunSec(dugme) {
        gunDugmeleri().forEach(g => g.setAttribute('aria-pressed', String(g === dugme)));
        paneliCiz(dugme.dataset.tarih);
        izgarayiOdakla(dugme, false);
        // Panel takvimin altındaysa (Hafta görünümü ve dar ekranlar) seçilince görünür olsun
        const panelEl = document.getElementById('gun-paneli');
        if (panelEl && panelEl.getBoundingClientRect().top >= kapsayici.getBoundingClientRect().bottom - 1) {
            panelEl.scrollIntoView({ block: 'nearest' });
        }
    }

    kapsayici.addEventListener('click', (olay) => {
        const dugme = olay.target.closest('button[data-tarih]');
        if (dugme && baslik) gunSec(dugme);
    });

    // =====================================================================
    // Izgarada klavye: tek tab durağı (roving tabindex) + ok tuşları
    // Ay ve Yıl ızgarasında yüzlerce gün düğmesi olabilir; hepsine Tab ile gitmek yerine
    // Tab ızgaraya girer, ok tuşları gezdirir (←/→ ±1 gün, ↑/↓ ±7 gün), Enter/Boşluk seçer.
    // =====================================================================

    const izgaraDugmeleri = [...kapsayici.querySelectorAll('.gun[data-tarih], .yil-gun[data-tarih]')];
    const tarihHaritasi = new Map(izgaraDugmeleri.map(d => [d.dataset.tarih, d]));

    function izgarayiOdakla(dugme, odakVer) {
        if (!izgaraDugmeleri.length || !izgaraDugmeleri.includes(dugme)) return;
        izgaraDugmeleri.forEach(d => { d.tabIndex = d === dugme ? 0 : -1; });
        if (odakVer) dugme.focus();
    }

    if (izgaraDugmeleri.length) {
        izgarayiOdakla(
            izgaraDugmeleri.find(d => d.getAttribute('aria-pressed') === 'true') || izgaraDugmeleri[0],
            false,
        );

        const adimlar = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
        kapsayici.addEventListener('keydown', (olay) => {
            const dugme = olay.target.closest('.gun[data-tarih], .yil-gun[data-tarih]');
            if (!dugme || !(olay.key in adimlar)) return;
            const gun = tarihCoz(dugme.dataset.tarih);
            gun.setDate(gun.getDate() + adimlar[olay.key]);
            const hedef = tarihHaritasi.get(isoTarih(gun));
            if (!hedef) return;           // ay/yıl sınırı: gezinmek için önceki/sonraki bağlantıları var
            olay.preventDefault();
            izgarayiOdakla(hedef, true);
        });
    }

    // =====================================================================
    // Hızlı ekleme: seçili güne, seçilen dosyaya, saatsiz not
    // =====================================================================

    let yeniNotSayaci = 0;

    /** Notu ekranda ilgili görünümlerin hücrelerine yansıtır (Ay noktaları, Yıl yoğunluğu, Hafta/Gün "Gün boyu" hücresi). */
    function gunuYenile(tarih) {
        const liste = NOTLAR[tarih] || [];
        const adet = liste.length;
        const tekler = liste.filter(o => o.gun_toplam === 1);
        const aciklama = (etiket) => `${etiket}${tarih === TAKVIM.bugun ? ', bugün' : ''}, ${adet ? adet + ' not' : 'not yok'}`;

        // Ay: noktalar ve ilk notun başlığı (bantlar çok günlük notlar içindir, değişmez)
        const ayHucre = kapsayici.querySelector(`.gun[data-tarih="${tarih}"]`);
        if (ayHucre) {
            ayHucre.setAttribute('aria-label', aciklama(uzunTarih(tarih)));
            ayHucre.querySelectorAll('.gun__noktalar, .gun__onizleme').forEach(e => e.remove());
            if (tekler.length) {
                ayHucre.append(
                    el('span', { class: 'gun__noktalar', 'aria-hidden': 'true' },
                        ...tekler.slice(0, 3).map(o => el('span', { class: 'nokta' + (o.tamamlandi ? ' nokta--bitti' : '') })),
                        tekler.length > 3 ? el('span', { class: 'gun__fazla' }, `+${tekler.length - 3}`) : null,
                    ),
                    el('span', { class: 'gun__onizleme', 'aria-hidden': 'true' }, tekler[0].baslik),
                );
            }
        }
        // Yıl: yoğunluk verisi (renklendirme askıda) ve ay toplamı
        const yilGun = kapsayici.querySelector(`.yil-gun[data-tarih="${tarih}"]`);
        if (yilGun) {
            yilGun.dataset.yogunluk = String(adet);
            yilGun.setAttribute('aria-label', aciklama(uzunTarih(tarih)));
            const toplamEl = yilGun.closest('.yil-ay').querySelector('[data-yogunluk-toplam]');
            const toplam = Number(toplamEl.dataset.yogunlukToplam) + 1;
            toplamEl.dataset.yogunlukToplam = String(toplam);
            toplamEl.textContent = `${toplam} not`;
        }
        // Hafta ve Gün: yeni not saatsizdir, "Gün boyu" satırına girer
        const hucre = kapsayici.querySelector(`td[data-tarih="${tarih}"][data-satir="saatsiz"]`);
        if (hucre) {
            let ul = hucre.querySelector('.saatli__notlar');
            if (!ul) { ul = el('ul', { class: 'saatli__notlar' }); hucre.append(ul); }
            const son = liste[liste.length - 1];
            ul.append(el('li', { class: 'saatli-not', title: son.baslik },
                el('span', { class: 'saatli-not__baslik' }, son.baslik)));
        }
    }

    ekleForm.addEventListener('submit', (olay) => {
        olay.preventDefault();
        const baslik = ekleGirdi.value.trim().replace(/\s+/g, ' ');
        if (!baslik) {
            ekleHata.textContent = 'Önce kısa bir not yaz.';
            ekleHata.hidden = false;
            ekleGirdi.setAttribute('aria-invalid', 'true');
            ekleGirdi.focus();
            return;
        }
        ekleHata.hidden = true;
        ekleGirdi.removeAttribute('aria-invalid');

        const dosyaAd = ekleDosya.selectedOptions[0].textContent;
        const not = {
            id: 5000 + (++yeniNotSayaci), baslik, dosya: ekleDosya.value, bolum: '', tamamlandi: false, silindi: false,
            tarih: seciliGun, saat: '', bitis_tarih: '', bitis_saat: '', etiketler: [], hatirlatici: '', ozellikler: [],
            gun_no: 1, gun_toplam: 1, ilk: true, son: true, zaman_etiketi: '', saat_satiri: '', gun_etiketi: '', aralik: '',
            dosya_ad: dosyaAd, dosya_renk: 'kraft', etiket_ayrinti: [],
        };
        (NOTLAR[seciliGun] ||= []).push(not);
        gunuYenile(seciliGun);
        paneliCiz(seciliGun);
        bildir(`“${baslik}” ${uzunTarih(seciliGun)} gününe eklendi (${dosyaAd})`);
        ekleGirdi.value = '';
        ekleGirdi.focus();   // arka arkaya not eklenebilsin

        // Rehberli soru önerisi (kayıttan sonra, atlanabilir): cevap nota özellik olarak eklenir
        window.Ajanda.rehber?.oner(not, {
            konteyner: document.getElementById('gun-ekle-oneri'),
            odak: ekleGirdi,
            ozellikEkle: (ozellik) => {
                not.ozellikler.push(ozellik);
                if (seciliGun === not.tarih) paneliCiz(seciliGun);   // panel başka güne geçtiyse dokunma
                return true;
            },
        });
    });
    ekleGirdi.addEventListener('input', () => { ekleHata.hidden = true; ekleGirdi.removeAttribute('aria-invalid'); });

    // =====================================================================
    // Saat grupları: "Öğleden önce" / "Öğleden sonra" aç-kapa
    // =====================================================================

    kapsayici.addEventListener('click', (olay) => {
        const dugme = olay.target.closest('[data-grup-ac]');
        if (!dugme) return;
        const acik = dugme.getAttribute('aria-expanded') !== 'true';
        dugme.setAttribute('aria-expanded', String(acik));
        dugme.closest('[data-grup]').querySelectorAll('tr[data-saat]').forEach(satir => { satir.hidden = !acik; });
    });

    paneliCiz(TAKVIM.secili);
})();
