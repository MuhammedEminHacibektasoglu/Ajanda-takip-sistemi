<?php
// Beklenen: $eposta. İsteğe bağlı: $hatalar
$hatalar ??= [];
$formHatasi ??= null;
?>
<h1 class="sayfa-baslik">Şifremi unuttum</h1>
<form class="kart kart--form" method="post" action="/sifremi-unuttum" novalidate>
    <?= Csrf::alan() ?>
    <?= Gorunum::parca('form-hatasi', ['formHatasi' => $formHatasi]) ?>
    <p class="soluk">Hesabının e-posta adresini yaz; sana şifreni sıfırlayabileceğin bir bağlantı gönderelim.</p>
    <?= Gorunum::parca('alan', ['ad' => 'eposta', 'etiket' => 'E-posta', 'tip' => 'email', 'deger' => $eposta,
        'hata' => $hatalar['eposta'] ?? null, 'otomatik' => 'email', 'zorunlu' => true, 'uzunluk' => 190]) ?>
    <?= Gorunum::parca('bot-korumasi', ['form' => 'unuttum']) ?>
    <button type="submit" class="dugme dugme--birincil dugme--tam">Bağlantı gönder</button>
    <p class="form-baglantilar"><a href="/giris">Giriş sayfasına dön</a></p>
</form>
