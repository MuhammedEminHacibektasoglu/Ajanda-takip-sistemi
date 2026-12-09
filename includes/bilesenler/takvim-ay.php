<?php
// Ay görünümü: haftalık ızgara; her gün bir düğmedir, tıklayınca yandaki panel o günü gösterir ve oradan not eklenir.
// Çok günlük notlar (bitişi olanlar) günlere yayılan bantlarla gösterilir; bant her gün aynı satırda (slot) kalır,
// böylece günler arasında hizalı görünür. Tek günlük notlar noktayla (en çok 3) ve ilk notun başlığıyla gösterilir.
//
// Beklenen değişkenler: $referans (seçili gün), $bugun, $gunlukNotlar (takvimGunlukNotlar çıktısı)
/** @var string $referans */
/** @var string $bugun */
/** @var array $gunlukNotlar */

$ay        = substr($referans, 0, 7);
$ilkGun    = strtotime("$ay-01");
$gunSayisi = (int) date('t', $ilkGun);
$basBosluk = (int) date('N', $ilkGun) - 1;      // hafta pazartesi başlar
const TAKVIM_AY_GORUNEN_BANT = 3;               // bir hücrede en çok bu kadar bant satırı gösterilir

// --- Bant yerleşimi: ay içindeki çok günlük notlar sabit bir satıra (slot) oturtulur ---
$bantlar = [];   // not id => ['bas' => ayın günü, 'son' => ayın günü]
for ($g = 1; $g <= $gunSayisi; $g++) {
    foreach ($gunlukNotlar[sprintf('%s-%02d', $ay, $g)] ?? [] as $oge) {
        if ($oge['gun_toplam'] > 1) {
            $bantlar[$oge['id']]['bas'] ??= $g;
            $bantlar[$oge['id']]['son'] = $g;
        }
    }
}
uasort($bantlar, fn($a, $b) => $a['bas'] <=> $b['bas'] ?: ($b['son'] - $b['bas']) <=> ($a['son'] - $a['bas']));
$slotSonu = [];   // slot => son dolu gün
foreach ($bantlar as $id => &$bant) {
    $slot = array_key_first(array_filter($slotSonu, fn($son) => $son < $bant['bas'])) ?? count($slotSonu);
    $slotSonu[$slot] = $bant['son'];
    $bant['slot'] = $slot;
}
unset($bant);
?>
<div class="takvim__haftagunleri" aria-hidden="true">
    <?php foreach (GUNLER_KISA as $kisa): ?><span><?= e($kisa) ?></span><?php endforeach; ?>
</div>

<div class="takvim__izgara" id="takvim-izgara">
    <?php for ($i = 0; $i < $basBosluk; $i++): ?>
    <span class="gun gun--bos" aria-hidden="true"></span>
    <?php endfor; ?>

    <?php for ($g = 1; $g <= $gunSayisi; $g++):
        $tarih = sprintf('%s-%02d', $ay, $g);
        $oGun  = $gunlukNotlar[$tarih] ?? [];
        $adet  = count($oGun);
        $sinif = 'gun' . ($tarih === $bugun ? ' gun--bugun' : '');
        $haftaninGunu = (int) date('N', strtotime($tarih));
        $tekler = array_values(array_filter($oGun, fn($o) => $o['gun_toplam'] === 1));

        // Bu günün bant satırları: slot sırasıyla; boş slotlar, hizayı korumak için boş bırakılır
        $gunBantlari = [];
        foreach ($oGun as $oge) {
            if ($oge['gun_toplam'] > 1) {
                $gunBantlari[$bantlar[$oge['id']]['slot']] = $oge;
            }
        }
        $enYuksek = $gunBantlari ? max(array_keys($gunBantlari)) : -1;
        $gizliBant = count(array_filter(array_keys($gunBantlari), fn($s) => $s >= TAKVIM_AY_GORUNEN_BANT));
    ?>
    <button type="button" class="<?= $sinif ?>" data-tarih="<?= $tarih ?>"
            aria-pressed="<?= $tarih === $referans ? 'true' : 'false' ?>"
            aria-label="<?= e(tarihYaz($tarih)) ?><?= $tarih === $bugun ? ', bugün' : '' ?>, <?= $adet ? $adet . ' not' : 'not yok' ?>">
        <span class="gun__no"><?= $g ?></span>
        <?php if ($enYuksek >= 0): ?>
        <span class="gun__bantlar" aria-hidden="true">
            <?php for ($slot = 0; $slot <= min($enYuksek, TAKVIM_AY_GORUNEN_BANT - 1); $slot++): ?>
                <?php if (isset($gunBantlari[$slot])): $oge = $gunBantlari[$slot];
                    // Ad bandın ilk gününde ve her satırın (haftanın) başında yazılır
                    $adGoster = $oge['ilk'] || $haftaninGunu === 1 || $g === 1;
                    // Ad, bandın bu satırdaki (hafta içindeki) uzunluğu kadar yer bulur: sonraki hücrelerin üstüne taşabilir
                    $yayilim = min($bantlar[$oge['id']]['son'], $g + (7 - $haftaninGunu)) - $g + 1; ?>
                <span class="gun__bant<?= $oge['ilk'] ? ' gun__bant--ilk' : '' ?><?= $oge['son'] ? ' gun__bant--son' : '' ?><?= $oge['tamamlandi'] ? ' gun__bant--bitti' : '' ?>"
                      data-renk="<?= e($oge['dosya_renk']) ?>"><?= $adGoster ? '<span class="gun__bant-ad" style="--yayilim: ' . $yayilim . '">' . e($oge['baslik']) . '</span>' : '' ?></span>
                <?php else: ?>
                <span class="gun__bant gun__bant--bos"></span>
                <?php endif; ?>
            <?php endfor; ?>
        </span>
        <?php endif; ?>
        <?php if ($tekler): ?>
        <span class="gun__noktalar" aria-hidden="true">
            <?php foreach (array_slice($tekler, 0, 3) as $oge): ?>
            <span class="nokta<?= $oge['tamamlandi'] ? ' nokta--bitti' : '' ?>"></span>
            <?php endforeach; ?>
            <?php if (count($tekler) > 3): ?><span class="gun__fazla">+<?= count($tekler) - 3 ?></span><?php endif; ?>
        </span>
        <?php endif; ?>
        <?php if ($gizliBant): ?><span class="gun__fazla gun__fazla--bant" aria-hidden="true">+<?= $gizliBant ?></span><?php endif; ?>
        <?php if ($tekler): ?>
        <span class="gun__onizleme" aria-hidden="true"><?= e($tekler[0]['baslik']) ?></span>
        <?php endif; ?>
    </button>
    <?php endfor; ?>
</div>

<p class="takvim__aciklama ipucu">
    <span class="nokta" aria-hidden="true"></span> Bekleyen
    <span class="nokta nokta--bitti" aria-hidden="true"></span> Bitti
    <span class="takvim__bant-ornek" aria-hidden="true"></span> Birden çok güne yayılan not
</p>
