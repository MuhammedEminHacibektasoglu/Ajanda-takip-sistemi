<?php
// Seçili güne hızlı not ekleme kutusu: "Ne yapmak istiyorsunuz?" + dosya seçici (varsayılan Notlar).
// Not seçili günün tarihiyle (saatsiz) kaydedilir. Ay, Hafta, Yıl'da yan/alt panelin üstünde (takvim-panel.php),
// Gün görünümünde tablonun üstünde durur. İşi assets/js/takvim.js yapar; veritabanı yok, yenilenince sıfırlanır.
//
// Beklenen değişken: $dosyalar (includes/veri/dosyalar.php)
/** @var array $dosyalar */
?>
<form class="gun-ekle" id="gun-ekle" novalidate>
    <label class="gun-ekle__etiket" for="gun-ekle-girdi">Ne yapmak istiyorsunuz?</label>
    <input type="text" id="gun-ekle-girdi" class="girdi" maxlength="80" autocomplete="off"
           placeholder="Not yaz, Enter ile ekle" aria-describedby="gun-ekle-hata">
    <div class="gun-ekle__alt">
        <label class="gorsel-gizli" for="gun-ekle-dosya">Dosya</label>
        <select id="gun-ekle-dosya" class="girdi">
            <?php foreach ($dosyalar as $dosyaSecenegi): ?>
            <option value="<?= e($dosyaSecenegi['id']) ?>"<?= $dosyaSecenegi['id'] === 'notlar' ? ' selected' : '' ?>><?= e($dosyaSecenegi['ad']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="dugme dugme--birincil"><?= ikon('arti', 18) ?> Ekle</button>
    </div>
    <p class="not-hata" id="gun-ekle-hata" role="alert" hidden></p>
</form>
<!-- Rehberli soru önerisi: not kaydedildikten sonra buraya çıkar, atlanabilir -->
<div class="oneri-alani" id="gun-ekle-oneri" aria-live="polite"></div>
