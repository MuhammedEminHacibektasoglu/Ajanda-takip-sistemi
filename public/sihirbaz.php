<?php
// Sihirbaz — not yazılırken sorulan soruların yönetileceği sayfa.
// Şimdilik boş: sorular includes/veri/sorular.php dosyasından okunuyor ve hızlı eklemeden sonra
// öneri olarak çıkıyor (assets/js/rehber.js). Soru yönetim arayüzü sonra buraya gelecek.
require_once __DIR__ . '/../includes/yardimcilar.php';

$sayfa = ['baslik' => 'Sihirbaz', 'kimlik' => 'sihirbaz', 'css' => [], 'js' => []];
require __DIR__ . '/../includes/head.php';
?>
<main class="icerik" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1>Sihirbaz</h1>
            <p class="sayfa-basligi__alt">Not yazarken sorulan sorular.</p>
        </div>
    </header>

    <p class="bos-durum">Not sorularının yönetimi burada olacak. Hangi kelimede hangi sorunun çıkacağını buradan değiştireceksin.</p>
</main>
<?php require __DIR__ . '/../includes/alt.php'; ?>
