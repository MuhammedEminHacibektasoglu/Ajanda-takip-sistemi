<?php
// Tek form alanı: etiket + girdi + (varsa) yardım ve hata metni.
// Beklenen: $ad, $etiket. İsteğe bağlı: $tip, $deger, $hata, $yardim, $otomatik, $zorunlu, $uzunluk
// Hata ve yardım metni aria-describedby ile girdiye bağlanır. Şifre alanları değeri geri basmaz.
$tip ??= 'text';
$deger ??= '';
$hata ??= null;
$yardim ??= null;
$otomatik ??= null;
$zorunlu ??= false;
$uzunluk ??= null;
$alanId = 'alan-' . $ad;
$tanimlar = [];
if ($yardim) {
    $tanimlar[] = $alanId . '-yardim';
}
if ($hata) {
    $tanimlar[] = $alanId . '-hata';
}
$sifreMi = $tip === 'password';
?>
<div class="alan">
    <label for="<?= e($alanId) ?>"><?= e($etiket) ?></label>
    <?php if ($yardim): ?><p class="alan__yardim" id="<?= e($alanId) ?>-yardim"><?= e($yardim) ?></p><?php endif; ?>
    <div class="<?= $sifreMi ? 'alan__sifre' : 'alan__sarma' ?>">
        <input class="girdi" id="<?= e($alanId) ?>" name="<?= e($ad) ?>" type="<?= e($tip) ?>"
            <?php if (!$sifreMi): ?>value="<?= e($deger) ?>"<?php endif; ?>
            <?= $otomatik ? 'autocomplete="' . e($otomatik) . '"' : '' ?>
            <?= $uzunluk ? 'maxlength="' . (int) $uzunluk . '"' : '' ?>
            <?= $zorunlu ? 'required' : '' ?>
            <?= $tip === 'email' ? 'spellcheck="false" autocapitalize="none"' : '' ?>
            <?= $hata ? 'aria-invalid="true"' : '' ?>
            <?= $tanimlar ? 'aria-describedby="' . e(implode(' ', $tanimlar)) . '"' : '' ?>>
        <?php if ($sifreMi): ?>
            <button type="button" class="dugme dugme--ikincil sifre-goster" data-sifre-goster
                aria-controls="<?= e($alanId) ?>" aria-label="<?= e($etiket) ?> göster" aria-pressed="false" hidden>Göster</button>
        <?php endif; ?>
    </div>
    <?php if ($hata): ?><p class="alan__hata" id="<?= e($alanId) ?>-hata"><?= e($hata) ?></p><?php endif; ?>
</div>
