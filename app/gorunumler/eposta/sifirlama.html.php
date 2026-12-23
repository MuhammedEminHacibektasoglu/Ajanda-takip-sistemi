<?php // Beklenen: $ad, $baglanti, $saat ?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#f7f8f5;font-family:Arial,Helvetica,sans-serif;color:#1f241b;">
<div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #dcdfd5;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 16px;">Şifreni sıfırla</h1>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<p>Günlük Ajanda hesabın için şifre sıfırlama isteği aldık. Yeni bir şifre belirlemek için aşağıdaki düğmeye bas.</p>
<p style="margin:24px 0;"><a href="<?= e($baglanti) ?>" style="display:inline-block;padding:12px 20px;background:#4b5f2c;color:#ffffff;font-weight:bold;text-decoration:none;border-radius:8px;">Şifreyi sıfırla</a></p>
<p style="font-size:14px;color:#5a6153;">Düğme çalışmazsa bu adresi tarayıcına yapıştır:<br><?= e($baglanti) ?></p>
<p style="font-size:14px;color:#5a6153;">Bağlantı <?= (int) $saat ?> saat geçerlidir ve yalnızca bir kez kullanılabilir. Bu isteği sen yapmadıysan bu e-postayı yok sayabilirsin; şifren değişmez.</p>
</div>
</body></html>
