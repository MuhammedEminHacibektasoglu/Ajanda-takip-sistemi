/*
 * Bir listenin sayfası: Liste · Kanban. İki görünüm aynı not dizisini (notlar) paylaşır;
 * görünüm seçici sayfayı yenilemez. Sunucudaki her değişiklikten sonra durum güncellenir ve görünüm yeniden çizilir
 * (odak data-odak anahtarıyla korunur). Sıra değişen işlemlerde (taşıma, bölüm silme) not listesi sunucudan yeniden okunur.
 */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var O = Ajanda.notlarOrtak;
    var kok = document.getElementById('notlar-sayfasi');
    if (!kok) return;

    var veri = JSON.parse(document.getElementById('sayfa-verisi').textContent);
    var listeler = Ajanda.uygulamaVerisi().listeler; // menüyle ve panelle paylaşılan nesneler
    var liste = listeler.filter(function (l) { return l.id === veri.liste_id; })[0];
    var notlar = veri.notlar;
    var bugun = veri.bugun;
    var LISTE_SINIRI = 5000;
    var gorunum = veri.gorunum;

    var govde = document.getElementById('notlar-govde');
    var bildirimP = document.getElementById('notlar-bildirim');
    var baslikH = document.getElementById('sayfa-baslik');
    var hizliForm = document.getElementById('hizli-ekle');
    var hizliGirdi = document.getElementById('hizli-ekle-girdi');
    var hizliHata = document.getElementById('hizli-ekle-hata');
    var segmentler = Array.prototype.slice.call(document.querySelectorAll('#gorunum-secici [data-gorunum]'));

    var kapali = {};          // kapalı bölümler (Liste görünümü): bolumId -> true
    var acikSeriler = {};     // kalan tekrarları gösterilen seriler (O.seriSatirlari)
    var ekleDurumu = null;    // açık bölüm ekleme formu: {bolumId, deger}
    var suruklenen = null;    // sürüklenen notun id'si

    // ---------- Panel ----------
    var panel = Ajanda.notPaneli.kur({
        sabit: true,
        turler: veri.turler,
        listeler: listeler,
        onDegisti: notDegisti,
        onKapandi: function (neden, not) {
            if (not && !O.odakGeri(govde, ['not-' + not.id + '-baslik'])) baslikH.focus();
        }
    });

    function notAc(not, tetikleyici) { panel.ac(not.id, tetikleyici); }

    /** Panelden (ya da başka bir yerden) gelen güncel not: listede güncellenir, bu sayfadan çıkmışsa kaldırılır. */
    function notDegisti(yeni) {
        var i = notlar.findIndex(function (n) { return n.id === yeni.id; });
        if (i < 0) return;
        O.menuSayilari(notlar[i], yeni);
        O.siradakiniEkle(yeni, notlar);
        if (yeni.silindi) {
            notlar.splice(i, 1);
            bildir('“' + yeni.baslik + '” çöp kutusuna taşındı.' + Ajanda.eklentiler.siradakiMetni(yeni), false, {
                ad: 'Geri al',
                calistir: function () {
                    Ajanda.api('/api/notlar/' + yeni.id + '/geri-al', { yontem: 'POST', govde: {} }).then(function (y) {
                        if (!y.tamam) { bildir('Geri alınamadı: ' + y.hata, true); return; }
                        O.menuSayilari(null, y.veri);
                        yenile().then(function () { bildir('“' + y.veri.baslik + '” geri alındı.'); });
                    });
                }
            });
        } else if (yeni.liste_id !== liste.id) {
            notlar.splice(i, 1);
            bildir('“' + yeni.baslik + '” “' + yeni.liste_ad + '” listesine taşındı; bu listeden çıktı.');
        } else {
            notlar[i] = yeni;
            O.seriyiAc(notlar, yeni, acikSeriler);
        }
        ciz();
    }

    // ---------- Bildirim ----------
    function bildir(mesaj, hata, eylem) {
        bildirimP.classList.toggle('nsayfa__bildirim--hata', !!hata);
        O.bildir(bildirimP, mesaj, eylem);
    }

    // ---------- Veri ----------
    function acikSayisi() { return notlar.filter(function (n) { return !n.tamamlandi; }).length; }

    /** Not listesini sunucudan yeniden okur (sıra değişen işlemlerden sonra). */
    function yenile() {
        return Ajanda.api('/api/notlar?liste_id=' + liste.id).then(function (y) {
            if (y.tamam) {
                notlar = y.veri;
                // Rozet sunucudaki sayıdır; liste 5000'e kırpılmışsa dizideki sayı eksik kalır, o zaman dokunulmaz
                if (!veri.kirpildi && notlar.length < LISTE_SINIRI) Ajanda.menu.sayiAyarla(liste.id, acikSayisi());
            } else {
                bildir('Liste yenilenemedi: ' + y.hata, true);
            }
            ciz();
        });
    }

    function bolumNotlari(bolumId) {
        return notlar.filter(function (n) { return n.bolum_id === bolumId; }).sort(O.sirala);
    }

    function notEkle(baslik, bolumId, ekler) {
        var govdeNesnesi = { baslik: baslik, liste_id: liste.id, bolum_id: bolumId };
        if (ekler) govdeNesnesi.eklentiler = ekler;
        return Ajanda.api('/api/notlar', { yontem: 'POST', govde: govdeNesnesi }).then(function (y) {
            if (y.tamam) {
                notlar.push(y.veri);
                O.menuSayilari(null, y.veri);
            }
            return y;
        });
    }

    function tamamla(not, isaret) {
        Ajanda.api('/api/notlar/' + not.id, { yontem: 'POST', govde: { tamamlandi: isaret } }).then(function (y) {
            if (!y.tamam) { bildir('Kaydedilemedi: ' + y.hata, true); ciz(); return; }
            var i = notlar.findIndex(function (n) { return n.id === not.id; });
            O.menuSayilari(notlar[i], y.veri);
            notlar[i] = y.veri;
            O.siradakiniEkle(y.veri, notlar);
            O.seriyiAc(notlar, y.veri, acikSeriler);
            panel.guncelle(y.veri);
            bildir('“' + y.veri.baslik + '” ' + (isaret ? 'tamamlandı.' : 'yeniden açıldı.') + Ajanda.eklentiler.siradakiMetni(y.veri), !!y.veri.olusmadi);
            ciz();
        });
    }

    function tasiNot(not, bolumId, sira) {
        var g = { bolum_id: bolumId };
        if (sira !== null && sira !== undefined) g.sira = sira;
        return Ajanda.api('/api/notlar/' + not.id + '/tasi', { yontem: 'POST', govde: g }).then(function (y) {
            if (!y.tamam) { bildir('Taşınamadı: ' + y.hata, true); return; }
            // Sunucu yalnızca sırası yeniden yazılan notları bildirir; tüm liste yeniden indirilmez
            var yeni = y.veri;
            var etkilenen = yeni.etkilenen || [];
            delete yeni.etkilenen;
            var i = notlar.findIndex(function (n) { return n.id === yeni.id; });
            if (i >= 0) { O.menuSayilari(notlar[i], yeni); notlar[i] = yeni; }
            etkilenen.forEach(function (b) {
                b.notlar.forEach(function (k) {
                    var n = notlar.filter(function (x) { return x.id === k.id; })[0];
                    if (n) n.sira = k.sira;
                });
            });
            O.seriyiAc(notlar, yeni, acikSeriler);
            panel.guncelle(yeni);
            bildir('“' + not.baslik + '” “' + yeni.bolum_ad + '” bölümüne taşındı.');
            ciz();
        });
    }

    // ---------- Çizim ----------
    function ciz() {
        var odak = document.activeElement && govde.contains(document.activeElement) ? document.activeElement.getAttribute('data-odak') : null;
        govde.setAttribute('data-gorunum', gorunum);
        hizliForm.hidden = gorunum !== 'liste';
        segmentler.forEach(function (d) { d.setAttribute('aria-pressed', d.getAttribute('data-gorunum') === gorunum ? 'true' : 'false'); });
        govde.replaceChildren(gorunum === 'kanban' ? kanbanCiz() : listeCiz());
        if (odak) odakKoru(odak);
    }

    /** Yeniden çizimden sonra odağı geri verir; öğe yoksa yakın bir karşılığına gider (taşınan kartın okları gibi). */
    function odakKoru(anahtar) {
        var adaylar = [anahtar];
        var m = /^not-(\d+)-(sonraki|onceki|onay|baslik)$/.exec(anahtar);
        if (m) {
            if (m[2] === 'sonraki') adaylar.push('not-' + m[1] + '-onceki');
            if (m[2] === 'onceki') adaylar.push('not-' + m[1] + '-sonraki');
            adaylar.push('not-' + m[1] + '-baslik');
        }
        O.odakGeri(govde, adaylar);
    }

    function simge(ad, boyut) { return Ajanda.ikon(ad, boyut); }

    function notOgesi(not, kanban, bolumIndex) {
        var li = el('li', { 'class': 'ls' + (not.tamamlandi ? ' ls--bitti' : ''), 'data-not-id': not.id });
        li.appendChild(O.onayKutusu(not, function (isaret) { tamamla(not, isaret); }));
        var baslik = el('button', { type: 'button', 'class': 'ls__baslik', 'data-odak': 'not-' + not.id + '-baslik' }, not.baslik);
        baslik.addEventListener('click', function () { notAc(not, baslik); });
        li.appendChild(baslik);

        var meta = el('span', { 'class': 'ls__meta' });
        if (not.onem) meta.appendChild(Ajanda.onemRozeti(not.onem)); // başlığın önüne değil üst bilgi satırına: başlıklar hizalı kalır
        var tekrar = O.tekrarIsareti(not);
        if (tekrar) meta.appendChild(tekrar);
        var kisa = O.kisaTarih(not, bugun);
        if (kisa) {
            var gecikmis = O.gecikmisMi(not, bugun);
            meta.appendChild(el('span', { 'class': 'ls__tarih' + (gecikmis ? ' ls__tarih--gecikmis' : ''), title: O.tamTarih(not) },
                gecikmis ? el('span', { 'class': 'gorsel-gizli' }, 'Gecikmiş: ') : null, kisa));
        }
        var ek = O.ekler(not);
        if (ek.sayi) {
            meta.appendChild(el('span', { 'class': 'ls__ek', title: ek.adlar },
                simge('ek', 14), el('span', { 'aria-hidden': 'true' }, String(ek.sayi)), el('span', { 'class': 'gorsel-gizli' }, ek.sayi + ' eklenti: ' + ek.adlar)));
        }
        if (kanban) li.appendChild(el('span', { 'class': 'ls__satir-sonu', 'aria-hidden': 'true' })); // kartta üst satır (onay+başlık) ile alt satır (tarih+oklar) ayrılır
        if (meta.childNodes.length || kanban) li.appendChild(meta);

        if (kanban) {
            var oklar = el('span', { 'class': 'ls__oklar' });
            var bolumler = liste.bolumler;
            [['onceki', -1, 'ok-sol'], ['sonraki', 1, 'ok-sag']].forEach(function (o) {
                var hedef = bolumler[bolumIndex + o[1]];
                if (!hedef) return; // ilk sütunda "önceki", sonuncuda "sonraki" yok
                var d = el('button', { type: 'button', 'class': 'ikon-dugme', 'data-odak': 'not-' + not.id + '-' + o[0],
                    'aria-label': '“' + not.baslik + '” görevini “' + hedef.ad + '” bölümüne taşı', title: hedef.ad + ' bölümüne taşı' }, simge(o[2], 20));
                d.addEventListener('click', function () { tasiNot(not, hedef.id, null); });
                oklar.appendChild(d);
            });
            li.appendChild(oklar);
            li.setAttribute('draggable', 'true');
            li.addEventListener('dragstart', function (o) {
                suruklenen = not.id;
                o.dataTransfer.setData('text/plain', String(not.id));
                o.dataTransfer.effectAllowed = 'move';
                li.classList.add('ls--surukleniyor');
            });
            li.addEventListener('dragend', function () {
                suruklenen = null;
                li.classList.remove('ls--surukleniyor');
                Array.prototype.forEach.call(document.querySelectorAll('.ls-bolum--hedef'), function (b) { b.classList.remove('ls-bolum--hedef'); });
            });
        }
        return li;
    }

    function bolumBasligi(bolum, kanban, notSayisi, kapaliMi, listeKimligi) {
        var ust = el('header', { 'class': 'ls-bolum__ust' });
        var baslikIcerik = [kanban ? null : simge('ok-asagi', 18), el('span', { 'class': 'ls-bolum__ad' }, bolum.ad),
            el('span', { 'class': 'ls-bolum__sayi' }, String(notSayisi), el('span', { 'class': 'gorsel-gizli' }, ' görev'))];
        var ac;
        if (kanban) {
            // Sütunlar kapanmaz: başlık düğme değil, yalnızca başlık
            ac = el('h3', { 'class': 'ls-bolum__ac ls-bolum__ac--sabit' });
            baslikIcerik.forEach(function (c) { if (c) ac.appendChild(c); });
        } else {
            ac = el('button', { type: 'button', 'class': 'ls-bolum__ac', 'data-odak': 'bolum-' + bolum.id + '-ac',
                'aria-expanded': kapaliMi ? 'false' : 'true', 'aria-controls': listeKimligi });
            baslikIcerik.forEach(function (c) { if (c) ac.appendChild(c); });
            ac.addEventListener('click', function () {
                kapali[bolum.id] = !kapali[bolum.id];
                ac.setAttribute('aria-expanded', kapali[bolum.id] ? 'false' : 'true');
                document.getElementById(listeKimligi).hidden = !!kapali[bolum.id];
                var f = document.getElementById('bolum-ekle-' + bolum.id);
                if (f) f.hidden = !!kapali[bolum.id];
            });
        }
        var arti = el('button', { type: 'button', 'class': 'ikon-dugme', 'data-odak': 'bolum-' + bolum.id + '-arti', 'aria-label': '“' + bolum.ad + '” bölümüne görev ekle' }, simge('arti', 20));
        arti.addEventListener('click', function () {
            ekleDurumu = { bolumId: bolum.id, deger: '' };
            kapali[bolum.id] = false;
            ciz();
            O.odakGeri(govde, ['bolum-ekle-' + bolum.id]);
        });
        var daha = el('button', { type: 'button', 'class': 'ikon-dugme', 'data-odak': 'bolum-' + bolum.id + '-daha', 'aria-haspopup': 'menu', 'aria-expanded': 'false',
            'aria-label': '“' + bolum.ad + '” bölümü işlemleri' }, simge('uc-nokta', 20));
        daha.addEventListener('click', function () {
            var ogeler = [{ ad: 'Yeniden adlandır…', ikon: 'gorunum-liste', calistir: function () { bolumAdla(bolum); } }];
            if (liste.bolumler.length > 1) ogeler.push({ ad: 'Sil…', ikon: 'cop', tehlike: true, calistir: function () { bolumSil(bolum); } });
            Ajanda.acilirMenu(daha, ogeler);
        });
        ust.append(ac, arti, daha);
        return ust;
    }

    function bolumEkleFormu(bolum) {
        var girdi = el('input', { type: 'text', 'class': 'girdi', maxlength: 120, autocomplete: 'off', placeholder: 'Görev başlığı', 'data-odak': 'bolum-ekle-' + bolum.id,
            'aria-label': '“' + bolum.ad + '” bölümüne yeni görev' });
        girdi.value = ekleDurumu.deger;
        var ekle = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, 'Ekle');
        var form = el('form', { 'class': 'ls-bolum__ekle', id: 'bolum-ekle-' + bolum.id, novalidate: '' }, girdi, ekle);
        girdi.addEventListener('input', function () { ekleDurumu.deger = girdi.value; });
        girdi.addEventListener('keydown', function (o) {
            if (o.key === 'Escape') {
                o.preventDefault();
                ekleDurumu = null;
                ciz();
                O.odakGeri(govde, ['bolum-' + bolum.id + '-arti']);
            }
        });
        var gonderiliyor = false; // istek sürerken ikinci gönderim (çift Enter/tık) yok sayılır
        form.addEventListener('submit', function (o) {
            o.preventDefault();
            if (gonderiliyor) return;
            var b = girdi.value.trim();
            if (!b) { girdi.focus(); return; }
            gonderiliyor = true;
            ekle.disabled = true;
            form.setAttribute('aria-busy', 'true');
            notEkle(b, bolum.id).then(function (y) {
                gonderiliyor = false;
                ekle.disabled = false;
                form.removeAttribute('aria-busy');
                if (!y.tamam) { bildir('Eklenemedi: ' + ((y.alanlar && y.alanlar.baslik) || y.hata), true); girdi.focus(); return; }
                ekleDurumu = { bolumId: bolum.id, deger: '' };
                bildir('“' + y.veri.baslik + '” “' + bolum.ad + '” bölümüne eklendi.');
                ciz();
                O.odakGeri(govde, ['bolum-ekle-' + bolum.id]);
            });
        });
        return form;
    }

    function bolumKutusu(bolum, i, kanban) {
        var bolumNot = bolumNotlari(bolum.id);
        var kimlik = 'bolum-liste-' + bolum.id;
        var kutu = el('section', { 'class': 'ls-bolum', 'data-bolum-id': bolum.id, 'aria-label': bolum.ad });
        kutu.appendChild(bolumBasligi(bolum, kanban, bolumNot.length, !!kapali[bolum.id], kimlik));
        if (ekleDurumu && ekleDurumu.bolumId === bolum.id) {
            var f = bolumEkleFormu(bolum);
            f.hidden = !kanban && !!kapali[bolum.id];
            kutu.appendChild(f);
        }
        var ul = el('ul', { 'class': 'ls-notlar', id: kimlik });
        ul.hidden = !kanban && !!kapali[bolum.id];
        if (!bolumNot.length) ul.appendChild(el('li', { 'class': 'ls-bolum__bos' }, kanban ? 'Görev yok. “+” ile ekleyin ya da bir kartı buraya sürükleyin.' : 'Bu bölümde görev yok. “+” ile ekleyebilirsiniz.'));
        O.seriyeTopla(bolumNot).forEach(function (s) {
            O.seriSatirlari(ul, s, acikSeriler, function (n) { return notOgesi(n, kanban, i); }, ciz);
        });
        kutu.appendChild(ul);
        if (kanban) sutunuHazirla(kutu, ul, bolum);
        return kutu;
    }

    function bolumEkleDugmesi(sinif) {
        var d = el('button', { type: 'button', 'class': sinif, 'data-odak': 'bolum-ekle-dugme' }, simge('arti', 18), el('span', null, 'Bölüm ekle'));
        d.addEventListener('click', bolumEkle);
        return d;
    }

    function listeCiz() {
        var kap = document.createDocumentFragment();
        if (!notlar.length) {
            kap.appendChild(el('div', { 'class': 'kbos' },
                el('p', null, 'Bu listede henüz görev yok.'),
                el('p', { 'class': 'soluk' }, 'Yukarıdaki satıra bir başlık yazıp Enter’a basarak ilk görevinizi ekleyin.')));
        }
        liste.bolumler.forEach(function (b, i) { kap.appendChild(bolumKutusu(b, i, false)); });
        kap.appendChild(el('div', { 'class': 'liste-alt' }, bolumEkleDugmesi('dugme dugme--ikincil')));
        return kap;
    }

    function kanbanCiz() {
        var tahta = el('div', { 'class': 'tahta', role: 'group', 'aria-label': 'Bölümler' });
        liste.bolumler.forEach(function (b, i) { tahta.appendChild(bolumKutusu(b, i, true)); });
        tahta.appendChild(bolumEkleDugmesi('ls-bolum-ekle'));
        return tahta;
    }

    /** Kanban sütunu: sürükle-bırak hedefi. Bırakılan yerin altındaki ilk açık karttan sıra çıkarır. */
    function sutunuHazirla(kutu, ul, bolum) {
        kutu.addEventListener('dragover', function (o) {
            if (suruklenen === null) return;
            o.preventDefault();
            o.dataTransfer.dropEffect = 'move';
            kutu.classList.add('ls-bolum--hedef');
        });
        kutu.addEventListener('dragleave', function (o) {
            if (!kutu.contains(o.relatedTarget)) kutu.classList.remove('ls-bolum--hedef');
        });
        kutu.addEventListener('drop', function (o) {
            if (suruklenen === null) return;
            o.preventDefault();
            kutu.classList.remove('ls-bolum--hedef');
            var not = notlar.filter(function (n) { return n.id === suruklenen; })[0];
            var alttaki = Array.prototype.filter.call(ul.querySelectorAll('li.ls'), function (li) {
                if (li.classList.contains('ls--bitti') || Number(li.getAttribute('data-not-id')) === suruklenen) return false;
                var r = li.getBoundingClientRect();
                return r.top + r.height / 2 >= o.clientY;
            })[0];
            // Sıra ekrandaki satırdan değil bölümdeki açık görevlerden: toplanan tekrarlar ekranda yoktur ama sırada yer tutar
            var aciklar = bolumNotlari(bolum.id).filter(function (n) { return !n.tamamlandi && n.id !== suruklenen; });
            var sira = alttaki ? aciklar.findIndex(function (n) { return n.id === Number(alttaki.getAttribute('data-not-id')); }) : aciklar.length;
            suruklenen = null;
            if (not) tasiNot(not, bolum.id, sira);
        });
    }

    // ---------- Hızlı ekleme (Liste görünümü; not ilk bölüme) ----------
    var hizliDugme = hizliForm.querySelector('button[type="submit"]');
    var hizliGonderiyor = false; // istek sürerken ikinci gönderim yok sayılır
    hizliForm.addEventListener('submit', function (o) {
        o.preventDefault();
        if (hizliGonderiyor) return;
        var baslik = hizliGirdi.value.trim();
        hizliHata.hidden = true;
        if (!baslik) { hizliHata.textContent = 'Başlık boş olamaz.'; hizliHata.hidden = false; hizliGirdi.focus(); return; }
        hizliGonderiyor = true;
        hizliDugme.disabled = true;
        hizliForm.setAttribute('aria-busy', 'true');
        notEkle(baslik, liste.bolumler[0].id).then(function (y) {
            hizliGonderiyor = false;
            hizliDugme.disabled = false;
            hizliForm.removeAttribute('aria-busy');
            if (!y.tamam) { hizliHata.textContent = (y.alanlar && y.alanlar.baslik) || y.hata; hizliHata.hidden = false; hizliGirdi.focus(); return; }
            hizliGirdi.value = '';
            bildir('“' + y.veri.baslik + '” eklendi.');
            ciz();
            hizliGirdi.focus();
        });
    });
    hizliGirdi.addEventListener('input', function () { hizliHata.hidden = true; });

    // ---------- Bölüm yönetimi ----------
    function adPenceresi(baslik, ilk, eylem, gonder, kapaninca) {
        var ad = el('input', { type: 'text', 'class': 'girdi', id: 'bolum-ad-girdi', maxlength: 24, autocomplete: 'off', 'aria-describedby': 'bolum-ad-hata' });
        ad.value = ilk;
        var hata = el('p', { 'class': 'alan__hata', id: 'bolum-ad-hata', role: 'alert', hidden: '' });
        var iptal = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var kaydet = el('button', { type: 'submit', 'class': 'dugme dugme--birincil' }, eylem);
        var form = el('form', { novalidate: '' }, el('div', { 'class': 'alan' }, el('label', { 'for': 'bolum-ad-girdi' }, 'Bölüm adı'), ad, hata),
            el('div', { 'class': 'pencere__eylemler' }, iptal, kaydet));
        var pencere = Ajanda.pencere(baslik, form);
        ad.select();
        iptal.addEventListener('click', function () { pencere.close(); });
        form.addEventListener('submit', function (o) {
            o.preventDefault();
            hata.hidden = true;
            ad.removeAttribute('aria-invalid');
            kaydet.disabled = true;
            gonder(ad.value).then(function (y) {
                kaydet.disabled = false;
                if (y.tamam) { pencere.close(); kapaninca(y.veri); return; }
                hata.textContent = (y.alanlar && y.alanlar.ad) || y.hata;
                hata.hidden = false;
                ad.setAttribute('aria-invalid', 'true');
                ad.focus();
            });
        });
    }

    function bolumEkle() {
        adPenceresi('Bölüm ekle', '', 'Ekle',
            function (ad) { return Ajanda.api('/api/listeler/' + liste.id + '/bolumler', { yontem: 'POST', govde: { ad: ad } }); },
            function (b) {
                liste.bolumler.push(b);
                bildir('“' + b.ad + '” bölümü eklendi.');
                ciz();
                O.odakGeri(govde, ['bolum-' + b.id + '-ac', 'bolum-' + b.id + '-arti']);
            });
    }

    function bolumAdla(bolum) {
        adPenceresi('Bölümü yeniden adlandır', bolum.ad, 'Kaydet',
            function (ad) { return Ajanda.api('/api/bolumler/' + bolum.id, { yontem: 'POST', govde: { ad: ad } }); },
            function (b) {
                bolum.ad = b.ad;
                notlar.forEach(function (n) { if (n.bolum_id === bolum.id) n.bolum_ad = b.ad; });
                bildir('Bölüm “' + b.ad + '” olarak adlandırıldı.');
                ciz();
                O.odakGeri(govde, ['bolum-' + bolum.id + '-daha']);
            });
    }

    function bolumSil(bolum) {
        var sayi = notlar.filter(function (n) { return n.bolum_id === bolum.id; }).length;
        var digerleri = liste.bolumler.filter(function (b) { return b.id !== bolum.id; });
        var sec = el('select', { 'class': 'girdi', id: 'bolum-hedef' });
        digerleri.forEach(function (b) { sec.appendChild(el('option', { value: b.id }, b.ad)); });
        var genel = el('p', { 'class': 'bildirim bildirim--hata', role: 'alert', hidden: '', tabindex: '-1' });
        var vazgec = el('button', { type: 'button', 'class': 'dugme dugme--ikincil' }, 'Vazgeç');
        var onay = el('button', { type: 'button', 'class': 'dugme dugme--tehlike-dolu' }, 'Evet, bölümü sil');
        var pencere = Ajanda.pencere('Bölümü sil', [
            genel,
            el('p', null, '“' + bolum.ad + '” bölümü silinecek.'),
            el('p', { 'class': 'soluk' }, sayi ? 'Görevler silinmez; seçtiğiniz bölüme taşınır.' : 'Bölümde görev yok.'),
            el('div', { 'class': 'alan' }, el('label', { 'for': 'bolum-hedef' }, 'Görevler şu bölüme taşınsın'), sec),
            el('div', { 'class': 'pencere__eylemler' }, vazgec, onay)
        ]);
        vazgec.focus();
        vazgec.addEventListener('click', function () { pencere.close(); });
        onay.addEventListener('click', function () {
            onay.disabled = true;
            Ajanda.api('/api/bolumler/' + bolum.id + '/sil', { yontem: 'POST', govde: { hedef_bolum_id: Number(sec.value) } }).then(function (y) {
                if (!y.tamam) { onay.disabled = false; genel.textContent = y.hata; genel.hidden = false; genel.focus(); return; }
                var hedefId = Number(sec.value);
                liste.bolumler.splice(liste.bolumler.indexOf(bolum), 1);
                ekleDurumu = ekleDurumu && ekleDurumu.bolumId === bolum.id ? null : ekleDurumu;
                var hedefAd = digerleri.filter(function (b) { return b.id === hedefId; })[0].ad;
                pencere.close();
                yenile().then(function () {
                    // Açık görev yeni sıraya göre tazelenir; listede yoksa panel kapanır
                    var acikId = panel.acikNot();
                    if (acikId !== null) {
                        var taze = notlar.filter(function (n) { return n.id === acikId; })[0];
                        if (taze) panel.guncelle(taze); else panel.kapat();
                    }
                    bildir('“' + bolum.ad + '” bölümü silindi.' + (y.veri.tasinan ? ' ' + y.veri.tasinan + ' görev “' + hedefAd + '” bölümüne taşındı.' : ''));
                    O.odakGeri(govde, ['bolum-' + hedefId + '-ac', 'bolum-' + hedefId + '-daha']);
                });
            });
        });
    }

    // ---------- Görünüm seçici ----------
    segmentler.forEach(function (d) {
        d.addEventListener('click', function () {
            var yeni = d.getAttribute('data-gorunum');
            if (yeni === gorunum) return;
            gorunum = yeni;
            liste.gorunum = yeni;
            history.replaceState(null, '', location.pathname + '?gorunum=' + yeni);
            Ajanda.api('/api/listeler/' + liste.id + '/gorunum', { yontem: 'POST', govde: { gorunum: yeni } }); // hatırlansın; sonuç beklenmez
            ciz();
            d.focus();
        });
    });

    // ---------- Açılış ----------
    var bekleyen = Ajanda.bekleyenBildirim();
    if (bekleyen) bildir(bekleyen);
    var acilacak = veri.ac_not ? notlar.filter(function (n) { return n.id === veri.ac_not; })[0] : null;
    if (acilacak) O.seriyiAc(notlar, acilacak, acikSeriler);
    ciz();
    if (acilacak) panel.ac(veri.ac_not, null);
})();
