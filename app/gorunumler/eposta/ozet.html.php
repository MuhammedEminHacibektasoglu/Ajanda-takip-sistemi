<?php
// Beklenen: $ad, $tarih_metni, $haftalik, $bugun, $gecikenler, $eski_geciken, $yaklasan, $hatirlaticilar, $gelen_kutusu, $ayar_baglantisi
$baslikStili = 'font-size:14px;font-weight:bold;color:#5a6153;margin:24px 0 8px;';
$liste = function (array $satirlar): string {
    $h = '<ul style="margin:0;padding-left:20px;">';
    foreach ($satirlar as $s) {
        $h .= '<li style="margin:0 0 6px;">' . e($s) . '</li>';
    }
    return $h . '</ul>';
};
?>
<!doctype html>
<html lang="tr"><body style="margin:0;padding:24px;background:#f7f8f5;font-family:Arial,Helvetica,sans-serif;color:#1f241b;">
<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #dcdfd5;border-radius:12px;padding:24px;">
<h1 style="font-size:20px;margin:0 0 4px;"><?= $haftalik ? 'Haftalık' : 'Günlük' ?> özet</h1>
<p style="margin:0 0 8px;color:#5a6153;"><?= e($tarih_metni) ?></p>
<p>Merhaba<?= $ad !== '' ? ' ' . e($ad) : '' ?>,</p>
<?php if ($hatirlaticilar): ?>
<h2 style="<?= $baslikStili ?>">Son hatırlatıcılar</h2>
<?= $liste($hatirlaticilar) ?>
<?php endif; ?>
<?php if ($gecikenler): ?>
<h2 style="<?= $baslikStili ?>">Gecikenler</h2>
<?= $liste(array_map([OzetEpostasi::class, 'gecikenSatiri'], $gecikenler)) ?>
<?php endif; ?>
<?php if ($eski_geciken): ?>
<p style="margin:16px 0 8px;color:#5a6153;">30 günden uzun süredir geciken <?= (int) $eski_geciken ?> görev daha var.</p>
<?php endif; ?>
<?php if ($bugun): ?>
<h2 style="<?= $baslikStili ?>">Bugün</h2>
<?= $liste(array_map([OzetEpostasi::class, 'satir'], $bugun)) ?>
<?php endif; ?>
<?php foreach ($yaklasan as $g): ?>
<h2 style="<?= $baslikStili ?>"><?= e($g['tarih_metni']) ?></h2>
<?= $liste(array_map([OzetEpostasi::class, 'satir'], $g['notlar'])) ?>
<?php endforeach; ?>
<p style="margin:24px 0;"><a href="<?= e($gelen_kutusu) ?>" style="display:inline-block;padding:12px 20px;background:#4b5f2c;color:#ffffff;font-weight:bold;text-decoration:none;border-radius:8px;">Gelen Kutusu'nu aç</a></p>
<p style="font-size:14px;color:#5a6153;"><a href="<?= e($ayar_baglantisi) ?>" style="color:#5a6153;">Bildirim ayarları</a> (sıklık, saat, kapatma)</p>
</div>
</body></html>
