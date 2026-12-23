<?php
// Şablon düzenleyici (yeni + var olan kendi şablonum). Beklenen: $sablon (null = yeni), $varsayilanTur, $taslakNotId, $turler, $listeler, $bugunMetni.
// Alanların doldurulması, soru satırları ve kaydetme public/assets/js/asistan-duzenleyici.js'tedir.
$yeni = $sablon === null;
?>
<nav aria-label="Konum" class="ekmek"><a href="/asistan">Şablonlar</a> <span aria-hidden="true">/</span> <span aria-current="page"><?= $yeni ? 'Yeni şablon' : 'Şablonu düzenle' ?></span></nav>
<h1 class="sayfa-baslik" id="sb-baslik" tabindex="-1"><?= $yeni ? 'Yeni şablon' : 'Şablonu düzenle' ?></h1>

<form class="sb" id="sb-form" novalidate>
    <p id="sb-taslak-bilgi" class="bildirim bildirim--bilgi" role="status" hidden></p>
    <p id="sb-genel-hata" class="bildirim bildirim--hata" role="alert" hidden></p>

    <div class="alan">
        <label for="sb-ad">Şablon adı</label>
        <input class="girdi" id="sb-ad" type="text" maxlength="60" autocomplete="off" aria-describedby="sb-ad-hata">
        <p class="alan__hata" id="sb-ad-hata" hidden></p>
    </div>

    <fieldset class="alan sb__tur">
        <legend>Şablon türü</legend>
        <label class="onay-satir"><input type="radio" name="sb-tur" value="not"><span>Görev şablonu: sorulara cevap verince bir görev oluşur</span></label>
        <label class="onay-satir"><input type="radio" name="sb-tur" value="periyodik"><span>Takip sorusu: belirli saatte Gelen Kutusu’na düşer</span></label>
        <p class="alan__yardim" id="sb-tur-yardim" hidden>Şablonun türü oluşturulduktan sonra değiştirilemez.</p>
    </fieldset>

    <div class="alan">
        <label for="sb-kalip">Başlık kalıbı</label>
        <p class="alan__yardim" id="sb-kalip-yardim">Süslü parantez içine bir sorunun eklenti türünün adını yaz: <code>{Okunan sayfa} sayfa okundu</code>. <code>{tarih}</code> görevin oluşturulduğu günü verir (<?= e($bugunMetni) ?>). Boş bırakırsan görevin başlığını oluştururken sen yazarsın<span id="sb-kalip-periyodik-not" hidden>; takip sorusunda boş kalırsa “şablon adı · {tarih}” kullanılır</span>.</p>
        <input class="girdi" id="sb-kalip" type="text" maxlength="120" autocomplete="off" spellcheck="false" aria-describedby="sb-kalip-yardim sb-kalip-hata sb-onizleme">
        <p class="alan__hata" id="sb-kalip-hata" hidden></p>
        <div class="sb__yer-tutucular" id="sb-yer-tutucular" role="group" aria-label="Yer tutucu ekle"></div>
        <p class="sb__onizleme" id="sb-onizleme" aria-live="polite"></p>
    </div>

    <div class="sb__satir">
        <div class="alan">
            <label for="sb-liste">Hedef liste</label>
            <select class="girdi" id="sb-liste"></select>
        </div>
        <div class="alan">
            <label for="sb-bolum">Hedef bölüm</label>
            <select class="girdi" id="sb-bolum"></select>
        </div>
    </div>

    <fieldset class="sb__periyodik" id="sb-periyodik" hidden>
        <legend>Ne zaman sorulsun?</legend>
        <div class="sb__satir">
            <div class="alan">
                <label for="sb-siklik">Sıklık</label>
                <select class="girdi" id="sb-siklik">
                    <option value="gunluk">Günlük</option>
                    <option value="haftalik">Haftalık</option>
                </select>
                <p class="alan__hata" id="sb-siklik-hata" hidden></p>
            </div>
            <div class="alan" id="sb-gun-alan" hidden>
                <label for="sb-gun">Gün</label>
                <select class="girdi" id="sb-gun">
                    <?php foreach ([1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe', 5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar'] as $no => $ad): ?>
                        <option value="<?= $no ?>"><?= e($ad) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="alan__hata" id="sb-gun-hata" hidden></p>
            </div>
            <div class="alan">
                <label for="sb-saat">Saat</label>
                <input class="girdi" id="sb-saat" type="time" aria-describedby="sb-saat-yardim sb-saat-hata">
                <p class="alan__yardim" id="sb-saat-yardim">Ayarlar’daki saat diliminde.</p>
                <p class="alan__hata" id="sb-saat-hata" hidden></p>
            </div>
        </div>
        <label class="onay-satir"><input type="checkbox" id="sb-aktif"><span>Etkin: zamanı gelince Gelen Kutusu’na düşsün</span></label>
    </fieldset>

    <section aria-labelledby="sb-sorular-baslik" class="sb__sorular-bolum">
        <h2 id="sb-sorular-baslik" class="as__alt-baslik">Sorular</h2>
        <p class="alan__yardim" id="sb-sorular-yardim">Sorular sırayla sorulur. Her cevap, seçtiğin eklenti türünde göreve eklenti olur. En az 1, en çok 15 soru.</p>
        <p class="alan__hata" id="sb-sorular-hata" hidden></p>
        <ol class="sb__sorular" id="sb-sorular"></ol>
        <button type="button" class="dugme dugme--ikincil" id="sb-soru-ekle"><?= ikon('arti', 18) ?><span>Soru ekle</span></button>
    </section>

    <div class="sb__eylemler">
        <a class="dugme dugme--ikincil" href="/asistan">Vazgeç</a>
        <button type="submit" class="dugme dugme--birincil" id="sb-kaydet">Kaydet</button>
    </div>
</form>
<noscript><p class="bildirim bildirim--hata">Bu sayfa JavaScript gerektirir.</p></noscript>
<script type="application/json" id="sayfa-verisi"><?= jsonGom([
    'sablon' => $sablon, 'varsayilan_tur' => $varsayilanTur, 'taslak_not_id' => $taslakNotId,
    'turler' => $turler, 'listeler' => $listeler, 'bugun_metni' => $bugunMetni,
]) ?></script>
