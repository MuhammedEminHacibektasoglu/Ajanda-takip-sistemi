<?php // Beklenen: $sayfaVerisi (turler). Liste ve düğmeler public/assets/js/ayarlar-eklentiler.js ile çizilir. ?>
<nav aria-label="Konum" class="ekmek"><a href="/ayarlar">Ayarlar</a> <span aria-hidden="true">/</span> <span aria-current="page">Eklenti türleri</span></nav>
<h1 class="sayfa-baslik">Eklenti türleri</h1>
<p class="soluk">Notun başlığı dışındaki her şey bir eklentidir: tarih, açıklama, konum, harcama… Hazır türler herkese gelir; kendi türlerini burada oluşturabilirsin.</p>

<div id="tur-bildirim" role="status" aria-live="polite" class="tur-bildirim"></div>

<section aria-labelledby="benim-baslik" class="tur-bolum">
    <div class="tur-bolum__ust">
        <h2 id="benim-baslik">Benim türlerim</h2>
        <button type="button" class="dugme dugme--birincil" id="tur-yeni"><?= ikon('arti', 18) ?><span>Yeni tür</span></button>
    </div>
    <ul id="benim-turler" class="tur-liste"></ul>
</section>

<section aria-labelledby="hazir-baslik" class="tur-bolum">
    <h2 id="hazir-baslik">Hazır türler</h2>
    <ul id="hazir-turler" class="tur-liste"></ul>
</section>

<noscript><p class="bildirim bildirim--hata">Bu sayfa JavaScript gerektirir.</p></noscript>
<script type="application/json" id="sayfa-verisi"><?= json_encode($sayfaVerisi, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
