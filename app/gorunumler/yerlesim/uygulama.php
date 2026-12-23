<?php
// Giriş yapmış kullanıcının yerleşimi: dar ikon sütunu (dar ekranda yazılı çekmece) + içerik.
// Beklenen: $baslik, $kimlik (menüde seçili öğe), $icerik
$menuOgeleri = [
    ['gelen-kutusu',    '/gelen-kutusu',    'Gelen Kutusu',    'gelen-kutusu'],
    ['gorevler',        '/gorevler',        'Görevler',        'gorevler'],
    ['takvim',          '/takvim',          'Takvim',          'takvim'],
    ['zaman-cizelgesi', '/zaman-cizelgesi', 'Zaman Çizelgesi', 'gorunum-zaman'],
    ['asistan',         '/asistan',         'Şablonlar',       'asistan'],
    ['ara',             '/ara',             'Ara',             'ara'],
];
// Profil açılır menüsü
$profilOgeleri = [
    ['istatistik', '/ayarlar/istatistik', 'İstatistikler', 'istatistik'],
    ['ayarlar',    '/ayarlar',            'Ayarlar',       'ayarlar'],
];
if (Oturum::yoneticiMi()) {
    $profilOgeleri[] = ['yonetim', '/yonetim/kullanicilar', 'Yönetim', 'yonetim'];
}
$kimlik ??= '';
// Liste, etiket, Tamamlananlar ve Çöp sayfaları (sol alt sütunlu) ile Yeni Görev menüde "Görevler" altındadır
$altSutunlu = str_starts_with($kimlik, 'liste-') || str_starts_with($kimlik, 'etiket-') || in_array($kimlik, ['tamamlananlar', 'cop'], true);
$anaKimlik = $altSutunlu || $kimlik === 'yeni-not' ? 'gorevler' : $kimlik;
$profilSecili = in_array($kimlik, array_column($profilOgeleri, 0), true);
// Bildirimler (menü rozeti, Gelen Kutusu bölümü): açılışta okunmamış sayısı ve son bildirim id'si; sonrası public/assets/js/bildirim.js yoklamasıyla
$bildirimKullanici = (int) Oturum::kullanici()['id'];
$bildirimVerisi = [
    'okunmamis' => Bildirim::okunmamisSayisi($bildirimKullanici),
    'son_id' => Bildirim::sonId($bildirimKullanici),
    'tarayici' => BildirimAyari::tarayiciAcikMi($bildirimKullanici),
];
// Listeler: seçiciler ve Görevler alt sütunu (denetleyici verdiyse aynı veri yeniden okunmaz)
$menuListeleri ??= Liste::hepsi((int) Oturum::kullanici()['id']);
// Menü bağlantısı: seçiliyse aria-current="page"
$menuBaglantisi = function (array $oge, string $secilen) use ($bildirimVerisi): string {
    [$id, $adres, $yazi, $ikonAdi] = $oge;
    $secili = $id === $secilen ? ' aria-current="page"' : '';
    // Gelen Kutusu'nun yanında okunmamış bildirim rozeti (sayıyı bildirim.js günceller; 0'da gizli)
    $rozet = '';
    if ($id === 'gelen-kutusu') {
        $n = (int) $bildirimVerisi['okunmamis'];
        $rozet = '<span class="menu__rozet" id="menu-rozet"' . ($n > 0 ? '' : ' hidden') . '><span aria-hidden="true">' . ($n > 99 ? '99+' : $n)
            . '</span><span class="gorsel-gizli"> okunmamış bildirim</span></span>';
    }
    return '<a class="menu__oge" href="' . e($adres) . '"' . $secili . '>' . ikon($ikonAdi) . '<span class="menu__yazi">' . e($yazi) . '</span>' . $rozet . '</a>';
};
?>
<!doctype html>
<html lang="tr">
<head>
<?= Gorunum::parca('kafa', ['baslik' => $baslik, 'css' => $css ?? [], 'js' => array_merge(['menu', 'bildirim'], $js ?? [])]) ?>
</head>
<body class="uygulama">
<?php // Alt sütunlu sayfalarda atlama, liste gezinmesini de geçip sayfa başlığına gider ?>
<a class="atla" id="atla-baglanti" href="#<?= $altSutunlu ? 'sayfa-baslik' : 'icerik' ?>">İçeriğe geç</a>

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
            <?php foreach ($menuOgeleri as $oge): ?>
                <?= $menuBaglantisi($oge, $anaKimlik) ?>
            <?php endforeach; ?>
        </div>

        <div class="menu__alt">
            <?= $menuBaglantisi(['yardim', '/yardim', 'Yardım', 'yardim'], $kimlik) ?>
            <button type="button" class="menu__oge<?= $profilSecili ? ' menu__oge--secili' : '' ?>" id="profil-dugme" popovertarget="profil-menu" aria-expanded="false" aria-controls="profil-menu">
                <?= ikon('kullanici') ?><span class="menu__yazi">Profil</span>
            </button>
            <div id="profil-menu" class="profil-menu" popover role="group" aria-label="Profil">
                <?php if ((string) (Oturum::kullanici()['ad'] ?? '') !== ''): ?>
                    <p class="profil-menu__ad"><?= e(Oturum::kullanici()['ad']) ?></p>
                <?php endif; ?>
                <?php foreach ($profilOgeleri as $oge): ?>
                    <?= $menuBaglantisi($oge, $kimlik) ?>
                <?php endforeach; ?>
                <form method="post" action="/cikis">
                    <?= Csrf::alan() ?>
                    <button type="submit" class="menu__oge"><?= ikon('cikis') ?><span class="menu__yazi">Çıkış</span></button>
                </form>
            </div>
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
<?php // Ortak veri: ikonlar (Ajanda.ikon), listeler (menü, seçiciler), etiketler (alt sütun, etiket önerileri), liste renk ve simge seçenekleri ?>
<script type="application/json" id="uygulama-verisi"><?= jsonGom([
    'ikonlar'   => ikonHaritasi(),
    'bildirim'  => $bildirimVerisi,
    'listeler'  => $menuListeleri,
    'etiketler' => Etiket::hepsi($bildirimKullanici),
    'renkler'   => Liste::RENKLER,
    'simgeler'  => Liste::IKONLAR,
]) ?></script>
</body>
</html>
