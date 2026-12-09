<?php
// Giriş yapmış kullanıcının yerleşimi: sol menü + içerik.
// Beklenen: $baslik, $kimlik (menüde seçili öğe), $icerik
$menuOgeleri = [
    ['yeni-not',      '/yeni-not',      'Yeni Not',      'arti'],
    ['gelen-kutusu',  '/gelen-kutusu',  'Gelen Kutusu',  'gelen-kutusu'],
    ['notlar',        '/notlar',        'Notlar',        'notlar'],
    ['takvim',        '/takvim',        'Takvim',        'takvim'],
    ['ara',           '/ara',           'Ara',           'ara'],
    ['asistan',       '/asistan',       'Asistan',       'asistan'],
];
$menuAlt = [
    ['ayarlar', '/ayarlar', 'Ayarlar', 'ayarlar'],
];
if (Oturum::yoneticiMi()) {
    $menuAlt[] = ['yonetim', '/yonetim/kullanicilar', 'Yönetim', 'yonetim'];
}
$kimlik ??= '';
// Menü bağlantısı: seçiliyse aria-current="page"
$menuBaglantisi = function (array $oge) use ($kimlik): string {
    [$id, $adres, $yazi, $ikonAdi] = $oge;
    $secili = $id === $kimlik ? ' aria-current="page"' : '';
    return '<a class="menu__oge" href="' . e($adres) . '"' . $secili . '>' . ikon($ikonAdi) . '<span>' . e($yazi) . '</span></a>';
};
?>
<!doctype html>
<html lang="tr">
<head>
<?= Gorunum::parca('kafa', ['baslik' => $baslik, 'css' => $css ?? [], 'js' => $js ?? []]) ?>
</head>
<body class="uygulama">
<a class="atla" id="atla-baglanti" href="#icerik">İçeriğe geç</a>

<!-- Mobil üst çubuk (720px altında görünür) -->
<header class="ust-cubuk" id="ust-cubuk">
    <button type="button" class="ikon-dugme" id="menu-ac" aria-label="Menüyü aç" aria-expanded="false" aria-controls="menu">
        <?= ikon('menu', 24) ?>
    </button>
    <span class="ust-cubuk__baslik"><?= e($baslik) ?></span>
</header>

<div class="ortu" id="ortu" hidden></div>

<div class="duzen">
    <nav class="menu" id="menu" aria-label="Ana menü">
        <div class="menu__ust">
            <a class="marka" href="/gelen-kutusu">Günlük Ajanda</a>
            <button type="button" class="ikon-dugme menu__kapat" id="menu-kapat" aria-label="Menüyü kapat">
                <?= ikon('kapat', 24) ?>
            </button>
        </div>

        <div class="menu__orta">
            <?php foreach (array_slice($menuOgeleri, 0, 3) as $oge): ?>
                <?= $menuBaglantisi($oge) ?>
            <?php endforeach; ?>
            <!-- Kullanıcının listeleri buraya gelecek (Aşama 4) -->
            <div class="menu__listeler" id="menu-listeler" role="group" aria-label="Listeler"></div>
            <?php foreach (array_slice($menuOgeleri, 3) as $oge): ?>
                <?= $menuBaglantisi($oge) ?>
            <?php endforeach; ?>
        </div>

        <div class="menu__alt">
            <?php foreach ($menuAlt as $oge): ?>
                <?= $menuBaglantisi($oge) ?>
            <?php endforeach; ?>
            <form method="post" action="/cikis">
                <?= Csrf::alan() ?>
                <button type="submit" class="menu__oge"><?= ikon('cikis') ?><span>Çıkış</span></button>
            </form>
        </div>
    </nav>

    <main id="icerik" class="icerik" tabindex="-1">
        <?php if (empty(Oturum::kullanici()['dogrulandi'])): ?>
            <?php $buAdres = (string) ($_SERVER['REQUEST_URI'] ?? '/gelen-kutusu'); ?>
            <div class="serit" role="region" aria-label="E-posta doğrulama">
                <p>E-posta adresini doğrula: gelen kutundaki bağlantıyı aç. Doğrulamadan bildirim e-postası gitmez.</p>
                <form method="post" action="/eposta-dogrula/yeniden-gonder">
                    <?= Csrf::alan() ?>
                    <input type="hidden" name="sonraki" value="<?= e(Yanit::icYolMu($buAdres) ? $buAdres : '/gelen-kutusu') ?>">
                    <button type="submit" class="dugme dugme--ikincil">Yeniden gönder</button>
                </form>
            </div>
        <?php endif; ?>
        <?= Gorunum::parca('flash') ?>
        <?= $icerik ?>
    </main>
</div>
</body>
</html>
