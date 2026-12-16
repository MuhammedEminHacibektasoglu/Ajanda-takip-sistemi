<?php // Beklenen: $sayfaVerisi (turler, listeler, varsayilanListe). Etkileşim public/assets/js/yeni-not.js içindedir. ?>
<div class="yeni-not" id="yeni-not">
    <h1 class="gorsel-gizli">Yeni Görev</h1>

    <div class="yeni-not__ust">
        <div id="yn-bildirim" class="yeni-not__bildirim" role="status"></div>
        <a class="dugme dugme--ikincil" href="/asistan">Asistanla oluştur</a>
        <button type="button" class="dugme dugme--birincil" id="yn-kaydet">Kaydet</button>
    </div>

    <div class="yeni-not__baslik-sarma">
        <label class="gorsel-gizli" for="yn-baslik">Görev başlığı</label>
        <input type="text" id="yn-baslik" class="yeni-not__baslik" placeholder="Görev başlığı" maxlength="120"
               autocomplete="off" aria-describedby="yn-ipucu yn-baslik-hata">
        <span id="yn-sayac" class="yeni-not__sayac" aria-live="polite" hidden></span>
    </div>
    <p id="yn-baslik-hata" class="alan__hata" role="alert" hidden></p>

    <div class="yeni-not__meta">
        <label class="gorsel-gizli" for="yn-liste">Liste</label>
        <select id="yn-liste" class="girdi" aria-label="Liste"></select>
        <label class="gorsel-gizli" for="yn-bolum">Bölüm</label>
        <select id="yn-bolum" class="girdi" aria-label="Bölüm"></select>
        <button type="button" id="yn-onemli" class="onemli-dugme" data-onem="0" aria-label="Önem yok. Değiştirmek için basın"><?= ikon('bayrak', 18) ?>Önem yok</button>
    </div>

    <section class="yeni-not__eklentiler" aria-labelledby="yn-eklentiler-baslik">
        <h2 id="yn-eklentiler-baslik" class="gorsel-gizli">Eklentiler</h2>
        <ul id="yn-eklentiler" class="eklenti-liste"></ul>
        <button type="button" id="yn-eklenti-ekle" class="eklenti-ekle-dugme" aria-haspopup="listbox" aria-expanded="false">
            <?= ikon('arti', 18) ?><span>Eklenti ekle</span>
        </button>
        <p id="yn-ipucu" class="soluk yeni-not__ipucu">Eklenti eklemek için başlık boşken ya da bu bölümde <kbd>/</kbd> yaz. Enter başlıkta kaydeder; Ctrl+Enter her yerde kaydeder.</p>
    </section>
</div>
<script type="application/json" id="sayfa-verisi"><?= json_encode($sayfaVerisi, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
