<?php
// Ayarlar iç menüsü. Beklenen: $aktif ('profil' | 'guvenlik' | 'bildirimler' | 'eklentiler' | 'istatistik' | 'hesap')
$ayarBolumleri = [
    'profil'      => ['/ayarlar', 'Profil'],
    'guvenlik'    => ['/ayarlar/guvenlik', 'Güvenlik'],
    'bildirimler' => ['/ayarlar/bildirimler', 'Bildirimler'],
    'eklentiler'  => ['/ayarlar/eklentiler', 'Eklentiler'],
    'istatistik'  => ['/ayarlar/istatistik', 'İstatistik'],
    'hesap'       => ['/ayarlar/hesap', 'Hesap'],
];
?>
<nav class="ayar-menu" aria-label="Ayarlar bölümleri">
    <?php foreach ($ayarBolumleri as $kod => [$adres, $yazi]): ?>
        <a class="ayar-menu__oge" href="<?= e($adres) ?>"<?= $kod === $aktif ? ' aria-current="page"' : '' ?>><?= e($yazi) ?></a>
    <?php endforeach; ?>
</nav>
