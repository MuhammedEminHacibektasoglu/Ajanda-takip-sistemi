/*
 * Takvimin tarih yardımcıları ve not öğesi modeli (DOM yok).
 * Gün hesapları notlar-ortak.js'teki gün numaralarıyla yapılır (1970-01-01 = 0; saat dilimi ya da yaz saati kayması olmaz).
 * "Duvar saati dakikası" = gün numarası * 1440 + günün dakikası: saatli notların başlangıç/bitişi bu sayıyla
 * (kullanıcının saat diliminde) hesaplanır; saatsiz notların dakikası yoktur.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var O = Ajanda.notlarOrtak;

    var T = (Ajanda.takvimTarih = {});
    T.GUN_ADLARI = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    T.KISA_GUN = ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'];
    T.VARSAYILAN_SURE = 30;   // bitişi olmayan saatli notun ızgaradaki süresi (dakika)

    /** Haftanın günü, pazartesi = 0 … pazar = 6. */
    T.haftaGunu = function (no) { return (O.haftaninGunu(no) + 6) % 7; };
    /** Gün numarasının haftasının pazartesisi. */
    T.haftaBasi = function (no) { return no - T.haftaGunu(no); };
    T.ayGunSayisi = function (yil, ay) { return new Date(Date.UTC(yil, ay + 1, 0)).getUTCDate(); };
    /** Ayın 1'i (gün numarası). */
    T.ayBasi = function (no) { var p = O.tarihParcalari(no); return O.gunNo(p.yil + '-' + sifir(p.ay + 1) + '-01'); };
    /** Ay ekler; gün ay sonuna sıkıştırılır (31 Mart + 1 ay = 30 Nisan). */
    T.ayEkle = function (no, n) {
        var p = O.tarihParcalari(no);
        var toplam = p.yil * 12 + p.ay + n;
        var yil = Math.floor(toplam / 12), ay = toplam - yil * 12;
        return O.gunNo(yil + '-' + sifir(ay + 1) + '-' + sifir(Math.min(p.gun, T.ayGunSayisi(yil, ay))));
    };
    function sifir(n) { return n < 10 ? '0' + n : String(n); }
    T.sifir = sifir;

    /** Görünümün gösterdiği gün aralığı {bas, bit} (gün numaraları, ikisi dahil). Ay: 6 tam hafta. */
    T.aralik = function (gorunum, ref) {
        if (gorunum === 'gun') return { bas: ref, bit: ref };
        if (gorunum === 'hafta') { var h = T.haftaBasi(ref); return { bas: h, bit: h + 6 }; }
        if (gorunum === 'yil') {
            var y = O.tarihParcalari(ref).yil;
            return { bas: O.gunNo(y + '-01-01'), bit: O.gunNo(y + '-12-31') };
        }
        var ilk = T.haftaBasi(T.ayBasi(ref));
        return { bas: ilk, bit: ilk + 41 };
    };
    /** Mini ayın 6 haftalık ızgarası. */
    T.miniAralik = function (miniAy) { var ilk = T.haftaBasi(miniAy); return { bas: ilk, bit: ilk + 41 }; };

    function dk(saat) { var p = saat.split(':'); return Number(p[0]) * 60 + Number(p[1]); }
    /** Duvar saati dakikası → {gun, dk}. */
    T.ayir = function (mutlak) { var g = Math.floor(mutlak / 1440); return { gun: g, dk: mutlak - g * 1440 }; };
    T.saatMetni = function (dakika) { return sifir(Math.floor(dakika / 60)) + ':' + sifir(dakika % 60); };

    /**
     * API öğesinden (Takvim modeli) çizim için hesaplanmış öğe:
     *  tamGun   saatsiz mi
     *  basGun, sonGun   ilk ve son gün (sonGun: bitişi gece yarısında biten notta bir önceki gün)
     *  basDk, bitDk     (yalnızca saatli) duvar saati dakikası; bitDk ızgaradaki görünen bitiş (en az 30 dk)
     *  saklananBitDk    saklanan bitiş (bitişi yoksa null): sürüklemede aynı farkla taşınır
     *  cokGun   başka güne uzanıyor mu
     *  bant     Gün boyu satırında bant olarak mı gösterilir (saatsiz ya da 24 saati aşan saatli not)
     */
    T.hazirla = function (o) {
        var n = {}; Object.keys(o).forEach(function (k) { n[k] = o[k]; });
        n.tamGun = o.saat === null;
        n.basGun = O.gunNo(o.tarih);
        if (n.tamGun) {
            n.sonGun = o.bitis_tarih ? Math.max(n.basGun, O.gunNo(o.bitis_tarih)) : n.basGun;
            n.basDk = n.bitDk = n.saklananBitDk = null;
            n.bant = true;
        } else {
            n.basDk = n.basGun * 1440 + dk(o.saat);
            n.saklananBitDk = o.bitis_tarih ? O.gunNo(o.bitis_tarih) * 1440 + dk(o.bitis_saat || o.saat) : null;
            var gercek = n.saklananBitDk !== null && n.saklananBitDk > n.basDk;
            n.bitDk = gercek ? n.saklananBitDk : n.basDk + T.VARSAYILAN_SURE;
            n.sonGun = gercek ? Math.max(n.basGun, T.ayir(n.bitDk - 1).gun) : n.basGun;
            n.bant = n.sonGun > n.basGun && n.bitDk - n.basDk >= 1440;
            n.sureVar = gercek;
        }
        n.cokGun = n.sonGun > n.basGun;
        return n;
    };

    /** Öğenin tam tarih metni (erişilebilir ad ve başlık için): "10 Ara 2026 14:30 – 16:00". */
    T.tamMetin = function (n) {
        var gun = function (no) { var p = O.tarihParcalari(no); return p.gun + ' ' + O.AYLAR[p.ay] + ' ' + p.yil; };
        var s = gun(n.basGun);
        if (n.tamGun) return n.cokGun ? s + ' – ' + gun(n.sonGun) : s;
        s += ' ' + n.saat;
        if (n.bitis_tarih && n.bitis_tarih !== n.tarih) return s + ' – ' + gun(O.gunNo(n.bitis_tarih)) + ' ' + n.bitis_saat;
        return n.bitis_saat && n.bitis_saat !== n.saat ? s + '–' + n.bitis_saat : s;
    };

    /** Tek günde görünen kısa saat metni: "14:30" ya da "14:30–16:00". Saatsizse boş. */
    T.saatAraligi = function (n, gun) {
        if (n.tamGun) return '';
        if (n.cokGun) return gun === n.basGun ? n.saat : gun === n.sonGun ? '→ ' + T.saatMetni(T.ayir(n.bitDk).dk) : '';
        return n.sureVar ? T.saatMetni(n.basDk % 1440) + '–' + T.saatMetni(((n.bitDk % 1440) + 1440) % 1440) : n.saat;
    };

    /** Not için ortak erişilebilir ad. */
    T.adi = function (n) {
        return n.baslik + ', ' + T.tamMetin(n) + ', ' + n.liste_ad + (n.tamamlandi ? ', tamamlandı' : '');
    };

    /** "23 Ara · 16 gün kaldı" gibi göreli tarih metni. */
    T.goreli = function (no, bugunNo) {
        var f = no - bugunNo;
        var p = O.tarihParcalari(no);
        var ad = p.gun + ' ' + O.AYLAR[p.ay];
        if (f === 0) return ad + ' · bugün';
        if (f === 1) return ad + ' · yarın';
        if (f === -1) return ad + ' · dün';
        return ad + ' · ' + Math.abs(f) + (f > 0 ? ' gün kaldı' : ' gün önce');
    };

    /** Gün numarasından "9 Aralık 2026 Çarşamba". */
    T.uzunGun = function (no) {
        var p = O.tarihParcalari(no);
        return p.gun + ' ' + O.AY_ADLARI[p.ay] + ' ' + p.yil + ' ' + T.GUN_ADLARI[O.haftaninGunu(no)];
    };

    /**
     * Şeritlere yerleştirme (Ay hafta satırı ve Gün boyu satırı): çok günlüler önce (başlangıca, sonra uzunluğa göre),
     * tek günlükler sonra (saatsiz önce, sonra saate göre); her öğe en alçak boş şeride girer.
     * @return {Array<{oge, kol, uz, serit, solDevam, sagDevam}>} kol: bas'tan 0 tabanlı sütun
     */
    T.seritle = function (ogeler, bas, sayi) {
        var sonuc = [];
        var dolu = [];
        var secili = ogeler.filter(function (n) { return n.sonGun >= bas && n.basGun <= bas + sayi - 1; });
        secili.sort(function (a, b) {
            if (a.cokGun !== b.cokGun) return a.cokGun ? -1 : 1;
            if (a.basGun !== b.basGun) return a.basGun - b.basGun;
            if (a.cokGun && a.sonGun !== b.sonGun) return b.sonGun - a.sonGun;
            if (a.tamGun !== b.tamGun) return a.tamGun ? -1 : 1;
            return (a.basDk || 0) - (b.basDk || 0) || a.id - b.id;
        });
        secili.forEach(function (n) {
            var k1 = Math.max(n.basGun, bas) - bas, k2 = Math.min(n.sonGun, bas + sayi - 1) - bas;
            var s = 0;
            for (;; s++) {
                dolu[s] = dolu[s] || [];
                var bos = true;
                for (var k = k1; k <= k2; k++) if (dolu[s][k]) { bos = false; break; }
                if (bos) break;
            }
            for (var j = k1; j <= k2; j++) dolu[s][j] = true;
            sonuc.push({ oge: n, kol: k1, uz: k2 - k1 + 1, serit: s, solDevam: n.basGun < bas, sagDevam: n.sonGun > bas + sayi - 1 });
        });
        return sonuc;
    };

    /** Gün başına not sayısı: {gunNo: sayı} (çok günlük not kapsadığı her güne sayılır; aralık dışı yok sayılır). */
    T.gunSayimi = function (ogeler, bas, bit) {
        var s = {};
        ogeler.forEach(function (n) {
            for (var g = Math.max(n.basGun, bas); g <= Math.min(n.sonGun, bit); g++) s[g] = (s[g] || 0) + 1;
        });
        return s;
    };
})();
