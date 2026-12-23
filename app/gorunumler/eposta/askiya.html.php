<?php // Beklenen: $ad, $gerekce ?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#f7f8f5;font-family:Arial,Helvetica,sans-serif;color:#1f241b;">
<div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #dcdfd5;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 16px;">Hesabın askıya alındı</h1>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<p>Günlük Ajanda hesabın bir yönetici tarafından askıya alındı; hesabına giriş yapamazsın.</p>
<?php if ($gerekce !== ''): ?>
<p style="margin:16px 0 4px;font-weight:bold;">Gerekçe</p>
<p style="margin:0 0 16px;white-space:pre-line;"><?= e($gerekce) ?></p>
<?php endif; ?>
<p style="font-size:14px;color:#5a6153;">Bir yanlışlık olduğunu düşünüyorsan site yöneticisiyle iletişime geç.</p>
</div>
</body></html>
