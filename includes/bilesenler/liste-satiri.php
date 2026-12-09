<?php
// Bir not satırı (Liste'de satır, Kanban'da kart; aynı DOM). Satıra tıklayınca sağdaki ayrıntı paneli açılır (assets/js/dosya.js).
// JS her satırın "meta" bölümünü (zaman, hatırlatıcı, etiketler, özellikler) yeniden çizer; buradaki içerik
// JS çalışmazsa görünen yedektir.
//
// Beklenen değişkenler: $not, $sira (dosyadaki sıra), $etiketHaritasi (id → etiket)
/** @var array $not */
/** @var int $sira */
/** @var array $etiketHaritasi */

$bitti = $not['tamamlandi'];
?>
<li class="ls<?= $bitti ? ' ls--bitti' : '' ?>" data-id="<?= (int) $not['id'] ?>" data-sira="<?= (int) $sira ?>">
    <label class="ls__onay">
        <input type="checkbox" data-tamamla<?= $bitti ? ' checked' : '' ?>>
        <span class="gorsel-gizli">Tamamlandı: <?= e($not['baslik']) ?></span>
    </label>
    <button type="button" class="ls__ac" data-ayrinti aria-controls="ayrinti" aria-expanded="false">
        <span class="ls__baslik" data-baslik><?= e($not['baslik']) ?></span>
        <span class="ls__meta" data-meta>
            <span class="ls__zaman"><?= ikon('saat', 14) ?><?= e(notZamanMetni($not)) ?></span>
            <?php foreach ($not['etiketler'] as $etiketId): if (!isset($etiketHaritasi[$etiketId])) continue; $etiket = $etiketHaritasi[$etiketId]; ?>
            <span class="ls__etiket" data-renk="<?= e($etiket['renk']) ?>"><span class="ls__nokta" aria-hidden="true"></span><?= e($etiket['ad']) ?></span>
            <?php endforeach; ?>
        </span>
    </button>
    <!-- Kanban'da sürüklemenin düğmeyle karşılığı: önceki/sonraki bölüme taşı (Liste'de gizli) -->
    <span class="ls__tasi">
        <button type="button" class="dugme dugme--ikon dugme--hayalet" data-tasi="-1"
                aria-label="Önceki bölüme taşı: <?= e($not['baslik']) ?>"><?= ikon('sol', 18) ?></button>
        <button type="button" class="dugme dugme--ikon dugme--hayalet" data-tasi="1"
                aria-label="Sonraki bölüme taşı: <?= e($not['baslik']) ?>"><?= ikon('sag', 18) ?></button>
    </span>
</li>
