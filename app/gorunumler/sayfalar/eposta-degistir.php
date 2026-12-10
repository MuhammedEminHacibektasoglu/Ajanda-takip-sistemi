<?php // Beklenen: $durum ('onay' | 'gecersiz' | 'alinmis'), $jeton, $yeni ?>
<h1 class="sayfa-baslik">E-posta değiştirme</h1>
<div class="kart kart--form">
<?php if ($durum === 'onay'): ?>
    <p>Hesabının e-posta adresi <strong><?= e($yeni) ?></strong> olarak değişecek. Onaylamak için düğmeye bas.</p>
    <form method="post" action="/eposta-degistir">
        <?= Csrf::alan() ?>
        <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
        <button type="submit" class="dugme dugme--birincil dugme--tam">Adresi onayla</button>
    </form>
<?php elseif ($durum === 'alinmis'): ?>
    <p class="bildirim bildirim--hata" role="alert" id="form-hata" tabindex="-1" data-form-hata>Bu adres artık kullanılamıyor. Ayarlar'dan başka bir adresle yeniden dene.</p>
    <a class="dugme dugme--birincil dugme--tam" href="/ayarlar/guvenlik">Ayarlar</a>
<?php else: ?>
    <p class="bildirim bildirim--hata" role="alert" id="form-hata" tabindex="-1" data-form-hata>Bu bağlantı geçersiz, süresi dolmuş ya da daha önce kullanılmış.</p>
    <a class="dugme dugme--birincil dugme--tam" href="/ayarlar/guvenlik">Ayarlar'dan yeniden iste</a>
<?php endif; ?>
</div>
