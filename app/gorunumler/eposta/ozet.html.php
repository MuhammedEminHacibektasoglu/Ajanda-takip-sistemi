<?php
// Beklenen: $ad, $tarih_metni, $haftalik, $bugun, $gecikenler, $yaklasan, $hatirlaticilar, $gelen_kutusu, $ayar_baglantisi
$baslikStili = 'font-size:14px;letter-spacing:0.04em;text-transform:uppercase;color:#6b5a45;margin:24px 0 8px;';
$liste = function (array $satirlar): string {
    $h = '<ul style="margin:0;padding-left:20px;">';
    foreach ($satirlar as $s) {
        $h .= '<li style="margin:0 0 6px;">' . e($s) . '</li>';
    }
    return $h . '</ul>';
};
?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#fefae0;font-family:Arial,Helvetica,sans-serif;color:#3a2e22;">
<div style="max-width:560px;margin:0 auto;background:#fffdf3;border:1px solid #e6dfc4;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 4px;"><?= $haftalik ? 'Haftalık' : 'Günlük' ?> özet</h1>
<p style="margin:0 0 8px;color:#6b5a45;"><?= e($tarih_metni) ?></p>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<?php if ($hatirlaticilar): ?>
<h2 style="<?= $baslikStili ?>">Son hatırlatıcılar</h2>
<?= $liste($hatirlaticilar) ?>
<?php endif; ?>
<?php if ($gecikenler): ?>
<h2 style="<?= $baslikStili ?>">Gecikenler</h2>
<?= $liste(array_map([OzetEpostasi::class, 'gecikenSatiri'], $gecikenler)) ?>
<?php endif; ?>
<?php if ($bugun): ?>
<h2 style="<?= $baslikStili ?>">Bugün</h2>
<?= $liste(array_map([OzetEpostasi::class, 'satir'], $bugun)) ?>
<?php endif; ?>
<?php foreach ($yaklasan as $g): ?>
<h2 style="<?= $baslikStili ?>"><?= e($g['tarih_metni']) ?></h2>
<?= $liste(array_map([OzetEpostasi::class, 'satir'], $g['notlar'])) ?>
<?php endforeach; ?>
<p style="margin:24px 0;"><a href="<?= e($gelen_kutusu) ?>" style="display:inline-block;padding:12px 20px;background:#d4a373;color:#3a2e22;font-weight:bold;text-decoration:none;border-radius:8px;">Gelen Kutusu'nu aç</a></p>
<p style="font-size:14px;color:#6b5a45;"><a href="<?= e($ayar_baglantisi) ?>" style="color:#6b5a45;">Bildirim ayarları</a> (sıklık, saat, kapatma)</p>
</div>
</body></html>
