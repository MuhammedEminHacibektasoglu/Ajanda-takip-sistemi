<?php
// Soldaki menü: sayfalar arası geçiş. Tüm sayfalarda aynı menü kullanılır.
// Masaüstünde 208px geniş dikey menü (ikon solda, yazı sağda). 720px altında üstte ince bir çubuk
// (☰ + sayfa adı) olur; ☰ menüyü soldan açılan çekmece olarak gösterir (assets/js/app.js).
//
// Seçili öğe: $sayfa['kimlik']; dosya ve etiket sayfalarında ayrıca $sayfa['dosya'] / $sayfa['etiket'] (id).
/** @var array $sayfa */

// Menü kendi işlev kapsamında çalışır: değişkenleri (ör. $dosya, $etiket) sayfa kapsamına sızmasın.
// (Önceden menüdeki döngü $dosya'yı ezip dosya sayfasında yanlış dosyayı gösteriyordu.)
(function (array $sayfa): void {

$kullanici  = require __DIR__ . '/veri/kullanici.php';
$dosyaVeri  = require __DIR__ . '/veri/dosyalar.php';
$etiketler  = require __DIR__ . '/veri/etiketler.php';

$kimlik = $sayfa['kimlik'] ?? '';
// Sabit "Notlar" dosyası menüde ayrı öğedir; "Dosyalar" altında yalnızca kullanıcının dosyaları listelenir
$dosyalar = array_values(array_filter($dosyaVeri['dosyalar'], fn(array $d) => !$d['sabit']));

/** Seçili öğeye aria-current="page" ekler. */
$secili = fn(bool $kosul): string => $kosul ? ' aria-current="page"' : '';
?>
<header class="mobil-cubuk">
    <button type="button" class="dugme dugme--ikon dugme--hayalet mobil-cubuk__ac" id="menu-ac"
            aria-controls="yan-menu" aria-expanded="false" aria-label="Menüyü aç">
        <?= ikon('menu', 22) ?>
    </button>
    <span class="mobil-cubuk__baslik"><?= e($sayfa['baslik'] ?? 'Ajanda') ?></span>
</header>
<div class="menu-ortu" id="menu-ortu" hidden></div>

<nav class="yan-menu" id="yan-menu" aria-label="Ana menü">
    <div class="yan-menu__ust">
        <a class="yan-menu__logo" href="/" aria-label="Ajanda, notlar">
            <span class="yan-menu__isaret"><?= ikon('onay', 18) ?></span>
            <span>Ajanda</span>
        </a>
        <button type="button" class="dugme dugme--ikon dugme--hayalet yan-menu__kapat" id="menu-kapat" aria-label="Menüyü kapat">
            <?= ikon('kapat', 22) ?>
        </button>
    </div>

    <div class="yan-menu__kaydirma">
        <ul class="menu-liste">
            <li>
                <a class="menu-ogesi" href="/dosya.php?id=notlar"<?= $secili($kimlik === 'dosya' && ($sayfa['dosya'] ?? '') === 'notlar') ?>>
                    <?= ikon('notlar', 22) ?><span class="menu-ogesi__etiket">Notlar</span>
                </a>
            </li>
        </ul>

        <!-- Dosyalar: her dosya kendi renginde; sondaki "Dosya ekle" yeni dosya oluşturur -->
        <h2 class="menu-baslik" id="menu-dosyalar">Dosyalar</h2>
        <ul class="menu-liste" aria-labelledby="menu-dosyalar">
            <?php foreach ($dosyalar as $dosya): ?>
            <li>
                <a class="menu-ogesi" href="/dosya.php?id=<?= e($dosya['id']) ?>" data-renk="<?= e($dosya['renk']) ?>"
                   <?= trim($secili($kimlik === 'dosya' && ($sayfa['dosya'] ?? '') === $dosya['id'])) ?>>
                    <span class="menu-ogesi__kutu"><?= ikon($dosya['ikon'], 18) ?></span>
                    <span class="menu-ogesi__etiket"><?= e($dosya['ad']) ?></span>
                </a>
            </li>
            <?php endforeach; ?>
            <li>
                <a class="menu-ogesi menu-ogesi--ek" href="/dosya.php?yeni=1">
                    <?= ikon('arti', 22) ?><span class="menu-ogesi__etiket">Dosya ekle</span>
                </a>
            </li>
        </ul>

        <!-- Etiketler: ad her zaman yazılır, renk yalnızca noktadır -->
        <h2 class="menu-baslik" id="menu-etiketler">Etiketler</h2>
        <ul class="menu-liste" aria-labelledby="menu-etiketler">
            <?php foreach ($etiketler as $etiket): ?>
            <li>
                <a class="menu-ogesi" href="/etiket.php?id=<?= e($etiket['id']) ?>" data-renk="<?= e($etiket['renk']) ?>"
                   <?= trim($secili($kimlik === 'etiket' && ($sayfa['etiket'] ?? '') === $etiket['id'])) ?>>
                    <span class="menu-ogesi__kutu"><span class="menu-ogesi__nokta" aria-hidden="true"></span></span>
                    <span class="menu-ogesi__etiket"><?= e($etiket['ad']) ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>

        <ul class="menu-liste menu-liste--grup">
            <li>
                <a class="menu-ogesi" href="/takvim.php"<?= $secili($kimlik === 'takvim') ?>>
                    <?= ikon('takvim', 22) ?><span class="menu-ogesi__etiket">Takvim</span>
                </a>
            </li>
            <li>
                <a class="menu-ogesi" href="/ajanda.php"<?= $secili($kimlik === 'ajanda') ?>>
                    <?= ikon('ajanda', 22) ?><span class="menu-ogesi__etiket">Ajanda</span>
                </a>
            </li>
            <li>
                <a class="menu-ogesi" href="/ozellikler.php"<?= $secili($kimlik === 'ozellikler') ?>>
                    <?= ikon('etiket', 22) ?><span class="menu-ogesi__etiket">Özellikler</span>
                </a>
            </li>
            <li>
                <a class="menu-ogesi" href="/sihirbaz.php"<?= $secili($kimlik === 'sihirbaz') ?>>
                    <?= ikon('sihirbaz', 22) ?><span class="menu-ogesi__etiket">Sihirbaz</span>
                </a>
            </li>
        </ul>

        <hr class="menu-ayirici">
        <ul class="menu-liste">
            <li>
                <a class="menu-ogesi" href="/tamamlandi.php"<?= $secili($kimlik === 'tamamlandi') ?>>
                    <?= ikon('onay-kutusu', 22) ?><span class="menu-ogesi__etiket">Tamamlandı</span>
                </a>
            </li>
            <li>
                <a class="menu-ogesi" href="/cop.php"<?= $secili($kimlik === 'cop') ?>>
                    <?= ikon('cop', 22) ?><span class="menu-ogesi__etiket">Çöp kutusu</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="yan-menu__kullanici">
        <span class="yan-menu__avatar" aria-hidden="true"><?= e(mb_substr($kullanici['ad'], 0, 1)) ?></span>
        <span class="yan-menu__kullanici-ad"><span class="gorsel-gizli">Giriş yapan: </span><?= e($kullanici['ad']) ?></span>
    </div>
</nav>
<?php })($sayfa); ?>
