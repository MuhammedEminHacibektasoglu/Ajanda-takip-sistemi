<?php
// Beklenen: $ad, $tarih_metni, $haftalik, $bugun, $gecikenler, $eski_geciken, $yaklasan, $hatirlaticilar, $gelen_kutusu, $ayar_baglantisi
?>
Merhaba<?= $ad !== '' ? ' ' . $ad : '' ?>,

İşte <?= $haftalik ? 'haftalık' : 'günlük' ?> özetin (<?= $tarih_metni ?>).
<?php if ($hatirlaticilar): ?>

SON HATIRLATICILAR
<?php foreach ($hatirlaticilar as $m): ?>
- <?= $m ?>

<?php endforeach; endif; ?>
<?php if ($gecikenler): ?>

GECİKENLER
<?php foreach ($gecikenler as $o): ?>
- <?= OzetEpostasi::gecikenSatiri($o) ?>

<?php endforeach; endif; ?>
<?php if ($eski_geciken): ?>

30 günden uzun süredir geciken <?= (int) $eski_geciken ?> görev daha var.
<?php endif; ?>
<?php if ($bugun): ?>

BUGÜN
<?php foreach ($bugun as $o): ?>
- <?= OzetEpostasi::satir($o) ?>

<?php endforeach; endif; ?>
<?php foreach ($yaklasan as $g): ?>

<?= $g["tarih_metni"] ?>

<?php foreach ($g['notlar'] as $o): ?>
- <?= OzetEpostasi::satir($o) ?>

<?php endforeach; endforeach; ?>

Gelen Kutusu: <?= $gelen_kutusu ?>


Bildirim ayarları (sıklık, saat, kapatma): <?= $ayar_baglantisi ?>

Günlük Ajanda
