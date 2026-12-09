<?php
// Ajandada bir not: ortada saat sütunu, yanında not kartı. Saat aralığı varsa kartın üstünde yazar.
// Başlık, notun dosya sayfasına götürür ve ayrıntı panelini o notla açar (dosya.php?id=…&not=…).
//
// Beklenen değişken: $not (takvimGunlukNotlar çıktısındaki bir gün öğesi)
/** @var array $not */

$bitti = $not['tamamlandi'];
// Saat sütunu: ilk günün başlangıç saati; saati olmayan/devam eden günler "Gün boyu"; son gün "→ bitiş"
$saatSutunu = $not['saat_satiri'] !== '' ? $not['saat_satiri'] : ($not['zaman_etiketi'] !== '' ? $not['zaman_etiketi'] : 'Gün boyu');
// Aralık (10:00–12:00) kartın üstünde ayrıca yazılır
$aralik = str_contains($not['zaman_etiketi'], '–') ? $not['zaman_etiketi'] : '';
$baglanti = '/dosya.php?id=' . rawurlencode($not['dosya']) . '&not=' . (int) $not['id'];
?>
<li class="aj-not<?= $bitti ? ' aj-not--bitti' : '' ?>" data-renk="<?= e($not['dosya_renk']) ?>">
    <span class="aj-not__saat"><?= e($saatSutunu) ?></span>
    <div class="aj-not__kart">
        <?php if ($aralik): ?><p class="aj-not__aralik"><span class="gorsel-gizli">Saat: </span><?= e($aralik) ?></p><?php endif; ?>
        <p class="aj-not__baslik">
            <a href="<?= e($baglanti) ?>"><?= e($not['baslik']) ?><?= $bitti ? '<span class="gorsel-gizli"> (tamamlandı)</span>' : '' ?></a>
        </p>
        <?php if ($not['gun_etiketi']): ?>
        <p class="aj-not__devam"><?= e($not['gun_etiketi']) ?> · <?= e($not['aralik']) ?></p>
        <?php endif; ?>
        <div class="aj-not__meta">
            <?php if ($not['dosya_ad'] !== ''): ?><span class="aj-not__dosya"><span class="gorsel-gizli">Dosya: </span><?= e($not['dosya_ad']) ?></span><?php endif; ?>
            <?php foreach ($not['etiket_ayrinti'] as $etiket): ?>
            <span class="ls__etiket" data-renk="<?= e($etiket['renk']) ?>"><span class="ls__nokta" aria-hidden="true"></span><?= e($etiket['ad']) ?></span>
            <?php endforeach; ?>
            <?php if ($not['hatirlatici'] !== ''): ?>
            <span class="aj-not__zil" title="Hatırlatıcı: <?= e($not['hatirlatici']) ?>"><?= ikon('zil', 14) ?><span class="gorsel-gizli">Hatırlatıcı: <?= e($not['hatirlatici']) ?></span></span>
            <?php endif; ?>
            <?php foreach ($not['ozellikler'] as $ozellik): ?>
                <?= ozellikCipi($ozellik) ?>
            <?php endforeach; ?>
        </div>
    </div>
</li>
