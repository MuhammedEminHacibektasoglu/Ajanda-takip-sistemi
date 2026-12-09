<?php
// Ajanda — zamanlı notlar bugünden ileriye doğru, gün gün gruplu ve saat sırasıyla (tüm dosyalardan).
// Solda gün (sayı + kısa gün adı), ortada saat, yanında not kartı; saatsiz notlar günün başındadır.
// Çok günlük notlar her güne yayılır. "Önceki günler" düğmesi bugünden önceki günleri açar (assets/js/ajanda.js).
// Veritabanı yok: sahte veri includes/veri/notlar.php'den gelir.
require_once __DIR__ . '/../includes/yardimcilar.php';
require_once __DIR__ . '/../includes/takvim.php';

$notlar    = require __DIR__ . '/../includes/veri/notlar.php';
$dosyaVeri = require __DIR__ . '/../includes/veri/dosyalar.php';
$etiketler = require __DIR__ . '/../includes/veri/etiketler.php';

$bugun = date('Y-m-d');
$gunler = takvimGunlukNotlar($notlar, array_column($dosyaVeri['dosyalar'], null, 'id'), array_column($etiketler, null, 'id'));
$gunler[$bugun] ??= [];   // bugün notu olmasa da başlığı görünür (ajandanın dayanak noktası)
ksort($gunler);

$gecmisSayisi = count(array_filter(array_keys($gunler), fn($tarih) => $tarih < $bugun));
$gecmisNotSayisi = array_sum(array_map('count', array_filter($gunler, fn($tarih) => $tarih < $bugun, ARRAY_FILTER_USE_KEY)));
$gelecekNotSayisi = array_sum(array_map('count', array_filter($gunler, fn($tarih) => $tarih >= $bugun, ARRAY_FILTER_USE_KEY)));

// Her ayın son günü: ay yalnızca geçmiş günlerden oluşuyorsa ay başlığı da "Önceki günler" ile birlikte gizlenir
$ayinSonGunu = [];
foreach (array_keys($gunler) as $tarih) {
    $ayinSonGunu[substr($tarih, 0, 7)] = $tarih;
}

$sayfa = ['baslik' => 'Ajanda', 'kimlik' => 'ajanda', 'css' => ['ajanda'], 'js' => ['ajanda']];
require __DIR__ . '/../includes/head.php';
?>
<main class="icerik" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1>Ajanda</h1>
            <p class="sayfa-basligi__alt">Zamanlı notlar bugünden ileriye, gün gün ve saat sırasıyla.</p>
        </div>
    </header>

    <div class="ajanda" id="ajanda-liste">
        <?php if ($gecmisSayisi): ?>
        <div class="aj-onceki">
            <button type="button" class="dugme dugme--ikincil" id="onceki-gunler" aria-expanded="false" aria-controls="ajanda-liste">
                <span class="aj-onceki__ok"><?= ikon('asagi', 16) ?></span>
                <span id="onceki-gunler-etiket">Önceki günler</span>
                <span class="sayac"><?= $gecmisSayisi ?> gün · <?= $gecmisNotSayisi ?> not</span>
            </button>
        </div>
        <?php endif; ?>

        <?php
        // Tek sürekli liste: geçmiş günler (ve yalnızca geçmişten oluşan aylar) başta gizlidir, düğme açar
        $sonAy = null;
        foreach ($gunler as $tarih => $oGun):
            $ay = substr((string) $tarih, 0, 7);
            if ($ay !== $sonAy):
                $sonAy = $ay;
                $ayGecmis = $ayinSonGunu[$ay] < $bugun; ?>
        <h2 class="aj-ay"<?= $ayGecmis ? ' data-gecmis hidden' : '' ?>><?= e(AYLAR[(int) substr($ay, 5, 2) - 1] . ' ' . substr($ay, 0, 4)) ?></h2>
        <?php endif;
            require __DIR__ . '/../includes/bilesenler/ajanda-gunu.php';
        endforeach; ?>

        <?php if ($gelecekNotSayisi === 0): ?>
        <p class="bos-durum aj-bos">Önümüzdeki günlerde zamanlı not yok. Bir nota başlangıç tarihi eklersen burada görünür.</p>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../includes/alt.php'; ?>
