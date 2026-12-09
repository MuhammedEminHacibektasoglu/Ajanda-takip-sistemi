<?php // Beklenen: $ad, $baglanti, $saat ?>
Merhaba<?= $ad !== '' ? ' ' . $ad : '' ?>,

Günlük Ajanda hesabın için şifre sıfırlama isteği aldık. Yeni bir şifre belirlemek için aşağıdaki bağlantıyı aç:

<?= $baglanti ?>


Bağlantı <?= (int) $saat ?> saat geçerlidir ve yalnızca bir kez kullanılabilir.
Bu isteği sen yapmadıysan bu e-postayı yok sayabilirsin; şifren değişmez.

Günlük Ajanda
