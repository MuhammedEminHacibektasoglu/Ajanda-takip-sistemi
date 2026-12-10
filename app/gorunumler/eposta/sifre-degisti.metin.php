<?php // Beklenen: $ad, $baglanti, $saat ?>
Merhaba<?= $ad !== '' ? ' ' . $ad : '' ?>,

Günlük Ajanda hesabının şifresi değiştirildi.

Sen yapmadıysan hemen şifreni sıfırla:

<?= $baglanti ?>


Bağlantı <?= (int) $saat ?> saat geçerlidir ve yalnızca bir kez kullanılabilir. Şifreyi sen değiştirdiysen bu e-postayı yok sayabilirsin.

Günlük Ajanda
