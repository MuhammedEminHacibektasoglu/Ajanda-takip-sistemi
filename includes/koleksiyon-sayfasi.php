<?php
// Koleksiyon sayfası: tüm dosyalardan seçilen notlar, dosyaya göre gruplu Liste görünümünde.
// Kullanan sayfalar: public/etiket.php (bir etiketli notlar) ve public/tamamlandi.php (tamamlanmış notlar).
// Dosya sayfasının satır, bölüm başlığı ve ayrıntı paneli bileşenleri ile assets/js/dosya.js yeniden kullanılır
// (koleksiyon kipi: gruplar dosyalardır; hızlı ekleme, bölüm yönetimi ve Kanban/Zaman görünümleri yoktur).
// Notlar bu sayfadan çıkabilir: Etiket'te etiket kaldırılınca, Tamamlandı'da kutu kaldırılınca not listeden gider
// ("eski yerine döner": dosyası ve bölümü değişmez). Veritabanı yok, değişiklikler yenilenince sıfırlanır.
//
// Beklenen değişkenler: $tur ('etiket' | 'tamamlandi'); etiket için ayrıca $etiketId
declare(strict_types=1);

require_once __DIR__ . '/yardimcilar.php';

$dosyaVeri = require __DIR__ . '/veri/dosyalar.php';
$etiketler = require __DIR__ . '/veri/etiketler.php';
$tumNotlar = require __DIR__ . '/veri/notlar.php';

$etiketHaritasi = array_column($etiketler, null, 'id');
$dosyalar = $dosyaVeri['dosyalar'];

if ($tur === 'etiket') {
    $etiketId = isset($etiketHaritasi[$etiketId ?? '']) ? $etiketId : $etiketler[0]['id'];
    $etiket = $etiketHaritasi[$etiketId];
    $baslik = $etiket['ad'];
    $uyar = fn(array $n): bool => in_array($etiketId, $n['etiketler'], true);
    $bosMesaj = 'Bu etikete sahip not yok. Bir notun ayrıntısından etiket eklersen burada görünür.';
} else {
    $baslik = 'Tamamlandı';
    $uyar = fn(array $n): bool => $n['tamamlandi'];
    $bosMesaj = 'Henüz tamamlanmış not yok. Bir notu tamamladığında burada görünür; kutuyu kaldırırsan eski yerine döner.';
}

// Silinmemiş, filtreye uyan notlar; her biri tüm notlar içindeki sırasını (sira) taşır
$notlar = [];
$gruplar = array_fill_keys(array_column($dosyalar, 'id'), []);
foreach ($tumNotlar as $sira => $not) {
    if ($not['silindi'] || !$uyar($not) || !isset($gruplar[$not['dosya']])) {
        continue;
    }
    $notlar[] = $not + ['sira' => $sira];
    $gruplar[$not['dosya']][] = [$not, $sira];
}
// Grup içinde önce tamamlanmayanlar, sonra tamamlananlar (Liste görünümüyle aynı kural)
foreach ($gruplar as &$satirlar) {
    usort($satirlar, fn($a, $b) => [$a[0]['tamamlandi'], $a[1]] <=> [$b[0]['tamamlandi'], $b[1]]);
}
unset($satirlar);

$sayfa = ['baslik' => $baslik, 'kimlik' => $tur, 'css' => ['dosya'], 'js' => ['dosya']];
if ($tur === 'etiket') {
    $sayfa['etiket'] = $etiketId;
}
require __DIR__ . '/head.php';
?>
<main class="icerik dosya" id="icerik">
    <header class="sayfa-basligi">
        <div>
            <h1 class="dosya__baslik" id="koleksiyon-baslik" tabindex="-1"<?= $tur === 'etiket' ? ' data-renk="' . e($etiket['renk']) . '"' : '' ?>>
                <?php if ($tur === 'etiket'): ?>
                <span class="dosya__ikon"><span class="ls__nokta etiket-baslik__nokta" aria-hidden="true"></span></span>
                <?php else: ?>
                <span class="dosya__ikon"><?= ikon('onay-kutusu', 22) ?></span>
                <?php endif; ?>
                <?= e($baslik) ?>
            </h1>
            <p class="sayfa-basligi__alt"><?= count($notlar) ?> not<?= $tur === 'etiket' ? ' · tüm dosyalardan' : '' ?></p>
        </div>
    </header>

    <div class="dosya-duzen" id="dosya-duzen" data-ayrinti-acik="false" data-gorunum="liste" data-mod="koleksiyon">
        <div class="dosya-liste" id="dosya-liste">
            <p class="bos-durum" id="koleksiyon-bos"<?= $notlar ? ' hidden' : '' ?>><?= e($bosMesaj) ?></p>

            <div class="bolumler" id="bolumler">
                <?php foreach ($dosyalar as $dosya):
                    $bolum = ['id' => $dosya['id'], 'ad' => $dosya['ad'], 'renk' => $dosya['renk'], 'ikon' => $dosya['ikon']];
                    $satirlar = $gruplar[$dosya['id']];
                    $koleksiyon = true;
                    $gizli = !$satirlar;
                    require __DIR__ . '/bilesenler/liste-bolumu.php';
                endforeach; ?>
            </div>
        </div>

        <?php $dosyalar = $dosyaVeri['dosyalar']; require __DIR__ . '/bilesenler/not-ayrintisi.php'; ?>
    </div>

    <?php require __DIR__ . '/bilesenler/ikon-sablonlari.php'; ?>
    <?= jsonVeri('veri-dosya', ['id' => '', 'ad' => '', 'bolumler' => []]) ?>
    <?= jsonVeri('veri-dosyalar', array_map(fn($d) => ['id' => $d['id'], 'ad' => $d['ad'], 'bolumler' => $d['bolumler']], $dosyaVeri['dosyalar'])) ?>
    <?= jsonVeri('veri-etiketler', $etiketler) ?>
    <?= jsonVeri('veri-notlar', $notlar) ?>
    <?= jsonVeri('veri-baslangic', ['bugun' => date('Y-m-d')]) ?>
    <?= jsonVeri('veri-filtre', $tur === 'etiket' ? ['tur' => 'etiket', 'etiket' => $etiketId] : ['tur' => 'tamamlandi']) ?>
</main>
<?php require __DIR__ . '/alt.php'; ?>
