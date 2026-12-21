<?php
// İstatistik sayfası kabuğu. Dönem seçici ve bölümler public/assets/js/istatistik.js ile API'den (GET /api/istatistik) çizilir.
?>
<div class="ist" id="istatistik">
    <div class="ist__ust">
        <h1 class="sayfa-baslik" id="sayfa-baslik" tabindex="-1">İstatistik</h1>
        <div class="segment" role="group" aria-label="Dönem">
            <button type="button" class="segment__dugme" data-donem="hafta" aria-pressed="true">Haftalık</button>
            <button type="button" class="segment__dugme" data-donem="ay" aria-pressed="false">Aylık</button>
        </div>
    </div>
    <p id="ist-bildirim" class="ist__bildirim" role="status" aria-live="polite"></p>
    <div id="ist-govde"></div>
</div>
