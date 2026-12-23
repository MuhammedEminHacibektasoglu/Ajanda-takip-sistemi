<?php // Beklenen: $ad, $yeni, $durum ('istek' | 'degisti') ?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#f7f8f5;font-family:Arial,Helvetica,sans-serif;color:#1f241b;">
<div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #dcdfd5;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 16px;"><?= $durum === 'degisti' ? 'E-posta adresin değişti' : 'E-posta adresini değiştirme isteği' ?></h1>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<?php if ($durum === 'degisti'): ?>
<p>Günlük Ajanda hesabının e-posta adresi <strong><?= e($yeni) ?></strong> olarak değiştirildi. Bundan sonra giriş ve bildirimler o adrese gider.</p>
<?php else: ?>
<p>Günlük Ajanda hesabının e-posta adresini <strong><?= e($yeni) ?></strong> olarak değiştirme isteği yapıldı. Yeni adres onaylanana kadar hesabın bu adresle çalışmaya devam eder.</p>
<?php endif; ?>
<p style="font-size:14px;color:#5a6153;">Bunu sen yapmadıysan hesabına giriş yapıp şifreni değiştir; böylece diğer tüm oturumlar kapanır.</p>
</div>
</body></html>
