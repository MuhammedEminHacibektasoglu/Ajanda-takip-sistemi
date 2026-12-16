<?php
// Zaman çizelgesi sayfası kabuğu. Beklenen: $sayfaVerisi. Çizim public/assets/js/zaman-cizelgesi.js ve zaman-sayfasi.js'tedir.
?>
<div class="tk" id="zaman-sayfasi">
    <aside class="zs__yan" aria-label="Liste süzgeci">
        <div id="zs-suzgec"></div>
    </aside>
    <section class="tk__ana" aria-label="Zaman çizelgesi">
        <h1 class="sayfa-baslik" id="sayfa-baslik" tabindex="-1">Zaman çizelgesi</h1>
        <p id="zs-bildirim" class="tk__bildirim" role="status" aria-live="polite"></p>
        <div id="zs-govde"></div>
    </section>
</div>
<?= Gorunum::parca('not-paneli') ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
