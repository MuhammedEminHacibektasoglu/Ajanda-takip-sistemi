<?php // Beklenen: $kayitlar, $tz ?>
<h1 class="sayfa-baslik">Yönetim</h1>
<?= Gorunum::parca('yonetim-menu', ['yonetimSayfa' => 'kayitlar']) ?>
<p class="soluk">Yönetim panelinde yapılan son <?= count($kayitlar) ?> işlem (en çok 100).</p>
<?= Gorunum::parca('yonetim-kayit-tablosu', ['kayitlar' => $kayitlar, 'tz' => $tz, 'hedefSutunu' => true]) ?>
