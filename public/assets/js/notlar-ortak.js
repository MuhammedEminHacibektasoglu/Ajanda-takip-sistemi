/*
 * Notlar sayfalarının ortak yardımcıları (Liste/Kanban/Zaman çizelgesi, Tamamlananlar, Çöp kutusu).
 * Tarihler: saatsiz tarihler DÖNÜŞÜMSÜZ "Y-m-d" metnidir; gün hesapları metinden UTC gün numarasına çevrilerek yapılır
 * (saat dilimi ya da yaz saati kayması olmaz). "Bugün" sunucudan gelir (kullanıcının saat diliminde).
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var AYLAR = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
    var AY_ADLARI = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    var GUN_ADLARI = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];

    var O = (Ajanda.notlarOrtak = { AYLAR: AYLAR, AY_ADLARI: AY_ADLARI, GUN_ADLARI: GUN_ADLARI });

    /** "2026-12-09" → gün numarası (1970-01-01 = 0). */
    O.gunNo = function (metin) {
        var p = metin.split('-');
        return Math.round(Date.UTC(Number(p[0]), Number(p[1]) - 1, Number(p[2])) / 86400000);
    };
    /** Gün numarası → "Y-m-d". */
    O.gunMetni = function (no) { return new Date(no * 86400000).toISOString().slice(0, 10); };
    /** Gün numarasının haftanın günü (0 = Pazar). */
    O.haftaninGunu = function (no) { return (((no + 4) % 7) + 7) % 7; };
    O.tarihParcalari = function (no) {
        var d = new Date(no * 86400000);
        return { yil: d.getUTCFullYear(), ay: d.getUTCMonth(), gun: d.getUTCDate() };
    };

    /** Notun ana tarih eklentisi (yoksa null). */
    O.anaTarih = function (not) {
        for (var i = 0; i < not.eklentiler.length; i++) {
            if (not.eklentiler[i].tip === 'tarih' && not.eklentiler[i].ana_tarih) return not.eklentiler[i];
        }
        return null;
    };

    /** Ana tarihin gün aralığı: {bas, bit (gün no), saat, bitisSaat, tam (tam gösterim)}; zamansız notta null. */
    O.aralik = function (not) {
        var e = O.anaTarih(not);
        if (!e || !e.deger || !e.deger.tarih) return null;
        var d = e.deger;
        var bas = O.gunNo(d.tarih);
        var bit = d.bitis_tarih ? Math.max(bas, O.gunNo(d.bitis_tarih)) : bas;
        return { bas: bas, bit: bit, saat: d.saat, bitisSaat: d.bitis_saat, tam: e.gosterim };
    };

    function kisaGun(no, bugunNo) {
        var p = O.tarihParcalari(no);
        return p.gun + ' ' + AYLAR[p.ay] + (p.yil !== O.tarihParcalari(bugunNo).yil ? ' ' + p.yil : '');
    }

    /** Satır ve kartlardaki kısa tarih: "Bugün 14:30", "Yarın", "12 Ara", "10 Ara – 3 Oca". Zamansızsa null. */
    O.kisaTarih = function (not, bugun) {
        var a = O.aralik(not);
        if (!a) return null;
        var bugunNo = O.gunNo(bugun);
        var f = a.bas - bugunNo;
        var metin = (f === 0 ? 'Bugün' : f === 1 ? 'Yarın' : f === -1 ? 'Dün' : kisaGun(a.bas, bugunNo)) + (a.saat ? ' ' + a.saat : '');
        if (a.bit > a.bas) metin += ' – ' + kisaGun(a.bit, bugunNo) + (a.bitisSaat ? ' ' + a.bitisSaat : '');
        else if (a.bitisSaat && a.bitisSaat !== a.saat) metin += '–' + a.bitisSaat;
        return metin;
    };

    /** Tamamlanmamış ve bitişi bugünden önce mi? */
    O.gecikmisMi = function (not, bugun) {
        var a = O.aralik(not);
        return !!a && !not.tamamlandi && a.bit < O.gunNo(bugun);
    };

    /** Bölüm içi sıra: açık notlar sira ile, tamamlananlar sonda ve tamamlanma sırasıyla (sunucuyla aynı). */
    O.sirala = function (a, b) {
        if (a.tamamlandi !== b.tamamlandi) return a.tamamlandi ? 1 : -1;
        if (a.tamamlandi) return a.tamamlandi_at < b.tamamlandi_at ? -1 : a.tamamlandi_at > b.tamamlandi_at ? 1 : a.id - b.id;
        return a.sira - b.sira || a.id - b.id;
    };

    /** Menü rozetine sayılan not mu (çöpte değil, tamamlanmamış)? */
    function sayilir(n) { return !!n && !n.silindi && !n.tamamlandi; }

    /** Bir notun eski ve yeni hâli arasındaki açık-not sayısı farkını menü rozetlerine yansıtır. */
    O.menuSayilari = function (eski, yeni) {
        if (!Ajanda.menu) return;
        if (sayilir(eski)) Ajanda.menu.sayiDegistir(eski.liste_id, -1);
        if (sayilir(yeni)) Ajanda.menu.sayiDegistir(yeni.liste_id, 1);
        Ajanda.menu.etiketSayilari(sayilir(eski) ? eski.etiketler : [], sayilir(yeni) ? yeni.etiketler : []);
    };

    /** Süresiz tekrarda bu yanıtla oluşan sıradaki görevi (yeni.olusan) menü sayılarına ve verilirse listeye ekler. */
    O.siradakiniEkle = function (yeni, notlar) {
        if (!yeni.olusan) return;
        O.menuSayilari(null, yeni.olusan);
        if (notlar) notlar.push(yeni.olusan);
    };

    /** Ek eklenti sayısı (ana tarih hariç) ve türlerinin adları. */
    O.ekler = function (not) {
        var diger = not.eklentiler.filter(function (e) { return !(e.tip === 'tarih' && e.ana_tarih); });
        return { sayi: diger.length, adlar: diger.map(function (e) { return e.tur_ad; }).join(', ') };
    };

    /** Bildirim satırı: metin + isteğe bağlı eylem düğmesi ({ad, calistir}). */
    O.bildir = function (kap, mesaj, eylem) {
        kap.replaceChildren(mesaj);
        if (eylem) {
            var d = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, eylem.ad);
            d.addEventListener('click', eylem.calistir);
            kap.appendChild(document.createTextNode(' '));
            kap.appendChild(d);
        }
    };

    /** Notun erişilebilir adı için tam tarih metni (örn. "10 Ara 2026 14:30 – 16:00"); zamansızsa boş. */
    O.tamTarih = function (not) {
        var a = O.aralik(not);
        return a ? a.tam : '';
    };

    /** data-odak anahtarlarından ilkini (bulunanı) odaklar. */
    O.odakGeri = function (kap, anahtarlar) {
        for (var i = 0; i < anahtarlar.length; i++) {
            var h = kap.querySelector('[data-odak="' + anahtarlar[i] + '"]');
            if (h && !h.hidden) { h.focus(); return true; }
        }
        return false;
    };

    /** Tekrarlanan görevin simgesi; değilse null. */
    O.tekrarIsareti = function (not) {
        return not.seri_id ? el('span', { 'class': 'ls__ek', title: 'Tekrarlanan görev' }, Ajanda.ikon('tekrar', 14), el('span', { 'class': 'gorsel-gizli' }, 'Tekrarlanan görev')) : null;
    };

    function seriAnahtari(n) { return n.seri_id + '-' + n.bolum_id; }

    /**
     * Aynı serinin aynı bölümdeki açık görevlerini en yakın tarihlisinde toplar (sıra korunur): [{not, kalan: [görev]}]. Tamamlananlar toplanmaz.
     */
    O.seriyeTopla = function (notlar) {
        var seriler = {};
        notlar.forEach(function (n) { var k = seriAnahtari(n); if (n.seri_id && !n.tamamlandi) (seriler[k] = seriler[k] || []).push(n); });
        function zaman(n) { var a = O.aralik(n); return a ? a.bas * 1440 + (a.saat ? a.saat.slice(0, 2) * 60 + Number(a.saat.slice(3)) : 0) : Infinity; }
        Object.keys(seriler).forEach(function (k) { seriler[k].sort(function (a, b) { var x = zaman(a), y = zaman(b); return x === y ? a.id - b.id : x < y ? -1 : 1; }); });
        var sonuc = [];
        notlar.forEach(function (n) {
            var seri = n.seri_id && !n.tamamlandi ? seriler[seriAnahtari(n)] : [n];
            if (seri[0] === n) sonuc.push({ not: n, kalan: seri.slice(1) });
        });
        return sonuc;
    };

    /** Görev kapalı bir "+N tekrar"ın altında kalacaksa o seriyi açar: üzerinde işlem yapılan görev (ve odak) kaybolmasın. Çizimden önce çağrılır. */
    O.seriyiAc = function (notlar, not, acik) {
        if (not.seri_id && !not.tamamlandi && O.seriyeTopla(notlar).every(function (s) { return s.not.id !== not.id; })) acik[seriAnahtari(not)] = true;
    };

    /** Toplanan serinin satırlarını listeye ekler: ilk görev, "+N tekrar" düğmesi ve açıksa kalanlar. acik: {anahtar: true}; degisti: düğmeye basılınca yeniden çizer. */
    O.seriSatirlari = function (ul, oge, acik, satir, degisti) {
        ul.appendChild(satir(oge.not));
        if (!oge.kalan.length) return;
        var anahtar = seriAnahtari(oge.not);
        var d = el('button', { type: 'button', 'class': 'ls-seri__dugme', 'data-odak': 'seri-' + anahtar, 'aria-expanded': acik[anahtar] ? 'true' : 'false',
            'aria-label': '“' + oge.not.baslik + '” görevinin ' + oge.kalan.length + ' tekrarı daha' }, Ajanda.ikon('ok-asagi', 16), '+' + oge.kalan.length + ' tekrar');
        d.addEventListener('click', function () { acik[anahtar] = !acik[anahtar]; degisti(); });
        ul.appendChild(el('li', { 'class': 'ls-seri' }, d));
        if (acik[anahtar]) oge.kalan.forEach(function (n) { ul.appendChild(satir(n)); });
    };

    /** Not satırı/kartı için ortak onay kutusu (44px tıklama alanı). */
    O.onayKutusu = function (not, degisti) {
        var kutu = el('input', { type: 'checkbox', 'aria-label': '“' + not.baslik + '” tamamlandı', 'data-odak': 'not-' + not.id + '-onay' });
        kutu.checked = not.tamamlandi;
        kutu.addEventListener('change', function () { degisti(kutu.checked); });
        return el('label', { 'class': 'ls__onay' }, kutu);
    };
})();
