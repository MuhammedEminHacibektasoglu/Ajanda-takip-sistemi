/* Yeni Not sayfası: başlık, liste/bölüm, önem (0-5), eklentiler; tek API çağrısıyla kaydeder, sayfa yenilenmez. */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = Ajanda.eklentiler;
    var kok = document.getElementById('yeni-not');
    if (!kok) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var turler = veri.turler;
    var listeler = veri.listeler;

    var baslik = document.getElementById('yn-baslik');
    var baslikHata = document.getElementById('yn-baslik-hata');
    var sayac = document.getElementById('yn-sayac');
    var listeSec = document.getElementById('yn-liste');
    var bolumSec = document.getElementById('yn-bolum');
    var onemli = document.getElementById('yn-onemli');
    var ekleDugme = document.getElementById('yn-eklenti-ekle');
    var kaydetDugme = document.getElementById('yn-kaydet');
    var bildirim = document.getElementById('yn-bildirim');
    var kaydediyor = false;

    // ---------- Liste ve bölüm seçicileri ----------
    listeler.forEach(function (l) {
        listeSec.appendChild(el('option', { value: l.id }, l.ad));
    });
    listeSec.value = String(veri.varsayilanListe);

    function bolumleriDoldur() {
        var liste = listeler.filter(function (l) { return String(l.id) === listeSec.value; })[0];
        bolumSec.replaceChildren();
        (liste ? liste.bolumler : []).forEach(function (b) { bolumSec.appendChild(el('option', { value: b.id }, b.ad)); });
    }
    listeSec.addEventListener('change', bolumleriDoldur);
    bolumleriDoldur();

    onemli.addEventListener('click', function () {
        var yeni = (Number(onemli.dataset.onem) + 1) % 6; // 0→1→…→5→0
        Ajanda.onemDugmesiniCiz(onemli, yeni);
        bildirim.replaceChildren(el('p', { 'class': 'gorsel-gizli' }, yeni ? 'Önem: ' + yeni + ' / 5.' : 'Önem yok.')); // role=status: sesli duyurulur
    });

    // ---------- Başlık ----------
    function baslikHataGoster(mesaj) {
        baslikHata.textContent = mesaj || '';
        baslikHata.hidden = !mesaj;
        if (mesaj) baslik.setAttribute('aria-invalid', 'true'); else baslik.removeAttribute('aria-invalid');
    }
    baslik.addEventListener('input', function () {
        baslikHataGoster('');
        // Sayaç yalnızca sona yaklaşınca görünür
        var uzunluk = baslik.value.length;
        sayac.hidden = uzunluk < 100;
        sayac.textContent = uzunluk + ' / 120';
    });

    // ---------- Eklentiler ----------
    var liste = E.liste(document.getElementById('yn-eklentiler'), {
        grup: 'yn',
        kaldirIstegi: function (satir) {
            // Yüklenmiş ama notla birlikte hiç kaydedilmeyecek dosya sunucuda yetim kalmasın
            if (satir.tur.tip === 'dosya') {
                var yuklemeId = satir.oku();
                if (yuklemeId) Ajanda.api('/api/yuklemeler/' + yuklemeId + '/sil', { yontem: 'POST', govde: {} });
            }
            liste.sil(satir);
            ekleDugme.focus();
        }
    });

    function eklentiEkle(tur) {
        var satir = liste.ekle(tur, null);
        satir.odakla();
    }

    function menuAc(odakDon) {
        E.turMenusu({
            turler: turler,
            ankraj: ekleDugme,
            odakDon: odakDon,
            secildi: eklentiEkle,
            yeniTur: function () {
                E.turDialogu({
                    onKaydet: function (tur) {
                        turler.push(tur);
                        eklentiEkle(tur);
                    }
                });
            }
        });
    }
    ekleDugme.addEventListener('click', function () { menuAc(ekleDugme); });

    // "/" menüyü açar: boş başlıkta ve eklenti bölümünde (metin girdilerinde "/" normal karakterdir)
    baslik.addEventListener('keydown', function (o) {
        if (o.key === '/' && baslik.value === '' && !o.isComposing && !o.ctrlKey && !o.metaKey && !o.altKey) {
            o.preventDefault();
            menuAc(baslik);
        } else if (o.key === 'Enter' && !o.isComposing) {
            o.preventDefault();
            kaydet();
        }
    });
    document.querySelector('.yeni-not__eklentiler').addEventListener('keydown', function (o) {
        var hedef = o.target;
        var yazmaAlani = hedef.matches('input:not([type="checkbox"]):not([type="radio"]):not([type="file"]), textarea, select');
        if (o.key === '/' && !yazmaAlani && !o.isComposing && !o.ctrlKey && !o.metaKey && !o.altKey) {
            o.preventDefault();
            menuAc(hedef);
        }
    });
    // Ctrl/Cmd+Enter her yerde kaydeder
    kok.addEventListener('keydown', function (o) {
        if (o.key === 'Enter' && (o.ctrlKey || o.metaKey)) {
            o.preventDefault();
            kaydet();
        }
    });

    // ---------- Kaydet ----------
    function bildir(tur, icerik) {
        var parcalar = [].concat(icerik);
        bildirim.replaceChildren(el.apply(null, ['p', { 'class': 'bildirim bildirim--' + tur }].concat(parcalar)));
    }

    function sifirla() {
        baslik.value = '';
        sayac.hidden = true;
        liste.temizle();
        Ajanda.onemDugmesiniCiz(onemli, 0);
        // Liste ve bölüm seçimi kalır: art arda aynı yere not eklemek kolay olsun
        baslik.focus();
    }

    function kaydet() {
        if (kaydediyor) return;
        bildirim.replaceChildren();
        var metin = baslik.value.trim();
        if (metin === '') {
            baslikHataGoster('Başlık boş olamaz.');
            baslik.focus();
            return;
        }
        var kalemler = [];
        var satirlar = [];
        var mesgul = null;
        liste.satirlar().forEach(function (s) {
            s.hataTemizle();
            if (s.mesgul()) { mesgul = s; return; }
            var d = s.oku();
            if (d === null) return; // boş eklentiler kaydedilmez
            kalemler.push({ tur_id: s.tur.id, deger: d, ana_tarih: s.tur.tip === 'tarih' && s.ana });
            satirlar.push(s);
        });
        if (mesgul) {
            mesgul.hataGoster('Dosya yükleniyor, bitmesini bekleyin.');
            return;
        }

        kaydediyor = true;
        kaydetDugme.disabled = true;
        Ajanda.api('/api/notlar', {
            yontem: 'POST',
            govde: {
                baslik: metin, liste_id: Number(listeSec.value), bolum_id: Number(bolumSec.value),
                onem: Number(onemli.dataset.onem), eklentiler: kalemler
            }
        }).then(function (y) {
            kaydediyor = false;
            kaydetDugme.disabled = false;
            if (y.tamam) {
                bildir('basari', [
                    'Görev kaydedildi · ',
                    el('a', { href: '/gorevler/' + y.veri.liste_id + '?not=' + y.veri.id }, 'Görüntüle'),
                    ' · ',
                    el('a', { href: '/asistan/sablon/yeni?not=' + y.veri.id }, 'Bu görevi şablon yap')
                ]);
                sifirla();
                return;
            }
            var a = y.alanlar || {};
            var ilkHata = null;
            if (a.baslik) { baslikHataGoster(a.baslik); ilkHata = baslik; }
            satirlar.forEach(function (s, i) {
                if (a['eklentiler.' + i]) {
                    s.hataGoster(a['eklentiler.' + i]);
                    ilkHata = ilkHata || s;
                }
            });
            if (a.eklentiler) bildir('hata', a.eklentiler);
            else if (!ilkHata) bildir('hata', y.hata || 'Görev kaydedilemedi.');
            if (ilkHata === baslik) baslik.focus(); else if (ilkHata) ilkHata.odakla();
        });
    }
    kaydetDugme.addEventListener('click', kaydet);

    baslik.focus();
})();
