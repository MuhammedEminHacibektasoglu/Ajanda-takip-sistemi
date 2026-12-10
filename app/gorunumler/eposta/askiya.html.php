<?php // Beklenen: $ad, $gerekce ?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#fefae0;font-family:Arial,Helvetica,sans-serif;color:#3a2e22;">
<div style="max-width:480px;margin:0 auto;background:#fffdf3;border:1px solid #e6dfc4;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 16px;">Hesabın askıya alındı</h1>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<p>Günlük Ajanda hesabın bir yönetici tarafından askıya alındı; hesabına giriş yapamazsın.</p>
<?php if ($gerekce !== ''): ?>
<p style="margin:16px 0 4px;font-weight:bold;">Gerekçe</p>
<p style="margin:0 0 16px;white-space:pre-line;"><?= e($gerekce) ?></p>
<?php endif; ?>
<p style="font-size:14px;color:#6b5a45;">Bir yanlışlık olduğunu düşünüyorsan site yöneticisiyle iletişime geç.</p>
</div>
</body></html>
