<?php // Beklenen: $ad, $baglanti, $saat ?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#fefae0;font-family:Arial,Helvetica,sans-serif;color:#3a2e22;">
<div style="max-width:480px;margin:0 auto;background:#fffdf3;border:1px solid #e6dfc4;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 16px;">E-postanı doğrula</h1>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<p>Günlük Ajanda hesabını oluşturdun. E-posta adresini doğrulamak için aşağıdaki düğmeye bas.</p>
<p style="margin:24px 0;"><a href="<?= e($baglanti) ?>" style="display:inline-block;padding:12px 20px;background:#d4a373;color:#3a2e22;font-weight:bold;text-decoration:none;border-radius:8px;">E-postamı doğrula</a></p>
<p style="font-size:14px;color:#6b5a45;">Düğme çalışmazsa bu adresi tarayıcına yapıştır:<br><?= e($baglanti) ?></p>
<p style="font-size:14px;color:#6b5a45;">Bağlantı <?= (int) $saat ?> saat geçerlidir ve yalnızca bir kez kullanılabilir. Bu hesabı sen oluşturmadıysan bu e-postayı yok sayabilirsin.</p>
</div>
</body></html>
