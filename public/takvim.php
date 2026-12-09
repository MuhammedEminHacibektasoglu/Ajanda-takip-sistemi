<?php
// Takvim — Gün, Hafta, Ay ve Yıl görünümleri. URL: ?gorunum=gun|hafta|ay|yil&tarih=Y-m-d
// Ay, Hafta ve Yıl'da bir güne tıklanınca o günün notları panelde listelenir ve panelden o güne hızlı not eklenir;
// Gün görünümü zaten günün kendisidir (hızlı ekleme kutusu üstte). Yalnızca zamanlı notlar görünür.
// Yıl görünümünde yoğunluk renklendirmesi askıda (bkz. includes/bilesenler/takvim-yil.php).
require_once __DIR__ . '/../includes/yardimcilar.php';
require_once __DIR__ . '/../includes/takvim.php';

$notlar    = require __DIR__ . '/../includes/veri/notlar.php';
$dosyaVeri = require __DIR__ . '/../includes/veri/dosyalar.php';
$etiketler = require __DIR__ . '/../includes/veri/etiketler.php';
$sorular   = require __DIR__ . '/../includes/veri/sorular.php';   // rehberli sorular
$dosyalar  = $dosyaVeri['dosyalar'];   // hızlı ekleme kutusundaki dosya seçici (varsayılan: Notlar)

$bugun    = date('Y-m-d');
$gorunum  = takvimGorunumu($_GET['gorunum'] ?? null);
$referans = takvimReferans($_GET, $bugun);   // seçili gün; ileri/geri bunu kaydırır
$onceki   = takvimKaydir($referans, $gorunum, -1);
$sonraki  = takvimKaydir($referans, $gorunum, 1);
$baslik   = takvimBasligi($referans, $gorunum);

// Zamanlı notlar güne göre; çok günlük notlar (bitişi olanlar) her güne yayılır
$gunlukNotlar = takvimGunlukNotlar($notlar, array_column($dosyalar, null, 'id'), array_column($etiketler, null, 'id'));

// Gün ve Hafta tablosunun günleri
$gunler = [$referans];
if ($gorunum === 'hafta') {
    $bas = takvimHaftaBasi($referans);
    $gunler = array_map(fn($i) => date('Y-m-d', strtotime("+$i day", strtotime($bas))), range(0, 6));
}

$panelVar = $gorunum !== 'gun';

$sayfa = ['baslik' => 'Takvim', 'kimlik' => 'takvim', 'css' => ['takvim'], 'js' => ['rehber', 'takvim']];
require __DIR__ . '/../includes/head.php';
?>
<main class="icerik" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1>Takvim</h1>
            <p class="sayfa-basligi__alt"><?= $gorunum === 'gun' ? 'Günün notları saatlerine yerleşir.' : 'Bir güne dokun, o günün notlarını gör.' ?></p>
        </div>
    </header>

    <div class="takvim-duzen takvim-duzen--<?= e($gorunum) ?>">
        <section class="kart takvim takvim--<?= e($gorunum) ?>" id="takvim" aria-labelledby="takvim-baslik">
            <?php require __DIR__ . '/../includes/bilesenler/takvim-ust.php'; ?>

            <?php
            match ($gorunum) {
                'gun', 'hafta' => require __DIR__ . '/../includes/bilesenler/takvim-saatli.php',
                'yil'          => require __DIR__ . '/../includes/bilesenler/takvim-yil.php',
                default        => require __DIR__ . '/../includes/bilesenler/takvim-ay.php',
            };
            ?>
        </section>

        <?php if ($panelVar) require __DIR__ . '/../includes/bilesenler/takvim-panel.php'; ?>
    </div>
</main>

<?php require __DIR__ . '/../includes/bilesenler/ikon-sablonlari.php'; ?>
<?= jsonVeri('veri-notlar', $gunlukNotlar) ?>
<?= jsonVeri('veri-sorular', $sorular) ?>
<?= jsonVeri('veri-takvim', ['bugun' => $bugun, 'secili' => $referans, 'gorunum' => $gorunum]) ?>
<?php require __DIR__ . '/../includes/alt.php'; ?>
