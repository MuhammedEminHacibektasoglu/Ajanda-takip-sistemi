<?php
// Takvimin ortak üst kısmı: görünüm seçici (Gün/Hafta/Ay/Yıl), önceki/bugün/sonraki ve başlık.
// Seçici ve gezinme düz bağlantıdır (JS gerektirmez); seçici referans günü korur.
//
// Beklenen değişkenler: $gorunum, $referans, $onceki, $sonraki, $baslik
/** @var string $gorunum */
/** @var string $referans */
/** @var string $onceki */
/** @var string $sonraki */
/** @var string $baslik */

$birim = TAKVIM_BIRIMLERI[$gorunum];
?>
<header class="takvim__ust">
    <nav class="gorunum-secici" aria-label="Takvim görünümü">
        <?php foreach (TAKVIM_GORUNUMLERI as $kimlik => $ad): ?>
        <a class="gorunum-secici__oge" href="<?= e(takvimUrl($kimlik, $referans)) ?>"
           <?= $kimlik === $gorunum ? 'aria-current="page"' : '' ?>><?= e($ad) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="takvim__gezinti">
        <a class="dugme dugme--ikon dugme--hayalet" href="<?= e(takvimUrl($gorunum, $onceki)) ?>" aria-label="Önceki <?= e($birim) ?>"><?= ikon('sol') ?></a>
        <a class="dugme dugme--ikincil" href="<?= e(takvimUrl($gorunum)) ?>">Bugün</a>
        <a class="dugme dugme--ikon dugme--hayalet" href="<?= e(takvimUrl($gorunum, $sonraki)) ?>" aria-label="Sonraki <?= e($birim) ?>"><?= ikon('sag') ?></a>
    </div>

    <h2 class="takvim__baslik" id="takvim-baslik"><?= e($baslik) ?></h2>
</header>
