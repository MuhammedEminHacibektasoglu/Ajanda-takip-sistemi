<?php // Beklenen: $sayfaVerisi (turler). Liste ve düğmeler public/assets/js/ayarlar-eklentiler.js ile çizilir. ?>
<div class="ayar-duzen">
<?= Gorunum::parca('ayarlar-menu', ['aktif' => 'eklentiler']) ?>
<div class="ayar-icerik">
<h1 class="sayfa-baslik">Eklenti türlerim</h1>
<p class="soluk">Görevin başlığı dışındaki her şey bir eklentidir: tarih, zaman aralığı, açıklama, para, adres, dosya. Hazır türler herkese gelir ve değişmez. Kendi türün yalnızca sayıdır: bir ad ve isteğe bağlı birim verirsin (örn. Okunan sayfa, km).</p>

<div id="tur-bildirim" role="status" aria-live="polite" class="tur-bildirim"></div>

<section aria-labelledby="benim-baslik" class="tur-bolum">
    <div class="tur-bolum__ust">
        <h2 id="benim-baslik">Sayı türlerim</h2>
        <button type="button" class="dugme dugme--birincil" id="tur-yeni"><?= ikon('arti', 18) ?><span>Yeni sayı türü</span></button>
    </div>
    <ul id="benim-turler" class="tur-liste"></ul>
</section>

<section aria-labelledby="hazir-baslik" class="tur-bolum">
    <h2 id="hazir-baslik">Hazır türler</h2>
    <ul id="hazir-turler" class="tur-liste"></ul>
</section>

</div>
</div>
<noscript><p class="bildirim bildirim--hata">Bu sayfa JavaScript gerektirir.</p></noscript>
<script type="application/json" id="sayfa-verisi"><?= json_encode($sayfaVerisi, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
