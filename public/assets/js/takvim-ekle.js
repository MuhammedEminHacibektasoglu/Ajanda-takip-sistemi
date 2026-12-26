/*
 * Takvimin küçük açılır kutuları: hızlı ekleme kutusu ve "+N daha" gün listesi.
 *   Ajanda.takvimEkle.ekleKutusu({ gun, saat, bitisGun, bitisSaat, ankraj, tetikleyici, kapandi, bugunNo, listeler, ekle({baslik, listeId, saat, bitisTarih, bitisSaat, guvence, tekrar}) → Promise })
 *   Ajanda.takvimEkle.gunListesi({ baslik, ogeler, ankraj, tetikleyici, ac(oge, tetik) })
 *   Ajanda.takvimEkle.acikMi()
 * Kutu, ankrajın (DOMRect benzeri {left,right,top,bottom}) yanına açılır; kenara sığmazsa ters yöne açılır.
 * 560px altında alttan açılan sayfa olur (konum CSS'te). Esc ya da dışarı tıklama kapatır; Esc'de odak tetikleyiciye döner.
 * Erişilebilirlik kararı: kutular role="dialog" + aria-modal="true"; Tab/Shift+Tab odağı kutu içinde döndürür (dışarı çıkmaz).
 * (focusout ile kapatma seçilmedi: ekran okuyucu ya da bildirim odağı kısa süre çalarsa yarım yazılmış not kaybolurdu.)
 * Konum CSS özel değişkenleriyle (CSSOM) verilir: satır içi style="" CSP'ye takılır.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var T = Ajanda.takvimTarih;
    var acik = null;           // {kapat(odakDon)}
    var sonListe = null;       // bu sayfada son seçilen liste (varsayılan: sistem listesi)
    var sayac = 0;

    function konumla(kutu, ankraj) {
        var gen = kutu.offsetWidth, yuk = kutu.offsetHeight;
        var pw = window.innerWidth, ph = window.innerHeight, bosluk = 8;
        var sol = ankraj.right + bosluk;
        if (sol + gen > pw - bosluk) sol = ankraj.left - gen - bosluk;   // sağa sığmadı: sola aç
        if (sol < bosluk) sol = Math.max(bosluk, Math.min(ankraj.left, pw - gen - bosluk)); // olmadı: ankrajın üstünde/altında
        var ust = ankraj.top;
        if (ust + yuk > ph - bosluk) ust = ph - yuk - bosluk;             // alta sığmadı: yukarı kaydır
        kutu.style.setProperty('--sol', Math.round(sol) + 'px');
        kutu.style.setProperty('--ust', Math.round(Math.max(bosluk, ust)) + 'px');
    }

    /** Ortak kabuk: konumlar, kapanma kurallarını bağlar. Kapat işlevini verir. */
    function ac(kutu, ankraj, tetikleyici, ilkOdak, kapandi) {
        if (acik) acik.kapat(false);
        document.body.appendChild(kutu);
        konumla(kutu, ankraj);
        var kapali = false;
        function kapat(odakDon) {
            var t = typeof tetikleyici === 'function' ? tetikleyici() : tetikleyici;
            if (kapali) return;
            kapali = true;
            document.removeEventListener('mousedown', disari, true);
            document.removeEventListener('keydown', tus, true);
            window.removeEventListener('resize', yeniden);
            kutu.remove();
            acik = null;
            if (odakDon && t && document.body.contains(t)) t.focus();
            if (kapandi) kapandi();
        }
        // Dışarıdaki bir pencere (ör. çakışma onayı) açıkken onun olayları "dışarı" sayılmaz
        function disari(o) { var d = document.querySelector('dialog[open]'); if (d && !d.contains(kutu)) return; if (!kutu.contains(o.target)) kapat(false); }
        function tus(o) {
            var d = document.querySelector('dialog[open]'); if (d && !d.contains(kutu)) return; 
            if (o.key === 'Escape') { o.preventDefault(); o.stopPropagation(); kapat(true); return; }
            if (o.key !== 'Tab') return;
            // Tab döngüsü: kutudaki odaklanabilir öğeler arasında dönülür; odak kutunun dışındaysa kutuya alınır
            var oge = kutu.querySelectorAll('button, input, select, textarea, a[href], [tabindex]');
            var odaklanabilir = Array.prototype.filter.call(oge, function (h) {
                return !h.disabled && !h.hidden && h.tabIndex >= 0 && h.type !== 'hidden' && h.getClientRects().length > 0;
            });
            if (!odaklanabilir.length) { o.preventDefault(); kutu.focus(); return; }
            var ilk = odaklanabilir[0], son = odaklanabilir[odaklanabilir.length - 1];
            if (!kutu.contains(document.activeElement)) { o.preventDefault(); (o.shiftKey ? son : ilk).focus(); }
            else if (o.shiftKey && document.activeElement === ilk) { o.preventDefault(); son.focus(); }
            else if (!o.shiftKey && document.activeElement === son) { o.preventDefault(); ilk.focus(); }
        }
        function yeniden() { konumla(kutu, ankraj); }
        document.addEventListener('mousedown', disari, true);
        document.addEventListener('keydown', tus, true);
        window.addEventListener('resize', yeniden);
        acik = { kapat: kapat, konumla: yeniden };
        if (ilkOdak) ilkOdak.focus();
        return kapat;
    }

    var E = (Ajanda.takvimEkle = {});
    E.acikMi = function () { return !!acik; };
    E.kapat = function () { if (acik) acik.kapat(false); };

    /**
     * Hızlı ekleme kutusu. sec.gun: başlangıç gün numarası; sec.saat: "HH:MM" | null; sec.bitisGun (gün numarası) / sec.bitisSaat:
     * sürükleme seçiminden gelen bitiş (yoksa null). sec.ekle({baslik, listeId, saat, bitisTarih ("Y-m-d"|null), bitisSaat, guvence, tekrar: {siklik, son_tarih|null}|null}) → Promise.
     * Bitiş boşsa bitişsiz, doluysa bitişli Zaman eklenir; "Bu bir etkinlik" işaretlenince boş bitiş önerilir, bitiş boşaltılınca işaret kalkar.
     */
    E.ekleKutusu = function (sec) {
        var n = ++sayac;
        var O = Ajanda.notlarOrtak;
        var gunMetni = O.gunMetni(sec.gun);
        var aralikli = sec.bitisGun !== null && sec.bitisGun !== undefined && sec.bitisGun !== sec.gun;
        var ayniGunSaatli = !aralikli && sec.bitisGun === sec.gun;   // aynı gün içi saat aralığı: yalnızca başlangıç günü yazılır
        var tarihSatiri = el('p', { 'class': 'tk-pop__tarih' }, aralikli
            ? T.goreli(sec.gun, sec.bugunNo) + ' → ' + T.goreli(sec.bitisGun, sec.bugunNo)
            : T.goreli(sec.gun, sec.bugunNo));
        var baslik = el('input', { type: 'text', id: 'tk-e-baslik-' + n, 'class': 'girdi tk-pop__baslik', maxlength: 120, autocomplete: 'off',
            placeholder: 'Ne yapmak istiyorsunuz?', 'aria-describedby': 'tk-e-hata-' + n });
        var liste = el('select', { id: 'tk-e-liste-' + n, 'class': 'girdi', 'aria-label': 'Liste' });
        sec.listeler.forEach(function (l) { liste.appendChild(el('option', { value: l.id }, l.ad)); });
        var varsayilan = sonListe !== null && sec.listeler.some(function (l) { return l.id === sonListe; })
            ? sonListe : (sec.listeler.filter(function (l) { return l.sistem; })[0] || sec.listeler[0]).id;
        liste.value = String(varsayilan);
        var saat = el('input', { type: 'time', id: 'tk-e-saat-' + n, 'class': 'girdi', 'aria-label': 'Başlangıç saati (isteğe bağlı)' });
        if (sec.saat) saat.value = sec.saat;
        var bitisGun = el('input', { type: 'date', id: 'tk-e-bgun-' + n, 'class': 'girdi', 'aria-label': 'Bitiş günü (isteğe bağlı)', min: gunMetni, max: '2100-12-31',
            'aria-describedby': 'tk-e-bhata-' + n });
        var bitisSaat = el('input', { type: 'time', id: 'tk-e-bsaat-' + n, 'class': 'girdi', 'aria-label': 'Bitiş saati (isteğe bağlı)', 'aria-describedby': 'tk-e-bhata-' + n });
        if (aralikli || ayniGunSaatli) bitisGun.value = O.gunMetni(sec.bitisGun);
        if (sec.bitisSaat) bitisSaat.value = sec.bitisSaat;
        var guvence = el('input', { type: 'checkbox', id: 'tk-e-guvence-' + n, 'aria-describedby': 'tk-e-gyardim-' + n });
        var guvenceSatiri = el('label', { 'class': 'onay-satir', 'for': 'tk-e-guvence-' + n }, guvence, el('span', null, 'Bu bir etkinlik'));
        var oner = Ajanda.eklentiler.bitisOnerici(guvence, bitisGun, bitisSaat, function () { return { tarih: gunMetni, saat: saat.value }; });
        [guvence, saat].forEach(function (g) { g.addEventListener('input', oner); });
        [bitisGun, bitisSaat].forEach(function (g) { g.addEventListener('input', function () { if (!bitisGun.value && !bitisSaat.value) guvence.checked = false; }); });
        var tekrar = Ajanda.eklentiler.tekrarSecici(function () { return gunMetni; });
        tekrar.eleman.addEventListener('change', function () { if (acik) acik.konumla(); });   // kutu uzayınca ekranın dışına taşmasın
        var hata = el('p', { 'class': 'alan__hata', id: 'tk-e-hata-' + n, role: 'alert', hidden: '' });
        var bitisHata = el('p', { 'class': 'alan__hata', id: 'tk-e-bhata-' + n, role: 'alert', hidden: '' });
        var iptal = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var ekle = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, 'Ekle');
        var form = el('form', { 'class': 'tk-pop__form', novalidate: '' },
            el('label', { 'class': 'gorsel-gizli', 'for': 'tk-e-baslik-' + n }, 'Görev başlığı'),
            baslik,
            el('div', { 'class': 'tk-pop__satir' }, liste, saat),
            el('p', { 'class': 'tk-pop__etiket', 'aria-hidden': 'true' }, 'Bitiş (isteğe bağlı)'),
            el('div', { 'class': 'tk-pop__satir tk-pop__satir--bitis' }, bitisGun, bitisSaat),
            bitisHata,
            guvenceSatiri,
            el('p', { 'class': 'tk-pop__yardim soluk', id: 'tk-e-gyardim-' + n }, Ajanda.eklentiler.ETKINLIK_YARDIM),
            tekrar.eleman,
            hata,
            el('div', { 'class': 'tk-pop__eylem' }, iptal, ekle));
        var kutu = el('div', { 'class': 'tk-pop', role: 'dialog', 'aria-modal': 'true', tabindex: '-1',
            'aria-label': 'Hızlı görev ekle: ' + T.uzunGun(sec.gun) + (aralikli ? ' – ' + T.uzunGun(sec.bitisGun) : '') }, tarihSatiri, form);
        var kapat = ac(kutu, sec.ankraj, sec.tetikleyici, baslik, sec.kapandi);

        iptal.addEventListener('click', function () { kapat(true); });
        var gonderiliyor = false; // istek sürerken ikinci gönderim (çift Enter/tık) yok sayılır
        function bitisHatasi(m) {
            bitisHata.textContent = m; bitisHata.hidden = false;
            [bitisGun, bitisSaat].forEach(function (g) { g.setAttribute('aria-invalid', 'true'); });
            (bitisSaat.value && !saat.value ? saat : bitisGun).focus();
        }
        form.addEventListener('submit', function (o) {
            o.preventDefault();
            if (gonderiliyor) return;
            [hata, bitisHata].forEach(function (h) { h.hidden = true; });
            [baslik, bitisGun, bitisSaat].forEach(function (g) { g.removeAttribute('aria-invalid'); });
            if (!baslik.value.trim()) {
                hata.textContent = 'Başlık boş olamaz.'; hata.hidden = false; baslik.setAttribute('aria-invalid', 'true'); baslik.focus(); return;
            }
            // Sunucudaki kurallarla aynı: yalnızca bitiş saati verildiyse aynı gün; saat yoksa bitiş saati de yok; bitiş başlangıçtan önce olamaz
            var aralik = !!(bitisGun.value || bitisSaat.value);
            var bitisTarih = aralik ? (bitisGun.value || gunMetni) : null;
            if (aralik) {
                if (bitisSaat.value && !saat.value) { bitisHatasi('Bitiş saati için başlangıç saatini de girin.'); return; }
                var bas = gunMetni + ' ' + (saat.value || '00:00');
                var bit = bitisTarih + ' ' + (bitisSaat.value || saat.value || '00:00');
                if (bit < bas) { bitisHatasi('Bitiş, başlangıçtan önce olamaz.'); return; }
            }
            if (tekrar.hata()) { tekrar.odakla(); return; }
            gonderiliyor = true;
            ekle.disabled = true;
            form.setAttribute('aria-busy', 'true');
            sonListe = Number(liste.value);
            sec.ekle({ baslik: baslik.value.trim(), listeId: Number(liste.value), saat: saat.value || null,
                bitisTarih: bitisTarih, bitisSaat: aralik ? (bitisSaat.value || saat.value || null) : null, guvence: aralik && guvence.checked, tekrar: tekrar.oku() }).then(function (y) {
                gonderiliyor = false;
                ekle.disabled = false;
                form.removeAttribute('aria-busy');
                if (y.tamam) { kapat(false); return; }
                hata.textContent = y.vazgecildi ? 'Çakışma nedeniyle kaydedilmedi.' : (y.alanlar && (y.alanlar.baslik || y.alanlar['eklentiler.0'] || y.alanlar.son_tarih)) || y.hata;
                hata.hidden = false;
                baslik.focus();
            });
        });
        return kapat;
    };

    /** Bir günün tüm notları (Ay'daki "+N daha"). */
    E.gunListesi = function (sec) {
        var ul = el('ul', { 'class': 'tk-pop__liste' });
        sec.ogeler.forEach(function (n) {
            var d = el('button', { type: 'button', 'class': 'tk-pop__not' + (n.tamamlandi ? ' tk-pop__not--bitti' : ''), 'data-renk': n.liste_renk, 'aria-label': T.adi(n) },
                el('span', { 'class': 'tk-pop__serit', 'aria-hidden': 'true' }),
                el('span', { 'class': 'tk-pop__not-ad' }, n.baslik),
                el('span', { 'class': 'tk-pop__not-saat' }, T.saatAraligi(n, sec.gun)));
            d.addEventListener('click', function () { var tetik = sec.tetikleyici; kapat(false); sec.ac(n, tetik); });
            ul.appendChild(el('li', null, d));
        });
        var kapatDugme = el('button', { type: 'button', 'class': 'ikon-dugme', 'aria-label': 'Kapat' }, Ajanda.ikon('kapat', 20));
        var kutu = el('div', { 'class': 'tk-pop', role: 'dialog', 'aria-modal': 'true', tabindex: '-1', 'aria-label': sec.baslik },
            el('div', { 'class': 'tk-pop__ust' }, el('p', { 'class': 'tk-pop__tarih' }, sec.baslik), kapatDugme), ul);
        var kapat = ac(kutu, sec.ankraj, sec.tetikleyici, ul.querySelector('button') || kapatDugme);
        kapatDugme.addEventListener('click', function () { kapat(true); });
        return kapat;
    };
})();
