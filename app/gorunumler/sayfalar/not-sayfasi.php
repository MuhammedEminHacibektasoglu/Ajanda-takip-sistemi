<?php // Beklenen: $notId, $sayfaVerisi (turler, listeler). Geçici tam sayfa görünümü: panel açık gelir. ?>
<h1 class="sayfa-baslik"><?= e($baslik) ?></h1>
<div id="not-sayfasi" data-not-id="<?= (int) $notId ?>">
    <p class="soluk">Ayrıntılar sağdaki panelde. Panel kapanınca Yeni Not sayfasına dönülür.</p>
    <p id="not-sayfasi-cop" class="bildirim" role="status" hidden></p>
</div>
<?= Gorunum::parca('not-paneli') ?>
<script type="application/json" id="sayfa-verisi"><?= json_encode($sayfaVerisi, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
