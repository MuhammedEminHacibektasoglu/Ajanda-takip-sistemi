<?php
// Ajandada bir gün: solda gün (sayı + kısa gün adı), yanında o günün notları (saat sütunu + not kartı).
// "Gün boyu" notlar (saatsiz, çok günlük notun devam eden günleri) günün başındadır; sıralama takvimGunlukNotlar()'dandır.
//
// Beklenen değişkenler: $tarih (Y-m-d), $oGun (o günün öğeleri), $bugun
/** @var string $tarih */
/** @var array $oGun */
/** @var string $bugun */

$z       = strtotime($tarih);
$haftaGunu = (int) date('N', $z);
$gorece  = $tarih === $bugun ? 'Bugün' : ($tarih === date('Y-m-d', strtotime('+1 day', strtotime($bugun))) ? 'Yarın' : '');
$gecmis  = $tarih < $bugun;
?>
<section class="aj-gun<?= $tarih === $bugun ? ' aj-gun--bugun' : '' ?><?= $gecmis ? ' aj-gun--gecmis' : '' ?>"
         aria-labelledby="aj-<?= e($tarih) ?>"<?= $gecmis ? ' data-gecmis hidden' : '' ?>>
    <h3 class="aj-gun__baslik" id="aj-<?= e($tarih) ?>">
        <span class="aj-gun__no" aria-hidden="true"><?= (int) date('j', $z) ?></span>
        <span class="aj-gun__ad" aria-hidden="true"><?= e(GUNLER_KISA[$haftaGunu - 1]) ?></span>
        <?php if ($gorece): ?><span class="aj-gun__gorece" aria-hidden="true"><?= e($gorece) ?></span><?php endif; ?>
        <span class="gorsel-gizli"><?= e(tarihYaz($tarih)) ?><?= $gorece ? ', ' . e(mb_strtolower($gorece)) : '' ?></span>
    </h3>

    <?php if (!$oGun): ?>
    <p class="aj-gun__bos"><?= $tarih === $bugun ? 'Bugün için not yok.' : 'Not yok.' ?></p>
    <?php else: ?>
    <ul class="aj-liste">
        <?php foreach ($oGun as $not): ?>
            <?php require __DIR__ . '/ajanda-notu.php'; ?>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</section>
