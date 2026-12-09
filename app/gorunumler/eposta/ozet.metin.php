<?php
// Beklenen: $ad, $tarih_metni, $haftalik, $bugun, $gecikenler, $yaklasan, $hatirlaticilar, $gelen_kutusu, $ayar_baglantisi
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
