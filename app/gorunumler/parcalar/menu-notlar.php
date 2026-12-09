<?php
// Sol menüde "Notlar" bölümü: kullanıcının listeleri (renkli simge + ad + açık not sayısı + "…"),
// "Liste ekle", ardından sanal öğeler Tamamlananlar ve Çöp kutusu. Etkileşim public/assets/js/menu.js'tedir.
// Kendi işlev kapsamında çalışır: döngü değişkenleri sayfanın değişkenlerini ezmesin.
// Beklenen: $menuListeleri (Liste::hepsi), $kimlik ('liste-<id>' | 'tamamlananlar' | 'cop' | …)
(function (array $listeler, string $secili): void { ?>
<div class="menu__bolum" role="group" aria-labelledby="menu-notlar-baslik">
    <p class="menu__baslik" id="menu-notlar-baslik">Notlar</p>
    <div id="menu-listeler">
    <?php foreach ($listeler as $l): ?>
        <div class="menu__liste">
            <a class="menu__oge" href="/notlar/<?= (int) $l['id'] ?>" data-liste-id="<?= (int) $l['id'] ?>"
               <?= $secili === 'liste-' . $l['id'] ? 'aria-current="page"' : '' ?> title="<?= e($l['ad']) ?>">
                <span class="liste-kutu" data-renk="<?= e($l['renk']) ?>"><?= ikon($l['ikon'], 16) ?></span>
                <span class="menu__ad"><?= e($l['ad']) ?></span>
                <span class="menu__sayi" data-liste-sayi="<?= (int) $l['id'] ?>"><?= (int) $l['acik_sayi'] ?><span class="gorsel-gizli"> açık not</span></span>
            </a>
            <button type="button" class="menu__daha" data-liste-daha="<?= (int) $l['id'] ?>" aria-haspopup="menu" aria-expanded="false"
                    aria-label="<?= e($l['ad']) ?> listesi işlemleri"><?= ikon('uc-nokta', 20) ?></button>
        </div>
    <?php endforeach; ?>
    </div>
    <button type="button" class="menu__oge" id="liste-ekle"><?= ikon('arti') ?><span>Liste ekle</span></button>
    <a class="menu__oge" href="/notlar/tamamlananlar" <?= $secili === 'tamamlananlar' ? 'aria-current="page"' : '' ?>><?= ikon('tamamlandi') ?><span>Tamamlananlar</span></a>
    <a class="menu__oge" href="/notlar/cop" <?= $secili === 'cop' ? 'aria-current="page"' : '' ?>><?= ikon('cop') ?><span>Çöp kutusu</span></a>
</div>
<?php })($menuListeleri, $kimlik);
