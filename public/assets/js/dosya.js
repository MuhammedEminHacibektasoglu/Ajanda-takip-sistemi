// Dosya sayfası, Liste / Kanban / Zaman çizelgesi görünümleri: hızlı ekleme, bölümler (ekle/yeniden adlandır/sil),
// tamamlama, bölümler arası taşıma (sürükle-bırak + düğme), zaman çizelgesi ve sağdaki not ayrıntı paneli.
// Liste ve Kanban AYNI DOM'u paylaşır (CSS farklı gösterir); Zaman çizelgesi aynı not modelinden çizilir.
// Görünüm değişince sayfa yenilenmez, böylece bir görünümde yapılan değişiklik öbürlerinde de görünür.
// Not verisi sayfaya JSON olarak gelir (`veri-notlar`); satırlar PHP'den basılır, JS günceller/taşır/çizer.
// Koleksiyon kipi (Etiket ve Tamamlandı sayfaları, `data-mod="koleksiyon"`): gruplar bölüm değil DOSYAdır; hızlı ekleme,
// bölüm yönetimi, Kanban ve Zaman çizelgesi yoktur. Not, sayfanın süzgecine (etiketli / tamamlanmış) uymaz hale gelince
// (etiket kaldırıldı, tamamlama geri alındı) listeden çıkar ve eski yerine (kendi dosyası/bölümü) döner.
// Veritabanı yok: tüm değişiklikler sayfa yenilenince sıfırlanır.
'use strict';

