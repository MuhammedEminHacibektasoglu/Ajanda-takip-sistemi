/* Ayarlar > Eklenti türleri: hazır türler (salt okunur) ve kullanıcının türleri (oluştur, düzenle, sil). */
(function () {
    'use strict';

    var Ajanda = window.Ajanda;
    var el = Ajanda.el;
    var E = Ajanda.eklentiler;
    var benimListe = document.getElementById('benim-turler');
    if (!benimListe) return;
    var hazirListe = document.getElementById('hazir-turler');
    var yeniDugme = document.getElementById('tur-yeni');
    var bildirim = document.getElementById('tur-bildirim');
    var turler = JSON.parse(document.getElementById('sayfa-verisi').textContent).turler;
    var onayId = null; // silme onayı bekleyen türün id'si

    function bildir(mesaj) { bildirim.textContent = mesaj; }

    function ozet(t) {
        if (t.tip === 'secim') return 'Seçenekler: ' + ((t.ayarlar && t.ayarlar.secenekler) || []).join(', ');
        if (t.tip === 'tarih') {
            return 'Saat: ' + (t.ayarlar.saat === false ? 'yok' : 'var') + ' · Bitiş: ' + (t.ayarlar.bitis === false ? 'yok' : 'var');
        }
        return '';
    }
    function kullanimMetni(t) { return t.kullanim === 0 ? 'Hiçbir görevde kullanılmıyor' : t.kullanim + ' görevde kullanılıyor'; }

    function satirKur(t) {
        var ust = el('div', { 'class': 'tur-satir__bilgi' },
            el('strong', null, t.ad),
            el('span', { 'class': 'tur-satir__tip' }, E.TIP_ADLARI[t.tip]),
            t.hazir ? el('span', { 'class': 'rozet' }, 'Hazır') : null);
        var altYazi = [ozet(t), kullanimMetni(t)].filter(Boolean).join(' · ');
        var bilgi = el('div', null, ust, el('p', { 'class': 'soluk tur-satir__alt' }, altYazi));
        var satir = el('li', { 'class': 'tur-satir', 'data-tur-id': t.id }, bilgi);
        if (t.hazir) return satir;

        var duzenle = el('button', { type: 'button', 'class': 'dugme dugme--ikincil', 'aria-label': t.ad + ' türünü düzenle' }, 'Düzenle');
        duzenle.addEventListener('click', function () {
            E.turDialogu({
                tur: t,
                onKaydet: function (yeni) {
                    turler[turler.indexOf(t)] = yeni;
                    ciz();
                    bildir('"' + yeni.ad + '" türü kaydedildi.');
                    benimListe.querySelector('[data-tur-id="' + yeni.id + '"] button').focus();
                }
            });
        });

        var sil = el('button', { type: 'button', 'class': 'dugme dugme--tehlike', 'aria-label': t.ad + ' türünü sil' }, 'Sil');
        var eylemler = el('div', { 'class': 'tur-satir__eylemler' }, duzenle, sil);
        if (t.sablonda) {
            // Asistan şablonunda kullanılan tür silinemez; neden görünür biçimde yazılır
            var neden = el('p', { 'class': 'soluk tur-satir__alt', id: 'tur-neden-' + t.id }, 'Bir asistan şablonunda kullanıldığı için silinemez.');
            sil.disabled = true;
            sil.setAttribute('aria-describedby', 'tur-neden-' + t.id);
            bilgi.appendChild(neden);
        }
        sil.addEventListener('click', function () { onayId = t.id; ciz(); odakla(t.id, '.js-vazgec'); });
        satir.appendChild(eylemler);

        if (onayId === t.id) {
            var soru = el('p', { 'class': 'tur-onay__metin', role: 'alert' },
                t.kullanim === 0
                    ? '"' + t.ad + '" türü silinsin mi? Bu tür hiçbir görevde kullanılmıyor.'
                    : '"' + t.ad + '" türü ' + t.kullanim + ' görevde kullanılıyor. Silersen bu görevlerdeki ' + t.kullanim + ' eklenti de silinir. Bu işlem geri alınamaz.');
            var vazgec = el('button', { type: 'button', 'class': 'dugme dugme--ikincil js-vazgec' }, 'Vazgeç');
            var evet = el('button', { type: 'button', 'class': 'dugme dugme--tehlike-dolu' }, 'Evet, sil');
            vazgec.addEventListener('click', function () { onayId = null; ciz(); odakla(t.id, 'button'); });
            evet.addEventListener('click', function () {
                evet.disabled = true;
                Ajanda.api('/api/eklenti-turleri/' + t.id + '/sil', { yontem: 'POST', govde: {} }).then(function (y) {
                    onayId = null;
                    if (!y.tamam) { evet.disabled = false; ciz(); bildir('Silinemedi: ' + y.hata); return; }
                    var i = turler.indexOf(t);
                    turler.splice(i, 1);
                    ciz();
                    bildir('"' + t.ad + '" türü silindi' + (y.veri.silinen_eklenti ? ' (' + y.veri.silinen_eklenti + ' eklenti kaldırıldı).' : '.'));
                    var sonraki = benimListe.querySelector('li button') || yeniDugme;
                    sonraki.focus();
                });
            });
            eylemler.hidden = true;
            satir.appendChild(el('div', { 'class': 'tur-onay' }, soru, el('div', { 'class': 'tur-satir__eylemler' }, vazgec, evet)));
        }
        return satir;
    }

    function odakla(id, secici) {
        var s = benimListe.querySelector('[data-tur-id="' + id + '"] ' + secici);
        if (s) s.focus();
    }

    function ciz() {
        benimListe.replaceChildren();
        hazirListe.replaceChildren();
        var benim = turler.filter(function (t) { return !t.hazir; });
        benim.forEach(function (t) { benimListe.appendChild(satirKur(t)); });
        if (!benim.length) {
            benimListe.appendChild(el('li', { 'class': 'soluk tur-bos' }, 'Henüz kendi türün yok. "Yeni tür" ile oluşturabilirsin.'));
        }
        turler.filter(function (t) { return t.hazir; }).forEach(function (t) { hazirListe.appendChild(satirKur(t)); });
    }

    yeniDugme.addEventListener('click', function () {
        E.turDialogu({
            onKaydet: function (tur) {
                turler.push(tur);
                ciz();
                bildir('"' + tur.ad + '" türü oluşturuldu.');
                benimListe.querySelector('[data-tur-id="' + tur.id + '"] button').focus();
            }
        });
    });

    ciz();
})();
