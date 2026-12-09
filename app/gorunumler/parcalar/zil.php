<?php
// Bildirim zili (üst sağ; mobilde üst çubukta). Beklenen: $zil = {okunmamis, son_id, tarayici}.
// Açılır liste, okundu işaretleme ve yoklama public/assets/js/bildirim.js'tedir.
$sayi = (int) $zil['okunmamis'];
?>
<div class="zil" id="zil">
    <button type="button" class="zil__dugme" id="zil-dugme" aria-haspopup="true" aria-expanded="false" aria-controls="zil-panel"
            aria-label="Bildirimler<?= $sayi > 0 ? ', ' . $sayi . ' okunmamış' : '' ?>">
        <?= ikon('zil', 24) ?>
        <span class="zil__rozet" id="zil-rozet" aria-hidden="true"<?= $sayi > 0 ? '' : ' hidden' ?>><?= $sayi > 99 ? '99+' : $sayi ?></span>
    </button>
    <section class="zil__panel" id="zil-panel" aria-labelledby="zil-baslik" tabindex="-1" hidden>
        <header class="zil__ust">
            <h2 id="zil-baslik" class="zil__baslik">Bildirimler</h2>
            <button type="button" class="dugme dugme--ikincil" id="zil-hepsi">Tümünü okundu say</button>
        </header>
        <ul class="zil__liste" id="zil-liste"></ul>
        <p class="zil__bos soluk" id="zil-bos" hidden>Henüz bildirim yok.</p>
    </section>
    <p class="gorsel-gizli" id="zil-duyuru" role="status" aria-live="polite"></p>
</div>
