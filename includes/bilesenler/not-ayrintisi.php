<?php
// Nota tıklayınca sağda açılan ayrıntı paneli (mobilde tam ekran). Değişiklikler anında uygulanır;
// Kaydet düğmesi yoktur. İçeriği assets/js/dosya.js doldurur. Veritabanı yok: yenilenince sıfırlanır.
//
// Beklenen değişkenler: $dosyalar (tüm dosyalar), $etiketler
/** @var array $dosyalar */
/** @var array $etiketler */

$hatirlaticilar = ['Tam zamanında', '15 dk önce', '1 sa önce', '1 gün önce'];
?>
<aside class="ayrinti" id="ayrinti" aria-labelledby="ayrinti-baslik" hidden>
    <header class="ayrinti__ust">
        <h2 class="ayrinti__baslik" id="ayrinti-baslik" tabindex="-1">Not ayrıntısı</h2>
        <button type="button" class="dugme dugme--ikon dugme--hayalet" id="ayrinti-kapat" aria-label="Ayrıntıyı kapat">
            <?= ikon('kapat', 22) ?>
        </button>
    </header>

    <div class="ayrinti__govde">
        <div class="alan">
            <label for="ay-baslik">Başlık</label>
            <input type="text" id="ay-baslik" class="girdi" maxlength="80" autocomplete="off" aria-describedby="ay-baslik-hata">
            <p class="not-hata" id="ay-baslik-hata" hidden></p>
        </div>

        <label class="secim ayrinti__tamam">
            <input type="checkbox" id="ay-tamam"> Tamamlandı
        </label>

        <div class="alan-satiri">
            <div class="alan">
                <label for="ay-dosya">Dosya</label>
                <select id="ay-dosya" class="girdi">
                    <?php /* Döngü değişkeni $dosya olmamalı: sayfanın $dosya değişkenini ezerdi */ ?>
                    <?php foreach ($dosyalar as $dosyaSecenegi): ?>
                    <option value="<?= e($dosyaSecenegi['id']) ?>"><?= e($dosyaSecenegi['ad']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="alan">
                <label for="ay-bolum">Bölüm</label>
                <select id="ay-bolum" class="girdi"></select>
            </div>
        </div>

        <fieldset class="ayrinti__grup">
            <legend>Zaman</legend>
            <div class="alan-satiri">
                <div class="alan">
                    <label for="ay-tarih">Başlangıç tarihi</label>
                    <input type="date" id="ay-tarih" class="girdi">
                </div>
                <div class="alan">
                    <label for="ay-saat">Saat</label>
                    <input type="time" id="ay-saat" class="girdi">
                </div>
            </div>
            <div class="alan-satiri">
                <div class="alan">
                    <label for="ay-bitis-tarih">Bitiş tarihi</label>
                    <input type="date" id="ay-bitis-tarih" class="girdi">
                </div>
                <div class="alan">
                    <label for="ay-bitis-saat">Bitiş saati</label>
                    <input type="time" id="ay-bitis-saat" class="girdi">
                </div>
            </div>
            <p class="not-hata" id="ay-zaman-hata" role="alert" hidden></p>
            <button type="button" class="dugme dugme--hayalet ayrinti__temizle" id="ay-zaman-temizle">Zamanı temizle</button>
        </fieldset>

        <div class="alan">
            <label for="ay-hatirlatici">Hatırlatıcı</label>
            <select id="ay-hatirlatici" class="girdi" aria-describedby="ay-hatirlatici-ipucu">
                <option value="">Yok</option>
                <?php foreach ($hatirlaticilar as $secenek): ?>
                <option value="<?= e($secenek) ?>"><?= e($secenek) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="ipucu" id="ay-hatirlatici-ipucu" hidden>Hatırlatıcı için önce bir başlangıç tarihi seç.</p>
        </div>

        <fieldset class="ayrinti__grup">
            <legend>Etiketler</legend>
            <div class="ayrinti__etiketler" id="ay-etiketler">
                <?php foreach ($etiketler as $etiket): ?>
                <label class="secim ayrinti__etiket" data-renk="<?= e($etiket['renk']) ?>">
                    <input type="checkbox" value="<?= e($etiket['id']) ?>">
                    <span class="ls__nokta" aria-hidden="true"></span><?= e($etiket['ad']) ?>
                </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <section class="ayrinti__grup" aria-labelledby="ay-ozellikler-baslik">
            <h3 class="ayrinti__alt-baslik" id="ay-ozellikler-baslik">Özellikler</h3>
            <div class="ayrinti__ozellikler" id="ay-ozellikler"></div>
        </section>
    </div>

    <footer class="ayrinti__alt">
        <button type="button" class="dugme dugme--hayalet dugme--tehlike" id="ay-sil"><?= ikon('cop', 18) ?> Sil</button>
    </footer>
</aside>
