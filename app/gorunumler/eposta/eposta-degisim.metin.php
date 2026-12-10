<?php // Beklenen: $ad, $yeni, $durum ('istek' | 'degisti') ?>
Merhaba<?= $ad !== '' ? ' ' . $ad : '' ?>,

<?php if ($durum === 'degisti'): ?>
Günlük Ajanda hesabının e-posta adresi <?= $yeni ?> olarak değiştirildi. Bundan sonra giriş ve bildirimler o adrese gider.
<?php else: ?>
Günlük Ajanda hesabının e-posta adresini <?= $yeni ?> olarak değiştirme isteği yapıldı. Yeni adres onaylanana kadar hesabın bu adresle çalışmaya devam eder.
<?php endif; ?>

Bunu sen yapmadıysan hesabına giriş yapıp şifreni değiştir; böylece diğer tüm oturumlar kapanır.

Günlük Ajanda
