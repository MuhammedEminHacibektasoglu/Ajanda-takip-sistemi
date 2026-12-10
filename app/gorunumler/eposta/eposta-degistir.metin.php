<?php // Beklenen: $ad, $baglanti, $saat ?>
Merhaba<?= $ad !== '' ? ' ' . $ad : '' ?>,

Günlük Ajanda hesabının e-posta adresini bu adresle değiştirme isteği aldık. Onaylamak için aşağıdaki bağlantıyı aç:

<?= $baglanti ?>


Bağlantı <?= (int) $saat ?> saat geçerlidir ve yalnızca bir kez kullanılabilir. Onaylayana kadar hesabın eski adresinle çalışmaya devam eder.
Bu isteği sen yapmadıysan bu e-postayı yok sayabilirsin.

Günlük Ajanda
