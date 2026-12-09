<?php
// Saatli görünüm: Gün (1 sütun) ve Hafta (7 sütun) için ortak tablo.
// Solda saat ekseni, iki grup: "Öğleden önce" 00:00–11:00, "Öğleden sonra" 12:00–23:00.
// "Gün boyu" satırı (en üstte): saati olmayan notlar ve çok günlük notların devam eden günleri.
// Grup başlıkları aç/kapa düğmesidir (takvim.js).
//
// Beklenen değişkenler: $gunler (Y-m-d listesi), $bugun, $referans, $gunlukNotlar, $dosyalar
/** @var array $gunler */
/** @var string $bugun */
/** @var string $referans */
/** @var array $gunlukNotlar */
/** @var array $dosyalar */

$hafta  = count($gunler) > 1;
$sutun  = count($gunler) + 1;
$gruplar = [
    ['ad' => 'Öğleden önce',  'bas' => 0,  'son' => 11, 'aralik' => '00:00–11:00'],
    ['ad' => 'Öğleden sonra', 'bas' => 12, 'son' => 23, 'aralik' => '12:00–23:00'],
];

$dagilim = [];
foreach ($gunler as $tarih) {
    $dagilim[$tarih] = takvimSaatlereDagit($gunlukNotlar[$tarih] ?? []);
}

/** Bir tablo hücresinin içeriği (notlar listesi; not yoksa boş hücre). */
$hucre = function (string $tarih, string|int $satir) use ($dagilim, $hafta, $bugun): string {
    $sinif = 'saatli__hucre' . ($tarih === $bugun ? ' saatli__hucre--bugun' : '');
    $notlar = $dagilim[$tarih][$satir];
    $ozellikler = ' data-tarih="' . e($tarih) . '" data-satir="' . e((string) $satir) . '"';
    if (!$notlar) {
        return '<td class="' . $sinif . '"' . $ozellikler . '></td>';
    }
    $html = '<td class="' . $sinif . '"' . $ozellikler . '><ul class="saatli__notlar">';
    foreach ($notlar as $not) {
        $html .= takvimNotOgesi($not, !$hafta);
    }
    return $html . '</ul></td>';
};
?>
<?php if (!$hafta): ?>
<div class="saatli__ekle">
    <?php require __DIR__ . '/takvim-ekle.php'; ?>
</div>
<?php endif; ?>

<div class="saatli__kaydirma"<?= $hafta ? ' tabindex="0" role="region" aria-label="Hafta görünümü, yatay kaydırılabilir"' : '' ?>>
    <table class="saatli <?= $hafta ? 'saatli--hafta' : 'saatli--gun' ?>">
        <caption class="gorsel-gizli"><?= $hafta ? 'Haftalık program: satırlar saatler, sütunlar günler' : 'Günlük program: satırlar saatler' ?></caption>
        <thead>
            <tr>
                <th scope="col" class="saatli__kose"><span class="gorsel-gizli">Saat</span></th>
                <?php foreach ($gunler as $tarih):
                    $z = strtotime($tarih);
                    $kisa = GUNLER_KISA[(int) date('N', $z) - 1];
                ?>
                <th scope="col" class="saatli__gun-baslik<?= $tarih === $bugun ? ' saatli__gun-baslik--bugun' : '' ?>"
                    <?= $tarih === $bugun ? 'aria-current="date"' : '' ?>>
                    <?php if ($hafta): ?>
                    <button type="button" class="saatli__gun" data-tarih="<?= e($tarih) ?>"
                            aria-pressed="<?= $tarih === $referans ? 'true' : 'false' ?>"
                            aria-label="<?= e(tarihYaz($tarih)) ?><?= $tarih === $bugun ? ', bugün' : '' ?>">
                        <span class="saatli__gun-ad"><?= e($kisa) ?></span>
                        <span class="saatli__gun-no"><?= (int) date('j', $z) ?></span>
                    </button>
                    <?php else: ?>
                    <span class="saatli__gun-ad"><?= e(GUNLER[(int) date('N', $z)]) ?></span>
                    <?php endif; ?>
                </th>
                <?php endforeach; ?>
            </tr>
        </thead>

        <tbody>
            <tr class="saatli__satir saatli__satir--saatsiz">
                <th scope="row" class="saatli__saat">Gün boyu</th>
                <?php foreach ($gunler as $tarih): ?><?= $hucre($tarih, 'saatsiz') ?><?php endforeach; ?>
            </tr>
        </tbody>

        <?php foreach ($gruplar as $sira => $grup): ?>
        <tbody data-grup>
            <tr class="saatli__grup">
                <th scope="rowgroup" colspan="<?= $sutun ?>">
                    <button type="button" class="saatli__grup-ac" data-grup-ac aria-expanded="true">
                        <span class="saatli__grup-ok"><?= ikon('asagi', 16) ?></span>
                        <?= e($grup['ad']) ?>
                        <span class="saatli__grup-aralik"><?= e($grup['aralik']) ?></span>
                    </button>
                </th>
            </tr>
            <?php for ($h = $grup['bas']; $h <= $grup['son']; $h++): ?>
            <tr class="saatli__satir" data-saat="<?= $h ?>">
                <th scope="row" class="saatli__saat"><?= sprintf('%02d:00', $h) ?></th>
                <?php foreach ($gunler as $tarih): ?><?= $hucre($tarih, $h) ?><?php endforeach; ?>
            </tr>
            <?php endfor; ?>
        </tbody>
        <?php endforeach; ?>
    </table>
</div>
