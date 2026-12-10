<?php // Beklenen: $ad, $yeni, $durum ('istek' | 'degisti') ?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#fefae0;font-family:Arial,Helvetica,sans-serif;color:#3a2e22;">
<div style="max-width:480px;margin:0 auto;background:#fffdf3;border:1px solid #e6dfc4;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 16px;"><?= $durum === 'degisti' ? 'E-posta adresin değişti' : 'E-posta adresini değiştirme isteği' ?></h1>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<?php if ($durum === 'degisti'): ?>
<p>Günlük Ajanda hesabının e-posta adresi <strong><?= e($yeni) ?></strong> olarak değiştirildi. Bundan sonra giriş ve bildirimler o adrese gider.</p>
<?php else: ?>
<p>Günlük Ajanda hesabının e-posta adresini <strong><?= e($yeni) ?></strong> olarak değiştirme isteği yapıldı. Yeni adres onaylanana kadar hesabın bu adresle çalışmaya devam eder.</p>
<?php endif; ?>
<p style="font-size:14px;color:#6b5a45;">Bunu sen yapmadıysan hesabına giriş yapıp şifreni değiştir; böylece diğer tüm oturumlar kapanır.</p>
</div>
</body></html>
