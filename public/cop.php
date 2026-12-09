<?php
// Çöp kutusu: silinen notlar (`silindi`) burada durur. "Geri al" notu kendi dosyasına ve bölümüne döndürür,
// "Kalıcı sil" (iki adımlı) notu tamamen siler. Veritabanı yok: değişiklikler yenilenince sıfırlanır.
// Etkileşim assets/js/cop.js'tedir.
require_once __DIR__ . '/../includes/yardimcilar.php';

$tumNotlar = require __DIR__ . '/../includes/veri/notlar.php';
$dosyaVeri = require __DIR__ . '/../includes/veri/dosyalar.php';
$etiketler = require __DIR__ . '/../includes/veri/etiketler.php';

$dosyaHaritasi  = array_column($dosyaVeri['dosyalar'], null, 'id');
$etiketHaritasi = array_column($etiketler, null, 'id');

// En son eklenen not (id büyük) üstte
$silinenler = array_reverse(array_values(array_filter($tumNotlar, fn($n) => $n['silindi'])));

/** "Okul › Yapılacak": notun silinmeden önceki yeri. */
$yerMetni = function (array $not) use ($dosyaHaritasi): string {
    $dosya = $dosyaHaritasi[$not['dosya']] ?? null;
    if (!$dosya) {
        return 'Notlar';
    }
    $bolum = array_values(array_filter($dosya['bolumler'], fn($b) => $b['id'] === $not['bolum']))[0] ?? null;
    return $dosya['ad'] . ($bolum ? ' › ' . $bolum['ad'] : '');
};

$sayfa = ['baslik' => 'Çöp kutusu', 'kimlik' => 'cop', 'css' => ['cop'], 'js' => ['cop']];
require __DIR__ . '/../includes/head.php';
?>
<main class="icerik" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1 id="cop-baslik" tabindex="-1">Çöp kutusu</h1>
            <p class="sayfa-basligi__alt" id="cop-sayi"><?= count($silinenler) ?> not</p>
        </div>
    </header>

    <p class="bos-durum" id="cop-bos"<?= $silinenler ? ' hidden' : '' ?>>Çöp kutusu boş. Sildiğin notlar burada durur; geri alabilir ya da kalıcı olarak silebilirsin.</p>

    <ul class="cs-liste" id="cop-liste"<?= $silinenler ? '' : ' hidden' ?>>
        <?php foreach ($silinenler as $not): $yer = $yerMetni($not); require __DIR__ . '/../includes/bilesenler/cop-satiri.php'; endforeach; ?>
    </ul>
</main>
<?php require __DIR__ . '/../includes/alt.php'; ?>
