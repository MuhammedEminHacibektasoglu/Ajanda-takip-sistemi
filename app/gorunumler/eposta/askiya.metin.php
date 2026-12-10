<?php // Beklenen: $ad, $gerekce ?>
Merhaba<?= $ad !== '' ? ' ' . $ad : '' ?>,

Günlük Ajanda hesabın bir yönetici tarafından askıya alındı; hesabına giriş yapamazsın.
<?php if ($gerekce !== ''): ?>

Gerekçe:
<?= $gerekce ?>

<?php endif; ?>

Bir yanlışlık olduğunu düşünüyorsan site yöneticisiyle iletişime geç.

Günlük Ajanda
