<?php
// Beklenen: $eposta, $sonraki. İsteğe bağlı: $hatalar, $formHatasi
$hatalar ??= [];
$formHatasi ??= null;
?>
<h1 class="sayfa-baslik">Giriş yap</h1>
<form class="kart kart--form" method="post" action="/giris" novalidate>
    <?= Csrf::alan() ?>
    <input type="hidden" name="sonraki" value="<?= e($sonraki) ?>">
    <?= Gorunum::parca('form-hatasi', ['formHatasi' => $formHatasi]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'eposta', 'etiket' => 'E-posta', 'tip' => 'email', 'deger' => $eposta,
        'hata' => $hatalar['eposta'] ?? null, 'otomatik' => 'email', 'zorunlu' => true, 'uzunluk' => 190]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'sifre', 'etiket' => 'Şifre', 'tip' => 'password',
        'hata' => $hatalar['sifre'] ?? null, 'otomatik' => 'current-password', 'zorunlu' => true]) ?>
    <button type="submit" class="dugme dugme--birincil dugme--tam">Giriş yap</button>
    <p class="form-baglantilar">
        <a href="/sifremi-unuttum">Şifremi unuttum</a>
        <a href="/kayit">Hesap aç</a>
    </p>
</form>
