<?php // Beklenen: $ad, $baglanti, $saat ?>
Merhaba<?= $ad !== '' ? ' ' . $ad : '' ?>,

Günlük Ajanda hesabını oluşturdun. E-posta adresini doğrulamak için aşağıdaki bağlantıyı aç ve açılan sayfadaki düğmeye bas:

<?= $baglanti ?>


Bağlantı <?= (int) $saat ?> saat geçerlidir ve yalnızca bir kez kullanılabilir.
Bu hesabı sen oluşturmadıysan bu e-postayı yok sayabilirsin.

Günlük Ajanda
