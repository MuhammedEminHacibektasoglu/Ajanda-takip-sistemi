<?php // Yönetim sayfalarının iç menüsü. Beklenen: $yonetimSayfa ('kullanicilar' | 'kayitlar')
$yonetimSayfa ??= 'kullanicilar';
?>
<nav class="yonetim-menu" aria-label="Yönetim">
    <a href="/yonetim/kullanicilar" <?= $yonetimSayfa === 'kullanicilar' ? 'aria-current="page"' : '' ?>>Kullanıcılar</a>
    <a href="/yonetim/kayitlar" <?= $yonetimSayfa === 'kayitlar' ? 'aria-current="page"' : '' ?>>Kayıtlar</a>
</nav>
