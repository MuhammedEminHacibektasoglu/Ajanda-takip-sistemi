<?php
// Beklenen: $durum ('form' | 'gecersiz'), $jeton. İsteğe bağlı: $hatalar, $formHatasi
$hatalar ??= [];
$formHatasi ??= null;
?>
<h1 class="sayfa-baslik">Yeni şifre belirle</h1>
<?php if ($durum === 'form'): ?>
<form class="kart kart--form" method="post" action="/sifre-sifirla" novalidate>
    <?= Csrf::alan() ?>
    <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
    <?= Gorunum::parca('form-hatasi', ['formHatasi' => $formHatasi]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'sifre', 'etiket' => 'Yeni şifre', 'tip' => 'password', 'yardim' => 'En az 8 karakter.',
        'hata' => $hatalar['sifre'] ?? null, 'otomatik' => 'new-password', 'zorunlu' => true]) ?>
    <?= Gorunum::parca('alan', ['ad' => 'sifre_tekrar', 'etiket' => 'Yeni şifre (tekrar)', 'tip' => 'password',
        'hata' => $hatalar['sifre_tekrar'] ?? null, 'otomatik' => 'new-password', 'zorunlu' => true]) ?>
    <button type="submit" class="dugme dugme--birincil dugme--tam">Şifreyi kaydet</button>
</form>
<?php else: ?>
<div class="kart kart--form">
    <p class="bildirim bildirim--hata" role="alert" id="form-hata" tabindex="-1" data-form-hata>Bu sıfırlama bağlantısı geçersiz, süresi dolmuş ya da daha önce kullanılmış.</p>
    <a class="dugme dugme--birincil dugme--tam" href="/sifremi-unuttum">Yeni bağlantı iste</a>
</div>
<?php endif; ?>
