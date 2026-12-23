<?php // Beklenen: $sayfaVerisi (turler, listeler, varsayilanListe). Etkileşim public/assets/js/yeni-not.js içindedir. ?>
<div class="yeni-not" id="yeni-not">
    <header class="yeni-not__ust">
        <h1 class="sayfa-baslik">Yeni Görev</h1>
        <a class="dugme dugme--ikincil yeni-not__asistan" href="/asistan"><?= ikon('asistan', 18) ?><span>Asistanla oluştur</span></a>
    </header>

    <div class="yeni-not__kart">
        <div class="yeni-not__baslik-sarma">
            <label class="gorsel-gizli" for="yn-baslik">Görev başlığı</label>
            <input type="text" id="yn-baslik" class="yeni-not__baslik" placeholder="Görev" maxlength="120"
                   autocomplete="off" aria-describedby="yn-baslik-hata">
            <span id="yn-sayac" class="yeni-not__sayac" aria-live="polite" hidden></span>
        </div>
        <p id="yn-baslik-hata" class="alan__hata" role="alert" hidden></p>

        <div id="yn-etiketler" class="etiket-alan"></div>

        <section class="yeni-not__eklentiler" aria-labelledby="yn-eklentiler-baslik" hidden>
            <h2 id="yn-eklentiler-baslik" class="gorsel-gizli">Eklentiler</h2>
            <ul id="yn-eklentiler" class="eklenti-liste"></ul>
        </section>

        <div id="yn-bildirim" class="yeni-not__bildirim" role="status"></div>

        <div class="yeni-not__arac">
            <div class="yeni-not__dugmeler">
                <button type="button" id="yn-liste" class="yn-yuvarlak" aria-haspopup="menu" aria-expanded="false"></button>
                <button type="button" id="yn-onemli" class="onemli-dugme yn-yuvarlak" data-onem="0" aria-label="Önem yok. Değiştirmek için basın"></button>
                <button type="button" id="yn-eklenti-ekle" class="yn-yuvarlak" aria-haspopup="listbox" aria-expanded="false"><?= ikon('arti', 18) ?><span>Eklenti ekle</span></button>
            </div>
            <button type="button" class="dugme dugme--birincil" id="yn-kaydet">Kaydet</button>
        </div>
    </div>
</div>
<script type="application/json" id="sayfa-verisi"><?= json_encode($sayfaVerisi, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
