<?php
// Giriş yapmış kullanıcının yerleşimi: sol menü + içerik.
// Beklenen: $baslik, $kimlik (menüde seçili öğe), $icerik
$menuOgeleri = [
    ['yeni-not',      '/yeni-gorev',    'Yeni Görev',    'arti'],
    ['gelen-kutusu',  '/gelen-kutusu',  'Gelen Kutusu',  'gelen-kutusu'],
    ['takvim',        '/takvim',        'Takvim',        'takvim'],
    ['zaman-cizelgesi', '/zaman-cizelgesi', 'Zaman çizelgesi', 'gorunum-zaman'],
    ['istatistik',    '/istatistik',    'İstatistik',    'istatistik'],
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
// Bildirimler (menü rozeti, Gelen Kutusu bölümü): açılışta okunmamış sayısı ve son bildirim id'si; sonrası public/assets/js/bildirim.js yoklamasıyla
$bildirimKullanici = (int) Oturum::kullanici()['id'];
$bildirimVerisi = [
    'okunmamis' => Bildirim::okunmamisSayisi($bildirimKullanici),
    'son_id' => Bildirim::sonId($bildirimKullanici),
    'tarayici' => BildirimAyari::tarayiciAcikMi($bildirimKullanici),
];
// Menüdeki listeler (denetleyici verdiyse aynı veri yeniden okunmaz)
$menuListeleri ??= Liste::hepsi((int) Oturum::kullanici()['id']);
// Menü bağlantısı: seçiliyse aria-current="page"
$menuBaglantisi = function (array $oge) use ($kimlik, $bildirimVerisi): string {
    [$id, $adres, $yazi, $ikonAdi] = $oge;
    $secili = $id === $kimlik ? ' aria-current="page"' : '';
    // Gelen Kutusu'nun yanında okunmamış bildirim rozeti (sayıyı bildirim.js günceller; 0'da gizli)
    $rozet = '';
    if ($id === 'gelen-kutusu') {
        $n = (int) $bildirimVerisi['okunmamis'];
        $rozet = '<span class="menu__rozet" id="menu-rozet"' . ($n > 0 ? '' : ' hidden') . '><span aria-hidden="true">' . ($n > 99 ? '99+' : $n)
            . '</span><span class="gorsel-gizli"> okunmamış bildirim</span></span>';
    }
    return '<a class="menu__oge" href="' . e($adres) . '"' . $secili . '>' . ikon($ikonAdi) . '<span>' . e($yazi) . '</span>' . $rozet . '</a>';
};
?>
<!doctype html>
<html lang="tr">
<head>
<?= Gorunum::parca('kafa', ['baslik' => $baslik, 'css' => $css ?? [], 'js' => array_merge(['menu', 'bildirim'], $js ?? [])]) ?>
</head>
<body class="uygulama">
<a class="atla" id="atla-baglanti" href="#icerik">İçeriğe geç</a>

<!-- Mobil üst çubuk (720px altında görünür) -->
<header class="ust-cubuk" id="ust-cubuk">
    <button type="button" class="ikon-dugme" id="menu-ac" aria-label="Menüyü aç<?= (int) $bildirimVerisi['okunmamis'] > 0 ? ', ' . (int) $bildirimVerisi['okunmamis'] . ' okunmamış bildirim' : '' ?>" aria-expanded="false" aria-controls="menu">
        <?= ikon('menu', 24) ?>
        <?php $uN = (int) $bildirimVerisi['okunmamis']; ?>
        <span class="menu__rozet menu__rozet--ust" id="ust-rozet" aria-hidden="true"<?= $uN > 0 ? '' : ' hidden' ?>><?= $uN > 99 ? '99+' : $uN ?></span>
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
            <?php foreach (array_slice($menuOgeleri, 0, 2) as $oge): ?>
                <?= $menuBaglantisi($oge) ?>
            <?php endforeach; ?>
            <?= Gorunum::parca('menu-notlar', ['menuListeleri' => $menuListeleri, 'kimlik' => $kimlik]) ?>
            <?php foreach (array_slice($menuOgeleri, 2) as $oge): ?>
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
        <p class="gorsel-gizli" id="bildirim-duyuru" role="status" aria-live="polite"></p>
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
<?php // Ortak veri: ikonlar (Ajanda.ikon), listeler (menü, seçiciler), liste renk ve simge seçenekleri ?>
<script type="application/json" id="uygulama-verisi"><?= jsonGom([
    'ikonlar'   => ikonHaritasi(),
    'bildirim'  => $bildirimVerisi,
    'listeler'  => $menuListeleri,
    'renkler'   => Liste::RENKLER,
    'simgeler'  => Liste::IKONLAR,
]) ?></script>
</body>
</html>
