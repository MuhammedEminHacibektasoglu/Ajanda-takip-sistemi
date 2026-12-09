<?php
// Yıl görünümü: on iki küçük ay kutusu. Gün düğmesi o günü seçer (yan panel), ay adı Ay görünümüne gider.
//
// Yoğunluk (ASKIDA): her gün düğmesinde data-yogunluk (o günkü not sayısı) ve her ay kutusunda toplam not
// sayısı hazır tutulur. Yoğunluğa göre renklendirme sonra yapılacak; şimdilik hiçbir renk kuralı yok.
//
// Beklenen değişkenler: $referans (seçili gün), $bugun, $gunlukNotlar
/** @var string $referans */
/** @var string $bugun */
/** @var array $gunlukNotlar */

$yil = (int) substr($referans, 0, 4);
?>
<div class="yil-izgara" id="takvim-izgara">
    <?php for ($a = 1; $a <= 12; $a++):
        $ay        = sprintf('%04d-%02d', $yil, $a);
        $ilkGun    = strtotime("$ay-01");
        $gunSayisi = (int) date('t', $ilkGun);
        $basBosluk = (int) date('N', $ilkGun) - 1;
        $toplam    = 0;
        for ($g = 1; $g <= $gunSayisi; $g++) {
            $toplam += count($gunlukNotlar[sprintf('%s-%02d', $ay, $g)] ?? []);
        }
        // Ay adına tıklayınca o ayın Ay görünümü: bugünü içeriyorsa bugün, değilse ayın 1'i referans olur
        $aySatiri = str_starts_with($bugun, $ay) ? $bugun : "$ay-01";
    ?>
    <section class="yil-ay" aria-labelledby="yil-ay-<?= $a ?>">
        <h3 class="yil-ay__baslik" id="yil-ay-<?= $a ?>">
            <a href="<?= e(takvimUrl('ay', $aySatiri)) ?>"><?= e(AYLAR[$a - 1]) ?></a>
        </h3>
        <div class="yil-ay__haftagunleri" aria-hidden="true">
            <?php foreach (GUNLER_KISA as $kisa): ?><span><?= e(mb_substr($kisa, 0, 1)) ?></span><?php endforeach; ?>
        </div>
        <div class="yil-ay__gunler">
            <?php for ($i = 0; $i < $basBosluk; $i++): ?><span class="yil-gun yil-gun--bos" aria-hidden="true"></span><?php endfor; ?>
            <?php for ($g = 1; $g <= $gunSayisi; $g++):
                $tarih = sprintf('%s-%02d', $ay, $g);
                $adet  = count($gunlukNotlar[$tarih] ?? []);
            ?>
            <button type="button" class="yil-gun<?= $tarih === $bugun ? ' yil-gun--bugun' : '' ?>"
                    data-tarih="<?= $tarih ?>" data-yogunluk="<?= $adet ?>"
                    aria-pressed="<?= $tarih === $referans ? 'true' : 'false' ?>"
                    aria-label="<?= e(tarihYaz($tarih)) ?><?= $tarih === $bugun ? ', bugün' : '' ?>, <?= $adet ? $adet . ' not' : 'not yok' ?>"><?= $g ?></button>
            <?php endfor; ?>
        </div>
        <p class="yil-ay__toplam ipucu" data-yogunluk-toplam="<?= $toplam ?>"><?= $toplam ?> not</p>
    </section>
    <?php endfor; ?>
</div>