(() => {
    const { bildir, ikon, el, veriOku, tarihCoz } = window.Ajanda;

    const DOSYA     = veriOku('veri-dosya');         // { id, ad, bolumler: [{id, ad}] }
    const DOSYALAR  = veriOku('veri-dosyalar');      // tüm dosyalar (bölüm listesi için)
    const ETIKETLER = veriOku('veri-etiketler');     // [{id, ad, renk}]
    const BASLANGIC = veriOku('veri-baslangic');     // { bugun }
    const notlar    = new Map(veriOku('veri-notlar').map(n => [n.id, n]));

    const $ = (secici) => document.querySelector(secici);
    const duzen      = $('#dosya-duzen');
    const bolumlerEl = $('#bolumler');
    const hizliForm  = $('#hizli-ekle');
    const hizliGirdi = $('#hizli-ekle-girdi');
    const hizliHata  = $('#hizli-ekle-hata');

    let gorunum = duzen.dataset.gorunum;   // 'liste' | 'kanban' | 'zaman'
    const koleksiyon = duzen.dataset.mod === 'koleksiyon';
    const FILTRE = veriOku('veri-filtre');   // koleksiyon kipi: { tur: 'etiket', etiket } | { tur: 'tamamlandi' }

    /** Notun bulunduğu grubun kimliği: koleksiyonda dosya, dosya sayfasında bölüm. */
    const grup = (not) => (koleksiyon ? not.dosya : not.bolum);

    // Zaman çizelgesi öğeleri (sunucu boş kabuğu basar, çubukları zamaniCiz doldurur)
    const zcBolge = $('#zc');
    const zcIc    = $('#zc-ic');
    const zcBos   = $('#zc-bos');
    const zcNot   = $('#zc-not');
    let zamanHazir = false;   // ilk açılıştan önce model güncellemeleri çizime dokunmasın
    const etiketHaritasi = new Map(ETIKETLER.map(e => [e.id, e]));
    const satirlar = new Map([...bolumlerEl.querySelectorAll('.ls')].map(s => [Number(s.dataset.id), s]));
    let sonId   = Math.max(1000, ...notlar.keys());
    let sonSira = Math.max(-1, ...[...notlar.values()].map(n => n.sira));

    // =====================================================================
    // Zaman metni (PHP karşılığı: includes/yardimcilar.php `notZamanMetni`)
    // =====================================================================

    const gunAyBicimi = new Intl.DateTimeFormat('tr-TR', { day: 'numeric', month: 'long' });

    function goreceTarih(iso) {
        const fark = Math.round((tarihCoz(iso) - tarihCoz(BASLANGIC.bugun)) / 86400000);
        if (fark === 0) return 'Bugün';
        if (fark === 1) return 'Yarın';
        if (fark === -1) return 'Dün';
        return gunAyBicimi.format(tarihCoz(iso));
    }

    function zamanMetni(not) {
        if (!not.tarih) return 'Zamansız';
        if (not.bitis_tarih && not.bitis_tarih !== not.tarih) {
            const bas = goreceTarih(not.tarih) + (not.saat ? ' ' + not.saat : '');
            const son = goreceTarih(not.bitis_tarih) + (not.bitis_saat ? ' ' + not.bitis_saat : '');
            return `${bas} – ${son}`;
        }
        let metin = goreceTarih(not.tarih);
        if (not.saat) metin += ' · ' + not.saat + (not.bitis_saat ? '–' + not.bitis_saat : '');
        return metin;
    }

    // =====================================================================
    // Satırlar
    // =====================================================================

    const bolumEl = (id) => [...bolumlerEl.querySelectorAll('.ls-bolum')].find(b => b.dataset.bolum === id) || null;
    const ilkBolumEl = () => bolumlerEl.querySelector('.ls-bolum');
    const bolumAdi = (bolum) => bolum.querySelector('[data-bolum-ad]').textContent;

    function ozellikCipi(o) {
        return el('span', { class: 'cip', title: `${o.ad}: ${o.deger}` },
            ikon(o.tip),
            el('span', { class: 'cip__ad' }, o.ad),
            el('span', { class: 'cip__deger' }, o.deger),
        );
    }

    /** Satırın alt bilgi şeridini yeniden çizer: zaman, hatırlatıcı, etiketler, özellikler. */
    function metaCiz(not) {
        const gorunen = not.ozellikler.slice(0, 2);
        const fazla = not.ozellikler.slice(2);
        // Koleksiyonda not farklı dosyalardan gelir: dosya içindeki yeri (bölüm) satırda görünür
        const yer = koleksiyon ? DOSYALAR.find(d => d.id === not.dosya)?.bolumler.find(b => b.id === not.bolum) : null;
        const parcalar = [
            yer ? el('span', { class: 'ls__yer' }, yer.ad) : null,
            el('span', { class: 'ls__zaman' }, ikon('saat'), zamanMetni(not)),
            not.hatirlatici
                ? el('span', { class: 'ls__zil', title: `Hatırlatıcı: ${not.hatirlatici}` },
                    ikon('zil'), el('span', { class: 'gorsel-gizli' }, `Hatırlatıcı: ${not.hatirlatici}`))
                : null,
            ...not.etiketler.filter(id => etiketHaritasi.has(id)).map(id => {
                const e = etiketHaritasi.get(id);
                return el('span', { class: 'ls__etiket', 'data-renk': e.renk },
                    el('span', { class: 'ls__nokta', 'aria-hidden': 'true' }), e.ad);
            }),
            ...gorunen.map(ozellikCipi),
            fazla.length
                ? el('span', { class: 'cip', title: fazla.map(o => o.ad).join(', ') },
                    el('span', { class: 'cip__deger' }, `+${fazla.length}`),
                    el('span', { class: 'gorsel-gizli' }, ` özellik daha: ${fazla.map(o => o.ad).join(', ')}`))
                : null,
        ];
        return parcalar.filter(Boolean);   // replaceChildren(null) "null" metni yazardı
    }

    function satiriGuncelle(not) {
        const satir = satirlar.get(not.id);
        if (!satir) return;
        satir.classList.toggle('ls--bitti', not.tamamlandi);
        satir.querySelector('[data-baslik]').textContent = not.baslik;
        const kutu = satir.querySelector('[data-tamamla]');
        kutu.checked = not.tamamlandi;
        kutu.nextElementSibling.textContent = `Tamamlandı: ${not.baslik}`;
        satir.querySelector('[data-tasi="-1"]').setAttribute('aria-label', `Önceki bölüme taşı: ${not.baslik}`);
        satir.querySelector('[data-tasi="1"]').setAttribute('aria-label', `Sonraki bölüme taşı: ${not.baslik}`);
        satir.querySelector('[data-meta]').replaceChildren(...metaCiz(not));
        zamanYenile();
    }

    /** Satırı notun bölümüne koyar; bölümde önce tamamlanmayanlar, sonra tamamlananlar, her biri kendi sırasıyla. */
    function bolumeKoy(not) {
        const satir = satirlar.get(not.id);
        const bolum = bolumEl(grup(not)) || ilkBolumEl();
        const liste = bolum.querySelector('[data-liste]');
        const anahtar = (n) => (n.tamamlandi ? 1 : 0) * 1e9 + n.sira;
        const sonraki = [...liste.children].find(s => s !== satir && anahtar(notlar.get(Number(s.dataset.id))) > anahtar(not));
        liste.insertBefore(satir, sonraki || null);
        sayaclariGuncelle();
    }

    function sayaclariGuncelle() {
        for (const bolum of bolumlerEl.querySelectorAll('.ls-bolum')) {
            const adet = bolum.querySelector('[data-liste]').children.length;
            bolum.querySelector('[data-sayac]').textContent = adet;
            bolum.querySelector('[data-liste]').hidden = adet === 0;
            bolum.querySelector('[data-bos]').hidden = adet > 0;
            if (koleksiyon) bolum.hidden = adet === 0;   // notu kalmayan dosya grubu görünmez
        }
        oklariGuncelle();
        const toplam = notlar.size;
        const alt = document.querySelector('.sayfa-basligi__alt');
        if (koleksiyon) {
            if (alt) alt.textContent = `${toplam} not${FILTRE?.tur === 'etiket' ? ' · tüm dosyalardan' : ''}`;
            const bos = document.getElementById('koleksiyon-bos');
            if (bos) bos.hidden = toplam > 0;
        } else if (alt) {
            alt.textContent = `${toplam} not · ${bolumlerEl.querySelectorAll('.ls-bolum').length} bölüm`;
        }
        zamanYenile();   // not eklendi/silindi/taşındıysa çizelge de güncellensin
    }

    function satirCiz(not) {
        const satir = $('#sablon-satir').content.firstElementChild.cloneNode(true);
        satir.dataset.id = String(not.id);
        satir.dataset.sira = String(not.sira);
        satirlar.set(not.id, satir);
        satiriGuncelle(not);
        satir.draggable = gorunum === 'kanban';
        return satir;
    }

    // Tüm satırların alt bilgisi JS ile (tek kaynak) bir kez çizilir
    notlar.forEach(satiriGuncelle);

    // =====================================================================
    // Hızlı ekleme (üstte ve bölüm başlığındaki "+")
    // =====================================================================

    function notEkle(baslik, bolumId) {
        const not = {
            id: ++sonId, baslik, dosya: DOSYA.id, bolum: bolumId, tamamlandi: false,
            tarih: '', saat: '', bitis_tarih: '', bitis_saat: '', etiketler: [], silindi: false,
            hatirlatici: '', ozellikler: [], sira: ++sonSira,
        };
        notlar.set(not.id, not);
        const bolum = bolumEl(bolumId) || ilkBolumEl();
        const liste = bolum.querySelector('[data-liste]');
        liste.append(satirCiz(not));
        bolumuAc(bolum, true);
        bolumeKoy(not);
        bildir(`“${baslik}” ${bolumAdi(bolum)} bölümüne eklendi`);
        return not;
    }

    /** Not kaydedildikten SONRA rehberli soru önerisi çıkar (atlanabilir; odağı çalmaz). Cevap nota özellik olarak eklenir. */
    function oneriGoster(not, konteyner, odak) {
        window.Ajanda.rehber?.oner(not, {
            konteyner,
            odak,
            ozellikEkle: (ozellik) => {
                if (!notlar.has(not.id)) return false;   // not bu arada silindi/taşındı
                not.ozellikler.push(ozellik);
                satiriGuncelle(not);
                if (acikNotId === not.id) ayrintiDoldur(not);
                return true;
            },
        });
    }

    hizliForm?.addEventListener('submit', (olay) => {
        olay.preventDefault();
        const baslik = hizliGirdi.value.trim().replace(/\s+/g, ' ');
        if (!baslik) {
            hizliHata.textContent = 'Önce kısa bir not yaz.';
            hizliHata.hidden = false;
            hizliGirdi.setAttribute('aria-invalid', 'true');
            hizliGirdi.focus();
            return;
        }
        hizliHata.hidden = true;
        hizliGirdi.removeAttribute('aria-invalid');
        const yeni = notEkle(baslik, ilkBolumEl().dataset.bolum);   // not ilk bölüme girer
        hizliGirdi.value = '';
        hizliGirdi.focus();
        oneriGoster(yeni, $('#oneri-hizli'), hizliGirdi);
    });
    hizliGirdi?.addEventListener('input', () => { hizliHata.hidden = true; hizliGirdi.removeAttribute('aria-invalid'); });

    // Bölüm başlığındaki "+": o bölüme hızlı ekleme satırı açılır
    function bolumEklemeKapat(form) {
        form.hidden = true;
        form.querySelector('input').value = '';
    }

    bolumlerEl.addEventListener('click', (olay) => {
        const arti = olay.target.closest('[data-bolum-arti]');
        if (!arti) return;
        const bolum = arti.closest('.ls-bolum');
        bolumuAc(bolum, true);
        const form = bolum.querySelector('[data-bolum-ekle]');
        form.hidden = false;
        form.querySelector('input').focus();
    });

    bolumlerEl.addEventListener('submit', (olay) => {
        const form = olay.target.closest('[data-bolum-ekle]');
        if (!form) return;
        olay.preventDefault();
        const girdi = form.querySelector('input');
        const baslik = girdi.value.trim().replace(/\s+/g, ' ');
        if (!baslik) return;
        const yeni = notEkle(baslik, form.closest('.ls-bolum').dataset.bolum);
        girdi.value = '';
        girdi.focus();   // arka arkaya not eklenebilsin
        oneriGoster(yeni, form.closest('.ls-bolum').querySelector('[data-oneri]'), girdi);
    });

    bolumlerEl.addEventListener('keydown', (olay) => {
        const form = olay.target.closest('[data-bolum-ekle]');
        if (!form || olay.key !== 'Escape') return;
        olay.stopPropagation();
        const arti = form.closest('.ls-bolum').querySelector('[data-bolum-arti]');
        bolumEklemeKapat(form);
        arti.focus();
    });

    // =====================================================================
    // Bölümleri aç / kapa
    // =====================================================================

    function bolumuAc(bolum, acik) {
        bolum.querySelector('[data-bolum-ac]').setAttribute('aria-expanded', String(acik));
        bolum.querySelector('.ls-bolum__govde').hidden = !acik;
    }

    bolumlerEl.addEventListener('click', (olay) => {
        const dugme = olay.target.closest('[data-bolum-ac]');
        if (!dugme || gorunum === 'kanban') return;   // Kanban'da sütunlar hep açıktır
        bolumuAc(dugme.closest('.ls-bolum'), dugme.getAttribute('aria-expanded') !== 'true');
    });

    // =====================================================================
    // Koleksiyon kipi: not süzgece uymazsa listeden çıkar
    // =====================================================================

    const filtreyeUyuyor = (not) => {
        if (!koleksiyon) return true;
        if (FILTRE.tur === 'etiket') return not.etiketler.includes(FILTRE.etiket);
        return not.tamamlandi;   // 'tamamlandi'
    };

    /** Not artık bu sayfanın süzgecine uymuyorsa satırı kaldırır ve bildirir. Çıktıysa true döner. */
    function suzgeceUymuyorsaCikar(not) {
        if (filtreyeUyuyor(not)) return false;
        const satir = satirlar.get(not.id);
        const dosya = DOSYALAR.find(d => d.id === not.dosya);
        const bolum = dosya?.bolumler.find(b => b.id === not.bolum);
        const mesaj = FILTRE.tur === 'etiket'
            ? `“${not.baslik}” bu etiketten çıkarıldı`
            : `“${not.baslik}” yeniden açıldı, ${dosya?.ad}${bolum ? ' › ' + bolum.ad : ''} yerine döndü`;
        if (acikNotId === not.id) ayrintiKapat(false);
        satir.remove();
        satirlar.delete(not.id);
        notlar.delete(not.id);
        sayaclariGuncelle();
        bildir(mesaj);
        yedekOdak().focus();
        return true;
    }

    // =====================================================================
    // Tamamlandı kutusu
    // =====================================================================

    bolumlerEl.addEventListener('change', (olay) => {
        const kutu = olay.target.closest('[data-tamamla]');
        if (!kutu) return;
        const not = notlar.get(Number(kutu.closest('.ls').dataset.id));
        not.tamamlandi = kutu.checked;
        if (suzgeceUymuyorsaCikar(not)) return;   // Tamamlandı sayfasında kutu kaldırılınca not eski yerine döner
        satiriGuncelle(not);
        bolumeKoy(not);   // tamamlanan bölümün sonuna iner, geri alınırsa eski yerine döner
        kutu.focus();
        if (acikNotId === not.id) ayrintiDoldur(not);
        bildir(not.tamamlandi ? `“${not.baslik}” tamamlandı` : `“${not.baslik}” yeniden açıldı`);
    });

    // =====================================================================
    // Not ayrıntı paneli (sağda; telefonda tam ekran)
    // =====================================================================

    const panel      = $('#ayrinti');
    const kapatDugme = $('#ayrinti-kapat');
    const aBaslik    = $('#ay-baslik');
    const aBaslikHata = $('#ay-baslik-hata');
    const aTamam     = $('#ay-tamam');
    const aDosya     = $('#ay-dosya');
    const aBolum     = $('#ay-bolum');
    const aTarih     = $('#ay-tarih');
    const aSaat      = $('#ay-saat');
    const aBitisTarih = $('#ay-bitis-tarih');
    const aBitisSaat = $('#ay-bitis-saat');
    const aZamanHata = $('#ay-zaman-hata');
    const aHatirlatici = $('#ay-hatirlatici');
    const aHatirlaticiIpucu = $('#ay-hatirlatici-ipucu');
    const aEtiketler = $('#ay-etiketler');
    const aOzellikler = $('#ay-ozellikler');
    const arkaPlanlar = () => [$('#dosya-liste'), document.querySelector('.sayfa-basligi'), document.querySelector('.mobil-cubuk')].filter(Boolean);
    const kaplama = window.matchMedia('(max-width: 1000px)');   // panel listenin üstüne açılır

    let acikNotId = null;

    /** Bu dosyanın güncel bölümleri DOM'dan (bölüm eklenip silinmiş olabilir); başka dosyanınkiler JSON'dan. */
    function bolumListesi(dosyaId) {
        if (dosyaId === DOSYA.id) {
            return [...bolumlerEl.querySelectorAll('.ls-bolum')].map(b => ({ id: b.dataset.bolum, ad: bolumAdi(b) }));
        }
        return DOSYALAR.find(d => d.id === dosyaId).bolumler;
    }

    function bolumSecenekleri(dosyaId, secili) {
        aBolum.replaceChildren(...bolumListesi(dosyaId).map(b => el('option', { value: b.id, selected: b.id === secili }, b.ad)));
    }

    function ayrintiDoldur(not) {
        aBaslik.value = not.baslik;
        aBaslikHata.hidden = true;
        aBaslik.removeAttribute('aria-invalid');
        aTamam.checked = not.tamamlandi;
        aDosya.value = not.dosya;
        bolumSecenekleri(not.dosya, not.bolum);
        aTarih.value = not.tarih;
        aSaat.value = not.saat;
        aBitisTarih.value = not.bitis_tarih;
        aBitisSaat.value = not.bitis_saat;
        aZamanHata.hidden = true;
        aHatirlatici.value = not.hatirlatici;
        hatirlaticiyiKilitle(not);
        aEtiketler.querySelectorAll('input').forEach(k => { k.checked = not.etiketler.includes(k.value); });
        aOzellikler.replaceChildren(...(not.ozellikler.length
            ? not.ozellikler.map(ozellikCipi)
            : [el('p', { class: 'ipucu' }, 'Bu notta özellik yok.')]));
    }

    function hatirlaticiyiKilitle(not) {
        const zamansiz = !not.tarih;
        aHatirlatici.disabled = zamansiz;
        aHatirlaticiIpucu.hidden = !zamansiz;
    }

    function arkaPlaniAyarla() {
        // Panel listenin üstüne açıldıysa (≤1000px) arka plan Tab ve ekran okuyucudan gizlenir
        const kilitle = !panel.hidden && kaplama.matches;
        arkaPlanlar().forEach(e => { e.inert = kilitle; });
    }

    /** Açık notun tetikleyici düğmesi: Liste/Kanban'da satırın başlık düğmesi, Zaman çizelgesinde çubuk. */
    function tetikleyici(id) {
        if (gorunum === 'zaman') return zcIc?.querySelector(`.zc__cubuk[data-id="${id}"]`) || null;
        return satirlar.get(id)?.querySelector('[data-ayrinti]') || null;
    }

    /** Seçili not işaretini (çerçeve + aria-expanded) tüm görünümlerde tutarlı kurar. */
    function seciliyiGuncelle() {
        document.querySelectorAll('.ls--secili, .zc__cubuk--secili').forEach(e => e.classList.remove('ls--secili', 'zc__cubuk--secili'));
        document.querySelectorAll('[data-ayrinti][aria-expanded="true"], .zc__cubuk[aria-expanded="true"]')
            .forEach(d => d.setAttribute('aria-expanded', 'false'));
        if (acikNotId === null || panel.hidden) return;
        const satir = satirlar.get(acikNotId);
        satir?.classList.add('ls--secili');
        satir?.querySelector('[data-ayrinti]')?.setAttribute('aria-expanded', 'true');
        const cubuk = zcIc?.querySelector(`.zc__cubuk[data-id="${acikNotId}"]`);
        cubuk?.classList.add('zc__cubuk--secili');
        cubuk?.setAttribute('aria-expanded', 'true');
    }

    /** Odağın döneceği yedek yer: tetikleyici yoksa (not silindi/taşındı) görünüme uygun bir denetim. */
    const yedekOdak = () => (koleksiyon ? $('#koleksiyon-baslik') : gorunum === 'zaman' ? $('#zc-bugun') : hizliGirdi);

    function ayrintiAc(id) {
        const not = notlar.get(id);
        if (!not) return;
        acikNotId = id;
        ayrintiDoldur(not);
        panel.hidden = false;
        duzen.dataset.ayrintiAcik = 'true';
        seciliyiGuncelle();
        arkaPlaniAyarla();
        $('#ayrinti-baslik').focus();
    }

    function ayrintiKapat(odagiDondur = true) {
        if (panel.hidden) return;
        const donus = acikNotId !== null ? tetikleyici(acikNotId) : null;
        panel.hidden = true;
        duzen.dataset.ayrintiAcik = 'false';
        acikNotId = null;
        seciliyiGuncelle();
        arkaPlaniAyarla();
        if (odagiDondur) (donus || yedekOdak()).focus();
    }

    /** Başlık düğmesi (Liste/Kanban) ya da çubuk (Zaman çizelgesi) tıklandığında: aynı nota basmak paneli kapatır. */
    function ayrintiDegistir(id) {
        if (acikNotId === id && !panel.hidden) ayrintiKapat();
        else ayrintiAc(id);
    }

    bolumlerEl.addEventListener('click', (olay) => {
        const dugme = olay.target.closest('[data-ayrinti]');
        if (dugme) ayrintiDegistir(Number(dugme.closest('.ls').dataset.id));
    });

    kapatDugme.addEventListener('click', () => ayrintiKapat());
    kaplama.addEventListener('change', arkaPlaniAyarla);
    document.addEventListener('keydown', (olay) => {
        if (olay.key === 'Escape' && !panel.hidden && !olay.defaultPrevented) ayrintiKapat();
    });

    const acikNot = () => notlar.get(acikNotId);

    // --- Başlık ---
    aBaslik.addEventListener('input', () => {
        const not = acikNot();
        const yeni = aBaslik.value.trim().replace(/\s+/g, ' ');
        if (!yeni) {
            aBaslikHata.textContent = 'Başlık boş olamaz.';
            aBaslikHata.hidden = false;
            aBaslik.setAttribute('aria-invalid', 'true');
            return;   // boşken modele yazılmaz
        }
        aBaslikHata.hidden = true;
        aBaslik.removeAttribute('aria-invalid');
        not.baslik = yeni;
        satiriGuncelle(not);
    });
    aBaslik.addEventListener('blur', () => {
        const not = acikNot();
        if (not && !aBaslik.value.trim()) {   // boş bırakıldıysa eski başlığa dön
            aBaslik.value = not.baslik;
            aBaslikHata.hidden = true;
            aBaslik.removeAttribute('aria-invalid');
        }
    });

    // --- Tamamlandı ---
    aTamam.addEventListener('change', () => {
        const not = acikNot();
        not.tamamlandi = aTamam.checked;
        if (suzgeceUymuyorsaCikar(not)) return;
        satiriGuncelle(not);
        bolumeKoy(not);
        bildir(not.tamamlandi ? `“${not.baslik}” tamamlandı` : `“${not.baslik}” yeniden açıldı`);
    });

    // --- Dosya ve bölüm ---
    aDosya.addEventListener('change', () => {
        const not = acikNot();
        const hedef = DOSYALAR.find(d => d.id === aDosya.value);
        if (koleksiyon) {
            // Koleksiyonda not sayfadan çıkmaz, yalnızca yeni dosyanın grubuna geçer (hedefin ilk bölümüne girer)
            if (!hedef || hedef.id === not.dosya) return;
            not.dosya = hedef.id;
            not.bolum = hedef.bolumler[0].id;
            satiriGuncelle(not);
            bolumeKoy(not);
            ayrintiDoldur(not);
            bildir(`“${not.baslik}” → ${hedef.ad} dosyasına taşındı`);
            return;
        }
        if (!hedef || hedef.id === DOSYA.id) return;
        // Başka dosyaya taşınan not bu sayfadan çıkar (hedefin ilk bölümüne girer)
        const satir = satirlar.get(not.id);
        const baslik = not.baslik;
        ayrintiKapat(false);
        satir.remove();
        satirlar.delete(not.id);
        notlar.delete(not.id);
        sayaclariGuncelle();
        bildir(`“${baslik}” → ${hedef.ad} dosyasına taşındı`);
        yedekOdak().focus();
    });

    aBolum.addEventListener('change', () => {
        const not = acikNot();
        not.bolum = aBolum.value;
        if (koleksiyon) {
            // Grup dosyadır; bölüm yalnızca satırın alt bilgisinde görünür
            satiriGuncelle(not);
            bolumeKoy(not);
            bildir(`“${not.baslik}” → ${bolumListesi(not.dosya).find(b => b.id === not.bolum)?.ad}`);
            return;
        }
        bolumeKoy(not);
        bolumuAc(bolumEl(not.bolum), true);
        bildir(`“${not.baslik}” → ${bolumAdi(bolumEl(not.bolum))}`);
    });

    // --- Zaman ---
    function zamanHatasi(tarih, saat, bitisTarih, bitisSaat) {
        if (!tarih && (saat || bitisTarih || bitisSaat)) return 'Önce başlangıç tarihini seç.';
        if (bitisTarih && bitisTarih < tarih) return 'Bitiş, başlangıçtan önce olamaz.';
        if (bitisSaat && !saat) return 'Bitiş saati için başlangıç saatini de seç.';
        const ayniGun = !bitisTarih || bitisTarih === tarih;
        if (bitisSaat && ayniGun && bitisSaat <= saat) return 'Bitiş saati, başlangıç saatinden sonra olmalı.';
        return '';
    }

    function zamanDegisti() {
        const not = acikNot();
        const hata = zamanHatasi(aTarih.value, aSaat.value, aBitisTarih.value, aBitisSaat.value);
        if (hata) {   // geçersizken modele yazılmaz; kullanıcı düzeltince uygulanır
            aZamanHata.textContent = hata;
            aZamanHata.hidden = false;
            return;
        }
        aZamanHata.hidden = true;
        Object.assign(not, { tarih: aTarih.value, saat: aSaat.value, bitis_tarih: aBitisTarih.value, bitis_saat: aBitisSaat.value });
        if (!not.tarih) not.hatirlatici = '';   // zamansız notta hatırlatıcı olmaz
        aHatirlatici.value = not.hatirlatici;
        hatirlaticiyiKilitle(not);
        satiriGuncelle(not);
    }
    [aTarih, aSaat, aBitisTarih, aBitisSaat].forEach(g => g.addEventListener('change', zamanDegisti));

    $('#ay-zaman-temizle').addEventListener('click', () => {
        [aTarih, aSaat, aBitisTarih, aBitisSaat].forEach(g => { g.value = ''; });
        zamanDegisti();
        aTarih.focus();
        bildir('Zaman temizlendi, not zamansız');
    });

    // --- Hatırlatıcı ve etiketler ---
    aHatirlatici.addEventListener('change', () => {
        const not = acikNot();
        not.hatirlatici = aHatirlatici.value;
        satiriGuncelle(not);
    });

    aEtiketler.addEventListener('change', () => {
        const not = acikNot();
        not.etiketler = [...aEtiketler.querySelectorAll('input:checked')].map(k => k.value);
        if (suzgeceUymuyorsaCikar(not)) return;
        satiriGuncelle(not);
    });

    // --- Sil: çöp kutusuna taşınır (geri alınabilir; çöp kutusu sayfası adım 8'de) ---
    $('#ay-sil').addEventListener('click', () => {
        const not = acikNot();
        const satir = satirlar.get(not.id);
        const baslik = not.baslik;
        ayrintiKapat(false);
        not.silindi = true;
        satir.remove();
        satirlar.delete(not.id);
        notlar.delete(not.id);
        sayaclariGuncelle();
        bildir(`“${baslik}” çöp kutusuna taşındı`);
        yedekOdak().focus();
    });


    // =====================================================================
    // Taşıma düğmeleri (Kanban): önceki / sonraki bölüme
    // =====================================================================

    const bolumSirasi = () => [...bolumlerEl.querySelectorAll('.ls-bolum')];

    /** İlk bölümde "önceki", son bölümde "sonraki" oku gizlenir. */
    function oklariGuncelle() {
        const tum = bolumSirasi();
        tum.forEach((bolum, sira) => {
            for (const satir of bolum.querySelectorAll('.ls')) {
                satir.querySelector('[data-tasi="-1"]').hidden = sira === 0;
                satir.querySelector('[data-tasi="1"]').hidden = sira === tum.length - 1;
            }
        });
    }

    /** Notu hedef bölüme taşır (bölüm içi sıra notun `sira` değerinden gelir). */
    function bolumeTasi(not, hedef) {
        not.bolum = hedef.dataset.bolum;
        bolumeKoy(not);
        oklariGuncelle();
        if (acikNotId === not.id) ayrintiDoldur(not);
    }

    bolumlerEl.addEventListener('click', (olay) => {
        const dugme = olay.target.closest('[data-tasi]');
        if (!dugme) return;
        const satir = dugme.closest('.ls');
        const not = notlar.get(Number(satir.dataset.id));
        const tum = bolumSirasi();
        const hedef = tum[tum.indexOf(satir.closest('.ls-bolum')) + Number(dugme.dataset.tasi)];
        if (!hedef) return;
        bolumeTasi(not, hedef);
        // Odak kaybolmasın: aynı yöndeki ok görünürse ona, değilse onay kutusuna
        const ayniYon = satir.querySelector(`[data-tasi="${dugme.dataset.tasi}"]`);
        (ayniYon.hidden ? satir.querySelector('[data-tamamla]') : ayniYon).focus();
        bildir(`“${not.baslik}” → ${bolumAdi(hedef)}`);
    });

    // =====================================================================
    // Sürükle-bırak (fare, yalnızca Kanban). Dokunmatikte karşılığı ok düğmeleri ve ayrıntı paneli.
    // =====================================================================

    let suruklenen = null;

    bolumlerEl.addEventListener('dragstart', (olay) => {
        const satir = olay.target.closest('.ls');
        if (!satir || gorunum !== 'kanban') return olay.preventDefault();
        suruklenen = satir;
        satir.classList.add('ls--surukleniyor');
        olay.dataTransfer.effectAllowed = 'move';
        olay.dataTransfer.setData('text/plain', satir.dataset.id);
    });

    bolumlerEl.addEventListener('dragend', () => {
        suruklenen?.classList.remove('ls--surukleniyor');
        suruklenen = null;
        bolumlerEl.querySelectorAll('.ls-bolum--hedef').forEach(b => b.classList.remove('ls-bolum--hedef'));
    });

    bolumlerEl.addEventListener('dragover', (olay) => {
        const bolum = olay.target.closest('.ls-bolum');
        if (!bolum || !suruklenen) return;
        olay.preventDefault();
        olay.dataTransfer.dropEffect = 'move';
        bolumlerEl.querySelectorAll('.ls-bolum--hedef').forEach(b => b !== bolum && b.classList.remove('ls-bolum--hedef'));
        bolum.classList.add('ls-bolum--hedef');
    });

    bolumlerEl.addEventListener('dragleave', (olay) => {
        const bolum = olay.target.closest('.ls-bolum');
        if (bolum && !bolum.contains(olay.relatedTarget)) bolum.classList.remove('ls-bolum--hedef');
    });

    bolumlerEl.addEventListener('drop', (olay) => {
        const bolum = olay.target.closest('.ls-bolum');
        if (!bolum || !suruklenen) return;
        olay.preventDefault();
        const satir = suruklenen;
        const not = notlar.get(Number(satir.dataset.id));
        if (not.bolum !== bolum.dataset.bolum) {
            bolumeTasi(not, bolum);
            bildir(`“${not.baslik}” → ${bolumAdi(bolum)}`);
        }
    });

    // =====================================================================
    // Bölüm paneli: ekle / yeniden adlandır / sil (bölümler dosyaya özeldir, Liste ve Kanban'da ortaktır)
    // =====================================================================

    const bPanel     = $('#panel-bolum');
    const bForm      = $('#bolum-formu');
    const bBaslik    = $('#panel-bolum-baslik');
    const bAd        = $('#bolum-ad');
    const bHata      = $('#bolum-hata');
    const bKaydet    = $('#bolum-kaydet');
    const bSilAlani  = $('#bolum-sil-alani');
    const bSil       = $('#bolum-sil');
    const bSilIpucu  = $('#bolum-sil-ipucu');
    const bSilOnay   = $('#bolum-sil-onay');
    const bSilMetin  = $('#bolum-sil-metin');
    const bSilHedef  = $('#bolum-sil-hedef');
    const bSilVazgec = $('#bolum-sil-vazgec');
    const bSilEvet   = $('#bolum-sil-evet');
    const bolumEkle  = $('#bolum-ekle');
    const BOLUM_AD_SINIRI = 24;
    const kucuk = (metin) => metin.toLocaleLowerCase('tr');

    let duzenlenenBolum = null;   // yeniden adlandırılan/silinen bölüm; yeni bölümde null
    let bolumSayaci = 0;

    document.addEventListener('click', (olay) => {
        const dugme = olay.target.closest('[data-bolum-panel]');
        if (!dugme) return;
        duzenlenenBolum = dugme.hasAttribute('data-duzenle') ? dugme.closest('.ls-bolum') : null;
        bolumFormunuHazirla();
    });

    // Ortak odak kuralı ilk düğmeye odaklanır; bölüm panelinde ilk odak ad alanında olmalı
    bPanel?.addEventListener('toggle', (olay) => { if (olay.newState === 'open') bAd.focus(); });

    function bolumFormunuHazirla() {
        bHata.hidden = true;
        bAd.removeAttribute('aria-invalid');
        bSilOnay.hidden = true;
        bSil.hidden = false;
        bSilAlani.hidden = !duzenlenenBolum;
        if (duzenlenenBolum) {
            bBaslik.textContent = 'Bölümü düzenle';
            bKaydet.textContent = 'Kaydet';
            bAd.value = bolumAdi(duzenlenenBolum);
            const son = bolumSirasi().length <= 1;   // en az bir bölüm kalmalı
            bSil.disabled = son;
            bSilIpucu.hidden = !son;
        } else {
            bBaslik.textContent = 'Yeni bölüm';
            bKaydet.textContent = 'Ekle';
            bAd.value = '';
        }
    }

    function bolumHatasi(metin) {
        bHata.textContent = metin;
        bHata.hidden = false;
        bAd.setAttribute('aria-invalid', 'true');
        bAd.focus();
    }

    /** Bölümü kimlik ve ada göre kurar (hem yeni hem yeniden adlandırılan bölüm için). */
    function bolumuKur(bolum, id, ad) {
        bolum.dataset.bolum = id;
        bolum.setAttribute('aria-labelledby', `bolum-${id}-baslik`);
        const baslik = bolum.querySelector('.ls-bolum__baslik');
        baslik.id = `bolum-${id}-baslik`;
        bolum.querySelector('[data-bolum-ad]').textContent = ad;
        const ac = bolum.querySelector('[data-bolum-ac]');
        ac.setAttribute('aria-controls', `bolum-${id}-govde`);
        bolum.querySelector('.ls-bolum__govde').id = `bolum-${id}-govde`;
        const girdi = bolum.querySelector('[data-bolum-ekle] input');
        girdi.id = `ekle-${id}`;
        bolum.querySelector('[data-bolum-ekle] label').setAttribute('for', girdi.id);
        bolum.querySelector('[data-bolum-ekle] label').textContent = `${ad} bölümüne not`;
        bolum.querySelector('[data-bolum-arti]').setAttribute('aria-label', `${ad} bölümüne not ekle`);
        bolum.querySelector('[data-duzenle]').setAttribute('aria-label', `${ad} bölümünü düzenle`);
    }

    function bolumlerDegisti() {
        sayaclariGuncelle();
        oklariGuncelle();
        // Açık ayrıntı panelindeki bölüm listesi güncel kalsın
        if (!panel.hidden && acikNot() && aDosya.value === DOSYA.id) bolumSecenekleri(DOSYA.id, acikNot().bolum);
    }

    bForm?.addEventListener('submit', (olay) => {
        olay.preventDefault();
        const ad = bAd.value.trim().replace(/\s+/g, ' ');
        if (!ad) return bolumHatasi('Bölüme bir ad ver.');
        if (ad.length > BOLUM_AD_SINIRI) return bolumHatasi(`Ad en çok ${BOLUM_AD_SINIRI} karakter olabilir.`);
        if (bolumSirasi().some(b => b !== duzenlenenBolum && kucuk(bolumAdi(b)) === kucuk(ad))) {
            return bolumHatasi('Bu adda bir bölüm zaten var.');
        }

        let bolum;
        if (duzenlenenBolum) {
            bolum = duzenlenenBolum;
            bolumuKur(bolum, bolum.dataset.bolum, ad);
            bildir(`Bölüm “${ad}” olarak güncellendi`);
        } else {
            bolum = $('#sablon-bolum').content.firstElementChild.cloneNode(true);
            bolumuKur(bolum, 'b' + (++bolumSayaci) + Date.now().toString(36), ad);
            bolumlerEl.insertBefore(bolum, $('#bolum-ekle-alani'));   // "Bölüm ekle" hep sonda kalır
            bildir(`“${ad}” bölümü eklendi`);
        }
        bolumlerDegisti();
        bPanel.hidePopover();
        bolum.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        bolum.querySelector('[data-duzenle]').focus();
    });

    // --- Silme (iki adım: önce notlara ne olacağı sorulur) ---
    bSil?.addEventListener('click', () => {
        const adet = duzenlenenBolum.querySelectorAll('.ls').length;
        const ad = bolumAdi(duzenlenenBolum);
        bSilHedef.querySelectorAll('.secim').forEach(e => e.remove());
        if (adet) {
            // Notlar silinmez; seçilen bölüme taşınır. Varsayılan: ilk diğer bölüm.
            const digerleri = bolumSirasi().filter(b => b !== duzenlenenBolum);
            bSilMetin.textContent = `“${ad}” silinecek. İçindeki ${adet} not silinmez; nereye taşınsın?`;
            bSilHedef.append(...digerleri.map((b, i) =>
                el('label', { class: 'secim' },
                    el('input', { type: 'radio', name: 'bolum-sil-hedef', value: b.dataset.bolum, checked: i === 0 }),
                    bolumAdi(b),
                )
            ));
            bSilHedef.hidden = false;
        } else {
            bSilMetin.textContent = `“${ad}” bölümü silinecek.`;
            bSilHedef.hidden = true;
        }
        bSil.hidden = true;
        bSilOnay.hidden = false;
        (bSilHedef.querySelector('input:checked') || bSilVazgec).focus();
    });

    bSilVazgec?.addEventListener('click', () => {
        bSilOnay.hidden = true;
        bSil.hidden = false;
        bSil.focus();
    });

    bSilEvet?.addEventListener('click', () => {
        const bolum = duzenlenenBolum;
        const ad = bolumAdi(bolum);
        const satirSayisi = bolum.querySelectorAll('.ls').length;
        const secili = bSilHedef.querySelector('input:checked');
        const hedef = satirSayisi ? (bolumEl(secili?.value) || bolumSirasi().find(b => b !== bolum)) : null;

        for (const satir of [...bolum.querySelectorAll('.ls')]) {
            const not = notlar.get(Number(satir.dataset.id));
            not.bolum = hedef.dataset.bolum;
            bolumeKoy(not);
        }
        bolum.remove();
        duzenlenenBolum = null;
        bolumlerDegisti();
        bPanel.hidePopover();
        bildir(satirSayisi ? `“${ad}” silindi, ${satirSayisi} not → ${bolumAdi(hedef)}` : `“${ad}” silindi`);
        bolumEkle.focus();   // silinen bölümün düğmeleri artık yok; odak "Bölüm ekle"ye döner
    });

    // =====================================================================
    // Görünüm seçici: Liste ↔ Kanban sayfa yenilenmeden değişir (bölümler ve notlar korunur)
    // =====================================================================

    const gorunumLinkleri = [...document.querySelectorAll('.gorunum-secici__oge[data-gorunum]')];

    function surukleAyarla() {
        satirlar.forEach(s => { s.draggable = gorunum === 'kanban'; });
    }

    function gorunumuAyarla(yeni) {
        gorunum = yeni;
        duzen.dataset.gorunum = yeni;
        gorunumLinkleri.forEach(a => {
            if (a.dataset.gorunum === yeni) a.setAttribute('aria-current', 'page');
            else a.removeAttribute('aria-current');
        });
        // Kanban'da sütunlar hep açık ve başlık düğmesi etkisiz; Liste'de tekrar açılıp kapanır
        for (const bolum of bolumlerEl.querySelectorAll('.ls-bolum')) {
            if (yeni === 'kanban') bolumuAc(bolum, true);
            bolum.querySelector('[data-bolum-ac]').disabled = yeni === 'kanban';
        }
        surukleAyarla();
        oklariGuncelle();
        if (yeni === 'zaman') {
            zamanHazir = true;
            zamaniCiz();
        }
    }

    gorunumLinkleri.forEach(link => link.addEventListener('click', (olay) => {
        const yeni = link.dataset.gorunum;
        olay.preventDefault();
        if (yeni === gorunum) return;
        ayrintiKapat(false);   // tetikleyici öğe görünümle değiştiği için panel kapanır
        window.Ajanda.rehber?.temizle();   // açık öneri (kayıttan sonra çıkan soru) görünümle birlikte kapanır
        gorunumuAyarla(yeni);
        history.replaceState(null, '', link.href);
        // Dosya son seçilen görünümü hatırlasın (sunucu oturumunda; yanıt beklenmez)
        navigator.sendBeacon('/gorunum.php', new URLSearchParams({ id: DOSYA.id, gorunum: yeni }));
    }));


    // =====================================================================
    // Zaman çizelgesi: yalnızca zamanı olan notlar, günler yatayda, notlar çubuk
    // - Çubuk, notun başlangıç gününden bitiş gününe uzanır (bitiş yoksa tek gün). "Süre" özelliği bitişi hesaplamaz.
    // - Aynı günlere denk gelen çubuklar alt satıra iner (açgözlü yerleştirme).
    // - Yakınlık yalnızca bir günün sütun genişliğini değiştirir: Gün en geniş, Ay en dar.
    // - Çubuklar düğmedir (Tab ile odaklanır, Enter ayrıntı panelini açar); pano kendi kapsayıcısında yatay kaydırılır.
    // =====================================================================

    const YAKINLIKLAR = { gun: 200, hafta: 88, ay: 36 };   // bir günün sütun genişliği (px)
    const GUN_MS = 86400000;
    const KISA_GUNLER = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];   // getUTCDay sırası
    const ayBicimi = new Intl.DateTimeFormat('tr-TR', { month: 'long', year: 'numeric', timeZone: 'UTC' });
    const sorgu = window.matchMedia('(prefers-reduced-motion: reduce)');

    let yakin = 'hafta';
    let zcBas = null;   // çizilen aralığın ilk günü (gün numarası)
    let zcGw = null;    // çizilen gün genişliği

    const gunNo = (iso) => { const [y, a, g] = iso.split('-').map(Number); return Date.UTC(y, a - 1, g) / GUN_MS; };
    const gunIso = (no) => new Date(no * GUN_MS).toISOString().slice(0, 10);
    const gunTuru = (no) => new Date(no * GUN_MS).getUTCDay();   // 0 Pazar … 6 Cumartesi

    const zamanliNotlar = () => [...notlar.values()].filter(n => n.tarih);

    function zamanYenile() {
        if (gorunum === 'zaman' && zamanHazir) zamaniCiz();
    }

    function zamaniCiz() {
        const zamanli = zamanliNotlar();
        const zamansiz = notlar.size - zamanli.length;
        zcNot.textContent = zamansiz ? `${zamansiz} zamansız not bu görünümde görünmez. Zaman eklemek için notun ayrıntısını aç.` : '';
        zcBos.hidden = zamanli.length > 0;
        zcBolge.hidden = zamanli.length === 0;
        if (!zamanli.length) { zcBas = null; seciliyiGuncelle(); return; }

        const gw = YAKINLIKLAR[yakin];
        const bugunNo = gunNo(BASLANGIC.bugun);
        const parcalar = zamanli.map(not => {
            const a = gunNo(not.tarih);
            return { not, a, b: Math.max(a, not.bitis_tarih ? gunNo(not.bitis_tarih) : a) };
        });
        // Aralık: bugünden 30 gün geri, 90 gün ileri; daha uzak notlar varsa aralık onları da kapsar
        const bas = Math.min(bugunNo - 30, ...parcalar.map(p => p.a)) - 3;
        const son = Math.max(bugunNo + 90, ...parcalar.map(p => p.b)) + 3;
        const gunSayisi = son - bas + 1;

        // Yeniden çizimde görünen orta konum (gün cinsinden, kesirli) ve odak korunur; ilk çizimde bugünün ortası
        const merkez = zcBas === null ? bugunNo + 0.5 : zcBas + (zcBolge.scrollLeft + zcBolge.clientWidth / 2) / zcGw;
        const odakId = zcIc.contains(document.activeElement) ? document.activeElement.dataset.id : null;

        // Çubukları satırlara yerleştir (üst üste binenler alt satıra iner)
        parcalar.sort((x, y) => x.a - y.a || (y.b - y.a) - (x.b - x.a) || x.not.sira - y.not.sira);
        const satirSonlari = [];
        for (const p of parcalar) {
            let r = satirSonlari.findIndex(sonGun => sonGun < p.a);
            if (r < 0) { r = satirSonlari.length; satirSonlari.push(-Infinity); }
            satirSonlari[r] = p.b;
            p.satir = r;
        }

        // Üst şerit 1: aylar
        const aylar = [];
        for (let g = bas; g <= son; g++) {
            const anahtar = gunIso(g).slice(0, 7);
            const sonAy = aylar[aylar.length - 1];
            if (sonAy && sonAy.anahtar === anahtar) sonAy.uzunluk++;
            else aylar.push({ anahtar, uzunluk: 1, baslangic: g });
        }
        // Üst şerit 2: günler
        const gunHucreleri = [];
        const zeminHucreleri = [];
        for (let g = bas; g <= son; g++) {
            const tur = gunTuru(g);
            const haftaSonu = tur === 0 || tur === 6;
            const bugun = g === bugunNo;
            const gun = Number(gunIso(g).slice(8));
            gunHucreleri.push(el('div', { class: 'zc__gun' + (haftaSonu ? ' zc__gun--haftasonu' : '') + (bugun ? ' zc__gun--bugun' : ''), 'aria-current': bugun ? 'date' : false },
                el('span', { class: 'zc__gun-ad' }, KISA_GUNLER[tur]),
                el('span', { class: 'zc__gun-no' }, String(gun)),
            ));
            zeminHucreleri.push(el('div', { class: 'zc__zemin-gun' + (haftaSonu ? ' zc__zemin-gun--haftasonu' : '') }));
        }

        const cubuklar = parcalar.map(({ not, a, b, satir }) => {
            const etiket = `${not.baslik}, ${zamanMetni(not)}${not.tamamlandi ? ', tamamlandı' : ''}`;
            return el('li', { class: 'zc__oge', style: `grid-column: ${a - bas + 1} / span ${b - a + 1}; grid-row: ${satir + 1};` },
                el('button', {
                    type: 'button', class: 'zc__cubuk' + (not.tamamlandi ? ' zc__cubuk--bitti' : ''),
                    dataset: { id: String(not.id) }, 'aria-label': etiket, 'aria-controls': 'ayrinti', 'aria-expanded': 'false', title: etiket,
                },
                    not.saat ? el('span', { class: 'zc__saat' }, not.saat) : null,
                    el('span', { class: 'zc__baslik' }, not.baslik),
                ),
            );
        });

        zcIc.style.setProperty('--gw', gw + 'px');
        zcIc.style.setProperty('--gunler', String(gunSayisi));
        zcIc.dataset.yakin = yakin;
        zcIc.replaceChildren(
            el('div', { class: 'zc__aylar', 'aria-hidden': 'true' },
                ...aylar.map(ay => el('div', { class: 'zc__ay', style: `grid-column: ${ay.baslangic - bas + 1} / span ${ay.uzunluk};` },
                    // Ay adı yapışkan: bölge kaydırılsa da görünen ayın adı solda kalır
                    ay.uzunluk * gw >= 90 ? el('span', { class: 'zc__ay-ad' }, ayBicimi.format(new Date(ay.baslangic * GUN_MS))) : null)),
            ),
            el('div', { class: 'zc__gunler', 'aria-hidden': 'true' }, ...gunHucreleri),
            el('div', { class: 'zc__govde' },
                el('div', { class: 'zc__zemin', 'aria-hidden': 'true' }, ...zeminHucreleri),
                // Bugün: dikey çizgi (renk tokens.css'ten)
                (bugunNo >= bas && bugunNo <= son)
                    ? el('div', { class: 'zc__bugun', 'aria-hidden': 'true', style: `left: ${(bugunNo - bas + 0.5) * gw}px;` })
                    : null,
                el('ul', { class: 'zc__cubuklar' }, ...cubuklar),
            ),
        );

        zcBas = bas;
        zcGw = gw;
        zcBolge.scrollLeft = (merkez - bas) * gw - zcBolge.clientWidth / 2;
        if (odakId) zcIc.querySelector(`.zc__cubuk[data-id="${odakId}"]`)?.focus({ preventScroll: true });
        seciliyiGuncelle();
    }

    const kaydirmaDavranisi = () => (sorgu.matches ? 'auto' : 'smooth');

    $('#zc-onceki')?.addEventListener('click', () => zcBolge.scrollBy({ left: -Math.round(zcBolge.clientWidth * 0.75), behavior: kaydirmaDavranisi() }));
    $('#zc-sonraki')?.addEventListener('click', () => zcBolge.scrollBy({ left: Math.round(zcBolge.clientWidth * 0.75), behavior: kaydirmaDavranisi() }));
    $('#zc-bugun')?.addEventListener('click', () => {
        if (zcBas === null) return;
        const hedef = (gunNo(BASLANGIC.bugun) - zcBas + 0.5) * zcGw - zcBolge.clientWidth / 2;
        zcBolge.scrollTo({ left: hedef, behavior: kaydirmaDavranisi() });
    });

    document.querySelectorAll('[data-yakin]').forEach(dugme => dugme.addEventListener('click', () => {
        yakin = dugme.dataset.yakin;
        document.querySelectorAll('[data-yakin]').forEach(d => d.setAttribute('aria-pressed', String(d === dugme)));
        yakinlikDegisti();
    }));

    function yakinlikDegisti() {
        zamaniCiz();
        bildir(`Yakınlık: ${{ gun: 'Gün', hafta: 'Hafta', ay: 'Ay' }[yakin]}`);
    }

    zcIc?.addEventListener('click', (olay) => {
        const cubuk = olay.target.closest('.zc__cubuk');
        if (cubuk) ayrintiDegistir(Number(cubuk.dataset.id));
    });

    // --- Başlangıç ---
    gorunumuAyarla(gorunum);
    sayaclariGuncelle();

    // Ajanda gibi sayfalardan ?not=<id> ile gelindiyse o notun ayrıntı paneli açık başlar
    const acNot = Number(duzen.dataset.acNot);
    if (acNot && notlar.has(acNot)) {
        ayrintiAc(acNot);
        tetikleyici(acNot)?.scrollIntoView({ block: 'center' });
    }
})();
