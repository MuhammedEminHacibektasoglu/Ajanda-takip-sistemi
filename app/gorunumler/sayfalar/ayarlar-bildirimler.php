<?php
// Beklenen: $ayar, $hatalar, $formHatasi, $bolgeler, $dogrulandi. Tarayıcı izni düğmesi public/assets/js/ayarlar-bildirimler.js'tedir.
$hata = fn(string $ad) => $hatalar[$ad] ?? null;
$tanim = fn(string $ad, string $yardimId = '') => trim(($hata($ad) ? 'hata-' . $ad : '') . ' ' . $yardimId);
?>
<nav aria-label="Konum" class="ekmek"><a href="/ayarlar">Ayarlar</a> <span aria-hidden="true">/</span> <span aria-current="page">Bildirimler</span></nav>
<h1 class="sayfa-baslik">Bildirim ayarları</h1>
<?= Gorunum::parca('flash') ?>
<?= Gorunum::parca('form-hatasi', ['formHatasi' => $formHatasi]) ?>

<form class="ayar-form" method="post" action="/ayarlar/bildirimler" novalidate>
    <?= Csrf::alan() ?>

    <section class="ayar-bolum" aria-labelledby="ab-eposta">
        <h2 id="ab-eposta">E-posta özeti</h2>
        <p class="soluk">Bugünün notları, gecikenler ve yaklaşanlar tek e-postada gelir. Boş özet gönderilmez.</p>
        <?php if (!$dogrulandi): ?>
            <p class="bildirim bildirim--bilgi" role="status">E-posta adresin henüz doğrulanmadı; doğrulanana kadar özet e-postası gönderilmez. Gelen kutundaki doğrulama bağlantısını aç.</p>
        <?php endif; ?>
        <div class="alan">
            <label class="onay-satir"><input type="checkbox" name="eposta_acik" value="1" <?= !empty($ayar['eposta_acik']) ? 'checked' : '' ?>><span>E-posta özeti gönder</span></label>
        </div>
        <fieldset class="alan" aria-describedby="<?= e($tanim('siklik')) ?>">
            <legend>Sıklık</legend>
            <div class="secenek-satir">
                <?php foreach (BildirimAyari::SIKLIKLAR as $kod => $ad): ?>
                    <label class="onay-satir"><input type="radio" name="siklik" value="<?= e($kod) ?>" <?= ($ayar['siklik'] ?? '') === $kod ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
                <?php endforeach; ?>
            </div>
            <p class="alan__yardim">Haftalık özet yalnızca pazartesi günleri gelir.</p>
            <?php if ($hata('siklik')): ?><p class="alan__hata" id="hata-siklik"><?= e($hata('siklik')) ?></p><?php endif; ?>
        </fieldset>
        <div class="alan">
            <label for="ab-saat">Gönderim saati</label>
            <input class="girdi ayar-form__kisa" type="time" id="ab-saat" name="gonderim_saati" step="900" required value="<?= e($ayar['gonderim_saati'] ?? '08:00') ?>"
                   aria-describedby="<?= e($tanim('gonderim_saati', 'ab-saat-yardim')) ?>" <?= $hata('gonderim_saati') ? 'aria-invalid="true"' : '' ?>>
            <p class="alan__yardim" id="ab-saat-yardim">Aşağıda seçtiğin saat dilimine göre. Özetler en geç 15 dakika gecikmeyle gelir.</p>
            <?php if ($hata('gonderim_saati')): ?><p class="alan__hata" id="hata-gonderim_saati"><?= e($hata('gonderim_saati')) ?></p><?php endif; ?>
        </div>
    </section>

    <section class="ayar-bolum" aria-labelledby="ab-yaklasan">
        <h2 id="ab-yaklasan">Yaklaşan notlar</h2>
        <div class="alan">
            <label for="ab-gun">Kaç gün ilerisi gösterilsin?</label>
            <input class="girdi ayar-form__kisa" type="number" id="ab-gun" name="gun_sayisi" min="1" max="30" step="1" required value="<?= e($ayar['gun_sayisi'] ?? 7) ?>"
                   aria-describedby="<?= e($tanim('gun_sayisi', 'ab-gun-yardim')) ?>" <?= $hata('gun_sayisi') ? 'aria-invalid="true"' : '' ?>>
            <p class="alan__yardim" id="ab-gun-yardim">Gelen Kutusu ve e-posta özeti bugünden başlayarak bu kadar gün sonrasına kadar (1–30) not gösterir.</p>
            <?php if ($hata('gun_sayisi')): ?><p class="alan__hata" id="hata-gun_sayisi"><?= e($hata('gun_sayisi')) ?></p><?php endif; ?>
        </div>
    </section>

    <section class="ayar-bolum" aria-labelledby="ab-tarayici">
        <h2 id="ab-tarayici">Tarayıcı bildirimleri</h2>
        <p class="soluk">Site açıkken yeni bildirimler tarayıcının bildirim penceresinde de görünür. İzin yalnızca buradan istenir.</p>
        <div class="alan">
            <label class="onay-satir"><input type="checkbox" name="tarayici_bildirimi" value="1" id="ab-tarayici-kutu" <?= !empty($ayar['tarayici_bildirimi']) ? 'checked' : '' ?>><span>Tarayıcı bildirimlerini göster</span></label>
        </div>
        <div id="ab-izin" class="ayar-izin" data-izin>
            <p id="ab-izin-durum" role="status" aria-live="polite" class="alan__yardim"></p>
            <button type="button" class="dugme dugme--ikincil" id="ab-izin-iste" hidden>Tarayıcıdan izin iste</button>
        </div>
    </section>

    <section class="ayar-bolum" aria-labelledby="ab-saatdilimi">
        <h2 id="ab-saatdilimi">Saat dilimi</h2>
        <div class="alan">
            <label for="ab-tz">Saat diliminiz</label>
            <select class="girdi" id="ab-tz" name="saat_dilimi" aria-describedby="<?= e($tanim('saat_dilimi', 'ab-tz-yardim')) ?>" <?= $hata('saat_dilimi') ? 'aria-invalid="true"' : '' ?>>
                <?php foreach ($bolgeler as $bolge => $dilimler): ?>
                    <optgroup label="<?= e($bolge) ?>">
                        <?php foreach ($dilimler as $tz): ?>
                            <option value="<?= e($tz) ?>" <?= ($ayar['saat_dilimi'] ?? '') === $tz ? 'selected' : '' ?>><?= e($tz) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <p class="alan__yardim" id="ab-tz-yardim">Saatli tarihler, "bugün" ve hatırlatıcı zamanları bu saat dilimine göre hesaplanır. Değişince hatırlatıcılar yeniden hesaplanır.</p>
            <?php if ($hata('saat_dilimi')): ?><p class="alan__hata" id="hata-saat_dilimi"><?= e($hata('saat_dilimi')) ?></p><?php endif; ?>
        </div>
    </section>

    <button type="submit" class="dugme dugme--birincil">Kaydet</button>
</form>
