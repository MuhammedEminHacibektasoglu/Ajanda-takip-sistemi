<?php
// Not şablonu akışı: sohbet benzeri, soru soru. Beklenen: $sablon, $bekleyenId. Çizim ve gezinme public/assets/js/asistan-akisi.js'tedir.
?>
<div class="ak" id="ak">
    <nav aria-label="Konum" class="ekmek"><a href="/asistan">Asistan</a> <span aria-hidden="true">/</span> <span aria-current="page"><?= e($sablon['ad']) ?></span></nav>
    <h1 class="gorsel-gizli"><?= e($sablon['ad']) ?> şablonuyla görev oluştur</h1>
    <p class="gorsel-gizli" id="ak-duyuru" role="status" aria-live="polite"></p>
    <div class="ak__kart" id="ak-kart">
        <noscript><p class="bildirim bildirim--hata">Bu sayfa JavaScript gerektirir.</p></noscript>
    </div>
</div>
<script type="application/json" id="sayfa-verisi"><?= jsonGom(['sablon' => $sablon, 'bekleyen_id' => $bekleyenId]) ?></script>
