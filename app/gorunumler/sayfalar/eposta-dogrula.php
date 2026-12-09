<?php
// Beklenen: $durum ('onay' | 'gecersiz'), $jeton (yalnızca 'onay'da)
?>
<h1 class="sayfa-baslik">E-posta doğrulama</h1>
<div class="kart kart--form">
<?php if ($durum === 'onay'): ?>
    <p>E-posta adresini doğrulamak için düğmeye bas.</p>
    <form method="post" action="/eposta-dogrula">
        <?= Csrf::alan() ?>
        <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
        <button type="submit" class="dugme dugme--birincil dugme--tam">E-postamı doğrula</button>
    </form>
<?php else: ?>
    <p class="bildirim bildirim--hata" role="alert" id="form-hata" tabindex="-1" data-form-hata>Bu doğrulama bağlantısı geçersiz, süresi dolmuş ya da daha önce kullanılmış.</p>
    <?php if (Oturum::girisliMi()): ?>
        <form method="post" action="/eposta-dogrula/yeniden-gonder">
            <?= Csrf::alan() ?>
            <input type="hidden" name="sonraki" value="/gelen-kutusu">
            <button type="submit" class="dugme dugme--birincil dugme--tam">Yeni bağlantı gönder</button>
        </form>
    <?php else: ?>
        <p>Giriş yaptıktan sonra sayfanın üstündeki şeritten yeni bir bağlantı isteyebilirsin.</p>
        <a class="dugme dugme--birincil dugme--tam" href="/giris">Giriş yap</a>
    <?php endif; ?>
<?php endif; ?>
</div>
