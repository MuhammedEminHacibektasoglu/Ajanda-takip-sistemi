<?php
// Bekleyen periyodik soru kartları (Aşama 7). Beklenen: $bekleyenler (AsistanBekleyen::liste). Boşsa kap gizli kalır.
// "Cevapla" asistan akışını açar (/asistan/kullan/{şablon}?bekleyen={kayıt}); "Bugün atla" public/assets/js/gelen-kutusu-sorular.js ile API'ye gider.
// Kap id'si #gk-sorular, Ajanda.gelenKutusu.sorularKap olarak da verilir.
$bekleyenler ??= [];
?>
<section class="gk__sorular" id="gk-sorular" aria-label="Bekleyen sorular"<?= $bekleyenler ? '' : ' hidden' ?>>
    <?php foreach ($bekleyenler as $b): ?>
        <article class="gk-soru" data-bekleyen="<?= (int) $b['id'] ?>" data-ad="<?= e($b['ad']) ?>">
            <div class="gk-soru__metin">
                <span class="gk-soru__ad"><?= e($b['ad']) ?></span>
                <span class="soluk"> · <?= e($b['zaman_metni']) ?></span>
            </div>
            <div class="gk-soru__eylemler">
                <a class="dugme dugme--birincil" href="/asistan/kullan/<?= (int) $b['sablon_id'] ?>?bekleyen=<?= (int) $b['id'] ?>" aria-label="<?= e($b['ad']) ?> sorularını cevapla">Cevapla</a>
                <button type="button" class="dugme dugme--ikincil" data-atla aria-label="<?= e($b['ad']) ?> sorusunu bugün atla">Bugün atla</button>
            </div>
        </article>
    <?php endforeach; ?>
</section>
