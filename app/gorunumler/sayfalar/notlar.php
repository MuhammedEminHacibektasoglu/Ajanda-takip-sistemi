<?php
// Bir listenin sayfası. Beklenen: $liste, $sayfaVerisi. Çizim public/assets/js/notlar.js'tedir.
$gorunumler = ['liste' => 'Liste', 'kanban' => 'Kanban'];
?>
<div class="gorev-duzen">
<?= Gorunum::parca('menu-notlar', ['menuListeleri' => $menuListeleri, 'kimlik' => $kimlik]) ?>
<div class="nsayfa" id="notlar-sayfasi" data-liste-id="<?= (int) $liste['id'] ?>">
    <header class="nsayfa__ust">
        <div class="nsayfa__baslik">
            <span class="liste-kutu liste-kutu--buyuk" data-renk="<?= e($liste['renk']) ?>"><?= ikon($liste['ikon'], 20) ?></span>
            <h1 class="sayfa-baslik" id="sayfa-baslik" tabindex="-1"><?= e($liste['ad']) ?></h1>
        </div>
        <div class="nsayfa__eylemler">
        <button type="button" class="dugme dugme--ikincil gorev-sutun-ac" id="gorev-sutun-ac" popovertarget="gorev-sutun" aria-expanded="false" aria-controls="gorev-sutun" hidden><?= ikon('gorunum-liste', 18) ?><span>Listeler</span></button>
        <a class="dugme dugme--ikincil" href="/yeni-gorev"><?= ikon('arti', 18) ?><span>Yeni görev</span></a>
        <div class="segment segment--ikonlu" role="group" aria-label="Görünüm" id="gorunum-secici">
            <?php foreach ($gorunumler as $kod => $ad): ?>
                <button type="button" class="segment__dugme" data-gorunum="<?= e($kod) ?>" aria-pressed="false"><?= ikon('gorunum-' . $kod, 18) ?><span><?= e($ad) ?></span></button>
            <?php endforeach; ?>
        </div>
        </div>
    </header>
    <?php if (!empty($sayfaVerisi['kirpildi'])): ?>
        <p class="soluk" id="kirpildi-uyari" role="note">İlk <?= (int) Not::LISTE_SINIRI ?> görev gösteriliyor; daha fazlası var.</p>
    <?php endif; ?>
    <p id="notlar-bildirim" class="nsayfa__bildirim" role="status" aria-live="polite"></p>
    <form id="hizli-ekle" class="hizli-ekle" autocomplete="off" hidden>
        <label class="gorsel-gizli" for="hizli-ekle-girdi">Yeni görev başlığı</label>
        <input type="text" id="hizli-ekle-girdi" class="girdi hizli-ekle__girdi" maxlength="120" placeholder="+ Görev ekle">
        <button type="submit" class="dugme dugme--birincil">Ekle</button>
    </form>
    <p id="hizli-ekle-hata" class="alan__hata" role="alert" hidden></p>
    <div id="notlar-govde"></div>
</div>
</div>
<?= Gorunum::parca('not-paneli') ?>
<script type="application/json" id="sayfa-verisi"><?= jsonGom($sayfaVerisi) ?></script>
