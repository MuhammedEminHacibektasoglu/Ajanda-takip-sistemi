<?php
// Tek seferlik mesajlar. Hata "alert", diğerleri "status" olarak duyurulur.
foreach (Oturum::flashlariAl() as $mesajKaydi): ?>
    <p class="bildirim bildirim--<?= e($mesajKaydi['tur']) ?>" role="<?= $mesajKaydi['tur'] === 'hata' ? 'alert' : 'status' ?>"><?= e($mesajKaydi['mesaj']) ?></p>
<?php endforeach;
